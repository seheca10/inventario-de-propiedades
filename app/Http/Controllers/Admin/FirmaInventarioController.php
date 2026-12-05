<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FirmaInventario;
use App\Models\Inventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;

class FirmaInventarioController extends Controller
{
    // ─── Guardar firmas ───────────────────────────────────────────────────────
    /** Tamaño máximo de una firma dibujada, ya decodificada (bytes). */
    private const MAX_FIRMA_DIGITAL = 1_500_000;

    public function store(Request $request)
    {
        $request->validate(['inventario_id' => 'required|exists:inventarios,id']);
        $inventario = Inventario::findOrFail($request->inventario_id);
        $this->authorize('update', $inventario);

        $request->validate([
            'tipo_firma_arrendatario'   => 'required|in:digital,imagen',
            'tipo_firma_arrendador'     => 'required|in:digital,imagen',
            'firma_arrendatario'        => 'required_if:tipo_firma_arrendatario,digital|nullable|string',
            'firma_arrendador'          => 'required_if:tipo_firma_arrendador,digital|nullable|string',
            'imagen_firma_arrendatario' => 'required_if:tipo_firma_arrendatario,imagen|nullable|image|mimes:png,jpg,jpeg|max:2048',
            'imagen_firma_arrendador'   => 'required_if:tipo_firma_arrendador,imagen|nullable|image|mimes:png,jpg,jpeg|max:2048',
            'acepta_terminos'           => 'accepted',
        ], [
            'firma_arrendatario.required_if'        => 'Falta la firma del arrendatario.',
            'firma_arrendador.required_if'          => 'Falta la firma del arrendador.',
            'imagen_firma_arrendatario.required_if' => 'Sube la imagen de la firma del arrendatario.',
            'imagen_firma_arrendador.required_if'   => 'Sube la imagen de la firma del arrendador.',
            'acepta_terminos.accepted'              => 'Las partes deben aceptar el contenido del inventario antes de firmar.',
        ]);

        $firmas = [];
        foreach (['arrendatario', 'arrendador'] as $parte) {
            $firmas["firma_{$parte}"] = $this->procesarFirma($request, $parte, $request->input("tipo_firma_{$parte}"));
        }

        DB::transaction(function () use ($inventario, $firmas) {
            FirmaInventario::updateOrCreate(['inventario_id' => $inventario->id], $firmas);
            $inventario->update(['estado' => 1]);
        });

        return redirect()->route('view-document', $inventario)
            ->with('success', 'El inventario quedó firmado. Revisa el documento final o descárgalo en PDF.');
    }

    /**
     * Devuelve la firma en base64 puro (sin prefijo data:), lista para el documento.
     * Rechaza con un error de validación lo que no sea una imagen real: antes se
     * guardaba cualquier texto y el documento mostraba una imagen rota.
     */
    private function procesarFirma(Request $request, string $parte, string $tipo): string
    {
        if ($tipo === 'imagen') {
            return base64_encode(file_get_contents($request->file("imagen_firma_{$parte}")->getRealPath()));
        }

        $base64 = str_replace(' ', '+', preg_replace('#^data:image/[\w.+-]+;base64,#', '', (string) $request->input("firma_{$parte}")));
        $binario = base64_decode($base64, true);

        $esPng = $binario !== false
            && strlen($binario) <= self::MAX_FIRMA_DIGITAL
            && (new \finfo(FILEINFO_MIME_TYPE))->buffer($binario) === 'image/png'
            && @getimagesizefromstring($binario) !== false;

        if (! $esPng) {
            throw ValidationException::withMessages([
                "firma_{$parte}" => "La firma del {$parte} no es válida. Bórrala y vuelve a firmar.",
            ]);
        }

        return base64_encode($binario);
    }

    // ─── Vistas ───────────────────────────────────────────────────────────────
    public function signDocument(Inventario $inventario)
    {
        $this->authorize('update', $inventario);

        return view('inventarios.sign-document', ['inventario' => $inventario->load('firma')]);
    }

    public function viewSignedDocument(Inventario $inventario)
    {
        return view('inventarios.view-document', ['inventario' => $this->conRelaciones($inventario), 'paraPdf' => false]);
    }

    // ─── Exportar PDF ─────────────────────────────────────────────────────────
    public function exportToPdf(Inventario $inventario)
    {
        // paraPdf: logo, fotos y firmas se incrustan desde disco (ver App\Support\DocumentoInventario).
        $pdf = Pdf::loadView('inventarios.download-file', ['inventario' => $this->conRelaciones($inventario), 'paraPdf' => true])
            ->setPaper('a4', 'portrait');

        // Numeración "Página X de Y" en cada hoja (requiere renderizar primero).
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            $canvas->get_width() - 105,
            $canvas->get_height() - 28,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('Helvetica'),
            7.5,
            [0.54, 0.56, 0.61]
        );

        $filename = sprintf(
            '%s-%s.pdf',
            \App\Support\DocumentoInventario::codigo($inventario),
            \Illuminate\Support\Str::slug($inventario->arrendatario ?: 'inventario')
        );

        return $pdf->download($filename);
    }

    /**
     * Carga de una vez lo que el documento muestra (evita consultas por sección).
     */
    private function conRelaciones(Inventario $inventario): Inventario
    {
        return $inventario->load([
            'firma',
            'observaciones',
            'seccionesExtra',
            'residentes',
            'vehiculos',
            'propiedad.habitaciones',
            'propiedad.banosAdicionales',
            'propiedad.observacionesHabitaciones',
            'incidents.ticket:id,ticket_number',
        ]);
    }
}