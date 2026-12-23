<?php

namespace App\Http\Controllers;

use App\Models\MasterDieset;
use App\Models\MasterPart;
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
            'parts:id,dieset_id,part_code,name,category,cavity_number,current_stock,min_stock',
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

        if (empty($validated['status'])) {
            $validated['status'] = 'Active';
        }
        if (!isset($validated['total_shoot'])) {
            $validated['total_shoot'] = 0;
        }

        MasterDieset::create($validated);
        return redirect()->route('master-diesets.index')->with('success', 'Data Master Mold berhasil ditambahkan!');
    }

    public function update(Request $request, MasterDieset $masterDieset): RedirectResponse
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

        $masterDieset->update($validated);
        return redirect()->route('master-diesets.index')->with('success', 'Data Master Mold berhasil diperbarui!');
    }

    public function destroy(MasterDieset $masterDieset): RedirectResponse
    {
        if ($masterDieset->parts()->count() > 0) {
            return redirect()->route('master-diesets.index')->with('error', 'Gagal! Mold tidak bisa dihapus karena memiliki item Parts.');
        }
        $masterDieset->delete();
        return redirect()->route('master-diesets.index')->with('success', 'Data Master Mold berhasil dihapus!');
    }

    // =========================================================================
    // DETAIL ITEM PARTS (Sesuai Spesifikasi Teknis & Komponen Mold)
    // =========================================================================
    
    public function show($id): View
    {
        $dieset = MasterDieset::with('parts')->findOrFail($id);

        // Mengelompokkan parts berdasarkan kategori agar UI Table bisa di-rowspan
        $groupedParts = $dieset->parts->groupBy('category');
        $lastUsedMap = $this->resolveLastUsedMap(collect([$dieset]), [$dieset->id]);
        $lastUsedInfo = $lastUsedMap[$dieset->id] ?? ['label' => null, 'source' => null];

        return view('admin.master-diesets.show', compact('dieset', 'groupedParts', 'lastUsedInfo'));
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

    public function storeGeneratedParts(Request $request, $id)
    {
        $dieset = MasterDieset::findOrFail($id);
        
        $request->validate([
            'category' => 'required|string|max:255',
            'parts' => 'required|array',
            'parts.*.cavity' => 'required|integer',
            'parts.*.code' => 'required|string|max:255',
            'parts.*.name' => 'required|string|max:255',
            'parts.*.desc' => 'nullable|string|max:255',
            'parts.*.shoot' => 'required|integer|min:0',
        ]);

        $partCodes = collect($request->parts)->pluck('code')->filter()->unique()->values();
        $catalogStocks = $partCodes->isNotEmpty()
            ? MasterPart::whereNull('dieset_id')->whereIn('part_code', $partCodes)->pluck('current_stock', 'part_code')
            : collect();

        foreach ($request->parts as $partData) {
            $dieset->parts()->create([
                'category' => $request->category,
                'cavity_number' => $partData['cavity'],
                'part_code' => $partData['code'],
                'name' => $partData['name'],
                'description' => $partData['desc'] ?? null,
                'actual_shoot' => $partData['shoot'],
                'max_shoot' => 3000000,
                'current_stock' => (int) ($catalogStocks[$partData['code']] ?? 0),
                'status' => 'active'
            ]);
        }

        return back()->with('success', 'Item Parts berhasil di-generate dan disimpan!');
    }

    public function updatePart(Request $request, $dieset_id, $part_id)
    {
        $part = MasterPart::where('dieset_id', $dieset_id)->findOrFail($part_id);
        
        $validated = $request->validate([
            'part_code' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'actual_shoot' => 'required|integer|min:0',
        ]);

        $part->update($validated);
        return back()->with('success', 'Data Part berhasil diperbarui!');
    }

    public function destroyPart($dieset_id, $part_id)
    {
        $part = MasterPart::where('dieset_id', $dieset_id)->findOrFail($part_id);
        $part->delete();
        return back()->with('success', 'Data Part berhasil dihapus!');
    }
}