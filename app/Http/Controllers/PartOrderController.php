<?php

namespace App\Http\Controllers;

use App\Models\MasterPart;
use App\Models\PartOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartOrderController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        // KPI Global (tidak terpengaruh filter & paginasi)
        $totalOrders = PartOrder::count();
        $requestedCount = PartOrder::where('status', 'Requested')->count();
        $orderedCount = PartOrder::where('status', 'Ordered')->count();
        $receivedCount = PartOrder::where('status', 'Received')->count();
        $cancelledCount = PartOrder::where('status', 'Cancelled')->count();

        $query = PartOrder::with(['part.dieset', 'requester']);

        if (in_array($statusFilter, ['Requested', 'Ordered', 'Received', 'Cancelled'], true)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('supplier', 'like', "%{$search}%")
                    ->orWhere('po_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('part', function ($partQuery) use ($search) {
                        $partQuery->where('part_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhereHas('dieset', function ($moldQuery) use ($search) {
                                $moldQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('kode_mold', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $orders = $query
            ->orderByRaw("FIELD(status, 'Requested', 'Ordered', 'Received', 'Cancelled')")
            ->orderByRaw("FIELD(priority, 'Urgent', 'High', 'Normal')")
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        // Pilihan part untuk modal Tambah Order (prioritaskan stok kritis di atas)
        $availableParts = MasterPart::with('dieset:id,name,kode_mold')
            ->orderBy('current_stock', 'asc')
            ->orderBy('part_code', 'asc')
            ->get(['id', 'dieset_id', 'part_code', 'name', 'category', 'current_stock']);

        return view('part-orders.index', compact(
            'orders',
            'availableParts',
            'statusFilter',
            'search',
            'perPage',
            'totalOrders',
            'requestedCount',
            'orderedCount',
            'receivedCount',
            'cancelledCount'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'master_part_id' => 'required|integer|exists:master_parts,id',
            'order_qty' => 'required|integer|min:1|max:100000',
            'priority' => 'required|in:Normal,High,Urgent',
            'status' => 'nullable|in:Requested,Ordered',
            'supplier' => 'nullable|string|max:150',
            'po_number' => 'nullable|string|max:100',
            'expected_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $order = DB::transaction(function () use ($validated, $request) {
            $part = MasterPart::findOrFail($validated['master_part_id']);

            $order = PartOrder::create([
                'order_number' => PartOrder::generateOrderNumber(),
                'master_part_id' => $part->id,
                'order_qty' => (int) $validated['order_qty'],
                'stock_at_order' => (int) $part->current_stock,
                'priority' => $validated['priority'],
                'status' => $validated['status'] ?? 'Requested',
                'supplier' => $validated['supplier'] ?? null,
                'po_number' => $validated['po_number'] ?? null,
                'expected_date' => $validated['expected_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'requested_by' => $request->user()?->id,
            ]);

            PartOrder::syncPartOrderedFlag($part->id);

            return $order;
        });

        return redirect()
            ->route('part-orders.index')
            ->with('success', "Order {$order->order_number} berhasil ditambahkan ke List Order.");
    }

    public function update(Request $request, PartOrder $partOrder): RedirectResponse
    {
        $validated = $request->validate([
            'order_qty' => 'required|integer|min:1|max:100000',
            'priority' => 'required|in:Normal,High,Urgent',
            'status' => 'required|in:Requested,Ordered,Received,Cancelled',
            'supplier' => 'nullable|string|max:150',
            'po_number' => 'nullable|string|max:100',
            'expected_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $stockAdded = false;
        $addedQty = 0;

        DB::transaction(function () use ($validated, $partOrder, &$stockAdded, &$addedQty) {
            $wasReceived = $partOrder->status === 'Received';
            $isNowReceived = $validated['status'] === 'Received';

            $partOrder->order_qty = (int) $validated['order_qty'];
            $partOrder->priority = $validated['priority'];
            $partOrder->status = $validated['status'];
            $partOrder->supplier = $validated['supplier'] ?? null;
            $partOrder->po_number = $validated['po_number'] ?? null;
            $partOrder->expected_date = $validated['expected_date'] ?? null;
            $partOrder->notes = $validated['notes'] ?? null;

            if ($isNowReceived && !$wasReceived) {
                $partOrder->received_at = now();
                $part = MasterPart::find($partOrder->master_part_id);
                if ($part) {
                    $oldStock = (int) $part->current_stock;
                    $addedQty = (int) $partOrder->order_qty;
                    $part->current_stock = $oldStock + $addedQty;
                    $timestamp = now()->format('d/m/Y H:i');
                    $noteEntry = "[Penerimaan Order {$partOrder->order_number}: +{$addedQty} unit ({$oldStock} -> {$part->current_stock}) - {$timestamp}]";
                    $part->item_notes = ($part->item_notes ? $part->item_notes . ' | ' : '') . $noteEntry;
                    $part->save();
                    $stockAdded = true;
                }
            }

            $partOrder->save();
            PartOrder::syncPartOrderedFlag($partOrder->master_part_id);
        });

        $msg = $stockAdded
            ? "Order {$partOrder->order_number} ditandai Received dan stok part otomatis bertambah +{$addedQty} unit."
            : "Order {$partOrder->order_number} berhasil diperbarui.";

        return back()->with('success', $msg);
    }

    public function receive(Request $request, PartOrder $partOrder): RedirectResponse
    {
        if ($partOrder->status === 'Received') {
            return back()->with('success', "Order {$partOrder->order_number} sudah berstatus Received.");
        }

        if ($partOrder->status === 'Cancelled') {
            return back()->with('error', "Order {$partOrder->order_number} sudah dibatalkan dan tidak bisa diterima.");
        }

        $validated = $request->validate([
            'received_qty' => 'nullable|integer|min:1|max:100000',
        ]);

        $qtyToAdd = (int) ($validated['received_qty'] ?? $partOrder->order_qty);

        DB::transaction(function () use ($partOrder, $qtyToAdd) {
            $partOrder->order_qty = $qtyToAdd;
            $partOrder->status = 'Received';
            $partOrder->received_at = now();
            $partOrder->save();

            $part = MasterPart::find($partOrder->master_part_id);
            if ($part) {
                $oldStock = (int) $part->current_stock;
                $part->current_stock = $oldStock + $qtyToAdd;
                $timestamp = now()->format('d/m/Y H:i');
                $noteEntry = "[Penerimaan Order {$partOrder->order_number}: +{$qtyToAdd} unit ({$oldStock} -> {$part->current_stock}) - {$timestamp}]";
                $part->item_notes = ($part->item_notes ? $part->item_notes . ' | ' : '') . $noteEntry;
                $part->save();
            }

            PartOrder::syncPartOrderedFlag($partOrder->master_part_id);
        });

        return back()->with('success', "Barang untuk {$partOrder->order_number} telah diterima! Stok bertambah +{$qtyToAdd} unit.");
    }

    public function destroy(PartOrder $partOrder): RedirectResponse
    {
        $orderNumber = $partOrder->order_number;
        $partId = $partOrder->master_part_id;

        DB::transaction(function () use ($partOrder, $partId) {
            $partOrder->delete();
            PartOrder::syncPartOrderedFlag($partId);
        });

        return back()->with('success', "Order {$orderNumber} berhasil dihapus dari List Order.");
    }
}
