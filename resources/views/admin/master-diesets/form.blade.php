<x-app-layout>
    <x-slot name="title">DAS - {{ $isEdit ? 'Edit Master Mold' : 'Tambah Master Mold Baru' }}</x-slot>

    <div class="max-w-5xl mx-auto space-y-6" x-data="{ submitting: false }">
        <!-- Header Card -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <a href="{{ route('master-diesets.index') }}" class="w-9 h-9 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center shrink-0 transition" title="Kembali ke Daftar Master Mold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-gray-900 tracking-tight">
                            {{ $isEdit ? 'Edit Data Master Mold' : 'Tambah Master Mold Baru' }}
                        </h1>
                        <p class="text-xs text-gray-500 mt-0.5">
                            @if($isEdit)
                                Perbarui spesifikasi teknis mold: <strong class="text-gray-800">{{ $dieset->name }}</strong>
                            @else
                                Input spesifikasi lengkap cetakan mold sesuai database Mold MS.
                            @endif
                        </p>
                    </div>
                </div>

                @if($isEdit && $dieset->kode_mold)
                    <span class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 font-mono text-xs font-bold text-slate-800 shrink-0 self-start sm:self-center">
                        {{ $dieset->kode_mold }}
                    </span>
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 text-red-800 px-5 py-4 rounded-xl text-xs border border-red-200">
                <p class="font-bold mb-1">Periksa kembali isian Master Mold:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ $isEdit ? url('/master-diesets/' . $dieset->id) : route('master-diesets.store') }}"
            method="POST"
            @submit="submitting = true"
            class="space-y-6"
        >
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- BAGIAN 1: IDENTITAS, KEPEMILIKAN & SIKLUS PAKAI -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900">1. Identitas, Kepemilikan &amp; Siklus Penggunaan</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Informasi dasar mold, kepemilikan customer, tahun pembuatan, serta periode terakhir digunakan.</p>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label for="kode_mold" class="block text-xs font-semibold text-gray-700 mb-1.5">Kode Mold</label>
                        <input id="kode_mold" type="text" name="kode_mold" value="{{ old('kode_mold', $dieset->kode_mold) }}" placeholder="Contoh: M000.01.2022" class="w-full h-[38px] px-3 font-mono text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        <p class="text-[11px] text-gray-400 mt-1">Format: M-kode cust (3 digit).No urut (2 digit).thn (4 digit)</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="name" class="block text-xs font-semibold text-gray-700 mb-1.5">Nama Mold <span class="text-red-600">*</span></label>
                        <input id="name" type="text" name="name" required value="{{ old('name', $dieset->name) }}" placeholder="Contoh: Mold Cap Hole" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-semibold text-gray-700 mb-1.5">Status <span class="text-red-600">*</span></label>
                        <select id="status" name="status" required class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            <option value="Active" {{ old('status', $dieset->status ?: 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                            <option value="NA" {{ old('status', $dieset->status) === 'NA' ? 'selected' : '' }}>NA (Non-Active)</option>
                        </select>
                    </div>

                    <div>
                        <label for="cavity" class="block text-xs font-semibold text-gray-700 mb-1.5">Cavity</label>
                        <input id="cavity" type="text" name="cavity" value="{{ old('cavity', $dieset->cavity) }}" placeholder="Contoh: 4, 8, 16, 1+1" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="type_cavity" class="block text-xs font-semibold text-gray-700 mb-1.5">Type Cavity</label>
                        <select id="type_cavity" name="type_cavity" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            <option value="">Pilih Type Cavity</option>
                            @foreach(['Single', 'Family', 'Interchange'] as $opt)
                                <option value="{{ $opt }}" {{ old('type_cavity', $dieset->type_cavity) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="ownership" class="block text-xs font-semibold text-gray-700 mb-1.5">Ownership (Pemilik)</label>
                        <input id="ownership" type="text" name="ownership" list="customer-list" value="{{ old('ownership', $dieset->ownership) }}" placeholder="Contoh: PT. Ina Forma Ultima / Customer" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="production_year" class="block text-xs font-semibold text-gray-700 mb-1.5">Tahun Mold Dibuat</label>
                        <input id="production_year" type="text" name="production_year" value="{{ old('production_year', $dieset->production_year) }}" placeholder="Contoh: 2022" class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="last_used_month" class="block text-xs font-semibold text-gray-700 mb-1.5">Bulan Terakhir Digunakan</label>
                        <select id="last_used_month" name="last_used_month" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            <option value="">Otomatis / Belum diisi</option>
                            @foreach($monthOptions as $mNum => $mLabel)
                                <option value="{{ $mNum }}" {{ (string) old('last_used_month', $dieset->last_used_month) === (string) $mNum ? 'selected' : '' }}>{{ $mLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="last_used_year" class="block text-xs font-semibold text-gray-700 mb-1.5">Tahun Terakhir Digunakan</label>
                        <input id="last_used_year" type="number" name="last_used_year" min="1990" max="2100" value="{{ old('last_used_year', $dieset->last_used_year) }}" placeholder="Contoh: {{ date('Y') }}" class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="jumlah_cavity_std" class="block text-xs font-semibold text-gray-700 mb-1.5">Jumlah Cavity STD</label>
                        <input id="jumlah_cavity_std" type="text" name="jumlah_cavity_std" value="{{ old('jumlah_cavity_std', $dieset->jumlah_cavity_std) }}" placeholder="Contoh: 4, 8, 16, 32" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="product_code" class="block text-xs font-semibold text-gray-700 mb-1.5">Product Code</label>
                        <input id="product_code" type="text" name="product_code" value="{{ old('product_code', $dieset->product_code) }}" placeholder="Contoh: PRD-001" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="total_shoot" class="block text-xs font-semibold text-gray-700 mb-1.5">Total Shoot</label>
                        <input id="total_shoot" type="number" name="total_shoot" min="0" value="{{ old('total_shoot', $dieset->total_shoot ?? 0) }}" class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>
                </div>
            </div>

            <!-- BAGIAN 2: SPESIFIKASI MEKANIKAL & DIMENSI -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900">2. Spesifikasi Mekanikal &amp; Dimensi</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Parameter dimensi fisik mold, locating ring, sistem eject, gate, slider, dan hot runner.</p>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @php
                        $dimParts = \App\Models\MasterDieset::parseDimensions($dieset->dimensi_mold);
                        $dimP = old('dimensi_p', $dimParts['p']);
                        $dimL = old('dimensi_l', $dimParts['l']);
                        $dimT = old('dimensi_t', $dimParts['t']);
                    @endphp
                    <div>
                        <label for="dimensi_p" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Dimensi Mold (P &times; L &times; T) <span class="font-normal text-gray-400">(mm)</span>
                        </label>
                        <div class="flex items-center h-[38px] border border-gray-300 rounded-lg bg-white overflow-hidden focus-within:ring-2 focus-within:ring-blue-500/20 focus-within:border-blue-600 transition">
                            <input
                                id="dimensi_p"
                                x-ref="dimP"
                                type="number"
                                step="any"
                                min="0"
                                inputmode="decimal"
                                name="dimensi_p"
                                value="{{ $dimP }}"
                                placeholder="P"
                                aria-label="Panjang Mold (mm)"
                                @keydown="if ($event.key === 'x' || $event.key === 'X' || $event.key === ' ') { $event.preventDefault(); $refs.dimL.focus(); }"
                                class="w-full min-w-0 h-full px-2 text-center font-mono tabular-nums text-xs border-0 focus:ring-0 bg-transparent [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                            >
                            <span class="text-xs font-semibold text-gray-400 select-none px-1">&times;</span>
                            <input
                                id="dimensi_l"
                                x-ref="dimL"
                                type="number"
                                step="any"
                                min="0"
                                inputmode="decimal"
                                name="dimensi_l"
                                value="{{ $dimL }}"
                                placeholder="L"
                                aria-label="Lebar Mold (mm)"
                                @keydown="if ($event.key === 'x' || $event.key === 'X' || $event.key === ' ') { $event.preventDefault(); $refs.dimT.focus(); }"
                                class="w-full min-w-0 h-full px-2 text-center font-mono tabular-nums text-xs border-0 focus:ring-0 bg-transparent [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                            >
                            <span class="text-xs font-semibold text-gray-400 select-none px-1">&times;</span>
                            <input
                                id="dimensi_t"
                                x-ref="dimT"
                                type="number"
                                step="any"
                                min="0"
                                inputmode="decimal"
                                name="dimensi_t"
                                value="{{ $dimT }}"
                                placeholder="T"
                                aria-label="Tinggi Mold (mm)"
                                class="w-full min-w-0 h-full px-2 text-center font-mono tabular-nums text-xs border-0 focus:ring-0 bg-transparent [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                            >
                        </div>
                        <p class="text-[11px] text-gray-400 mt-1">Isi angka P, L, dan T saja tanpa mengetik "x" (contoh: 250, 300, 270).</p>
                    </div>

                    <div>
                        <label for="diameter_lokating_ring" class="block text-xs font-semibold text-gray-700 mb-1.5">Diameter Lokating Ring</label>
                        <input id="diameter_lokating_ring" type="text" name="diameter_lokating_ring" value="{{ old('diameter_lokating_ring', $dieset->diameter_lokating_ring) }}" placeholder="Contoh: 100, 120" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="type_mold" class="block text-xs font-semibold text-gray-700 mb-1.5">Type Mold</label>
                        <select id="type_mold" name="type_mold" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            <option value="">Pilih Type Mold</option>
                            @foreach(['Two Plate', 'Three Plate', 'Triple Plate'] as $opt)
                                <option value="{{ $opt }}" {{ old('type_mold', $dieset->type_mold) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="type_eject" class="block text-xs font-semibold text-gray-700 mb-1.5">Type Eject</label>
                        <select id="type_eject" name="type_eject" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            <option value="">Pilih Type Eject</option>
                            @foreach(['STD', 'OnFly', 'Hydraulic', 'Direct Mc', 'STD & OnFly'] as $opt)
                                <option value="{{ $opt }}" {{ old('type_eject', $dieset->type_eject) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="type_gate" class="block text-xs font-semibold text-gray-700 mb-1.5">Type Gate</label>
                        <select id="type_gate" name="type_gate" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            <option value="">Pilih Type Gate</option>
                            @foreach(['Side Gate', 'Pin Point', 'Sub Marine', 'Sprue'] as $opt)
                                <option value="{{ $opt }}" {{ old('type_gate', $dieset->type_gate) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="safety_mold" class="block text-xs font-semibold text-gray-700 mb-1.5">Safety Mold</label>
                        <input id="safety_mold" type="text" name="safety_mold" value="{{ old('safety_mold', $dieset->safety_mold) }}" placeholder="Sensor / Limit Switch" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="jumlah_piston_slider" class="block text-xs font-semibold text-gray-700 mb-1.5">Jumlah Piston Slider</label>
                        <input id="jumlah_piston_slider" type="text" name="jumlah_piston_slider" value="{{ old('jumlah_piston_slider', $dieset->jumlah_piston_slider) }}" placeholder="Contoh: - atau 2" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="jumlah_gasvent" class="block text-xs font-semibold text-gray-700 mb-1.5">Jumlah Gasvent</label>
                        <input id="jumlah_gasvent" type="text" name="jumlah_gasvent" value="{{ old('jumlah_gasvent', $dieset->jumlah_gasvent) }}" placeholder="Contoh: - atau 4" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <div>
                        <label for="qty_temp_channel_hr" class="block text-xs font-semibold text-gray-700 mb-1.5">Qty Temperature Controller HR</label>
                        <input id="qty_temp_channel_hr" type="text" name="qty_temp_channel_hr" value="{{ old('qty_temp_channel_hr', $dieset->qty_temp_channel_hr) }}" placeholder="Contoh: HR 10 Zone, HR 6 Zone" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>
                </div>
            </div>

            <!-- BAGIAN 3: COOLING, NAPLE & KETERANGAN -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900">3. Sistem Cooling, Naple &amp; Keterangan Produk</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Konfigurasi saluran pendingin, spesifikasi naple, dan catatan tambahan produk.</p>
                </div>

                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label for="type_cooling" class="block text-xs font-semibold text-gray-700 mb-1.5">Type Cooling</label>
                            <select id="type_cooling" name="type_cooling" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                                <option value="">Pilih Type Cooling</option>
                                @foreach(['Chiller', 'MTC', 'Cooling Tower', 'Cool Tower & Chiller'] as $opt)
                                    <option value="{{ $opt }}" {{ old('type_cooling', $dieset->type_cooling) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="ukuran_naple" class="block text-xs font-semibold text-gray-700 mb-1.5">Ukuran Naple Cooling</label>
                            <input id="ukuran_naple" type="text" name="ukuran_naple" value="{{ old('ukuran_naple', $dieset->ukuran_naple) }}" placeholder="Contoh: 1/4, 1/8, 1/2, 3/4" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>

                        <div>
                            <label for="qty_naple" class="block text-xs font-semibold text-gray-700 mb-1.5">Qty Naple</label>
                            <input id="qty_naple" type="text" name="qty_naple" value="{{ old('qty_naple', $dieset->qty_naple) }}" placeholder="Contoh: 8, 16, 28, 32" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>

                        <div>
                            <label for="naple_std_long" class="block text-xs font-semibold text-gray-700 mb-1.5">Naple STD / Long</label>
                            <select id="naple_std_long" name="naple_std_long" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                                <option value="">Pilih Jenis Naple</option>
                                @foreach(['STD', 'Long', 'STD / Long', 'Coupler'] as $opt)
                                    <option value="{{ $opt }}" {{ old('naple_std_long', $dieset->naple_std_long) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="description" class="block text-xs font-semibold text-gray-700 mb-1.5">Keterangan / Deskripsi Produk</label>
                            <input id="description" type="text" name="description" value="{{ old('description', $dieset->description) }}" placeholder="Catatan tambahan spesifikasi produk..." class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-gray-500">
                            {{ $isEdit ? 'Perubahan data akan otomatis tercatat pada Audit Log sistem.' : 'Pastikan data spesifikasi sesuai dokumen teknis Mold MS.' }}
                        </p>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('master-diesets.index') }}" class="px-4 py-2.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold transition">
                                Batal
                            </a>
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition"
                            >
                                <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span x-text="submitting ? 'Menyimpan...' : '{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Data Mold' }}'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <datalist id="customer-list">
            @foreach($ownershipList as $own)
                <option value="{{ $own }}"></option>
            @endforeach
        </datalist>
    </div>
</x-app-layout>
