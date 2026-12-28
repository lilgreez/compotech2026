<x-app-layout>
    <x-slot name="title">DAS - Pengajuan Tiket Perbaikan Mold</x-slot>

    @php
        $moldList = $molds->map(fn ($m) => [
            'id' => $m->id,
            'kode_mold' => $m->kode_mold ?: 'NO-CODE',
            'name' => $m->name,
            'cavity' => $m->cavity ?: '-',
            'status' => $m->status,
            'ownership' => $m->ownership ?: '-',
            'parts_count' => (int) $m->parts_count,
        ])->values();
    @endphp

    <div
        class="max-w-5xl mx-auto space-y-6"
        x-data="repairTicketCreateForm({
            molds: @js($moldList),
            initialMoldId: {{ (int) old('dieset_id', $selectedDiesetId) }},
            initialPartId: @js((string) old('part_id', '')),
            initialDamageType: @js((string) old('damage_type', '')),
            initialPriority: @js((string) old('priority', 'Medium')),
            initialTargetAt: @js((string) old('target_completion_at', '')),
            partsEndpointBase: @js(url('/inspections/mold-parts'))
        })"
        x-init="init()"
    >
        <!-- Header Card -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <a href="{{ route('repair-tickets.index') }}" class="w-9 h-9 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center shrink-0 transition" title="Kembali ke Daftar Tiket Perbaikan">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-gray-900 tracking-tight">Pengajuan Tiket Perbaikan Mold</h1>
                        <p class="text-xs text-gray-500 mt-0.5">Laporkan kerusakan mold untuk segera ditangani dan dipantau oleh tim maintenance.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 whitespace-nowrap">
                        Pengaju: {{ auth()->user()->name }} ({{ auth()->user()->role_name }})
                    </span>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 text-red-800 px-5 py-4 rounded-xl text-xs border border-red-200">
                <p class="font-bold mb-1">Periksa kembali data pengajuan tiket:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('repair-tickets.store') }}" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="space-y-6">
            @csrf

            <!-- BAGIAN 1: IDENTITAS MOLD & JENIS KERUSAKAN -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200 rounded-t-xl">
                    <h2 class="text-sm font-bold text-gray-900">1. Identitas Mold &amp; Jenis Kerusakan</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Pilih mold yang mengalami kendala serta klasifikasi kerusakan yang ditemukan.</p>
                </div>

                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                        <!-- Unified Autocomplete / Combobox Pilih Mold -->
                        <div class="relative" @click.away="closeDropdown()">
                            <label for="ticket-mold-combobox" class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Pilih Mold Bermasalah <span class="text-red-600">*</span>
                            </label>
                            <input type="hidden" name="dieset_id" :value="selectedMoldId">

                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>

                                <input
                                    id="ticket-mold-combobox"
                                    type="text"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    :aria-expanded="dropdownOpen.toString()"
                                    aria-controls="ticket-mold-listbox"
                                    autocomplete="off"
                                    x-model="moldSearch"
                                    @focus="openDropdown()"
                                    @input="onSearchInput()"
                                    @keydown.arrow-down.prevent="moveHighlight(1)"
                                    @keydown.arrow-up.prevent="moveHighlight(-1)"
                                    @keydown.enter.prevent="selectHighlighted()"
                                    @keydown.escape.prevent="closeDropdown()"
                                    placeholder="Ketik kode mold, nama mold, atau ownership..."
                                    class="w-full h-[38px] pl-9 pr-16 text-xs border rounded-lg bg-white transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                    :class="selectedMoldId ? 'border-blue-300 text-gray-900 font-semibold' : 'border-gray-300 text-gray-900 font-medium'"
                                >

                                <div class="absolute inset-y-0 right-0 flex items-center pr-1.5 gap-0.5">
                                    <button
                                        type="button"
                                        x-show="moldSearch.length > 0 || selectedMoldId"
                                        x-cloak
                                        style="display: none;"
                                        @click="clearMoldSelection()"
                                        aria-label="Hapus pilihan mold"
                                        class="p-1 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-md transition cursor-pointer"
                                        title="Hapus pilihan"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleDropdown()"
                                        aria-label="Buka daftar mold"
                                        class="p-1 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-md transition cursor-pointer"
                                        title="Tampilkan daftar mold"
                                    >
                                        <svg class="w-4 h-4 transition-transform duration-150" :class="dropdownOpen ? 'rotate-180 text-blue-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Selected Mold Info Strip -->
                            <div x-show="selectedMold" x-cloak style="display: none;" class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-slate-600">
                                <span class="font-mono font-bold text-blue-700 bg-blue-50 border border-blue-200 px-1.5 py-0.5 rounded" x-text="selectedMold ? selectedMold.kode_mold : ''"></span>
                                <span class="tabular-nums">Cavity: <strong class="text-slate-800" x-text="selectedMold ? selectedMold.cavity : '-'"></strong></span>
                                <span class="text-slate-300">|</span>
                                <span class="truncate max-w-[180px]" x-text="selectedMold ? selectedMold.ownership : '-'"></span>
                            </div>
                            <p x-show="!selectedMoldId && moldSearch.trim().length > 0 && !dropdownOpen" x-cloak style="display: none;" class="mt-1.5 text-[11px] text-amber-700 font-medium">
                                Pilih salah satu mold dari daftar saran di atas.
                            </p>

                            <!-- Suggestion Dropdown -->
                            <div
                                id="ticket-mold-listbox"
                                role="listbox"
                                x-show="dropdownOpen"
                                x-cloak
                                style="display: none;"
                                class="absolute left-0 right-0 mt-1.5 z-30 bg-white rounded-xl border border-gray-200 shadow-lg overflow-hidden"
                            >
                                <div class="px-3 py-2 bg-slate-50 border-b border-gray-200 flex items-center justify-between text-[11px] text-slate-500">
                                    <span x-show="moldSearch.trim() === ''">
                                        Daftar Mold (<strong class="font-mono tabular-nums text-slate-700" x-text="filteredMolds.length"></strong> tersedia)
                                    </span>
                                    <span x-show="moldSearch.trim() !== ''">
                                        Ditemukan <strong class="font-mono tabular-nums text-slate-800" x-text="filteredMolds.length"></strong> mold cocok
                                    </span>
                                    <span class="text-[10px] text-slate-400 hidden sm:inline">↑ ↓ lalu Enter</span>
                                </div>

                                <div class="max-h-72 overflow-y-auto divide-y divide-gray-100" x-ref="suggestionList">
                                    <template x-for="(m, idx) in visibleSuggestions" :key="m.id">
                                        <button
                                            type="button"
                                            role="option"
                                            :aria-selected="String(m.id) === String(selectedMoldId)"
                                            @mousedown.prevent="selectMold(m)"
                                            @mouseenter="highlightedIndex = idx"
                                            class="w-full px-3.5 py-2.5 text-left transition-colors flex items-center justify-between gap-3 cursor-pointer"
                                            :class="idx === highlightedIndex
                                                ? 'bg-blue-50 text-blue-950'
                                                : (String(m.id) === String(selectedMoldId) ? 'bg-slate-50 text-slate-900' : 'bg-white hover:bg-slate-50 text-slate-800')"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    <span class="px-1.5 py-0.5 rounded font-mono text-[11px] font-bold border shrink-0"
                                                          :class="idx === highlightedIndex ? 'bg-blue-100 text-blue-800 border-blue-200' : 'bg-slate-100 text-slate-700 border-slate-200'"
                                                          x-text="m.kode_mold">
                                                    </span>
                                                    <span class="text-xs font-semibold truncate" x-text="m.name"></span>
                                                </div>
                                                <div class="mt-0.5 flex items-center gap-2 text-[11px] text-slate-500 truncate">
                                                    <span class="truncate" x-text="m.ownership"></span>
                                                    <span class="text-slate-300">|</span>
                                                    <span class="font-mono tabular-nums shrink-0" x-text="`Cavity ${m.cavity}`"></span>
                                                </div>
                                            </div>

                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border shrink-0"
                                                  :class="m.status === 'Active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'"
                                                  x-text="m.status">
                                            </span>
                                        </button>
                                    </template>

                                    <div x-show="filteredMolds.length === 0" class="px-4 py-6 text-center text-xs text-slate-500">
                                        Tidak ditemukan mold dengan kata kunci "<strong class="text-slate-800" x-text="moldSearch"></strong>".
                                    </div>
                                </div>

                                <div x-show="filteredMolds.length > suggestionLimit" class="px-3.5 py-2 bg-slate-50 border-t border-gray-200 flex items-center justify-between text-[11px] text-slate-500">
                                    <span>
                                        Menampilkan <strong class="font-mono tabular-nums text-slate-700" x-text="visibleSuggestions.length"></strong> dari <strong class="font-mono tabular-nums text-slate-700" x-text="filteredMolds.length"></strong> mold
                                    </span>
                                    <button type="button" @mousedown.prevent="suggestionLimit += 20" class="text-blue-600 hover:text-blue-800 font-semibold cursor-pointer">
                                        Tampilkan lebih banyak
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Jenis Kerusakan -->
                        <div>
                            <label for="damage-type-select" class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Jenis Kerusakan <span class="text-red-600">*</span>
                            </label>
                            <select
                                id="damage-type-select"
                                name="damage_type"
                                x-model="damageType"
                                required
                                class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                            >
                                <option value="">Pilih Jenis Kerusakan</option>
                                @foreach($damageTypes as $dt)
                                    <option value="{{ $dt }}">{{ $dt }}</option>
                                @endforeach
                                <option value="__custom__">Lainnya (Ketik Manual)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Custom Damage Type Input -->
                    <div x-show="damageType === '__custom__'" x-cloak style="display: none;">
                        <label for="damage-type-custom" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Ketik Jenis Kerusakan Lainnya <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="damage-type-custom"
                            type="text"
                            name="damage_type_custom"
                            value="{{ old('damage_type_custom') }}"
                            :required="damageType === '__custom__'"
                            placeholder="Contoh: Keretakan pada core insert cavity 4..."
                            class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>

                    <!-- Optional Specific Part Selector (auto-populated when mold is selected) -->
                    <div x-show="selectedMoldId" x-cloak style="display: none;">
                        <label for="ticket-part-select" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Komponen / Part Spesifik Terdampak (Opsional)
                        </label>
                        <select
                            id="ticket-part-select"
                            name="part_id"
                            x-model="selectedPartId"
                            :disabled="loadingParts"
                            class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 disabled:bg-gray-50 disabled:text-gray-400"
                        >
                            <option value="" x-text="loadingParts ? 'Memuat komponen mold...' : 'Umum / Seluruh Mold (Tidak spesifik 1 part)'"></option>
                            <template x-for="part in moldParts" :key="part.id">
                                <option :value="String(part.id)" x-text="`[${part.part_code}] ${part.name} (${part.category} - Cavity ${part.cavity_number})`"></option>
                            </template>
                        </select>
                    </div>
                </div>
            </div>

            <!-- BAGIAN 2: URGENSI, TARGET WAKTU & PENUGASAN -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200 rounded-t-xl">
                    <h2 class="text-sm font-bold text-gray-900">2. Tingkat Urgensi, Estimasi Waktu &amp; Penugasan</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Urutan pengerjaan di antrian maintenance diprioritaskan berdasarkan tingkat urgensi perbaikan.</p>
                </div>

                <div class="p-6 space-y-5">
                    <!-- Tingkat Urgensi -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-2">
                            Tingkat Urgensi Kerusakan <span class="text-red-600">*</span>
                        </label>
                        <input type="hidden" name="priority" :value="priority">

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3" role="group" aria-label="Tingkat urgensi kerusakan">
                            <button
                                type="button"
                                @click="priority = 'Low'"
                                :aria-pressed="(priority === 'Low').toString()"
                                class="rounded-xl p-3.5 border text-left transition cursor-pointer"
                                :class="priority === 'Low' ? 'border-slate-700 bg-slate-50 ring-2 ring-slate-200' : 'border-gray-200 bg-white hover:bg-gray-50'"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-800">Low</span>
                                    <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center" :class="priority === 'Low' ? 'border-slate-700 bg-slate-700' : 'border-gray-300'">
                                        <span x-show="priority === 'Low'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-1">Dapat dijadwalkan rutin</p>
                            </button>

                            <button
                                type="button"
                                @click="priority = 'Medium'"
                                :aria-pressed="(priority === 'Medium').toString()"
                                class="rounded-xl p-3.5 border text-left transition cursor-pointer"
                                :class="priority === 'Medium' ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-100' : 'border-gray-200 bg-white hover:bg-gray-50'"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-blue-700">Medium</span>
                                    <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center" :class="priority === 'Medium' ? 'border-blue-600 bg-blue-600' : 'border-gray-300'">
                                        <span x-show="priority === 'Medium'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-1">Penanganan standar shift</p>
                            </button>

                            <button
                                type="button"
                                @click="priority = 'High'"
                                :aria-pressed="(priority === 'High').toString()"
                                class="rounded-xl p-3.5 border text-left transition cursor-pointer"
                                :class="priority === 'High' ? 'border-amber-600 bg-amber-50/60 ring-2 ring-amber-100' : 'border-gray-200 bg-white hover:bg-gray-50'"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-amber-700">High</span>
                                    <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center" :class="priority === 'High' ? 'border-amber-600 bg-amber-600' : 'border-gray-300'">
                                        <span x-show="priority === 'High'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    </span>
                                </div>
                                <p class="text-[11px] text-amber-700 mt-1">Perlu segera ditangani</p>
                            </button>

                            <button
                                type="button"
                                @click="priority = 'Urgent'"
                                :aria-pressed="(priority === 'Urgent').toString()"
                                class="rounded-xl p-3.5 border text-left transition cursor-pointer"
                                :class="priority === 'Urgent' ? 'border-red-600 bg-red-50/60 ring-2 ring-red-100' : 'border-gray-200 bg-white hover:bg-gray-50'"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-red-700">Urgent</span>
                                    <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center" :class="priority === 'Urgent' ? 'border-red-600 bg-red-600' : 'border-gray-300'">
                                        <span x-show="priority === 'Urgent'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    </span>
                                </div>
                                <p class="text-[11px] text-red-600 mt-1">Mesin stop / kritis</p>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                        <!-- Classic Laravel Date & Time Picker for Estimasi / Target Selesai -->
                        <div class="relative" @click.away="closeDatePicker()" @keydown.escape.window="closeDatePicker()">
                            <label for="target-date-trigger" class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Estimasi / Target Waktu Selesai (Opsional)
                            </label>
                            <input type="hidden" name="target_completion_at" :value="targetDateValue">

                            <button
                                id="target-date-trigger"
                                type="button"
                                @click="toggleDatePicker()"
                                :aria-expanded="datePickerOpen.toString()"
                                aria-haspopup="dialog"
                                class="w-full h-[38px] px-3 text-xs border rounded-lg bg-white flex items-center justify-between gap-2 text-left transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                :class="datePickerOpen ? 'border-blue-600 ring-2 ring-blue-500/20' : (targetDateValue ? 'border-gray-300 text-gray-900 hover:border-gray-400' : 'border-gray-300 text-gray-400 hover:border-gray-400')"
                            >
                                <span class="flex items-center gap-2 min-w-0 truncate">
                                    <svg class="w-4 h-4 shrink-0" :class="targetDateValue ? 'text-gray-500' : 'text-gray-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    <span class="font-medium tabular-nums truncate" x-text="formattedTargetDate || 'Pilih tanggal & jam target selesai...'"></span>
                                </span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform duration-150" :class="datePickerOpen ? 'rotate-180 text-blue-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <p class="text-[11px] text-gray-400 mt-1">Opsional saat pengajuan, dapat ditetapkan atau diubah oleh Supervisi.</p>

                            <!-- Date & Time Popover -->
                            <div
                                x-show="datePickerOpen"
                                x-cloak
                                style="display: none;"
                                role="dialog"
                                aria-label="Pilih Estimasi Target Selesai"
                                class="absolute left-0 mt-1.5 z-30 w-[320px] sm:w-[416px] bg-white rounded-xl border border-gray-200 shadow-lg overflow-hidden"
                            >
                                <div class="flex flex-col sm:flex-row">
                                    <!-- Calendar Grid -->
                                    <div class="flex-1 p-3.5">
                                        <div class="flex items-center justify-between gap-1.5 mb-3">
                                            <button type="button" @click="prevMonth()" aria-label="Bulan sebelumnya" class="w-7 h-7 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center transition cursor-pointer shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                                            </button>

                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <select x-model.number="calMonth" aria-label="Pilih bulan" class="h-7 pl-2 pr-6 py-0 text-xs font-semibold text-gray-800 bg-white border border-gray-200 rounded-lg focus:ring-blue-500 focus:border-blue-600 cursor-pointer">
                                                    @foreach(['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $mIdx => $mName)
                                                        <option value="{{ $mIdx }}">{{ $mName }}</option>
                                                    @endforeach
                                                </select>
                                                <select x-model.number="calYear" aria-label="Pilih tahun" class="h-7 pl-2 pr-6 py-0 text-xs font-semibold font-mono tabular-nums text-gray-800 bg-white border border-gray-200 rounded-lg focus:ring-blue-500 focus:border-blue-600 cursor-pointer">
                                                    @for($yr = (int) date('Y') - 2; $yr <= (int) date('Y') + 3; $yr++)
                                                        <option value="{{ $yr }}">{{ $yr }}</option>
                                                    @endfor
                                                </select>
                                            </div>

                                            <button type="button" @click="nextMonth()" aria-label="Bulan berikutnya" class="w-7 h-7 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center transition cursor-pointer shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-7 mb-1">
                                            <template x-for="dayLabel in ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']" :key="dayLabel">
                                                <div class="h-7 flex items-center justify-center text-[11px] font-semibold text-gray-500" x-text="dayLabel"></div>
                                            </template>
                                        </div>

                                        <div class="grid grid-cols-7 gap-0.5">
                                            <template x-for="cell in calendarCells" :key="cell.key">
                                                <button
                                                    type="button"
                                                    @click="selectCalendarDate(cell)"
                                                    class="h-8 w-full rounded-lg text-xs tabular-nums flex items-center justify-center transition cursor-pointer"
                                                    :class="cell.isSelected
                                                        ? 'bg-blue-600 text-white font-bold'
                                                        : (cell.isToday
                                                            ? 'border border-blue-300 bg-blue-50 text-blue-700 font-bold hover:bg-blue-100'
                                                            : (cell.inMonth
                                                                ? 'text-gray-800 font-medium hover:bg-gray-100'
                                                                : 'text-gray-300 hover:bg-gray-50 hover:text-gray-500'))"
                                                    x-text="cell.day"
                                                ></button>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Classic Time Picker -->
                                    <div class="w-full sm:w-[144px] border-t sm:border-t-0 sm:border-l border-gray-200 bg-slate-50/70 p-3.5">
                                        <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 mb-1">Waktu (WIB)</div>
                                        <div class="px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-center font-mono font-bold text-base text-gray-900 tabular-nums">
                                            <span x-text="selectedDate ? `${pad2(selectedHour)}:${pad2(selectedMinute)}` : '--:--'"></span>
                                        </div>

                                        <div class="grid grid-cols-2 gap-1.5 mt-3">
                                            <div>
                                                <label class="block text-[10px] font-semibold text-gray-500 mb-1">Jam</label>
                                                <select x-model.number="selectedHour" @change="ensureDateSelected()" aria-label="Pilih jam" class="w-full h-8 px-1.5 text-xs font-mono font-semibold tabular-nums text-gray-800 bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-600 cursor-pointer">
                                                    @for($h = 0; $h < 24; $h++)
                                                        <option value="{{ $h }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>
                                                    @endfor
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-semibold text-gray-500 mb-1">Menit</label>
                                                <select x-model.number="selectedMinute" @change="ensureDateSelected()" aria-label="Pilih menit" class="w-full h-8 px-1.5 text-xs font-mono font-semibold tabular-nums text-gray-800 bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-600 cursor-pointer">
                                                    @for($m = 0; $m < 60; $m++)
                                                        <option value="{{ $m }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>
                                                    @endfor
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="px-3.5 py-2.5 bg-gray-50 border-t border-gray-200 flex items-center justify-between gap-2">
                                    <button type="button" @click="clearDatePicker()" class="px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition cursor-pointer">
                                        Hapus
                                    </button>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="setTodayNow()" class="px-2.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg transition cursor-pointer">
                                            Hari ini
                                        </button>
                                        <button type="button" @click="closeDatePicker()" class="px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition cursor-pointer">
                                            Selesai
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Penugasan Teknisi (Supervisi) -->
                        @if($canSupervise)
                            <div>
                                <label for="technician-name" class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    Tugaskan ke Teknisi (Supervisi) <span class="font-normal text-gray-400">(Opsional)</span>
                                </label>
                                <input
                                    id="technician-name"
                                    type="text"
                                    name="technician_name"
                                    list="technician-suggestions"
                                    value="{{ old('technician_name') }}"
                                    placeholder="Ketik nama teknisi (kosongkan jika masuk antrian Open)..."
                                    class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 placeholder:text-gray-400"
                                >
                                <datalist id="technician-suggestions">
                                    @foreach($technicians as $tech)
                                        <option value="{{ $tech->name }}"></option>
                                    @endforeach
                                </datalist>
                                <p class="text-[11px] text-gray-400 mt-1">Opsional. Jika nama teknisi diisi, status tiket otomatis menjadi In Progress.</p>
                            </div>
                        @else
                            <div class="p-3.5 rounded-lg bg-blue-50 border border-blue-200 text-xs text-blue-800 mt-5">
                                Penugasan teknisi dan penetapan target waktu akhir akan diatur oleh Supervisi setelah tiket masuk ke antrian.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- BAGIAN 3: DESKRIPSI KERUSAKAN & FOTO BUKTI -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900">3. Detail Kerusakan &amp; Foto Bukti</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Uraikan kondisi aktual kerusakan dan lampirkan foto bila tersedia untuk mempercepat analisa teknisi.</p>
                </div>

                <div class="p-6 space-y-5">
                    <div>
                        <label for="issue-description" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Deskripsi Gejala / Detail Kerusakan <span class="text-red-600">*</span>
                        </label>
                        <textarea
                            id="issue-description"
                            name="issue_description"
                            required
                            rows="4"
                            placeholder="Jelaskan secara spesifik kerusakan, komponen yang patah atau aus, posisi cavity, dan kondisi mesin saat kejadian..."
                            class="w-full px-3 py-2.5 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 placeholder:text-gray-400"
                        >{{ old('issue_description') }}</textarea>
                    </div>

                    <div>
                        <label for="evidence-photo" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Upload Foto Bukti Kerusakan (Opsional)
                        </label>
                        <input
                            id="evidence-photo"
                            type="file"
                            name="evidence_photo"
                            accept="image/*"
                            @change="handleFileChange($event)"
                            class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Format: JPG, PNG, WEBP. Maksimal ukuran 3 MB.</p>

                        <template x-if="previewUrl">
                            <div class="mt-3 p-2 bg-gray-50 rounded-lg border border-gray-200 inline-flex flex-col gap-1.5">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-[11px] font-semibold text-gray-600">Preview Foto Bukti</span>
                                    <button type="button" @click="clearPhoto()" class="text-[11px] font-semibold text-red-600 hover:text-red-800 cursor-pointer">Hapus Foto</button>
                                </div>
                                <img :src="previewUrl" alt="Preview foto bukti kerusakan" class="h-32 w-auto rounded object-cover border border-gray-300">
                            </div>
                        </template>
                    </div>

                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-gray-500">
                            Tiket akan tercatat otomatis atas nama <strong class="text-gray-800">{{ auth()->user()->name }}</strong>.
                        </p>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('repair-tickets.index') }}" class="px-4 py-2.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold transition">
                                Batal
                            </a>
                            <button
                                type="submit"
                                :disabled="submitting || !selectedMoldId"
                                class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition"
                            >
                                <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                <span x-text="submitting ? 'Mengirim Tiket...' : 'Kirim Tiket Perbaikan'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        function repairTicketCreateForm(config) {
            return {
                molds: config.molds || [],
                moldSearch: '',
                selectedMoldId: config.initialMoldId ? String(config.initialMoldId) : '',
                selectedPartId: config.initialPartId || '',
                damageType: config.initialDamageType || '',
                priority: config.initialPriority || 'Medium',
                dropdownOpen: false,
                highlightedIndex: 0,
                suggestionLimit: 10,
                partsEndpointBase: config.partsEndpointBase,
                loadingParts: false,
                moldParts: [],
                datePickerOpen: false,
                selectedDate: null,
                selectedHour: 17,
                selectedMinute: 0,
                calYear: new Date().getFullYear(),
                calMonth: new Date().getMonth(),
                shortMonthNames: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                previewUrl: null,
                submitting: false,

                get selectedMold() {
                    if (!this.selectedMoldId) return null;
                    return this.molds.find(m => String(m.id) === String(this.selectedMoldId)) || null;
                },

                get filteredMolds() {
                    const q = this.moldSearch.trim().toLowerCase();
                    if (!q) return this.molds;
                    if (this.selectedMold && q === this.formatMoldLabel(this.selectedMold).toLowerCase()) {
                        return this.molds;
                    }
                    const tokens = q.split(/\s+/).filter(Boolean);
                    return this.molds
                        .filter(m => {
                            const hay = `${m.kode_mold} ${m.name} ${m.ownership}`.toLowerCase();
                            return tokens.every(t => hay.includes(t));
                        })
                        .sort((a, b) => {
                            const aCode = (a.kode_mold || '').toLowerCase();
                            const bCode = (b.kode_mold || '').toLowerCase();
                            const aName = (a.name || '').toLowerCase();
                            const bName = (b.name || '').toLowerCase();
                            const aScore = (aCode.startsWith(q) ? 3 : (aName.startsWith(q) ? 2 : (aName.includes(q) ? 1 : 0)));
                            const bScore = (bCode.startsWith(q) ? 3 : (bName.startsWith(q) ? 2 : (bName.includes(q) ? 1 : 0)));
                            if (bScore !== aScore) return bScore - aScore;
                            return (a.status === 'Active' ? 0 : 1) - (b.status === 'Active' ? 0 : 1);
                        });
                },

                get visibleSuggestions() {
                    return this.filteredMolds.slice(0, this.suggestionLimit);
                },

                formatMoldLabel(m) {
                    if (!m) return '';
                    return m.kode_mold && m.kode_mold !== 'NO-CODE'
                        ? `[${m.kode_mold}] ${m.name}`
                        : m.name;
                },

                openDropdown() {
                    this.datePickerOpen = false;
                    this.dropdownOpen = true;
                    this.highlightedIndex = 0;
                    this.suggestionLimit = 10;
                },

                closeDropdown() {
                    this.dropdownOpen = false;
                },

                toggleDropdown() {
                    if (this.dropdownOpen) this.closeDropdown();
                    else this.openDropdown();
                },

                onSearchInput() {
                    this.dropdownOpen = true;
                    this.highlightedIndex = 0;
                    this.suggestionLimit = 10;
                    if (this.selectedMold && this.moldSearch.trim() !== this.formatMoldLabel(this.selectedMold)) {
                        this.selectedMoldId = '';
                        this.selectedPartId = '';
                        this.moldParts = [];
                    }
                },

                moveHighlight(step) {
                    if (!this.dropdownOpen) {
                        this.openDropdown();
                        return;
                    }
                    const len = this.visibleSuggestions.length;
                    if (len === 0) return;
                    this.highlightedIndex = (this.highlightedIndex + step + len) % len;
                    this.$nextTick(() => {
                        const list = this.$refs.suggestionList;
                        const options = list ? list.querySelectorAll('[role="option"]') : [];
                        const activeEl = options[this.highlightedIndex];
                        if (activeEl && typeof activeEl.scrollIntoView === 'function') {
                            activeEl.scrollIntoView({ block: 'nearest' });
                        }
                    });
                },

                selectHighlighted() {
                    if (!this.dropdownOpen) {
                        this.openDropdown();
                        return;
                    }
                    const item = this.visibleSuggestions[this.highlightedIndex];
                    if (item) this.selectMold(item);
                },

                selectMold(mold) {
                    this.selectedMoldId = String(mold.id);
                    this.moldSearch = this.formatMoldLabel(mold);
                    this.selectedPartId = '';
                    this.dropdownOpen = false;
                    this.loadMoldParts();
                },

                clearMoldSelection() {
                    this.selectedMoldId = '';
                    this.selectedPartId = '';
                    this.moldSearch = '';
                    this.moldParts = [];
                    this.openDropdown();
                    this.$nextTick(() => {
                        const el = document.getElementById('ticket-mold-combobox');
                        if (el) el.focus();
                    });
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
                        this.moldParts = json.parts || [];
                    } catch (e) {
                        this.moldParts = [];
                    } finally {
                        this.loadingParts = false;
                    }
                },

                pad2(n) {
                    return String(Number(n || 0)).padStart(2, '0');
                },

                get targetDateValue() {
                    if (!this.selectedDate) return '';
                    return `${this.selectedDate}T${this.pad2(this.selectedHour)}:${this.pad2(this.selectedMinute)}`;
                },

                get formattedTargetDate() {
                    if (!this.selectedDate) return '';
                    const parts = this.selectedDate.split('-');
                    if (parts.length !== 3) return this.selectedDate;
                    const y = Number(parts[0]);
                    const m = Number(parts[1]) - 1;
                    const d = Number(parts[2]);
                    return `${this.pad2(d)} ${this.shortMonthNames[m] || ''} ${y}, ${this.pad2(this.selectedHour)}:${this.pad2(this.selectedMinute)} WIB`;
                },

                get calendarCells() {
                    const firstDay = new Date(this.calYear, this.calMonth, 1);
                    const startOffset = firstDay.getDay();
                    const startDate = new Date(this.calYear, this.calMonth, 1 - startOffset);
                    const now = new Date();
                    const todayKey = `${now.getFullYear()}-${this.pad2(now.getMonth() + 1)}-${this.pad2(now.getDate())}`;
                    const cells = [];

                    for (let i = 0; i < 42; i++) {
                        const d = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate() + i);
                        const iso = `${d.getFullYear()}-${this.pad2(d.getMonth() + 1)}-${this.pad2(d.getDate())}`;
                        cells.push({
                            key: iso,
                            iso,
                            day: d.getDate(),
                            year: d.getFullYear(),
                            month: d.getMonth(),
                            inMonth: d.getMonth() === this.calMonth,
                            isToday: iso === todayKey,
                            isSelected: iso === this.selectedDate
                        });
                    }
                    return cells;
                },

                parseInitialDate(raw) {
                    if (!raw || typeof raw !== 'string') return;
                    const match = raw.match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/);
                    if (!match) return;
                    this.selectedDate = `${match[1]}-${match[2]}-${match[3]}`;
                    this.calYear = Number(match[1]);
                    this.calMonth = Number(match[2]) - 1;
                    this.selectedHour = Number(match[4]);
                    this.selectedMinute = Number(match[5]);
                },

                toggleDatePicker() {
                    this.datePickerOpen = !this.datePickerOpen;
                    if (this.datePickerOpen) this.dropdownOpen = false;
                },

                closeDatePicker() {
                    this.datePickerOpen = false;
                },

                prevMonth() {
                    if (this.calMonth === 0) {
                        this.calMonth = 11;
                        this.calYear -= 1;
                    } else {
                        this.calMonth -= 1;
                    }
                },

                nextMonth() {
                    if (this.calMonth === 11) {
                        this.calMonth = 0;
                        this.calYear += 1;
                    } else {
                        this.calMonth += 1;
                    }
                },

                selectCalendarDate(cell) {
                    this.selectedDate = cell.iso;
                    this.calYear = cell.year;
                    this.calMonth = cell.month;
                },

                ensureDateSelected() {
                    if (!this.selectedDate) {
                        const now = new Date();
                        this.selectedDate = `${now.getFullYear()}-${this.pad2(now.getMonth() + 1)}-${this.pad2(now.getDate())}`;
                        this.calYear = now.getFullYear();
                        this.calMonth = now.getMonth();
                    }
                },

                setTodayNow() {
                    const now = new Date();
                    this.selectedDate = `${now.getFullYear()}-${this.pad2(now.getMonth() + 1)}-${this.pad2(now.getDate())}`;
                    this.calYear = now.getFullYear();
                    this.calMonth = now.getMonth();
                    this.selectedHour = now.getHours();
                    this.selectedMinute = now.getMinutes();
                },

                clearDatePicker() {
                    this.selectedDate = null;
                },

                handleFileChange(event) {
                    const file = event.target.files[0];
                    this.previewUrl = file ? URL.createObjectURL(file) : null;
                },

                clearPhoto() {
                    this.previewUrl = null;
                    const input = document.getElementById('evidence-photo');
                    if (input) input.value = '';
                },

                init() {
                    this.parseInitialDate(config.initialTargetAt);
                    if (this.selectedMoldId) {
                        const found = this.selectedMold;
                        if (found) this.moldSearch = this.formatMoldLabel(found);
                        this.loadMoldParts();
                    }
                }
            };
        }
    </script>
</x-app-layout>
