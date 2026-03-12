<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// 1. Create group_rules table
if (!Schema::hasTable('group_rules')) {
    Schema::create('group_rules', function ($table) {
        $table->id();
        $table->foreignId('group_id')->constrained()->cascadeOnDelete();
        $table->string('title');
        $table->text('description')->nullable();
        $table->boolean('is_active')->default(true);
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamps();
    });
    echo "Created: group_rules table\n";
}
else {
    echo "Exists: group_rules table\n";
}

// 2. Create fine_rules table
if (!Schema::hasTable('fine_rules')) {
    Schema::create('fine_rules', function ($table) {
        $table->id();
        $table->foreignId('group_id')->constrained()->cascadeOnDelete();
        $table->integer('missed_payments_threshold')->default(3);
        $table->decimal('fine_amount', 12, 2);
        $table->string('description')->nullable();
        $table->boolean('is_active')->default(true);
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamps();
    });
    echo "Created: fine_rules table\n";
}
else {
    echo "Exists: fine_rules table\n";
}

// 3. Create fines table
if (!Schema::hasTable('fines')) {
    Schema::create('fines', function ($table) {
        $table->id();
        $table->foreignId('group_id')->constrained()->cascadeOnDelete();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignId('fine_rule_id')->nullable()->constrained()->nullOnDelete();
        $table->decimal('amount', 12, 2);
        $table->string('reason');
        $table->string('status', 20)->default('pending'); // pending, paid
        $table->datetime('paid_at')->nullable();
        $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamps();
    });
    echo "Created: fines table\n";
}
else {
    echo "Exists: fines table\n";
}

echo "All tables ready!\n";
