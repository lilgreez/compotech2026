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
            initialInspectionDate: @js(old('inspection_date', now('Asia/Jakarta')->format('Y-m-d\TH:i'))),
            defaultCheckpoints: @js(old('checkpoints', $defaultCheckpoints)),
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
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200 rounded-t-xl">
                    <h2 class="text-sm font-bold text-gray-900">1. Informasi Mold &amp; Waktu Pemeriksaan</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Ketik atau pilih cetakan mold yang akan diperiksa untuk memuat daftar komponen spare part secara otomatis.</p>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
                    <!-- Unified Autocomplete / Combobox Pilih Mold -->
                    <div class="md:col-span-2 relative" @click.away="closeDropdown()">
                        <label for="mold-combobox" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Pilih Mold <span class="text-red-600">*</span>
                        </label>
                        <input type="hidden" name="dieset_id" :value="selectedMoldId">

                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>

                            <input
                                id="mold-combobox"
                                type="text"
                                role="combobox"
                                aria-autocomplete="list"
                                :aria-expanded="dropdownOpen.toString()"
                                aria-controls="mold-suggestion-listbox"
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

                        <!-- Selected Mold Confirmation Strip / Unselected Warning -->
                        <div x-show="selectedMold" x-cloak style="display: none;" class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-slate-600">
                            <span class="font-mono font-bold text-blue-700 bg-blue-50 border border-blue-200 px-1.5 py-0.5 rounded" x-text="selectedMold ? selectedMold.kode_mold : ''"></span>
                            <span class="tabular-nums">Cavity: <strong class="text-slate-800" x-text="selectedMold ? selectedMold.cavity : '-'"></strong></span>
                            <span class="text-slate-300">|</span>
                            <span class="truncate max-w-[200px]" x-text="selectedMold ? selectedMold.ownership : '-'"></span>
                            <span class="text-slate-300">|</span>
                            <span class="font-semibold text-slate-800 tabular-nums" x-text="selectedMold ? `${selectedMold.parts_count} part` : ''"></span>
                        </div>
                        <p x-show="!selectedMoldId && moldSearch.trim().length > 0 && !dropdownOpen" x-cloak style="display: none;" class="mt-1.5 text-[11px] text-amber-700 font-medium">
                            Klik salah satu mold dari daftar saran agar komponen spare part dimuat.
                        </p>

                        <!-- Floating Autocomplete Suggestion Dropdown (min. 5 suggestions visible) -->
                        <div
                            id="mold-suggestion-listbox"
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
                                <span class="text-[10px] text-slate-400 hidden sm:inline">Gunakan ↑ ↓ lalu Enter</span>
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
                                                <span class="text-slate-300">|</span>
                                                <span class="font-mono tabular-nums shrink-0" x-text="`${m.parts_count} part`"></span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border"
                                                  :class="m.status === 'Active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'"
                                                  x-text="m.status">
                                            </span>
                                            <svg x-show="String(m.id) === String(selectedMoldId)" class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                                            </svg>
                                        </div>
                                    </button>
                                </template>

                                <!-- Empty Suggestion State -->
                                <div x-show="filteredMolds.length === 0" class="px-4 py-6 text-center text-xs text-slate-500">
                                    Tidak ditemukan mold dengan kata kunci "<strong class="text-slate-800" x-text="moldSearch"></strong>".
                                    <div class="mt-1 text-[11px] text-slate-400">Coba cari berdasarkan kode mold, nama mold, atau nama customer.</div>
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

                    <!-- Classic Laravel Date & Time Picker -->
                    <div class="relative" @click.away="closeDatePicker()" @keydown.escape.window="closeDatePicker()">
                        <label for="inspection-date-trigger" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Tanggal &amp; Jam Inspeksi <span class="text-red-600">*</span>
                        </label>
                        <input type="hidden" name="inspection_date" :value="inspectionDateValue">

                        <button
                            id="inspection-date-trigger"
                            type="button"
                            @click="toggleDatePicker()"
                            :aria-expanded="datePickerOpen.toString()"
                            aria-haspopup="dialog"
                            class="w-full h-[38px] px-3 text-xs border rounded-lg bg-white flex items-center justify-between gap-2 text-left transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                            :class="datePickerOpen ? 'border-blue-600 ring-2 ring-blue-500/20' : (!inspectionDateValue ? 'border-red-300 text-gray-400' : 'border-gray-300 text-gray-900 hover:border-gray-400')"
                        >
                            <span class="flex items-center gap-2 min-w-0 truncate">
                                <svg class="w-4 h-4 shrink-0" :class="inspectionDateValue ? 'text-gray-500' : 'text-gray-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <span class="font-medium tabular-nums truncate" x-text="formattedInspectionDate || 'Pilih tanggal & jam...'"></span>
                            </span>
                            <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform duration-150" :class="datePickerOpen ? 'rotate-180 text-blue-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <p x-show="!inspectionDateValue && !datePickerOpen" x-cloak style="display: none;" class="mt-1 text-[11px] text-red-600 font-medium">
                            Tanggal &amp; jam inspeksi wajib dipilih.
                        </p>

                        <!-- Date & Time Popover -->
                        <div
                            x-show="datePickerOpen"
                            x-cloak
                            style="display: none;"
                            role="dialog"
                            aria-label="Pilih Tanggal dan Jam Inspeksi"
                            class="absolute left-0 sm:right-0 sm:left-auto lg:left-0 lg:right-auto mt-1.5 z-30 w-[320px] sm:w-[416px] bg-white rounded-xl border border-gray-200 shadow-lg overflow-hidden"
                        >
                            <div class="flex flex-col sm:flex-row">
                                <!-- Left: Calendar Grid -->
                                <div class="flex-1 p-3.5">
                                    <!-- Month / Year Navigation -->
                                    <div class="flex items-center justify-between gap-1.5 mb-3">
                                        <button
                                            type="button"
                                            @click="prevMonth()"
                                            aria-label="Bulan sebelumnya"
                                            class="w-7 h-7 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center transition cursor-pointer shrink-0"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                                        </button>

                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <select
                                                x-model.number="calMonth"
                                                aria-label="Pilih bulan"
                                                class="h-7 pl-2 pr-6 py-0 text-xs font-semibold text-gray-800 bg-white border border-gray-200 rounded-lg focus:ring-blue-500 focus:border-blue-600 cursor-pointer"
                                            >
                                                @foreach(['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $mIdx => $mName)
                                                    <option value="{{ $mIdx }}">{{ $mName }}</option>
                                                @endforeach
                                            </select>
                                            <select
                                                x-model.number="calYear"
                                                aria-label="Pilih tahun"
                                                class="h-7 pl-2 pr-6 py-0 text-xs font-semibold font-mono tabular-nums text-gray-800 bg-white border border-gray-200 rounded-lg focus:ring-blue-500 focus:border-blue-600 cursor-pointer"
                                            >
                                                @for($yr = (int) date('Y') - 5; $yr <= (int) date('Y') + 2; $yr++)
                                                    <option value="{{ $yr }}">{{ $yr }}</option>
                                                @endfor
                                            </select>
                                        </div>

                                        <button
                                            type="button"
                                            @click="nextMonth()"
                                            aria-label="Bulan berikutnya"
                                            class="w-7 h-7 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center transition cursor-pointer shrink-0"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                        </button>
                                    </div>

                                    <!-- Weekday Headers -->
                                    <div class="grid grid-cols-7 mb-1">
                                        <template x-for="dayLabel in ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']" :key="dayLabel">
                                            <div class="h-7 flex items-center justify-center text-[11px] font-semibold text-gray-500" x-text="dayLabel"></div>
                                        </template>
                                    </div>

                                    <!-- Calendar Day Cells -->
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

                                <!-- Right: Classic Time Picker -->
                                <div class="w-full sm:w-[144px] border-t sm:border-t-0 sm:border-l border-gray-200 bg-slate-50/70 p-3.5 flex flex-col justify-between gap-3">
                                    <div>
                                        <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 mb-1">Waktu (WIB)</div>
                                        <div class="px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-center font-mono font-bold text-base text-gray-900 tabular-nums">
                                            <span x-text="selectedDate ? `${pad2(selectedHour)}:${pad2(selectedMinute)}` : '--:--'"></span>
                                        </div>

                                        <div class="grid grid-cols-2 gap-1.5 mt-3">
                                            <div>
                                                <label class="block text-[10px] font-semibold text-gray-500 mb-1">Jam</label>
                                                <select
                                                    x-model.number="selectedHour"
                                                    @change="ensureDateSelected()"
                                                    aria-label="Pilih jam"
                                                    class="w-full h-8 px-1.5 text-xs font-mono font-semibold tabular-nums text-gray-800 bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-600 cursor-pointer"
                                                >
                                                    @for($h = 0; $h < 24; $h++)
                                                        <option value="{{ $h }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>
                                                    @endfor
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-semibold text-gray-500 mb-1">Menit</label>
                                                <select
                                                    x-model.number="selectedMinute"
                                                    @change="ensureDateSelected()"
                                                    aria-label="Pilih menit"
                                                    class="w-full h-8 px-1.5 text-xs font-mono font-semibold tabular-nums text-gray-800 bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-600 cursor-pointer"
                                                >
                                                    @for($m = 0; $m < 60; $m++)
                                                        <option value="{{ $m }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>
                                                    @endfor
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Action Bar: Hapus & Hari ini -->
                            <div class="px-3.5 py-2.5 bg-gray-50 border-t border-gray-200 flex items-center justify-between gap-2">
                                <button
                                    type="button"
                                    @click="clearDatePicker()"
                                    class="px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition cursor-pointer"
                                >
                                    Hapus
                                </button>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="setTodayNow()"
                                        class="px-2.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg transition cursor-pointer"
                                    >
                                        Hari ini
                                    </button>
                                    <button
                                        type="button"
                                        @click="closeDatePicker()"
                                        class="px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition cursor-pointer"
                                    >
                                        Selesai
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="inspection-shift-select" class="block text-xs font-semibold text-gray-700 mb-1.5">Shift <span class="text-red-600">*</span></label>
                            <select id="inspection-shift-select" name="shift" required class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                                <option value="Shift 1" {{ old('shift') === 'Shift 1' ? 'selected' : '' }}>Shift 1</option>
                                <option value="Shift 2" {{ old('shift') === 'Shift 2' ? 'selected' : '' }}>Shift 2</option>
                                <option value="Shift 3" {{ old('shift') === 'Shift 3' ? 'selected' : '' }}>Shift 3</option>
                            </select>
                        </div>
                        <div>
                            <label for="shoot-increment-input" class="block text-xs font-semibold text-gray-700 mb-1.5">+ Shoot</label>
                            <input
                                id="shoot-increment-input"
                                type="number"
                                name="shoot_increment"
                                min="0"
                                value="{{ old('shoot_increment', 0) }}"
                                placeholder="0"
                                class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg tabular-nums focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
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
                                            placeholder="Area pemeriksaan..."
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
                                        <input type="hidden" :name="`checkpoints[${idx}][result]`" :value="cp.result">
                                        <div class="inline-flex rounded-lg border border-gray-300 bg-white p-0.5" role="group" aria-label="Hasil checksheet">
                                            <button
                                                type="button"
                                                @click="cp.result = 'OK'"
                                                :aria-pressed="(cp.result === 'OK').toString()"
                                                class="px-2.5 py-1.5 rounded-md text-xs font-bold cursor-pointer transition"
                                                :class="cp.result === 'OK' ? 'bg-emerald-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
                                            >
                                                OK
                                            </button>
                                            <button
                                                type="button"
                                                @click="cp.result = 'NG'"
                                                :aria-pressed="(cp.result === 'NG').toString()"
                                                class="px-2.5 py-1.5 rounded-md text-xs font-bold cursor-pointer transition"
                                                :class="cp.result === 'NG' ? 'bg-red-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
                                            >
                                                NG
                                            </button>
                                            <button
                                                type="button"
                                                @click="cp.result = 'N/A'"
                                                :aria-pressed="(cp.result === 'N/A').toString()"
                                                class="px-2.5 py-1.5 rounded-md text-xs font-bold cursor-pointer transition"
                                                :class="cp.result === 'N/A' ? 'bg-slate-700 text-white' : 'text-gray-600 hover:bg-gray-50'"
                                            >
                                                N/A
                                            </button>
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
                        <p class="text-xs text-gray-500 mt-0.5">Evaluasi kondisi tiap komponen terpasang (OK, Repair, atau Replace) beserta jenis kerusakan &amp; tindakan.</p>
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

                                <input type="hidden" :name="`parts[${pIdx}][condition]`" :value="p.condition">
                                <div class="inline-flex rounded-lg border border-gray-300 bg-white p-0.5 shrink-0 self-start lg:self-center" role="group" aria-label="Kondisi komponen">
                                    <button
                                        type="button"
                                        @click="p.condition = 'OK'"
                                        :aria-pressed="(p.condition === 'OK').toString()"
                                        class="px-3 py-1.5 rounded-md text-xs font-bold cursor-pointer transition"
                                        :class="p.condition === 'OK' ? 'bg-emerald-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
                                    >
                                        OK
                                    </button>
                                    <button
                                        type="button"
                                        @click="p.condition = 'Repair'"
                                        :aria-pressed="(p.condition === 'Repair').toString()"
                                        class="px-3 py-1.5 rounded-md text-xs font-bold cursor-pointer transition"
                                        :class="p.condition === 'Repair' ? 'bg-amber-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
                                    >
                                        Repair
                                    </button>
                                    <button
                                        type="button"
                                        @click="p.condition = 'Replace'"
                                        :aria-pressed="(p.condition === 'Replace').toString()"
                                        class="px-3 py-1.5 rounded-md text-xs font-bold cursor-pointer transition"
                                        :class="p.condition === 'Replace' ? 'bg-red-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
                                    >
                                        Replace
                                    </button>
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
                            :disabled="submitting || !selectedMoldId || !inspectionDateValue"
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
                dropdownOpen: false,
                highlightedIndex: 0,
                suggestionLimit: 10,
                datePickerOpen: false,
                selectedDate: null,
                selectedHour: 0,
                selectedMinute: 0,
                calYear: new Date().getFullYear(),
                calMonth: new Date().getMonth(),
                monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                shortMonthNames: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                hoursList: Array.from({ length: 24 }, (_, i) => i),
                minutesList: Array.from({ length: 60 }, (_, i) => i),
                partsEndpointBase: config.partsEndpointBase,
                loadingParts: false,
                moldParts: [],
                submitting: false,
                photoPreview: null,
                checkpoints: (Array.isArray(config.defaultCheckpoints) && config.defaultCheckpoints.length > 0)
                    ? config.defaultCheckpoints.map(cp => ({
                        uid: uidCounter++,
                        area: cp.area || '',
                        item: cp.item || '',
                        standard: cp.standard || '',
                        result: cp.result || 'OK',
                        note: cp.note || ''
                    }))
                    : [{
                        uid: uidCounter++,
                        area: '',
                        item: '',
                        standard: '',
                        result: 'OK',
                        note: ''
                    }],

                get selectedMold() {
                    if (!this.selectedMoldId) return null;
                    return this.molds.find(m => String(m.id) === String(this.selectedMoldId)) || null;
                },

                get filteredMolds() {
                    const q = this.moldSearch.trim().toLowerCase();
                    if (!q) return this.molds;

                    // Jika teks persis sama dengan label mold terpilih, tetap tampilkan seluruh daftar saat user membuka dropdown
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
                    if (this.dropdownOpen) {
                        this.closeDropdown();
                    } else {
                        this.openDropdown();
                    }
                },

                onSearchInput() {
                    this.dropdownOpen = true;
                    this.highlightedIndex = 0;
                    this.suggestionLimit = 10;
                    if (this.selectedMold && this.moldSearch.trim() !== this.formatMoldLabel(this.selectedMold)) {
                        this.selectedMoldId = '';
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
                    if (item) {
                        this.selectMold(item);
                    }
                },

                selectMold(mold) {
                    this.selectedMoldId = String(mold.id);
                    this.moldSearch = this.formatMoldLabel(mold);
                    this.dropdownOpen = false;
                    this.loadMoldParts();
                },

                clearMoldSelection() {
                    this.selectedMoldId = '';
                    this.moldSearch = '';
                    this.moldParts = [];
                    this.openDropdown();
                    this.$nextTick(() => {
                        const el = document.getElementById('mold-combobox');
                        if (el) el.focus();
                    });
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

                get yearOptions() {
                    const base = new Date().getFullYear();
                    const years = [];
                    for (let y = base - 5; y <= base + 2; y++) years.push(y);
                    if (this.calYear && !years.includes(this.calYear)) years.push(this.calYear);
                    return years.sort((a, b) => a - b);
                },

                get inspectionDateValue() {
                    if (!this.selectedDate) return '';
                    return `${this.selectedDate}T${this.pad2(this.selectedHour)}:${this.pad2(this.selectedMinute)}`;
                },

                get formattedInspectionDate() {
                    if (!this.selectedDate) return '';
                    const parts = this.selectedDate.split('-');
                    if (parts.length !== 3) return this.selectedDate;
                    const y = Number(parts[0]);
                    const m = Number(parts[1]) - 1;
                    const d = Number(parts[2]);
                    return `${this.pad2(d)} ${this.shortMonthNames[m] || ''} ${y}, ${this.pad2(this.selectedHour)}:${this.pad2(this.selectedMinute)}`;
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

                pad2(n) {
                    return String(Number(n || 0)).padStart(2, '0');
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
                    if (this.datePickerOpen) {
                        this.dropdownOpen = false;
                    }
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

                formatNumber(val) {
                    return new Intl.NumberFormat('en-US').format(Number(val || 0));
                },

                init() {
                    this.parseInitialDate(config.initialInspectionDate);
                    if (this.selectedMoldId) {
                        const found = this.selectedMold;
                        if (found) {
                            this.moldSearch = this.formatMoldLabel(found);
                        }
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
                        area: '',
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
