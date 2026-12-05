<?php

namespace App\Support;

use App\Models\Inventario;
use App\Services\Inventarios\InventarioFormulario;

/**
 * Utilidades para el documento del inventario (vista HTML y PDF), que comparten
 * la misma plantilla: inventarios/documento/cuerpo.
 */
class DocumentoInventario
{
    private const LOGO = 'assets/images/LOGO-3D-PAGINA-CARTAGENA-NORTE-color.png';

    /** Estado normalizado → clase CSS del documento. */
    private const CLASES_ESTADO = [
        'bueno' => 'estado-bueno',
        'regular' => 'estado-regular',
        'malo' => 'estado-malo',
        'n/a' => 'estado-na',
        'na' => 'estado-na',
    ];

    /**
     * Fuente de una imagen guardada en el disco "public".
     *
     * En el PDF se incrusta en base64 desde el disco: DomPDF no tiene que
     * descargar la URL pública del propio servidor (falla detrás de proxies o
     * certificados y es lento con muchas fotos). En la vista HTML se usa la URL.
     * Devuelve null si el archivo no existe, para no imprimir una imagen rota.
     */
    public static function imagen(?string $ruta, bool $paraPdf): ?string
    {
        if (! $ruta) {
            return null;
        }

        $relativa = ltrim(preg_replace('#^(public/|storage/)#', '', $ruta), '/');

        return self::fuente(storage_path('app/public/' . $relativa), asset('storage/' . $relativa), $paraPdf);
    }

    /**
     * Logo de la inmobiliaria desde public/ (antes se descargaba del sitio web).
     */
    public static function logo(bool $paraPdf): ?string
    {
        return self::fuente(public_path(self::LOGO), asset(self::LOGO), $paraPdf);
    }

    /**
     * Valor de inspección con su color: Bueno, Regular, Malo o N/A.
     * Los textos libres (p. ej. material de persianas) se muestran sin color.
     */
    public static function estado($valor): string
    {
        $texto = trim((string) ($valor ?? ''));
        $clase = self::CLASES_ESTADO[mb_strtolower($texto)] ?? '';

        return '<span class="valor ' . $clase . '">' . e($texto === '' ? '—' : $texto) . '</span>';
    }

    /**
     * Código legible del inventario (INV-000123).
     */
    public static function codigo(Inventario $inventario): string
    {
        return sprintf('INV-%06d', $inventario->id);
    }

    /**
     * Conteo de estados de toda la inspección, para el resumen del documento.
     *
     * @return array{Bueno: int, Regular: int, Malo: int, 'N/A': int, total: int}
     */
    public static function resumen(Inventario $inventario): array
    {
        $conteo = ['Bueno' => 0, 'Regular' => 0, 'Malo' => 0, 'N/A' => 0];

        if (! $inventario->propiedad && $inventario->seccionesExtra->isEmpty()) {
            return $conteo + ['total' => 0];
        }

        $estado = app(InventarioFormulario::class)->desdeInventario($inventario);

        foreach ($estado['valores'] as $campos) {
            foreach ($campos as $campo => $valor) {
                if (isset($conteo[$valor]) && ! in_array($campo, InventarioFormulario::CAMPOS_TEXTO, true)) {
                    $conteo[$valor]++;
                }
            }
        }

        return $conteo + ['total' => array_sum($conteo)];
    }

    /**
     * Fecha legible (dd/mm/aaaa). inventarios.fecha es texto y en v1 trae
     * formatos distintos; si no se puede interpretar, se muestra tal cual.
     */
    public static function fecha($valor): string
    {
        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('d/m/Y');
        }

        $texto = trim((string) ($valor ?? ''));

        if ($texto === '') {
            return '—';
        }

        try {
            return \Illuminate\Support\Carbon::parse($texto)->format('d/m/Y');
        } catch (\Throwable $e) {
            return $texto;
        }
    }

    /**
     * Firma guardada (base64 puro) → data URI con el tipo real de imagen.
     * Antes se asumía PNG aunque se hubiera subido un JPG.
     */
    public static function firma(?string $base64): ?string
    {
        if (! $base64) {
            return null;
        }

        $binario = base64_decode($base64, true);

        if ($binario === false || $binario === '') {
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($binario) ?: 'image/png';

        return str_starts_with($mime, 'image/') ? 'data:' . $mime . ';base64,' . $base64 : null;
    }

    public static function version(): string
    {
        return (string) config('app.version', '2.0');
    }

    private static function fuente(string $archivo, string $url, bool $paraPdf): ?string
    {
        if (! is_file($archivo)) {
            return null;
        }

        if (! $paraPdf) {
            return $url;
        }

        $mime = mime_content_type($archivo) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($archivo));
    }
}
