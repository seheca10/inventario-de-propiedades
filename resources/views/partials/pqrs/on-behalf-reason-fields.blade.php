{{-- Motivo para actuar en nombre de otra parte. Variables: $prefijo (ids únicos por modal), $motivos. --}}
<div class="form-group mt-3 mb-2">
    <label for="{{ $prefijo }}-on-behalf-reason" class="font-weight-bold">Motivo <span class="text-danger">*</span></label>
    <select id="{{ $prefijo }}-on-behalf-reason" name="on_behalf_reason" class="form-control" required>
        <option value="">Selecciona el motivo</option>
        @foreach ($motivos as $motivo)
            <option value="{{ $motivo }}">{{ $motivo }}</option>
        @endforeach
        <option value="Otro">Otro</option>
    </select>
</div>
<div class="form-group mb-0">
    <label for="{{ $prefijo }}-on-behalf-detail" class="small text-muted mb-1">Detalle (obligatorio si eliges "Otro")</label>
    <input type="text" id="{{ $prefijo }}-on-behalf-detail" name="on_behalf_detail" class="form-control form-control-sm" maxlength="200"
           placeholder="Ej. Lo confirmó por llamada el 4 de diciembre">
</div>
