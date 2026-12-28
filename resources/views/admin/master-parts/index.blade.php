<x-app-layout>
    <div x-data="{
        showAddModal: false,
        showEditModal: false,
        showDeleteModal: false,
        showImportModal: false,
        isUploading: false,
        showMoldsModal: false,
        moldsModalData: { part_code: '', name: '', current_stock: 0, min_stock: 2, mold_count: 0, total_slots: 0, molds: [] },
        formData: { id: '', code: '', name: '', desc: '', stock: 0, min_stock: 2, max_shoot: 3000000, notes: '', mold_count: 0, total_slots: 0 },
        imagePreview: null,

        fileChosen(event) {
            this.fileToDataUrl(event, src => this.imagePreview = src)
        },
        fileToDataUrl(event, callback) {
            if (!event.target.files.length) return
            let file = event.target.files[0], reader = new FileReader()
            reader.readAsDataURL(file)
            reader.onload = e => callback(e.target.result)
        },
        openEdit(part, usage) {
            this.formData = {
                id: part.id,
                code: part.part_code || '',
                name: part.name || '',
                desc: part.description || part.name || '',
                stock: part.current_stock ?? 0,
                min_stock: part.min_stock ?? 2,
                max_shoot: part.max_shoot || 3000000,
                notes: part.item_notes || '',
                mold_count: usage ? usage.mold_count : 0,
                total_slots: usage ? usage.total_slots : 0
            };
            this.imagePreview = part.image_path ? '/storage/' + part.image_path : null;
            this.showEditModal = true;
        },
        openDelete(part) {
            this.formData = {
                id: part.id,
                code: part.part_code || '',
                name: part.name || ''
            };
            this.showDeleteModal = true;
        },
        openMolds(payload) {
            this.moldsModalData = payload;
            this.showMoldsModal = true;
        }
    }" @keydown.escape.window="showAddModal = false; showEditModal = false; showDeleteModal = false; showImportModal = false; showMoldsModal = false">

        <!-- Mission Control Page Header -->
        <div class="px-6 py-5 bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div class="flex items-center space-x-3.5 min-w-0">
                    <div class="p-2.5 bg-slate-900 rounded-xl text-white shadow-xs ring-1 ring-slate-800 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 class="font-extrabold text-xl text-slate-900 tracking-tight leading-tight">Master Parts</h2>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-blue-500"></span>
                                </span>
                                Katalog Terintegrasi : <span class="font-mono tabular-nums font-bold">{{ number_format($totalParts) }}</span> Parts
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1 max-w-xl leading-relaxed">Database master suku cadang mold, kontrol kuantitas stok gudang, dan parameter lifecycle max shoot</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-2 sm:gap-2.5 w-full sm:w-auto justify-start sm:justify-end shrink-0 flex-nowrap overflow-x-auto pb-1 sm:pb-0">
                    <button type="button" @click="isUploading = false; showImportModal = true" class="h-9 px-3.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold inline-flex items-center justify-center gap-2 hover:border-slate-400 focus:ring-4 focus:ring-slate-100 transition-all cursor-pointer whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        <span>Upload Excel / CSV</span>
                    </button>

                    <form action="{{ route('master-parts.sync') }}" method="POST" class="m-0 p-0 flex shrink-0">
                        @csrf
                        <button type="submit" class="h-9 px-3.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-semibold inline-flex items-center justify-center gap-2 shadow-2xs focus:ring-4 focus:ring-amber-100 transition-all cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg> 
                            <span>Sync from Wings</span>
                        </button>
                    </form>
                    
                    <button @click="imagePreview = null; formData = { id: '', code: '', name: '', desc: '', stock: 0, min_stock: 2, max_shoot: 3000000, notes: '', mold_count: 0, total_slots: 0 }; showAddModal = true" class="h-9 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold inline-flex items-center justify-center gap-2 focus:ring-4 focus:ring-blue-100 transition-all cursor-pointer whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg> 
                        <span>Tambah Part</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="p-6 max-w-7xl mx-auto space-y-6">
            
            <!-- Alert Notifications -->
            @if (session('success'))
                <div class="bg-emerald-50 text-emerald-800 p-4 rounded-xl text-xs font-semibold border border-emerald-200 flex items-center shadow-2xs">
                    <svg class="w-5 h-5 mr-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-50 text-rose-800 p-4 rounded-xl text-xs border border-rose-200 shadow-2xs">
                    <div class="font-bold mb-1 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Terdapat kesalahan input:
                    </div>
                    <ul class="list-disc pl-9 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- KPI Metric Cards (Slate & Steel) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Card 1: Total Master Items -->
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs hover:border-slate-300 transition-colors">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Master Parts</p>
                        <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 font-mono tabular-nums tracking-tight">{{ number_format($totalParts) }}</h3>
                        <p class="text-xs text-slate-400 mt-1">Item katalog aktif</p>
                    </div>
                </div>

                <!-- Card 2: Total Stock Qty -->
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs hover:border-blue-300 transition-colors">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Kuantitas Stok</p>
                        <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-2xl sm:text-3xl font-black text-blue-600 font-mono tabular-nums tracking-tight">{{ number_format($totalStock) }}</h3>
                        <p class="text-xs text-slate-400 mt-1">Akumulasi seluruh part</p>
                    </div>
                </div>

                <!-- Card 3: Safe Stock (> Min.) -->
                <div class="bg-white rounded-xl border border-slate-200 p-5 hover:border-emerald-300 transition-colors">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Stok Aman (&gt; Min.)</p>
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-2xl sm:text-3xl font-black text-emerald-600 font-mono tabular-nums tracking-tight">{{ number_format($safeStock) }}</h3>
                        <p class="text-xs text-slate-400 mt-1">Di atas batas minimal kritis</p>
                    </div>
                </div>

                <!-- Card 4: Critical Stock (<= Min.) -->
                <div class="bg-white rounded-xl border border-slate-200 p-5 hover:border-rose-300 transition-colors">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Stok Kritis (&le; Min.)</p>
                        <div class="w-10 h-10 rounded-lg {{ $criticalStock > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                    </div>
                    <div class="mt-2">
                        <h3 class="text-2xl sm:text-3xl font-black {{ $criticalStock > 0 ? 'text-rose-600' : 'text-slate-900' }} font-mono tabular-nums tracking-tight">{{ number_format($criticalStock) }}</h3>
                        <p class="text-xs text-slate-400 mt-1">Perlu restock / cek batas min.</p>
                    </div>
                </div>
            </div>

            <!-- Table Container (Slate & Steel) -->
            <div class="bg-white shadow-2xs rounded-xl border border-slate-200 overflow-hidden">
                
                <!-- Quick Status Filter Pills Header -->
                <div class="px-5 pt-4 pb-3 border-b border-slate-200 bg-slate-50/60 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center space-x-1.5 overflow-x-auto py-0.5">
                        <a href="{{ route('master-parts.index', array_merge(request()->except(['stock_filter', 'page']), ['stock_filter' => 'all'])) }}" 
                           class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors inline-flex items-center gap-1.5 {{ ($stockFilter ?? 'all') === 'all' ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                            Semua Part
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono {{ ($stockFilter ?? 'all') === 'all' ? 'bg-slate-800 text-slate-200' : 'bg-slate-100 text-slate-600' }}">{{ number_format($totalParts) }}</span>
                        </a>
                        <a href="{{ route('master-parts.index', array_merge(request()->except(['stock_filter', 'page']), ['stock_filter' => 'safe'])) }}"
                           class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors inline-flex items-center gap-1.5 {{ ($stockFilter ?? '') === 'safe' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 border border-slate-200' }}">
                            Stok Aman (&gt; Min.)
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono {{ ($stockFilter ?? '') === 'safe' ? 'bg-emerald-700 text-emerald-100' : 'bg-emerald-50 text-emerald-700' }}">{{ number_format($safeStock) }}</span>
                        </a>
                        <a href="{{ route('master-parts.index', array_merge(request()->except(['stock_filter', 'page']), ['stock_filter' => 'critical'])) }}"
                           class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors inline-flex items-center gap-1.5 {{ ($stockFilter ?? '') === 'critical' ? 'bg-rose-600 text-white' : 'bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-700 border border-slate-200' }}">
                            Stok Kritis (&le; Min.)
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono {{ ($stockFilter ?? '') === 'critical' ? 'bg-rose-700 text-rose-100' : 'bg-rose-50 text-rose-700' }}">{{ number_format($criticalStock) }}</span>
                        </a>
                    </div>

                    @if($search || ($stockFilter && $stockFilter !== 'all'))
                        <a href="{{ route('master-parts.index') }}" class="px-2.5 py-1.5 text-xs font-bold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg transition-colors border border-rose-200 inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            Reset Filter
                        </a>
                    @endif
                </div>

                <!-- Table Controls & Search -->
                <div class="p-4 border-b border-slate-200 bg-white">
                    <form method="GET" action="{{ route('master-parts.index') }}" class="flex flex-col md:flex-row justify-between items-stretch md:items-center gap-3">
                        @if($stockFilter && $stockFilter !== 'all')
                            <input type="hidden" name="stock_filter" value="{{ $stockFilter }}">
                        @endif

                        <div class="flex items-center space-x-2">
                            <span class="text-xs font-bold uppercase text-slate-500">Show:</span>
                            <select name="per_page" class="border-slate-300 rounded-lg py-1.5 px-3 text-xs font-semibold focus:ring-blue-500 focus:border-blue-500 text-slate-700 bg-white shadow-2xs cursor-pointer" onchange="this.form.submit()">
                                <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                                <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                                <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                            </select>
                        </div>
                        
                        <!-- Search Box -->
                        <div class="relative w-full md:w-80">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input type="text" name="search" value="{{ $search }}" class="bg-white border border-slate-300 text-slate-900 text-xs rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full pl-9 pr-8 py-2 shadow-2xs transition" placeholder="Cari Item No. atau Deskripsi..." onkeydown="if(event.key === 'Enter') this.form.submit()">
                            @if($search)
                                <a href="{{ route('master-parts.index', array_merge(request()->except('search'))) }}" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- Table Content (Slate & Steel) -->
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left whitespace-nowrap">
                        <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200 w-14">No.</th>
                                <th scope="col" class="px-4 py-3.5 font-bold border-r border-slate-200">Item No. / Part Code</th>
                                <th scope="col" class="px-4 py-3.5 font-bold border-r border-slate-200">Description / Part Name</th>
                                <th scope="col" class="px-4 py-3.5 font-bold border-r border-slate-200">Digunakan di Mold</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Stok &amp; Min. Kritis</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-right border-r border-slate-200">Max Shoot</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center border-r border-slate-200">Foto</th>
                                <th scope="col" class="px-4 py-3.5 font-bold border-r border-slate-200">Notes</th>
                                <th scope="col" class="px-4 py-3.5 font-bold text-center min-w-[120px]">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($parts as $index => $part)
                                @php
                                    $minStock = (int) ($part->min_stock ?? 2);
                                    $isCritical = (int) $part->current_stock <= $minStock;
                                    $usage = $usagesByCode->get($part->part_code, [
                                        'mold_count' => 0,
                                        'total_slots' => 0,
                                        'molds' => [],
                                    ]);
                                    $moldsPayload = [
                                        'part_code' => $part->part_code,
                                        'name' => $part->name,
                                        'current_stock' => (int) $part->current_stock,
                                        'min_stock' => $minStock,
                                        'mold_count' => $usage['mold_count'],
                                        'total_slots' => $usage['total_slots'],
                                        'molds' => $usage['molds'],
                                    ];
                                    $partPayload = [
                                        'id' => $part->id,
                                        'part_code' => $part->part_code,
                                        'name' => $part->name,
                                        'description' => $part->description,
                                        'current_stock' => (int) $part->current_stock,
                                        'min_stock' => $minStock,
                                        'max_shoot' => (int) $part->max_shoot,
                                        'item_notes' => $part->item_notes,
                                        'image_path' => $part->image_path,
                                    ];
                                    $usageMeta = [
                                        'mold_count' => $usage['mold_count'],
                                        'total_slots' => $usage['total_slots'],
                                    ];
                                @endphp
                                <tr class="bg-white hover:bg-slate-50/80 transition-colors {{ $isCritical ? 'bg-rose-50/25' : '' }}">
                                    <!-- No. -->
                                    <td class="px-4 py-3 text-center text-slate-400 border-r border-slate-100 font-mono tabular-nums">
                                        {{ $parts->firstItem() + $index }}
                                    </td>

                                    <!-- Item No / Code -->
                                    <td class="px-4 py-3 border-r border-slate-100">
                                        <span class="font-mono font-bold text-slate-800 tracking-tight text-xs bg-slate-100 border border-slate-200 px-2 py-0.5 rounded inline-block">
                                            {{ $part->part_code }}
                                        </span>
                                    </td>

                                    <!-- Description / Name -->
                                    <td class="px-4 py-3 border-r border-slate-100">
                                        <div class="font-bold text-slate-900">{{ $part->name }}</div>
                                        @if($part->description && $part->description !== $part->name)
                                            <div class="text-[11px] text-slate-500 mt-0.5 truncate max-w-xs" title="{{ $part->description }}">{{ $part->description }}</div>
                                        @endif
                                    </td>

                                    <!-- Digunakan di Mold -->
                                    <td class="px-4 py-3 border-r border-slate-100">
                                        @if($usage['mold_count'] > 0)
                                            <button type="button"
                                                    @click="openMolds(@js($moldsPayload))"
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition cursor-pointer">
                                                <span class="font-mono tabular-nums">Dipakai di {{ $usage['mold_count'] }} Mold</span>
                                                <span class="text-[10px] font-normal text-blue-600">({{ $usage['total_slots'] }} titik)</span>
                                            </button>
                                            <div class="text-[10px] text-slate-500 mt-1 max-w-[210px] truncate"
                                                 title="{{ collect($usage['molds'])->pluck('name')->implode(', ') }}">
                                                {{ collect($usage['molds'])->pluck('name')->take(2)->implode(', ') }}@if($usage['mold_count'] > 2), +{{ $usage['mold_count'] - 2 }} mold lainnya @endif
                                            </div>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-500 border border-slate-200">
                                                Belum terpasang di mold
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Stok & Batas Min. Kritis -->
                                    <td class="px-4 py-3 text-center border-r border-slate-100">
                                        @if($isCritical)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold font-mono tabular-nums bg-rose-50 text-rose-700 border border-rose-200">
                                                {{ number_format($part->current_stock) }} pcs
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold font-mono tabular-nums bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                {{ number_format($part->current_stock) }} pcs
                                            </span>
                                        @endif
                                        <div class="text-[10px] text-slate-500 font-mono tabular-nums mt-1">
                                            Min. Kritis: <strong class="text-slate-700">{{ number_format($minStock) }}</strong>
                                        </div>
                                        @if($usage['mold_count'] > $minStock)
                                            <div class="text-[10px] text-amber-700 font-semibold mt-0.5">
                                                Saran min: &ge; {{ $usage['mold_count'] }}
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Max Shoot -->
                                    <td class="px-4 py-3 text-right border-r border-slate-100 font-mono font-bold text-slate-700 tabular-nums">
                                        {{ number_format($part->max_shoot) }}
                                    </td>

                                    <!-- Foto -->
                                    <td class="px-4 py-2.5 text-center border-r border-slate-100">
                                        @if($part->image_path)
                                            <div class="flex justify-center items-center">
                                                <img src="{{ asset('storage/'.$part->image_path) }}" alt="{{ $part->part_code }}" width="44" height="32" class="h-8 w-11 object-cover rounded border border-slate-200">
                                            </div>
                                        @else
                                            <span class="text-[10px] text-slate-400 italic">No image</span>
                                        @endif
                                    </td>

                                    <!-- Notes -->
                                    <td class="px-4 py-3 text-slate-500 border-r border-slate-100 text-xs truncate max-w-[180px]" title="{{ $part->item_notes }}">
                                        {{ $part->item_notes ?: '-' }}
                                    </td>

                                    <!-- Action -->
                                    <td class="px-4 py-3 text-center">
                                        <div class="flex justify-center items-center space-x-1.5">
                                            <button type="button" @click="openEdit(@js($partPayload), @js($usageMeta))" class="p-1.5 text-slate-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-colors border border-transparent hover:border-amber-200 cursor-pointer" title="Edit Part & Batas Min. Kritis">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            <button type="button" @click="openDelete(@js($partPayload))" class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors border border-transparent hover:border-rose-200 cursor-pointer" title="Hapus Part">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-14 text-center">
                                        <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                                            <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center text-slate-400 mb-3 border border-slate-200">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                            </div>
                                            <h4 class="text-sm font-bold text-slate-900">Tidak ada data Master Parts</h4>
                                            <p class="text-xs text-slate-500 mt-1 mb-3">
                                                @if($search || ($stockFilter && $stockFilter !== 'all'))
                                                    Tidak ditemukan part dengan kata kunci atau filter yang Anda tentukan.
                                                @else
                                                    Belum ada katalog spare part yang tersimpan di sistem.
                                                @endif
                                            </p>
                                            @if($search || ($stockFilter && $stockFilter !== 'all'))
                                                <a href="{{ route('master-parts.index') }}" class="px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition">
                                                    Reset Filter
                                                </a>
                                            @else
                                                <button type="button" @click="showImportModal = true" class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-xs transition">
                                                    Upload File Excel
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination footer -->
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-4">
                    <div>
                        Menampilkan <span class="font-bold text-slate-900 font-mono tabular-nums">{{ $parts->firstItem() ?? 0 }}</span> sampai <span class="font-bold text-slate-900 font-mono tabular-nums">{{ $parts->lastItem() ?? 0 }}</span> dari total <span class="font-bold text-slate-900 font-mono tabular-nums">{{ number_format($parts->total()) }}</span> parts
                    </div>
                    <div>
                        {{ $parts->appends(request()->query())->links('pagination::tailwind') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL 1: TAMBAH PART BARU                                -->
        <!-- ======================================================== -->
        <div x-show="showAddModal" 
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4" 
             style="display: none;"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" 
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             x-cloak>
            <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]" 
                 @click.away="showAddModal = false"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" 
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
                
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-gray-50">
                    <h3 class="text-gray-900 font-bold text-lg flex items-center">
                        <svg class="w-5 h-5 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah Master Part Baru
                    </h3>
                    <button @click="showAddModal = false" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 p-1.5 rounded-lg transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form action="{{ route('master-parts.store') }}" method="POST" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-6">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Item No. / Part Code <span class="text-red-500">*</span></label>
                            <input type="text" name="part_code" required placeholder="Contoh: AM01.0001.00" class="w-full font-mono border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition">
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Nama Part / Description <span class="text-red-500">*</span></label>
                            <input type="text" name="name" required placeholder="Contoh: Neeple 1/2''" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition">
                        </div>
                        
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Kuantitas Stok (Cumulative Qty) <span class="text-red-500">*</span></label>
                            <input type="number" name="current_stock" required min="0" value="0" class="w-full tabular-nums border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 transition">
                        </div>

                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Minimal Stok Kritis (Min. Stock) <span class="text-red-500">*</span></label>
                            <input type="number" name="min_stock" required min="0" value="2" class="w-full tabular-nums border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 transition">
                            <p class="mt-1 text-[11px] text-gray-500">Ambang batas stok kritis berdasarkan jumlah mold yang memakai part ini.</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Max Shoot <span class="text-red-500">*</span></label>
                            <input type="number" name="max_shoot" required min="0" value="3000000" class="w-full tabular-nums border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 transition">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Deskripsi Lengkap (Opsional)</label>
                            <input type="text" name="description" placeholder="Rincian spesifikasi..." class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition">
                        </div>
                        
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Item Notes / Keterangan (Opsional)</label>
                            <textarea name="item_notes" rows="2" placeholder="Catatan tambahan spare part..." class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition"></textarea>
                        </div>
                        
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Foto Part (Opsional)</label>
                            <div class="flex items-start space-x-4">
                                <div class="flex-1">
                                    <input type="file" name="image" id="fileUploadAdd" class="hidden" accept="image/*" @change="fileChosen">
                                    <div class="relative rounded-lg shadow-sm">
                                        <input type="text" readonly placeholder="Pilih foto part..." class="w-full border-gray-300 bg-gray-50 rounded-lg text-sm py-2 pl-3 pr-24 text-gray-500 focus:ring-0 cursor-not-allowed" :value="imagePreview ? 'Foto telah dipilih' : ''">
                                        <button type="button" onclick="document.getElementById('fileUploadAdd').click()" class="absolute inset-y-0 right-0 px-4 text-sm font-medium text-white bg-slate-700 rounded-r-lg hover:bg-slate-800 focus:ring-4 focus:ring-slate-300">
                                            Pilih File
                                        </button>
                                    </div>
                                    <p class="mt-1 text-[11px] text-gray-500">Maks. 2MB. Format: JPG, PNG, WEBP.</p>
                                </div>
                                <div x-show="imagePreview" style="display: none;" class="shrink-0">
                                    <img :src="imagePreview" class="h-16 w-20 object-cover rounded-lg border border-gray-200 shadow-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 pt-4 border-t border-gray-100 flex justify-end space-x-3">
                        <button type="button" @click="showAddModal = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 focus:ring-4 focus:ring-gray-100 transition shadow-sm">Batal</button>
                        <button type="submit" class="px-6 py-2.5 bg-blue-600 text-white rounded-lg text-sm font-bold flex items-center hover:bg-blue-700 focus:ring-4 focus:ring-blue-200 transition shadow-sm">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Simpan Part
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL 2: EDIT PART                                       -->
        <!-- ======================================================== -->
        <div x-show="showEditModal" 
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4" 
             style="display: none;"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" 
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             x-cloak>
            <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]" 
                 @click.away="showEditModal = false"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" 
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
                
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-gray-50">
                    <h3 class="text-gray-900 font-bold text-lg flex items-center">
                        <svg class="w-5 h-5 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        Edit Data Master Part
                    </h3>
                    <button @click="showEditModal = false" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 p-1.5 rounded-lg transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form :action="`/master-parts/${formData.id}`" method="POST" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-6">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Item No. / Part Code <span class="text-red-500">*</span></label>
                            <input type="text" name="part_code" x-model="formData.code" required class="w-full font-mono border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition">
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Nama Part / Description <span class="text-red-500">*</span></label>
                            <input type="text" name="name" x-model="formData.name" required class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition">
                        </div>
                        
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Kuantitas Stok (Cumulative Qty) <span class="text-red-500">*</span></label>
                            <input type="number" name="current_stock" x-model="formData.stock" required min="0" class="w-full tabular-nums border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 transition">
                        </div>

                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Minimal Stok Kritis (Min. Stock) <span class="text-red-500">*</span></label>
                            <input type="number" name="min_stock" x-model="formData.min_stock" required min="0" class="w-full tabular-nums border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 transition">
                            <template x-if="formData.mold_count > 0">
                                <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-blue-700 bg-blue-50 border border-blue-200 rounded-md px-2 py-1">
                                    <span>Dipakai di <strong x-text="formData.mold_count"></strong> mold (<span x-text="formData.total_slots"></span> titik)</span>
                                    <button type="button" @click="formData.min_stock = formData.mold_count" class="font-bold underline hover:text-blue-900 cursor-pointer shrink-0">
                                        Set Min. = <span x-text="formData.mold_count"></span>
                                    </button>
                                </div>
                            </template>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Max Shoot <span class="text-red-500">*</span></label>
                            <input type="number" name="max_shoot" x-model="formData.max_shoot" required min="0" class="w-full tabular-nums border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 transition">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Deskripsi Lengkap</label>
                            <input type="text" name="description" x-model="formData.desc" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition">
                        </div>
                        
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Item Notes / Keterangan</label>
                            <textarea name="item_notes" x-model="formData.notes" rows="2" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition"></textarea>
                        </div>
                        
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Update Foto Part</label>
                            <div class="flex items-start space-x-4">
                                <div class="flex-1">
                                    <input type="file" name="image" id="fileUploadEdit" class="hidden" accept="image/*" @change="fileChosen">
                                    <div class="relative rounded-lg shadow-sm">
                                        <input type="text" readonly placeholder="Pilih foto baru..." class="w-full border-gray-300 bg-gray-50 rounded-lg text-sm py-2 pl-3 pr-24 text-gray-500 focus:ring-0 cursor-not-allowed" :value="imagePreview ? 'Foto baru siap diupload' : ''">
                                        <button type="button" onclick="document.getElementById('fileUploadEdit').click()" class="absolute inset-y-0 right-0 px-4 text-sm font-medium text-white bg-slate-700 rounded-r-lg hover:bg-slate-800 focus:ring-4 focus:ring-slate-300">
                                            Pilih File
                                        </button>
                                    </div>
                                    <p class="mt-1 text-[11px] text-gray-500">Abaikan jika tidak ingin mengganti foto part saat ini.</p>
                                </div>
                                <div x-show="imagePreview" style="display: none;" class="shrink-0">
                                    <img :src="imagePreview" class="h-16 w-20 object-cover rounded-lg border border-gray-200 shadow-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 pt-4 border-t border-gray-100 flex justify-end space-x-3">
                        <button type="button" @click="showEditModal = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 focus:ring-4 focus:ring-gray-100 transition shadow-sm">Batal</button>
                        <button type="submit" class="px-6 py-2.5 bg-blue-600 text-white rounded-lg text-sm font-bold flex items-center hover:bg-blue-700 focus:ring-4 focus:ring-blue-200 transition shadow-sm">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL 3: HAPUS PART                                      -->
        <!-- ======================================================== -->
        <div x-show="showDeleteModal" 
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4" 
             style="display: none;"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" 
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             x-cloak>
            <div class="bg-white rounded-xl shadow-xl w-full max-w-sm overflow-hidden transform transition-all" 
                 @click.away="showDeleteModal = false">
                
                <div class="p-6 text-center">
                    <div class="mx-auto flex items-center justify-center w-14 h-14 rounded-full bg-red-100 mb-4">
                        <svg class="text-red-600 w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1.5">Hapus Master Part?</h3>
                    <p class="mb-5 text-sm text-gray-500">
                        Anda yakin ingin menghapus part <span class="font-mono font-bold text-gray-900" x-text="formData.code"></span> (<span x-text="formData.name"></span>)? Data yang telah dihapus tidak dapat dipulihkan.
                    </p>
                    
                    <div class="flex justify-center space-x-3">
                        <button type="button" @click="showDeleteModal = false" class="text-gray-700 bg-white hover:bg-gray-50 border border-gray-300 rounded-lg text-sm font-medium px-4 py-2 focus:ring-4 focus:ring-gray-100 transition shadow-sm">Batal</button>
                        <form :action="`/master-parts/${formData.id}`" method="POST" class="inline-flex">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-white bg-red-600 hover:bg-red-700 rounded-lg text-sm font-bold px-4 py-2 focus:ring-4 focus:ring-red-200 transition shadow-sm">
                                Ya, Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL 4: UPLOAD EXCEL / CSV DATA                         -->
        <!-- ======================================================== -->
        <div x-show="showImportModal"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
             style="display: none;"
             x-cloak>
            <div class="bg-white rounded-xl shadow-lg w-full max-w-lg overflow-hidden border border-gray-200"
                 @click.away="if(!isUploading) showImportModal = false">

                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-slate-50">
                    <div>
                        <h3 class="text-gray-900 font-bold text-base">Upload Data Master Parts (Excel / CSV)</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Mendukung template standar maupun format Excel Stock Spare Part (Master)</p>
                    </div>
                    <button type="button" @click="if(!isUploading) showImportModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 p-1.5 rounded-lg transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form action="{{ route('master-parts.import-excel') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4" @submit="isUploading = true">
                    @csrf

                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3.5 text-xs text-blue-900 space-y-2">
                        <div class="font-bold">Format Kolom yang Didukung:</div>
                        <p class="leading-relaxed">
                            Kolom wajib: <strong>Item No. / Part Code</strong>. Kolom opsional: <em>Nama Part, Description, Cumulative Qty (Stok), Min. Stock (Batas Kritis), Max Shoot, Notes</em>. Jika Item No. sudah ada, stok &amp; data akan diperbarui otomatis.
                        </p>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <a href="{{ route('master-parts.template', ['format' => 'xlsx']) }}" class="px-2.5 py-1.5 bg-white hover:bg-blue-100 text-blue-700 border border-blue-300 rounded-md font-semibold inline-flex items-center gap-1 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Template Excel (.xlsx)
                            </a>
                            <a href="{{ route('master-parts.template', ['format' => 'csv']) }}" class="px-2.5 py-1.5 bg-white hover:bg-blue-100 text-blue-700 border border-blue-300 rounded-md font-semibold inline-flex items-center gap-1 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Template CSV (.csv)
                            </a>
                        </div>
                    </div>

                    <div>
                        <label for="excel_file" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">Pilih Berkas (.xlsx, .xls, .csv) <span class="text-red-500">*</span></label>
                        <div class="border-2 border-dashed border-gray-300 rounded-xl p-5 text-center hover:border-blue-400 transition bg-gray-50">
                            <input type="file" name="excel_file" id="excel_file" required accept=".xlsx,.xls,.csv" class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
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

        <!-- ======================================================== -->
        <!-- MODAL 5: DAFTAR MOLD PENGGUNA PART                       -->
        <!-- ======================================================== -->
        <div x-show="showMoldsModal"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
             style="display: none;"
             x-cloak>
            <div class="bg-white rounded-xl shadow-lg w-full max-w-3xl overflow-hidden flex flex-col max-h-[85vh] border border-gray-200"
                 @click.away="showMoldsModal = false">
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-slate-50">
                    <div>
                        <h3 class="text-gray-900 font-bold text-base">Daftar Mold yang Menggunakan Part Ini</h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            <span class="font-mono font-bold text-slate-800" x-text="moldsModalData.part_code"></span>
                            (<span x-text="moldsModalData.name"></span>)
                        </p>
                    </div>
                    <button type="button" @click="showMoldsModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div class="px-6 py-3 bg-blue-50/70 border-b border-blue-200 flex flex-wrap items-center justify-between gap-2 text-xs text-blue-900">
                    <div>
                        Digunakan di <strong class="font-mono tabular-nums" x-text="moldsModalData.mold_count"></strong> mold
                        (<strong class="font-mono tabular-nums" x-text="moldsModalData.total_slots"></strong> titik terpasang)
                    </div>
                    <div class="font-mono tabular-nums">
                        Stok saat ini: <strong x-text="moldsModalData.current_stock + ' pcs'"></strong>
                        | Min. Kritis: <strong x-text="moldsModalData.min_stock + ' pcs'"></strong>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto">
                    <template x-if="moldsModalData.molds && moldsModalData.molds.length > 0">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200 sticky top-0">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Kode Mold</th>
                                    <th class="px-4 py-3 font-bold">Nama Mold</th>
                                    <th class="px-4 py-3 font-bold text-center">Status</th>
                                    <th class="px-4 py-3 font-bold">Kategori</th>
                                    <th class="px-4 py-3 font-bold text-center">Jumlah Titik</th>
                                    <th class="px-4 py-3 font-bold text-center">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="mold in moldsModalData.molds" :key="mold.dieset_id">
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5 font-mono font-bold text-slate-800" x-text="mold.kode_mold"></td>
                                        <td class="px-4 py-2.5">
                                            <div class="font-semibold text-slate-900" x-text="mold.name"></div>
                                            <div class="text-[10px] text-slate-500" x-text="mold.ownership"></div>
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                                  :class="mold.status === 'Active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                                                  x-text="mold.status">
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-slate-600" x-text="mold.category"></td>
                                        <td class="px-4 py-2.5 text-center font-mono tabular-nums text-slate-800">
                                            <span x-text="mold.qty_in_mold + ' titik'"></span>
                                            <template x-if="mold.cavities && mold.cavities.length > 0">
                                                <span class="block text-[10px] text-slate-500" x-text="'Cavity: ' + mold.cavities.join(', ')"></span>
                                            </template>
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            <a :href="`/master-diesets/${mold.dieset_id}`" class="px-2.5 py-1 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-md font-semibold transition">
                                                Buka Mold
                                            </a>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </template>
                    <template x-if="!moldsModalData.molds || moldsModalData.molds.length === 0">
                        <div class="p-8 text-center text-xs text-slate-500">
                            Part ini belum dipasangkan pada mold mana pun.
                        </div>
                    </template>
                </div>

                <div class="px-6 py-3.5 border-t border-gray-200 bg-gray-50 flex items-center justify-end">
                    <button type="button" @click="showMoldsModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>