<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// First find the unique indexes
$indexes = Illuminate\Support\Facades\DB::select("SHOW INDEX FROM monthly_payments WHERE Non_unique = 0 AND Key_name != 'PRIMARY'");
foreach ($indexes as $idx) {
    echo "Found unique index: {$idx->Key_name} on column: {$idx->Column_name}\n";
}

// Drop all non-primary unique indexes
$dropped = [];
foreach ($indexes as $idx) {
    if (!in_array($idx->Key_name, $dropped)) {
        echo "Dropping: {$idx->Key_name}\n";
        Illuminate\Support\Facades\DB::statement("DROP INDEX `{$idx->Key_name}` ON monthly_payments");
        $dropped[] = $idx->Key_name;
    }
}

// Make description column nullable for the index to work properly
// and make it default to empty string so index works
Illuminate\Support\Facades\DB::statement("UPDATE monthly_payments SET description = '' WHERE description IS NULL AND type = 'regular'");

// Add new unique constraint including type + description
Illuminate\Support\Facades\DB::statement(
    "CREATE UNIQUE INDEX mp_unique_idx ON monthly_payments (group_id, user_id, month, type, description(100))"
);

echo "Done!\n";
