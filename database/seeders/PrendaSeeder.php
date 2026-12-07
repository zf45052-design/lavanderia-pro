<?php

namespace Database\Seeders;

use App\Models\Prenda;
use Illuminate\Database\Seeder;

// Catálogo inicial de prendas con precios de referencia (Bs).
// Ejecutar con: php artisan db:seed --class=PrendaSeeder
// Si una prenda ya existe sin precios, se le ponen estos; si ya tiene precios, no se tocan.
class PrendaSeeder extends Seeder
{
    public function run(): void
    {
        // nombre, categoría, lavado, planchado, lavado y planchado, unidad
        $prendas = [
            ['Ropa por kilo', 'Por kilo', 10, 0, 18, 'kg'],
            ['Camisa', 'Ropa diaria', 5, 4, 8, 'pza'],
            ['Pantalón', 'Ropa diaria', 6, 4, 9, 'pza'],
            ['Polera', 'Ropa diaria', 4, 3, 6, 'pza'],
            ['Jean', 'Ropa diaria', 7, 4, 10, 'pza'],
            ['Terno', 'Ropa formal', 25, 15, 35, 'pza'],
            ['Vestido', 'Ropa formal', 15, 10, 22, 'pza'],
            ['Corbata', 'Ropa formal', 5, 4, 8, 'pza'],
            ['Chamarra', 'Abrigos', 20, 0, 25, 'pza'],
            ['Abrigo', 'Abrigos', 25, 12, 32, 'pza'],
            ['Chompa', 'Abrigos', 10, 5, 14, 'pza'],
            ['Sábana', 'Ropa de cama', 8, 6, 12, 'pza'],
            ['Frazada', 'Ropa de cama', 25, 0, 25, 'pza'],
            ['Edredón', 'Ropa de cama', 35, 0, 35, 'pza'],
            ['Cortina', 'Hogar', 15, 8, 20, 'pza'],
            ['Blusa de seda', 'Delicados', 10, 6, 14, 'pza'],
        ];

        foreach ($prendas as [$nombre, $categoria, $lavado, $planchado, $ambos, $unidad]) {
            $prenda = Prenda::firstOrCreate(
                ['nombre' => $nombre],
                ['categoria' => $categoria, 'activo' => true]
            );

            $sinPrecios = (float) $prenda->precio_lavado == 0
                && (float) $prenda->precio_planchado == 0
                && (float) $prenda->precio_lavado_planchado == 0;

            if ($sinPrecios) {
                $prenda->update([
                    'precio_lavado' => $lavado,
                    'precio_planchado' => $planchado,
                    'precio_lavado_planchado' => $ambos,
                    'unidad' => $unidad,
                ]);
            }
        }
    }
}
