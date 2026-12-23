<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mold_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('mold_requests', 'vendor_name')) {
                $table->string('vendor_name', 150)->nullable()->after('customer');
            }
            if (!Schema::hasColumn('mold_requests', 'last_updated_by')) {
                $table->foreignId('last_updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('mold_requests', 'last_progress_note')) {
                $table->text('last_progress_note')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('mold_requests', 'progress_updated_at')) {
                $table->timestamp('progress_updated_at')->nullable()->after('last_progress_note');
            }
        });

        Schema::table('master_diesets', function (Blueprint $table) {
            if (!Schema::hasColumn('master_diesets', 'last_used_month')) {
                $table->unsignedTinyInteger('last_used_month')->nullable()->after('production_year');
            }
            if (!Schema::hasColumn('master_diesets', 'last_used_year')) {
                $table->unsignedSmallInteger('last_used_year')->nullable()->after('last_used_month');
            }
        });

        Schema::table('master_parts', function (Blueprint $table) {
            if (!Schema::hasColumn('master_parts', 'min_stock')) {
                $table->unsignedInteger('min_stock')->default(2)->after('current_stock');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mold_requests', function (Blueprint $table) {
            if (Schema::hasColumn('mold_requests', 'last_updated_by')) {
                $table->dropConstrainedForeignId('last_updated_by');
            }
            foreach (['vendor_name', 'last_progress_note', 'progress_updated_at'] as $col) {
                if (Schema::hasColumn('mold_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('master_diesets', function (Blueprint $table) {
            foreach (['last_used_month', 'last_used_year'] as $col) {
                if (Schema::hasColumn('master_diesets', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('master_parts', function (Blueprint $table) {
            if (Schema::hasColumn('master_parts', 'min_stock')) {
                $table->dropColumn('min_stock');
            }
        });
    }
};
