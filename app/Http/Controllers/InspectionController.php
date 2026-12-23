<?php

namespace App\Http\Controllers;

use App\Models\MasterDieset;
use App\Models\MasterInspection;
use App\Models\MasterPart;
use App\Models\InspectionHistory;
use App\Models\RepairTicket;
use App\Models\RepairTicketLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Exports\InspectionMonitorExport;
use Maatwebsite\Excel\Facades\Excel;

class InspectionController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('monitoring');
    }

    public function show($id): RedirectResponse
    {
        return redirect()->route('monitoring.show', $id);
    }

    /**
     * Form Input Inspeksi Mold dalam bentuk Checksheet.
     */
    public function create(Request $request): View
    {
        $selectedDiesetId = (int) $request->query('dieset_id', 0);

        $molds = MasterDieset::withCount('parts')
            ->orderByRaw("FIELD(status, 'Active', 'NA')")
            ->orderBy('kode_mold', 'asc')
            ->orderBy('name', 'asc')
            ->get(['id', 'kode_mold', 'name', 'cavity', 'status', 'ownership', 'total_shoot']);

        $dictionary = MasterInspection::where('status', 'active')
            ->orderBy('name', 'asc')
            ->get(['id', 'type', 'name', 'description'])
            ->groupBy('type');

        $kerusakanOptions = ($dictionary->get('kerusakan') ?? collect())->pluck('name')->values()->all();
        $tindakanOptions = ($dictionary->get('tindakan') ?? collect())->pluck('name')->values()->all();
        $alasanOptions = ($dictionary->get('alasan') ?? collect())->pluck('name')->values()->all();

        $defaultCheckpoints = [
            ['area' => 'Cavity & Core', 'item' => 'Kebersihan permukaan cavity & core (bebas kerak/soldering)', 'standard' => 'Bersih, tidak ada goresan/korosi'],
            ['area' => 'Parting Line', 'item' => 'Kerapatan parting line & kondisi gas vent', 'standard' => 'Rapat, tidak ada flash & gas vent lancar'],
            ['area' => 'Cooling System', 'item' => 'Saluran cooling, naple & seal o-ring', 'standard' => 'Tidak bocor, aliran air lancar'],
            ['area' => 'Ejector System', 'item' => 'Gerakan pin ejector & pegas pengembali (spring)', 'standard' => 'Lancar, tidak macet/bengkok'],
            ['area' => 'Guide & Slider', 'item' => 'Guide pin, bushing, angular pin & slider/lifter', 'standard' => 'Pelumasan cukup, tidak kocak/aus'],
            ['area' => 'Clamping & Safety', 'item' => 'Kekencangan baut clamping, locating ring & safety mold', 'standard' => 'Kencang, posisi presisi, aman beroperasi'],
        ];

        return view('inspection-monitor.create', compact(
            'molds',
            'selectedDiesetId',
            'kerusakanOptions',
            'tindakanOptions',
            'alasanOptions',
            'defaultCheckpoints'
        ));
    }

    /**
     * Endpoint JSON untuk memuat daftar part komponen milik mold terpilih pada form checksheet.
     */
    public function moldParts(MasterDieset $dieset): JsonResponse
    {
        $parts = $dieset->parts()
            ->orderBy('category')
            ->orderBy('cavity_number')
            ->orderBy('part_code')
            ->get([
                'id',
                'part_code',
                'name',
                'category',
                'cavity_number',
                'actual_shoot',
                'max_shoot',
                'current_stock',
            ]);

        return response()->json([
            'mold' => [
                'id' => $dieset->id,
                'kode_mold' => $dieset->kode_mold ?: '-',
                'name' => $dieset->name,
                'cavity' => $dieset->cavity ?: '-',
                'status' => $dieset->status,
                'total_shoot' => (int) $dieset->total_shoot,
            ],
            'parts' => $parts->map(fn ($p) => [
                'id' => $p->id,
                'part_code' => $p->part_code ?: '-',
                'name' => $p->name,
                'category' => $p->category ?: 'Umum',
                'cavity_number' => $p->cavity_number ?: '-',
                'actual_shoot' => (int) $p->actual_shoot,
                'max_shoot' => (int) ($p->max_shoot ?: 3000000),
                'current_stock' => (int) $p->current_stock,
            ])->values()->all(),
        ]);
    }

    /**
     * Simpan Checksheet Inspeksi Mold (+ opsi auto-buat Tiket Perbaikan jika ada temuan Repair/Replace).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dieset_id' => 'required|integer|exists:master_diesets,id',
            'inspection_date' => 'required|date',
            'shift' => 'required|string|max:30',
            'shoot_increment' => 'nullable|integer|min:0|max:10000000',
            'checkpoints' => 'required|array|min:1',
            'checkpoints.*.area' => 'required|string|max:100',
            'checkpoints.*.item' => 'required|string|max:255',
            'checkpoints.*.standard' => 'nullable|string|max:255',
            'checkpoints.*.result' => 'required|in:OK,NG,N/A',
            'checkpoints.*.note' => 'nullable|string|max:255',
            'parts' => 'nullable|array',
            'parts.*.part_id' => 'required_with:parts|integer|exists:master_parts,id',
            'parts.*.condition' => 'required_with:parts|in:OK,Repair,Replace',
            'parts.*.damage_details' => 'nullable|string|max:500',
            'parts.*.action_taken' => 'nullable|string|max:500',
            'parts.*.reason' => 'nullable|string|max:500',
            'evidence_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'auto_create_ticket' => 'nullable|boolean',
            'ticket_priority' => 'nullable|in:Low,Medium,High,Urgent',
            'general_notes' => 'nullable|string|max:1000',
        ]);

        $dieset = MasterDieset::with('parts')->findOrFail($validated['dieset_id']);
        $photoPath = null;
        if ($request->hasFile('evidence_photo')) {
            $photoPath = $request->file('evidence_photo')->store('inspections', 'public');
        }

        $inspectionDate = Carbon::parse($validated['inspection_date']);
        $shootIncrement = (int) ($validated['shoot_increment'] ?? 0);

        $checkpoints = collect($validated['checkpoints'])->map(fn ($cp) => [
            'area' => trim($cp['area']),
            'item' => trim($cp['item']),
            'standard' => trim((string) ($cp['standard'] ?? '')),
            'result' => $cp['result'],
            'note' => trim((string) ($cp['note'] ?? '')),
        ])->values()->all();

        $ngCheckpoints = collect($checkpoints)->where('result', 'NG')->values();

        $result = DB::transaction(function () use (
            $dieset,
            $validated,
            $inspectionDate,
            $shootIncrement,
            $checkpoints,
            $ngCheckpoints,
            $photoPath
        ) {
            // Generate Checksheet Code: CHK-YYYYMMDD-XXXX
            $prefix = 'CHK-' . $inspectionDate->format('Ymd') . '-';
            $latestCode = InspectionHistory::where('checksheet_code', 'like', $prefix . '%')
                ->orderByDesc('id')
                ->value('checksheet_code');
            $nextSeq = $latestCode ? ((int) substr($latestCode, strlen($prefix)) + 1) : 1;
            $checksheetCode = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            if ($shootIncrement > 0) {
                $dieset->total_shoot = (int) $dieset->total_shoot + $shootIncrement;
                $dieset->save();
            }

            $partInputs = $validated['parts'] ?? [];
            $validPartIds = $dieset->parts->pluck('id')->flip();
            $createdCount = 0;
            $damagedFindings = [];

            // Jika mold belum punya komponen part terdaftar, buat 1 record part umum agar histori inspeksi tetap terekam utuh
            if (empty($partInputs)) {
                $fallbackPart = $dieset->parts->first();
                if (!$fallbackPart) {
                    $fallbackPart = MasterPart::create([
                        'dieset_id' => $dieset->id,
                        'category' => 'General Mold Check',
                        'cavity_number' => $dieset->cavity ?: '1',
                        'part_code' => ($dieset->kode_mold ?: 'MOLD-' . $dieset->id) . '-GEN',
                        'name' => 'General Assembly - ' . $dieset->name,
                        'description' => 'Pemeriksaan umum checksheet mold',
                        'actual_shoot' => (int) $dieset->total_shoot,
                        'max_shoot' => 3000000,
                        'current_stock' => 1,
                        'status' => 'active',
                    ]);
                    $validPartIds = collect([$fallbackPart->id => 0]);
                }

                $overallCond = $ngCheckpoints->isNotEmpty() ? 'Repair' : 'OK';
                $ngSummary = $ngCheckpoints->map(fn ($c) => "{$c['area']}: {$c['item']}" . ($c['note'] ? " ({$c['note']})" : ''))->implode('; ');
                $partInputs = [[
                    'part_id' => $fallbackPart->id,
                    'condition' => $overallCond,
                    'damage_details' => $ngSummary ?: ($validated['general_notes'] ?? null),
                    'action_taken' => $overallCond === 'OK' ? 'Checksheet Mold OK' : 'Perlu tindak lanjut maintenance',
                    'reason' => $validated['general_notes'] ?? null,
                ]];
            }

            foreach ($partInputs as $idx => $pRow) {
                $partId = (int) $pRow['part_id'];
                if (!$validPartIds->has($partId)) {
                    continue;
                }

                $part = MasterPart::find($partId);
                if (!$part) {
                    continue;
                }

                if ($shootIncrement > 0) {
                    $part->actual_shoot = (int) $part->actual_shoot + $shootIncrement;
                    $part->save();
                }

                $condition = $pRow['condition'];
                $damageDetails = trim((string) ($pRow['damage_details'] ?? ''));
                if ($damageDetails === '' && $condition !== 'OK' && $ngCheckpoints->isNotEmpty()) {
                    $damageDetails = $ngCheckpoints->map(fn ($c) => "{$c['area']}: {$c['item']}")->implode('; ');
                }

                InspectionHistory::create([
                    'checksheet_code' => $checksheetCode,
                    'part_id' => $part->id,
                    'operator_id' => Auth::id(),
                    'inspection_date' => $inspectionDate,
                    'shift' => $validated['shift'],
                    'parts_shoot' => (int) $part->actual_shoot,
                    'total_shoot' => (int) $dieset->total_shoot,
                    'condition' => $condition,
                    'damage_details' => $damageDetails !== '' ? $damageDetails : ($validated['general_notes'] ?? null),
                    'action_taken' => trim((string) ($pRow['action_taken'] ?? '')) ?: ($condition === 'OK' ? 'Kondisi OK (Checksheet)' : null),
                    'reason' => trim((string) ($pRow['reason'] ?? '')) ?: null,
                    'checksheet_items' => $idx === 0 ? $checkpoints : null,
                    'evidence_photo_path' => $photoPath,
                    'report_sent' => false,
                ]);
                $createdCount++;

                if (in_array($condition, ['Repair', 'Replace'], true)) {
                    $damagedFindings[] = [
                        'part' => $part,
                        'condition' => $condition,
                        'damage_details' => $damageDetails,
                    ];
                }
            }

            // Opsi: otomatis buat Tiket Perbaikan jika ada temuan Repair/Replace atau NG checkpoint
            $createdTicket = null;
            if (!empty($validated['auto_create_ticket']) && (!empty($damagedFindings) || $ngCheckpoints->isNotEmpty())) {
                $firstDamage = $damagedFindings[0] ?? null;
                $ticketNumber = RepairTicket::generateTicketNumber();
                $priority = $validated['ticket_priority'] ?? (collect($damagedFindings)->contains('condition', 'Replace') ? 'Urgent' : 'High');

                $descLines = ["Temuan dari Checksheet Inspeksi {$checksheetCode} ({$validated['shift']}):"];
                foreach ($damagedFindings as $f) {
                    $descLines[] = "- [{$f['condition']}] {$f['part']->part_code} {$f['part']->name}" . ($f['damage_details'] ? ": {$f['damage_details']}" : '');
                }
                foreach ($ngCheckpoints as $ng) {
                    $descLines[] = "- [NG Checksheet] {$ng['area']} - {$ng['item']}" . ($ng['note'] ? " ({$ng['note']})" : '');
                }

                $createdTicket = RepairTicket::create([
                    'ticket_number' => $ticketNumber,
                    'dieset_id' => $dieset->id,
                    'part_id' => $firstDamage['part']->id ?? null,
                    'damage_type' => $firstDamage['damage_details'] ?: 'Temuan Checksheet Inspeksi',
                    'reporter_user_id' => Auth::id(),
                    'technician_user_id' => null,
                    'issue_description' => implode("\n", $descLines),
                    'priority' => $priority,
                    'evidence_photo' => $photoPath,
                    'status' => 'Open',
                    'progress_percent' => 0,
                ]);

                RepairTicketLog::create([
                    'repair_ticket_id' => $createdTicket->id,
                    'user_id' => Auth::id(),
                    'action' => 'Tiket Dibuat (Otomatis dari Checksheet)',
                    'note' => "Dibuat otomatis dari Checksheet {$checksheetCode} dengan tingkat urgensi {$priority}.",
                ]);
            }

            return [
                'checksheet_code' => $checksheetCode,
                'created_count' => $createdCount,
                'ticket' => $createdTicket,
            ];
        });

        $msg = "Checksheet inspeksi {$result['checksheet_code']} berhasil disimpan ({$result['created_count']} item komponen diperiksa).";
        if ($result['ticket']) {
            $msg .= " Tiket perbaikan {$result['ticket']->ticket_number} juga otomatis diterbitkan.";
        }

        return redirect()
            ->route('monitoring.show', $dieset->id)
            ->with('success', $msg);
    }

    // =========================================================================
    // FITUR: INSPECTION MONITOR (Halaman 12 PDF)
    // =========================================================================
    public function monitoring(Request $request): View
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $search = $request->input('search');
        $conditionFilter = $request->input('condition', 'all'); // 'all', 'OK', 'Repair', 'Replace'
        $perPage = (int) $request->input('per_page', 10);

        // Overall KPI Metrics for Inspection Monitor
        $kpiQuery = InspectionHistory::query();
        if ($startDate) {
            $kpiQuery->whereDate('inspection_date', '>=', $startDate);
        }
        if ($endDate) {
            $kpiQuery->whereDate('inspection_date', '<=', $endDate);
        }

        $totalInspections = (clone $kpiQuery)->count();
        $okCount = (clone $kpiQuery)->where('condition', 'OK')->count();
        $repairCount = (clone $kpiQuery)->where('condition', 'Repair')->count();
        $replaceCount = (clone $kpiQuery)->where('condition', 'Replace')->count();

        // Total molds that have at least one inspection
        $inspectedMoldsCount = MasterDieset::whereHas('inspectionHistories')->count();
        $totalMolds = MasterDieset::count();

        // Main Query
        $query = MasterDieset::query();

        // Date range filter
        $query->withCount(['inspectionHistories as inspection_count' => function ($q) use ($startDate, $endDate, $conditionFilter) {
            if ($startDate) $q->whereDate('inspection_date', '>=', $startDate);
            if ($endDate) $q->whereDate('inspection_date', '<=', $endDate);
            if ($conditionFilter && $conditionFilter !== 'all') {
                $q->where('condition', $conditionFilter);
            }
        }]);

        // If condition filter applied or date range applied
        if ($conditionFilter && $conditionFilter !== 'all') {
            $query->whereHas('inspectionHistories', function ($q) use ($startDate, $endDate, $conditionFilter) {
                if ($startDate) $q->whereDate('inspection_date', '>=', $startDate);
                if ($endDate) $q->whereDate('inspection_date', '<=', $endDate);
                $q->where('condition', $conditionFilter);
            });
        } elseif ($startDate || $endDate) {
            $query->whereHas('inspectionHistories', function ($q) use ($startDate, $endDate) {
                if ($startDate) $q->whereDate('inspection_date', '>=', $startDate);
                if ($endDate) $q->whereDate('inspection_date', '<=', $endDate);
            });
        }

        // Search Filter across name, kode_mold, ownership, cavity
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('kode_mold', 'like', "%{$search}%")
                  ->orWhere('ownership', 'like', "%{$search}%")
                  ->orWhere('cavity', 'like', "%{$search}%");
            });
        }

        // Eager load latest inspection history to show recent status & date
        $query->with(['inspectionHistories' => function ($q) use ($startDate, $endDate) {
            if ($startDate) $q->whereDate('inspection_date', '>=', $startDate);
            if ($endDate) $q->whereDate('inspection_date', '<=', $endDate);
            $q->latest('inspection_date')->limit(1)->with('operator');
        }]);

        // Order by inspection_count desc, then name asc
        $diesets = $query->orderBy('inspection_count', 'desc')
                         ->orderBy('name', 'asc')
                         ->paginate($perPage)
                         ->withQueryString();

        return view('inspection-monitor.index', compact(
            'diesets',
            'startDate',
            'endDate',
            'search',
            'conditionFilter',
            'perPage',
            'totalInspections',
            'okCount',
            'repairCount',
            'replaceCount',
            'inspectedMoldsCount',
            'totalMolds'
        ));
    }

    // =========================================================================
    // FITUR: DETAIL INSPECTION MONITOR (Halaman 13 PDF)
    // =========================================================================
    public function showMonitoring(Request $request, $id): View
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $conditionFilter = $request->input('condition', 'all');

        $dieset = MasterDieset::with(['parts.inspectionHistories' => function ($q) use ($startDate, $endDate, $conditionFilter) {
            if ($startDate) $q->whereDate('inspection_date', '>=', $startDate);
            if ($endDate) $q->whereDate('inspection_date', '<=', $endDate);
            if ($conditionFilter && $conditionFilter !== 'all') {
                $q->where('condition', $conditionFilter);
            }
            $q->orderBy('inspection_date', 'desc');
        }, 'parts.inspectionHistories.operator'])->findOrFail($id);

        // Gather all histories for this mold to compute stats
        $allHistories = collect();
        foreach ($dieset->parts as $part) {
            foreach ($part->inspectionHistories as $history) {
                $allHistories->push($history);
            }
        }

        $totalMoldInspections = $allHistories->count();
        $okCount = $allHistories->where('condition', 'OK')->count();
        $repairCount = $allHistories->where('condition', 'Repair')->count();
        $replaceCount = $allHistories->where('condition', 'Replace')->count();

        return view('inspection-monitor.show', compact(
            'dieset',
            'startDate',
            'endDate',
            'conditionFilter',
            'totalMoldInspections',
            'okCount',
            'repairCount',
            'replaceCount'
        ));
    }

    // =========================================================================
    // FITUR: EXPORT EXCEL INSPECTION MONITOR (Halaman 14 PDF)
    // =========================================================================
    public function export(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        
        $fileName = 'Inspection_Monitor_' . date('Ymd_His') . '.xlsx';
        
        return Excel::download(new InspectionMonitorExport($startDate, $endDate), $fileName);
    }
}