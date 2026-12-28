<x-app-layout>
    <x-slot name="title">DAS - Penerbitan SPK Pembuatan Mold Baru</x-slot>

    <div
        class="max-w-5xl mx-auto space-y-6"
        x-data="spkCreateForm({
            initialStartDate: @js(old('start_date', now('Asia/Jakarta')->format('Y-m-d'))),
            initialTargetDate: @js(old('target_date', now('Asia/Jakarta')->addDays(30)->format('Y-m-d')))
        })"
        x-init="init()"
        @keydown.escape.window="activePicker = null"
    >
        <!-- Header Card -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <a href="{{ route('mold-requests.index') }}" class="w-9 h-9 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center shrink-0 transition" title="Kembali ke Daftar SPK Mold Baru">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-gray-900 tracking-tight">Penerbitan SPK Pembuatan Mold Baru</h1>
                        <p class="text-xs text-gray-500 mt-0.5">Pembuatan dilakukan di vendor eksternal, sedangkan progress pembuatan dipantau dan diperbarui oleh tim IFU / Moldshop.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 whitespace-nowrap">
                        Penerbit: {{ auth()->user()->name }}
                    </span>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 text-red-800 px-5 py-4 rounded-xl text-xs border border-red-200">
                <p class="font-bold mb-1">Periksa kembali data penerbitan SPK:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('mold-requests.store') }}" method="POST" @submit="submitting = true" class="space-y-6">
            @csrf

            <!-- BAGIAN 1: IDENTITAS SPK, OWNERSHIP & VENDOR -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900">1. Identitas SPK, Ownership &amp; Vendor Eksternal</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Lengkapi nomor SPK, nama cetakan mold baru, pemilik mold, vendor pembuat, dan PIC monitoring IFU.</p>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="spk_number" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Nomor SPK <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="spk_number"
                            type="text"
                            name="spk_number"
                            required
                            value="{{ old('spk_number', $suggestedSpkNumber) }}"
                            placeholder="Contoh: SPK-202612-0001"
                            class="w-full h-[38px] px-3 font-mono font-bold text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Nomor SPK otomatis disarankan sistem, tetap dapat disesuaikan dengan format internal.</p>
                    </div>

                    <div>
                        <label for="mold_name" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Nama Mold / Part Mold <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="mold_name"
                            type="text"
                            name="mold_name"
                            required
                            value="{{ old('mold_name') }}"
                            placeholder="Contoh: MOLD CRANKCASE LH K56"
                            class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>

                    <div>
                        <label for="customer" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Ownership (Pemilik Mold) <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="customer"
                            type="text"
                            name="customer"
                            list="spk-ownership-list"
                            required
                            value="{{ old('customer') }}"
                            placeholder="Contoh: PT. Ina Forma Ultima / Customer"
                            class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>

                    <div>
                        <label for="vendor_name" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Vendor / Maker Mold Eksternal
                        </label>
                        <input
                            id="vendor_name"
                            type="text"
                            name="vendor_name"
                            list="spk-vendor-list"
                            value="{{ old('vendor_name') }}"
                            placeholder="Nama vendor atau workshop pembuat mold..."
                            class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>

                    <div class="md:col-span-2">
                        <label for="pic_name" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            PIC Monitoring IFU / Moldshop
                        </label>
                        <input
                            id="pic_name"
                            type="text"
                            name="pic_name"
                            value="{{ old('pic_name') }}"
                            placeholder="Nama PIC IFU yang memantau dan memperbarui progress dari vendor..."
                            class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>
                </div>
            </div>

            <!-- BAGIAN 2: JADWAL PENGERJAAN & SPESIFIKASI -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200 rounded-t-xl flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900">2. Jadwal Pengerjaan &amp; Catatan Spesifikasi</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Tentukan tanggal mulai fabrikasi dan target selesai (delivery) mold baru.</p>
                    </div>
                    <span x-show="durationDays !== null" x-cloak style="display: none;" class="px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-xs font-semibold tabular-nums whitespace-nowrap self-start sm:self-center">
                        Estimasi Durasi: <strong x-text="durationDays"></strong> hari
                    </span>
                </div>

                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                        <!-- Classic Laravel Date Picker: Tanggal Mulai -->
                        <div class="relative" @click.away="if (activePicker === 'start') activePicker = null">
                            <label for="spk-start-trigger" class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Tanggal Mulai <span class="text-red-600">*</span>
                            </label>
                            <input type="hidden" name="start_date" :value="startDate">

                            <button
                                id="spk-start-trigger"
                                type="button"
                                @click="togglePicker('start')"
                                :aria-expanded="(activePicker === 'start').toString()"
                                aria-haspopup="dialog"
                                class="w-full h-[38px] px-3 text-xs border rounded-lg bg-white flex items-center justify-between gap-2 text-left transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                :class="activePicker === 'start' ? 'border-blue-600 ring-2 ring-blue-500/20' : (!startDate ? 'border-red-300 text-gray-400' : 'border-gray-300 text-gray-900 hover:border-gray-400')"
                            >
                                <span class="flex items-center gap-2 min-w-0 truncate">
                                    <svg class="w-4 h-4 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    <span class="font-medium tabular-nums truncate" x-text="formatDateLabel(startDate) || 'Pilih tanggal mulai...'"></span>
                                </span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform duration-150" :class="activePicker === 'start' ? 'rotate-180 text-blue-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <p x-show="!startDate && activePicker !== 'start'" x-cloak style="display: none;" class="mt-1 text-[11px] text-red-600 font-medium">
                                Tanggal mulai wajib dipilih.
                            </p>

                            <!-- Popover Calendar (Start Date) -->
                            <div
                                x-show="activePicker === 'start'"
                                x-cloak
                                style="display: none;"
                                role="dialog"
                                aria-label="Pilih Tanggal Mulai"
                                class="absolute left-0 mt-1.5 z-30 w-[290px] bg-white rounded-xl border border-gray-200 shadow-lg overflow-hidden"
                            >
                                <div class="p-3.5">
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
                                                @for($yr = (int) date('Y') - 2; $yr <= (int) date('Y') + 4; $yr++)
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
                                                @click="selectDate('start', cell)"
                                                class="h-8 w-full rounded-lg text-xs tabular-nums flex items-center justify-center transition cursor-pointer"
                                                :class="cell.iso === startDate
                                                    ? 'bg-blue-600 text-white font-bold'
                                                    : (cell.isToday
                                                        ? 'border border-blue-300 bg-blue-50 text-blue-700 font-bold hover:bg-blue-100'
                                                        : (cell.inMonth ? 'text-gray-800 font-medium hover:bg-gray-100' : 'text-gray-300 hover:bg-gray-50 hover:text-gray-500'))"
                                                x-text="cell.day"
                                            ></button>
                                        </template>
                                    </div>
                                </div>
                                <div class="px-3.5 py-2.5 bg-gray-50 border-t border-gray-200 flex items-center justify-between gap-2">
                                    <button type="button" @click="clearDate('start')" class="px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition cursor-pointer">Hapus</button>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="setToday('start')" class="px-2.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg transition cursor-pointer">Hari ini</button>
                                        <button type="button" @click="activePicker = null" class="px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition cursor-pointer">Selesai</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Classic Laravel Date Picker: Target Selesai -->
                        <div class="relative" @click.away="if (activePicker === 'target') activePicker = null">
                            <label for="spk-target-trigger" class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Target Selesai (Delivery) <span class="text-red-600">*</span>
                            </label>
                            <input type="hidden" name="target_date" :value="targetDate">

                            <button
                                id="spk-target-trigger"
                                type="button"
                                @click="togglePicker('target')"
                                :aria-expanded="(activePicker === 'target').toString()"
                                aria-haspopup="dialog"
                                class="w-full h-[38px] px-3 text-xs border rounded-lg bg-white flex items-center justify-between gap-2 text-left transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                :class="activePicker === 'target' ? 'border-blue-600 ring-2 ring-blue-500/20' : (!targetDate || isTargetBeforeStart ? 'border-red-300 text-gray-400' : 'border-gray-300 text-gray-900 hover:border-gray-400')"
                            >
                                <span class="flex items-center gap-2 min-w-0 truncate">
                                    <svg class="w-4 h-4 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    <span class="font-medium tabular-nums truncate" x-text="formatDateLabel(targetDate) || 'Pilih target selesai...'"></span>
                                </span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform duration-150" :class="activePicker === 'target' ? 'rotate-180 text-blue-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <p x-show="(!targetDate || isTargetBeforeStart) && activePicker !== 'target'" x-cloak style="display: none;" class="mt-1 text-[11px] text-red-600 font-medium"
                               x-text="!targetDate ? 'Target selesai wajib dipilih.' : 'Target selesai tidak boleh lebih awal dari Tanggal Mulai.'">
                            </p>

                            <!-- Popover Calendar (Target Date) -->
                            <div
                                x-show="activePicker === 'target'"
                                x-cloak
                                style="display: none;"
                                role="dialog"
                                aria-label="Pilih Target Selesai"
                                class="absolute left-0 sm:right-0 sm:left-auto mt-1.5 z-30 w-[290px] bg-white rounded-xl border border-gray-200 shadow-lg overflow-hidden"
                            >
                                <div class="p-3.5">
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
                                                @for($yr = (int) date('Y') - 2; $yr <= (int) date('Y') + 4; $yr++)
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
                                                @click="selectDate('target', cell)"
                                                class="h-8 w-full rounded-lg text-xs tabular-nums flex items-center justify-center transition cursor-pointer"
                                                :class="cell.iso === targetDate
                                                    ? 'bg-blue-600 text-white font-bold'
                                                    : (cell.isToday
                                                        ? 'border border-blue-300 bg-blue-50 text-blue-700 font-bold hover:bg-blue-100'
                                                        : (cell.inMonth ? 'text-gray-800 font-medium hover:bg-gray-100' : 'text-gray-300 hover:bg-gray-50 hover:text-gray-500'))"
                                                x-text="cell.day"
                                            ></button>
                                        </template>
                                    </div>
                                </div>
                                <div class="px-3.5 py-2.5 bg-gray-50 border-t border-gray-200 flex items-center justify-between gap-2">
                                    <button type="button" @click="clearDate('target')" class="px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition cursor-pointer">Hapus</button>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="setToday('target')" class="px-2.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg transition cursor-pointer">Hari ini</button>
                                        <button type="button" @click="activePicker = null" class="px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition cursor-pointer">Selesai</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Catatan Spesifikasi Tambahan (Opsional)
                        </label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows="3"
                            placeholder="Catatan material baja (SKD61), jumlah cavity, dimensi mold, atau standar toleransi khusus..."
                            class="w-full px-3 py-2.5 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 placeholder:text-gray-400"
                        >{{ old('notes') }}</textarea>
                    </div>

                    <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-xs text-blue-900">
                        <span class="font-bold block mb-2">5 Tahapan Monitoring Fabrikasi (Otomatis Terbentuk):</span>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-center font-semibold text-[11px]">
                            <div class="bg-white py-2 px-2 rounded-lg border border-blue-200">1. Desain (20%)</div>
                            <div class="bg-white py-2 px-2 rounded-lg border border-blue-200">2. Machining (30%)</div>
                            <div class="bg-white py-2 px-2 rounded-lg border border-blue-200">3. Assembly (20%)</div>
                            <div class="bg-white py-2 px-2 rounded-lg border border-blue-200">4. Trial (15%)</div>
                            <div class="bg-white py-2 px-2 rounded-lg border border-blue-200">5. Finishing (15%)</div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-gray-500">
                            Setelah diterbitkan, tim IFU / Moldshop dapat memperbarui progress dari halaman Tracker maupun daftar SPK.
                        </p>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('mold-requests.index') }}" class="px-4 py-2.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold transition">
                                Batal
                            </a>
                            <button
                                type="submit"
                                :disabled="submitting || !startDate || !targetDate || isTargetBeforeStart"
                                class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition"
                            >
                                <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span x-text="submitting ? 'Menerbitkan SPK...' : 'Terbitkan Dokumen SPK'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <datalist id="spk-ownership-list">
            @foreach($ownershipList as $own)
                <option value="{{ $own }}"></option>
            @endforeach
        </datalist>

        <datalist id="spk-vendor-list">
            @foreach($vendorList as $vendor)
                <option value="{{ $vendor }}"></option>
            @endforeach
        </datalist>
    </div>

    <script>
        function spkCreateForm(config) {
            return {
                startDate: config.initialStartDate || '',
                targetDate: config.initialTargetDate || '',
                activePicker: null,
                calYear: new Date().getFullYear(),
                calMonth: new Date().getMonth(),
                shortMonthNames: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                submitting: false,

                pad2(n) {
                    return String(Number(n || 0)).padStart(2, '0');
                },

                get isTargetBeforeStart() {
                    if (!this.startDate || !this.targetDate) return false;
                    return this.targetDate < this.startDate;
                },

                get durationDays() {
                    if (!this.startDate || !this.targetDate || this.isTargetBeforeStart) return null;
                    const s = new Date(`${this.startDate}T00:00:00`);
                    const t = new Date(`${this.targetDate}T00:00:00`);
                    return Math.round((t - s) / (1000 * 60 * 60 * 24));
                },

                formatDateLabel(iso) {
                    if (!iso) return '';
                    const parts = iso.split('-');
                    if (parts.length !== 3) return iso;
                    const y = Number(parts[0]);
                    const m = Number(parts[1]) - 1;
                    const d = Number(parts[2]);
                    return `${this.pad2(d)} ${this.shortMonthNames[m] || ''} ${y}`;
                },

                get calendarCells() {
                    const firstDay = new Date(this.calYear, this.calMonth, 1);
                    const startOffset = firstDay.getDay();
                    const startCell = new Date(this.calYear, this.calMonth, 1 - startOffset);
                    const now = new Date();
                    const todayKey = `${now.getFullYear()}-${this.pad2(now.getMonth() + 1)}-${this.pad2(now.getDate())}`;
                    const cells = [];

                    for (let i = 0; i < 42; i++) {
                        const d = new Date(startCell.getFullYear(), startCell.getMonth(), startCell.getDate() + i);
                        const iso = `${d.getFullYear()}-${this.pad2(d.getMonth() + 1)}-${this.pad2(d.getDate())}`;
                        cells.push({
                            key: iso,
                            iso,
                            day: d.getDate(),
                            year: d.getFullYear(),
                            month: d.getMonth(),
                            inMonth: d.getMonth() === this.calMonth,
                            isToday: iso === todayKey
                        });
                    }
                    return cells;
                },

                syncCalendarTo(iso) {
                    if (iso && /^\d{4}-\d{2}-\d{2}$/.test(iso)) {
                        const [y, m] = iso.split('-').map(Number);
                        this.calYear = y;
                        this.calMonth = m - 1;
                    } else {
                        const now = new Date();
                        this.calYear = now.getFullYear();
                        this.calMonth = now.getMonth();
                    }
                },

                togglePicker(which) {
                    if (this.activePicker === which) {
                        this.activePicker = null;
                        return;
                    }
                    this.activePicker = which;
                    this.syncCalendarTo(which === 'start' ? this.startDate : this.targetDate);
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

                selectDate(which, cell) {
                    if (which === 'start') {
                        this.startDate = cell.iso;
                    } else {
                        this.targetDate = cell.iso;
                    }
                    this.calYear = cell.year;
                    this.calMonth = cell.month;
                },

                setToday(which) {
                    const now = new Date();
                    const iso = `${now.getFullYear()}-${this.pad2(now.getMonth() + 1)}-${this.pad2(now.getDate())}`;
                    if (which === 'start') {
                        this.startDate = iso;
                    } else {
                        this.targetDate = iso;
                    }
                    this.calYear = now.getFullYear();
                    this.calMonth = now.getMonth();
                },

                clearDate(which) {
                    if (which === 'start') {
                        this.startDate = '';
                    } else {
                        this.targetDate = '';
                    }
                },

                init() {
                    this.syncCalendarTo(this.startDate);
                }
            };
        }
    </script>
</x-app-layout>
