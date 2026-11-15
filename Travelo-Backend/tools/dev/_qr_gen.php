<?php

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$token = app(App\Services\TicketService::class)->issue(App\Models\Booking::find(122))['token'];
$svg = app(App\Services\TicketQrService::class)->svg($token);

file_put_contents(__DIR__.'/_qr_test.svg', $svg);
file_put_contents(__DIR__.'/_qr_test.token', $token);

echo 'token length: '.strlen($token).PHP_EOL;
echo substr($svg, 0, 700).PHP_EOL;
echo '...'.PHP_EOL.'svg bytes: '.strlen($svg).PHP_EOL;
