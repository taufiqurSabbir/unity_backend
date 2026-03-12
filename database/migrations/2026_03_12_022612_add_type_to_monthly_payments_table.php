<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    public function up(): void
    {
        Schema::table('monthly_payments', function (Blueprint $table) {
            $table->string('type', 20)->default('regular')->after('manager_tenure_id');
            $table->string('description', 255)->nullable()->after('notes');
        });

        // Add unique index that includes type
        Schema::table('monthly_payments', function (Blueprint $table) {
            $table->unique(['group_id', 'user_id', 'month', 'type'], 'mp_group_user_month_type_unique');
        });
    }

    public function down(): void
    {
        Schema::table('monthly_payments', function (Blueprint $table) {
            $table->dropUnique('mp_group_user_month_type_unique');
            $table->dropColumn(['type', 'description']);
        });
    }
};
