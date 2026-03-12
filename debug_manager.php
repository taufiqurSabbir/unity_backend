<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = App\Models\User::where('phone', '01711111111')->first();
echo "User: {$user->name} (ID: {$user->id})\n";
echo "isActiveManager: " . ($user->isActiveManager() ? 'TRUE' : 'FALSE') . "\n";

$tenure = $user->activeManagerTenure();
echo "activeManagerTenure: " . ($tenure ? "ID={$tenure->id}" : "NULL") . "\n";

// Check manager_tenures table
$tenures = App\Models\ManagerTenure::where('user_id', $user->id)->get();
echo "All tenures for this user: {$tenures->count()}\n";
foreach ($tenures as $t) {
    echo "  Tenure #{$t->id}: is_active=" . ($t->is_active ? 'true' : 'false') . "\n";
}
