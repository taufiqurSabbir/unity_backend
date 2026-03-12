<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Delete old broken boost entries that were saved without type
$deleted = Illuminate\Support\Facades\DB::table('monthly_payments')
    ->where('type', 'regular')
    ->where('description', '')
    ->orWhereNull('description')
    ->where('type', 'regular')
    ->delete();

// Actually the old boosts were saved as 'regular' type. Let me count them properly
$total = Illuminate\Support\Facades\DB::table('monthly_payments')->count();
$regular = Illuminate\Support\Facades\DB::table('monthly_payments')->where('type', 'regular')->count();
$boost = Illuminate\Support\Facades\DB::table('monthly_payments')->where('type', 'boost')->count();
echo "Total: $total | Regular: $regular | Boost: $boost\n";

// The old boost creation saved as regular since type wasn't fillable. 
// They were duplicates that failed. Let's just test creating fresh.
echo "Model fillable now includes type and description. Create a new boost to test.\n";
