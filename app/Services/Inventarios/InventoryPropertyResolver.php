<?php

namespace App\Services\Inventarios;

use App\Models\Apartment;
use App\Models\Inventario;
use App\Models\Tenant;
use App\Support\Registro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Único lugar con las reglas para saber a qué inmueble (Apartment) y a qué
 * arrendatario (Tenant) del módulo PQRS corresponde un inventario.
 *
 * Reglas (spec sprint 7, "Vinculación de inventarios con inmuebles"):
 *  - Coincidencia EXACTA de condominio + agrupación + unidad, tras quitar
 *    espacios y pasar a mayúsculas ("302a " = "302A", pero "2B" ≠ "2"). Nada de
 *    coincidencias aproximadas: un vínculo equivocado mezclaría el historial de
 *    dos inmuebles.
 *  - El arrendatario se busca por documento (sin puntos ni espacios).
 *  - Si el arrendatario pertenece a OTRO inmueble, es un conflicto: no se
 *    vincula solo, lo revisa una persona.
 *  - Nunca se sobrescribe un vínculo que ya existe.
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
     * El inmueble cuya dirección coincide exactamente con la del inventario.
     * Nulo si no hay ninguno o si hay más de uno (ambiguo).
     */
    public function findApartment(Inventario $inventario): ?Apartment
    {
        $condominio = trim((string) $inventario->condominio);
        $agrupacion = self::normalize($inventario->torre);
        $unidad = self::normalize($inventario->numero_apartamento);

        if (! ctype_digit($condominio) || $unidad === '') {
            return null;
        }

        $coincidencias = Apartment::query()
            ->where('condominio_id', (int) $condominio)
            ->tap(fn (Builder $q) => $this->whereNormalized($q, 'bloque', $agrupacion))
            ->tap(fn (Builder $q) => $this->whereNormalized($q, 'numero_apartamento', $unidad))
            ->limit(2)
            ->get();

        return $coincidencias->count() === 1 ? $coincidencias->first() : null;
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

        /** @var Collection<int, int> $inmuebles */
        $inmuebles = $tenant->apartments()->pluck('apartments.id');

        return $inmuebles->isNotEmpty() && ! $inmuebles->contains($apartment->id);
    }

    /** Sin espacios y en mayúsculas: " 302a" → "302A". */
    public static function normalize(?string $valor): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', (string) $valor));
    }

    private function whereNormalized(Builder $query, string $columna, string $valor): void
    {
        if ($valor === '') {
            $query->where(fn (Builder $q) => $q->whereNull($columna)->orWhere($columna, ''));

            return;
        }

        $query->whereRaw("UPPER(REPLACE({$columna}, ' ', '')) = ?", [$valor]);
    }
}
