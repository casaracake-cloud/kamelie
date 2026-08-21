<?php
require __DIR__.'/backend/vendor/autoload.php';
$app = require_once __DIR__.'/backend/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$prices = [
    'Harina' => 7.00,
    'Azúcar morena' => 7.22,
    'Huevo' => 0.72,
    'Vainilla' => 20.00,
    'Mantequilla' => 35.00,
    'Polvo de hornear' => 40.00,
    'Bicarbonato' => 40.00,
    'Maicena' => 10.00,
    'Chocolate chip' => 60.00,
    'Chocolate moneda' => 64.67,
    'Chocolate picado' => 80.00,
    'Chocolate blanco monedas' => 50.00,
    'Cocoa' => 75.00,
    'Chocolate en barra' => 50.00,
    'Azúcar blanca' => 6.00,
    'Esencia de coco' => 10.00,
    'Aceite' => 17.00,
    'Leche pil' => 9.00,
    'Leche deslactosada' => 9.90,
    'Crema de leche' => 45.50,
    'Leche light' => 9.50,
    'Leche evaporada' => 40.50,
    'Leche condensada' => 31.90,
    'Sal' => 2.00,
    'Colorante rojo' => 550.00,
    'Zumo de limón' => 50.00,
    'Frutilla' => 15.00,
    'Arándanos' => 120.00,
    'Frambuesas' => 65.00,
    'Maracuyá' => 28.00,
    'Queso crema' => 93.00,
    'Coco rallado húmedo' => 70.00,
    'Gelatina de fresa' => 30.00,
    'Gelatina sin sabor' => 125.00,
    'Maní' => 30.00,
    'Café iguazú' => 450.00,
    'Oreo' => 97.00,
    'Vinagre' => 15.00,
    'Agua' => 0.20,
    'Ralladura de limón' => 150.00,
    'Leche en polvo' => 90.00,
    'Pistacho pelado' => 480.00,
    'Pasta de pistacho' => 210.00,
    'Expreso BV' => 150.00,
    'Yemas' => 0.45,
    'Claras' => 0.45,
];

foreach ($prices as $name => $price) {
    \App\Modules\Catalog\Infrastructure\Models\ProductModel::where('name', $name)->update(['base_price' => $price]);
}
echo "Prices updated successfully.\n";
