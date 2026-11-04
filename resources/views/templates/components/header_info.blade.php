<div class="grid grid-cols-2 gap-4 text-sm">
    <div>
        <p><strong>Asesor:</strong> {{ $inventario->nombre_asesor ?? 'Juan Pérez' }}</p>
        <p><strong>Fecha:</strong> {{ $inventario->fecha ?? now()->format('Y-m-d') }}</p>
        <p><strong>Contrato Nº:</strong> {{ $inventario->numero_contrato ?? 'CTR-001' }}</p>
        <p><strong>FMI:</strong> {{ $inventario->fmi ?? '12345' }}</p>
    </div>
    <div>
        <p><strong>Arrendatario:</strong> {{ $inventario->arrendatario ?? 'Nombre Arrendatario' }}</p>
        <p><strong>Identificación:</strong> {{ $inventario->numero_identificacion_arrendatario ?? '123456789' }}</p>
        <p><strong>Inmueble / Apto:</strong> {{ $inventario->numero_apartamento ?? '101' }} - Torre {{ $inventario->torre ?? '1' }}</p>
    </div>
</div>