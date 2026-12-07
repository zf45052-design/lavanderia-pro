<?php

// Mensajes de validación en español.
// Las reglas que no estén aquí se muestran en inglés (idioma de respaldo).

return [
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'numeric' => 'El campo :attribute debe ser un número.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'exists' => 'El :attribute seleccionado no existe.',
    'in' => 'El :attribute seleccionado no es válido.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'after_or_equal' => 'La :attribute debe ser igual o posterior a la :date.',
    'email' => 'El campo :attribute debe ser un correo válido.',
    'unique' => 'Ese :attribute ya está registrado.',
    'confirmed' => 'Las contraseñas no coinciden.',
    'current_password' => 'La contraseña actual es incorrecta.',
    'max' => [
        'numeric' => 'El campo :attribute no debe ser mayor que :max.',
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],
    'min' => [
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],

    'attributes' => [
        'nombre' => 'nombre',
        'telefono' => 'teléfono',
        'direccion' => 'dirección',
        'cliente_id' => 'cliente',
        'descripcion_prendas' => 'descripción de las prendas',
        'servicio' => 'servicio',
        'cantidad' => 'cantidad',
        'precio_unitario' => 'precio por unidad',
        'fecha_recepcion' => 'fecha de recepción',
        'fecha_entrega' => 'fecha de entrega',
        'observaciones' => 'observaciones',
        'estado' => 'estado',
        'categoria' => 'categoría',
        'descripcion' => 'descripción',
        'name' => 'nombre',
        'email' => 'correo',
        'password' => 'contraseña',
        'password_actual' => 'contraseña actual',    ],
];
