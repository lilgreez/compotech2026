<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('repair_tickets', 'technician_name')) {
            Schema::table('repair_tickets', function (Blueprint $table) {
                $table->string('technician_name', 150)->nullable()->after('technician_user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('repair_tickets', 'technician_name')) {
            Schema::table('repair_tickets', function (Blueprint $table) {
                $table->dropColumn('technician_name');
            });
        }
    }
};
