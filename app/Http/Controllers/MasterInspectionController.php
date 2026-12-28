<?php

namespace App\Http\Controllers;

use App\Models\MasterInspection;
use App\Services\SpreadsheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MasterInspectionController extends Controller
{
    public function index(Request $request): View
    {
        // Parameter tab: kerusakan, tindakan, alasan
        $tab = $request->query('tab', 'kerusakan');
        if (!in_array($tab, ['kerusakan', 'tindakan', 'alasan'])) {
            $tab = 'kerusakan';
        }

        $search = $request->query('search');
        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $query = MasterInspection::where('type', $tab);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $inspections = $query->orderBy('id', 'desc')->paginate($perPage);

        // KPI metrics across all dictionary categories
        $stats = [
            'total' => MasterInspection::count(),
            'kerusakan' => MasterInspection::where('type', 'kerusakan')->count(),
            'tindakan' => MasterInspection::where('type', 'tindakan')->count(),
            'alasan' => MasterInspection::where('type', 'alasan')->count(),
        ];

        return view('admin.master-inspections.index', compact('inspections', 'tab', 'search', 'perPage', 'stats'));
    }

    public function create(Request $request): View
    {
        $tab = $request->query('tab', 'kerusakan');
        if (!in_array($tab, ['kerusakan', 'tindakan', 'alasan'], true)) {
            $tab = 'kerusakan';
        }
        $inspection = new MasterInspection(['type' => $tab, 'status' => 'active']);
        $isEdit = false;

        return view('admin.master-inspections.form', compact('inspection', 'isEdit', 'tab'));
    }

    public function edit($id): View
    {
        $inspection = MasterInspection::findOrFail($id);
        $isEdit = true;
        $tab = $inspection->type ?: 'kerusakan';

        return view('admin.master-inspections.form', compact('inspection', 'isEdit', 'tab'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:kerusakan,tindakan,alasan',
            'description' => 'nullable|string|max:500',
        ]);

        MasterInspection::create([
            'name' => trim($request->name),
            'type' => $request->type,
            'description' => $request->description ? trim($request->description) : null,
            'part_id' => null, // Global master data
            'status' => 'active',
        ]);

        return redirect()->route('master-inspections.index', ['tab' => $request->type])
            ->with('success', 'Data Master Inspection berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $inspection = MasterInspection::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|in:kerusakan,tindakan,alasan',
            'description' => 'nullable|string|max:500',
        ]);

        $newType = $request->input('type') ?: $inspection->type;
        $inspection->update([
            'name' => trim($request->name),
            'type' => $newType,
            'description' => $request->description ? trim($request->description) : null,
        ]);

        return redirect()->route('master-inspections.index', ['tab' => $newType])
            ->with('success', 'Data Master Inspection berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $item = MasterInspection::findOrFail($id);
        $name = $item->name;
        $item->delete();
        return back()->with('success', "Data \"{$name}\" berhasil dihapus!");
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $items = MasterInspection::whereIn('id', $validated['ids'])->get();
        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada data Master Inspection yang dipilih untuk dihapus.');
        }

        $deletedCount = 0;
        foreach ($items as $item) {
            $item->delete();
            $deletedCount++;
        }

        return back()->with('success', "{$deletedCount} data Master Inspection berhasil dihapus!");
    }

    public function downloadTemplate(string $format = 'xlsx')
    {
        $headers = ['Kategori', 'Nama Item', 'Deskripsi'];
        $samples = [
            ['kerusakan', 'Retak / Crack pada Cavity', 'Keretakan permukaan cavity akibat thermal fatigue'],
            ['tindakan', 'Welding & Polishing Ulang', 'Perbaikan laser welding dilanjutkan polishing'],
            ['alasan', 'Overheat / Cooling Tersumbat', 'Saluran cooling tersumbat kerak air'],
        ];

        return SpreadsheetReader::downloadTemplate('Template_Master_Inspection_IFU', $headers, $samples, $format);
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:20480',
            'default_type' => 'nullable|in:kerusakan,tindakan,alasan',
        ]);

        $defaultType = $request->input('default_type', 'kerusakan');

        try {
            $rows = SpreadsheetReader::readRows($request->file('excel_file'));
            if (empty($rows)) {
                return back()->withErrors(['excel_file' => 'File kosong atau tidak memiliki baris data.']);
            }

            $aliasMap = [
                'type' => ['kategori', 'type', 'tipe', 'jenis', 'category'],
                'name' => ['nama item', 'nama', 'name', 'item', 'jenis kerusakan', 'tindakan perbaikan', 'tindakan', 'alasan', 'alasan reasons', 'poin inspeksi'],
                'description' => ['deskripsi', 'description', 'keterangan', 'catatan', 'notes'],
            ];

            $detected = SpreadsheetReader::detectHeaderRow($rows, $aliasMap, 1, 10);
            if ($detected && isset($detected['columns']['name'])) {
                $cols = $detected['columns'];
                $dataRows = array_slice($rows, $detected['row_index'] + 1);
            } else {
                // Fallback sederhana: jika 1 kolom = [0]=name, jika >=2 kolom = [0]=type, [1]=name, [2]=description
                $firstRow = $rows[0] ?? [];
                $nonEmptyCols = count(array_filter($firstRow, fn ($v) => $v !== null && trim((string) $v) !== ''));
                if ($nonEmptyCols >= 2) {
                    $cols = ['type' => 0, 'name' => 1, 'description' => 2];
                } else {
                    $cols = ['name' => 0];
                }
                $dataRows = $rows;
            }

            $imported = 0;
            $updated = 0;
            $skipped = 0;

            DB::transaction(function () use ($dataRows, $cols, $defaultType, &$imported, &$updated, &$skipped) {
                foreach ($dataRows as $row) {
                    $name = SpreadsheetReader::cell($row, $cols['name'] ?? null);
                    if ($name === null) {
                        $skipped++;
                        continue;
                    }

                    $rawType = SpreadsheetReader::cell($row, $cols['type'] ?? null);
                    $type = $this->normalizeType($rawType, $defaultType);
                    $description = SpreadsheetReader::cell($row, $cols['description'] ?? null);

                    $existing = MasterInspection::where('type', $type)
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                        ->first();

                    if ($existing) {
                        $existing->update([
                            'name' => $name,
                            'description' => $description ?? $existing->description,
                            'status' => 'active',
                        ]);
                        $updated++;
                    } else {
                        MasterInspection::create([
                            'type' => $type,
                            'name' => $name,
                            'description' => $description,
                            'part_id' => null,
                            'status' => 'active',
                        ]);
                        $imported++;
                    }
                }
            });

            return back()->with('success', "Import Master Inspection selesai! {$imported} item baru ditambahkan, {$updated} item diperbarui" . ($skipped > 0 ? ", {$skipped} baris kosong dilewati." : '.'));
        } catch (\Throwable $e) {
            return back()->withErrors(['excel_file' => 'Gagal membaca berkas Excel/CSV: ' . $e->getMessage()]);
        }
    }

    private function normalizeType(?string $raw, string $fallback): string
    {
        if ($raw === null) {
            return $fallback;
        }
        $clean = strtolower(trim($raw));
        if (str_contains($clean, 'rusak') || str_contains($clean, 'cacat') || str_contains($clean, 'damage')) {
            return 'kerusakan';
        }
        if (str_contains($clean, 'tindak') || str_contains($clean, 'perbaik') || str_contains($clean, 'action') || str_contains($clean, 'repair')) {
            return 'tindakan';
        }
        if (str_contains($clean, 'alas') || str_contains($clean, 'reason') || str_contains($clean, 'sebab') || str_contains($clean, 'cause')) {
            return 'alasan';
        }
        return $fallback;
    }
}