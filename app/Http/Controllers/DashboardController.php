<?php

namespace App\Http\Controllers;

use App\Models\EmailReport;
use App\Models\MasterDieset;
use App\Models\MasterPart;
use App\Models\PartOrder;
use App\Models\InspectionHistory;
use App\Models\RepairTicket;
use App\Models\MoldRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // 1. Data Metric Cards (Utilitarian Industrial KPIs)
        $totalMolds = MasterDieset::count();
        $activeMolds = MasterDieset::where('status', 'Active')->count();
        $naMolds = MasterDieset::where('status', '!=', 'Active')->count();

        // Stok Part Kritis (<= min_stock per part, default 2 unit)
        $lowStockParts = MasterPart::whereRaw('current_stock <= COALESCE(min_stock, 2)')->count();
        $safeStockParts = MasterPart::whereRaw('current_stock > COALESCE(min_stock, 2)')->count();
        $totalCatalogParts = MasterPart::whereNull('dieset_id')->count();

        // Data Pop-up Reminder Stok Kritis & Update Status Pengadaan Part
        $criticalStockPayload = $this->buildCriticalStockPayload();
        $justLoggedIn = (bool) session('just_logged_in', false);

        // 6. Request 1: Mold Aktif Berdasarkan Waktu Penggunaan Terakhir (Bulan & Tahun)
        $activeMoldsByLastUsage = $this->buildActiveMoldsByLastUsage();

        // 7. Request 3: Informasi Mold Paling Banyak Mengalami Kerusakan
        $topDamagedMolds = $this->buildTopDamagedMolds();

        // 8. Request 2B: Data Penerima & Preview Email Notifikasi
        $emailRecipients = EmailReport::orderByRaw("FIELD(status, 'Aktif', 'Nonaktif')")
            ->orderBy('full_name')
            ->get();
        $activeEmailRecipients = $emailRecipients->where('status', 'Aktif')->values();
        $emailPreviewMeta = [
            'from_name' => config('mail.from.name', 'DAS - PT. Ina Forma Ultima'),
            'from_address' => config('mail.from.address', 'noreply@indah-corp.com'),
            'subject' => '[DAS PT. Ina Forma Ultima] Peringatan Stok Kritis Spare Part (' . $lowStockParts . ' Item) - ' . now()->format('d-m-Y H:i'),
            'attachment' => 'LessStockMoldParts_' . now()->format('Ymd') . '.xlsx',
            'sent_at' => now()->format('d M Y, H:i') . ' WIB',
            'sample_items' => MasterPart::whereRaw('current_stock <= COALESCE(min_stock, 2)')
                ->orderBy('current_stock', 'asc')
                ->orderBy('part_code', 'asc')
                ->limit(5)
                ->get(['part_code', 'name', 'current_stock', 'is_ordered'])
                ->map(fn ($p) => [
                    'part_code' => $p->part_code ?: '-',
                    'name' => $p->name,
                    'current_stock' => (int) $p->current_stock,
                    'is_ordered' => (bool) $p->is_ordered,
                ])
                ->all(),
        ];

        // Inspeksi 30 Hari Terakhir
        $thirtyDaysAgo = Carbon::now()->subDays(30);
        $inspections30Days = InspectionHistory::where('inspection_date', '>=', $thirtyDaysAgo)->count();
        $totalInspections = InspectionHistory::count();

        // Tiket Perbaikan & SPK Mold
        $activeTicketsCount = RepairTicket::whereIn('status', ['Open', 'In Progress', 'Pending Part'])->count();
        $urgentTicketsCount = RepairTicket::whereIn('status', ['Open', 'In Progress'])->where('priority', 'Urgent')->count();
        $activeSpkCount = MoldRequest::where('status', 'In Progress')->count();

        // Total Operator Aktif
        $totalOperators = User::whereHas('roles', function ($q) {
            $q->where('name', 'Operator');
        })->count();

        // 2. Data Tabel: 5 Inspeksi Terbaru
        $recentInspections = InspectionHistory::with(['part.dieset', 'operator'])
            ->orderBy('inspection_date', 'desc')
            ->take(5)
            ->get();

        // 3. Tiket Perbaikan Aktif Terbaru
        $recentTickets = RepairTicket::with(['dieset', 'technician', 'reporter'])
            ->whereIn('status', ['Open', 'In Progress', 'Pending Part'])
            ->orderByRaw("FIELD(priority, 'Urgent', 'High', 'Medium', 'Low')")
            ->orderBy('created_at', 'desc')
            ->take(4)
            ->get();

        // 4. SPK Pembuatan Mold Berjalan
        $activeSpks = MoldRequest::with(['stages'])
            ->where('status', 'In Progress')
            ->orderBy('target_date', 'asc')
            ->take(4)
            ->get();

        // 5. Data Grafik: Tren Aktivitas Inspeksi 7 Hari Terakhir
        $chartDates = [];
        $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $dateKey = $date->format('Y-m-d');
            $chartDates[] = $date->format('d M');
            $chartData[] = InspectionHistory::whereDate('inspection_date', $dateKey)->count();
        }

        $maxChartVal = max(array_merge([1], $chartData));

        return view('dashboard', compact(
            'totalMolds',
            'activeMolds',
            'naMolds',
            'lowStockParts',
            'safeStockParts',
            'totalCatalogParts',
            'inspections30Days',
            'totalInspections',
            'activeTicketsCount',
            'urgentTicketsCount',
            'activeSpkCount',
            'totalOperators',
            'recentInspections',
            'recentTickets',
            'activeSpks',
            'chartDates',
            'chartData',
            'maxChartVal',
            'criticalStockPayload',
            'justLoggedIn',
            'activeMoldsByLastUsage',
            'topDamagedMolds',
            'emailRecipients',
            'activeEmailRecipients',
            'emailPreviewMeta'
        ));
    }

    public function criticalStockAlerts(): JsonResponse
    {
        return response()->json($this->buildCriticalStockPayload());
    }

    public function reviseCriticalStock(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'current_stock' => 'required|integer|min:0|max:999999',
            'adjustment_reason' => 'nullable|string|max:255',
        ]);

        $part = MasterPart::findOrFail($id);
        $oldStock = $part->current_stock;
        $newStock = (int) $validated['current_stock'];

        $part->current_stock = $newStock;

        // Jika stok sudah direvisi menjadi aman (> min_stock), bersihkan status list order
        $minStock = (int) ($part->min_stock ?? 2);
        if ($newStock > $minStock) {
            $part->is_ordered = false;
            $part->ordered_at = null;
            $part->ordered_by = null;
            $part->order_note = null;
        }

        $reason = trim((string) ($validated['adjustment_reason'] ?? ''));
        $timestamp = now()->format('d/m/Y H:i');
        $noteEntry = $reason !== ''
            ? "[Revisi Stok: {$oldStock} -> {$newStock} ({$reason}) - {$timestamp}]"
            : "[Revisi Stok: {$oldStock} -> {$newStock} - {$timestamp}]";
        $part->item_notes = ($part->item_notes ? $part->item_notes . ' | ' : '') . $noteEntry;
        $part->save();

        return response()->json([
            'message' => "Stok {$part->part_code} ({$part->name}) berhasil direvisi dari {$oldStock} menjadi {$newStock} unit.",
            'data' => $this->buildCriticalStockPayload(),
        ]);
    }

    public function markPartOrdered(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'order_note' => 'nullable|string|max:255',
            'order_qty' => 'nullable|integer|min:1|max:100000',
        ]);

        $part = MasterPart::findOrFail($id);
        $note = trim((string) ($validated['order_note'] ?? ''));
        $orderQty = (int) ($validated['order_qty'] ?? 5);

        $order = DB::transaction(function () use ($part, $note, $orderQty, $request) {
            $existingActive = PartOrder::where('master_part_id', $part->id)
                ->whereIn('status', ['Requested', 'Ordered'])
                ->first();

            if (!$existingActive) {
                $existingActive = PartOrder::create([
                    'order_number' => PartOrder::generateOrderNumber(),
                    'master_part_id' => $part->id,
                    'order_qty' => $orderQty,
                    'stock_at_order' => (int) $part->current_stock,
                    'priority' => ((int) $part->current_stock <= 0) ? 'Urgent' : 'High',
                    'status' => 'Requested',
                    'notes' => $note !== '' ? $note : 'Masuk List Order dari Reminder Dashboard',
                    'requested_by' => $request->user()?->id,
                ]);
            }

            $timestamp = now()->format('d/m/Y H:i');
            $noteEntry = "[Masuk List Order {$existingActive->order_number}" . ($note !== '' ? ": {$note}" : '') . " - {$timestamp}]";
            $part->item_notes = ($part->item_notes ? $part->item_notes . ' | ' : '') . $noteEntry;
            $part->save();

            PartOrder::syncPartOrderedFlag($part->id);

            return $existingActive;
        });

        return response()->json([
            'message' => "{$part->part_code} ({$part->name}) berhasil dimasukkan ke List Order ({$order->order_number}).",
            'data' => $this->buildCriticalStockPayload(),
        ]);
    }

    public function markAllPartsOrdered(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'part_ids' => 'nullable|array',
            'part_ids.*' => 'integer|exists:master_parts,id',
            'order_note' => 'nullable|string|max:255',
        ]);

        $note = trim((string) ($validated['order_note'] ?? ''));
        $orderNoteText = $note !== '' ? $note : 'Masuk List Order Massal dari Reminder Dashboard';
        $userId = $request->user()?->id;
        $now = now();

        $affected = DB::transaction(function () use ($validated, $orderNoteText, $userId, $now) {
            $query = MasterPart::whereRaw('current_stock <= COALESCE(min_stock, 2)')
                ->where('is_ordered', false);

            if (!empty($validated['part_ids'])) {
                $query->whereIn('id', $validated['part_ids']);
            }

            $parts = $query->get(['id', 'current_stock']);
            if ($parts->isEmpty()) {
                return 0;
            }

            $existingActiveIds = PartOrder::whereIn('master_part_id', $parts->pluck('id'))
                ->whereIn('status', ['Requested', 'Ordered'])
                ->pluck('master_part_id')
                ->flip();

            $prefix = 'ORD-' . $now->format('Ymd') . '-';
            $latest = PartOrder::withTrashed()
                ->where('order_number', 'like', $prefix . '%')
                ->orderByDesc('id')
                ->value('order_number');
            $nextSeq = $latest ? ((int) substr($latest, strlen($prefix)) + 1) : 1;

            $insertRows = [];
            foreach ($parts as $part) {
                if (!$existingActiveIds->has($part->id)) {
                    $insertRows[] = [
                        'order_number' => $prefix . str_pad((string) $nextSeq++, 4, '0', STR_PAD_LEFT),
                        'master_part_id' => $part->id,
                        'order_qty' => 5,
                        'stock_at_order' => (int) $part->current_stock,
                        'priority' => ((int) $part->current_stock <= 0) ? 'Urgent' : 'High',
                        'status' => 'Requested',
                        'notes' => $orderNoteText,
                        'requested_by' => $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($insertRows, 100) as $chunk) {
                DB::table('part_orders')->insert($chunk);
            }

            return MasterPart::whereIn('id', $parts->pluck('id'))->update([
                'is_ordered' => true,
                'ordered_at' => $now,
                'ordered_by' => $userId,
                'order_note' => $orderNoteText,
                'updated_at' => $now,
            ]);
        });

        return response()->json([
            'message' => "{$affected} item stok kritis berhasil dimasukkan ke List Order.",
            'data' => $this->buildCriticalStockPayload(),
        ]);
    }

    private function buildCriticalStockPayload(): array
    {
        $unhandledParts = MasterPart::with('dieset:id,name,kode_mold')
            ->whereRaw('current_stock <= COALESCE(min_stock, 2)')
            ->where('is_ordered', false)
            ->orderBy('current_stock', 'asc')
            ->orderBy('part_code', 'asc')
            ->get([
                'id',
                'dieset_id',
                'part_code',
                'name',
                'category',
                'cavity_number',
                'current_stock',
                'min_stock',
                'is_ordered',
                'ordered_at',
                'order_note',
            ]);

        $orderedCriticalCount = MasterPart::whereRaw('current_stock <= COALESCE(min_stock, 2)')
            ->where('is_ordered', true)
            ->count();

        $lowStockTotal = $unhandledParts->count() + $orderedCriticalCount;
        $safeStockTotal = MasterPart::whereRaw('current_stock > COALESCE(min_stock, 2)')->count();

        // Update Status Pengadaan Part (PartOrder)
        $orderRequestedCount = PartOrder::where('status', 'Requested')->count();
        $orderOrderedCount = PartOrder::where('status', 'Ordered')->count();
        $orderReceivedRecentCount = PartOrder::where('status', 'Received')
            ->where('received_at', '>=', now()->subDays(14))
            ->count();

        $recentOrders = PartOrder::with(['part.dieset:id,name,kode_mold', 'requester:id,name'])
            ->orderByRaw("FIELD(status, 'Requested', 'Ordered', 'Received', 'Cancelled')")
            ->orderByDesc('updated_at')
            ->limit(15)
            ->get()
            ->map(function (PartOrder $order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'part_code' => $order->part?->part_code ?: '-',
                    'part_name' => $order->part?->name ?: 'Part Dihapus',
                    'mold_name' => $order->part?->dieset?->name,
                    'current_stock' => (int) ($order->part?->current_stock ?? 0),
                    'order_qty' => (int) $order->order_qty,
                    'priority' => $order->priority,
                    'status' => $order->status,
                    'supplier' => $order->supplier ?: '-',
                    'po_number' => $order->po_number ?: '-',
                    'expected_date' => $order->expected_date ? $order->expected_date->format('d M Y') : '-',
                    'updated_at' => $order->updated_at ? $order->updated_at->format('d M Y, H:i') . ' WIB' : '-',
                ];
            })
            ->values()
            ->all();

        $user = auth()->user();
        $canManageStock = $user && ($user->hasRole('Admin') || $user->hasRole('Supervisor'));

        return [
            'unhandled_count' => $unhandledParts->count(),
            'ordered_count' => $orderedCriticalCount,
            'low_stock_total' => $lowStockTotal,
            'safe_stock_total' => $safeStockTotal,
            'can_manage_stock' => $canManageStock,
            'checked_at' => now()->format('d M Y, H:i') . ' WIB',
            'procurement_summary' => [
                'requested' => $orderRequestedCount,
                'ordered' => $orderOrderedCount,
                'received_recent' => $orderReceivedRecentCount,
                'total_active_orders' => $orderRequestedCount + $orderOrderedCount,
            ],
            'recent_orders' => $recentOrders,
            'items' => $unhandledParts->map(function (MasterPart $part) {
                return [
                    'id' => $part->id,
                    'part_code' => $part->part_code ?: '-',
                    'name' => $part->name,
                    'category' => $part->category ?: 'Katalog Umum',
                    'cavity_number' => $part->cavity_number,
                    'current_stock' => (int) $part->current_stock,
                    'dieset_id' => $part->dieset_id,
                    'mold_name' => $part->dieset?->name,
                    'kode_mold' => $part->dieset?->kode_mold,
                ];
            })->values()->all(),
        ];
    }

    /**
     * Request 1: Mengelompokkan mold aktif berdasarkan Bulan & Tahun penggunaan terakhir.
     */
    private function buildActiveMoldsByLastUsage(): array
    {
        $activeMolds = MasterDieset::where('status', 'Active')
            ->orderBy('kode_mold')
            ->get(['id', 'kode_mold', 'name', 'ownership', 'last_used_month', 'last_used_year']);

        $totalActive = $activeMolds->count();
        if ($totalActive === 0) {
            return [];
        }

        $lastInspByDieset = DB::table('inspection_histories as ih')
            ->join('master_parts as mp', 'mp.id', '=', 'ih.part_id')
            ->whereNotNull('mp.dieset_id')
            ->groupBy('mp.dieset_id')
            ->selectRaw('mp.dieset_id, MAX(ih.inspection_date) as last_used')
            ->pluck('last_used', 'dieset_id');

        $lastTicketByDieset = DB::table('repair_tickets')
            ->whereNull('deleted_at')
            ->whereNotNull('dieset_id')
            ->groupBy('dieset_id')
            ->selectRaw('dieset_id, MAX(created_at) as last_used')
            ->pluck('last_used', 'dieset_id');

        $indoMonths = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $buckets = [];
        foreach ($activeMolds as $mold) {
            $inspDate = $lastInspByDieset[$mold->id] ?? null;
            $tktDate = $lastTicketByDieset[$mold->id] ?? null;
            $manualTs = ($mold->last_used_month && $mold->last_used_year)
                ? Carbon::create((int) $mold->last_used_year, (int) $mold->last_used_month, 1)->endOfMonth()
                : null;

            $latestTs = null;
            $isManualWinner = false;
            if ($inspDate && $tktDate) {
                $latestTs = Carbon::parse($inspDate)->greaterThanOrEqualTo(Carbon::parse($tktDate))
                    ? Carbon::parse($inspDate)
                    : Carbon::parse($tktDate);
            } elseif ($inspDate) {
                $latestTs = Carbon::parse($inspDate);
            } elseif ($tktDate) {
                $latestTs = Carbon::parse($tktDate);
            }

            if ($manualTs && (!$latestTs || $manualTs->greaterThanOrEqualTo($latestTs))) {
                $latestTs = $manualTs;
                $isManualWinner = true;
            }

            if ($latestTs) {
                $key = $latestTs->format('Y-m');
                $label = ($indoMonths[$latestTs->month] ?? $latestTs->format('M')) . ' ' . $latestTs->year;
                $lastUsedLabel = $isManualWinner ? $label : $latestTs->format('d M Y');
                $sortOrder = (int) $latestTs->format('Ym');
            } else {
                $key = 'never';
                $label = 'Belum Ada Riwayat Penggunaan';
                $lastUsedLabel = 'Belum tercatat';
                $sortOrder = 0;
            }

            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $label,
                    'sort_order' => $sortOrder,
                    'count' => 0,
                    'percent' => 0,
                    'is_never' => $key === 'never',
                    'molds' => [],
                ];
            }

            $buckets[$key]['count']++;
            $buckets[$key]['molds'][] = [
                'id' => $mold->id,
                'kode_mold' => $mold->kode_mold ?: '-',
                'name' => $mold->name,
                'ownership' => $mold->ownership ?: '-',
                'last_used_label' => $lastUsedLabel,
            ];
        }

        usort($buckets, fn ($a, $b) => $b['sort_order'] <=> $a['sort_order']);

        foreach ($buckets as &$bucket) {
            $bucket['percent'] = round(($bucket['count'] / $totalActive) * 100, 1);
        }

        return $buckets;
    }

    /**
     * Request 3: Ranking mold yang paling banyak mengalami kerusakan (Inspeksi Repair/Replace + Tiket Perbaikan).
     */
    private function buildTopDamagedMolds(): array
    {
        $inspDamages = DB::table('inspection_histories as ih')
            ->join('master_parts as mp', 'mp.id', '=', 'ih.part_id')
            ->whereNotNull('mp.dieset_id')
            ->whereIn('ih.condition', ['Repair', 'Replace'])
            ->groupBy('mp.dieset_id')
            ->selectRaw("
                mp.dieset_id,
                SUM(CASE WHEN ih.`condition` = 'Repair' THEN 1 ELSE 0 END) as repair_count,
                SUM(CASE WHEN ih.`condition` = 'Replace' THEN 1 ELSE 0 END) as replace_count,
                MAX(ih.inspection_date) as last_damage_at
            ")
            ->get()
            ->keyBy('dieset_id');

        $ticketDamages = DB::table('repair_tickets')
            ->whereNull('deleted_at')
            ->whereNotNull('dieset_id')
            ->groupBy('dieset_id')
            ->selectRaw('dieset_id, COUNT(*) as ticket_count, MAX(created_at) as last_ticket_at')
            ->get()
            ->keyBy('dieset_id');

        $allDiesetIds = $inspDamages->keys()->merge($ticketDamages->keys())->unique()->values();
        if ($allDiesetIds->isEmpty()) {
            return [];
        }

        $molds = MasterDieset::whereIn('id', $allDiesetIds)
            ->get(['id', 'kode_mold', 'name', 'status', 'ownership'])
            ->keyBy('id');

        $ranked = [];
        foreach ($allDiesetIds as $diesetId) {
            $mold = $molds->get($diesetId);
            if (!$mold) {
                continue;
            }

            $insp = $inspDamages->get($diesetId);
            $tkt = $ticketDamages->get($diesetId);

            $repairCount = (int) ($insp->repair_count ?? 0);
            $replaceCount = (int) ($insp->replace_count ?? 0);
            $ticketCount = (int) ($tkt->ticket_count ?? 0);
            $total = $repairCount + $replaceCount + $ticketCount;

            if ($total <= 0) {
                continue;
            }

            $lastDate = null;
            if (!empty($insp->last_damage_at) && !empty($tkt->last_ticket_at)) {
                $lastDate = Carbon::parse($insp->last_damage_at)->greaterThanOrEqualTo(Carbon::parse($tkt->last_ticket_at))
                    ? Carbon::parse($insp->last_damage_at)
                    : Carbon::parse($tkt->last_ticket_at);
            } elseif (!empty($insp->last_damage_at)) {
                $lastDate = Carbon::parse($insp->last_damage_at);
            } elseif (!empty($tkt->last_ticket_at)) {
                $lastDate = Carbon::parse($tkt->last_ticket_at);
            }

            $ranked[] = [
                'id' => $mold->id,
                'kode_mold' => $mold->kode_mold ?: '-',
                'name' => $mold->name,
                'status' => $mold->status,
                'repair_count' => $repairCount,
                'replace_count' => $replaceCount,
                'ticket_count' => $ticketCount,
                'total_damages' => $total,
                'last_damage_label' => $lastDate ? $lastDate->format('d M Y') : '-',
                'last_damage_ts' => $lastDate ? $lastDate->timestamp : 0,
            ];
        }

        usort($ranked, function ($a, $b) {
            if ($b['total_damages'] !== $a['total_damages']) {
                return $b['total_damages'] <=> $a['total_damages'];
            }
            return $b['last_damage_ts'] <=> $a['last_damage_ts'];
        });

        $top = array_slice($ranked, 0, 8);
        $maxCount = !empty($top) ? max(1, $top[0]['total_damages']) : 1;

        foreach ($top as &$item) {
            $item['bar_percent'] = max(12, round(($item['total_damages'] / $maxCount) * 100));
        }

        return $top;
    }
}