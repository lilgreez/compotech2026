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

    /**
     * Pecah string "250 x 300 x 270" menjadi array ['p', 'l', 't'] untuk input angka terpisah.
     *
     * @return array{p: string, l: string, t: string}
     */
    public static function parseDimensions(?string $dimensi): array
    {
        if ($dimensi === null || trim($dimensi) === '') {
            return ['p' => '', 'l' => '', 't' => ''];
        }

        if (preg_match_all('/\d+(?:[.,]\d+)?/', $dimensi, $matches) && !empty($matches[0])) {
            $nums = array_map(
                static fn (string $v): string => self::cleanDimensionNumber($v) ?? '',
                array_slice($matches[0], 0, 3)
            );

            return [
                'p' => $nums[0] ?? '',
                'l' => $nums[1] ?? '',
                't' => $nums[2] ?? '',
            ];
        }

        return ['p' => '', 'l' => '', 't' => ''];
    }

    /**
     * Gabungkan input angka P, L, T (atau normalisasi string lama) menjadi format standar "P x L x T".
     */
    public static function formatDimensions($p, $l, $t, ?string $fallbackRaw = null): ?string
    {
        $parts = array_values(array_filter([
            self::cleanDimensionNumber($p),
            self::cleanDimensionNumber($l),
            self::cleanDimensionNumber($t),
        ], static fn (?string $v): bool => $v !== null && $v !== ''));

        if (!empty($parts)) {
            return implode(' x ', $parts);
        }

        if ($fallbackRaw === null) {
            return null;
        }

        $trimmed = trim($fallbackRaw);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        // Normalisasi format 1 kolom (mis. "250x300x270", "250 300 270", "250/300/270", "250*300*270")
        if (preg_match('/^\s*(\d+(?:[.,]\d+)?)\s*(?:[xX×*\/,;|\-]+|\s+)\s*(\d+(?:[.,]\d+)?)(?:\s*(?:[xX×*\/,;|\-]+|\s+)\s*(\d+(?:[.,]\d+)?))?\s*(?:mm)?\s*$/u', $trimmed, $m)) {
            $norm = array_values(array_filter([
                self::cleanDimensionNumber($m[1] ?? null),
                self::cleanDimensionNumber($m[2] ?? null),
                self::cleanDimensionNumber($m[3] ?? null),
            ], static fn (?string $v): bool => $v !== null && $v !== ''));

            if (!empty($norm)) {
                return implode(' x ', $norm);
            }
        }

        return $trimmed;
    }

    private static function cleanDimensionNumber($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '-') {
            return null;
        }

        // Hapus satuan "mm" jika ikut terbawa dari Excel
        $str = trim((string) preg_replace('/\s*mm$/i', '', $str));
        $str = str_replace(',', '.', $str);

        if (!is_numeric($str)) {
            return null;
        }

        // Bersihkan ".0" / trailing zero desimal dari Excel float (mis. "250.0" -> "250")
        if (str_contains($str, '.')) {
            $str = rtrim(rtrim($str, '0'), '.');
        }

        return $str === '' ? null : $str;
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