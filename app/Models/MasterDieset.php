<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterDieset extends Model
{
    use HasFactory, SoftDeletes;

    public const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    protected $fillable = [
        'kode_mold',
        'name',
        'cavity',
        'status',
        'ownership',
        'type_cavity',
        'production_year',
        'last_used_month',
        'last_used_year',
        'dimensi_mold',
        'diameter_lokating_ring',
        'type_cooling',
        'type_eject',
        'type_gate',
        'type_mold',
        'ukuran_naple',
        'qty_naple',
        'naple_std_long',
        'jumlah_cavity_std',
        'jumlah_piston_slider',
        'jumlah_gasvent',
        'safety_mold',
        'qty_temp_channel_hr',
        'total_shoot',
        'product_code',
        'description',
    ];

    protected $casts = [
        'last_used_month' => 'integer',
        'last_used_year' => 'integer',
        'total_shoot' => 'integer',
    ];

    public function getMoldAgeYearsAttribute(): ?int
    {
        if (empty($this->production_year)) {
            return null;
        }
        if (preg_match('/(19\d{2}|20\d{2})/', (string) $this->production_year, $matches)) {
            $year = (int) $matches[1];
            return max(0, now()->year - $year);
        }
        return null;
    }

    public static function formatMonthYear(?int $month, ?int $year): ?string
    {
        if (!$month || !$year || !isset(self::MONTH_NAMES[$month])) {
            return null;
        }
        return self::MONTH_NAMES[$month] . ' ' . $year;
    }

    protected static function booted(): void
    {
        static::observe(AuditObserver::class);
    }

    // Relasi ke Master Parts
    public function parts()
    {
        return $this->hasMany(MasterPart::class, 'dieset_id');
    }

    // ANDREW ARCHITECTURE FIX: 
    // Relasi ajaib untuk melompati tabel 'master_parts' dan langsung mengambil 'inspection_histories'
    // Sangat berguna untuk performa halaman Inspection Monitor (Hal 12 PDF)
    public function inspectionHistories()
    {
        return $this->hasManyThrough(
            InspectionHistory::class, 
            MasterPart::class,
            'dieset_id', // Foreign key di tabel master_parts
            'part_id',   // Foreign key di tabel inspection_histories
            'id',        // Local key di tabel master_diesets
            'id'         // Local key di tabel master_parts
        );
    }
}