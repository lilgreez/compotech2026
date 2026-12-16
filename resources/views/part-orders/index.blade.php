<x-app-layout>
    <x-slot name="title">DAS - List Order Spare Parts</x-slot>

    @php
        $partOptions = $availableParts->map(function ($p) {
            return [
                'id' => $p->id,
                'part_code' => $p->part_code ?: '-',
                'name' => $p->name,
                'mold_name' => $p->dieset?->name,
                'stock' => (int) $p->current_stock,
            ];
        })->values();
    @endphp

    <div
        class="max-w-7xl mx-auto space-y-6"
        x-data="partOrderManager({
            parts: @js($partOptions),
            baseUrl: @js(url('/part-orders'))
        })"
        @keydown.escape.window="closeAllModals()"
    >
        <!-- Header Card -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-gray-900 tracking-tight">List Order Spare Parts</h1>
                    <p class="text-xs text-gray-500 mt-1">
                        Kelola daftar pengadaan spare part kritis dari reminder Dashboard maupun input manual, beserta status PO dan penerimaan stok.
                    </p>
                </div>

                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                    <a href="{{ route('parts-stock.index', ['tab' => 'low']) }}" class="h-9 px-3.5 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                        <svg class="w-3.5 h-3.5 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        <span>Parts Stock</span>
                    </a>
                    <button
                        type="button"
                        @click="openCreateModal()"
                        class="h-9 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah Order</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Flash Alerts -->
        @if (session('success'))
            <div class="bg-emerald-50 text-emerald-800 px-4 py-3.5 rounded-xl text-sm font-medium border border-emerald-200 flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-50 text-red-800 px-4 py-3.5 rounded-xl text-sm font-medium border border-red-200 flex items-center gap-3">
                <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-50 text-red-800 px-4 py-3.5 rounded-xl text-xs border border-red-200">
                <p class="font-bold mb-1">Periksa kembali input Anda:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 4 KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total List Order</p>
                        <h3 class="text-2xl font-bold text-gray-900 mt-1 tabular-nums">{{ number_format($totalOrders) }}</h3>
                        <p class="text-xs text-gray-500 mt-1">Seluruh catatan permintaan</p>
                    </div>
                    <div class="p-3 bg-slate-100 rounded-lg text-slate-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Requested (Menunggu PO)</p>
                        <h3 class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ number_format($requestedCount) }}</h3>
                        <p class="text-xs text-amber-700 mt-1">Perlu diproses purchasing</p>
                    </div>
                    <div class="p-3 bg-amber-50 rounded-lg text-amber-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Ordered (Dalam Proses)</p>
                        <h3 class="text-2xl font-bold text-blue-600 mt-1 tabular-nums">{{ number_format($orderedCount) }}</h3>
                        <p class="text-xs text-blue-700 mt-1">Menunggu kedatangan barang</p>
                    </div>
                    <div class="p-3 bg-blue-50 rounded-lg text-blue-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Received (Diterima)</p>
                        <h3 class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">{{ number_format($receivedCount) }}</h3>
                        <p class="text-xs text-emerald-700 mt-1">Stok sudah ditambahkan</p>
                    </div>
                    <div class="p-3 bg-emerald-50 rounded-lg text-emerald-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Index Table Card -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <!-- Status Filter Tabs -->
            <div class="px-5 pt-4 border-b border-gray-200 bg-slate-50/70 flex flex-wrap items-center gap-1.5">
                @php
                    $tabs = [
                        'all' => ['label' => 'Semua', 'count' => $totalOrders],
                        'Requested' => ['label' => 'Requested', 'count' => $requestedCount],
                        'Ordered' => ['label' => 'Ordered', 'count' => $orderedCount],
                        'Received' => ['label' => 'Received', 'count' => $receivedCount],
                        'Cancelled' => ['label' => 'Cancelled', 'count' => $cancelledCount],
                    ];
                @endphp
                @foreach($tabs as $key => $tabMeta)
                    <a
                        href="{{ route('part-orders.index', array_filter(['status' => $key === 'all' ? null : $key, 'search' => $search ?: null, 'per_page' => $perPage])) }}"
                        class="px-3.5 py-2 text-xs font-semibold rounded-t-lg border-b-2 transition inline-flex items-center gap-1.5 {{ $statusFilter === $key ? 'border-blue-600 text-blue-700 bg-white' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-white/60' }}"
                    >
                        <span>{{ $tabMeta['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[11px] tabular-nums {{ $statusFilter === $key ? 'bg-blue-50 text-blue-700' : 'bg-gray-200/80 text-gray-600' }}">
                            {{ number_format($tabMeta['count']) }}
                        </span>
                    </a>
                @endforeach
            </div>

            <!-- Search & Per-Page Toolbar -->
            <div class="p-4 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <form method="GET" action="{{ route('part-orders.index') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 w-full">
                    @if($statusFilter !== 'all')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif

                    <div class="flex items-center gap-2 text-xs text-gray-600">
                        <span>Tampilkan</span>
                        <select name="per_page" onchange="this.form.submit()" class="h-9 border-gray-300 rounded-lg text-xs text-gray-700 bg-white focus:ring-blue-500 focus:border-blue-500">
                            @foreach([10, 15, 25, 50, 100] as $opt)
                                <option value="{{ $opt }}" {{ $perPage === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <span>baris</span>
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <div class="relative flex-1 sm:w-80">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input
                                type="text"
                                name="search"
                                value="{{ $search }}"
                                placeholder="Cari No. Order, kode part, mold, supplier, PO..."
                                class="h-9 w-full pl-9 pr-3 text-xs bg-white border border-gray-300 rounded-lg text-gray-900 focus:ring-blue-500 focus:border-blue-500"
                            >
                        </div>
                        <button type="submit" class="h-9 px-3.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold cursor-pointer transition whitespace-nowrap">
                            Cari
                        </button>
                        @if($search !== '' || $statusFilter !== 'all')
                            <a href="{{ route('part-orders.index') }}" class="h-9 px-3 bg-white hover:bg-gray-50 border border-gray-300 text-gray-600 rounded-lg text-xs font-semibold inline-flex items-center whitespace-nowrap transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Responsive Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left whitespace-nowrap">
                    <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 border-b border-gray-200 tracking-wider">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-semibold border-r border-gray-200">No. Order</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold border-r border-gray-200">Part & Mold</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold text-center border-r border-gray-200">Stok Saat Ini</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold text-center border-r border-gray-200">Qty Order</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold text-center border-r border-gray-200">Prioritas</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold border-r border-gray-200">Supplier / No. PO</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold text-center border-r border-gray-200">Status</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold border-r border-gray-200">Target / Tgl</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($orders as $order)
                            @php
                                $part = $order->part;
                                $currentStock = (int) ($part->current_stock ?? 0);
                                $isCritical = $currentStock <= 2;

                                $priorityStyle = match($order->priority) {
                                    'Urgent' => 'bg-red-50 text-red-700 border-red-200',
                                    'High' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };

                                $statusStyle = match($order->status) {
                                    'Requested' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'Ordered' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'Received' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'Cancelled' => 'bg-gray-100 text-gray-600 border-gray-200',
                                    default => 'bg-gray-100 text-gray-700 border-gray-200',
                                };

                                $orderPayload = [
                                    'id' => $order->id,
                                    'order_number' => $order->order_number,
                                    'part_code' => $part->part_code ?? '-',
                                    'part_name' => $part->name ?? 'Part Dihapus',
                                    'mold_name' => $part?->dieset?->name ?? 'Katalog Master Parts',
                                    'current_stock' => $currentStock,
                                    'stock_at_order' => (int) $order->stock_at_order,
                                    'order_qty' => (int) $order->order_qty,
                                    'priority' => $order->priority,
                                    'status' => $order->status,
                                    'supplier' => $order->supplier ?? '',
                                    'po_number' => $order->po_number ?? '',
                                    'expected_date' => $order->expected_date ? $order->expected_date->format('Y-m-d') : '',
                                    'expected_date_label' => $order->expected_date ? $order->expected_date->format('d M Y') : '-',
                                    'notes' => $order->notes ?? '',
                                    'requester' => $order->requester?->name ?? 'Sistem',
                                    'created_at_label' => $order->created_at ? $order->created_at->format('d M Y, H:i') . ' WIB' : '-',
                                    'received_at_label' => $order->received_at ? $order->received_at->format('d M Y, H:i') . ' WIB' : '-',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition {{ $isCritical && in_array($order->status, ['Requested', 'Ordered']) ? 'bg-red-50/30' : 'bg-white' }}">
                                <td class="px-4 py-3.5 border-r border-gray-100">
                                    <span class="font-mono font-bold text-gray-900">{{ $order->order_number }}</span>
                                    <div class="text-[11px] text-gray-400 mt-0.5">Oleh: {{ $order->requester?->name ?? 'Sistem' }}</div>
                                </td>

                                <td class="px-4 py-3.5 border-r border-gray-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-bold text-slate-800">{{ $part->part_code ?? '-' }}</span>
                                        <span class="font-semibold text-gray-900 max-w-[220px] truncate" title="{{ $part->name ?? '-' }}">{{ $part->name ?? 'Part Dihapus' }}</span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5">
                                        {{ $part?->dieset?->name ? 'Mold: ' . $part->dieset->name : 'Katalog Master Parts' }}
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 text-center border-r border-gray-100">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md font-semibold tabular-nums border {{ $isCritical ? 'bg-red-50 text-red-700 border-red-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                                        {{ number_format($currentStock) }} unit
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 text-center border-r border-gray-100">
                                    <span class="font-bold text-gray-900 tabular-nums">{{ number_format($order->order_qty) }}</span>
                                    <span class="text-gray-500">unit</span>
                                </td>

                                <td class="px-4 py-3.5 text-center border-r border-gray-100">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md font-semibold border {{ $priorityStyle }}">
                                        {{ $order->priority }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 border-r border-gray-100">
                                    <div class="font-medium text-gray-800">{{ $order->supplier ?: '-' }}</div>
                                    <div class="text-[11px] text-gray-500 mt-0.5">PO: {{ $order->po_number ?: '-' }}</div>
                                </td>

                                <td class="px-4 py-3.5 text-center border-r border-gray-100">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md font-semibold border {{ $statusStyle }}">
                                        {{ $order->status }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 border-r border-gray-100 text-gray-600 tabular-nums">
                                    <div class="font-medium text-gray-800">{{ $order->expected_date ? $order->expected_date->format('d M Y') : '-' }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">Dibuat: {{ $order->created_at?->format('d M Y') }}</div>
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        @if(in_array($order->status, ['Requested', 'Ordered'], true))
                                            <button
                                                type="button"
                                                @click="openReceiveModal(@js($orderPayload))"
                                                class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-semibold cursor-pointer transition"
                                                title="Tandai barang diterima dan tambahkan ke stok"
                                            >
                                                Terima
                                            </button>
                                        @endif
                                        <button
                                            type="button"
                                            @click="openDetailModal(@js($orderPayload))"
                                            class="px-2.5 py-1.5 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 rounded-lg text-[11px] font-semibold cursor-pointer transition"
                                        >
                                            Detail
                                        </button>
                                        <button
                                            type="button"
                                            @click="openEditModal(@js($orderPayload))"
                                            class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-[11px] font-semibold cursor-pointer transition"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            @click="openDeleteModal(@js($orderPayload))"
                                            class="px-2.5 py-1.5 bg-white hover:bg-red-50 border border-red-200 text-red-600 rounded-lg text-[11px] font-semibold cursor-pointer transition"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center bg-white">
                                    <div class="max-w-sm mx-auto">
                                        <div class="w-12 h-12 mx-auto rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-800">Belum ada item pada List Order</p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            @if($search !== '' || $statusFilter !== 'all')
                                                Tidak ada data yang sesuai dengan filter pencarian saat ini.
                                            @else
                                                Item yang diklik "Masuk List Order" dari Pop-up Dashboard atau ditambahkan manual akan muncul di sini.
                                            @endif
                                        </p>
                                        <div class="mt-4 flex items-center justify-center gap-2">
                                            @if($search !== '' || $statusFilter !== 'all')
                                                <a href="{{ route('part-orders.index') }}" class="px-3.5 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold">Reset Filter</a>
                                            @endif
                                            <button type="button" @click="openCreateModal()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold cursor-pointer">
                                                + Tambah Order Baru
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            @if($orders->hasPages() || $orders->total() > 0)
                <div class="px-5 py-3.5 border-t border-gray-200 bg-gray-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-gray-500">
                    <div class="tabular-nums">
                        Menampilkan <strong class="text-gray-700">{{ $orders->firstItem() ?? 0 }}</strong> sampai <strong class="text-gray-700">{{ $orders->lastItem() ?? 0 }}</strong> dari <strong class="text-gray-700">{{ number_format($orders->total()) }}</strong> order
                    </div>
                    <div>
                        {{ $orders->links() }}
                    </div>
                </div>
            @endif
        </div>

        <!-- ================================================================== -->
        <!-- MODAL 1: CREATE ORDER                                              -->
        <!-- ================================================================== -->
        <div
            x-show="showCreateModal"
            x-cloak
            style="display: none;"
            role="dialog"
            aria-modal="true"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
            @click.self="showCreateModal = false"
        >
            <div class="bg-white border border-gray-200 rounded-xl shadow-lg w-full max-w-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Tambah List Order Baru</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Buat permintaan pengadaan spare part untuk mold atau katalog gudang.</p>
                    </div>
                    <button type="button" @click="showCreateModal = false" class="w-9 h-9 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 flex items-center justify-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('part-orders.store') }}" @submit="submitting = true" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Cari & Pilih Spare Part <span class="text-red-600">*</span></label>
                        <input
                            type="text"
                            x-model="partSearch"
                            placeholder="Ketik kode part, nama part, atau nama mold untuk menyaring..."
                            class="w-full mb-2 px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        >
                        <select name="master_part_id" required class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg bg-white focus:ring-blue-500 focus:border-blue-500">
                            <option value="">-- Pilih Spare Part --</option>
                            <template x-for="p in filteredParts" :key="p.id">
                                <option :value="p.id" x-text="`[${p.part_code}] ${p.name}${p.mold_name ? ' — ' + p.mold_name : ''} (Stok: ${p.stock})`"></option>
                            </template>
                        </select>
                        <p class="text-[11px] text-gray-400 mt-1 tabular-nums">
                            Menampilkan <span x-text="filteredParts.length"></span> opsi (diurutkan dari stok terendah).
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Qty Order <span class="text-red-600">*</span></label>
                            <input type="number" name="order_qty" min="1" value="5" required class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg tabular-nums focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Prioritas <span class="text-red-600">*</span></label>
                            <select name="priority" required class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg bg-white focus:ring-blue-500 focus:border-blue-500">
                                <option value="Urgent">Urgent</option>
                                <option value="High" selected>High</option>
                                <option value="Normal">Normal</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Status Awal</label>
                            <select name="status" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg bg-white focus:ring-blue-500 focus:border-blue-500">
                                <option value="Requested" selected>Requested</option>
                                <option value="Ordered">Ordered</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Supplier</label>
                            <input type="text" name="supplier" placeholder="Nama vendor / supplier" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nomor PO / PR</label>
                            <input type="text" name="po_number" placeholder="Contoh: PO-2026-001" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Estimasi Datang</label>
                            <input type="date" name="expected_date" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan</label>
                        <textarea name="notes" rows="2" placeholder="Keterangan kebutuhan order atau referensi mesin..." class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>

                    <div class="pt-3 border-t border-gray-200 flex items-center justify-end gap-2">
                        <button type="button" @click="showCreateModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Order'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================================================================== -->
        <!-- MODAL 2: EDIT ORDER                                                -->
        <!-- ================================================================== -->
        <div
            x-show="showEditModal"
            x-cloak
            style="display: none;"
            role="dialog"
            aria-modal="true"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
            @click.self="showEditModal = false"
        >
            <div class="bg-white border border-gray-200 rounded-xl shadow-lg w-full max-w-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Edit Order <span class="font-mono text-blue-600" x-text="selected.order_number"></span></h3>
                        <p class="text-xs text-gray-500 mt-0.5" x-text="`${selected.part_code} - ${selected.part_name}`"></p>
                    </div>
                    <button type="button" @click="showEditModal = false" class="w-9 h-9 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 flex items-center justify-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form method="POST" :action="`${baseUrl}/${selected.id}`" @submit="submitting = true" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Qty Order <span class="text-red-600">*</span></label>
                            <input type="number" name="order_qty" min="1" x-model="selected.order_qty" required class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg tabular-nums focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Prioritas <span class="text-red-600">*</span></label>
                            <select name="priority" x-model="selected.priority" required class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg bg-white focus:ring-blue-500 focus:border-blue-500">
                                <option value="Urgent">Urgent</option>
                                <option value="High">High</option>
                                <option value="Normal">Normal</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Status <span class="text-red-600">*</span></label>
                            <select name="status" x-model="selected.status" required class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg bg-white focus:ring-blue-500 focus:border-blue-500">
                                <option value="Requested">Requested</option>
                                <option value="Ordered">Ordered</option>
                                <option value="Received">Received (Tambah Stok)</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Supplier</label>
                            <input type="text" name="supplier" x-model="selected.supplier" placeholder="Nama vendor / supplier" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nomor PO / PR</label>
                            <input type="text" name="po_number" x-model="selected.po_number" placeholder="Contoh: PO-2026-001" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Estimasi Datang</label>
                            <input type="date" name="expected_date" x-model="selected.expected_date" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan</label>
                        <textarea name="notes" rows="2" x-model="selected.notes" class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>

                    <div class="p-3 rounded-lg bg-blue-50 border border-blue-200 text-[11px] text-blue-800">
                        Mengubah status ke <strong>Received</strong> akan otomatis menambahkan <strong>Qty Order</strong> ke stok spare part terkait.
                    </div>

                    <div class="pt-3 border-t border-gray-200 flex items-center justify-end gap-2">
                        <button type="button" @click="showEditModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================================================================== -->
        <!-- MODAL 3: DETAIL ORDER                                              -->
        <!-- ================================================================== -->
        <div
            x-show="showDetailModal"
            x-cloak
            style="display: none;"
            role="dialog"
            aria-modal="true"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
            @click.self="showDetailModal = false"
        >
            <div class="bg-white border border-gray-200 rounded-xl shadow-lg w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Detail Order <span class="font-mono text-blue-600" x-text="selected.order_number"></span></h3>
                        <p class="text-xs text-gray-500 mt-0.5">Informasi pengadaan spare part</p>
                    </div>
                    <button type="button" @click="showDetailModal = false" class="w-9 h-9 rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 flex items-center justify-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <div class="p-6 space-y-3 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 bg-slate-50 rounded-lg border border-gray-200">
                            <p class="text-gray-500">Kode Part</p>
                            <p class="font-bold text-gray-900 mt-0.5" x-text="selected.part_code"></p>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-lg border border-gray-200">
                            <p class="text-gray-500">Status / Prioritas</p>
                            <p class="font-bold text-gray-900 mt-0.5" x-text="`${selected.status} (${selected.priority})`"></p>
                        </div>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-lg border border-gray-200">
                        <p class="text-gray-500">Nama Part & Lokasi Mold</p>
                        <p class="font-bold text-gray-900 mt-0.5" x-text="selected.part_name"></p>
                        <p class="text-gray-600 mt-0.5" x-text="selected.mold_name"></p>
                    </div>
                    <div class="grid grid-cols-3 gap-3 tabular-nums">
                        <div class="p-3 bg-slate-50 rounded-lg border border-gray-200">
                            <p class="text-gray-500">Stok Saat Order</p>
                            <p class="font-bold text-gray-900 mt-0.5" x-text="`${selected.stock_at_order} unit`"></p>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-lg border border-gray-200">
                            <p class="text-gray-500">Stok Saat Ini</p>
                            <p class="font-bold text-gray-900 mt-0.5" x-text="`${selected.current_stock} unit`"></p>
                        </div>
                        <div class="p-3 bg-blue-50 rounded-lg border border-blue-200">
                            <p class="text-blue-700">Qty Order</p>
                            <p class="font-bold text-blue-900 mt-0.5" x-text="`${selected.order_qty} unit`"></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-gray-500">Supplier</p>
                            <p class="font-semibold text-gray-900 mt-0.5" x-text="selected.supplier || '-'"></p>
                        </div>
                        <div>
                            <p class="text-gray-500">Nomor PO / PR</p>
                            <p class="font-semibold text-gray-900 mt-0.5" x-text="selected.po_number || '-'"></p>
                        </div>
                        <div>
                            <p class="text-gray-500">Target Kedatangan</p>
                            <p class="font-semibold text-gray-900 mt-0.5" x-text="selected.expected_date_label"></p>
                        </div>
                        <div>
                            <p class="text-gray-500">Diminta Oleh</p>
                            <p class="font-semibold text-gray-900 mt-0.5" x-text="selected.requester"></p>
                        </div>
                        <div>
                            <p class="text-gray-500">Tanggal Dibuat</p>
                            <p class="font-semibold text-gray-900 mt-0.5" x-text="selected.created_at_label"></p>
                        </div>
                        <div>
                            <p class="text-gray-500">Tanggal Diterima</p>
                            <p class="font-semibold text-gray-900 mt-0.5" x-text="selected.received_at_label"></p>
                        </div>
                    </div>
                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                        <p class="text-gray-500">Catatan</p>
                        <p class="text-gray-800 mt-0.5 whitespace-pre-line" x-text="selected.notes || '-'"></p>
                    </div>
                </div>
                <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-200 flex justify-end">
                    <button type="button" @click="showDetailModal = false" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- ================================================================== -->
        <!-- MODAL 4: RECEIVE ORDER (TERIMA BARANG -> TAMBAH STOK)              -->
        <!-- ================================================================== -->
        <div
            x-show="showReceiveModal"
            x-cloak
            style="display: none;"
            role="dialog"
            aria-modal="true"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
            @click.self="showReceiveModal = false"
        >
            <div class="bg-white border border-gray-200 rounded-xl shadow-lg w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-base font-bold text-gray-900">Konfirmasi Penerimaan Barang</h3>
                    <p class="text-xs text-gray-500 mt-0.5" x-text="`${selected.order_number} · ${selected.part_code} (${selected.part_name})`"></p>
                </div>
                <form method="POST" :action="`${baseUrl}/${selected.id}/receive`" @submit="submitting = true" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Jumlah Unit Diterima <span class="text-red-600">*</span></label>
                        <input type="number" name="received_qty" min="1" x-model.number="receiveQty" required class="w-full px-3 py-2 text-sm font-bold border border-gray-300 rounded-lg tabular-nums focus:ring-emerald-500 focus:border-emerald-500">
                        <p class="text-xs text-gray-500 mt-1.5 tabular-nums">
                            Stok akan berubah dari <strong x-text="selected.current_stock"></strong> unit menjadi <strong class="text-emerald-700" x-text="Number(selected.current_stock || 0) + Number(receiveQty || 0)"></strong> unit.
                        </p>
                    </div>
                    <div class="pt-3 border-t border-gray-200 flex items-center justify-end gap-2">
                        <button type="button" @click="showReceiveModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="submitting ? 'Memproses...' : 'Konfirmasi Terima (+Stok)'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================================================================== -->
        <!-- MODAL 5: DELETE CONFIRMATION                                       -->
        <!-- ================================================================== -->
        <div
            x-show="showDeleteModal"
            x-cloak
            style="display: none;"
            role="dialog"
            aria-modal="true"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
            @click.self="showDeleteModal = false"
        >
            <div class="bg-white border border-gray-200 rounded-xl shadow-lg w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-base font-bold text-gray-900">Hapus Data List Order?</h3>
                    <p class="text-xs text-gray-500 mt-0.5" x-text="`${selected.order_number} · ${selected.part_code} (${selected.part_name})`"></p>
                </div>
                <form method="POST" :action="`${baseUrl}/${selected.id}`" @submit="submitting = true" class="p-6 space-y-4">
                    @csrf
                    @method('DELETE')
                    <p class="text-xs text-gray-600 leading-relaxed">
                        Data order ini akan dihapus dari List Order. Jika stok part terkait masih kritis (&le; 2 unit) dan tidak ada order aktif lain, item tersebut akan kembali muncul pada pop-up reminder Dashboard.
                    </p>
                    <div class="pt-3 border-t border-gray-200 flex items-center justify-end gap-2">
                        <button type="button" @click="showDeleteModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="submitting ? 'Menghapus...' : 'Ya, Hapus Order'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function partOrderManager(config) {
            return {
                parts: config.parts || [],
                baseUrl: config.baseUrl,
                partSearch: '',
                submitting: false,
                showCreateModal: false,
                showEditModal: false,
                showDetailModal: false,
                showReceiveModal: false,
                showDeleteModal: false,
                receiveQty: 5,
                selected: {
                    id: null,
                    order_number: '',
                    part_code: '',
                    part_name: '',
                    mold_name: '',
                    current_stock: 0,
                    stock_at_order: 0,
                    order_qty: 5,
                    priority: 'High',
                    status: 'Requested',
                    supplier: '',
                    po_number: '',
                    expected_date: '',
                    expected_date_label: '-',
                    notes: '',
                    requester: '-',
                    created_at_label: '-',
                    received_at_label: '-',
                },

                get filteredParts() {
                    const q = this.partSearch.trim().toLowerCase();
                    if (!q) return this.parts.slice(0, 200);
                    return this.parts.filter(p => {
                        const text = [p.part_code, p.name, p.mold_name].filter(Boolean).join(' ').toLowerCase();
                        return text.includes(q);
                    }).slice(0, 200);
                },

                closeAllModals() {
                    this.showCreateModal = false;
                    this.showEditModal = false;
                    this.showDetailModal = false;
                    this.showReceiveModal = false;
                    this.showDeleteModal = false;
                },

                openCreateModal() {
                    this.submitting = false;
                    this.partSearch = '';
                    this.showCreateModal = true;
                },

                openEditModal(order) {
                    this.submitting = false;
                    this.selected = { ...order };
                    this.showEditModal = true;
                },

                openDetailModal(order) {
                    this.selected = { ...order };
                    this.showDetailModal = true;
                },

                openReceiveModal(order) {
                    this.submitting = false;
                    this.selected = { ...order };
                    this.receiveQty = Number(order.order_qty || 1);
                    this.showReceiveModal = true;
                },

                openDeleteModal(order) {
                    this.submitting = false;
                    this.selected = { ...order };
                    this.showDeleteModal = true;
                }
            };
        }
    </script>
</x-app-layout>
