<?php

$basePath = __DIR__ . '/app/Modules/Inventory';

$dirs = [
    "$basePath/Domain/ValueObjects",
    "$basePath/Domain/Events",
    "$basePath/Domain/Entities",
    "$basePath/Domain/Repositories",
    "$basePath/Application/UseCases",
    "$basePath/Infrastructure/Models",
    "$basePath/Infrastructure/Repositories",
    "$basePath/Presentation/Controllers",
    "$basePath/Presentation/Requests"
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

echo "Directories created successfully.\n";
