<x-app-layout>
    <x-slot name="title">DAS - Dashboard</x-slot>

    <div
        x-data="criticalStockReminder({
            userId: {{ (int) auth()->id() }},
            justLoggedIn: @js($justLoggedIn),
            initial: @js($criticalStockPayload),
            endpoints: {
                fetch: @js(route('dashboard.critical-alerts')),
                reviseBase: @js(url('/dashboard/critical-stock-alerts')),
                orderAll: @js(route('dashboard.critical-alerts.order-all')),
                partsStock: @js(route('parts-stock.index', ['tab' => 'low'])),
                partOrders: @js(route('part-orders.index')),
                moldStatusBase: @js(url('/mold-status'))
            },
            csrfToken: @js(csrf_token())
        })"
        x-init="init()"
        @keydown.escape.window="if (showEmailPreviewModal) { showEmailPreviewModal = false } else if (isOpen) { closeModal() }"
    >

    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Operational Header Card (Aligned with KPI Grid) -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                <!-- Title & Session Meta -->
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-gray-900 tracking-tight">Ringkasan Operasional Pabrik</h1>
                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-gray-500">
                        <span class="inline-flex items-center gap-1.5 font-medium text-gray-700 whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            <span>{{ auth()->user()->name }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-semibold">{{ auth()->user()->role_name }}</span>
                        </span>
                        <span class="hidden sm:inline text-gray-300" aria-hidden="true">|</span>
                        <span class="inline-flex items-center gap-1.5 text-gray-500 whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span id="realtimeClock" class="tabular-nums">Memuat waktu...</span>
                        </span>
                    </div>
                </div>

                <!-- Action Toolbar (Single-row aligned on desktop) -->
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                    <button
                        type="button"
                        x-show="unhandledCount > 0"
                        x-cloak
                        style="display: none;"
                        @click="openModalManual()"
                        class="h-9 px-3 bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center gap-2 whitespace-nowrap shrink-0"
                    >
                        <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <span>Stok Kritis</span>
                        <span class="px-1.5 py-0.5 rounded bg-red-600 text-white text-[11px] font-bold leading-none tabular-nums" x-text="unhandledCount"></span>
                    </button>
                    <a href="{{ route('repair-tickets.index') }}" class="h-9 px-3.5 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                        <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        <span>Tiket Perbaikan</span>
                    </a>
                    <a href="{{ route('dieset-status.export') }}" class="h-9 px-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <span>Export Status Mold</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Persistent Critical Stock & Procurement Status Notification Banner -->
        <div
            x-show="lowStockTotal > 0"
            x-cloak
            style="display: none;"
            class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden"
        >
            <!-- Top Row: Title, Summary & Action Toolbar -->
            <div class="px-6 py-4 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-10 h-10 bg-red-50 text-red-600 border border-red-200 rounded-lg flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-gray-900 tracking-tight">
                                Notifikasi Stok Spare Part Kritis
                            </h2>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-red-50 text-red-700 border border-red-200 text-[11px] font-bold font-mono tabular-nums">
                                <span x-text="formatNumber(lowStockTotal)"></span>&nbsp;Item Kritis (&le; 2 unit)
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">
                            Pengingat ini tetap tampil di Dashboard hingga seluruh stok kritis diperbarui di Moldshop (&gt; 2 unit).
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click.stop="openModalManual('critical')"
                        class="h-9 px-3.5 bg-red-600 hover:bg-red-700 text-white rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center whitespace-nowrap shrink-0"
                    >
                        Tindak Lanjuti
                    </button>
                    <button
                        type="button"
                        @click.stop="openModalManual('procurement')"
                        class="h-9 px-3.5 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center whitespace-nowrap shrink-0"
                    >
                        Status Pengadaan
                    </button>
                    <button
                        type="button"
                        @click.stop="showEmailPreviewModal = true"
                        class="h-9 px-3.5 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0"
                    >
                        <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        <span>Info &amp; Preview Email</span>
                    </button>
                </div>
            </div>

            <!-- Bottom Row: 4-Column Symmetrical Procurement Status Strip -->
            <div class="grid grid-cols-2 lg:grid-cols-4 border-t border-gray-200 bg-slate-50/70 divide-y lg:divide-y-0 sm:divide-x divide-gray-200">
                <button
                    type="button"
                    @click.stop="openModalManual('critical')"
                    class="px-5 py-3 text-left hover:bg-white transition cursor-pointer flex items-center justify-between gap-2"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-red-500 shrink-0"></span>
                        <span class="text-xs font-medium text-gray-600 truncate">Belum Diorder</span>
                    </div>
                    <span
                        class="text-sm font-bold font-mono tabular-nums shrink-0"
                        :class="unhandledCount > 0 ? 'text-red-600' : 'text-gray-900'"
                        x-text="formatNumber(unhandledCount)"
                    ></span>
                </button>

                <button
                    type="button"
                    @click.stop="openModalManual('procurement')"
                    class="px-5 py-3 text-left hover:bg-white transition cursor-pointer flex items-center justify-between gap-2"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                        <span class="text-xs font-medium text-gray-600 truncate">Requested (Menunggu PO)</span>
                    </div>
                    <span
                        class="text-sm font-bold font-mono tabular-nums shrink-0"
                        :class="procurementSummary.requested > 0 ? 'text-amber-700' : 'text-gray-900'"
                        x-text="formatNumber(procurementSummary.requested)"
                    ></span>
                </button>

                <button
                    type="button"
                    @click.stop="openModalManual('procurement')"
                    class="px-5 py-3 text-left hover:bg-white transition cursor-pointer flex items-center justify-between gap-2"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-blue-500 shrink-0"></span>
                        <span class="text-xs font-medium text-gray-600 truncate">Ordered (Proses PO)</span>
                    </div>
                    <span
                        class="text-sm font-bold font-mono tabular-nums shrink-0"
                        :class="procurementSummary.ordered > 0 ? 'text-blue-700' : 'text-gray-900'"
                        x-text="formatNumber(procurementSummary.ordered)"
                    ></span>
                </button>

                <button
                    type="button"
                    @click.stop="openModalManual('procurement')"
                    class="px-5 py-3 text-left hover:bg-white transition cursor-pointer flex items-center justify-between gap-2"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="text-xs font-medium text-gray-600 truncate">Diterima (14hr)</span>
                    </div>
                    <span
                        class="text-sm font-bold font-mono tabular-nums shrink-0"
                        :class="procurementSummary.received_recent > 0 ? 'text-emerald-700' : 'text-gray-900'"
                        x-text="formatNumber(procurementSummary.received_recent)"
                    ></span>
                </button>
            </div>
        </div>

        <!-- 4 Core Operational KPI Metric Cards (Industrial Clean Grid) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <!-- Card 1: Total Mold -->
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:border-gray-300 transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Cetakan Mold</p>
                        <h3 class="text-2xl font-bold text-gray-900 mt-1 tabular-nums">{{ number_format($totalMolds) }}</h3>
                        <p class="text-xs text-gray-500 mt-1">
                            <span class="text-emerald-700 font-semibold tabular-nums">{{ number_format($activeMolds) }} Aktif</span>, 
                            <span class="text-amber-700 tabular-nums">{{ number_format($naMolds) }} Non-Aktif</span>
                        </p>
                    </div>
                    <div class="p-3 bg-slate-100 rounded-lg text-slate-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <a href="{{ route('dieset-status.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 inline-flex items-center">
                        Buka Mold Status <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                </div>
            </div>

            <!-- Card 2: Low Stock Parts -->
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:border-gray-300 transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Stok Suku Cadang</p>
                        <h3 class="text-2xl font-bold mt-1 tabular-nums" :class="lowStockTotal > 0 ? 'text-red-600' : 'text-gray-900'" x-text="formatNumber(lowStockTotal)">
                            {{ number_format($lowStockParts) }}
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">
                            <span :class="lowStockTotal > 0 ? 'text-red-700 font-semibold' : 'text-gray-500'">Kritis (≤ 2 pcs)</span>,
                            <span class="text-emerald-700 font-semibold tabular-nums"><span x-text="formatNumber(safeStockTotal)">{{ number_format($safeStockParts) }}</span> Aman</span>
                        </p>
                        <p class="text-[11px] text-blue-700 font-medium mt-1 tabular-nums" x-show="orderedCount > 0" x-cloak style="display: none;">
                            <a :href="endpoints.partOrders" class="hover:underline">
                                <span x-text="formatNumber(orderedCount)"></span> item sudah di List Order →
                            </a>
                        </p>
                    </div>
                    <div class="p-3 rounded-lg" :class="lowStockTotal > 0 ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500'">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                    <a href="{{ route('parts-stock.index', ['tab' => 'low']) }}" class="text-xs font-semibold {{ $lowStockParts > 0 ? 'text-red-600 hover:text-red-800' : 'text-blue-600 hover:text-blue-800' }} inline-flex items-center whitespace-nowrap">
                        Daftar Stok Kritis <svg class="w-3 h-3 ml-1 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                    <button
                        type="button"
                        x-show="unhandledCount > 0"
                        x-cloak
                        style="display: none;"
                        @click="openModalManual()"
                        class="text-xs font-semibold text-gray-600 hover:text-blue-600 cursor-pointer transition whitespace-nowrap"
                    >
                        Reminder
                    </button>
                </div>
            </div>

            <!-- Card 3: Tiket Perbaikan Aktif -->
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:border-gray-300 transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Tiket Perbaikan Mold</p>
                        <h3 class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ number_format($activeTicketsCount) }}</h3>
                        <p class="text-xs text-gray-500 mt-1">
                            @if($urgentTicketsCount > 0)
                                <span class="text-red-600 font-bold tabular-nums">{{ $urgentTicketsCount }} Urgent</span>, Dalam Penanganan
                            @else
                                <span class="text-gray-600">Tidak ada tiket urgent</span>
                            @endif
                        </p>
                    </div>
                    <div class="p-3 bg-amber-50 text-amber-600 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <a href="{{ route('repair-tickets.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 inline-flex items-center">
                        Buka Antrian Tiket <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                </div>
            </div>

            <!-- Card 4: SPK & Inspeksi -->
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:border-gray-300 transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">SPK & Inspeksi</p>
                        <h3 class="text-2xl font-bold text-purple-600 mt-1 tabular-nums">{{ number_format($activeSpkCount) }}</h3>
                        <p class="text-xs text-gray-500 mt-1">
                            <span class="text-purple-700 font-semibold tabular-nums">{{ $activeSpkCount }} SPK Berjalan</span>, 
                            <span class="text-gray-600 tabular-nums">{{ number_format($inspections30Days) }} Inspeksi/30hr</span>
                        </p>
                    </div>
                    <div class="p-3 bg-purple-50 text-purple-600 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100">
                    <a href="{{ route('mold-requests.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 inline-flex items-center">
                        Lihat Tracker SPK <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                </div>
            </div>

        </div>

        <!-- Analytics Row: Mold Aktif per Penggunaan Terakhir & Ranking Kerusakan Mold -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Request 1: Jumlah Mold Aktif Berdasarkan Waktu Penggunaan Terakhir (Bulan & Tahun) -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm flex flex-col" x-data="{ openBucket: null }">
                <div class="px-5 py-4 border-b border-gray-200 bg-gray-50/50 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Mold Aktif per Waktu Penggunaan Terakhir</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Pengelompokan {{ number_format($activeMolds) }} mold aktif berdasarkan bulan &amp; tahun terakhir digunakan</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold tabular-nums whitespace-nowrap">
                        {{ number_format($activeMolds) }} Aktif
                    </span>
                </div>

                <div class="divide-y divide-gray-100 flex-1">
                    @forelse($activeMoldsByLastUsage as $bucket)
                        <div class="bg-white">
                            <button
                                type="button"
                                @click="openBucket = (openBucket === @js($bucket['key']) ? null : @js($bucket['key']))"
                                class="w-full px-5 py-3.5 hover:bg-slate-50 transition text-left cursor-pointer"
                            >
                                <div class="flex items-center justify-between gap-3 mb-1.5">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2 h-2 rounded-full shrink-0 {{ $bucket['is_never'] ? 'bg-slate-400' : 'bg-blue-600' }}"></span>
                                        <span class="text-xs font-bold text-gray-900 truncate">{{ $bucket['label'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2.5 shrink-0 tabular-nums">
                                        <span class="text-xs font-bold text-gray-900">{{ number_format($bucket['count']) }} Mold</span>
                                        <span class="text-[11px] font-semibold text-gray-500 w-11 text-right">{{ $bucket['percent'] }}%</span>
                                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-150" :class="openBucket === @js($bucket['key']) ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full {{ $bucket['is_never'] ? 'bg-slate-400' : 'bg-blue-600' }}" style="width: {{ max(4, $bucket['percent']) }}%"></div>
                                </div>
                            </button>

                            <!-- Expandable List of Molds in Month/Year -->
                            <div x-show="openBucket === @js($bucket['key'])" x-cloak style="display: none;" class="px-5 pb-3.5 pt-1 bg-slate-50/70 border-t border-gray-100">
                                <div class="max-h-52 overflow-y-auto divide-y divide-gray-200/70 rounded-lg border border-gray-200 bg-white">
                                    @foreach($bucket['molds'] as $m)
                                        <a href="{{ route('dieset-status.show', $m['id']) }}" class="px-3.5 py-2 flex items-center justify-between gap-3 hover:bg-blue-50/50 transition text-xs">
                                            <div class="min-w-0">
                                                <span class="font-bold text-slate-800 mr-1.5">{{ $m['kode_mold'] }}</span>
                                                <span class="text-gray-700 truncate">{{ $m['name'] }}</span>
                                            </div>
                                            <span class="text-[11px] text-gray-500 shrink-0 tabular-nums">{{ $m['last_used_label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-gray-400">
                            Belum ada data mold aktif pada sistem.
                        </div>
                    @endforelse
                </div>

                <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                    <span>Klik baris bulan untuk melihat daftar mold di periode tersebut.</span>
                    <a href="{{ route('dieset-status.index') }}" class="font-semibold text-blue-600 hover:underline whitespace-nowrap">Lihat Semua →</a>
                </div>
            </div>

            <!-- Request 3: Informasi Mold Paling Banyak Mengalami Kerusakan -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm flex flex-col">
                <div class="px-5 py-4 border-b border-gray-200 bg-gray-50/50 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Mold Paling Banyak Mengalami Kerusakan</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Analisa histori kerusakan (Inspeksi Repair/Replace + Tiket Perbaikan)</p>
                    </div>
                    <a href="{{ route('monitoring') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 whitespace-nowrap">
                        Detail Histori →
                    </a>
                </div>

                <div class="divide-y divide-gray-100 flex-1">
                    @forelse($topDamagedMolds as $rankIdx => $dmg)
                        <div class="px-5 py-3 hover:bg-slate-50/80 transition">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <span class="w-6 h-6 rounded-md text-[11px] font-bold flex items-center justify-center shrink-0 tabular-nums mt-0.5 {{ $rankIdx < 3 ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                        #{{ $rankIdx + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('monitoring.show', $dmg['id']) }}" class="text-xs font-bold text-gray-900 hover:text-blue-600 transition block truncate" title="{{ $dmg['name'] }}">
                                            <span class="text-slate-500 font-semibold mr-1">{{ $dmg['kode_mold'] }}</span> {{ $dmg['name'] }}
                                        </a>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px] font-semibold tabular-nums">
                                            @if($dmg['repair_count'] > 0)
                                                <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">Repair: {{ $dmg['repair_count'] }}</span>
                                            @endif
                                            @if($dmg['replace_count'] > 0)
                                                <span class="px-1.5 py-0.5 rounded bg-red-50 text-red-700 border border-red-200">Replace: {{ $dmg['replace_count'] }}</span>
                                            @endif
                                            @if($dmg['ticket_count'] > 0)
                                                <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">Tiket: {{ $dmg['ticket_count'] }}</span>
                                            @endif
                                            <span class="text-gray-400 font-normal">Terakhir: {{ $dmg['last_damage_label'] }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-right shrink-0 tabular-nums">
                                    <span class="text-sm font-bold {{ $rankIdx < 3 ? 'text-red-600' : 'text-gray-900' }}">{{ $dmg['total_damages'] }}</span>
                                    <span class="text-[11px] text-gray-500">kasus</span>
                                </div>
                            </div>
                            <div class="mt-2 pl-8">
                                <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full {{ $rankIdx < 3 ? 'bg-red-600' : 'bg-amber-500' }}" style="width: {{ $dmg['bar_percent'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-gray-400">
                            Belum ada histori kerusakan mold yang tercatat pada sistem.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- Main Workspace: 2-Column Industrial Split -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left 2 Cols: Activity Feed & Frequency Trends -->
            <div class="lg:col-span-2 space-y-6">

                <!-- Table: Aktivitas Inspeksi Lapangan Terbaru -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50/50 flex justify-between items-center">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Aktivitas Inspeksi Lapangan Terbaru</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Catatan pemeriksaan fisik cetakan pasca proses injeksi</p>
                        </div>
                        <a href="{{ route('monitoring') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 inline-flex items-center">
                            Lihat Semua <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </a>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left whitespace-nowrap">
                            <thead class="text-[11px] text-gray-500 uppercase bg-gray-50/80 border-b border-gray-200">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold border-r border-gray-100">Waktu</th>
                                    <th scope="col" class="px-4 py-3 font-semibold border-r border-gray-100">Mold & Komponen</th>
                                    <th scope="col" class="px-4 py-3 font-semibold text-center border-r border-gray-100">Kondisi</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Operator / Mekanik</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($recentInspections as $insp)
                                    <tr class="bg-white hover:bg-slate-50 transition">
                                        <td class="px-4 py-3 border-r border-gray-100 text-gray-600 tabular-nums">
                                            <div class="font-medium text-gray-900">{{ $insp->inspection_date->format('d M Y') }}</div>
                                            <div class="text-[10px] text-gray-400 mt-0.5">{{ $insp->inspection_date->format('H:i') }} WIB</div>
                                        </td>
                                        
                                        <td class="px-4 py-3 border-r border-gray-100">
                                            <p class="font-bold text-gray-900">{{ $insp->part->dieset->name ?? 'Mold' }}</p>
                                            <p class="text-[11px] text-gray-500 mt-0.5">{{ $insp->part->part_code ?? '-' }} : {{ $insp->part->name ?? '-' }}</p>
                                        </td>
                                        
                                        <td class="px-4 py-3 text-center border-r border-gray-100">
                                            @php
                                                $condStyle = match($insp->condition) {
                                                    'OK' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                    'Repair' => 'bg-amber-50 text-amber-700 border-amber-200',
                                                    'Replace' => 'bg-red-50 text-red-700 border-red-200',
                                                    default => 'bg-gray-50 text-gray-700 border-gray-200'
                                                };
                                            @endphp
                                            <span class="inline-flex items-center justify-center px-2 py-0.5 rounded text-[11px] font-bold border {{ $condStyle }}">
                                                {{ $insp->condition }}
                                            </span>
                                        </td>
                                        
                                        <td class="px-4 py-3 text-gray-700">
                                            <div class="font-medium">{{ $insp->operator->name ?? 'Mekanik' }}</div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-gray-400 text-xs">
                                            Belum ada rekaman inspeksi lapangan pada sistem.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Industrial Chart: Frekuensi Inspeksi 7 Hari Terakhir -->
                <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Aktivitas Inspeksi 7 Hari Terakhir</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Distribusi volume inspeksi per hari</p>
                        </div>
                        <span class="text-xs font-semibold text-gray-400">Total 7 Hari: {{ array_sum($chartData) }} kali</span>
                    </div>

                    <!-- Pure Tailwind Responsive Bar Visualization (Fast, Zero External CDN lag) -->
                    <div class="grid grid-cols-7 gap-3 pt-6 pb-2 items-end h-44 border-b border-gray-100">
                        @foreach($chartDates as $idx => $label)
                            @php
                                $val = $chartData[$idx] ?? 0;
                                $pct = $maxChartVal > 0 ? max(8, round(($val / $maxChartVal) * 100)) : 8;
                            @endphp
                            <div class="flex flex-col items-center h-full justify-end group">
                                <span class="text-[10px] font-bold text-gray-600 mb-1 tabular-nums group-hover:text-blue-600 transition">
                                    {{ $val }}
                                </span>
                                <div class="w-full max-w-[32px] bg-slate-100 rounded-t-md relative flex items-end h-28 overflow-hidden">
                                    <div class="w-full rounded-t-md {{ $val > 0 ? 'bg-blue-600 group-hover:bg-blue-700' : 'bg-slate-200' }} transition-all duration-300" style="height: {{ $pct }}%"></div>
                                </div>
                                <span class="text-[10px] text-gray-500 mt-2 font-mono whitespace-nowrap">{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

            </div>

            <!-- Right 1 Col: Urgent Queue & Operations Shortcuts -->
            <div class="space-y-6">

                <!-- Panel: Antrian Tiket Perbaikan Mendesak (Priority Queue) -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50/50 flex justify-between items-center">
                        <div class="flex items-center space-x-2">
                            <h3 class="text-sm font-bold text-gray-900">Antrian Perbaikan Mold</h3>
                            @if($activeTicketsCount > 0)
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">
                                    {{ $activeTicketsCount }}
                                </span>
                            @endif
                        </div>
                        <a href="{{ route('repair-tickets.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">Semua</a>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse($recentTickets as $ticket)
                            <div class="p-4 hover:bg-slate-50 transition">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center space-x-2">
                                            <a href="{{ route('repair-tickets.show', $ticket->id) }}" class="font-mono font-bold text-xs text-blue-600 hover:underline truncate">
                                                {{ $ticket->ticket_number }}
                                            </a>
                                            @if($ticket->priority === 'Urgent')
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-red-100 text-red-800">Urgent</span>
                                            @elseif($ticket->priority === 'High')
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800">High</span>
                                            @endif
                                        </div>
                                        <p class="text-xs font-semibold text-gray-800 mt-1 truncate">{{ $ticket->dieset ? $ticket->dieset->name : 'N/A' }}</p>
                                        <p class="text-[11px] text-gray-500 mt-0.5 line-clamp-1">{{ $ticket->issue_description }}</p>
                                    </div>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded {{ $ticket->status === 'In Progress' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-700' }}">
                                        {{ $ticket->status }}
                                    </span>
                                </div>
                                <div class="mt-2.5 flex items-center justify-between text-[11px] text-gray-500">
                                    <span>PIC: <strong class="text-gray-700">{{ $ticket->technician ? $ticket->technician->name : 'Belum Ada' }}</strong></span>
                                    <span class="tabular-nums font-bold text-gray-700">{{ $ticket->progress_percent }}%</span>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-gray-400 text-xs">
                                Seluruh cetakan mold beroperasi normal tanpa tiket perbaikan pending.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Panel: SPK Pembuatan Mold Berjalan -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50/50 flex justify-between items-center">
                        <h3 class="text-sm font-bold text-gray-900">SPK Mold Baru Berjalan</h3>
                        <a href="{{ route('mold-requests.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">Semua</a>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse($activeSpks as $spk)
                            <div class="p-4 hover:bg-slate-50 transition">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <a href="{{ route('mold-requests.show', $spk->id) }}" class="font-mono text-xs font-bold text-blue-600 hover:underline">
                                            {{ $spk->spk_number }}
                                        </a>
                                        <h4 class="text-xs font-bold text-gray-900 mt-0.5">{{ $spk->mold_name }}</h4>
                                        <p class="text-[11px] text-gray-500">Klien: {{ $spk->customer }}</p>
                                    </div>
                                    <span class="text-xs font-bold text-gray-900 tabular-nums">{{ $spk->total_progress }}%</span>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-1.5 mt-2.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full {{ $spk->total_progress >= 75 ? 'bg-emerald-500' : 'bg-blue-600' }}" style="width: {{ $spk->total_progress }}%"></div>
                                </div>
                                <div class="mt-2 text-[10px] text-gray-400 flex justify-between">
                                    <span>PIC: {{ $spk->pic_name ?: '-' }}</span>
                                    <span>Target: {{ $spk->target_date ? $spk->target_date->format('d M Y') : '-' }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-gray-400 text-xs">
                                Tidak ada SPK pembuatan mold baru yang sedang berjalan.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Panel: Administrator & Governance Shortcuts -->
                @if(auth()->user()->hasRole('Admin'))
                <div class="bg-slate-900 text-white rounded-xl p-5 shadow-sm border border-slate-800">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3 flex items-center">
                        <svg class="w-4 h-4 mr-1.5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        Admin System Control
                    </h4>

                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <a href="{{ route('audit-logs.index') }}" class="p-2.5 bg-slate-800 hover:bg-slate-700 rounded-lg text-slate-200 transition font-medium flex items-center justify-between">
                            <span>Audit Trail</span>
                            <span class="text-slate-500">→</span>
                        </a>
                        <a href="{{ route('rbac.index') }}" class="p-2.5 bg-slate-800 hover:bg-slate-700 rounded-lg text-slate-200 transition font-medium flex items-center justify-between">
                            <span>Master Roles</span>
                            <span class="text-slate-500">→</span>
                        </a>
                        <a href="{{ route('operators.index') }}" class="p-2.5 bg-slate-800 hover:bg-slate-700 rounded-lg text-slate-200 transition font-medium flex items-center justify-between">
                            <span>Master User</span>
                            <span class="text-slate-500">→</span>
                        </a>
                        <a href="{{ route('email-reports.index') }}" class="p-2.5 bg-slate-800 hover:bg-slate-700 rounded-lg text-slate-200 transition font-medium flex items-center justify-between">
                            <span>Email Report</span>
                            <span class="text-slate-500">→</span>
                        </a>
                    </div>
                </div>
                @endif

            </div>

        </div>

    </div>

    <!-- Interactive Reminder Pop-up: Item Stok Kritis (Auto setiap 3 Jam) -->
    <div
        x-show="isOpen"
        x-cloak
        style="display: none;"
        role="dialog"
        aria-modal="true"
        aria-labelledby="critical-stock-modal-title"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="closeModal()"
    >
        <div
            class="bg-white border border-gray-200 rounded-xl shadow-lg w-full max-w-4xl max-h-[88vh] flex flex-col overflow-hidden"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        >
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-white border-b border-gray-200 flex items-start justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="p-2.5 rounded-lg shrink-0" :class="lowStockTotal > 0 ? 'bg-red-50 text-red-600 border border-red-200' : 'bg-emerald-50 text-emerald-600 border border-emerald-200'">
                        <svg x-show="lowStockTotal > 0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <svg x-show="lowStockTotal === 0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="critical-stock-modal-title" class="text-base sm:text-lg font-bold text-gray-900">
                                Pengingat Stok Kritis &amp; Update Pengadaan Part
                            </h2>
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold tabular-nums border"
                                :class="lowStockTotal > 0 ? 'bg-red-50 text-red-700 border-red-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                                x-text="lowStockTotal > 0 ? `${formatNumber(lowStockTotal)} Stok Kritis` : 'Semua Stok Aman'"
                            ></span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">
                            Muncul otomatis setiap login &amp; tiap 3 jam. Notifikasi berhenti otomatis setelah stok diperbarui (&gt; 2 unit) di Moldshop.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    aria-label="Tutup pengingat stok kritis"
                    class="w-10 h-10 rounded-lg border border-gray-200 text-gray-500 hover:text-gray-800 hover:bg-gray-50 flex items-center justify-center shrink-0 cursor-pointer transition"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Modal Navigation Tabs (Stok Kritis vs Update Status Pengadaan Part) -->
            <div class="px-6 pt-3 bg-slate-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="activeModalTab = 'critical'"
                        class="px-3.5 py-2 text-xs font-semibold rounded-t-lg border-b-2 transition cursor-pointer inline-flex items-center gap-1.5"
                        :class="activeModalTab === 'critical' ? 'border-red-600 text-red-700 bg-white' : 'border-transparent text-gray-600 hover:text-gray-900'"
                    >
                        <span>Stok Kritis Belum Diorder</span>
                        <span class="px-1.5 py-0.5 rounded text-[11px] font-bold tabular-nums" :class="activeModalTab === 'critical' ? 'bg-red-50 text-red-700' : 'bg-gray-200 text-gray-700'" x-text="formatNumber(unhandledCount)"></span>
                    </button>
                    <button
                        type="button"
                        @click="activeModalTab = 'procurement'"
                        class="px-3.5 py-2 text-xs font-semibold rounded-t-lg border-b-2 transition cursor-pointer inline-flex items-center gap-1.5"
                        :class="activeModalTab === 'procurement' ? 'border-blue-600 text-blue-700 bg-white' : 'border-transparent text-gray-600 hover:text-gray-900'"
                    >
                        <span>Update Status Pengadaan Part</span>
                        <span class="px-1.5 py-0.5 rounded text-[11px] font-bold tabular-nums" :class="activeModalTab === 'procurement' ? 'bg-blue-50 text-blue-700' : 'bg-gray-200 text-gray-700'" x-text="formatNumber(recentOrders.length)"></span>
                    </button>
                </div>

                <button
                    type="button"
                    @click="closeModal(); showEmailPreviewModal = true"
                    class="mb-2 text-xs font-semibold text-blue-600 hover:text-blue-800 cursor-pointer inline-flex items-center gap-1"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    <span>Penerima &amp; Preview Email</span>
                </button>
            </div>

            <!-- Feedback Banner -->
            <div x-show="feedbackMessage" x-cloak style="display: none;" class="px-6 py-2.5 border-b text-xs font-medium flex items-center justify-between gap-3" :class="feedbackType === 'error' ? 'bg-red-50 border-red-200 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800'">
                <span x-text="feedbackMessage"></span>
                <button type="button" @click="feedbackMessage = ''" class="text-current opacity-70 hover:opacity-100 cursor-pointer font-bold">Tutup</button>
            </div>

            <!-- Filter & Summary Toolbar (Tab 1 Only) -->
            <div x-show="activeModalTab === 'critical' && unhandledCount > 0" class="px-6 py-3.5 bg-slate-50 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-md">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input
                        type="text"
                        x-model="search"
                        @input="visibleLimit = 30"
                        placeholder="Cari kode part, nama part, atau mold..."
                        class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-gray-300 rounded-lg text-gray-900 focus:ring-blue-500 focus:border-blue-500"
                    >
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-lg border border-gray-300 bg-white p-0.5 text-xs">
                        <button type="button" @click="stockFilter = 'all'; visibleLimit = 30" class="px-2.5 py-1.5 rounded-md font-semibold cursor-pointer transition" :class="stockFilter === 'all' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-50'">
                            Semua (<span class="tabular-nums" x-text="items.length"></span>)
                        </button>
                        <button type="button" @click="stockFilter = 'zero'; visibleLimit = 30" class="px-2.5 py-1.5 rounded-md font-semibold cursor-pointer transition" :class="stockFilter === 'zero' ? 'bg-red-600 text-white' : 'text-gray-600 hover:bg-gray-50'">
                            Habis 0 (<span class="tabular-nums" x-text="zeroStockCount"></span>)
                        </button>
                        <button type="button" @click="stockFilter = 'one_two'; visibleLimit = 30" class="px-2.5 py-1.5 rounded-md font-semibold cursor-pointer transition" :class="stockFilter === 'one_two' ? 'bg-amber-600 text-white' : 'text-gray-600 hover:bg-gray-50'">
                            1-2 Unit (<span class="tabular-nums" x-text="oneTwoStockCount"></span>)
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="refreshAlerts()"
                        :disabled="isLoading"
                        class="px-3 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer inline-flex items-center gap-1.5 transition"
                        title="Muat ulang status stok terbaru"
                    >
                        <svg class="w-3.5 h-3.5" :class="isLoading ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        <span x-text="isLoading ? 'Memuat...' : 'Refresh'"></span>
                    </button>
                </div>
            </div>

            <!-- Modal Body (Scrollable List / Empty State) -->
            <div class="flex-1 overflow-y-auto bg-white">
                <!-- TAB 1: STOK KRITIS BELUM DIORDER -->
                <div x-show="activeModalTab === 'critical'">
                <!-- Resolved / Empty State -->
                <template x-if="unhandledCount === 0">
                    <div class="px-6 py-12 text-center max-w-md mx-auto">
                        <div class="w-12 h-12 mx-auto rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-gray-900">Semua Item Stok Kritis Sudah Ditangani</h3>
                        <p class="text-xs text-gray-500 mt-1.5">
                            Seluruh spare part kritis telah direvisi stoknya (&gt; 2 unit) atau dimasukkan ke List Order. Pantau perkembangan pengadaannya di tab <strong>Update Status Pengadaan Part</strong>.
                        </p>
                    </div>
                </template>

                <!-- Search Empty State -->
                <template x-if="unhandledCount > 0 && filteredItems.length === 0">
                    <div class="px-6 py-10 text-center">
                        <p class="text-sm font-semibold text-gray-700">Tidak ada item yang cocok dengan filter pencarian.</p>
                        <button type="button" @click="search = ''; stockFilter = 'all'" class="mt-2 px-3 py-1.5 text-xs font-semibold text-blue-600 hover:bg-blue-50 rounded-lg cursor-pointer">
                            Reset Filter
                        </button>
                    </div>
                </template>

                <!-- Items List -->
                <div x-show="unhandledCount > 0 && filteredItems.length > 0" class="divide-y divide-gray-100">
                    <template x-for="item in visibleItems" :key="item.id">
                        <div class="px-6 py-3.5 hover:bg-slate-50/80 transition">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <!-- Part Details -->
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-xs font-bold text-slate-800 tabular-nums" x-text="item.part_code"></span>
                                        <span class="text-sm font-semibold text-gray-900 truncate" x-text="item.name"></span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500">
                                        <span>Kategori: <strong class="text-gray-700" x-text="item.category"></strong></span>
                                        <template x-if="item.mold_name">
                                            <span>
                                                Mold: <strong class="text-gray-700" x-text="item.mold_name"></strong>
                                                <template x-if="item.cavity_number">
                                                    <span class="text-gray-400" x-text="` (Cavity ${item.cavity_number})`"></span>
                                                </template>
                                            </span>
                                        </template>
                                        <template x-if="!item.mold_name">
                                            <span class="text-gray-400">Katalog Master Parts</span>
                                        </template>
                                    </div>
                                </div>

                                <!-- Stock Badge + Actions -->
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold tabular-nums border"
                                        :class="item.current_stock <= 0 ? 'bg-red-100 text-red-800 border-red-300' : 'bg-red-50 text-red-700 border-red-200'"
                                        x-text="`${item.current_stock} unit`"
                                    ></span>

                                    <template x-if="canManageStock">
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                @click="toggleRevise(item)"
                                                :disabled="busyId === item.id || isBulkOrdering"
                                                class="px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition"
                                                :class="editingId === item.id ? 'bg-slate-800 border-slate-800 text-white' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50'"
                                            >
                                                Revisi Stok
                                            </button>
                                            <button
                                                type="button"
                                                @click="markAsOrdered(item)"
                                                :disabled="busyId === item.id || isBulkOrdering"
                                                class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition inline-flex items-center gap-1"
                                            >
                                                <span x-text="busyId === item.id && busyAction === 'order' ? 'Menyimpan...' : 'Masuk List Order'"></span>
                                            </button>
                                        </div>
                                    </template>

                                    <template x-if="!canManageStock && item.dieset_id">
                                        <a
                                            :href="`${endpoints.moldStatusBase}/${item.dieset_id}`"
                                            class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 text-xs font-semibold transition"
                                        >
                                            Lihat Mold
                                        </a>
                                    </template>
                                </div>
                            </div>

                            <!-- Inline Revise Stock Form -->
                            <div
                                x-show="editingId === item.id"
                                x-cloak
                                style="display: none;"
                                class="mt-3 p-3 rounded-lg bg-slate-50 border border-gray-200 flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5"
                            >
                                <div class="w-full sm:w-32">
                                    <label class="block text-[11px] font-semibold text-gray-600 mb-1">Stok Baru (Unit)</label>
                                    <input
                                        type="number"
                                        min="0"
                                        x-model.number="reviseStockValue"
                                        class="w-full px-2.5 py-1.5 text-xs bg-white border border-gray-300 rounded-lg tabular-nums font-semibold focus:ring-blue-500 focus:border-blue-500"
                                    >
                                </div>
                                <div class="flex-1">
                                    <label class="block text-[11px] font-semibold text-gray-600 mb-1">Catatan Revisi (Opsional)</label>
                                    <input
                                        type="text"
                                        x-model="reviseReason"
                                        placeholder="Contoh: Restock gudang / stock opname"
                                        class="w-full px-2.5 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    >
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        @click="submitRevise(item)"
                                        :disabled="busyId === item.id"
                                        class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition"
                                    >
                                        <span x-text="busyId === item.id && busyAction === 'revise' ? 'Menyimpan...' : 'Simpan Revisi'"></span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="editingId = null"
                                        class="px-3 py-1.5 bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 rounded-lg text-xs font-semibold cursor-pointer transition"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Load More Button -->
                    <div x-show="filteredItems.length > visibleLimit" class="px-6 py-3 bg-gray-50 text-center">
                        <button
                            type="button"
                            @click="visibleLimit += 30"
                            class="px-4 py-1.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-100 rounded-lg text-xs font-semibold cursor-pointer transition"
                        >
                            Tampilkan 30 item berikutnya (tersisa <span class="tabular-nums" x-text="filteredItems.length - visibleLimit"></span>)
                        </button>
                    </div>
                </div>
                </div><!-- END TAB 1 -->

                <!-- TAB 2: UPDATE STATUS PENGADAAN PART -->
                <div x-show="activeModalTab === 'procurement'" x-cloak style="display: none;">
                    <div class="px-6 py-3.5 bg-slate-50 border-b border-gray-200 grid grid-cols-3 gap-3 text-xs tabular-nums">
                        <div class="p-3 bg-white rounded-lg border border-amber-200">
                            <p class="text-[11px] text-amber-700 font-semibold">Requested (Menunggu PO)</p>
                            <p class="text-lg font-bold text-amber-600 mt-0.5" x-text="formatNumber(procurementSummary.requested)"></p>
                        </div>
                        <div class="p-3 bg-white rounded-lg border border-blue-200">
                            <p class="text-[11px] text-blue-700 font-semibold">Ordered (Dalam Proses)</p>
                            <p class="text-lg font-bold text-blue-600 mt-0.5" x-text="formatNumber(procurementSummary.ordered)"></p>
                        </div>
                        <div class="p-3 bg-white rounded-lg border border-emerald-200">
                            <p class="text-[11px] text-emerald-700 font-semibold">Received (14 Hari Terakhir)</p>
                            <p class="text-lg font-bold text-emerald-600 mt-0.5" x-text="formatNumber(procurementSummary.received_recent)"></p>
                        </div>
                    </div>

                    <template x-if="recentOrders.length === 0">
                        <div class="px-6 py-10 text-center text-xs text-gray-500">
                            Belum ada catatan pengadaan spare part pada List Order.
                        </div>
                    </template>

                    <div x-show="recentOrders.length > 0" class="divide-y divide-gray-100">
                        <template x-for="ord in recentOrders" :key="ord.id">
                            <div class="px-6 py-3.5 hover:bg-slate-50/70 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-gray-900" x-text="ord.order_number"></span>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[11px] font-bold text-slate-800" x-text="ord.part_code"></span>
                                        <span class="text-xs font-semibold text-gray-900 truncate" x-text="ord.part_name"></span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-gray-500 tabular-nums">
                                        <span>Qty Order: <strong class="text-gray-800" x-text="`${ord.order_qty} unit`"></strong></span>
                                        <span>Stok Kini: <strong :class="ord.current_stock <= 2 ? 'text-red-600' : 'text-emerald-700'" x-text="`${ord.current_stock} unit`"></strong></span>
                                        <span>PO: <strong class="text-gray-700" x-text="ord.po_number"></strong></span>
                                        <span>Supplier: <strong class="text-gray-700" x-text="ord.supplier"></strong></span>
                                        <span>Target: <strong class="text-gray-700" x-text="ord.expected_date"></strong></span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span
                                        class="px-2.5 py-1 rounded-md text-[11px] font-bold border"
                                        :class="{
                                            'bg-amber-50 text-amber-700 border-amber-200': ord.status === 'Requested',
                                            'bg-blue-50 text-blue-700 border-blue-200': ord.status === 'Ordered',
                                            'bg-emerald-50 text-emerald-700 border-emerald-200': ord.status === 'Received',
                                            'bg-gray-100 text-gray-600 border-gray-200': ord.status === 'Cancelled'
                                        }"
                                        x-text="ord.status"
                                    ></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-gray-500">
                    <span x-show="unhandledCount > 0">
                        Menutup pop-up menunda pengingat selama <strong class="text-gray-700">3 jam</strong>.
                        <a :href="endpoints.partOrders" x-show="orderedCount > 0" class="text-blue-700 hover:underline font-semibold">
                            (<span class="tabular-nums" x-text="formatNumber(orderedCount)"></span> item di List Order →)
                        </a>
                    </span>
                    <span x-show="unhandledCount === 0" class="text-emerald-700 font-medium">
                        Pengingat otomatis berhenti sampai ditemukan stok kritis baru.
                    </span>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2">
                    <template x-if="canManageStock && unhandledCount > 0">
                        <div class="inline-flex items-center gap-2">
                            <button
                                type="button"
                                x-show="!confirmOrderAll"
                                @click="confirmOrderAll = true"
                                :disabled="isBulkOrdering"
                                class="px-3.5 py-2 bg-white border border-blue-300 text-blue-700 hover:bg-blue-50 rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 transition"
                            >
                                Masukkan Semua ke List Order
                            </button>
                            <div x-show="confirmOrderAll" x-cloak style="display: none;" class="inline-flex items-center gap-1.5 bg-blue-50 border border-blue-200 rounded-lg px-2.5 py-1">
                                <span class="text-[11px] font-semibold text-blue-800">Tandai semua (<span class="tabular-nums" x-text="unhandledCount"></span>) masuk order?</span>
                                <button
                                    type="button"
                                    @click="markAllOrdered()"
                                    :disabled="isBulkOrdering"
                                    class="px-2.5 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded text-[11px] font-bold cursor-pointer disabled:opacity-50"
                                >
                                    <span x-text="isBulkOrdering ? 'Memproses...' : 'Ya, Proses'"></span>
                                </button>
                                <button
                                    type="button"
                                    @click="confirmOrderAll = false"
                                    class="px-2 py-1 text-gray-600 hover:text-gray-900 text-[11px] font-semibold cursor-pointer"
                                >
                                    Batal
                                </button>
                            </div>
                        </div>
                    </template>

                    <template x-if="canManageStock">
                        <a :href="endpoints.partOrders" class="px-3.5 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-100 rounded-lg text-xs font-semibold transition">
                            Buka List Order
                        </a>
                    </template>

                    <button
                        type="button"
                        @click="closeModal()"
                        class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold cursor-pointer transition"
                    >
                        <span x-text="unhandledCount > 0 ? 'Tutup (Ingatkan 3 Jam Lagi)' : 'Tutup'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Info Penerima & Preview Tampilan Email Notifikasi (Request 2B) -->
    <div
        x-show="showEmailPreviewModal"
        x-cloak
        style="display: none;"
        role="dialog"
        aria-modal="true"
        aria-labelledby="email-preview-modal-title"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
        @click.self="showEmailPreviewModal = false"
    >
        <div class="bg-white border border-gray-200 rounded-xl shadow-lg w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
            <!-- Header -->
            <div class="px-6 py-4 bg-white border-b border-gray-200 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    </div>
                    <div>
                        <h2 id="email-preview-modal-title" class="text-base font-bold text-gray-900">Info Penerima &amp; Preview Email Notifikasi</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Daftar PIC penerima email peringatan stok kritis beserta pratinjau tampilan email yang dikirimkan sistem.</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="showEmailPreviewModal = false"
                    class="w-9 h-9 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 flex items-center justify-center cursor-pointer shrink-0"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Content -->
            <div class="flex-1 overflow-y-auto p-6 space-y-6 bg-slate-50/50">
                <!-- Section 1: Penerima Email Notifikasi -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 bg-gray-50/70 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700">Daftar Penerima Email Notifikasi</h3>
                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold tabular-nums">
                                {{ $activeEmailRecipients->count() }} Aktif
                            </span>
                        </div>
                        @if(auth()->user()->hasRole('Admin'))
                            <a href="{{ route('email-reports.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                                Kelola Penerima Email →
                            </a>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left whitespace-nowrap">
                            <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th class="px-4 py-2.5 font-semibold">Nama PIC / Jabatan</th>
                                    <th class="px-4 py-2.5 font-semibold">Alamat Email</th>
                                    <th class="px-4 py-2.5 font-semibold text-center">Status Penerima</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($emailRecipients as $rec)
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold text-gray-900">{{ $rec->full_name }}</td>
                                        <td class="px-4 py-2.5 text-gray-700">{{ $rec->email }}</td>
                                        <td class="px-4 py-2.5 text-center">
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold border {{ $rec->status === 'Aktif' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-100 text-gray-600 border-gray-200' }}">
                                                {{ $rec->status }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-5 text-center text-gray-500">
                                            Belum ada email penerima terdaftar di menu Email Report.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section 2: Preview Tampilan Email Notifikasi -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 bg-gray-50/70">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700">Preview Tampilan Email Notifikasi</h3>
                        <div class="mt-2.5 space-y-1 text-xs text-gray-600">
                            <div><span class="font-semibold text-gray-500 inline-block w-20">Dari:</span> <span class="text-gray-900 font-medium">{{ $emailPreviewMeta['from_name'] }} &lt;{{ $emailPreviewMeta['from_address'] }}&gt;</span></div>
                            <div>
                                <span class="font-semibold text-gray-500 inline-block w-20">Kepada:</span>
                                <span class="text-gray-900 font-medium">
                                    {{ $activeEmailRecipients->isNotEmpty() ? $activeEmailRecipients->pluck('email')->implode(', ') : 'Belum ada penerima aktif' }}
                                </span>
                            </div>
                            <div><span class="font-semibold text-gray-500 inline-block w-20">Subjek:</span> <span class="text-gray-900 font-bold">{{ $emailPreviewMeta['subject'] }}</span></div>
                            <div class="flex items-center">
                                <span class="font-semibold text-gray-500 inline-block w-20">Lampiran:</span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold text-[11px]">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                    {{ $emailPreviewMeta['attachment'] }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Rendered Email Preview Card (Matches emails/low-stock.blade.php) -->
                    <div class="p-5 bg-slate-100">
                        <div class="max-w-2xl mx-auto bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                            <div class="bg-[#1e2433] px-6 py-5 text-white">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">PT. INA FORMA ULTIMA — DIECAST APPLICATION SYSTEM (DAS)</p>
                                <h4 class="text-base font-bold mt-1">Laporan Peringatan Stok Kritis Spare Part Mold</h4>
                            </div>
                            <div class="p-6 text-xs text-gray-700 space-y-4">
                                <p>Yth. <strong class="text-gray-900">Supervisor / PIC Moldshop PT. Ina Forma Ultima</strong>,</p>
                                <p class="leading-relaxed">
                                    Sistem DAS mendeteksi sebanyak <strong class="text-red-600 tabular-nums">{{ number_format($lowStockParts) }} item spare part</strong> dalam kondisi <strong>Stok Kritis (&le; 2 unit)</strong> per tanggal <strong>{{ $emailPreviewMeta['sent_at'] }}</strong>. Mohon segera dilakukan tindak lanjut pengadaan atau revisi stok di Moldshop.
                                </p>

                                <div class="grid grid-cols-3 gap-2.5 text-center tabular-nums">
                                    <div class="p-2.5 rounded-lg bg-red-50 border border-red-200">
                                        <div class="text-[10px] font-bold uppercase text-red-800">Total Kritis</div>
                                        <div class="text-lg font-bold text-red-600 mt-0.5" x-text="formatNumber(lowStockTotal)">{{ number_format($lowStockParts) }}</div>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-blue-50 border border-blue-200">
                                        <div class="text-[10px] font-bold uppercase text-blue-800">Sudah List Order</div>
                                        <div class="text-lg font-bold text-blue-600 mt-0.5" x-text="formatNumber(orderedCount)">0</div>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200">
                                        <div class="text-[10px] font-bold uppercase text-amber-800">Belum Diorder</div>
                                        <div class="text-lg font-bold text-amber-600 mt-0.5" x-text="formatNumber(unhandledCount)">0</div>
                                    </div>
                                </div>

                                @if(!empty($emailPreviewMeta['sample_items']))
                                    <div>
                                        <p class="text-[11px] font-bold uppercase text-gray-500 mb-2">Ringkasan Item Paling Kritis (Top {{ count($emailPreviewMeta['sample_items']) }})</p>
                                        <div class="overflow-x-auto border border-gray-200 rounded-lg">
                                            <table class="w-full text-xs text-left">
                                                <thead class="bg-gray-50 text-[11px] text-gray-500 border-b border-gray-200">
                                                    <tr>
                                                        <th class="px-3 py-2 font-semibold">Kode Part</th>
                                                        <th class="px-3 py-2 font-semibold">Nama Part</th>
                                                        <th class="px-3 py-2 font-semibold text-center">Stok</th>
                                                        <th class="px-3 py-2 font-semibold text-center">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100">
                                                    @foreach($emailPreviewMeta['sample_items'] as $sItem)
                                                        <tr>
                                                            <td class="px-3 py-2 font-bold text-gray-900">{{ $sItem['part_code'] }}</td>
                                                            <td class="px-3 py-2 text-gray-700">{{ $sItem['name'] }}</td>
                                                            <td class="px-3 py-2 text-center font-bold text-red-600 tabular-nums">{{ $sItem['current_stock'] }} unit</td>
                                                            <td class="px-3 py-2 text-center">
                                                                @if($sItem['is_ordered'])
                                                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold text-[10px]">List Order</span>
                                                                @else
                                                                    <span class="px-2 py-0.5 rounded bg-red-50 text-red-700 font-semibold text-[10px]">Perlu Order</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                <p class="text-gray-600">Daftar lengkap seluruh spare part kritis terlampir dalam file Excel (<strong>{{ $emailPreviewMeta['attachment'] }}</strong>).</p>

                                <div class="flex flex-wrap gap-2 pt-1">
                                    <span class="px-3.5 py-2 rounded-lg bg-blue-600 text-white font-bold text-xs">Buka Daftar Stok Kritis</span>
                                    <span class="px-3.5 py-2 rounded-lg bg-gray-100 text-gray-800 border border-gray-300 font-bold text-xs">Buka List Order</span>
                                </div>
                            </div>
                            <div class="px-6 py-3 bg-gray-50 border-t border-gray-200 text-[11px] text-gray-500">
                                Email ini dikirimkan secara otomatis oleh Diecast Application System (DAS) PT. Ina Forma Ultima. Mohon tidak membalas email ini.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-6 py-3.5 bg-white border-t border-gray-200 flex items-center justify-between gap-3">
                <div class="text-xs text-gray-500">
                    Pengiriman email dapat dipicu melalui tombol <strong>Request Order SPV</strong> di halaman Parts Stock.
                </div>
                <div class="flex items-center gap-2">
                    @if(auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Supervisor'))
                        <a href="{{ route('parts-stock.index', ['tab' => 'low']) }}" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition">
                            Kirim via Parts Stock
                        </a>
                    @endif
                    <button type="button" @click="showEmailPreviewModal = false" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    </div>

    <!-- Micro-Script: Realtime Clock & 3-Hour Critical Stock Reminder -->
    <script>
        function criticalStockReminder(config) {
            const THREE_HOURS_MS = 3 * 60 * 60 * 1000;
            const storageKey = `das_critical_stock_next_at_u${config.userId}`;

            return {
                isOpen: false,
                showEmailPreviewModal: false,
                activeModalTab: 'critical',
                justLoggedIn: Boolean(config.justLoggedIn),
                isLoading: false,
                isBulkOrdering: false,
                confirmOrderAll: false,
                endpoints: config.endpoints,
                csrfToken: config.csrfToken,

                items: config.initial.items || [],
                recentOrders: config.initial.recent_orders || [],
                procurementSummary: config.initial.procurement_summary || {
                    requested: 0,
                    ordered: 0,
                    received_recent: 0,
                    total_active_orders: 0
                },
                unhandledCount: Number(config.initial.unhandled_count || 0),
                orderedCount: Number(config.initial.ordered_count || 0),
                lowStockTotal: Number(config.initial.low_stock_total || 0),
                safeStockTotal: Number(config.initial.safe_stock_total || 0),
                canManageStock: Boolean(config.initial.can_manage_stock),

                search: '',
                stockFilter: 'all',
                visibleLimit: 30,

                editingId: null,
                reviseStockValue: 3,
                reviseReason: '',
                busyId: null,
                busyAction: null,

                feedbackMessage: '',
                feedbackType: 'success',
                timerId: null,

                get zeroStockCount() {
                    return this.items.filter(i => i.current_stock <= 0).length;
                },

                get oneTwoStockCount() {
                    return this.items.filter(i => i.current_stock > 0 && i.current_stock <= 2).length;
                },

                get filteredItems() {
                    const q = this.search.trim().toLowerCase();
                    return this.items.filter(item => {
                        if (this.stockFilter === 'zero' && item.current_stock > 0) return false;
                        if (this.stockFilter === 'one_two' && (item.current_stock <= 0 || item.current_stock > 2)) return false;
                        if (!q) return true;
                        const haystack = [
                            item.part_code,
                            item.name,
                            item.category,
                            item.mold_name,
                            item.kode_mold
                        ].filter(Boolean).join(' ').toLowerCase();
                        return haystack.includes(q);
                    });
                },

                get visibleItems() {
                    return this.filteredItems.slice(0, this.visibleLimit);
                },

                formatNumber(val) {
                    return new Intl.NumberFormat('en-US').format(Number(val || 0));
                },

                init() {
                    if (this.lowStockTotal === 0) {
                        localStorage.removeItem(storageKey);
                    } else if (this.justLoggedIn) {
                        // Setiap kali user baru login, langsung tampilkan notifikasi stok kritis & update status pengadaan
                        this.activeModalTab = this.unhandledCount > 0 ? 'critical' : 'procurement';
                        this.isOpen = true;
                    } else if (this.unhandledCount > 0) {
                        const nextAt = Number(localStorage.getItem(storageKey) || 0);
                        if (!nextAt || Date.now() >= nextAt) {
                            this.activeModalTab = 'critical';
                            this.isOpen = true;
                        }
                    }

                    // Cek otomatis setiap 60 detik saat halaman Dashboard tetap terbuka
                    this.timerId = setInterval(() => {
                        if (this.isOpen) return;
                        const nextAt = Number(localStorage.getItem(storageKey) || 0);
                        if (nextAt > 0 && Date.now() >= nextAt) {
                            this.refreshAlerts(true);
                        }
                    }, 60 * 1000);
                },

                openModalManual(tab = 'critical') {
                    this.feedbackMessage = '';
                    this.confirmOrderAll = false;
                    this.activeModalTab = tab;
                    this.isOpen = true;
                },

                closeModal() {
                    this.isOpen = false;
                    this.editingId = null;
                    this.confirmOrderAll = false;
                    if (this.unhandledCount > 0) {
                        localStorage.setItem(storageKey, String(Date.now() + THREE_HOURS_MS));
                    } else {
                        localStorage.removeItem(storageKey);
                    }
                },

                applyPayload(payload) {
                    this.items = payload.items || [];
                    this.recentOrders = payload.recent_orders || [];
                    this.procurementSummary = payload.procurement_summary || this.procurementSummary;
                    this.unhandledCount = Number(payload.unhandled_count || 0);
                    this.orderedCount = Number(payload.ordered_count || 0);
                    this.lowStockTotal = Number(payload.low_stock_total || 0);
                    this.safeStockTotal = Number(payload.safe_stock_total || 0);
                    this.canManageStock = Boolean(payload.can_manage_stock);

                    if (this.unhandledCount === 0) {
                        localStorage.removeItem(storageKey);
                        this.confirmOrderAll = false;
                    }
                },

                async refreshAlerts(autoOpenIfCritical = false) {
                    this.isLoading = true;
                    try {
                        const res = await fetch(this.endpoints.fetch, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!res.ok) throw new Error('Gagal memuat data stok kritis.');
                        const payload = await res.json();
                        this.applyPayload(payload);
                        if (autoOpenIfCritical && this.unhandledCount > 0) {
                            this.isOpen = true;
                        }
                    } catch (e) {
                        if (!autoOpenIfCritical) {
                            this.feedbackType = 'error';
                            this.feedbackMessage = e.message || 'Terjadi kesalahan saat menyegarkan data.';
                        }
                    } finally {
                        this.isLoading = false;
                    }
                },

                toggleRevise(item) {
                    if (this.editingId === item.id) {
                        this.editingId = null;
                        return;
                    }
                    this.editingId = item.id;
                    this.reviseStockValue = Math.max(3, Number(item.current_stock || 0) + 1);
                    this.reviseReason = '';
                },

                async submitRevise(item) {
                    if (this.reviseStockValue === '' || Number(this.reviseStockValue) < 0) {
                        this.feedbackType = 'error';
                        this.feedbackMessage = 'Masukkan angka stok yang valid (>= 0).';
                        return;
                    }

                    this.busyId = item.id;
                    this.busyAction = 'revise';
                    this.feedbackMessage = '';
                    try {
                        const res = await fetch(`${this.endpoints.reviseBase}/${item.id}/revise`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                current_stock: Number(this.reviseStockValue),
                                adjustment_reason: this.reviseReason
                            })
                        });
                        const json = await res.json();
                        if (!res.ok) throw new Error(json.message || 'Gagal merevisi stok.');
                        this.applyPayload(json.data);
                        this.editingId = null;
                        this.feedbackType = 'success';
                        this.feedbackMessage = json.message;
                    } catch (e) {
                        this.feedbackType = 'error';
                        this.feedbackMessage = e.message || 'Gagal menyimpan revisi stok.';
                    } finally {
                        this.busyId = null;
                        this.busyAction = null;
                    }
                },

                async markAsOrdered(item) {
                    this.busyId = item.id;
                    this.busyAction = 'order';
                    this.feedbackMessage = '';
                    try {
                        const res = await fetch(`${this.endpoints.reviseBase}/${item.id}/order`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({})
                        });
                        const json = await res.json();
                        if (!res.ok) throw new Error(json.message || 'Gagal memasukkan item ke List Order.');
                        this.applyPayload(json.data);
                        if (this.editingId === item.id) this.editingId = null;
                        this.feedbackType = 'success';
                        this.feedbackMessage = json.message;
                    } catch (e) {
                        this.feedbackType = 'error';
                        this.feedbackMessage = e.message || 'Gagal memasukkan item ke List Order.';
                    } finally {
                        this.busyId = null;
                        this.busyAction = null;
                    }
                },

                async markAllOrdered() {
                    this.isBulkOrdering = true;
                    this.feedbackMessage = '';
                    try {
                        const res = await fetch(this.endpoints.orderAll, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({})
                        });
                        const json = await res.json();
                        if (!res.ok) throw new Error(json.message || 'Gagal memproses List Order massal.');
                        this.applyPayload(json.data);
                        this.confirmOrderAll = false;
                        this.feedbackType = 'success';
                        this.feedbackMessage = json.message;
                    } catch (e) {
                        this.feedbackType = 'error';
                        this.feedbackMessage = e.message || 'Gagal memproses List Order massal.';
                    } finally {
                        this.isBulkOrdering = false;
                    }
                }
            };
        }

        document.addEventListener("DOMContentLoaded", function() {
            function updateClock() {
                const now = new Date();
                const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                
                const dayName = days[now.getDay()];
                const day = String(now.getDate()).padStart(2, '0');
                const month = months[now.getMonth()];
                const year = now.getFullYear();
                
                const h = String(now.getHours()).padStart(2, '0');
                const m = String(now.getMinutes()).padStart(2, '0');
                const s = String(now.getSeconds()).padStart(2, '0');
                
                const clockElement = document.getElementById('realtimeClock');
                if (clockElement) {
                    clockElement.innerText = `${dayName}, ${day} ${month} ${year} · ${h}:${m}:${s} WIB`;
                }
            }
            setInterval(updateClock, 1000);
            updateClock();
        });
    </script>
</x-app-layout>