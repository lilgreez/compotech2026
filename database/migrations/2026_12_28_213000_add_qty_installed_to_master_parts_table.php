<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('master_parts', 'qty_installed')) {
            Schema::table('master_parts', function (Blueprint $table) {
                $table->unsignedInteger('qty_installed')->default(1)->after('current_stock');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('master_parts', 'qty_installed')) {
            Schema::table('master_parts', function (Blueprint $table) {
                $table->dropColumn('qty_installed');
            });
        }
    }
};
