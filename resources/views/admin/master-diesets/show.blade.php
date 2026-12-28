<x-app-layout>
    @php
        $totalInstalledUnits = $dieset->parts->sum(fn ($p) => max(1, (int) ($p->qty_installed ?? 1)));
    @endphp
    <div x-data="{
        showEditPartModal: false,
        showDeletePartModal: false,
        showImportPartsModal: false,
        isUploading: false,
        partSearch: '',
        editPart: { id: '', category: '', code: '', name: '', desc: '', stock: 0, qty_installed: 1, cavity: '1', shoot: 0, max_shoot: 3000000 },
        deletePart: { id: '', code: '', name: '' },
        openEditPart(payload) {
            this.editPart = payload;
            this.showEditPartModal = true;
        },
        openDeletePart(payload) {
            this.deletePart = payload;
            this.showDeletePartModal = true;
        },
        matchesSearch(text) {
            const q = this.partSearch.trim().toLowerCase();
            if (!q) return true;
            return text.toLowerCase().includes(q);
        }
    }" @keydown.escape.window="showEditPartModal = false; showDeletePartModal = false; if(!isUploading) showImportPartsModal = false">

        <!-- Mission Control Header -->
        <div class="px-6 py-5 bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div class="flex items-center space-x-3.5">
                    <a href="{{ route('master-diesets.index') }}" class="p-2 text-slate-500 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition-colors border border-slate-200 shadow-2xs" title="Kembali ke Daftar Master Mold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    <div class="p-2.5 bg-slate-900 rounded-xl text-white shadow-sm ring-1 ring-slate-800">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"></path></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 class="font-extrabold text-xl text-slate-900 tracking-tight leading-tight">Spesifikasi Mold : {{ $dieset->name }}</h2>
                            @if($dieset->status === 'Active')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 mr-1.5 rounded-full bg-emerald-500"></span> Active
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="w-1.5 h-1.5 mr-1.5 rounded-full bg-amber-500"></span> NA
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Konfigurasi part komponen, parameter dimensi, dan catatan teknis cetakan</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-2.5 w-full md:w-auto shrink-0">
                    <button type="button" @click.stop="isUploading = false; showImportPartsModal = true" class="h-9 px-3.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold inline-flex items-center justify-center gap-2 hover:border-slate-400 focus:ring-4 focus:ring-slate-100 transition-all cursor-pointer whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        <span>Upload Excel / CSV</span>
                    </button>
                    <a href="{{ route('master-diesets.parts.create', $dieset->id) }}" class="h-9 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold inline-flex items-center justify-center gap-2 transition-colors focus:ring-4 focus:ring-blue-100 whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah Kategori Part</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="p-6 max-w-7xl mx-auto space-y-6">
            
            @if (session('success'))
                <div class="bg-emerald-50 text-emerald-800 p-4 rounded-xl text-xs font-semibold border border-emerald-200 flex items-center shadow-2xs">
                    <svg class="w-5 h-5 mr-3 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="bg-rose-50 text-rose-800 p-4 rounded-xl text-xs font-semibold border border-rose-200 flex items-center shadow-2xs">
                    <svg class="w-5 h-5 mr-3 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="bg-rose-50 text-rose-800 p-4 rounded-xl text-xs border border-rose-200 shadow-2xs">
                    <div class="font-bold mb-1">Terdapat kesalahan input / upload:</div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Mold Full Technical Specifications (Slate & Steel) -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <!-- Header Banner -->
                <div class="bg-slate-50/80 border-b border-slate-200 px-6 py-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center space-x-3.5">
                        <div class="w-10 h-10 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs font-mono flex-shrink-0 shadow-2xs">
                            {{ $dieset->cavity ? $dieset->cavity . 'C' : 'MD' }}
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-base font-extrabold text-slate-900 tracking-tight">{{ $dieset->name }}</h3>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-xs text-slate-500 font-mono">
                                <span>Kode: <strong class="text-slate-800 font-bold">{{ $dieset->kode_mold ?? '-' }}</strong></span>
                                <span class="text-slate-300">|</span>
                                <span>Cust: <strong class="text-slate-800 font-sans font-semibold">{{ $dieset->ownership ?? 'Compotec' }}</strong></span>
                                @if($dieset->product_code)
                                    <span class="text-slate-300">|</span>
                                    <span>Part No: <strong class="text-slate-800 font-bold">{{ $dieset->product_code }}</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="text-left md:text-right">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Shoot</span>
                            <span class="text-base font-black text-slate-900 font-mono tabular-nums">{{ number_format($dieset->total_shoot) }} Pcs</span>
                        </div>
                        <a href="{{ route('master-diesets.index') }}" class="px-3 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg text-xs font-semibold hover:bg-slate-50 transition shadow-2xs">
                            Index Master Mold
                        </a>
                    </div>
                </div>

                <!-- 4 Specification Groups -->
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 bg-white text-xs">
                    <!-- Group 1: Identitas & Cavity -->
                    <div class="space-y-3 bg-gray-50/50 p-4 rounded-lg border border-gray-100">
                        <div class="flex items-center text-blue-700 font-bold uppercase tracking-wider text-[11px] border-b border-gray-200 pb-1.5">
                            <svg class="w-4 h-4 mr-1.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                            Identitas Mold
                        </div>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Cavity:</span>
                                <span class="font-bold text-gray-900">{{ $dieset->cavity ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Type Cavity:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->type_cavity ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Cavity STD:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->jumlah_cavity_std ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Tahun Dibuat & Umur:</span>
                                <span class="font-mono font-semibold text-gray-900 tabular-nums">
                                    @if($dieset->production_year)
                                        {{ $dieset->production_year }}
                                        @if($dieset->mold_age_years !== null)
                                            <span class="text-gray-500 font-sans font-normal">({{ $dieset->mold_age_years === 0 ? '< 1 thn' : $dieset->mold_age_years . ' thn' }})</span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Terakhir Digunakan:</span>
                                <span class="font-semibold text-gray-900">
                                    {{ $lastUsedInfo['label'] ?? 'Belum tercatat' }}
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Total Part Terpasang:</span>
                                <span class="font-mono font-bold text-blue-700 tabular-nums">{{ $dieset->parts->count() }} Item ({{ number_format($totalInstalledUnits) }} Unit)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Group 2: Dimensi & Mekanikal -->
                    <div class="space-y-3 bg-gray-50/50 p-4 rounded-lg border border-gray-100">
                        <div class="flex items-center text-indigo-700 font-bold uppercase tracking-wider text-[11px] border-b border-gray-200 pb-1.5">
                            <svg class="w-4 h-4 mr-1.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1 3 3 3h10c2 0 3-1 3-3V7c0-2-1-3-3-3H7c-2 0-3 1-3 3z"></path></svg>
                            Dimensi & Mekanikal
                        </div>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Dimensi Mold:</span>
                                <span class="font-mono font-semibold text-gray-900">{{ $dieset->dimensi_mold ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Lokating Ring:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->diameter_lokating_ring ? 'Ø ' . $dieset->diameter_lokating_ring : '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Type Mold:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->type_mold ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Type Eject:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->type_eject ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Type Gate:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->type_gate ?? '-' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Group 3: Cooling & Piping -->
                    <div class="space-y-3 bg-gray-50/50 p-4 rounded-lg border border-gray-100">
                        <div class="flex items-center text-sky-700 font-bold uppercase tracking-wider text-[11px] border-b border-gray-200 pb-1.5">
                            <svg class="w-4 h-4 mr-1.5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Sistem Cooling & Piping
                        </div>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Type Cooling:</span>
                                <span class="font-semibold text-sky-700">{{ $dieset->type_cooling ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Ukuran Naple:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->ukuran_naple ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Qty Naple:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->qty_naple ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Naple STD/Long:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->naple_std_long ?? '-' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Group 4: Hardware & Hot Runner -->
                    <div class="space-y-3 bg-gray-50/50 p-4 rounded-lg border border-gray-100">
                        <div class="flex items-center text-amber-700 font-bold uppercase tracking-wider text-[11px] border-b border-gray-200 pb-1.5">
                            <svg class="w-4 h-4 mr-1.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            Hot Runner & Hardware
                        </div>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Temp HR Control:</span>
                                <span class="font-semibold text-rose-700">{{ $dieset->qty_temp_channel_hr ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Safety Mold:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->safety_mold ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Piston Slider:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->jumlah_piston_slider ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Gasvent:</span>
                                <span class="font-semibold text-gray-800">{{ $dieset->jumlah_gasvent ?? '-' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                @if($dieset->description)
                    <div class="px-6 py-3 bg-gray-50 border-t border-gray-200 text-xs text-gray-600 flex items-center">
                        <strong class="text-gray-700 mr-2">Catatan Produk:</strong> {{ $dieset->description }}
                    </div>
                @endif
            </div>

            <!-- Bagian Komponen & Parts Mold -->
            <div class="mb-6 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="bg-gray-50/50 border-b border-gray-200 px-6 py-4 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Daftar Komponen & Item Parts</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Konfigurasi part komponen, cavity per part, stok part, jumlah terpasang, dan batas shoot maintenance</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click.stop="isUploading = false; showImportPartsModal = true" class="h-8 px-3 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            <span>Upload Excel / CSV</span>
                        </button>
                    </div>
                </div>
                
                <div class="p-4 flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-3 border-b border-gray-100 bg-white">
                    <div class="text-xs text-slate-600">
                        Total <strong class="font-mono tabular-nums text-slate-900">{{ $dieset->parts->count() }}</strong> item part
                        (<strong class="font-mono tabular-nums text-blue-700">{{ number_format($totalInstalledUnits) }}</strong> unit terpasang di mold ini)
                    </div>
                    
                    <div class="relative w-full sm:w-72">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" x-model="partSearch" class="bg-white border border-gray-300 text-gray-900 text-xs rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full pl-9 py-2 pr-8" placeholder="Cari kategori, kode, atau nama part...">
                        <button type="button" x-show="partSearch !== ''" @click="partSearch = ''" style="display: none;" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600 cursor-pointer" title="Reset pencarian">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left whitespace-nowrap">
                        <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 font-bold border-r border-slate-200">Category</th>
                                <th scope="col" class="px-5 py-3.5 font-bold border-r border-slate-200">Parts</th>
                                <th scope="col" class="px-5 py-3.5 font-bold border-r border-slate-200">Desc</th>
                                <th scope="col" class="px-5 py-3.5 font-bold text-center border-r border-slate-200">Part Stock</th>
                                <th scope="col" class="px-5 py-3.5 font-bold text-center border-r border-slate-200">Jumlah Part Terpasang</th>
                                <th scope="col" class="px-5 py-3.5 font-bold text-center border-r border-slate-200">Cavity</th>
                                <th scope="col" class="px-5 py-3.5 font-bold text-right border-r border-slate-200 min-w-[120px]">Achieve Shoot</th>
                                <th scope="col" class="px-5 py-3.5 font-bold text-right border-r border-slate-200 min-w-[110px]">Max Shoot</th>
                                <th scope="col" class="px-5 py-3.5 font-bold text-center min-w-[140px] sticky right-0 z-10 bg-slate-50 border-l border-slate-200">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($dieset->parts as $part)
                                @php
                                    $partStock = (int) ($part->live_stock ?? $part->current_stock ?? 0);
                                    $partMinStock = (int) ($part->live_min_stock ?? $part->min_stock ?? 2);
                                    $qtyInstalled = max(1, (int) ($part->qty_installed ?? 1));
                                    $isLowStock = $partStock <= $partMinStock;
                                    $searchHaystack = implode(' ', array_filter([
                                        $part->category ?: 'Umum',
                                        $part->part_code,
                                        $part->name,
                                        $part->description,
                                    ]));
                                    $editPayload = [
                                        'id' => $part->id,
                                        'category' => $part->category ?: 'Umum',
                                        'code' => $part->part_code ?: '-',
                                        'name' => $part->name,
                                        'desc' => $part->description ?: '',
                                        'stock' => $partStock,
                                        'qty_installed' => $qtyInstalled,
                                        'cavity' => (string) ($part->cavity_number ?? '1'),
                                        'shoot' => (int) ($part->actual_shoot ?? 0),
                                        'max_shoot' => (int) ($part->max_shoot ?? 3000000),
                                    ];
                                    $deletePayload = [
                                        'id' => $part->id,
                                        'code' => $part->part_code ?: '-',
                                        'name' => $part->name,
                                    ];
                                @endphp
                                <tr x-show="matchesSearch(@js($searchHaystack))" class="{{ $isLowStock ? 'bg-rose-50/30 hover:bg-rose-50/60' : 'bg-white hover:bg-slate-50' }} transition-colors group">
                                    <td class="px-5 py-3.5 font-bold text-slate-800 border-r border-slate-100">
                                        {{ $part->category ?: 'Umum' }}
                                    </td>

                                    <td class="px-5 py-3.5 border-r border-slate-100">
                                        <span class="font-mono font-bold text-slate-900">{{ $part->part_code }}</span>
                                        <span class="text-slate-400 mx-1">-</span>
                                        <span class="font-medium text-slate-700">{{ $part->name }}</span>
                                    </td>

                                    <td class="px-5 py-3.5 border-r border-slate-100 text-slate-600 truncate max-w-[220px]" title="{{ $part->description }}">
                                        {{ $part->description ?: '-' }}
                                    </td>

                                    <td class="px-5 py-3.5 text-center border-r border-slate-100">
                                        @if($isLowStock)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 font-mono tabular-nums">
                                                {{ number_format($partStock) }} unit
                                                <span class="ml-1 text-[10px] uppercase font-sans font-bold text-rose-600">(Kritis)</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono tabular-nums">
                                                {{ number_format($partStock) }} unit
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Jumlah Part Terpasang -->
                                    <td class="px-5 py-3.5 text-center border-r border-slate-100">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 font-mono tabular-nums">
                                            {{ number_format($qtyInstalled) }} unit
                                        </span>
                                    </td>

                                    <td class="px-5 py-3.5 text-center border-r border-slate-100 font-mono tabular-nums">
                                        <span class="bg-slate-100 text-slate-800 text-xs font-semibold px-2.5 py-0.5 rounded border border-slate-200">
                                            {{ $part->cavity_number ?? '-' }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-3.5 text-right border-r border-slate-100 font-mono font-bold text-blue-600 tabular-nums">
                                        {{ number_format($part->actual_shoot) }}
                                    </td>

                                    <td class="px-5 py-3.5 text-right border-r border-slate-100 font-mono text-slate-600 tabular-nums">
                                        {{ number_format($part->max_shoot) }}
                                    </td>

                                    <td class="px-5 py-3.5 text-center sticky right-0 border-l border-slate-200 transition-colors {{ $isLowStock ? 'bg-[#fff7f8] group-hover:bg-rose-50' : 'bg-white group-hover:bg-slate-50' }}">
                                        <div class="flex justify-center items-center space-x-1.5">
                                            <button type="button" @click.stop="openEditPart(@js($editPayload))"
                                                    class="px-2.5 py-1.5 bg-blue-600 text-white rounded-md text-xs font-semibold inline-flex items-center gap-1 hover:bg-blue-700 transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                <span>Edit</span>
                                            </button>
                                            <button type="button" @click.stop="openDeletePart(@js($deletePayload))"
                                                    class="px-2.5 py-1.5 bg-rose-600 text-white rounded-md text-xs font-semibold inline-flex items-center gap-1 hover:bg-rose-700 transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                <span>Delete</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center">
                                            <div class="w-14 h-14 bg-slate-100 rounded-full flex items-center justify-center mb-3 border border-slate-200">
                                                <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                            </div>
                                            <p class="text-slate-800 font-bold text-sm">Belum ada Komponen Part di Mold ini.</p>
                                            <p class="text-slate-500 text-xs mt-1 mb-3">Silakan tambahkan part yang terpasang dari katalog Master Parts.</p>
                                            <div class="flex flex-wrap items-center justify-center gap-2">
                                                <button type="button" @click.stop="isUploading = false; showImportPartsModal = true" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                                    <span>Upload Excel / CSV</span>
                                                </button>
                                                <a href="{{ route('master-diesets.parts.create', $dieset->id) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition">
                                                    + Tambah Kategori Part
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($dieset->parts->count() > 0)
                <div class="px-6 py-3 border-t border-gray-200 bg-gray-50 text-xs text-gray-500">
                    Stok pada kolom Part Stock tersinkronisasi langsung dengan katalog Master Parts.
                </div>
                @endif
            </div>
        </div>

        <!-- MODAL EDIT KOMPONEN PART -->
        <div x-show="showEditPartModal"
             @click.self="showEditPartModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4"
             style="display: none;"
             x-cloak>
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200">
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-slate-50">
                    <div>
                        <h3 class="text-gray-900 font-bold text-base">Edit Komponen Part Mold</h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            <span class="font-mono font-bold text-slate-800" x-text="editPart.code"></span>
                            - <span x-text="editPart.name"></span>
                        </p>
                    </div>
                    <button type="button" @click="showEditPartModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 p-1.5 rounded-lg transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form :action="`/master-diesets/{{ $dieset->id }}/parts/${editPart.id}`" method="POST">
                    @csrf @method('PUT')
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Category <span class="text-red-600">*</span></label>
                                <input type="text" name="category" x-model="editPart.category" list="edit-categories" required class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                                <datalist id="edit-categories">
                                    @foreach($existingCategories as $catName)
                                        <option value="{{ $catName }}"></option>
                                    @endforeach
                                </datalist>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Part Stock (Master)</label>
                                <div class="h-[38px] px-3 rounded-lg border border-gray-200 bg-gray-100 flex items-center font-mono text-xs font-bold text-slate-700 tabular-nums">
                                    <span x-text="Number(editPart.stock || 0).toLocaleString('en-US') + ' unit'"></span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Desc (Deskripsi Komponen)</label>
                            <input type="text" name="description" x-model="editPart.desc" class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Jumlah Part Terpasang <span class="text-red-600">*</span></label>
                                <input type="number" name="qty_installed" x-model="editPart.qty_installed" required min="1" max="9999" class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Cavity</label>
                                <input type="text" name="cavity_number" x-model="editPart.cavity" class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Achieve Shoot <span class="text-red-600">*</span></label>
                                <input type="number" name="actual_shoot" x-model="editPart.shoot" required min="0" class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Max Shoot <span class="text-red-600">*</span></label>
                                <input type="number" name="max_shoot" x-model="editPart.max_shoot" required min="0" class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end items-center px-6 py-4 bg-gray-50 border-t border-gray-200 space-x-2">
                        <button type="button" @click="showEditPartModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-xs font-bold inline-flex items-center gap-1.5 hover:bg-blue-700 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL HAPUS KOMPONEN PART -->
        <div x-show="showDeletePartModal"
             @click.self="showDeletePartModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4"
             style="display: none;"
             x-cloak>
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200">
                <div class="p-6 text-center">
                    <div class="mx-auto flex items-center justify-center w-14 h-14 rounded-full bg-rose-100 mb-4">
                        <svg class="text-rose-600 w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Hapus Komponen Part?</h3>
                    <p class="mb-5 text-xs text-gray-500 leading-relaxed">
                        Anda yakin ingin melepas part <span class="font-mono font-bold text-gray-800" x-text="deletePart.code"></span> (<span x-text="deletePart.name"></span>) dari mold ini? Katalog Master Parts tetap aman.
                    </p>

                    <div class="flex justify-center space-x-2">
                        <button type="button" @click="showDeletePartModal = false" class="text-gray-700 bg-white hover:bg-gray-50 border border-gray-300 rounded-lg text-xs font-semibold px-4 py-2 transition cursor-pointer">Batal</button>
                        <form :action="`/master-diesets/{{ $dieset->id }}/parts/${deletePart.id}`" method="POST" class="inline-flex">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-white bg-rose-600 hover:bg-rose-700 rounded-lg text-xs font-bold px-4 py-2 transition cursor-pointer">
                                Ya, Hapus Part
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- MODAL UPLOAD EXCEL / CSV KOMPONEN PART MOLD -->
        <div x-show="showImportPartsModal"
             @click.self="if(!isUploading) showImportPartsModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
             style="display: none;"
             x-cloak>
            <div class="bg-white rounded-xl shadow-lg w-full max-w-lg overflow-hidden border border-gray-200">
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-slate-50">
                    <div>
                        <h3 class="text-gray-900 font-bold text-base">Upload Komponen Part Mold (Excel / CSV)</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Impor massal komponen untuk mold <strong class="text-gray-800">{{ $dieset->name }}</strong></p>
                    </div>
                    <button type="button" @click="if(!isUploading) showImportPartsModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form action="{{ route('master-diesets.parts.import', $dieset->id) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4" @submit="isUploading = true">
                    @csrf

                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3.5 text-xs text-blue-900 space-y-2">
                        <div class="font-bold">Format Kolom &amp; Template 10 Contoh Part:</div>
                        <p class="leading-relaxed">
                            Kolom: <strong>Category</strong>, <strong>Part Code</strong> (wajib terdaftar di <em>Master Parts</em>), <em>Part Name</em>, <em>Desc</em>, <strong>Jumlah Part Terpasang</strong>, <em>Cavity</em>, <em>Achieve Shoot</em>, dan <em>Max Shoot</em>. Template di bawah sudah diisi <strong>10 part asli dari Master Parts</strong> siap uji/sesuaikan.
                        </p>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <a href="{{ route('master-diesets.parts.template', ['id' => $dieset->id, 'format' => 'xlsx']) }}" class="px-2.5 py-1.5 bg-white hover:bg-blue-100 text-blue-700 border border-blue-300 rounded-md font-semibold inline-flex items-center gap-1 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Template Excel (.xlsx) - 10 Parts
                            </a>
                            <a href="{{ route('master-diesets.parts.template', ['id' => $dieset->id, 'format' => 'csv']) }}" class="px-2.5 py-1.5 bg-white hover:bg-blue-100 text-blue-700 border border-blue-300 rounded-md font-semibold inline-flex items-center gap-1 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Template CSV (.csv) - 10 Parts
                            </a>
                        </div>
                    </div>

                    <div>
                        <label for="mold_parts_excel_file" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Pilih Berkas (.xlsx, .xls, .csv) <span class="text-red-500">*</span></label>
                        <div class="border-2 border-dashed border-gray-300 rounded-xl p-5 text-center hover:border-blue-400 transition bg-gray-50">
                            <input type="file" name="excel_file" id="mold_parts_excel_file" required accept=".xlsx,.xls,.csv" class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                            <p class="text-[11px] text-gray-400 mt-2">Maksimal ukuran file: 20 MB. Baris dengan Category + Part Code + Cavity sama otomatis diperbarui.</p>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                        <button type="button" @click="showImportPartsModal = false" :disabled="isUploading" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">Batal</button>
                        <button type="submit" :disabled="isUploading" class="px-5 py-2 bg-blue-600 text-white rounded-lg text-xs font-bold inline-flex items-center gap-1.5 hover:bg-blue-700 transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="!isUploading" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            <span x-text="isUploading ? 'Memproses Upload...' : 'Mulai Import'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>