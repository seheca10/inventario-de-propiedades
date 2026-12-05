<?php

namespace App\Services;

use App\Models\Propiedad;

class SeccionFields
{
    /**
     * Mapa de secciones con sus campos correspondientes en la tabla propiedads
     */
    private static array $seccionCamposMap = [
        'entrada' => [
            'puerta_principal',
            'cerradura_puerta',
            'otras_puertas',
            'ventana',
            'pisos',
            'paredes',
            'techos',
            'tomas_electricas',
            'interruptores',
            'lamparas',
            'timbre',
            'persianas',
            'tipo_material_persianas',
            'escaleras',
            'citofonos',
            'rosetas',
            'caja_de_fusibles',
            'otros',
        ],
        'hall' => [
            'puerta_hall',
            'ventana_hall',
            'cortinas_hall',
            'pisos_hall',
            'paredes_hall',
            'techos_hall',
            'tomas_electricas_hall',
            'interruptores_hall',
            'lamparas_hall',
            'bombillos_hall',
            'muebles_hall',
            'ventiladores_de_techo_hall',
            'anjeos_hall',
            'aires_acondicionados_hall',
            'iluminacion_balcon',
            'vidrio_balcon',
            'baranda_balcon',
            'piso_balcon',
            'paredes_balcon',
            'detecto_de_humo_hall',
            'otros_hall',
        ],
        'cocina' => [
            'puerta_cocina',
            'ventana_cocina',
            'cortinas_cocina',
            'paredes_cocina',
            'pisos_cocina',
            'techos_cocina',
            'tomas_electricas_cocina',
            'lamparas_cocina',
            'bombillos_cocina',
            'interruptores_cocina',
            'instalacion_gas_cocina',
            'lavaplatos_cocina',
            'grifeteria_cocina',
            'estufa_cocina',
            'horno_cocina',
            'meson_cocina',
            'muebles_cocina',
            'puertas_muebles_cocina',
            'cerraduras_muebles_cocina',
            'llaves_muebles_cocina',
            'cajones_muebles_cocina',
            'entrepanos_muebles_cocina',
            'calentador_cocina',
            'campana_extractora_cocina',
            'otros_cocina',
        ],
        'alcoba_principal' => [
            'puerta_alcoba_principal',
            'cerradura_alcoba_principal',
            'llaves_alcoba_principal',
            'ventana_alcoba_principal',
            'cortinas_alcoba_principal',
            'pisos_alcoba_principal',
            'paredes_alcoba_principal',
            'techos_alcoba_principal',
            'tomas_electricas_alcoba_principal',
            'interruptores_alcoba_principal',
            'lamparas_alcoba_principal',
            'bombillos_alcoba_principal',
            'closet_alcoba_principal',
            'puertas_alcoba_principal',
            'ventiladores_alcoba_principal',
        ],
        'bano_principal' => [
            'puerta_bano_principal',
            'ventana_bano_principal',
            'lavamanos_bano_principal',
            'meson_bano_principal',
            'mueble_bano_principal',
            'sanitario_bano_principal',
            'toallero_bano_principal',
            'jabonera_bano_principal',
            'cepillero_bano_principal',
            'espejos_bano_principal',
            'paredes_bano_principal',
            'techos_bano_principal',
            'lamparas_bano_principal',
            'interruptores_bano_principal',
            'bombillos_bano_principal',
            'soporte_papel_higienico_bano_principal',
            'portavasos_bano_principal',
            'ducha_bano_principal',
            'divisiones_bano_principal',
            'otros_bano_principal',
        ],
        'habitacion_adicional' => [
            'puerta',
            'cerradura',
            'llaves',
            'ventana',
            'vidrio',
            'rieles',
            'cortinas',
            'rejas',
            'pisos',
            'paredes',
            'techos',
            'aires_acondicionados',
            'ventiladores',
            'anjeos',
            'tomacorrientes',
            'tomas_television',
            'interruptores',
            'rosetas',
            'lamparas',
            'bombillos',
            'guarda_escobas',
            'closet',
            'entrepanos',
            'puertas',
            'cajones',
            'otros',
        ],
        'bano_adicional' => [
            'puerta',
            'cerradura',
            'llaves',
            'ventana',
            'lavamanos',
            'meson',
            'mueble',
            'puertas',
            'cerraduras',
            'gabinete',
            'entrepanos',
            'sanitario',
            'toallero',
            'jabonera',
            'cepillero',
            'espejos',
            'paredes',
            'techos',
            'lamparas',
            'interruptores',
            'bombillos',
            'soporte_papel_higienico',
            'rejillas_desague',
            'portavasos',
            'ducha',
            'divisiones',
            'otros',
        ],
        'balcon' => [
            'baranda',
            'pasamanos',
            'piso',
            'desague',
            'puerta_ventana',
            'rieles',
            'luminaria_exterior',
            'otros',
        ],
        'patio' => [
            'lavadero',
            'griferia',
            'punto_hidraulico_lavadora',
            'calentador_agua',
            'pisos',
            'desagues',
            'otros',
        ],
        'estudio' => [
            'muros',
            'pintura',
            'pisos',
            'puntos_red',
            'puntos_datos',
            'luminarias',
            'interruptores',
            'tomacorrientes',
            'otros',
        ],
    ];

