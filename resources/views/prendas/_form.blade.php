{{-- Campos del formulario de prenda (registrar y editar) --}}
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Nombre</label>
        <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror"
               placeholder="Ej.: Camisa" maxlength="100"
               value="{{ old('nombre', $prenda->nombre ?? '') }}" required>
        @error('nombre')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Categoría</label>
        <input type="text" name="categoria" list="lista_categorias"
               class="form-control @error('categoria') is-invalid @enderror"
               placeholder="Ej.: Ropa formal" maxlength="100"
               value="{{ old('categoria', $prenda->categoria ?? '') }}">
        <datalist id="lista_categorias">
            <option value="Ropa diaria">
            <option value="Ropa formal">
            <option value="Ropa de cama">
            <option value="Abrigos">
            <option value="Delicados">
            <option value="Por kilo">
        </datalist>
    </div>

    <div class="col-md-4">
        <label class="form-label">Se cobra</label>
        <select name="unidad" class="form-select">
            @foreach (\App\Models\Prenda::UNIDADES as $clave => $texto)
                <option value="{{ $clave }}" @selected(old('unidad', $prenda->unidad ?? 'pza') === $clave)>{{ $texto }}</option>
            @endforeach
        </select>
    </div>

    <!-- Precios por servicio: se cargan solos en la caja rápida -->
    @foreach (['precio_lavado' => 'Lavado', 'precio_planchado' => 'Planchado', 'precio_lavado_planchado' => 'Lavado y planchado'] as $campo => $texto)
        <div class="col-md-4">
            <label class="form-label">Precio {{ mb_strtolower($texto) }}</label>
            <div class="input-group">
                <input type="number" name="{{ $campo }}" class="form-control @error($campo) is-invalid @enderror"
                       min="0" step="0.5" required value="{{ old($campo, isset($prenda) ? (float) $prenda->{$campo} : 0) }}">
                <span class="input-group-text">Bs</span>
            </div>
        </div>
    @endforeach

    <div class="col-md-8">
        <label class="form-label">Descripción</label>
        <input type="text" name="descripcion" class="form-control"
               placeholder="Cuidados especiales, material, etc." value="{{ old('descripcion', $prenda->descripcion ?? '') }}">
    </div>

    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo"
                   @checked(old('activo', $prenda->activo ?? true))>
            <label class="form-check-label" for="activo">Activa (aparece en la caja rápida)</label>
        </div>
    </div>
</div>
