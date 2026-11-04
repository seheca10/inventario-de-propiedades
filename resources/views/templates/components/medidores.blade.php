<table class="w-full text-sm border-collapse border">
    <thead>
        <tr class="bg-gray-100 border-b">
            <th class="p-2 border text-left">Servicio</th>
            <th class="p-2 border text-left">Lectura</th>
            <th class="p-2 border text-left">Evidencia Fotográfica</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="p-2 border">Energía (Luz)</td>
            <td class="p-2 border">{{ $inventario->lectura_medidor_luz ?? 'N/A' }}</td>
            <td class="p-2 border">[Imagen Medidor Luz]</td>
        </tr>
        <tr>
            <td class="p-2 border">Agua</td>
            <td class="p-2 border">{{ $inventario->lectura_medidor_agua ?? 'N/A' }}</td>
            <td class="p-2 border">[Imagen Medidor Agua]</td>
        </tr>
        <tr>
            <td class="p-2 border">Gas</td>
            <td class="p-2 border">{{ $inventario->lectura_medidor_gas ?? 'N/A' }}</td>
            <td class="p-2 border">[Imagen Medidor Gas]</td>
        </tr>
    </tbody>
</table>