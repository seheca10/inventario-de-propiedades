<?php

namespace App\Services\Inventarios;

use App\Models\Apartment;
use App\Models\Inventario;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Registro;
use App\Support\UnitAddress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Único lugar con las reglas para saber a qué inmueble (Apartment) y a qué
 * arrendatario (Tenant) del módulo PQRS corresponde un inventario.
 *
 * Reglas (spec sprint 7, "Vinculación de inventarios con inmuebles"):
 *  - Coincidencia EXACTA de condominio + agrupación + unidad, tras quitar
 *    espacios y pasar a mayúsculas ("302a " = "302A", pero "2B" ≠ "2"). Nada de
 *    coincidencias aproximadas: un vínculo equivocado mezclaría el historial de
 *    dos inmuebles. Torre y Bloque son equivalentes (UnitAddress).
 *  - El arrendatario se busca por documento (sin puntos ni espacios).
 *  - Si el arrendatario pertenece a OTRO inmueble, es un conflicto: no se
 *    vincula solo, lo revisa una persona.
 *  - Ningún proceso automático sobrescribe un vínculo; una persona sí puede
 *    cambiarlo (vinculación manual), y queda en el registro.
 *
 * Se usa al guardar un inventario (linkOnSave), al crear un apartamento
 * (suggestionsFor + link) y desde la vinculación manual (link / unlink).
 */
class InventoryPropertyResolver
{
    public const LINKED = 'linked';
    public const ALREADY_LINKED = 'already_linked';
    public const NO_MATCH = 'no_match';
    public const CONFLICT = 'conflict';

    /**
     * Vincula el inventario al guardarlo, si se puede resolver sin dudas.
     * Devuelve uno de LINKED, ALREADY_LINKED, NO_MATCH o CONFLICT.
     */
    public function linkOnSave(Inventario $inventario): string
    {
        $cambios = [];
        $tenant = $this->findTenant($inventario);

        if ($inventario->tenant_id === null && $tenant !== null) {
            $cambios['tenant_id'] = $tenant->id;
        }

        $resultado = self::ALREADY_LINKED;

        if ($inventario->apartment_id === null) {
            $apartment = $this->findApartment($inventario);

            if ($apartment === null) {
                $resultado = self::NO_MATCH;
            } elseif ($this->conflicts($apartment, $tenant)) {
                $resultado = self::CONFLICT;
                Registro::actividad(
                    'inventario.vinculo_conflicto',
                    "El inventario #{$inventario->id} coincide con el inmueble #{$apartment->id}, pero su arrendatario pertenece a otro inmueble. No se vinculó.",
                    $inventario,
                    ['apartment_id' => $apartment->id, 'tenant_id' => $tenant?->id],
                    'warning'
                );
            } else {
                $resultado = self::LINKED;
                $cambios['apartment_id'] = $apartment->id;
                $cambios['apartment_link_method'] = Inventario::LINK_AUTO_ON_SAVE;
            }
        }

        if ($cambios !== []) {
            $inventario->forceFill($cambios)->save();
        }

        if ($resultado === self::LINKED) {
            Registro::actividad(
                'inventario.vinculado',
                "Inventario #{$inventario->id} vinculado al inmueble #{$inventario->apartment_id} al guardarlo.",
                $inventario,
                ['apartment_id' => $inventario->apartment_id, 'method' => Inventario::LINK_AUTO_ON_SAVE]
            );
        }

        return $resultado;
    }

    /**
     * Vínculo hecho por una persona: al confirmar una sugerencia al crear el
     * apartamento, o a mano desde el inventario. Puede reemplazar un vínculo
     * anterior (queda en el registro). Completa el arrendatario si se resuelve.
     */
    public function link(Inventario $inventario, Apartment $apartment, string $method, User $user): Inventario
    {
        return DB::transaction(function () use ($inventario, $apartment, $method, $user) {
            $inventario = Inventario::whereKey($inventario->id)->lockForUpdate()->firstOrFail();
            $anterior = $inventario->apartment_id;

            $cambios = ['apartment_id' => $apartment->id, 'apartment_link_method' => $method];
            if ($inventario->tenant_id === null && ($tenant = $this->findTenant($inventario)) !== null) {
                $cambios['tenant_id'] = $tenant->id;
            }
            $inventario->forceFill($cambios)->save();

            Registro::actividad(
                'inventario.vinculado',
                "{$user->name} vinculó el inventario #{$inventario->id} al inmueble #{$apartment->id} ({$apartment->address_label})"
                    . ($anterior && $anterior !== $apartment->id ? "; antes estaba vinculado al #{$anterior}." : '.'),
                $inventario,
                ['apartment_id' => $apartment->id, 'previous_apartment_id' => $anterior, 'method' => $method, 'user_id' => $user->id]
            );

            return $inventario;
        });
    }

