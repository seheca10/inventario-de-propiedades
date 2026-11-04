<?php

namespace App\Support;

/**
 * Utilidades para el documento del inventario (vista HTML y PDF).
 */
class DocumentoInventario
{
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
        $archivo = storage_path('app/public/' . $relativa);

        if (! is_file($archivo)) {
            return null;
        }

        if (! $paraPdf) {
            return asset('storage/' . $relativa);
        }

        $mime = mime_content_type($archivo) ?: 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($archivo));
    }
}
