<?php

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Mail;

Mail::raw('Test message from Laravel via hMailServer relay', function ($m): void {
    $m->to('umar4002ramu@gmail.com')->subject('Mail test');
});

echo "OK\n";
