<?php

namespace App\Support;

/**
 * Dirección de una unidad dentro de un condominio: agrupación + unidad.
 *
 *   Torre 3 · Apto 401      Manzana 5 · Casa 12      Local 4 (sin agrupación)
 *
 * Las etapas ("Burano", "Palladio") no van aquí: son condominios aparte.
 * Se guarda en `apartments` (grouping_type, bloque, unit_type,
 * numero_apartamento) y en `inventarios` (grouping_type, torre, unit_type,
 * numero_apartamento).
 */
final class UnitAddress
{
    public const GROUPING_TOWER = 'tower';
    public const GROUPING_BLOCK = 'block';

    public const GROUPING_TYPES = [
        self::GROUPING_TOWER => 'Torre',
        self::GROUPING_BLOCK => 'Bloque',
        'manzana' => 'Manzana',
        'interior' => 'Interior',
    ];

    public const UNIT_APARTMENT = 'apartment';

    public const UNIT_TYPES = [
        self::UNIT_APARTMENT => 'Apartamento',
        'house' => 'Casa',
        'commercial' => 'Local',
        'office' => 'Oficina',
        'warehouse' => 'Bodega',
        'lot' => 'Lote',
    ];

    private const UNIT_SHORT = [
        self::UNIT_APARTMENT => 'Apto',
    ];

    /** "Torre 3 · Apto 401". Vacío si no hay ningún dato. */
    public static function label(?string $groupingType, ?string $groupingValue, ?string $unitType, ?string $unitNumber): string
    {
        $partes = [];
        $groupingValue = trim((string) $groupingValue);
        $unitNumber = trim((string) $unitNumber);

        if ($groupingValue !== '') {
            $partes[] = trim((self::GROUPING_TYPES[$groupingType] ?? self::GROUPING_TYPES[self::GROUPING_BLOCK]) . ' ' . $groupingValue);
        }

        if ($unitNumber !== '') {
            $unitType = $unitType ?: self::UNIT_APARTMENT;
            $partes[] = (self::UNIT_SHORT[$unitType] ?? self::UNIT_TYPES[$unitType] ?? 'Unidad') . ' ' . $unitNumber;
        }

        return implode(' · ', $partes);
    }

    /**
     * Tipos de agrupación que se consideran el mismo al comparar direcciones.
     * Torre y Bloque son equivalentes: hasta el sprint 7, `apartments` solo
     * conocía "bloque" y el inventario solo "torre".
     *
     * @return array<int, string>|null null = sin agrupación
     */
    public static function equivalentGroupings(?string $groupingType): ?array
    {
        if ($groupingType === null || $groupingType === '') {
            return null;
        }

        return in_array($groupingType, [self::GROUPING_TOWER, self::GROUPING_BLOCK], true)
            ? [self::GROUPING_TOWER, self::GROUPING_BLOCK]
            : [$groupingType];
    }
}
