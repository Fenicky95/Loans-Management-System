<?php
require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Client;

echo "Clients in NativePHP database:\n";
$clients = Client::on('nativephp')->select('client_id', 'first_name', 'last_name')->get();
foreach($clients as $client) {
    echo $client->client_id . ' - ' . $client->first_name . ' ' . $client->last_name . "\n";
}
?>