<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InspectionHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'checksheet_code',
        'part_id',
        'operator_id',
        'inspection_date',
        'shift',
        'parts_shoot',
        'total_shoot',
        'condition',
        'damage_details',
        'action_taken',
        'reason',
        'checksheet_items',
        'evidence_photo_path',
        'report_sent',
    ];

    protected $casts = [
        'inspection_date' => 'datetime',
        'checksheet_items' => 'array',
        'report_sent' => 'boolean',
    ];

    public function part()
    {
        return $this->belongsTo(MasterPart::class, 'part_id');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
