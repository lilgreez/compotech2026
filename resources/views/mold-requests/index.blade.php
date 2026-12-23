<x-app-layout>
    <x-slot name="title">DAS - SPK Mold Baru</x-slot>

    <div x-data="{
        showCreateModal: false,
        showProgressModal: false,
        spkNumber: 'SPK-{{ date('Ym') }}-{{ str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT) }}',
        progressForm: {
            id: '',
            spk_number: '',
            mold_name: '',
            vendor_name: '',
            pic_name: '',
            total_progress: 0,
            status: 'In Progress',
            last_progress_note: ''
        },
        openProgressModal(spk) {
            this.progressForm = {
                id: spk.id,
                spk_number: spk.spk_number || '',
                mold_name: spk.mold_name || '',
                vendor_name: spk.vendor_name || '',
                pic_name: spk.pic_name || '',
                total_progress: Number(spk.total_progress ?? 0),
                status: spk.status || 'In Progress',
                last_progress_note: spk.last_progress_note || ''
            };
            this.showProgressModal = true;
        },
        setQuickProgress(val) {
            this.progressForm.total_progress = val;
            if (val >= 100) {
                this.progressForm.status = 'Completed';
            } else if (val > 0 && this.progressForm.status !== 'Cancelled') {
                this.progressForm.status = 'In Progress';
            }
        }
    }" @keydown.escape.window="showCreateModal = false; showProgressModal = false">
        <!-- Page Header -->
        <div class="px-6 py-5 bg-white border-b border-gray-200 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div class="flex items-center space-x-3.5">
                <div class="p-2.5 bg-slate-900 rounded-lg text-white flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="font-bold text-xl text-gray-900 leading-tight">SPK Mold Baru & Progress Tracking</h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                            Update Progress oleh Moldshop / IFU
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Pembuatan mold baru dilakukan di vendor eksternal, sedangkan progress pembuatan dipantau dan diperbarui langsung oleh pihak IFU / Moldshop.</p>
                </div>
            </div>

            @if($canCreateSpk)
                <div class="flex items-center gap-2.5 w-full md:w-auto">
                    <button type="button" @click="showCreateModal = true" class="w-full sm:w-auto px-4 py-2.5 bg-blue-600 text-white rounded-lg text-sm font-semibold flex items-center justify-center hover:bg-blue-700 focus:ring-4 focus:ring-blue-100 transition cursor-pointer">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Terbitkan SPK Baru
                    </button>
                </div>
            @endif
        </div>

        <div class="p-6 max-w-7xl mx-auto space-y-6">

            <!-- Alert Notifications -->
            @if (session('success'))
                <div class="bg-emerald-50 text-emerald-800 p-4 rounded-xl text-sm font-medium border border-emerald-200 flex items-center">
                    <svg class="w-5 h-5 mr-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-50 text-rose-800 p-4 rounded-xl text-xs border border-rose-200">
                    <div class="font-bold mb-1">Terdapat kesalahan input:</div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- KPI Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total SPK Terbit</p>
                            <h3 class="text-2xl font-bold text-gray-900 mt-1.5 font-mono tabular-nums">{{ number_format($totalSpk) }}</h3>
                            <p class="text-xs text-gray-500 mt-1">Akumulasi permintaan mold baru</p>
                        </div>
                        <div class="p-3 bg-slate-100 rounded-lg text-slate-700">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Sedang Dikerjakan</p>
                            <h3 class="text-2xl font-bold text-blue-600 mt-1.5 font-mono tabular-nums">{{ number_format($inProgressSpk) }}</h3>
                            <p class="text-xs text-blue-700 mt-1">Dalam proses fabrikasi vendor</p>
                        </div>
                        <div class="p-3 bg-blue-50 rounded-lg text-blue-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">SPK Selesai</p>
                            <h3 class="text-2xl font-bold text-emerald-600 mt-1.5 font-mono tabular-nums">{{ number_format($completedSpk) }}</h3>
                            <p class="text-xs text-emerald-700 mt-1">100% rampung & lulus trial</p>
                        </div>
                        <div class="p-3 bg-emerald-50 rounded-lg text-emerald-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Rata-rata Progress</p>
                            <h3 class="text-2xl font-bold text-slate-800 mt-1.5 font-mono tabular-nums">{{ $avgProgress }}%</h3>
                            <p class="text-xs text-gray-500 mt-1">Tingkat penyelesaian kumulatif</p>
                        </div>
                        <div class="p-3 bg-slate-100 rounded-lg text-slate-700">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table Container -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">

                <!-- Quick Status Filter Tabs -->
                <div class="border-b border-gray-200 bg-gray-50/70 px-5 pt-3 flex flex-wrap items-center gap-2">
                    <a href="{{ route('mold-requests.index', array_merge(request()->query(), ['status' => 'all', 'page' => 1])) }}"
                       class="px-3.5 py-2 text-xs font-bold transition border-b-2 flex items-center gap-2 {{ ($statusFilter ?? 'all') == 'all' ? 'border-blue-600 text-blue-600 bg-white rounded-t-lg' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-t-lg' }}">
                        <span>Semua SPK</span>
                        <span class="px-1.5 py-0.5 rounded text-[11px] font-mono tabular-nums {{ ($statusFilter ?? 'all') == 'all' ? 'bg-blue-100 text-blue-700' : 'bg-gray-200 text-gray-700' }}">
                            {{ $totalSpk }}
                        </span>
                    </a>

                    <a href="{{ route('mold-requests.index', array_merge(request()->query(), ['status' => 'In Progress', 'page' => 1])) }}"
                       class="px-3.5 py-2 text-xs font-bold transition border-b-2 flex items-center gap-2 {{ ($statusFilter ?? '') == 'In Progress' ? 'border-blue-600 text-blue-600 bg-white rounded-t-lg' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-t-lg' }}">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <span>In Progress</span>
                        <span class="px-1.5 py-0.5 rounded text-[11px] font-mono tabular-nums {{ ($statusFilter ?? '') == 'In Progress' ? 'bg-blue-100 text-blue-700' : 'bg-gray-200 text-gray-700' }}">
                            {{ $inProgressSpk }}
                        </span>
                    </a>

                    <a href="{{ route('mold-requests.index', array_merge(request()->query(), ['status' => 'Completed', 'page' => 1])) }}"
                       class="px-3.5 py-2 text-xs font-bold transition border-b-2 flex items-center gap-2 {{ ($statusFilter ?? '') == 'Completed' ? 'border-emerald-600 text-emerald-700 bg-white rounded-t-lg' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-t-lg' }}">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Selesai</span>
                        <span class="px-1.5 py-0.5 rounded text-[11px] font-mono tabular-nums {{ ($statusFilter ?? '') == 'Completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' }}">
                            {{ $completedSpk }}
                        </span>
                    </a>

                    <a href="{{ route('mold-requests.index', array_merge(request()->query(), ['status' => 'Draft', 'page' => 1])) }}"
                       class="px-3.5 py-2 text-xs font-bold transition border-b-2 flex items-center gap-2 {{ ($statusFilter ?? '') == 'Draft' ? 'border-slate-600 text-slate-800 bg-white rounded-t-lg' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-t-lg' }}">
                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                        <span>Draft</span>
                        <span class="px-1.5 py-0.5 rounded text-[11px] font-mono tabular-nums {{ ($statusFilter ?? '') == 'Draft' ? 'bg-slate-200 text-slate-800' : 'bg-gray-200 text-gray-700' }}">
                            {{ $draftSpk }}
                        </span>
                    </a>
                </div>

                <!-- Secondary Filter Bar -->
                <div class="p-4 border-b border-gray-200 bg-white flex flex-col md:flex-row justify-between items-stretch md:items-center gap-3">
                    <form method="GET" action="{{ route('mold-requests.index') }}" class="w-full flex flex-col md:flex-row justify-between items-stretch md:items-center gap-3">
                        <input type="hidden" name="status" value="{{ $statusFilter }}">

                        <div class="flex flex-wrap items-center gap-2.5">
                            <div class="flex items-center space-x-1.5">
                                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Tampil:</span>
                                <select name="per_page" class="border-gray-300 rounded-lg py-1.5 px-2.5 text-xs focus:ring-blue-500 focus:border-blue-500 text-gray-700 bg-white cursor-pointer font-medium tabular-nums" onchange="this.form.submit()">
                                    <option value="10" {{ ($perPage ?? 10) == 10 ? 'selected' : '' }}>10</option>
                                    <option value="25" {{ ($perPage ?? 10) == 25 ? 'selected' : '' }}>25</option>
                                    <option value="50" {{ ($perPage ?? 10) == 50 ? 'selected' : '' }}>50</option>
                                    <option value="100" {{ ($perPage ?? 10) == 100 ? 'selected' : '' }}>100</option>
                                </select>
                            </div>

                            @if(($statusFilter ?? 'all') !== 'all' || !empty($search))
                                <a href="{{ route('mold-requests.index') }}" class="px-2.5 py-1.5 text-xs text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg font-semibold inline-flex items-center gap-1 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    Reset Filter
                                </a>
                            @endif
                        </div>

                        <div class="relative w-full md:w-80">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input type="text" name="search" value="{{ $search }}" class="bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg focus:ring-blue-500 focus:border-blue-500 focus:bg-white block w-full pl-9 pr-8 py-2 transition placeholder:text-gray-400 font-medium" placeholder="Cari No. SPK, Mold, Vendor, PIC..." onkeydown="if(event.key === 'Enter') this.form.submit()">
                            @if($search)
                                <a href="{{ route('mold-requests.index', ['status' => $statusFilter]) }}" class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- Table Content -->
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left whitespace-nowrap">
                        <thead class="text-[11px] text-gray-500 uppercase tracking-wider bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th scope="col" class="px-4 py-3.5 font-semibold text-center border-r border-gray-200 w-12">No.</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold border-r border-gray-200">No. SPK</th>
                                <th scope="col" class="px-5 py-3.5 font-semibold border-r border-gray-200">Nama Mold, Ownership & Vendor</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold border-r border-gray-200">PIC & Update IFU</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold border-r border-gray-200">Timeline Target</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold border-r border-gray-200 w-44">Progress</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold text-center border-r border-gray-200">Status</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($moldRequests as $index => $spk)
                                @php
                                    $progressPayload = [
                                        'id' => $spk->id,
                                        'spk_number' => $spk->spk_number,
                                        'mold_name' => $spk->mold_name,
                                        'vendor_name' => $spk->vendor_name ?? '',
                                        'pic_name' => $spk->pic_name ?? '',
                                        'total_progress' => (int) $spk->total_progress,
                                        'status' => $spk->status,
                                        'last_progress_note' => $spk->last_progress_note ?? '',
                                    ];
                                @endphp
                                <tr class="bg-white hover:bg-slate-50 transition-colors">
                                    <td class="px-4 py-3 text-center text-gray-500 border-r border-gray-100 font-mono tabular-nums text-xs">
                                        {{ $moldRequests->firstItem() + $index }}
                                    </td>

                                    <td class="px-4 py-3 border-r border-gray-100 font-mono font-bold text-xs">
                                        <a href="{{ route('mold-requests.show', $spk->id) }}" class="text-blue-600 hover:text-blue-800 hover:underline">
                                            {{ $spk->spk_number }}
                                        </a>
                                        <span class="text-[10px] text-gray-400 font-normal block mt-0.5">
                                            ID: #{{ $spk->id }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-3 border-r border-gray-100">
                                        <div class="font-bold text-gray-900 text-xs">{{ $spk->mold_name }}</div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                            <span class="px-1.5 py-0.5 bg-slate-100 text-slate-700 rounded font-semibold text-[10px] uppercase border border-slate-200">
                                                {{ $spk->customer }}
                                            </span>
                                            <span class="px-1.5 py-0.5 bg-blue-50 text-blue-700 rounded font-semibold text-[10px] border border-blue-200">
                                                Vendor: {{ $spk->vendor_name ?: 'Belum diisi' }}
                                            </span>
                                        </div>
                                        @if($spk->last_progress_note)
                                            <div class="text-[11px] text-gray-500 truncate max-w-xs mt-1" title="{{ $spk->last_progress_note }}">
                                                Catatan: {{ Str::limit($spk->last_progress_note, 45) }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 border-r border-gray-100 text-xs">
                                        <div class="font-semibold text-gray-800 truncate max-w-[160px]">
                                            {{ $spk->pic_name ?: 'PIC belum ditentukan' }}
                                        </div>
                                        @if($spk->lastUpdater)
                                            <div class="text-[10px] text-gray-500 mt-0.5">
                                                Update: <span class="font-medium text-gray-700">{{ $spk->lastUpdater->name }}</span>
                                                @if($spk->progress_updated_at)
                                                    <span class="block font-mono tabular-nums text-gray-400">{{ $spk->progress_updated_at->format('d M Y, H:i') }}</span>
                                                @endif
                                            </div>
                                        @else
                                            <div class="text-[10px] text-gray-400 mt-0.5">Belum ada update progress</div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 border-r border-gray-100 text-xs">
                                        <div class="font-medium text-gray-800 font-mono tabular-nums">
                                            Target: {{ $spk->target_date ? $spk->target_date->format('d M Y') : '-' }}
                                        </div>
                                        <div class="text-[10px] text-gray-400 font-mono tabular-nums mt-0.5">
                                            Mulai: {{ $spk->start_date ? $spk->start_date->format('d M Y') : '-' }}
                                        </div>
                                    </td>

                                    <td class="px-4 py-3 border-r border-gray-100">
                                        <div class="flex items-center space-x-2">
                                            <div class="flex-1 bg-gray-200 rounded-full h-2 overflow-hidden">
                                                <div class="h-2 rounded-full transition-all duration-200 {{ $spk->total_progress >= 100 ? 'bg-emerald-600' : ($spk->total_progress >= 50 ? 'bg-blue-600' : 'bg-amber-500') }}"
                                                     style="width: {{ $spk->total_progress }}%"></div>
                                            </div>
                                            <span class="text-xs font-mono font-bold text-gray-800 tabular-nums w-9 text-right">{{ $spk->total_progress }}%</span>
                                        </div>
                                    </td>

                                    <td class="px-4 py-3 text-center border-r border-gray-100">
                                        @if($spk->status === 'Completed')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Selesai
                                            </span>
                                        @elseif($spk->status === 'In Progress')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                In Progress
                                            </span>
                                        @elseif($spk->status === 'Cancelled')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                Dibatalkan
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                                                {{ $spk->status }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-center">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if($canUpdateProgress)
                                                <button type="button"
                                                        @click="openProgressModal(@js($progressPayload))"
                                                        class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold inline-flex items-center gap-1 transition cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                    Update Progress
                                                </button>
                                            @endif
                                            <a href="{{ route('mold-requests.show', $spk->id) }}" class="px-2.5 py-1.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 rounded-lg text-xs font-semibold inline-flex items-center gap-1 transition">
                                                Tracker
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-16 text-center text-gray-500">
                                        <div class="flex flex-col items-center justify-center max-w-md mx-auto">
                                            <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500 mb-3 border border-slate-200">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                            </div>
                                            <h4 class="font-bold text-gray-900 text-base">Belum Ada Data SPK Pembuatan Mold</h4>
                                            <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                                                Terbitkan SPK untuk mencatat pembuatan mold baru di vendor eksternal dan memperbarui progress dari pihak Moldshop / IFU secara berkala.
                                            </p>
                                            @if($canCreateSpk)
                                                <button type="button" @click="showCreateModal = true" class="mt-4 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                                    Terbitkan SPK Baru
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
                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50/70 flex flex-col sm:flex-row items-center justify-between text-xs text-gray-500 gap-4">
                    <div>
                        Menampilkan <span class="font-bold text-gray-900 font-mono tabular-nums">{{ $moldRequests->firstItem() ?? 0 }}</span> sampai <span class="font-bold text-gray-900 font-mono tabular-nums">{{ $moldRequests->lastItem() ?? 0 }}</span> dari total <span class="font-bold text-gray-900 font-mono tabular-nums">{{ number_format($moldRequests->total()) }}</span> dokumen SPK
                    </div>
                    <div>
                        {{ $moldRequests->links('pagination::tailwind') }}
                    </div>
                </div>
            </div>
        </div>

        @if($canCreateSpk)
            <!-- MODAL: TERBITKAN SPK BARU -->
            <div x-show="showCreateModal"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
                 style="display: none;"
                 x-cloak>
                <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh] border border-gray-200"
                     @click.away="showCreateModal = false">

                    <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <div>
                            <h3 class="text-gray-900 font-bold text-base">Penerbitan SPK Pembuatan Mold Baru</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Pembuatan dilakukan di vendor eksternal, monitoring progress diperbarui oleh tim IFU / Moldshop</p>
                        </div>
                        <button type="button" @click="showCreateModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form action="{{ route('mold-requests.store') }}" method="POST" class="flex-1 overflow-y-auto p-6 space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Nomor SPK <span class="text-red-500">*</span></label>
                                <input type="text" name="spk_number" required x-model="spkNumber" placeholder="Contoh: SPK-2026-0001" class="w-full font-mono font-bold border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Nama Mold / Part Mold <span class="text-red-500">*</span></label>
                                <input type="text" name="mold_name" required placeholder="Contoh: MOLD CRANKCASE LH K56" class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Ownership (Pemilik Mold) <span class="text-red-500">*</span></label>
                                <input type="text" name="customer" required placeholder="Contoh: PT. Ina Forma Ultima / Customer" class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Vendor / Maker Mold Eksternal</label>
                                <input type="text" name="vendor_name" placeholder="Nama vendor/workshop pembuat mold..." class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">PIC Monitoring IFU / Moldshop</label>
                                <input type="text" name="pic_name" placeholder="Nama PIC IFU yang memantau progress vendor..." class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Tanggal Mulai <span class="text-red-500">*</span></label>
                                <input type="date" name="start_date" required value="{{ date('Y-m-d') }}" class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Target Selesai (Delivery) <span class="text-red-500">*</span></label>
                                <input type="date" name="target_date" required value="{{ date('Y-m-d', strtotime('+30 days')) }}" class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Catatan Spesifikasi Tambahan</label>
                            <textarea name="notes" rows="2" placeholder="Catatan material baja (SKD61), jumlah cavity, atau standar toleransi khusus..." class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500"></textarea>
                        </div>

                        <div class="bg-blue-50 border border-blue-200 rounded-xl p-3.5 text-xs text-blue-900 leading-relaxed">
                            <span class="font-bold block mb-1">5 Tahapan Monitoring Fabrikasi (Otomatis Terbentuk):</span>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 mt-1.5 text-center font-semibold text-[11px]">
                                <div class="bg-white p-1.5 rounded border border-blue-200">1. Desain (20%)</div>
                                <div class="bg-white p-1.5 rounded border border-blue-200">2. Machining (30%)</div>
                                <div class="bg-white p-1.5 rounded border border-blue-200">3. Assembly (20%)</div>
                                <div class="bg-white p-1.5 rounded border border-blue-200">4. Trial (15%)</div>
                                <div class="bg-white p-1.5 rounded border border-blue-200">5. Finishing (15%)</div>
                            </div>
                        </div>

                        <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                            <button type="button" @click="showCreateModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-lg text-xs font-bold flex items-center hover:bg-blue-700 transition gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                Terbitkan Dokumen SPK
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if($canUpdateProgress)
            <!-- MODAL: UPDATE PROGRESS MOLDSHOP / IFU -->
            <div x-show="showProgressModal"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
                 style="display: none;"
                 x-cloak>
                <div class="bg-white rounded-xl shadow-lg w-full max-w-lg overflow-hidden border border-gray-200"
                     @click.away="showProgressModal = false">

                    <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <div>
                            <h3 class="text-gray-900 font-bold text-base">Update Progress Pembuatan Mold (IFU)</h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                <span class="font-mono font-bold text-blue-700" x-text="progressForm.spk_number"></span>
                                (<span x-text="progressForm.mold_name"></span>)
                            </p>
                        </div>
                        <button type="button" @click="showProgressModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form :action="'{{ url('/mold-requests') }}/' + progressForm.id + '/progress'" method="POST" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 text-xs text-slate-700">
                            Pembuatan mold dikerjakan oleh vendor eksternal. Gunakan formulir ini untuk mencatat perkembangan terbaru yang diterima pihak IFU / Moldshop.
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">Persentase Progress (%) <span class="text-red-500">*</span></label>
                                <span class="font-mono font-bold text-sm text-blue-700 tabular-nums" x-text="progressForm.total_progress + '%'"></span>
                            </div>
                            <div class="flex items-center gap-3">
                                <input type="range" min="0" max="100" step="5" x-model.number="progressForm.total_progress"
                                       @input="if(progressForm.total_progress >= 100) progressForm.status = 'Completed'; else if(progressForm.total_progress > 0 && progressForm.status === 'Draft') progressForm.status = 'In Progress';"
                                       class="flex-1 accent-blue-600 cursor-pointer">
                                <input type="number" name="total_progress" min="0" max="100" required x-model.number="progressForm.total_progress"
                                       class="w-20 border-gray-300 rounded-lg text-xs py-1.5 px-2.5 text-right font-mono font-bold tabular-nums focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                <template x-for="preset in [0, 25, 50, 75, 100]" :key="preset">
                                    <button type="button" @click="setQuickProgress(preset)"
                                            class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold border transition cursor-pointer"
                                            :class="Number(progressForm.total_progress) === preset ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-50'"
                                            x-text="preset + '%'">
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Status SPK <span class="text-red-500">*</span></label>
                                <select name="status" x-model="progressForm.status" required class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 bg-white focus:ring-blue-500 focus:border-blue-500 font-medium">
                                    <option value="Draft">Draft</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Completed">Completed (Selesai)</option>
                                    <option value="Cancelled">Cancelled (Dibatalkan)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Vendor / Maker Eksternal</label>
                                <input type="text" name="vendor_name" x-model="progressForm.vendor_name" placeholder="Nama vendor pembuat mold..." class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">PIC Monitoring IFU</label>
                            <input type="text" name="pic_name" x-model="progressForm.pic_name" placeholder="Nama PIC monitoring dari IFU..." class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Catatan Update Progress (Dari Vendor / IFU)</label>
                            <textarea name="last_progress_note" rows="3" x-model="progressForm.last_progress_note" placeholder="Contoh: Core & cavity selesai CNC machining di vendor, jadwal trial T1 minggu depan..." class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500"></textarea>
                        </div>

                        <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                            <button type="button" @click="showProgressModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-lg text-xs font-bold hover:bg-blue-700 transition inline-flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                Simpan Progress
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