    public function unlink(Inventario $inventario, User $user): Inventario
    {
        $anterior = $inventario->apartment_id;

        if ($anterior === null) {
            return $inventario;
        }

        $inventario->forceFill(['apartment_id' => null, 'apartment_link_method' => null])->save();

        Registro::actividad(
            'inventario.desvinculado',
            "{$user->name} desvinculó el inventario #{$inventario->id} del inmueble #{$anterior}.",
            $inventario,
            ['previous_apartment_id' => $anterior, 'user_id' => $user->id]
        );

        return $inventario;
    }

    /**
     * El inmueble cuya dirección coincide exactamente con la del inventario.
     * Nulo si no hay ninguno o si hay más de uno (ambiguo).
     */
    public function findApartment(Inventario $inventario): ?Apartment
    {
        $condominio = trim((string) $inventario->condominio);

        if (! ctype_digit($condominio) || self::normalize($inventario->numero_apartamento) === '') {
            return null;
        }

        $coincidencias = Apartment::query()
            ->where('condominio_id', (int) $condominio)
            ->tap(fn (Builder $q) => $this->whereAddress(
                $q, 'grouping_type', 'bloque', 'unit_type',
                $inventario->grouping_type, $inventario->torre, $inventario->unit_type, $inventario->numero_apartamento
            ))
            ->limit(2)
            ->get();

        return $coincidencias->count() === 1 ? $coincidencias->first() : null;
    }

    /**
     * Inventarios sin vincular cuya dirección coincide con la del apartamento,
     * para sugerirlos al crearlo. Cada uno trae `conflict` = true si su
     * arrendatario está registrado en otro inmueble.
     *
     * @return Collection<int, Inventario>
     */
    public function suggestionsFor(Apartment $apartment): Collection
    {
        if (self::normalize($apartment->numero_apartamento) === '') {
            return collect();
        }

        return Inventario::query()
            ->whereNull('apartment_id')
            ->whereRaw('TRIM(condominio) = ?', [(string) $apartment->condominio_id])
            ->tap(fn (Builder $q) => $this->whereAddress(
                $q, 'grouping_type', 'torre', 'unit_type',
                $apartment->grouping_type, $apartment->bloque, $apartment->unit_type, $apartment->numero_apartamento
            ))
            ->latest('fecha')
            ->limit(20)
            ->get()
            ->each(function (Inventario $inventario) use ($apartment) {
                $inventario->setAttribute('conflict', $this->conflicts($apartment, $this->findTenant($inventario)));
            });
    }

    public function findTenant(Inventario $inventario): ?Tenant
    {
        $documento = InventarioFormulario::normalizarDocumento($inventario->numero_identificacion_arrendatario);

        if ($documento === '') {
            return null;
        }

        return Tenant::query()
            ->whereRaw("UPPER(REPLACE(REPLACE(document_number, '.', ''), ' ', '')) = ?", [$documento])
            ->first();
    }

    /**
     * El arrendatario del inventario está registrado en otros inmuebles y no en
     * este: la dirección o el documento están mal, y debe revisarlo una persona.
     */
    public function conflicts(Apartment $apartment, ?Tenant $tenant): bool
    {
        if ($tenant === null) {
            return false;
        }

        $inmuebles = $tenant->apartments()->pluck('apartments.id');

        return $inmuebles->isNotEmpty() && ! $inmuebles->contains($apartment->id);
    }

    /** Sin espacios y en mayúsculas: " 302a" → "302A". */
    public static function normalize(?string $valor): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', (string) $valor));
    }

    /**
     * Filtra por agrupación + unidad. Sin agrupación solo coincide con sin
     * agrupación; Torre y Bloque se consideran la misma.
     */
    private function whereAddress(
        Builder $query,
        string $groupingTypeColumn,
        string $groupingValueColumn,
        string $unitTypeColumn,
        ?string $groupingType,
        ?string $groupingValue,
        ?string $unitType,
        ?string $unitNumber
    ): void {
        // Un valor de agrupación sin tipo es un dato anterior al sprint 7: era "bloque".
        $valor = self::normalize($groupingValue);
        $agrupaciones = UnitAddress::equivalentGroupings($valor === '' ? null : ($groupingType ?: UnitAddress::GROUPING_BLOCK));

        if ($agrupaciones === null) {
            $query->where(fn (Builder $q) => $q->whereNull($groupingValueColumn)->orWhere($groupingValueColumn, ''));
        } else {
            $query->where(fn (Builder $q) => $q
                ->whereIn($groupingTypeColumn, $agrupaciones)
                ->when(in_array(UnitAddress::GROUPING_BLOCK, $agrupaciones, true), fn (Builder $q) => $q->orWhereNull($groupingTypeColumn)));
            $this->whereNormalized($query, $groupingValueColumn, $valor);
        }

        $query->where($unitTypeColumn, $unitType ?: UnitAddress::UNIT_APARTMENT);
        $this->whereNormalized($query, 'numero_apartamento', self::normalize($unitNumber));
    }

    private function whereNormalized(Builder $query, string $columna, string $valor): void
    {
        $query->whereRaw("UPPER(REPLACE({$columna}, ' ', '')) = ?", [$valor]);
    }
}
