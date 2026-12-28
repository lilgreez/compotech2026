<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RepairTicket extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ticket_number',
        'dieset_id',
        'part_id',
        'damage_type',
        'reporter_user_id',
        'technician_user_id',
        'technician_name',
        'issue_description',
        'priority',
        'target_completion_at',
        'evidence_photo',
        'status',
        'progress_percent',
        'technician_notes',
        'resolved_at',
    ];

    protected $casts = [
        'progress_percent' => 'integer',
        'target_completion_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function dieset()
    {
        return $this->belongsTo(MasterDieset::class, 'dieset_id');
    }

    public function part()
    {
        return $this->belongsTo(MasterPart::class, 'part_id');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_user_id');
    }

    public function getAssignedTechnicianDisplayAttribute(): ?string
    {
        if (!empty($this->technician_name) && trim((string) $this->technician_name) !== '') {
            return trim((string) $this->technician_name);
        }

        return $this->technician?->name;
    }

    public function logs()
    {
        return $this->hasMany(RepairTicketLog::class)->orderBy('created_at', 'desc');
    }

    public static function generateTicketNumber(): string
    {
        $prefix = 'TKT-' . now()->format('Ymd') . '-';
        $latest = static::withTrashed()
            ->where('ticket_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('ticket_number');

        $nextSeq = $latest ? ((int) substr($latest, strlen($prefix)) + 1) : 1;

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = static::withTrashed()->where('ticket_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }
}
