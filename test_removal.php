<?php
// Test the removal summary endpoint
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$app->boot();

use App\Models\User;
use App\Models\Fine;
use App\Models\MonthlyPayment;

$user = User::first();
echo "User: {$user->name}\n";
echo "isManager: " . ($user->isActiveManager() ? 'yes' : 'no') . "\n";

$member = User::where('id', '!=', $user->id)->first();
if ($member) {
    echo "Member: {$member->name} (ID: {$member->id})\n";

    try {
        $totalPaid = MonthlyPayment::where('user_id', $member->id)->where('status', 'paid')->where('type', 'regular')->sum('amount');
        echo "Total paid: {$totalPaid}\n";

        $totalBoost = MonthlyPayment::where('user_id', $member->id)->where('status', 'paid')->where('type', 'boost')->sum('amount');
        echo "Total boost: {$totalBoost}\n";

        $finesPaid = Fine::where('user_id', $member->id)->where('status', 'paid')->sum('amount');
        echo "Fines paid: {$finesPaid}\n";

        $finesPending = Fine::where('user_id', $member->id)->where('status', 'pending')->sum('amount');
        echo "Fines pending: {$finesPending}\n";

        echo "SUCCESS - all queries work\n";
    }
    catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
}
else {
    echo "No other member found\n";
}
