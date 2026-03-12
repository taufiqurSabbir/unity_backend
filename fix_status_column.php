<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Change status column from ENUM to VARCHAR to support 'sent' status
Illuminate\Support\Facades\DB::statement("ALTER TABLE monthly_payments MODIFY COLUMN status VARCHAR(20) DEFAULT 'pending'");
echo "Done - status column updated to VARCHAR(20) to support 'pending', 'sent', 'paid' values\n";
