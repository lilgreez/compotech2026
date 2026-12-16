<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PartOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_number',
        'master_part_id',
        'order_qty',
        'stock_at_order',
        'priority',
        'status',
        'supplier',
        'po_number',
        'expected_date',
        'notes',
        'requested_by',
        'received_at',
    ];

    protected $casts = [
        'order_qty' => 'integer',
        'stock_at_order' => 'integer',
        'expected_date' => 'date',
        'received_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::observe(AuditObserver::class);
    }

    public function part()
    {
        return $this->belongsTo(MasterPart::class, 'master_part_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public static function generateOrderNumber(): string
    {
        $prefix = 'ORD-' . now()->format('Ymd') . '-';
        $latest = static::withTrashed()
            ->where('order_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('order_number');

        $nextSeq = 1;
        if ($latest) {
            $suffix = (int) substr($latest, strlen($prefix));
            $nextSeq = $suffix + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = static::withTrashed()->where('order_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Sinkronkan kolom is_ordered pada master_parts berdasarkan order aktif (Requested / Ordered).
     */
    public static function syncPartOrderedFlag(int $partId): void
    {
        $part = MasterPart::find($partId);
        if (!$part) {
            return;
        }

        $activeOrder = static::where('master_part_id', $partId)
            ->whereIn('status', ['Requested', 'Ordered'])
            ->latest('id')
            ->first();

        if ($activeOrder) {
            $part->is_ordered = true;
            $part->ordered_at = $activeOrder->created_at;
            $part->ordered_by = $activeOrder->requested_by;
            $part->order_note = $activeOrder->notes ?: "Order {$activeOrder->order_number}";
        } else {
            $part->is_ordered = false;
            $part->ordered_at = null;
            $part->ordered_by = null;
            $part->order_note = null;
        }

        $part->save();
    }
}
