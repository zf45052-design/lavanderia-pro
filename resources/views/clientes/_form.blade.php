{{-- Campos del formulario de cliente (registrar y editar) --}}
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Nombre completo</label>
        <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
               value="{{ old('nombre', $cliente->nombre ?? '') }}" maxlength="255" required>
        @error('nombre')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control @error('telefono') is-invalid @enderror"
               value="{{ old('telefono', $cliente->telefono ?? '') }}" maxlength="255">
        @error('telefono')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Dirección</label>
        <input type="text" name="direccion" class="form-control @error('direccion') is-invalid @enderror"
               value="{{ old('direccion', $cliente->direccion ?? '') }}" maxlength="255">
        @error('direccion')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
