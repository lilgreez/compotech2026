<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterPart extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'part_code',
        'description',
        'category',
        'dieset_id',
        'cavity_number',
        'actual_shoot',
        'max_shoot',
        'item_notes',
        'current_stock',
        'qty_installed',
        'min_stock',
        'is_ordered',
        'ordered_at',
        'ordered_by',
        'order_note',
        'image_path',
        'status',
    ];

    protected $casts = [
        'current_stock' => 'integer',
        'qty_installed' => 'integer',
        'min_stock' => 'integer',
        'is_ordered' => 'boolean',
        'ordered_at' => 'datetime',
        'max_shoot' => 'integer',
        'actual_shoot' => 'integer',
    ];

    public function inspectionHistories()
    {
        return $this->hasMany(InspectionHistory::class, 'part_id');
    }

    protected static function booted(): void
    {
        static::observe(AuditObserver::class);
    }

    // Relationships
    public function dieset()
    {
        return $this->belongsTo(MasterDieset::class);
    }

    public function orderedByUser()
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function partOrders()
    {
        return $this->hasMany(PartOrder::class, 'master_part_id');
    }
}