<?php

namespace App\Http\Controllers;

use App\Models\MasterDieset;
use App\Models\MasterPart;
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

        // Stok Part Kritis (<= 2 unit per BRD standar PT IFU / Compotec)
        $lowStockParts = MasterPart::where('current_stock', '<=', 2)->count();
        $safeStockParts = MasterPart::where('current_stock', '>', 2)->count();
        $totalCatalogParts = MasterPart::whereNull('dieset_id')->count();

        // Data Pop-up Reminder Stok Kritis (belum direvisi & belum masuk list order)
        $criticalStockPayload = $this->buildCriticalStockPayload();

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
            'criticalStockPayload'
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

        // Jika stok sudah direvisi menjadi aman (> 2), bersihkan status list order
        if ($newStock > 2) {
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
        ]);

        $part = MasterPart::findOrFail($id);
        $note = trim((string) ($validated['order_note'] ?? ''));

        $part->is_ordered = true;
        $part->ordered_at = now();
        $part->ordered_by = $request->user()?->id;
        $part->order_note = $note !== '' ? $note : 'Masuk List Order dari Reminder Dashboard';

        $timestamp = now()->format('d/m/Y H:i');
        $noteEntry = "[Masuk List Order" . ($note !== '' ? ": {$note}" : '') . " - {$timestamp}]";
        $part->item_notes = ($part->item_notes ? $part->item_notes . ' | ' : '') . $noteEntry;
        $part->save();

        return response()->json([
            'message' => "{$part->part_code} ({$part->name}) berhasil dimasukkan ke List Order.",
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
            $query = MasterPart::where('current_stock', '<=', 2)
                ->where('is_ordered', false);

            if (!empty($validated['part_ids'])) {
                $query->whereIn('id', $validated['part_ids']);
            }

            return $query->update([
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
            ->where('current_stock', '<=', 2)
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
                'is_ordered',
                'ordered_at',
                'order_note',
            ]);

        $orderedCriticalCount = MasterPart::where('current_stock', '<=', 2)
            ->where('is_ordered', true)
            ->count();

        $lowStockTotal = $unhandledParts->count() + $orderedCriticalCount;
        $safeStockTotal = MasterPart::where('current_stock', '>', 2)->count();

        $user = auth()->user();
        $canManageStock = $user && ($user->hasRole('Admin') || $user->hasRole('Supervisor'));

        return [
            'unhandled_count' => $unhandledParts->count(),
            'ordered_count' => $orderedCriticalCount,
            'low_stock_total' => $lowStockTotal,
            'safe_stock_total' => $safeStockTotal,
            'can_manage_stock' => $canManageStock,
            'checked_at' => now()->format('d M Y, H:i') . ' WIB',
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
}