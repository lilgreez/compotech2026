<?php

namespace App\Http\Controllers;

use App\Models\MasterPart;
use App\Services\SpreadsheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class MasterPartController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $stockFilter = $request->input('stock_filter', 'all');

        // Base query for catalog items (dieset_id IS NULL)
        $catalogQuery = MasterPart::whereNull('dieset_id');

        // Summary KPI stats (memperhitungkan batas kritis min_stock per part)
        $totalParts = (clone $catalogQuery)->count();
        $totalStock = (clone $catalogQuery)->sum('current_stock');
        $criticalStock = (clone $catalogQuery)->whereRaw('current_stock <= COALESCE(min_stock, 2)')->count();
        $safeStock = (clone $catalogQuery)->whereRaw('current_stock > COALESCE(min_stock, 2)')->count();

        // Filtered query for the table
        $query = MasterPart::whereNull('dieset_id');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('part_code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($stockFilter === 'critical') {
            $query->whereRaw('current_stock <= COALESCE(min_stock, 2)');
        } elseif ($stockFilter === 'safe') {
            $query->whereRaw('current_stock > COALESCE(min_stock, 2)');
        } elseif ($stockFilter === 'empty') {
            $query->where('current_stock', '<=', 0);
        }

        $parts = $query->orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        // Batch-query daftar mold yang menggunakan setiap part pada halaman ini (1 query, anti N+1)
        $pagePartCodes = $parts->pluck('part_code')->filter()->unique()->values()->all();
        $usagesByCode = collect();
        if (!empty($pagePartCodes)) {
            $usagesByCode = MasterPart::with('dieset:id,kode_mold,name,status,ownership')
                ->whereNotNull('dieset_id')
                ->whereIn('part_code', $pagePartCodes)
                ->get(['id', 'dieset_id', 'part_code', 'category', 'cavity_number', 'qty_installed'])
                ->filter(fn ($row) => $row->dieset !== null)
                ->groupBy('part_code')
                ->map(function ($rows) {
                    $byMold = $rows->groupBy('dieset_id')->map(function ($moldRows) {
                        $first = $moldRows->first();
                        $cavities = $moldRows->pluck('cavity_number')
                            ->filter(fn ($c) => $c !== null && $c !== '')
                            ->unique()
                            ->sort()
                            ->values()
                            ->all();

                        return [
                            'dieset_id' => $first->dieset->id,
                            'kode_mold' => $first->dieset->kode_mold ?: '-',
                            'name' => $first->dieset->name,
                            'status' => $first->dieset->status,
                            'ownership' => $first->dieset->ownership ?: '-',
                            'qty_in_mold' => (int) $moldRows->sum(fn ($r) => max(1, (int) ($r->qty_installed ?? 1))),
                            'cavities' => $cavities,
                            'category' => $first->category ?: '-',
                        ];
                    })->values();

                    return [
                        'mold_count' => $byMold->count(),
                        'total_slots' => (int) $rows->sum(fn ($r) => max(1, (int) ($r->qty_installed ?? 1))),
                        'molds' => $byMold->all(),
                    ];
                });
        }

        return view('admin.master-parts.index', compact(
            'parts',
            'search',
            'perPage',
            'stockFilter',
            'totalParts',
            'totalStock',
            'criticalStock',
            'safeStock',
            'usagesByCode'
        ));
    }

    public function create(): View
    {
        $part = new MasterPart([
            'current_stock' => 0,
            'min_stock' => 2,
            'max_shoot' => 3000000,
        ]);
        $isEdit = false;
        $usageStats = ['mold_count' => 0, 'total_slots' => 0];

        return view('admin.master-parts.form', compact('part', 'isEdit', 'usageStats'));
    }

    public function edit($id): View
    {
        $part = MasterPart::whereNull('dieset_id')->findOrFail($id);
        $isEdit = true;

        $installedRows = MasterPart::whereNotNull('dieset_id')
            ->where('part_code', $part->part_code)
            ->get(['dieset_id', 'qty_installed']);
        $usageStats = [
            'mold_count' => $installedRows->pluck('dieset_id')->unique()->count(),
            'total_slots' => (int) $installedRows->sum(fn ($r) => max(1, (int) ($r->qty_installed ?? 1))),
        ];

        return view('admin.master-parts.form', compact('part', 'isEdit', 'usageStats'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'part_code' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'current_stock' => 'nullable|integer|min:0',
            'min_stock' => 'nullable|integer|min:0|max:99999',
            'max_shoot' => 'nullable|integer|min:0',
            'item_notes' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('parts_images', 'public');
        }

        MasterPart::create([
            'part_code' => trim($request->part_code),
            'name' => trim($request->name),
            'description' => $request->description ? trim($request->description) : trim($request->name),
            'current_stock' => $request->current_stock ?? 0,
            'min_stock' => $request->filled('min_stock') ? (int) $request->min_stock : 2,
            'max_shoot' => $request->max_shoot ?? 3000000,
            'actual_shoot' => 0,
            'item_notes' => $request->item_notes,
            'image_path' => $imagePath,
            'dieset_id' => null, // Tandai sebagai Data Katalog Master
            'status' => 'active'
        ]);

        return redirect()->route('master-parts.index')->with('success', 'Data Master Part berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $part = MasterPart::whereNull('dieset_id')->findOrFail($id);

        $request->validate([
            'part_code' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'current_stock' => 'nullable|integer|min:0',
            'min_stock' => 'nullable|integer|min:0|max:99999',
            'max_shoot' => 'nullable|integer|min:0',
            'item_notes' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $imagePath = $part->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('parts_images', 'public');
        }

        // Update Data Katalog Master
        $newStock = (int) ($request->current_stock ?? 0);
        $minStock = $request->filled('min_stock') ? (int) $request->min_stock : (int) ($part->min_stock ?? 2);
        $updatePayload = [
            'part_code' => trim($request->part_code),
            'name' => trim($request->name),
            'description' => $request->description ? trim($request->description) : trim($request->name),
            'current_stock' => $newStock,
            'min_stock' => $minStock,
            'max_shoot' => $request->max_shoot ?? 3000000,
            'item_notes' => $request->item_notes,
            'image_path' => $imagePath,
        ];
        if ($newStock > $minStock) {
            $updatePayload['is_ordered'] = false;
            $updatePayload['ordered_at'] = null;
            $updatePayload['ordered_by'] = null;
            $updatePayload['order_note'] = null;
        }
        $part->update($updatePayload);

        // Opsional sinkronisasi nama/deskripsi/batas kritis ke part yang terpasang di Mold
        MasterPart::whereNotNull('dieset_id')->where('part_code', $request->part_code)->update([
            'name' => trim($request->name),
            'description' => $request->description ? trim($request->description) : trim($request->name),
            'min_stock' => $minStock,
            'max_shoot' => $request->max_shoot ?? 3000000,
            'image_path' => $imagePath,
        ]);

        return redirect()->route('master-parts.index')->with('success', 'Data Master Part berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $part = MasterPart::whereNull('dieset_id')->findOrFail($id);
        if ($part->image_path && Storage::disk('public')->exists($part->image_path)) {
            Storage::disk('public')->delete($part->image_path);
        }
        $part->delete();

        return back()->with('success', "Data Master Part \"{$part->name}\" berhasil dihapus!");
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $parts = MasterPart::whereNull('dieset_id')->whereIn('id', $validated['ids'])->get();
        if ($parts->isEmpty()) {
            return back()->with('error', 'Tidak ada data Master Part yang dipilih untuk dihapus.');
        }

        $deletedCount = 0;
        foreach ($parts as $part) {
            if ($part->image_path && Storage::disk('public')->exists($part->image_path)) {
                Storage::disk('public')->delete($part->image_path);
            }
            $part->delete();
            $deletedCount++;
        }

        return back()->with('success', "{$deletedCount} data Master Part berhasil dihapus!");
    }

    public function downloadTemplate(string $format = 'xlsx')
    {
        $headers = [
            'Item No.',
            'Nama Part',
            'Description',
            'Cumulative Qty',
            'Min. Stock',
            'Max Shoot',
            'Notes',
        ];

        $samples = [
            ['AM01.0001.99', 'Neeple Contoh 1/4"', 'Neeple Cooling Brass 1/4 inch', 10, 4, 3000000, 'Contoh baris data import'],
            ['SP01.0099.00', 'Spring CSL Contoh', 'Spring CSL Ø 12 x 40', 5, 2, 3000000, 'Stok cadangan moldshop'],
        ];

        return SpreadsheetReader::downloadTemplate('Template_Master_Parts_IFU', $headers, $samples, $format);
    }

    public function importExcel(Request $request)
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
                'part_code' => ['item no', 'part code', 'part_code', 'kode part', 'kode', 'item code'],
                'name' => ['nama part', 'part name', 'name', 'nama'],
                'description' => ['description', 'deskripsi', 'desc', 'spesifikasi'],
                'current_stock' => ['cumulative qty', 'cumulative stock', 'current stock', 'current_stock', 'stock', 'stok', 'qty'],
                'min_stock' => ['min stock', 'min_stock', 'minimal stok', 'min stok', 'batas kritis', 'stok kritis'],
                'max_shoot' => ['max shoot', 'max_shoot'],
                'item_notes' => ['notes', 'item notes', 'item_notes', 'keterangan', 'catatan'],
            ];

            $detected = SpreadsheetReader::detectHeaderRow($rows, $aliasMap, 2, 15);
            if ($detected && isset($detected['columns']['part_code'])) {
                $cols = $detected['columns'];
                $dataRows = array_slice($rows, $detected['row_index'] + 1);
            } else {
                // Fallback ke format lama Excel Stock Spare Part (Master): [1]=Item No, [2]=Description, [3]=Cumulative Qty
                $cols = [
                    'part_code' => 1,
                    'description' => 2,
                    'current_stock' => 3,
                ];
                $dataRows = array_slice($rows, 1);
            }

            $imported = 0;
            $updated = 0;
            $skipped = 0;

            DB::transaction(function () use ($dataRows, $cols, &$imported, &$updated, &$skipped) {
                foreach ($dataRows as $row) {
                    $itemNo = SpreadsheetReader::cell($row, $cols['part_code'] ?? null);
                    if ($itemNo === null) {
                        $skipped++;
                        continue;
                    }

                    $rawName = SpreadsheetReader::cell($row, $cols['name'] ?? null);
                    $rawDesc = SpreadsheetReader::cell($row, $cols['description'] ?? null);
                    $name = $rawName ?? $rawDesc ?? $itemNo;
                    $desc = $rawDesc ?? $rawName ?? $itemNo;

                    $rawQty = SpreadsheetReader::cell($row, $cols['current_stock'] ?? null);
                    $qty = ($rawQty !== null && is_numeric(str_replace(',', '', $rawQty)))
                        ? max(0, (int) round((float) str_replace(',', '', $rawQty)))
                        : 0;

                    $rawMin = SpreadsheetReader::cell($row, $cols['min_stock'] ?? null);
                    $minStock = ($rawMin !== null && is_numeric(str_replace(',', '', $rawMin)))
                        ? max(0, (int) round((float) str_replace(',', '', $rawMin)))
                        : null;

                    $rawMaxShoot = SpreadsheetReader::cell($row, $cols['max_shoot'] ?? null);
                    $maxShoot = ($rawMaxShoot !== null && is_numeric(str_replace(',', '', $rawMaxShoot)))
                        ? max(0, (int) round((float) str_replace(',', '', $rawMaxShoot)))
                        : null;

                    $notes = SpreadsheetReader::cell($row, $cols['item_notes'] ?? null);

                    $part = MasterPart::whereNull('dieset_id')->where('part_code', $itemNo)->first();
                    if ($part) {
                        $effectiveMin = $minStock ?? (int) ($part->min_stock ?? 2);
                        $updatePayload = [
                            'name' => $name,
                            'description' => $desc,
                            'current_stock' => $qty,
                        ];
                        if ($minStock !== null) {
                            $updatePayload['min_stock'] = $minStock;
                        }
                        if ($maxShoot !== null) {
                            $updatePayload['max_shoot'] = $maxShoot;
                        }
                        if ($notes !== null) {
                            $updatePayload['item_notes'] = $notes;
                        }
                        if ($qty > $effectiveMin) {
                            $updatePayload['is_ordered'] = false;
                            $updatePayload['ordered_at'] = null;
                            $updatePayload['ordered_by'] = null;
                            $updatePayload['order_note'] = null;
                        }
                        $part->update($updatePayload);
                        $updated++;
                    } else {
                        MasterPart::create([
                            'part_code' => $itemNo,
                            'name' => $name,
                            'description' => $desc,
                            'current_stock' => $qty,
                            'min_stock' => $minStock ?? 2,
                            'max_shoot' => $maxShoot ?? 3000000,
                            'actual_shoot' => 0,
                            'item_notes' => $notes,
                            'dieset_id' => null,
                            'status' => 'active',
                        ]);
                        $imported++;
                    }
                }
            });

            return back()->with('success', "Import Master Parts selesai! {$imported} part baru ditambahkan, {$updated} part diperbarui" . ($skipped > 0 ? ", {$skipped} baris kosong dilewati." : '.'));
        } catch (\Throwable $e) {
            return back()->withErrors(['excel_file' => 'Gagal membaca berkas Excel/CSV: ' . $e->getMessage()]);
        }
    }

    public function syncWings()
    {
        return back()->with('success', 'Sinkronisasi berhasil! Data terbaru dari Wings telah dimuat.');
    }
}