<x-app-layout>
    <div x-data="{
        showDeleteModal: false,
        showBulkDeleteModal: false,
        showPartsModal: false,
        showImportModal: false,
        isUploading: false,
        pageIds: [{{ $diesets->pluck('id')->implode(',') }}],
        selectedIds: [],
        partsModalData: { id: '', kode_mold: '', name: '', parts: [] },
        deleteData: { id: '', name: '', kode: '' },
        get allSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },
        get someSelected() {
            return this.selectedIds.length > 0 && !this.allSelected;
        },
        toggleAll(checked) {
            this.selectedIds = checked ? [...this.pageIds] : [];
        },
        toggleOne(id, checked) {
            if (checked) {
                if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
            } else {
                this.selectedIds = this.selectedIds.filter(item => item !== id);
            }
        },
        openDelete(payload) {
            this.deleteData = payload;
            this.showDeleteModal = true;
        },
        openParts(payload) {
            this.partsModalData = payload;
            this.showPartsModal = true;
        }
    }" @keydown.escape.window="showDeleteModal = false; showBulkDeleteModal = false; showPartsModal = false; if(!isUploading) showImportModal = false">
    
        <!-- Mission Control Header -->
        <div class="px-6 py-5 bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div class="flex items-center space-x-3.5">
                    <div class="p-2.5 bg-slate-900 rounded-xl text-white shadow-sm ring-1 ring-slate-800">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 class="font-extrabold text-xl text-slate-900 tracking-tight leading-tight">Master Mold</h2>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                </span>
                                Master Database Aktif : {{ number_format($stats['total']) }} Cetakan
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Database spesifikasi teknis mold, ownership customer, parameter mekanikal, dan konfigurasi diecast</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-2.5 w-full sm:w-auto shrink-0 justify-start sm:justify-end">
                    <button type="button" @click.stop="isUploading = false; showImportModal = true" class="h-9 px-3.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold inline-flex items-center justify-center gap-2 hover:border-slate-400 focus:ring-4 focus:ring-slate-100 transition-all cursor-pointer whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        <span>Upload Excel / CSV</span>
                    </button>
                    <a href="{{ route('master-diesets.create') }}" class="h-9 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold inline-flex items-center justify-center gap-2 transition-all focus:ring-4 focus:ring-blue-100 whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah Mold Baru</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="p-6 max-w-7xl mx-auto space-y-6">
            
            <!-- Quick Summary KPI Cards (Slate & Steel) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Card 1: Total Mold -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-2xs hover:border-slate-300 transition-colors">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Mold</p>
                        <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-xs font-mono">
                            MS
                        </div>
                    </div>
                    <div class="mt-2">
                        <p class="text-2xl sm:text-3xl font-black text-slate-900 font-mono tabular-nums tracking-tight">{{ number_format($stats['total']) }}</p>
                        <p class="text-xs text-slate-400 mt-1">Total unit cetakan diecast</p>
                    </div>
                </div>

                <!-- Card 2: Mold Active -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-2xs hover:border-emerald-300 transition-colors">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Mold Active</p>
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                    </div>
                    <div class="mt-2">
                        <p class="text-2xl sm:text-3xl font-black text-emerald-600 font-mono tabular-nums tracking-tight">{{ number_format($stats['active']) }}</p>
                        <p class="text-xs text-slate-400 mt-1">{{ $stats['total'] > 0 ? number_format(($stats['active'] / $stats['total']) * 100, 1) : 0 }}% armada siap operasi</p>
                    </div>
                </div>

                <!-- Card 3: Mold NA / Non-Active -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-2xs hover:border-amber-300 transition-colors">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Mold NA / Non-Active</p>
                        <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                    </div>
                    <div class="mt-2">
                        <p class="text-2xl sm:text-3xl font-black text-amber-600 font-mono tabular-nums tracking-tight">{{ number_format($stats['na']) }}</p>
                        <p class="text-xs text-slate-400 mt-1">Standby, perbaikan, atau overhaul</p>
                    </div>
                </div>

                <!-- Card 4: Total Ownership -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-2xs hover:border-indigo-300 transition-colors">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Ownership</p>
                        <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        </div>
                    </div>
                    <div class="mt-2">
                        <p class="text-2xl sm:text-3xl font-black text-indigo-600 font-mono tabular-nums tracking-tight">{{ number_format($stats['customers']) }}</p>
                        <p class="text-xs text-slate-400 mt-1">Customer & mitra manufaktur</p>
                    </div>
                </div>
            </div>

            <!-- Alerts -->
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
            @if (isset($errors) && $errors->any())
                <div class="bg-rose-50 text-rose-800 p-4 rounded-xl text-xs border border-rose-200 shadow-2xs">
                    <div class="font-bold mb-1 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Terdapat kesalahan input:
                    </div>
                    <ul class="list-disc pl-9 space-y-1">
                        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <!-- Main Table Card -->
            <div class="bg-white shadow-2xs rounded-xl border border-slate-200 overflow-hidden">
                
                <!-- Quick Status Filter Pills Header -->
                <div class="px-5 pt-4 pb-3 border-b border-slate-200 bg-slate-50/60 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center space-x-1.5 overflow-x-auto py-0.5">
                        <a href="{{ route('master-diesets.index', array_merge(request()->except(['status', 'page']))) }}" 
                           class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors inline-flex items-center gap-1.5 {{ empty($status) ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                            Semua Mold
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ empty($status) ? 'bg-slate-800 text-slate-200' : 'bg-slate-100 text-slate-600' }}">{{ number_format($stats['total']) }}</span>
                        </a>
                        <a href="{{ route('master-diesets.index', array_merge(request()->except(['page']), ['status' => 'Active'])) }}" 
                           class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors inline-flex items-center gap-1.5 {{ $status === 'Active' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 border border-slate-200' }}">
                            Active
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ $status === 'Active' ? 'bg-emerald-700 text-emerald-100' : 'bg-emerald-50 text-emerald-700' }}">{{ number_format($stats['active']) }}</span>
                        </a>
                        <a href="{{ route('master-diesets.index', array_merge(request()->except(['page']), ['status' => 'NA'])) }}" 
                           class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors inline-flex items-center gap-1.5 {{ $status === 'NA' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-amber-50 hover:text-amber-700 border border-slate-200' }}">
                            Non-Active (NA)
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ $status === 'NA' ? 'bg-amber-700 text-amber-100' : 'bg-amber-50 text-amber-700' }}">{{ number_format($stats['na']) }}</span>
                        </a>
                    </div>

                    @if($search || $status || $ownership)
                        <a href="{{ route('master-diesets.index') }}" class="px-2.5 py-1.5 text-xs font-bold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg transition-colors border border-rose-200 inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            Reset Semua Filter
                        </a>
                    @endif
                </div>

                <!-- Table Controls / Filters -->
                <div class="p-4 border-b border-slate-200 bg-white">
                    <form method="GET" action="{{ route('master-diesets.index') }}" class="flex flex-col lg:flex-row justify-between items-stretch lg:items-center gap-3">
                        @if($status)
                            <input type="hidden" name="status" value="{{ $status }}">
                        @endif

                        <div class="flex flex-wrap items-center gap-3">
                            <!-- Entries -->
                            <div class="flex items-center space-x-2">
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Show:</span>
                                <select name="per_page" class="border-slate-300 rounded-lg py-1.5 px-3 text-xs font-semibold focus:ring-blue-500 focus:border-blue-500 text-slate-700 bg-white shadow-2xs" onchange="this.form.submit()">
                                    <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                                    <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                                    <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                                </select>
                            </div>

                            <!-- Filter Ownership -->
                            <div class="flex items-center space-x-2 max-w-xs">
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Ownership:</span>
                                <select name="ownership" class="border-slate-300 rounded-lg py-1.5 px-3 text-xs font-semibold focus:ring-blue-500 focus:border-blue-500 text-slate-700 bg-white shadow-2xs truncate" onchange="this.form.submit()">
                                    <option value="">Semua Ownership</option>
                                    @foreach($ownershipList as $own)
                                        <option value="{{ $own }}" {{ $ownership == $own ? 'selected' : '' }}>{{ $own }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        
                        <!-- Search Box -->
                        <div class="relative w-full lg:w-80">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input type="text" name="search" value="{{ $search }}" class="bg-white border border-slate-300 text-slate-900 text-xs rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full pl-9 py-2 pr-8 shadow-2xs" placeholder="Cari Kode Mold, Nama, Ownership, Dimensi...">
                            @if($search)
                                <a href="{{ route('master-diesets.index', array_merge(request()->except('search'))) }}" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- Contextual Bulk Action Bar -->
                <div x-show="selectedIds.length > 0"
                     style="display: none;"
                     x-cloak
                     class="px-4 py-2.5 bg-rose-50 border-b border-rose-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-xs text-rose-900">
                        <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-1.5 rounded-md bg-rose-600 text-white font-mono font-bold tabular-nums" x-text="selectedIds.length"></span>
                        <span class="font-semibold">data Master Mold dipilih</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="selectedIds = []" class="h-8 px-3 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition cursor-pointer">
                            Batal Pilih
                        </button>
                        <button type="button" @click.stop="showBulkDeleteModal = true" class="h-8 px-3.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            <span>Hapus Terpilih (<span x-text="selectedIds.length"></span>)</span>
                        </button>
                    </div>
                </div>

                <!-- Table Content (Slate & Steel) -->
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left whitespace-nowrap">
                        <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th scope="col" class="px-3 py-3.5 text-center w-10 border-r border-slate-200">
                                    <input type="checkbox"
                                           :checked="allSelected"
                                           x-effect="$el.indeterminate = someSelected"
                                           @change="toggleAll($event.target.checked)"
                                           aria-label="Pilih semua mold di halaman ini"
                                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                                </th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center w-12 border-r border-slate-200">No.</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-left border-r border-slate-200">Kode Mold</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-left border-r border-slate-200">Nama Mold</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Cavity</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Type Cavity</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Status</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-left border-r border-slate-200">Ownership</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Tahun Buat</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Umur Mold</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Terakhir Digunakan</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Part dalam Mold</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-left border-r border-slate-200">Dimensi Mold (mm)</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Type Cooling</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Type Gate</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Type Mold</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center min-w-[120px] sticky right-0 z-10 bg-slate-50 border-l border-slate-200">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($diesets as $index => $dieset)
                                @php
                                    $lastUsed = $lastUsedMap[$dieset->id] ?? ['label' => null, 'short' => null, 'source' => null];
                                    $ageYears = $dieset->mold_age_years;
                                    $partsList = $dieset->parts->map(fn ($p) => [
                                        'id' => $p->id,
                                        'part_code' => $p->part_code ?: '-',
                                        'name' => $p->name,
                                        'category' => $p->category ?: 'Umum',
                                        'cavity_number' => $p->cavity_number,
                                        'current_stock' => (int) $p->current_stock,
                                        'qty_installed' => max(1, (int) ($p->qty_installed ?? 1)),
                                        'min_stock' => (int) ($p->min_stock ?? 2),
                                    ])->values()->all();
                                    $partsModalPayload = [
                                        'id' => $dieset->id,
                                        'kode_mold' => $dieset->kode_mold ?: '-',
                                        'name' => $dieset->name,
                                        'parts' => $partsList,
                                    ];
                                    $deletePayload = [
                                        'id' => $dieset->id,
                                        'name' => $dieset->name,
                                        'kode' => $dieset->kode_mold ?? '-',
                                    ];
                                @endphp
                                <tr class="transition-colors group" :class="selectedIds.includes({{ $dieset->id }}) ? 'bg-blue-50/50 hover:bg-blue-50/70' : 'bg-white hover:bg-slate-50'">
                                    <!-- Checklist -->
                                    <td class="px-3 py-3 text-center border-r border-slate-100">
                                        <input type="checkbox"
                                               value="{{ $dieset->id }}"
                                               :checked="selectedIds.includes({{ $dieset->id }})"
                                               @change="toggleOne({{ $dieset->id }}, $event.target.checked)"
                                               aria-label="Pilih mold {{ $dieset->name }}"
                                               class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                                    </td>

                                    <!-- No. -->
                                    <td class="px-4 py-3 text-center text-slate-400 border-r border-slate-100 font-mono tabular-nums">
                                        {{ $diesets->firstItem() + $index }}
                                    </td>

                                    <!-- Kode Mold -->
                                    <td class="px-4 py-3 border-r border-slate-100 font-mono">
                                        @if($dieset->kode_mold)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                                {{ $dieset->kode_mold }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <!-- Nama Mold -->
                                    <td class="px-4 py-3 font-bold text-slate-900 border-r border-slate-100 max-w-xs truncate" title="{{ $dieset->name }}">
                                        <a href="{{ route('master-diesets.show', $dieset->id) }}" class="text-slate-900 hover:text-blue-600 inline-flex items-center transition-colors">
                                            <span>{{ $dieset->name }}</span>
                                            <svg class="w-3.5 h-3.5 ml-1 opacity-0 group-hover:opacity-100 text-blue-600 transition-opacity flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                        </a>
                                    </td>

                                    <!-- Cavity -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100 font-bold text-slate-800 font-mono tabular-nums">
                                        {{ $dieset->cavity ?: '-' }}
                                    </td>

                                    <!-- Type Cavity -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100 text-slate-700 font-medium">
                                        {{ $dieset->type_cavity ?: '-' }}
                                    </td>

                                    <!-- Status -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100">
                                        @if($dieset->status === 'Active')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Active
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                NA
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Ownership -->
                                    <td class="px-4 py-3 text-slate-700 border-r border-slate-100 font-medium max-w-[200px] truncate" title="{{ $dieset->ownership }}">
                                        {{ $dieset->ownership ?: '-' }}
                                    </td>

                                    <!-- Tahun Buat -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100 font-mono font-bold text-slate-800 tabular-nums">
                                        {{ $dieset->production_year ?: '-' }}
                                    </td>

                                    <!-- Umur Mold -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100">
                                        @if($ageYears !== null)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold font-mono tabular-nums {{ $ageYears >= 5 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                                {{ $ageYears === 0 ? '< 1 thn' : $ageYears . ' thn' }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <!-- Terakhir Digunakan -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100" @if($lastUsed['source']) title="Sumber: {{ $lastUsed['source'] }}" @endif>
                                        @if($lastUsed['short'])
                                            <span class="font-semibold text-slate-800 font-mono tabular-nums">{{ $lastUsed['short'] }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <!-- Part dalam Mold -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100">
                                        @if($dieset->parts_count > 0)
                                            <button type="button"
                                                    @click.stop="openParts(@js($partsModalPayload))"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition cursor-pointer"
                                                    title="Lihat daftar {{ $dieset->parts_count }} part dalam mold">
                                                <span class="font-mono tabular-nums">{{ $dieset->parts_count }} Part</span>
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                            </button>
                                        @else
                                            <a href="{{ route('master-diesets.show', $dieset->id) }}" class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-medium bg-slate-100 text-slate-500 hover:text-blue-600 hover:bg-blue-50 border border-slate-200 transition" title="Tambah part pada mold ini">
                                                0 Part
                                            </a>
                                        @endif
                                    </td>

                                    <!-- Dimensi Mold (mm) -->
                                    <td class="px-4 py-3 border-r border-slate-100 font-mono text-xs text-slate-700 tabular-nums">
                                        {{ $dieset->dimensi_mold ?: '-' }}
                                    </td>

                                    <!-- Type Cooling -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100">
                                        @if($dieset->type_cooling)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                                {{ $dieset->type_cooling }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <!-- Type Gate -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100">
                                        @if($dieset->type_gate)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                {{ $dieset->type_gate }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <!-- Type Mold -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100">
                                        @if($dieset->type_mold)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                {{ $dieset->type_mold }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    <!-- Actions -->
                                    <td class="px-4 py-3 text-center sticky right-0 bg-white group-hover:bg-slate-50 border-l border-slate-200 transition-colors">
                                        <div class="flex items-center justify-center space-x-1.5">
                                            <a href="{{ route('master-diesets.show', $dieset->id) }}"
                                               class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors border border-transparent hover:border-blue-200"
                                               title="Detail Spesifikasi Mold & Parts">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                            </a>

                                            <a href="{{ route('master-diesets.edit', $dieset->id) }}"
                                               class="p-1.5 text-slate-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-colors border border-transparent hover:border-amber-200"
                                               title="Edit Data Mold">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </a>

                                            <button type="button" @click.stop="openDelete(@js($deletePayload))"
                                                    class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors border border-transparent hover:border-rose-200 cursor-pointer"
                                                    title="Hapus Mold">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="17" class="px-6 py-14 text-center">
                                        <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                                            <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center text-slate-400 mb-3 border border-slate-200">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                            </div>
                                            <p class="text-slate-900 font-bold text-sm">Tidak ditemukan data Master Mold</p>
                                            <p class="text-slate-500 text-xs mt-1 mb-3">Coba sesuaikan kata kunci pencarian atau reset filter yang sedang aktif.</p>
                                            <a href="{{ route('master-diesets.index') }}" class="px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition">
                                                Reset Filter
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-4">
                    <div>
                        Menampilkan <span class="font-bold text-slate-900 font-mono tabular-nums">{{ $diesets->firstItem() ?? 0 }}</span> sampai <span class="font-bold text-slate-900 font-mono tabular-nums">{{ $diesets->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-900 font-mono tabular-nums">{{ number_format($diesets->total()) }}</span> total cetakan
                    </div>
                    <div>{{ $diesets->appends(request()->query())->links('pagination::tailwind') }}</div>
                </div>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- MODAL HAPUS DATA MOLD -->
        <!-- =================================================================== -->
        <div x-show="showDeleteModal"
             @click.self="showDeleteModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4"
             style="display: none;"
             x-cloak>
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm mx-4 overflow-hidden border border-gray-200">
                <div class="p-6 text-center">
                    <div class="mx-auto flex items-center justify-center w-14 h-14 rounded-full bg-rose-100 mb-4">
                        <svg class="text-rose-600 w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Hapus Master Mold?</h3>
                    <p class="mb-5 text-xs text-gray-500 leading-relaxed">
                        Anda yakin ingin menghapus <span class="font-bold text-gray-800" x-text="deleteData.name"></span> (<span class="font-mono text-gray-700" x-text="deleteData.kode"></span>)?<br>
                        Relasi part terpasang pada mold ini ikut dihapus (soft delete), sedangkan katalog Master Parts tetap aman.
                    </p>
                    
                    <div class="flex justify-center space-x-2">
                        <button type="button" @click="showDeleteModal = false" class="text-gray-700 bg-white hover:bg-gray-50 border border-gray-300 rounded-lg text-xs font-medium px-4 py-2 transition cursor-pointer">Batal</button>
                        <form :action="`/master-diesets/${deleteData.id}`" method="POST" class="inline-flex">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-white bg-rose-600 hover:bg-rose-700 rounded-lg text-xs font-bold px-4 py-2 transition cursor-pointer">
                                Ya, Hapus Mold
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- MODAL HAPUS BANYAK DATA MOLD (BULK DELETE) -->
        <!-- =================================================================== -->
        <div x-show="showBulkDeleteModal"
             @click.self="showBulkDeleteModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4"
             style="display: none;"
             x-cloak>
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm mx-4 overflow-hidden border border-gray-200">
                <div class="p-6 text-center">
                    <div class="mx-auto flex items-center justify-center w-14 h-14 rounded-full bg-rose-100 mb-4">
                        <svg class="text-rose-600 w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 mb-1.5">Hapus <span x-text="selectedIds.length"></span> Master Mold?</h3>
                    <p class="mb-5 text-xs text-gray-500 leading-relaxed">
                        Anda yakin ingin menghapus <strong class="text-gray-800" x-text="selectedIds.length"></strong> data mold yang dipilih sekaligus?<br>
                        Relasi part pada mold terkait ikut dihapus (soft delete), sedangkan katalog Master Parts tetap aman.
                    </p>

                    <div class="flex justify-center space-x-2">
                        <button type="button" @click="showBulkDeleteModal = false" class="text-gray-700 bg-white hover:bg-gray-50 border border-gray-300 rounded-lg text-xs font-medium px-4 py-2 transition cursor-pointer">Batal</button>
                        <form action="{{ route('master-diesets.bulk-destroy') }}" method="POST" class="inline-flex">
                            @csrf
                            @method('DELETE')
                            <template x-for="id in selectedIds" :key="id">
                                <input type="hidden" name="ids[]" :value="id">
                            </template>
                            <button type="submit" class="text-white bg-rose-600 hover:bg-rose-700 rounded-lg text-xs font-bold px-4 py-2 transition cursor-pointer">
                                Ya, Hapus Semua (<span x-text="selectedIds.length"></span>)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- MODAL DAFTAR PART DALAM MOLD -->
        <!-- =================================================================== -->
        <div x-show="showPartsModal"
             @click.self="showPartsModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
             style="display: none;"
             x-cloak>
            <div class="bg-white rounded-xl shadow-lg w-full max-w-3xl overflow-hidden flex flex-col max-h-[85vh] border border-gray-200">
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-slate-50">
                    <div>
                        <h3 class="text-gray-900 font-bold text-base">Daftar Part dalam Mold</h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            <span class="font-mono font-bold text-slate-800" x-text="partsModalData.kode_mold"></span>
                            (<span x-text="partsModalData.name"></span>)
                        </p>
                    </div>
                    <button type="button" @click="showPartsModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto">
                    <template x-if="partsModalData.parts && partsModalData.parts.length > 0">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200 sticky top-0">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Kode Part</th>
                                    <th class="px-4 py-3 font-bold">Nama Part</th>
                                    <th class="px-4 py-3 font-bold">Kategori</th>
                                    <th class="px-4 py-3 font-bold text-center">Cavity</th>
                                    <th class="px-4 py-3 font-bold text-center">Terpasang</th>
                                    <th class="px-4 py-3 font-bold text-right">Stok</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="part in partsModalData.parts" :key="part.id">
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5 font-mono font-bold text-slate-800" x-text="part.part_code"></td>
                                        <td class="px-4 py-2.5 font-semibold text-slate-900" x-text="part.name"></td>
                                        <td class="px-4 py-2.5 text-slate-600" x-text="part.category"></td>
                                        <td class="px-4 py-2.5 text-center font-mono tabular-nums text-slate-700" x-text="part.cavity_number ?? '-'"></td>
                                        <td class="px-4 py-2.5 text-center font-mono tabular-nums">
                                            <span class="px-2 py-0.5 rounded font-bold bg-blue-50 text-blue-700 border border-blue-200" x-text="(part.qty_installed || 1) + ' unit'"></span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-mono tabular-nums">
                                            <span class="px-2 py-0.5 rounded font-bold"
                                                  :class="part.current_stock <= part.min_stock ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                                                  x-text="part.current_stock + ' pcs'">
                                            </span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </template>
                    <template x-if="!partsModalData.parts || partsModalData.parts.length === 0">
                        <div class="p-8 text-center text-xs text-slate-500">
                            Belum ada part terdaftar pada mold ini.
                        </div>
                    </template>
                </div>

                <div class="px-6 py-3.5 border-t border-gray-200 bg-gray-50 flex items-center justify-between">
                    <span class="text-xs text-slate-600">
                        Total <strong class="font-mono tabular-nums text-slate-900" x-text="partsModalData.parts ? partsModalData.parts.length : 0"></strong> komponen terpasang
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="showPartsModal = false" class="px-3.5 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition cursor-pointer">Tutup</button>
                        <a :href="`/master-diesets/${partsModalData.id}`" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition">
                            Kelola Part Mold
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- MODAL UPLOAD EXCEL / CSV MASTER MOLD -->
        <!-- =================================================================== -->
        <div x-show="showImportModal"
             @click.self="if(!isUploading) showImportModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
             style="display: none;"
             x-cloak>
            <div class="bg-white rounded-xl shadow-lg w-full max-w-lg overflow-hidden border border-gray-200">
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-slate-50">
                    <div>
                        <h3 class="text-gray-900 font-bold text-base">Upload Data Master Mold (Excel / CSV)</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Mendukung file template standar maupun Excel Database Mold MS</p>
                    </div>
                    <button type="button" @click="if(!isUploading) showImportModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form action="{{ route('master-diesets.import') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4" @submit="isUploading = true">
                    @csrf

                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3.5 text-xs text-blue-900 space-y-2">
                        <div class="font-bold">Format Kolom yang Didukung:</div>
                        <p class="leading-relaxed">
                            Header otomatis dikenali dari baris 1 sampai 15. Kolom wajib: <strong>Nama Mold</strong>. Untuk dimensi mold, cukup isi angka di kolom <strong>Dimensi P (mm)</strong>, <strong>Dimensi L (mm)</strong>, dan <strong>Dimensi T (mm)</strong> tanpa mengetik "x" (format 1 kolom <em>Dimensi Mold</em> lama juga tetap didukung). Data dengan Kode Mold / Nama sama akan otomatis diperbarui.
                        </p>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <a href="{{ route('master-diesets.template', ['format' => 'xlsx']) }}" class="px-2.5 py-1.5 bg-white hover:bg-blue-100 text-blue-700 border border-blue-300 rounded-md font-semibold inline-flex items-center gap-1 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Template Excel (.xlsx)
                            </a>
                            <a href="{{ route('master-diesets.template', ['format' => 'csv']) }}" class="px-2.5 py-1.5 bg-white hover:bg-blue-100 text-blue-700 border border-blue-300 rounded-md font-semibold inline-flex items-center gap-1 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Template CSV (.csv)
                            </a>
                        </div>
                    </div>

                    <div>
                        <label for="mold_excel_file" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Pilih Berkas (.xlsx, .xls, .csv) <span class="text-red-500">*</span></label>
                        <div class="border-2 border-dashed border-gray-300 rounded-xl p-5 text-center hover:border-blue-400 transition bg-gray-50">
                            <input type="file" name="excel_file" id="mold_excel_file" required accept=".xlsx,.xls,.csv" class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                            <p class="text-[11px] text-gray-400 mt-2">Maksimal ukuran file: 20 MB. CSV pemisah koma (,) maupun titik koma (;) didukung otomatis.</p>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                        <button type="button" @click="showImportModal = false" :disabled="isUploading" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">Batal</button>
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