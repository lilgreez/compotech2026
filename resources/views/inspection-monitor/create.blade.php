<x-app-layout>
    <x-slot name="title">DAS - Input Checksheet Inspeksi Mold</x-slot>

    @php
        $moldList = $molds->map(fn ($m) => [
            'id' => $m->id,
            'kode_mold' => $m->kode_mold ?: 'NO-CODE',
            'name' => $m->name,
            'cavity' => $m->cavity ?: '-',
            'status' => $m->status,
            'ownership' => $m->ownership ?: '-',
            'total_shoot' => (int) $m->total_shoot,
            'parts_count' => (int) $m->parts_count,
        ])->values();
    @endphp

    <div
        class="max-w-7xl mx-auto space-y-6"
        x-data="moldChecksheetForm({
            molds: @js($moldList),
            initialMoldId: {{ (int) old('dieset_id', $selectedDiesetId) }},
            defaultCheckpoints: @js($defaultCheckpoints),
            partsEndpointBase: @js(url('/inspections/mold-parts'))
        })"
        x-init="init()"
    >
        <!-- Header Card -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <a href="{{ route('monitoring') }}" class="w-9 h-9 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center shrink-0 transition" title="Kembali ke Inspection Monitor">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-gray-900 tracking-tight">Input Checksheet Inspeksi Mold</h1>
                        <p class="text-xs text-gray-500 mt-0.5">Isi checksheet pemeriksaan kondisi fisik mold dan komponen spare part pasca produksi.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700">
                        Pemeriksa: {{ auth()->user()->name }}
                    </span>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 text-red-800 px-5 py-4 rounded-xl text-xs border border-red-200">
                <p class="font-bold mb-1">Periksa kembali isian checksheet:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('inspections.store') }}" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="space-y-6">
            @csrf

            <!-- BAGIAN 1: IDENTITAS MOLD & SHIFT -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900">1. Informasi Mold &amp; Waktu Pemeriksaan</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Pilih cetakan mold yang akan diperiksa untuk memuat daftar komponen spare part secara otomatis.</p>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Pilih Mold <span class="text-red-600">*</span></label>
                        <input
                            type="text"
                            x-model="moldSearch"
                            placeholder="Ketik kode mold atau nama mold untuk menyaring..."
                            class="w-full mb-2 px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        >
                        <select
                            name="dieset_id"
                            x-model="selectedMoldId"
                            @change="loadMoldParts()"
                            required
                            class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg bg-white font-medium focus:ring-blue-500 focus:border-blue-500"
                        >
                            <option value="">-- Pilih Mold yang Diperiksa --</option>
                            <template x-for="m in filteredMolds" :key="m.id">
                                <option :value="m.id" x-text="`[${m.kode_mold}] ${m.name} (${m.status} · ${m.parts_count} part)`"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Tanggal &amp; Jam Inspeksi <span class="text-red-600">*</span></label>
                        <input
                            type="datetime-local"
                            name="inspection_date"
                            value="{{ old('inspection_date', now()->format('Y-m-d\TH:i')) }}"
                            required
                            class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg tabular-nums focus:ring-blue-500 focus:border-blue-500"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Shift <span class="text-red-600">*</span></label>
                            <select name="shift" required class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg bg-white focus:ring-blue-500 focus:border-blue-500">
                                <option value="Shift 1" {{ old('shift') === 'Shift 1' ? 'selected' : '' }}>Shift 1</option>
                                <option value="Shift 2" {{ old('shift') === 'Shift 2' ? 'selected' : '' }}>Shift 2</option>
                                <option value="Shift 3" {{ old('shift') === 'Shift 3' ? 'selected' : '' }}>Shift 3</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">+ Shoot</label>
                            <input
                                type="number"
                                name="shoot_increment"
                                min="0"
                                value="{{ old('shoot_increment', 0) }}"
                                placeholder="0"
                                class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg tabular-nums focus:ring-blue-500 focus:border-blue-500"
                                title="Tambahan jumlah tembakan (shoot) sejak inspeksi terakhir"
                            >
                        </div>
                    </div>
                </div>
            </div>

            <!-- BAGIAN 2: CHECKSHEET POIN PEMERIKSAAN MOLD (CUSTOMIZABLE) -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900">2. Checksheet Poin Pemeriksaan Mold</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Centang status hasil pemeriksaan tiap poin (OK / NG / N/A). Anda juga dapat menambah poin pemeriksaan khusus.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="markAllCheckpointsOk()"
                            class="h-8 px-3 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 rounded-lg text-xs font-semibold cursor-pointer transition"
                        >
                            Tandai Semua OK
                        </button>
                        <button
                            type="button"
                            @click="addCheckpoint()"
                            class="h-8 px-3 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold cursor-pointer inline-flex items-center gap-1 transition"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            <span>Tambah Poin</span>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3 font-semibold text-center w-12">No</th>
                                <th class="px-4 py-3 font-semibold w-40">Area Pemeriksaan</th>
                                <th class="px-4 py-3 font-semibold">Poin Pemeriksaan &amp; Standar</th>
                                <th class="px-4 py-3 font-semibold text-center w-52">Hasil Checksheet</th>
                                <th class="px-4 py-3 font-semibold w-56">Catatan Temuan</th>
                                <th class="px-3 py-3 font-semibold text-center w-12"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <template x-for="(cp, idx) in checkpoints" :key="cp.uid">
                                <tr :class="cp.result === 'NG' ? 'bg-red-50/40' : 'bg-white'">
                                    <td class="px-4 py-3 text-center font-semibold text-gray-500 tabular-nums" x-text="idx + 1"></td>
                                    <td class="px-4 py-3">
                                        <input
                                            type="text"
                                            :name="`checkpoints[${idx}][area]`"
                                            x-model="cp.area"
                                            required
                                            placeholder="Area..."
                                            class="w-full px-2.5 py-1.5 text-xs font-semibold border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                        >
                                    </td>
                                    <td class="px-4 py-3 space-y-1">
                                        <input
                                            type="text"
                                            :name="`checkpoints[${idx}][item]`"
                                            x-model="cp.item"
                                            required
                                            placeholder="Poin pemeriksaan..."
                                            class="w-full px-2.5 py-1.5 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                        >
                                        <input
                                            type="text"
                                            :name="`checkpoints[${idx}][standard]`"
                                            x-model="cp.standard"
                                            placeholder="Standar / kriteria OK (opsional)"
                                            class="w-full px-2.5 py-1 text-[11px] text-gray-500 bg-gray-50 border border-gray-200 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        >
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <div class="inline-flex rounded-lg border border-gray-300 bg-white p-0.5">
                                            <label class="px-2.5 py-1.5 rounded-md text-xs font-bold cursor-pointer transition" :class="cp.result === 'OK' ? 'bg-emerald-600 text-white' : 'text-gray-600 hover:bg-gray-50'">
                                                <input type="radio" :name="`checkpoints[${idx}][result]`" value="OK" x-model="cp.result" class="sr-only">
                                                OK
                                            </label>
                                            <label class="px-2.5 py-1.5 rounded-md text-xs font-bold cursor-pointer transition" :class="cp.result === 'NG' ? 'bg-red-600 text-white' : 'text-gray-600 hover:bg-gray-50'">
                                                <input type="radio" :name="`checkpoints[${idx}][result]`" value="NG" x-model="cp.result" class="sr-only">
                                                NG
                                            </label>
                                            <label class="px-2.5 py-1.5 rounded-md text-xs font-bold cursor-pointer transition" :class="cp.result === 'N/A' ? 'bg-slate-700 text-white' : 'text-gray-600 hover:bg-gray-50'">
                                                <input type="radio" :name="`checkpoints[${idx}][result]`" value="N/A" x-model="cp.result" class="sr-only">
                                                N/A
                                            </label>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input
                                            type="text"
                                            :name="`checkpoints[${idx}][note]`"
                                            x-model="cp.note"
                                            placeholder="Catatan jika NG / khusus..."
                                            class="w-full px-2.5 py-1.5 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                        >
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <button
                                            type="button"
                                            x-show="checkpoints.length > 1"
                                            @click="removeCheckpoint(idx)"
                                            class="p-1.5 text-gray-400 hover:text-red-600 rounded-lg hover:bg-red-50 cursor-pointer transition"
                                            title="Hapus poin"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- BAGIAN 3: CHECKSHEET KONDISI KOMPONEN SPARE PART MOLD -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900">3. Checksheet Komponen &amp; Spare Part Mold</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Evaluasi kondisi tiap komponen terpasang (`OK`, `Repair`, atau `Replace`) beserta jenis kerusakan &amp; tindakan.</p>
                    </div>
                    <span x-show="moldParts.length > 0" class="px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-xs font-bold tabular-nums">
                        <span x-text="moldParts.length"></span> Komponen Terpasang
                    </span>
                </div>

                <!-- Loading State -->
                <div x-show="loadingParts" x-cloak style="display: none;" class="p-8 text-center text-xs text-gray-500">
                    Memuat daftar komponen spare part mold...
                </div>

                <!-- Empty Mold Selection -->
                <div x-show="!loadingParts && !selectedMoldId" class="p-8 text-center text-xs text-gray-500">
                    Silakan pilih <strong>Mold</strong> pada Bagian 1 terlebih dahulu untuk memuat daftar komponen spare part.
                </div>

                <!-- Mold Without Installed Parts -->
                <div x-show="!loadingParts && selectedMoldId && moldParts.length === 0" x-cloak style="display: none;" class="p-6 text-center text-xs text-amber-800 bg-amber-50/60">
                    Mold ini belum memiliki daftar part komponen di Master Mold. Hasil checksheet Bagian 2 tetap akan tersimpan sebagai pemeriksaan umum mold ini.
                </div>

                <!-- Parts Checksheet Rows -->
                <div x-show="!loadingParts && moldParts.length > 0" x-cloak style="display: none;" class="divide-y divide-gray-100">
                    <template x-for="(p, pIdx) in moldParts" :key="p.id">
                        <div class="p-5 transition" :class="p.condition === 'Replace' ? 'bg-red-50/40' : (p.condition === 'Repair' ? 'bg-amber-50/40' : 'bg-white')">
                            <input type="hidden" :name="`parts[${pIdx}][part_id]`" :value="p.id">

                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-xs font-bold text-slate-800" x-text="p.part_code"></span>
                                        <span class="text-sm font-semibold text-gray-900" x-text="p.name"></span>
                                        <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[11px] font-medium" x-text="`${p.category} · Cavity ${p.cavity_number}`"></span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-1 tabular-nums">
                                        Shoot: <strong class="text-gray-800" x-text="formatNumber(p.actual_shoot)"></strong> / <span x-text="formatNumber(p.max_shoot)"></span>
                                        · Stok Gudang: <strong :class="p.current_stock <= 2 ? 'text-red-600' : 'text-emerald-700'" x-text="`${p.current_stock} unit`"></strong>
                                    </div>
                                </div>

                                <div class="inline-flex rounded-lg border border-gray-300 bg-white p-0.5 shrink-0 self-start lg:self-center">
                                    <label class="px-3 py-1.5 rounded-md text-xs font-bold cursor-pointer transition" :class="p.condition === 'OK' ? 'bg-emerald-600 text-white' : 'text-gray-600 hover:bg-gray-50'">
                                        <input type="radio" :name="`parts[${pIdx}][condition]`" value="OK" x-model="p.condition" class="sr-only">
                                        OK
                                    </label>
                                    <label class="px-3 py-1.5 rounded-md text-xs font-bold cursor-pointer transition" :class="p.condition === 'Repair' ? 'bg-amber-600 text-white' : 'text-gray-600 hover:bg-gray-50'">
                                        <input type="radio" :name="`parts[${pIdx}][condition]`" value="Repair" x-model="p.condition" class="sr-only">
                                        Repair
                                    </label>
                                    <label class="px-3 py-1.5 rounded-md text-xs font-bold cursor-pointer transition" :class="p.condition === 'Replace' ? 'bg-red-600 text-white' : 'text-gray-600 hover:bg-gray-50'">
                                        <input type="radio" :name="`parts[${pIdx}][condition]`" value="Replace" x-model="p.condition" class="sr-only">
                                        Replace
                                    </label>
                                </div>
                            </div>

                            <!-- Detail Kerusakan / Tindakan / Alasan (muncul otomatis jika Repair atau Replace) -->
                            <div x-show="p.condition !== 'OK'" x-cloak style="display: none;" class="mt-3 pt-3 border-t border-gray-200/70 grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-700 mb-1">Detail Kerusakan</label>
                                    <input
                                        type="text"
                                        list="kerusakan-datalist"
                                        :name="`parts[${pIdx}][damage_details]`"
                                        x-model="p.damage_details"
                                        placeholder="Pilih atau ketik jenis kerusakan..."
                                        class="w-full px-2.5 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    >
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tindakan Perbaikan</label>
                                    <input
                                        type="text"
                                        list="tindakan-datalist"
                                        :name="`parts[${pIdx}][action_taken]`"
                                        x-model="p.action_taken"
                                        placeholder="Pilih atau ketik tindakan..."
                                        class="w-full px-2.5 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    >
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-700 mb-1">Alasan / Akar Masalah</label>
                                    <input
                                        type="text"
                                        list="alasan-datalist"
                                        :name="`parts[${pIdx}][reason]`"
                                        x-model="p.reason"
                                        placeholder="Pilih atau ketik penyebab..."
                                        class="w-full px-2.5 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    >
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- BAGIAN 4: FOTO BUKTI, CATATAN & AUTO TIKET PERBAIKAN -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-5">
                <h2 class="text-sm font-bold text-gray-900">4. Bukti Foto &amp; Tindak Lanjut</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Foto Bukti Inspeksi / Kerusakan (Opsional)</label>
                        <input
                            type="file"
                            name="evidence_photo"
                            accept="image/*"
                            @change="handlePhoto($event)"
                            class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Format JPG, PNG, WEBP. Maksimal 3MB.</p>
                        <template x-if="photoPreview">
                            <div class="mt-2.5 inline-block p-1.5 rounded-lg border border-gray-200 bg-gray-50">
                                <img :src="photoPreview" alt="Preview foto inspeksi" class="h-28 w-auto rounded object-cover">
                            </div>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Catatan Umum Pemeriksaan</label>
                        <textarea
                            name="general_notes"
                            rows="3"
                            placeholder="Catatan tambahan kondisi mold, nomor mesin, atau rekomendasi perawatan..."
                            class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        >{{ old('general_notes') }}</textarea>
                    </div>
                </div>

                <!-- Auto-Create Repair Ticket Option when NG/Repair/Replace -->
                <div
                    x-show="hasIssues"
                    x-cloak
                    style="display: none;"
                    class="p-4 rounded-xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="auto_create_ticket" value="1" checked class="mt-0.5 rounded border-amber-400 text-blue-600 focus:ring-blue-500">
                        <span class="text-xs text-amber-900">
                            <strong class="block">Otomatis terbitkan Tiket Perbaikan Mold</strong>
                            <span class="text-amber-800">Terdeteksi temuan NG / Repair / Replace pada checksheet ini. Centang untuk langsung mengirim ke antrian Tiket Perbaikan.</span>
                        </span>
                    </label>
                    <div class="shrink-0">
                        <select name="ticket_priority" class="px-3 py-1.5 text-xs font-semibold border border-amber-300 rounded-lg bg-white text-gray-800">
                            <option value="Urgent">Urgensi: Urgent</option>
                            <option value="High" selected>Urgensi: High</option>
                            <option value="Medium">Urgensi: Medium</option>
                            <option value="Low">Urgensi: Low</option>
                        </select>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-gray-500 tabular-nums">
                        Ringkasan Checksheet:
                        <strong class="text-emerald-700" x-text="`${okCheckpointCount} OK`"></strong>,
                        <strong class="text-red-600" x-text="`${ngCheckpointCount} NG`"></strong>
                        <span x-show="moldParts.length > 0">
                            · Komponen Bermasalah: <strong class="text-amber-700" x-text="damagedPartsCount"></strong>
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('monitoring') }}" class="px-4 py-2.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold transition">
                            Batal
                        </a>
                        <button
                            type="submit"
                            :disabled="submitting || !selectedMoldId"
                            class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition"
                        >
                            <span x-text="submitting ? 'Menyimpan Checksheet...' : 'Simpan Checksheet Inspeksi'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <!-- Datalists from Master Inspection Dictionary -->
        <datalist id="kerusakan-datalist">
            @foreach($kerusakanOptions as $opt)
                <option value="{{ $opt }}"></option>
            @endforeach
        </datalist>
        <datalist id="tindakan-datalist">
            @foreach($tindakanOptions as $opt)
                <option value="{{ $opt }}"></option>
            @endforeach
        </datalist>
        <datalist id="alasan-datalist">
            @foreach($alasanOptions as $opt)
                <option value="{{ $opt }}"></option>
            @endforeach
        </datalist>
    </div>

    <script>
        function moldChecksheetForm(config) {
            let uidCounter = 1;
            return {
                molds: config.molds || [],
                moldSearch: '',
                selectedMoldId: config.initialMoldId ? String(config.initialMoldId) : '',
                partsEndpointBase: config.partsEndpointBase,
                loadingParts: false,
                moldParts: [],
                submitting: false,
                photoPreview: null,
                checkpoints: (config.defaultCheckpoints || []).map(cp => ({
                    uid: uidCounter++,
                    area: cp.area,
                    item: cp.item,
                    standard: cp.standard || '',
                    result: 'OK',
                    note: ''
                })),

                get filteredMolds() {
                    const q = this.moldSearch.trim().toLowerCase();
                    if (!q) return this.molds;
                    return this.molds.filter(m => `${m.kode_mold} ${m.name} ${m.ownership}`.toLowerCase().includes(q));
                },

                get okCheckpointCount() {
                    return this.checkpoints.filter(c => c.result === 'OK').length;
                },

                get ngCheckpointCount() {
                    return this.checkpoints.filter(c => c.result === 'NG').length;
                },

                get damagedPartsCount() {
                    return this.moldParts.filter(p => p.condition !== 'OK').length;
                },

                get hasIssues() {
                    return this.ngCheckpointCount > 0 || this.damagedPartsCount > 0;
                },

                formatNumber(val) {
                    return new Intl.NumberFormat('en-US').format(Number(val || 0));
                },

                init() {
                    if (this.selectedMoldId) {
                        this.loadMoldParts();
                    }
                },

                async loadMoldParts() {
                    if (!this.selectedMoldId) {
                        this.moldParts = [];
                        return;
                    }
                    this.loadingParts = true;
                    try {
                        const res = await fetch(`${this.partsEndpointBase}/${this.selectedMoldId}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!res.ok) throw new Error('Gagal memuat komponen mold.');
                        const json = await res.json();
                        this.moldParts = (json.parts || []).map(p => ({
                            ...p,
                            condition: 'OK',
                            damage_details: '',
                            action_taken: '',
                            reason: ''
                        }));
                    } catch (e) {
                        this.moldParts = [];
                    } finally {
                        this.loadingParts = false;
                    }
                },

                markAllCheckpointsOk() {
                    this.checkpoints.forEach(cp => { cp.result = 'OK'; });
                },

                addCheckpoint() {
                    this.checkpoints.push({
                        uid: uidCounter++,
                        area: 'Pemeriksaan Tambahan',
                        item: '',
                        standard: '',
                        result: 'OK',
                        note: ''
                    });
                },

                removeCheckpoint(index) {
                    if (this.checkpoints.length > 1) {
                        this.checkpoints.splice(index, 1);
                    }
                },

                handlePhoto(event) {
                    const file = event.target.files[0];
                    this.photoPreview = file ? URL.createObjectURL(file) : null;
                }
            };
        }
    </script>
</x-app-layout>
