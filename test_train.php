<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$controller = app(\App\Http\Controllers\TrainingController::class);
$response = $controller->process();
echo "Status: " . $response->getStatusCode() . "\n";
if (file_exists(__DIR__ . '/storage/app/models/training_stats.json')) {
    echo "Stats file created successfully!\n";
} else {
    echo "Stats file NOT created.\n";
}
