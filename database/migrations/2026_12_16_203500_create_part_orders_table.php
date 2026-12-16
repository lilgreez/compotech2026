<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('master_part_id')->constrained('master_parts')->cascadeOnDelete();
            $table->unsignedInteger('order_qty')->default(5);
            $table->integer('stock_at_order')->default(0);
            $table->enum('priority', ['Normal', 'High', 'Urgent'])->default('High');
            $table->enum('status', ['Requested', 'Ordered', 'Received', 'Cancelled'])->default('Requested')->index();
            $table->string('supplier', 150)->nullable();
            $table->string('po_number', 100)->nullable();
            $table->date('expected_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['master_part_id', 'status']);
        });

        // Backfill part yang sebelumnya sudah ditandai is_ordered = true agar langsung masuk ke List Order
        if (Schema::hasColumn('master_parts', 'is_ordered')) {
            $orderedParts = DB::table('master_parts')
                ->whereNull('deleted_at')
                ->where('is_ordered', true)
                ->get(['id', 'current_stock', 'ordered_at', 'ordered_by', 'order_note']);

            $seq = 1;
            $now = now();
            foreach ($orderedParts as $part) {
                $dateTag = $part->ordered_at ? date('Ymd', strtotime($part->ordered_at)) : $now->format('Ymd');
                $orderNo = sprintf('ORD-%s-%04d', $dateTag, $seq++);
                DB::table('part_orders')->insert([
                    'order_number' => $orderNo,
                    'master_part_id' => $part->id,
                    'order_qty' => 5,
                    'stock_at_order' => (int) $part->current_stock,
                    'priority' => ((int) $part->current_stock <= 0) ? 'Urgent' : 'High',
                    'status' => 'Requested',
                    'notes' => $part->order_note ?: 'Masuk List Order dari Reminder Dashboard',
                    'requested_by' => $part->ordered_by,
                    'created_at' => $part->ordered_at ?: $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('part_orders');
    }
};
