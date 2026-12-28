<x-app-layout>
    <x-slot name="title">DAS - Tambah Komponen Part Mold</x-slot>

    @php
        $initialOldParts = old('parts');
        $initialRows = [];
        if (is_array($initialOldParts) && count($initialOldParts) > 0) {
            $catalogById = $catalogParts->keyBy('id');
            foreach (array_values($initialOldParts) as $idx => $oldRow) {
                $cat = isset($oldRow['master_part_id']) ? $catalogById->get((int) $oldRow['master_part_id']) : null;
                $initialRows[] = [
                    'uid' => $idx + 1,
                    'master_part_id' => $cat ? $cat['id'] : '',
                    'part_code' => $cat ? $cat['part_code'] : '',
                    'part_name' => $cat ? $cat['name'] : '',
                    'search' => $cat ? ($cat['part_code'] . ' - ' . $cat['name']) : '',
                    'desc' => (string) ($oldRow['desc'] ?? ($cat['description'] ?? '')),
                    'stock' => $cat ? $cat['current_stock'] : null,
                    'min_stock' => $cat ? $cat['min_stock'] : 2,
                    'qty_installed' => (int) ($oldRow['qty_installed'] ?? 1),
                    'cavity' => (string) ($oldRow['cavity'] ?? '1'),
                    'actual_shoot' => (int) ($oldRow['actual_shoot'] ?? 0),
                    'max_shoot' => (int) ($oldRow['max_shoot'] ?? ($cat['max_shoot'] ?? 3000000)),
                    'open' => false,
                    'highlight' => 0,
                ];
            }
        }
    @endphp

    <div
        class="max-w-6xl mx-auto space-y-6"
        x-data="addMoldPartsForm()"
    >
        <!-- Header Card -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <a href="{{ route('master-diesets.show', $dieset->id) }}" class="w-9 h-9 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center shrink-0 transition" title="Kembali ke Detail Mold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-gray-900 tracking-tight">Tambah Kategori &amp; Komponen Part</h1>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Mold: <strong class="text-gray-800">{{ $dieset->name }}</strong>
                            @if($dieset->ownership)
                                <span class="mx-1 text-gray-300">|</span> {{ $dieset->ownership }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 self-start sm:self-center">
                    @if($dieset->kode_mold)
                        <span class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 font-mono text-xs font-bold text-slate-800">
                            {{ $dieset->kode_mold }}
                        </span>
                    @endif
                    <span class="px-3 py-1.5 rounded-lg bg-blue-50 border border-blue-200 text-xs font-semibold text-blue-700 font-mono tabular-nums">
                        {{ number_format($catalogParts->count()) }} Master Parts
                    </span>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 text-red-800 px-5 py-4 rounded-xl text-xs border border-red-200">
                <p class="font-bold mb-1">Periksa kembali isian komponen part:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div x-show="formError" style="display: none;" x-cloak class="bg-red-50 text-red-800 px-5 py-3.5 rounded-xl text-xs font-semibold border border-red-200 flex items-center gap-2">
            <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span x-text="formError"></span>
        </div>

        <form
            action="{{ route('master-diesets.generate-parts', $dieset->id) }}"
            method="POST"
            @submit="handleSubmit($event)"
            class="space-y-6"
        >
            @csrf

            <!-- BAGIAN 1: KATEGORI PART -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900">1. Kategori Komponen Part</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Pilih kategori yang sudah ada atau ketik nama kategori baru untuk mengelompokkan komponen pada mold ini.</p>
                </div>

                <div class="p-6 space-y-3">
                    <div class="max-w-lg">
                        <label for="category" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Category <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="category"
                            type="text"
                            name="category"
                            x-model="category"
                            list="existing-categories"
                            required
                            placeholder="Contoh: Cooling System, Ejection System, Mechanical & Fasteners"
                            class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                        <datalist id="existing-categories">
                            @foreach($existingCategories as $catName)
                                <option value="{{ $catName }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    @if($existingCategories->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            <span class="text-[11px] font-semibold text-gray-500 mr-1">Kategori cepat:</span>
                            @foreach($existingCategories->take(8) as $catName)
                                <button
                                    type="button"
                                    @click="category = @js($catName)"
                                    :class="category === @js($catName) ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'"
                                    class="px-2.5 py-1 rounded-md text-[11px] font-semibold border transition cursor-pointer"
                                >
                                    {{ $catName }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- BAGIAN 2: ITEM KOMPONEN PART (SESUAI KOLOM TABEL DAFTAR KOMPONEN & ITEM PARTS) -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-t-xl">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900">2. Daftar Item Parts yang Dipasang</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Pilihan part diambil langsung dari katalog <strong>Master Parts</strong>. Stok gudang dan Max Shoot terisi otomatis.</p>
                    </div>
                    <button
                        type="button"
                        @click="addRow()"
                        class="h-9 px-3.5 bg-white hover:bg-blue-50 text-blue-700 border border-blue-300 rounded-lg text-xs font-bold inline-flex items-center justify-center gap-1.5 transition cursor-pointer shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah Baris Part</span>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <template x-for="(row, idx) in rows" :key="row.uid">
                        <div class="border border-gray-200 rounded-xl p-4 bg-slate-50/40 space-y-4">
                            <!-- Row Top Bar -->
                            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-gray-200">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-slate-900 text-white font-mono text-xs font-bold tabular-nums" x-text="idx + 1"></span>
                                    <span class="text-xs font-bold text-gray-800">Komponen Part #<span x-text="idx + 1"></span></span>
                                    <template x-if="row.master_part_id">
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-mono font-semibold" x-text="row.part_code"></span>
                                    </template>
                                </div>
                                <button
                                    type="button"
                                    x-show="rows.length > 1"
                                    @click="removeRow(idx)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                                    title="Hapus baris ini"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    <span>Hapus</span>
                                </button>
                            </div>

                            <!-- Row 1: Pilih Part (Master Parts) & Desc -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                                <!-- Parts (Master Parts Autocomplete) -->
                                <div class="lg:col-span-6 relative" @click.outside="row.open = false">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Parts (dari Master Parts) <span class="text-red-600">*</span>
                                    </label>
                                    <input type="hidden" :name="`parts[${idx}][master_part_id]`" :value="row.master_part_id">

                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                        </div>
                                        <input
                                            type="text"
                                            x-model="row.search"
                                            @focus="row.open = true; row.highlight = 0"
                                            @input="row.open = true; row.highlight = 0; row.master_part_id = ''; row.part_code = ''; row.part_name = ''; row.stock = null"
                                            @keydown.arrow-down.prevent="moveHighlight(row, 1)"
                                            @keydown.arrow-up.prevent="moveHighlight(row, -1)"
                                            @keydown.enter.prevent="selectHighlighted(row)"
                                            @keydown.escape="row.open = false"
                                            placeholder="Ketik kode part (mis. AM01.0001.04) atau nama part..."
                                            autocomplete="off"
                                            class="w-full h-[38px] pl-9 pr-14 text-xs bg-white border rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"
                                            :class="row.master_part_id ? 'border-emerald-400' : 'border-gray-300'"
                                        >
                                        <div class="absolute inset-y-0 right-0 flex items-center pr-2 gap-1">
                                            <button
                                                type="button"
                                                x-show="row.search !== ''"
                                                @click.stop="clearRowPart(row)"
                                                class="p-1 text-gray-400 hover:text-gray-700 rounded cursor-pointer"
                                                title="Hapus pilihan"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                            <button
                                                type="button"
                                                @click.stop="row.open = !row.open"
                                                class="p-1 text-gray-400 hover:text-gray-700 rounded cursor-pointer"
                                                title="Buka daftar Master Parts"
                                            >
                                                <svg class="w-4 h-4 transition-transform" :class="row.open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Dropdown Suggestion List -->
                                    <div
                                        x-show="row.open"
                                        style="display: none;"
                                        x-cloak
                                        class="absolute left-0 right-0 mt-1 bg-white border border-gray-200 rounded-xl shadow-lg z-30 max-h-64 overflow-y-auto divide-y divide-gray-100"
                                    >
                                        <template x-for="(item, optIdx) in filteredParts(row.search)" :key="item.id">
                                            <button
                                                type="button"
                                                @mousedown.prevent="selectPart(row, item)"
                                                @mouseenter="row.highlight = optIdx"
                                                :class="row.highlight === optIdx ? 'bg-blue-50' : 'bg-white hover:bg-slate-50'"
                                                class="w-full text-left px-3.5 py-2.5 flex items-center justify-between gap-3 transition cursor-pointer"
                                            >
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-2">
                                                        <span class="font-mono text-xs font-bold text-slate-900" x-text="item.part_code"></span>
                                                        <span class="text-xs font-semibold text-gray-800 truncate" x-text="item.name"></span>
                                                    </div>
                                                    <div class="text-[11px] text-gray-500 truncate mt-0.5" x-text="item.description || 'Tanpa deskripsi tambahan'"></div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span
                                                        class="inline-block px-2 py-0.5 rounded text-[10px] font-mono font-bold tabular-nums"
                                                        :class="item.current_stock <= item.min_stock ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                                                        x-text="'Stok: ' + item.current_stock + ' unit'"
                                                    ></span>
                                                    <div class="text-[10px] text-gray-400 font-mono tabular-nums mt-0.5" x-text="'Max: ' + formatNumber(item.max_shoot)"></div>
                                                </div>
                                            </button>
                                        </template>
                                        <div x-show="filteredParts(row.search).length === 0" class="px-4 py-4 text-center text-xs text-gray-500">
                                            Part tidak ditemukan di katalog Master Parts.
                                        </div>
                                    </div>
                                </div>

                                <!-- Desc -->
                                <div class="lg:col-span-6">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Desc (Deskripsi Komponen)</label>
                                    <input
                                        type="text"
                                        :name="`parts[${idx}][desc]`"
                                        x-model="row.desc"
                                        placeholder="Terisi otomatis dari Master Parts, dapat disesuaikan..."
                                        class="w-full h-[38px] px-3 text-xs bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                    >
                                </div>
                            </div>

                            <!-- Row 2: Part Stock (auto), Jumlah Part Terpasang, Cavity, Achieve Shoot, Max Shoot -->
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                                <!-- Part Stock (Read-only from Master Parts) -->
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Part Stock (Master)</label>
                                    <div class="h-[38px] px-3 rounded-lg border border-gray-200 bg-gray-100 flex items-center justify-between text-xs">
                                        <template x-if="row.stock !== null">
                                            <span
                                                class="font-mono font-bold tabular-nums"
                                                :class="row.stock <= row.min_stock ? 'text-rose-700' : 'text-emerald-700'"
                                                x-text="formatNumber(row.stock) + ' unit'"
                                            ></span>
                                        </template>
                                        <template x-if="row.stock === null">
                                            <span class="text-gray-400">Pilih part dulu</span>
                                        </template>
                                        <template x-if="row.stock !== null && row.stock <= row.min_stock">
                                            <span class="text-[10px] font-bold uppercase text-rose-600">Kritis</span>
                                        </template>
                                    </div>
                                </div>

                                <!-- Jumlah Part Terpasang -->
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Jumlah Part Terpasang <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        type="number"
                                        :name="`parts[${idx}][qty_installed]`"
                                        x-model.number="row.qty_installed"
                                        required
                                        min="1"
                                        max="9999"
                                        class="w-full h-[38px] px-3 font-mono tabular-nums text-xs bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                    >
                                </div>

                                <!-- Cavity -->
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Cavity</label>
                                    <input
                                        type="text"
                                        :name="`parts[${idx}][cavity]`"
                                        x-model="row.cavity"
                                        placeholder="Contoh: 1"
                                        class="w-full h-[38px] px-3 font-mono tabular-nums text-xs bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                    >
                                </div>

                                <!-- Achieve Shoot -->
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Achieve Shoot</label>
                                    <input
                                        type="number"
                                        :name="`parts[${idx}][actual_shoot]`"
                                        x-model.number="row.actual_shoot"
                                        min="0"
                                        class="w-full h-[38px] px-3 font-mono tabular-nums text-xs bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                    >
                                </div>

                                <!-- Max Shoot -->
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Max Shoot</label>
                                    <input
                                        type="number"
                                        :name="`parts[${idx}][max_shoot]`"
                                        x-model.number="row.max_shoot"
                                        min="0"
                                        class="w-full h-[38px] px-3 font-mono tabular-nums text-xs bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                    >
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Footer Actions -->
                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-gray-500">
                            Total <strong class="font-mono tabular-nums text-gray-900" x-text="rows.length"></strong> baris komponen
                            (<strong class="font-mono tabular-nums text-gray-900" x-text="totalUnits"></strong> unit terpasang).
                        </p>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('master-diesets.show', $dieset->id) }}" class="px-4 py-2.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold transition">
                                Batal
                            </a>
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition"
                            >
                                <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Komponen Part'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        function addMoldPartsForm() {
            const catalog = @json($catalogParts);
            const initialRows = @json($initialRows);

            return {
                catalog,
                category: @json(old('category', '')),
                submitting: false,
                formError: '',
                nextUid: initialRows.length > 0 ? initialRows.length + 1 : 2,
                rows: initialRows.length > 0 ? initialRows : [
                    {
                        uid: 1,
                        master_part_id: '',
                        part_code: '',
                        part_name: '',
                        search: '',
                        desc: '',
                        stock: null,
                        min_stock: 2,
                        qty_installed: 1,
                        cavity: '1',
                        actual_shoot: 0,
                        max_shoot: 3000000,
                        open: false,
                        highlight: 0,
                    }
                ],
                get totalUnits() {
                    return this.rows.reduce((sum, r) => sum + (parseInt(r.qty_installed, 10) || 0), 0);
                },
                addRow() {
                    this.rows.push({
                        uid: this.nextUid++,
                        master_part_id: '',
                        part_code: '',
                        part_name: '',
                        search: '',
                        desc: '',
                        stock: null,
                        min_stock: 2,
                        qty_installed: 1,
                        cavity: '1',
                        actual_shoot: 0,
                        max_shoot: 3000000,
                        open: false,
                        highlight: 0,
                    });
                },
                removeRow(idx) {
                    if (this.rows.length > 1) {
                        this.rows.splice(idx, 1);
                    }
                },
                filteredParts(query) {
                    const q = (query || '').trim().toLowerCase();
                    if (!q) {
                        return this.catalog.slice(0, 10);
                    }
                    return this.catalog
                        .filter(item =>
                            item.part_code.toLowerCase().includes(q) ||
                            item.name.toLowerCase().includes(q) ||
                            (item.description && item.description.toLowerCase().includes(q))
                        )
                        .slice(0, 10);
                },
                selectPart(row, item) {
                    row.master_part_id = item.id;
                    row.part_code = item.part_code;
                    row.part_name = item.name;
                    row.search = `${item.part_code} - ${item.name}`;
                    row.desc = item.description || item.name;
                    row.stock = item.current_stock;
                    row.min_stock = item.min_stock;
                    row.max_shoot = item.max_shoot || 3000000;
                    row.open = false;
                    this.formError = '';
                },
                clearRowPart(row) {
                    row.master_part_id = '';
                    row.part_code = '';
                    row.part_name = '';
                    row.search = '';
                    row.desc = '';
                    row.stock = null;
                    row.min_stock = 2;
                    row.open = true;
                    row.highlight = 0;
                },
                moveHighlight(row, delta) {
                    const list = this.filteredParts(row.search);
                    if (!list.length) return;
                    row.open = true;
                    row.highlight = (row.highlight + delta + list.length) % list.length;
                },
                selectHighlighted(row) {
                    const list = this.filteredParts(row.search);
                    if (row.open && list[row.highlight]) {
                        this.selectPart(row, list[row.highlight]);
                    }
                },
                formatNumber(val) {
                    return Number(val || 0).toLocaleString('en-US');
                },
                handleSubmit(event) {
                    this.formError = '';
                    if (!this.category || !this.category.trim()) {
                        event.preventDefault();
                        this.formError = 'Nama kategori part wajib diisi terlebih dahulu.';
                        return;
                    }
                    const invalidIdx = this.rows.findIndex(r => !r.master_part_id);
                    if (invalidIdx !== -1) {
                        event.preventDefault();
                        this.formError = `Baris Komponen Part #${invalidIdx + 1} belum memilih part dari daftar Master Parts.`;
                        return;
                    }
                    this.submitting = true;
                }
            };
        }
    </script>
</x-app-layout>