    /**
     * Obtiene los campos para una sección específica con sus valores por defecto
     */
    public static function getFieldsForSection(string $tipo): array
    {
        $campos = self::getAllSectionFields();
        return $campos[$tipo] ?? [];
    }

    /**
     * Obtiene todos los campos de todas las secciones con valores por defecto
     */
    public static function getAllSectionFields(): array
    {
        $resultado = [];
        
        foreach (self::$seccionCamposMap as $seccion => $campos) {
            $resultado[$seccion] = self::formatCampos($campos);
        }
        
        return $resultado;
    }

    /**
     * Formatea los campos para incluir metadatos
     */
    private static function formatCampos(array $campos): array
    {
        $formateados = [];
        
        foreach ($campos as $campo) {
            $formateados[$campo] = [
                'nombre' => self::formatNombreCampo($campo),
                'valor' => 'Bueno',
                'obligatorio' => $campo !== 'otros' && !str_contains($campo, 'otros'),
                'tipo' => 'string',
                'opciones' => ['Bueno', 'Regular', 'Malo', 'N/A'],
                'descripcion' => ''
            ];
        }
        
        return $formateados;
    }

    /**
     * Convierte el nombre del campo de snake_case a un formato legible
     */
    public static function formatNombreCampo(string $campo): string
    {
        // Eliminar sufijos comunes para el display
        $campo = preg_replace('/_(hall|cocina|principal|alcoba|bano|habitacion)$/', '', $campo);
        
        // Convertir snake_case a Title Case
        $nombre = ucwords(str_replace('_', ' ', $campo));
        
        // Capitalizar mejor algunas palabras
        $nombre = str_replace('N A', 'N/A', $nombre);
        
        return $nombre;
    }

    /**
     * Obtiene los campos directamente desde el modelo Propiedad
     */
    public static function getFieldsFromModel(string $seccion): array
    {
        $propiedad = new Propiedad();
        $fillable = $propiedad->getFillable();
        
        $camposSeccion = self::$seccionCamposMap[$seccion] ?? [];
        
        // Filtrar solo los campos que existen en el modelo
        $camposValidos = array_filter($camposSeccion, function($campo) use ($fillable) {
            return in_array($campo, $fillable);
        });
        
        return self::formatCampos(array_values($camposValidos));
    }

    /**
     * Obtiene la lista de secciones disponibles
     */
    public static function getSeccionesDisponibles(): array
    {
        return [
            'entrada' => 'Entrada Principal',
            'hall' => 'Sala, Comedor y Hall',
            'cocina' => 'Cocina',
            'alcoba_principal' => 'Alcoba Principal',
            'bano_principal' => 'Baño Alcoba Principal',
            'habitacion_adicional' => 'Habitación Adicional',
            'bano_adicional' => 'Baño Adicional / Social',
            'balcon' => 'Balcón / Terraza',
            'patio' => 'Patio / Zona de Ropas',
            'estudio' => 'Estudio / Hall de TV',
        ];
    }

    /**
     * Obtiene los campos que son diferentes entre el Service y el Modelo
     */
    public static function getCamposFaltantesEnModelo(): array
    {
        $propiedad = new Propiedad();
        $fillable = $propiedad->getFillable();
        $faltantes = [];
        
        foreach (self::$seccionCamposMap as $seccion => $campos) {
            foreach ($campos as $campo) {
                if (!in_array($campo, $fillable)) {
                    $faltantes[$seccion][] = $campo;
                }
            }
        }
        
        return $faltantes;
    }

    /**
     * Obtiene los campos que están en el modelo pero no en el Service
     */
    public static function getCamposExtraEnModelo(): array
    {
        $propiedad = new Propiedad();
        $fillable = $propiedad->getFillable();
        $camposService = [];
        
        foreach (self::$seccionCamposMap as $campos) {
            $camposService = array_merge($camposService, $campos);
        }
        
        $camposService = array_unique($camposService);
        $extras = array_diff($fillable, $camposService);
        
        return array_values($extras);
    }
}