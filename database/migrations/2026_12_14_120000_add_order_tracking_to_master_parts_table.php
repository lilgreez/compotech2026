<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_parts', function (Blueprint $table) {
            $table->boolean('is_ordered')->default(false)->after('current_stock')->index();
            $table->timestamp('ordered_at')->nullable()->after('is_ordered');
            $table->foreignId('ordered_by')->nullable()->after('ordered_at')->constrained('users')->nullOnDelete();
            $table->string('order_note', 255)->nullable()->after('ordered_by');
        });
    }

    public function down(): void
    {
        Schema::table('master_parts', function (Blueprint $table) {
            $table->dropForeign(['ordered_by']);
            $table->dropIndex(['is_ordered']);
            $table->dropColumn(['is_ordered', 'ordered_at', 'ordered_by', 'order_note']);
        });
    }
};
