<?php

if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$certificate = new App\Models\Certificate(['kind' => 'completion', 'code' => 'TEMPLATE-PREVIEW', 'issued_at' => now(),
    'student_display_name' => 'اسم الطالب', 'program_display_name' => 'اسم الدورة']);
$path = base_path('output/pdf/Afiidah-Certificate-Template-Preview.pdf');
Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($path));
file_put_contents($path, app(App\Services\CertificatePdf::class)->render($certificate, true));
echo 'Certificate template preview generated.'.PHP_EOL;
