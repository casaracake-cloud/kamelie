<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('kamelie:provision-default-roles', function () {
    $provisioner = app(\App\Modules\Authorization\Infrastructure\DefaultRoleProvisioner::class);
    $companies = \App\Modules\Organization\Infrastructure\Models\CompanyModel::cursor();

    foreach ($companies as $company) {
        $provisioner->provision($company->id);
        $this->info("Roles provisionados para {$company->name}");
    }
})->purpose('Crea los roles iniciales editables para las empresas existentes');

Artisan::command('kamelie:cargar-galletas-congeladas {--apply : Registra definitivamente la carga inicial}', function () {
    $items = [
        ['finales' => ['galleta sabor limon', 'galleta sabor limón', 'galleta de limon', 'galleta de limón'], 'congelada' => 'Galleta sabor limón congelada', 'cantidad' => 96],
        ['finales' => ['galleta triple chocolate'], 'congelada' => 'Galleta triple chocolate congelada', 'cantidad' => 79],
        ['finales' => ['galleta de oreo', 'galleta oreo'], 'congelada' => 'Galleta de oreo congelada', 'cantidad' => 120],
    ];

    $normalize = static fn (string $name): string => \Illuminate\Support\Str::of($name)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->toString();
    $finalProducts = [];

    foreach ($items as $item) {
        $wanted = array_map($normalize, $item['finales']);
        $product = \App\Modules\Catalog\Infrastructure\Models\ProductModel::query()
            ->where('product_type', 'FinishedGood')
            ->get()
            ->first(fn ($candidate) => in_array($normalize($candidate->name), $wanted, true));

        if (!$product) {
            $this->error("No se encontró el producto listo: {$item['finales'][0]}.");
            return 1;
        }
        $finalProducts[] = $product;
    }

    $companyId = $finalProducts[0]->company_id;
    if (collect($finalProducts)->contains(fn ($product) => $product->company_id !== $companyId)) {
        $this->error('Las galletas encontradas pertenecen a empresas distintas.');
        return 1;
    }

    $warehouse = \App\Modules\Organization\Infrastructure\Models\WarehouseModel::query()
        ->whereHas('branch', fn ($query) => $query->where('company_id', $companyId))
        ->orderBy('name')
        ->first();
    if (!$warehouse) {
        $this->error('No existe un almacén para esta empresa.');
        return 1;
    }

    $this->table(['Producto listo', 'Producto congelado interno', 'Cantidad inicial'], collect($items)->map(function ($item, $index) use ($finalProducts) {
        return [$finalProducts[$index]->name, $item['congelada'], $item['cantidad'] . ' un.'];
    })->all());
    $this->line("Almacén: {$warehouse->name}. No se descontará harina, huevos ni ningún otro insumo.");
    $this->warn('La carga inicial tendrá costo Bs. 0 porque no se proporcionó el costo histórico de las congeladas.');

    if (!$this->option('apply')) {
        $this->comment('Revisión terminada. Ejecuta de nuevo con --apply para registrar definitivamente.');
        return 0;
    }

    \Illuminate\Support\Facades\DB::transaction(function () use ($items, $finalProducts, $warehouse, $companyId, $normalize) {
        $receiveStock = app(\App\Modules\Inventory\Application\UseCases\ReceiveStockUseCase::class);

        foreach ($items as $index => $item) {
            $final = $finalProducts[$index];
            $frozen = \App\Modules\Catalog\Infrastructure\Models\ProductModel::query()
                ->where('company_id', $companyId)
                ->where('product_type', 'SemiFinished')
                ->get()
                ->first(fn ($candidate) => $normalize($candidate->name) === $normalize($item['congelada']));

            if (!$frozen) {
                $frozen = \App\Modules\Catalog\Infrastructure\Models\ProductModel::create([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'company_id' => $companyId,
                    'product_type' => 'SemiFinished',
                    'production_category' => 'Galletas congeladas',
                    'name' => $item['congelada'],
                    'category_id' => $final->category_id,
                    'brand_id' => $final->brand_id,
                    'base_unit_id' => $final->base_unit_id,
                    'type' => $final->type,
                    'description' => 'Stock interno congelado. Se transforma al hornear en ' . $final->name . '.',
                    'base_price' => 0,
                    'is_published' => false,
                ]);
            }

            $variant = \App\Modules\Catalog\Infrastructure\Models\VariantModel::firstOrCreate(
                ['product_id' => $frozen->id, 'name' => 'Estandar'],
                ['id' => (string) \Illuminate\Support\Str::uuid(), 'sku' => 'CONG-' . strtoupper(substr(str_replace('-', '', $frozen->id), 0, 8))]
            );

            $existingQuantity = (float) \App\Modules\Inventory\Infrastructure\Models\StockLevelModel::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('variant_id', $variant->id)
                ->value('quantity_on_hand');
            if ($existingQuantity > 0) {
                throw new \DomainException("{$item['congelada']} ya tiene {$existingQuantity} unidades en {$warehouse->name}. Se detuvo la carga para no duplicar stock.");
            }

            $receiveStock->execute(
                $warehouse->id,
                $variant->id,
                (float) $item['cantidad'],
                0,
                \App\Modules\Inventory\Domain\ValueObjects\MovementType::INITIAL,
                'initial_frozen_cookie_load',
                $frozen->id,
                'CONG-' . now()->format('Ymd')
            );

            $bakeBom = \App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel::query()
                ->where('product_id', $final->id)
                ->where('reference', 'HORNEADO: ' . $frozen->name)
                ->first();
            if (!$bakeBom) {
                $nextVersion = (int) \App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel::where('product_id', $final->id)->max('version') + 1;
                $bakeBom = \App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel::create([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'company_id' => $companyId,
                    'product_id' => $final->id,
                    'reference' => 'HORNEADO: ' . $frozen->name,
                    'version' => $nextVersion,
                    'base_quantity' => 1,
                    'status' => \App\Modules\Production\Domain\ValueObjects\BomStatus::ACTIVE,
                ]);
                \App\Modules\Production\Infrastructure\Models\BomComponentModel::create([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'bom_id' => $bakeBom->id,
                    'product_id' => $frozen->id,
                    'quantity' => 1,
                    'usage' => '1 unidad congelada por cada galleta horneada',
                ]);
            }
        }
    });

    $this->info('Listo. Se cargaron las congeladas y se habilitó Hornear para las tres galletas.');
    return 0;
})->purpose('Carga una sola vez las galletas congeladas existentes y crea sus recetas de horneado');
Artisan::command('kamelie:configurar-cafes-y-porciones {--apply : Crea definitivamente los productos y recetas}', function () {
    if (!\Illuminate\Support\Facades\Schema::hasColumn('products', 'sales_fulfillment')) {
        $this->error('Falta la migración sales_fulfillment. Ejecuta php artisan migrate --force antes de continuar.');
        return 1;
    }

    $normalize = static fn (string $value): string => \Illuminate\Support\Str::of($value)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->toString();
    $apply = (bool) $this->option('apply');
    $preview = [];

    foreach (\App\Modules\Organization\Infrastructure\Models\CompanyModel::cursor() as $company) {
        $companyId = $company->id;
        $products = \App\Modules\Catalog\Infrastructure\Models\ProductModel::query()->where('company_id', $companyId)->with('baseUnit')->get();
        if ($products->isEmpty()) {
            continue;
        }

        $findProduct = function (array $names) use ($products, $normalize) {
            $wanted = array_map($normalize, $names);
            return $products->first(fn ($product) => in_array($normalize($product->name), $wanted, true));
        };
        $findUnit = function (array $names) use ($companyId, $normalize) {
            $units = \App\Modules\Catalog\Infrastructure\Models\UnitModel::query()->where('company_id', $companyId)->get();
            $wanted = array_map($normalize, $names);
            return $units->first(fn ($unit) => in_array($normalize($unit->name), $wanted, true) || in_array($normalize((string) $unit->abbreviation), $wanted, true));
        };
        $ensureUnit = function (array $names, string $name, string $abbreviation) use ($findUnit, $companyId, $apply) {
            $unit = $findUnit($names);
            if ($unit || !$apply) {
                return $unit;
            }
            return \App\Modules\Catalog\Infrastructure\Models\UnitModel::create(['id' => (string) \Illuminate\Support\Str::uuid(), 'company_id' => $companyId, 'name' => $name, 'abbreviation' => $abbreviation]);
        };
        $category = \App\Modules\Catalog\Infrastructure\Models\CategoryModel::query()->where('company_id', $companyId)->where('name', 'Cafetería')->first();
        $brand = \App\Modules\Catalog\Infrastructure\Models\BrandModel::query()->where('company_id', $companyId)->where('name', 'Sin marca')->first();
        $unitEach = $ensureUnit(['unidades', 'unidad', 'un', 'uds'], 'Unidades', 'un');
        $unitKg = $ensureUnit(['kilogramos', 'kilogramo', 'kg'], 'Kilogramos', 'kg');
        $unitLiter = $ensureUnit(['litros', 'litro', 'l'], 'Litros', 'L');
        $unitMl = $ensureUnit(['mililitros', 'mililitro', 'ml'], 'Mililitros', 'ml');

        if (!$apply) {
            $preview[] = "{$company->name}: se crearán/actualizarán 9 bebidas directas y porciones de tortas (8, Duo 10).";
            continue;
        }
        $category ??= \App\Modules\Catalog\Infrastructure\Models\CategoryModel::create(['id' => (string) \Illuminate\Support\Str::uuid(), 'company_id' => $companyId, 'name' => 'Cafetería']);
        $brand ??= \App\Modules\Catalog\Infrastructure\Models\BrandModel::create(['id' => (string) \Illuminate\Support\Str::uuid(), 'company_id' => $companyId, 'name' => 'Sin marca']);
        $unitEach ??= $ensureUnit(['unidades'], 'Unidades', 'un');
        $unitKg ??= $ensureUnit(['kilogramos'], 'Kilogramos', 'kg');
        $unitLiter ??= $ensureUnit(['litros'], 'Litros', 'L');
        $unitMl ??= $ensureUnit(['mililitros'], 'Mililitros', 'ml');

        $ensureVariant = static function ($product): void {
            \App\Modules\Catalog\Infrastructure\Models\VariantModel::firstOrCreate(
                ['product_id' => $product->id, 'name' => 'Estandar'],
                ['id' => (string) \Illuminate\Support\Str::uuid(), 'sku' => 'SKU-' . strtoupper(substr(str_replace('-', '', $product->id), 0, 8))]
            );
        };
        $ensureRaw = function (array $aliases, string $name, $unit, string $description) use ($companyId, $category, $brand, $findProduct, $ensureVariant) {
            $product = $findProduct($aliases);
            if (!$product) {
                $product = \App\Modules\Catalog\Infrastructure\Models\ProductModel::create([
                    'id' => (string) \Illuminate\Support\Str::uuid(), 'company_id' => $companyId, 'product_type' => 'RawMaterial', 'production_category' => 'Cafetería',
                    'name' => $name, 'category_id' => $category->id, 'brand_id' => $brand->id, 'base_unit_id' => $unit->id, 'type' => 'physical',
                    'description' => $description, 'base_price' => 0, 'is_published' => false, 'sales_fulfillment' => 'stocked',
                ]);
            }
            $ensureVariant($product);
            return $product->fresh('baseUnit');
        };
        $ensureFinished = function (string $name, string $description) use ($companyId, $category, $brand, $unitEach, $ensureVariant, $normalize) {
            $product = \App\Modules\Catalog\Infrastructure\Models\ProductModel::query()->where('company_id', $companyId)->get()->first(fn ($candidate) => $normalize($candidate->name) === $normalize($name));
            if (!$product) {
                $product = \App\Modules\Catalog\Infrastructure\Models\ProductModel::create([
                    'id' => (string) \Illuminate\Support\Str::uuid(), 'company_id' => $companyId, 'product_type' => 'FinishedGood', 'production_category' => 'Bebidas',
                    'name' => $name, 'category_id' => $category->id, 'brand_id' => $brand->id, 'base_unit_id' => $unitEach->id, 'type' => 'physical',
                    'description' => $description, 'base_price' => 0, 'is_published' => true, 'sales_fulfillment' => 'made_to_order',
                ]);
            } else {
                $product->update(['product_type' => 'FinishedGood', 'is_published' => true, 'sales_fulfillment' => 'made_to_order']);
            }
            $ensureVariant($product);
            return $product;
        };
        $quantityInBaseUnit = static function ($product, float $amount, string $measure): float {
            $unit = \Illuminate\Support\Str::of(($product->baseUnit?->name ?? '') . ' ' . ($product->baseUnit?->abbreviation ?? ''))->ascii()->lower()->toString();
            if (($measure === 'g' && str_contains($unit, 'kg')) || ($measure === 'ml' && (str_contains($unit, 'litro') || preg_match('/\\bl\\b/', $unit)))) {
                return $amount / 1000;
            }
            return $amount;
        };
        $ensureBom = static function ($product, string $reference, float $baseQuantity, array $components): void {
            $bom = \App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel::query()->where('product_id', $product->id)->where('reference', $reference)->first();
            if (!$bom) {
                $bom = \App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel::create([
                    'id' => (string) \Illuminate\Support\Str::uuid(), 'company_id' => $product->company_id, 'product_id' => $product->id,
                    'reference' => $reference, 'version' => (int) \App\Modules\Production\Infrastructure\Models\BillOfMaterialsModel::where('product_id', $product->id)->max('version') + 1,
                    'base_quantity' => $baseQuantity, 'status' => \App\Modules\Production\Domain\ValueObjects\BomStatus::ACTIVE,
                ]);
            } else {
                $bom->update(['base_quantity' => $baseQuantity, 'status' => \App\Modules\Production\Domain\ValueObjects\BomStatus::ACTIVE]);
                \App\Modules\Production\Infrastructure\Models\BomComponentModel::where('bom_id', $bom->id)->delete();
            }
            foreach ($components as $component) {
                \App\Modules\Production\Infrastructure\Models\BomComponentModel::create([
                    'id' => (string) \Illuminate\Support\Str::uuid(), 'bom_id' => $bom->id, 'product_id' => $component['product']->id,
                    'quantity' => $component['quantity'], 'usage' => $component['usage'],
                ]);
            }
        };

        $coffee = $ensureRaw(['cafe iguazu', 'café iguazu', 'cafe en grano', 'café en grano'], 'Café en grano', $unitKg, 'Costo de referencia: Bs. 170 por kg.');
        $milk = $ensureRaw(['leche pil', 'leche para cafe', 'leche para café'], 'Leche para café', $unitLiter, 'Costo de referencia: Bs. 10 por 900 ml.');
        $chocolateCoins = $ensureRaw(['chocolate moneda', 'chocolate monedas'], 'Chocolate monedas', $unitKg, 'Costo de referencia: Bs. 975 por 15 kg.');
        $caramel = $ensureRaw(['esencia caramelo', 'saborizante caramelo'], 'Esencia caramelo', $unitMl, 'Costo de referencia: Bs. 150 por 750 ml.');
        $vanilla = $ensureRaw(['esencia vainilla', 'saborizante vainilla'], 'Esencia vainilla', $unitMl, 'Costo de referencia: Bs. 150 por 750 ml.');
        $chocolateEssence = $ensureRaw(['esencia chocolate', 'saborizante chocolate'], 'Esencia chocolate', $unitMl, 'Costo de referencia: Bs. 150 por 750 ml.');

        $recipes = [
            ['Espresso', '17 g de café molido. No lleva espresso largo.', [['product' => $coffee, 'amount' => 17, 'measure' => 'g', 'usage' => '17 g de café en grano']]],
            ['Americano', '17 g de café y 120 ml de agua (agua no se controla en stock).', [['product' => $coffee, 'amount' => 17, 'measure' => 'g', 'usage' => '17 g de café en grano']]],
            ['Capuchino', '17 g de café y 67 ml de leche.', [['product' => $coffee, 'amount' => 17, 'measure' => 'g', 'usage' => '17 g de café en grano'], ['product' => $milk, 'amount' => 67, 'measure' => 'ml', 'usage' => '67 ml de leche']]],
            ['Latte', '17 g de café y 112 ml de leche.', [['product' => $coffee, 'amount' => 17, 'measure' => 'g', 'usage' => '17 g de café en grano'], ['product' => $milk, 'amount' => 112, 'measure' => 'ml', 'usage' => '112 ml de leche']]],
            ['Latte frío', '17 g de café y 112 ml de leche. El hielo no tiene costo ni control de stock.', [['product' => $coffee, 'amount' => 17, 'measure' => 'g', 'usage' => '17 g de café en grano'], ['product' => $milk, 'amount' => 112, 'measure' => 'ml', 'usage' => '112 ml de leche']]],
            ['Latte caramelo', 'Latte con 5 ml de esencia de caramelo.', [['product' => $coffee, 'amount' => 17, 'measure' => 'g', 'usage' => '17 g de café en grano'], ['product' => $milk, 'amount' => 112, 'measure' => 'ml', 'usage' => '112 ml de leche'], ['product' => $caramel, 'amount' => 5, 'measure' => 'ml', 'usage' => '5 ml de esencia de caramelo']]],
            ['Latte chocolate', 'Latte con 5 ml de esencia de chocolate.', [['product' => $coffee, 'amount' => 17, 'measure' => 'g', 'usage' => '17 g de café en grano'], ['product' => $milk, 'amount' => 112, 'measure' => 'ml', 'usage' => '112 ml de leche'], ['product' => $chocolateEssence, 'amount' => 5, 'measure' => 'ml', 'usage' => '5 ml de esencia de chocolate']]],
            ['Latte vainilla', 'Latte con 5 ml de esencia de vainilla.', [['product' => $coffee, 'amount' => 17, 'measure' => 'g', 'usage' => '17 g de café en grano'], ['product' => $milk, 'amount' => 112, 'measure' => 'ml', 'usage' => '112 ml de leche'], ['product' => $vanilla, 'amount' => 5, 'measure' => 'ml', 'usage' => '5 ml de esencia de vainilla']]],
            ['Moca', '17 g de café, 67 ml de leche y 10 g de chocolate en monedas. Igual que capuchino más chocolate.', [['product' => $coffee, 'amount' => 17, 'measure' => 'g', 'usage' => '17 g de café en grano'], ['product' => $milk, 'amount' => 67, 'measure' => 'ml', 'usage' => '67 ml de leche'], ['product' => $chocolateCoins, 'amount' => 10, 'measure' => 'g', 'usage' => '10 g de chocolate monedas']]],
        ];
        foreach ($recipes as [$name, $description, $ingredients]) {
            $finished = $ensureFinished($name, $description);
            $components = array_map(fn ($ingredient) => ['product' => $ingredient['product'], 'quantity' => $quantityInBaseUnit($ingredient['product'], $ingredient['amount'], $ingredient['measure']), 'usage' => $ingredient['usage']], $ingredients);
            $ensureBom($finished, 'VENTA_DIRECTA: ' . $name, 1, $components);
        }

        $cakes = \App\Modules\Catalog\Infrastructure\Models\ProductModel::query()->where('company_id', $companyId)->where('product_type', 'FinishedGood')->with('baseUnit')->get()->filter(function ($product) use ($normalize) {
            $name = $normalize($product->name);
            return (str_contains($name, 'torta') || str_contains($name, 'tres leches') || str_contains($name, 'cheesecake'))
                && !str_contains($name, 'porcion') && !preg_match('/\\b1\\s*p\\b/', $name);
        });
        foreach ($cakes as $wholeCake) {
            $portions = str_contains($normalize($wholeCake->name), 'duo') ? 10 : 8;
            $portionName = 'Porción de ' . $wholeCake->name;
            $portion = \App\Modules\Catalog\Infrastructure\Models\ProductModel::query()->where('company_id', $companyId)->get()->first(fn ($product) => $normalize($product->name) === $normalize($portionName));
            if (!$portion) {
                $portion = \App\Modules\Catalog\Infrastructure\Models\ProductModel::create([
                    'id' => (string) \Illuminate\Support\Str::uuid(), 'company_id' => $companyId, 'product_type' => 'FinishedGood', 'production_category' => 'Tortas',
                    'name' => $portionName, 'category_id' => $wholeCake->category_id, 'brand_id' => $wholeCake->brand_id, 'base_unit_id' => $unitEach->id, 'type' => 'physical',
                    'description' => "Porción de {$wholeCake->name}. Una torta rinde {$portions} porciones.", 'base_price' => 30, 'is_published' => true, 'sales_fulfillment' => 'stocked',
                ]);
            } else {
                $portion->update(['base_price' => 30, 'is_published' => true, 'sales_fulfillment' => 'stocked']);
            }
            $ensureVariant($portion);
            $ensureBom($portion, 'CORTE_TORTA: ' . $wholeCake->name, $portions, [['product' => $wholeCake, 'quantity' => 1, 'usage' => "1 torta completa rinde {$portions} porciones"]]);
        }
        $this->info("{$company->name}: cafés y {$cakes->count()} receta(s) de porciones configurados.");
    }

    if (!$apply) {
        foreach ($preview as $line) { $this->line($line); }
        $this->comment('Vista previa: no se modificó nada. Ejecuta con --apply para crear los productos y recetas.');
    } else {
        $this->info('Listo. Registra ahora el stock real de café, leche, chocolate y esencias; después define los precios de venta de cada bebida en Productos.');
    }
    return 0;
})->purpose('Configura cafés de venta directa y corte de tortas a porciones');
