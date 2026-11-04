<?php

namespace App\Config;

/**
 * Define las plantillas predefinidas por tipo de propiedad
 * Ejemplo: Apartamento Tipo E = 3 hab + 2 baños adicionales
 * 
 * El usuario también puede crear plantillas custom
 */
class TemplatePresets
{
    public static function getPresets(): array
    {
        return [
            'Apartamento' => [
                'Tipo A' => [
                    'nombre' => 'Apartamento Tipo A',
                    'secciones_comunes' => [
                        'entrada',
                        'hall',
                        'cocina',
                        'alcoba_principal',
                        'bano_principal',
                    ],
                    'habitaciones_adicionales' => 1,
                    'banos_adicionales' => 1,
                ],
                'Tipo C' => [
                    'nombre' => 'Apartamento Tipo C',
                    'secciones_comunes' => [
                        'entrada',
                        'hall',
                        'cocina',
                        'alcoba_principal',
                        'bano_principal',
                    ],
                    'habitaciones_adicionales' => 1,
                    'banos_adicionales' => 2,
                ],
                'Tipo E' => [
                    'nombre' => 'Apartamento Tipo E',
                    'secciones_comunes' => [
                        'entrada',
                        'hall',
                        'cocina',
                        'alcoba_principal',
                        'bano_principal',
                    ],
                    'habitaciones_adicionales' => 3,
                    'banos_adicionales' => 2,
                ],
            ],
            'Casa' => [
                'Pequeña' => [
                    'nombre' => 'Casa Pequeña',
                    'secciones_comunes' => [
                        'entrada',
                        'hall',
                        'cocina',
                        'alcoba_principal',
                        'bano_principal',
                        'patio',
                    ],
                    'habitaciones_adicionales' => 1,
                    'banos_adicionales' => 1,
                ],
                'Grande' => [
                    'nombre' => 'Casa Grande',
                    'secciones_comunes' => [
                        'entrada',
                        'hall',
                        'cocina',
                        'alcoba_principal',
                        'bano_principal',
                        'estudio',
                        'patio',
                    ],
                    'habitaciones_adicionales' => 3,
                    'banos_adicionales' => 2,
                ],
            ],
        ];
    }

    /**
     * Obtiene un preset específico
     */
    public static function getPreset(string $tipoPropiedad, string $subtipo): ?array
    {
        $presets = self::getPresets();
        return $presets[$tipoPropiedad][$subtipo] ?? null;
    }

    /**
     * Obtiene todos los subtipos para un tipo de propiedad
     */
    public static function getSubtiposByTipo(string $tipoPropiedad): array
    {
        $presets = self::getPresets();
        return array_keys($presets[$tipoPropiedad] ?? []);
    }

    /**
     * Obtiene todos los tipos de propiedad disponibles
     */
    public static function getTiposPropiedad(): array
    {
        return array_keys(self::getPresets());
    }
}