<?php

namespace App\Http\Controllers;

use App\Models\MasterDieset;
use App\Models\MasterPart;
use App\Services\SpreadsheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class MasterDiesetController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $ownership = $request->input('ownership');
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $query = MasterDieset::with([
            'parts:id,dieset_id,part_code,name,category,cavity_number,current_stock,qty_installed,min_stock',
        ])->withCount('parts');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_mold', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('ownership', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhere('dimensi_mold', 'like', "%{$search}%")
                  ->orWhere('type_cavity', 'like', "%{$search}%");
            });
        }

        if ($status && in_array($status, ['Active', 'NA'])) {
            $query->where('status', $status);
        }

        if ($ownership) {
            $query->where('ownership', $ownership);
        }

        $diesets = $query->orderBy('id', 'desc')->paginate($perPage)->withQueryString();

        // Batch-query riwayat aktivitas terakhir (inspeksi & tiket) hanya untuk halaman ini (anti N+1)
        $pageIds = $diesets->pluck('id')->all();
        $lastUsedMap = $this->resolveLastUsedMap($diesets->getCollection(), $pageIds);
        $monthOptions = MasterDieset::MONTH_NAMES;

        $stats = [
            'total' => MasterDieset::count(),
            'active' => MasterDieset::where('status', 'Active')->count(),
            'na' => MasterDieset::where('status', 'NA')->count(),
            'customers' => MasterDieset::whereNotNull('ownership')->where('ownership', '!=', '')->distinct('ownership')->count('ownership'),
        ];

        $ownershipList = MasterDieset::whereNotNull('ownership')
            ->where('ownership', '!=', '')
            ->distinct()
            ->orderBy('ownership')
            ->pluck('ownership');

        return view('admin.master-diesets.index', compact(
            'diesets',
            'search',
            'status',
            'ownership',
            'perPage',
            'stats',
            'ownershipList',
            'lastUsedMap',
            'monthOptions'
        ));
    }

    public function create(): View
    {
        $dieset = new MasterDieset(['status' => 'Active', 'total_shoot' => 0]);
        $isEdit = false;
        $monthOptions = MasterDieset::MONTH_NAMES;
        $ownershipList = MasterDieset::whereNotNull('ownership')
            ->where('ownership', '!=', '')
            ->distinct()
            ->orderBy('ownership')
            ->pluck('ownership');

        return view('admin.master-diesets.form', compact('dieset', 'isEdit', 'monthOptions', 'ownershipList'));
    }

    public function edit($id): View
    {
        $dieset = MasterDieset::findOrFail($id);
        $isEdit = true;
        $monthOptions = MasterDieset::MONTH_NAMES;
        $ownershipList = MasterDieset::whereNotNull('ownership')
            ->where('ownership', '!=', '')
            ->distinct()
            ->orderBy('ownership')
            ->pluck('ownership');

        return view('admin.master-diesets.form', compact('dieset', 'isEdit', 'monthOptions', 'ownershipList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_mold' => 'nullable|string|max:100',
            'name' => 'required|string|max:255',
            'cavity' => 'nullable|string|max:50',
            'status' => 'required|string|in:Active,NA',
            'ownership' => 'nullable|string|max:255',
            'type_cavity' => 'nullable|string|max:50',
            'production_year' => 'nullable|string|max:50',
            'last_used_month' => 'nullable|integer|min:1|max:12',
            'last_used_year' => 'nullable|integer|min:1990|max:2100',
            'dimensi_p' => 'nullable|numeric|min:0',
            'dimensi_l' => 'nullable|numeric|min:0',
            'dimensi_t' => 'nullable|numeric|min:0',
            'dimensi_mold' => 'nullable|string|max:100',
            'diameter_lokating_ring' => 'nullable|string|max:50',
            'type_cooling' => 'nullable|string|max:50',
            'type_eject' => 'nullable|string|max:50',
            'type_gate' => 'nullable|string|max:50',
            'type_mold' => 'nullable|string|max:50',
            'ukuran_naple' => 'nullable|string|max:50',
            'qty_naple' => 'nullable|string|max:50',
            'naple_std_long' => 'nullable|string|max:50',
            'jumlah_cavity_std' => 'nullable|string|max:50',
            'jumlah_piston_slider' => 'nullable|string|max:50',
            'jumlah_gasvent' => 'nullable|string|max:50',
            'safety_mold' => 'nullable|string|max:100',
            'qty_temp_channel_hr' => 'nullable|string|max:100',
            'total_shoot' => 'nullable|integer|min:0',
            'product_code' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $validated['dimensi_mold'] = MasterDieset::formatDimensions(
            $validated['dimensi_p'] ?? null,
            $validated['dimensi_l'] ?? null,
            $validated['dimensi_t'] ?? null,
            $validated['dimensi_mold'] ?? null
        );
        unset($validated['dimensi_p'], $validated['dimensi_l'], $validated['dimensi_t']);

        if (empty($validated['status'])) {
            $validated['status'] = 'Active';
        }
        if (!isset($validated['total_shoot'])) {
            $validated['total_shoot'] = 0;
        }

        MasterDieset::create($validated);
        return redirect()->route('master-diesets.index')->with('success', 'Data Master Mold berhasil ditambahkan!');
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $masterDieset = MasterDieset::findOrFail($id);

        $validated = $request->validate([
            'kode_mold' => 'nullable|string|max:100',
            'name' => 'required|string|max:255',
            'cavity' => 'nullable|string|max:50',
            'status' => 'required|string|in:Active,NA',
            'ownership' => 'nullable|string|max:255',
            'type_cavity' => 'nullable|string|max:50',
            'production_year' => 'nullable|string|max:50',
            'last_used_month' => 'nullable|integer|min:1|max:12',
            'last_used_year' => 'nullable|integer|min:1990|max:2100',
            'dimensi_p' => 'nullable|numeric|min:0',
            'dimensi_l' => 'nullable|numeric|min:0',
            'dimensi_t' => 'nullable|numeric|min:0',
            'dimensi_mold' => 'nullable|string|max:100',
            'diameter_lokating_ring' => 'nullable|string|max:50',
            'type_cooling' => 'nullable|string|max:50',
            'type_eject' => 'nullable|string|max:50',
            'type_gate' => 'nullable|string|max:50',
            'type_mold' => 'nullable|string|max:50',
            'ukuran_naple' => 'nullable|string|max:50',
            'qty_naple' => 'nullable|string|max:50',
            'naple_std_long' => 'nullable|string|max:50',
            'jumlah_cavity_std' => 'nullable|string|max:50',
            'jumlah_piston_slider' => 'nullable|string|max:50',
            'jumlah_gasvent' => 'nullable|string|max:50',
            'safety_mold' => 'nullable|string|max:100',
            'qty_temp_channel_hr' => 'nullable|string|max:100',
            'total_shoot' => 'nullable|integer|min:0',
            'product_code' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $validated['dimensi_mold'] = MasterDieset::formatDimensions(
            $validated['dimensi_p'] ?? null,
            $validated['dimensi_l'] ?? null,
            $validated['dimensi_t'] ?? null,
            $validated['dimensi_mold'] ?? null
        );
        unset($validated['dimensi_p'], $validated['dimensi_l'], $validated['dimensi_t']);

        $masterDieset->update($validated);
        return redirect()->route('master-diesets.index')->with('success', 'Data Master Mold berhasil diperbarui!');
    }

    public function destroy($id): RedirectResponse
    {
        $masterDieset = MasterDieset::findOrFail($id);

        DB::transaction(function () use ($masterDieset) {
            $masterDieset->parts()->delete();
            $masterDieset->delete();
        });

        return back()->with('success', "Data Master Mold \"{$masterDieset->name}\" berhasil dihapus!");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $diesets = MasterDieset::whereIn('id', $validated['ids'])->get();
        if ($diesets->isEmpty()) {
            return back()->with('error', 'Tidak ada data Master Mold yang dipilih untuk dihapus.');
        }

        $deletedCount = 0;
        DB::transaction(function () use ($diesets, &$deletedCount) {
            foreach ($diesets as $dieset) {
                $dieset->parts()->delete();
                $dieset->delete();
                $deletedCount++;
            }
        });

        return back()->with('success', "{$deletedCount} data Master Mold berhasil dihapus!");
    }

    // =========================================================================
    // DETAIL ITEM PARTS (Sesuai Spesifikasi Teknis & Komponen Mold)
    // =========================================================================
    
    public function show($id): View
    {
        $dieset = MasterDieset::with(['parts' => function ($q) {
            $q->orderBy('category')->orderBy('id');
        }])->findOrFail($id);

        // Sinkronisasi stok & min_stock live dari katalog Master Parts (dieset_id IS NULL)
        $partCodes = $dieset->parts->pluck('part_code')->filter()->unique()->values();
        $catalogMap = $partCodes->isNotEmpty()
            ? MasterPart::whereNull('dieset_id')
                ->whereIn('part_code', $partCodes)
                ->get(['part_code', 'current_stock', 'min_stock', 'max_shoot'])
                ->keyBy('part_code')
            : collect();

        foreach ($dieset->parts as $part) {
            if ($part->part_code && $catalogMap->has($part->part_code)) {
                $cat = $catalogMap->get($part->part_code);
                $part->live_stock = (int) $cat->current_stock;
                $part->live_min_stock = (int) ($cat->min_stock ?? 2);
            } else {
                $part->live_stock = (int) ($part->current_stock ?? 0);
                $part->live_min_stock = (int) ($part->min_stock ?? 2);
            }
        }

        // Mengelompokkan parts berdasarkan kategori agar UI Table bisa di-rowspan
        $groupedParts = $dieset->parts->groupBy(fn ($p) => $p->category ?: 'Umum');
        $lastUsedMap = $this->resolveLastUsedMap(collect([$dieset]), [$dieset->id]);
        $lastUsedInfo = $lastUsedMap[$dieset->id] ?? ['label' => null, 'source' => null];
        $existingCategories = MasterPart::whereNotNull('dieset_id')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values();

        return view('admin.master-diesets.show', compact(
            'dieset',
            'groupedParts',
            'lastUsedInfo',
            'existingCategories'
        ));
    }

    public function createParts($id): View
    {
        $dieset = MasterDieset::findOrFail($id);

        $catalogParts = MasterPart::whereNull('dieset_id')
            ->orderBy('part_code')
            ->get(['id', 'part_code', 'name', 'description', 'current_stock', 'min_stock', 'max_shoot'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'part_code' => (string) $p->part_code,
                'name' => (string) $p->name,
                'description' => (string) ($p->description ?: ''),
                'current_stock' => (int) ($p->current_stock ?? 0),
                'min_stock' => (int) ($p->min_stock ?? 2),
                'max_shoot' => (int) ($p->max_shoot ?? 3000000),
            ])
            ->values();

        $existingCategories = MasterPart::whereNotNull('dieset_id')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->merge(['Cooling System', 'Ejection System', 'Mechanical & Fasteners', 'Cavity & Core', 'Hot Runner', 'Slider & Lifter'])
            ->unique()
            ->sort()
            ->values();

        return view('admin.master-diesets.add-parts', compact('dieset', 'catalogParts', 'existingCategories'));
    }

    private function resolveLastUsedMap($diesets, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $lastInsp = DB::table('inspection_histories as ih')
            ->join('master_parts as mp', 'mp.id', '=', 'ih.part_id')
            ->whereIn('mp.dieset_id', $ids)
            ->groupBy('mp.dieset_id')
            ->selectRaw('mp.dieset_id, MAX(ih.inspection_date) as last_used')
            ->pluck('last_used', 'dieset_id');

        $lastTkt = DB::table('repair_tickets')
            ->whereNull('deleted_at')
            ->whereIn('dieset_id', $ids)
            ->groupBy('dieset_id')
            ->selectRaw('dieset_id, MAX(created_at) as last_used')
            ->pluck('last_used', 'dieset_id');

        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $result = [];
        foreach ($diesets as $dieset) {
            $manualDate = ($dieset->last_used_month && $dieset->last_used_year)
                ? Carbon::create((int) $dieset->last_used_year, (int) $dieset->last_used_month, 1)->endOfMonth()
                : null;

            $inspDate = isset($lastInsp[$dieset->id]) ? Carbon::parse($lastInsp[$dieset->id]) : null;
            $tktDate = isset($lastTkt[$dieset->id]) ? Carbon::parse($lastTkt[$dieset->id]) : null;

            $activityDate = null;
            if ($inspDate && $tktDate) {
                $activityDate = $inspDate->greaterThanOrEqualTo($tktDate) ? $inspDate : $tktDate;
            } else {
                $activityDate = $inspDate ?: $tktDate;
            }

            if ($manualDate && (!$activityDate || $manualDate->greaterThanOrEqualTo($activityDate))) {
                $m = (int) $dieset->last_used_month;
                $y = (int) $dieset->last_used_year;
                $result[$dieset->id] = [
                    'label' => MasterDieset::formatMonthYear($m, $y),
                    'short' => ($shortMonths[$m] ?? $m) . ' ' . $y,
                    'source' => 'Manual',
                ];
            } elseif ($activityDate) {
                $m = (int) $activityDate->month;
                $y = (int) $activityDate->year;
                $result[$dieset->id] = [
                    'label' => MasterDieset::formatMonthYear($m, $y),
                    'short' => ($shortMonths[$m] ?? $m) . ' ' . $y,
                    'source' => 'Riwayat',
                ];
            } else {
                $result[$dieset->id] = [
                    'label' => null,
                    'short' => null,
                    'source' => null,
                ];
            }
        }

        return $result;
    }

    public function storeGeneratedParts(Request $request, $id): RedirectResponse
    {
        $dieset = MasterDieset::findOrFail($id);

        $validated = $request->validate([
            'category' => 'required|string|max:255',
            'parts' => 'required|array|min:1',
            'parts.*.master_part_id' => 'required|integer|exists:master_parts,id',
            'parts.*.desc' => 'nullable|string|max:1000',
            'parts.*.qty_installed' => 'required|integer|min:1|max:9999',
            'parts.*.cavity' => 'nullable|string|max:50',
            'parts.*.actual_shoot' => 'nullable|integer|min:0',
            'parts.*.max_shoot' => 'nullable|integer|min:0',
        ], [
            'category.required' => 'Kategori part wajib diisi.',
            'parts.required' => 'Minimal tambahkan 1 part komponen.',
            'parts.*.master_part_id.required' => 'Setiap baris wajib memilih part dari Master Parts.',
            'parts.*.master_part_id.exists' => 'Part yang dipilih tidak ditemukan pada Master Parts.',
            'parts.*.qty_installed.required' => 'Jumlah part terpasang wajib diisi.',
            'parts.*.qty_installed.min' => 'Jumlah part terpasang minimal 1.',
        ]);

        $masterIds = collect($validated['parts'])->pluck('master_part_id')->unique()->values();
        $catalogById = MasterPart::whereNull('dieset_id')
            ->whereIn('id', $masterIds)
            ->get()
            ->keyBy('id');

        if ($catalogById->count() !== $masterIds->count()) {
            return back()
                ->withInput()
                ->withErrors(['parts' => 'Pastikan semua part yang dipilih berasal dari katalog Master Parts yang aktif.']);
        }

        $category = trim($validated['category']);
        $savedCount = 0;

        DB::transaction(function () use ($dieset, $validated, $catalogById, $category, &$savedCount) {
            foreach ($validated['parts'] as $row) {
                $catalog = $catalogById->get((int) $row['master_part_id']);
                if (!$catalog) {
                    continue;
                }

                $desc = isset($row['desc']) && trim((string) $row['desc']) !== ''
                    ? trim((string) $row['desc'])
                    : ($catalog->description ?: $catalog->name);

                $cavity = isset($row['cavity']) && trim((string) $row['cavity']) !== ''
                    ? trim((string) $row['cavity'])
                    : '1';

                $dieset->parts()->create([
                    'category' => $category,
                    'part_code' => $catalog->part_code,
                    'name' => $catalog->name,
                    'description' => $desc,
                    'current_stock' => (int) ($catalog->current_stock ?? 0),
                    'min_stock' => (int) ($catalog->min_stock ?? 2),
                    'qty_installed' => (int) $row['qty_installed'],
                    'cavity_number' => $cavity,
                    'actual_shoot' => isset($row['actual_shoot']) ? (int) $row['actual_shoot'] : 0,
                    'max_shoot' => isset($row['max_shoot']) && $row['max_shoot'] !== ''
                        ? (int) $row['max_shoot']
                        : (int) ($catalog->max_shoot ?? 3000000),
                    'image_path' => $catalog->image_path,
                    'status' => 'active',
                ]);
                $savedCount++;
            }
        });

        return redirect()
            ->route('master-diesets.show', $dieset->id)
            ->with('success', "{$savedCount} item komponen pada kategori \"{$category}\" berhasil ditambahkan ke mold!");
    }

    public function updatePart(Request $request, $dieset_id, $part_id): RedirectResponse
    {
        $part = MasterPart::where('dieset_id', $dieset_id)->findOrFail($part_id);

        $validated = $request->validate([
            'category' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'qty_installed' => 'required|integer|min:1|max:9999',
            'cavity_number' => 'nullable|string|max:50',
            'actual_shoot' => 'required|integer|min:0',
            'max_shoot' => 'required|integer|min:0',
        ]);

        $part->update([
            'category' => trim($validated['category']),
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'qty_installed' => (int) $validated['qty_installed'],
            'cavity_number' => isset($validated['cavity_number']) && trim((string) $validated['cavity_number']) !== ''
                ? trim((string) $validated['cavity_number'])
                : '1',
            'actual_shoot' => (int) $validated['actual_shoot'],
            'max_shoot' => (int) $validated['max_shoot'],
        ]);

        return back()->with('success', 'Data komponen part berhasil diperbarui!');
    }

    public function destroyPart($dieset_id, $part_id)
    {
        $part = MasterPart::where('dieset_id', $dieset_id)->findOrFail($part_id);
        $part->delete();
        return back()->with('success', 'Data Part berhasil dihapus!');
    }

    public function downloadTemplate(string $format = 'xlsx')
    {
        $headers = [
            'Kode Mold',
            'Nama Mold',
            'Cavity',
            'Status',
            'Ownership',
            'Type Cavity',
            'Thn Mold',
            'Bulan Terakhir Digunakan',
            'Tahun Terakhir Digunakan',
            'Dimensi P (mm)',
            'Dimensi L (mm)',
            'Dimensi T (mm)',
            'Diameter Lokating Ring',
            'Type Cooling',
            'Type Eject',
            'Type Gate',
            'Type Mold',
            'Ukuran Naple Cooling',
            'Qty Naple',
            'Naple STD / Long',
            'Jumlah Cavity STD',
            'Jumlah Piston Slider',
            'Jumlah Gasvent',
            'Safety Mold',
            'Qty Temp Controller HR',
            'Total Shoot',
            'Product Code',
            'Keterangan',
        ];

        $samples = [
            [
                'M001.01.2026',
                'Mold Contoh Cap Cover',
                '8',
                'Active',
                'PT. Ina Forma Ultima',
                'Single',
                '2026',
                '12',
                '2026',
                '250',
                '300',
                '270',
                '100',
                'Chiller',
                'STD',
                'Side Gate',
                'Two Plate',
                '1/4',
                '8',
                'STD',
                '8',
                '-',
                '4',
                'Limit Switch',
                'HR 4 Zone',
                '0',
                'PRD-001',
                'Contoh baris data import',
            ],
        ];

        return SpreadsheetReader::downloadTemplate('Template_Master_Mold_IFU', $headers, $samples, $format);
    }

    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:20480',
        ]);

        try {
            $rows = SpreadsheetReader::readRows($request->file('excel_file'));
            if (empty($rows)) {
                return back()->withErrors(['excel_file' => 'File kosong atau tidak memiliki baris data.']);
            }

            $aliasMap = [
                'kode_mold' => ['kode mold', 'kode_mold', 'code', 'mold code'],
                'name' => ['nama mold', 'nama mold new', 'name', 'mold name', 'dieset name'],
                'cavity' => ['cavity'],
                'status' => ['status', 'status mold'],
                'ownership' => ['ownership', 'customer', 'pemilik'],
                'type_cavity' => ['type cavity', 'type_cavity', 'tipe cavity'],
                'production_year' => ['thn mold', 'tahun mold', 'tahun dibuat', 'production year', 'production_year'],
                'last_used_month' => ['bulan terakhir digunakan', 'last used month', 'last_used_month', 'bln terakhir'],
                'last_used_year' => ['tahun terakhir digunakan', 'last used year', 'last_used_year', 'thn terakhir'],
                'dimensi_p' => ['dimensi p mm', 'dimensi p', 'dimensi_p', 'panjang mold', 'panjang mm', 'panjang', 'p mm'],
                'dimensi_l' => ['dimensi l mm', 'dimensi l', 'dimensi_l', 'lebar mold', 'lebar mm', 'lebar', 'l mm'],
                'dimensi_t' => ['dimensi t mm', 'dimensi t', 'dimensi_t', 'tinggi mold', 'tinggi mm', 'tinggi', 't mm'],
                'dimensi_mold' => ['dimensi mold', 'dimensi mold p x l x t', 'dimensi_mold', 'dimensi'],
                'diameter_lokating_ring' => ['diameter lokating ring', 'diameter_lokating_ring', 'lokating ring'],
                'type_cooling' => ['type cooling', 'type_cooling', 'cooling'],
                'type_eject' => ['type eject', 'type_eject', 'eject'],
                'type_gate' => ['type gate', 'type_gate', 'gate'],
                'type_mold' => ['type mold', 'type_mold'],
                'ukuran_naple' => ['ukuran naple cooling', 'ukuran naple', 'ukuran_naple'],
                'qty_naple' => ['qty naple', 'qty_naple'],
                'naple_std_long' => ['naple std long', 'naple_std_long'],
                'jumlah_cavity_std' => ['jumlah cavity std', 'jumlah_cavity_std', 'cavity std'],
                'jumlah_piston_slider' => ['jumlah piston slider', 'jumlah_piston_slider', 'piston slider'],
                'jumlah_gasvent' => ['jumlah gasvent', 'jumlah_gasvent', 'gasvent'],
                'safety_mold' => ['safety mold', 'safety mold sensor limit switch', 'safety_mold'],
                'qty_temp_channel_hr' => ['qty temperature controler hr', 'qty temperature controller hr', 'qty temp controller hr', 'qty_temp_channel_hr'],
                'total_shoot' => ['total shoot', 'total_shoot'],
                'product_code' => ['product code', 'product_code', 'part no'],
                'description' => ['keterangan', 'description', 'deskripsi', 'catatan'],
            ];

            $detected = SpreadsheetReader::detectHeaderRow($rows, $aliasMap, 2, 15);
            if (!$detected || !isset($detected['columns']['name'])) {
                return back()->withErrors([
                    'excel_file' => 'Header kolom "Nama Mold" tidak ditemukan. Gunakan template Master Mold atau format Excel Database Mold MS.',
                ]);
            }

            $cols = $detected['columns'];
            $dataRows = array_slice($rows, $detected['row_index'] + 1);
            $imported = 0;
            $updated = 0;
            $skipped = 0;

            DB::transaction(function () use ($dataRows, $cols, &$imported, &$updated, &$skipped) {
                foreach ($dataRows as $row) {
                    $name = SpreadsheetReader::cell($row, $cols['name'] ?? null);
                    if ($name === null) {
                        $skipped++;
                        continue;
                    }

                    $kodeMold = SpreadsheetReader::cell($row, $cols['kode_mold'] ?? null);
                    if ($kodeMold === '-' || strtolower((string) $kodeMold) === 'pending') {
                        $kodeMold = null;
                    }

                    $rawStatus = strtolower((string) SpreadsheetReader::cell($row, $cols['status'] ?? null));
                    $status = in_array($rawStatus, ['na', 'non-active', 'non active', 'nonaktif', 'inactive'], true) ? 'NA' : 'Active';

                    $lastUsedMonth = $this->parseMonthValue(SpreadsheetReader::cell($row, $cols['last_used_month'] ?? null));
                    $rawLastUsedYear = SpreadsheetReader::cell($row, $cols['last_used_year'] ?? null);
                    $lastUsedYear = ($rawLastUsedYear !== null && is_numeric($rawLastUsedYear))
                        ? (int) $rawLastUsedYear
                        : null;
                    if ($lastUsedYear !== null && ($lastUsedYear < 1990 || $lastUsedYear > 2100)) {
                        $lastUsedYear = null;
                    }

                    $rawTotalShoot = SpreadsheetReader::cell($row, $cols['total_shoot'] ?? null);
                    $totalShoot = ($rawTotalShoot !== null && is_numeric(str_replace(',', '', $rawTotalShoot)))
                        ? max(0, (int) round((float) str_replace(',', '', $rawTotalShoot)))
                        : null;

                    $payload = [
                        'kode_mold' => $kodeMold,
                        'name' => $name,
                        'status' => $status,
                    ];

                    $stringFields = [
                        'cavity', 'ownership', 'type_cavity', 'production_year',
                        'diameter_lokating_ring', 'type_cooling', 'type_eject', 'type_gate', 'type_mold',
                        'ukuran_naple', 'qty_naple', 'naple_std_long', 'jumlah_cavity_std',
                        'jumlah_piston_slider', 'jumlah_gasvent', 'safety_mold', 'qty_temp_channel_hr',
                        'product_code', 'description',
                    ];
                    foreach ($stringFields as $field) {
                        if (isset($cols[$field])) {
                            $val = SpreadsheetReader::cell($row, $cols[$field]);
                            if ($val !== null) {
                                // Clean trailing ".0" from Excel numeric strings like "4.0" or "2022.0"
                                if (preg_match('/^\d+\.0$/', $val)) {
                                    $val = substr($val, 0, -2);
                                }
                                $payload[$field] = $val;
                            }
                        }
                    }

                    $dimP = isset($cols['dimensi_p']) ? SpreadsheetReader::cell($row, $cols['dimensi_p']) : null;
                    $dimL = isset($cols['dimensi_l']) ? SpreadsheetReader::cell($row, $cols['dimensi_l']) : null;
                    $dimT = isset($cols['dimensi_t']) ? SpreadsheetReader::cell($row, $cols['dimensi_t']) : null;
                    $rawDim = isset($cols['dimensi_mold']) ? SpreadsheetReader::cell($row, $cols['dimensi_mold']) : null;
                    $formattedDim = MasterDieset::formatDimensions($dimP, $dimL, $dimT, $rawDim);
                    if ($formattedDim !== null) {
                        $payload['dimensi_mold'] = $formattedDim;
                    }

                    if ($lastUsedMonth !== null) {
                        $payload['last_used_month'] = $lastUsedMonth;
                    }
                    if ($lastUsedYear !== null) {
                        $payload['last_used_year'] = $lastUsedYear;
                    }
                    if ($totalShoot !== null) {
                        $payload['total_shoot'] = $totalShoot;
                    }

                    $existing = null;
                    if ($kodeMold !== null) {
                        $existing = MasterDieset::where('kode_mold', $kodeMold)->first();
                    }
                    if (!$existing) {
                        $existing = MasterDieset::where('name', $name)->first();
                    }

                    if ($existing) {
                        $existing->update($payload);
                        $updated++;
                    } else {
                        if (!isset($payload['total_shoot'])) {
                            $payload['total_shoot'] = 0;
                        }
                        MasterDieset::create($payload);
                        $imported++;
                    }
                }
            });

            return back()->with('success', "Import Master Mold selesai! {$imported} mold baru ditambahkan, {$updated} mold diperbarui" . ($skipped > 0 ? ", {$skipped} baris kosong dilewati." : '.'));
        } catch (\Throwable $e) {
            return back()->withErrors(['excel_file' => 'Gagal memproses berkas Excel/CSV: ' . $e->getMessage()]);
        }
    }

    private function parseMonthValue(?string $raw): ?int
    {
        if ($raw === null) {
            return null;
        }
        $clean = strtolower(trim($raw));
        if (is_numeric($clean)) {
            $num = (int) round((float) $clean);
            return ($num >= 1 && $num <= 12) ? $num : null;
        }

        $map = [
            'jan' => 1, 'januari' => 1, 'january' => 1,
            'feb' => 2, 'februari' => 2, 'february' => 2,
            'mar' => 3, 'maret' => 3, 'march' => 3,
            'apr' => 4, 'april' => 4,
            'mei' => 5, 'may' => 5,
            'jun' => 6, 'juni' => 6, 'june' => 6,
            'jul' => 7, 'juli' => 7, 'july' => 7,
            'agu' => 8, 'ags' => 8, 'aug' => 8, 'agustus' => 8, 'august' => 8,
            'sep' => 9, 'sept' => 9, 'september' => 9,
            'okt' => 10, 'oct' => 10, 'oktober' => 10, 'october' => 10,
            'nov' => 11, 'november' => 11,
            'des' => 12, 'dec' => 12, 'desember' => 12, 'december' => 12,
        ];

        return $map[$clean] ?? null;
    }
}