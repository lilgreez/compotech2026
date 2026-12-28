<x-app-layout>
    <x-slot name="title">DAS - {{ $isEdit ? 'Edit Master Part' : 'Tambah Master Part Baru' }}</x-slot>

    <div
        class="max-w-4xl mx-auto space-y-6"
        x-data="{
            minStock: {{ (int) old('min_stock', $part->min_stock ?? 2) }},
            moldCount: {{ (int) ($usageStats['mold_count'] ?? 0) }},
            totalSlots: {{ (int) ($usageStats['total_slots'] ?? 0) }},
            imagePreview: @js($part->image_path ? asset('storage/' . $part->image_path) : null),
            fileName: '',
            submitting: false,
            handleImage(event) {
                const file = event.target.files[0];
                if (!file) return;
                this.fileName = file.name;
                const reader = new FileReader();
                reader.onload = e => { this.imagePreview = e.target.result; };
                reader.readAsDataURL(file);
            }
        }"
    >
        <!-- Header Card -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <a href="{{ route('master-parts.index') }}" class="w-9 h-9 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center shrink-0 transition" title="Kembali ke Daftar Master Parts">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-gray-900 tracking-tight">
                            {{ $isEdit ? 'Edit Data Master Part' : 'Tambah Master Part Baru' }}
                        </h1>
                        <p class="text-xs text-gray-500 mt-0.5">
                            @if($isEdit)
                                Perbarui katalog suku cadang, kuantitas stok gudang, dan batas stok kritis.
                            @else
                                Daftarkan item spare part baru ke katalog Master Parts gudang moldshop.
                            @endif
                        </p>
                    </div>
                </div>

                @if($isEdit && $part->part_code)
                    <span class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 font-mono text-xs font-bold text-slate-800 shrink-0 self-start sm:self-center">
                        {{ $part->part_code }}
                    </span>
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 text-red-800 px-5 py-4 rounded-xl text-xs border border-red-200">
                <p class="font-bold mb-1">Periksa kembali isian Master Part:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ $isEdit ? route('master-parts.update', $part->id) : route('master-parts.store') }}"
            method="POST"
            enctype="multipart/form-data"
            @submit="submitting = true"
            class="space-y-6"
        >
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- BAGIAN 1: IDENTITAS & STOK PART -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900">1. Identitas Part &amp; Kontrol Stok</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Kode part, nama item, stok tersedia, batas minimal kritis, dan kapasitas max shoot.</p>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="part_code" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Item No. / Part Code <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="part_code"
                            type="text"
                            name="part_code"
                            required
                            value="{{ old('part_code', $part->part_code) }}"
                            placeholder="Contoh: AM01.0001.00"
                            class="w-full h-[38px] px-3 font-mono text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>

                    <div>
                        <label for="name" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Nama Part / Description <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            required
                            value="{{ old('name', $part->name) }}"
                            placeholder="Contoh: Neeple 1/2''"
                            class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>

                    <div>
                        <label for="current_stock" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Kuantitas Stok (Cumulative Qty) <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="current_stock"
                            type="number"
                            name="current_stock"
                            required
                            min="0"
                            value="{{ old('current_stock', $part->current_stock ?? 0) }}"
                            class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>

                    <div>
                        <label for="min_stock" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Minimal Stok Kritis (Min. Stock) <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="min_stock"
                            type="number"
                            name="min_stock"
                            x-model.number="minStock"
                            required
                            min="0"
                            class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                        @if($isEdit && ($usageStats['mold_count'] ?? 0) > 0)
                            <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-blue-700 bg-blue-50 border border-blue-200 rounded-md px-2.5 py-1.5">
                                <span>Dipakai di <strong class="tabular-nums">{{ $usageStats['mold_count'] }}</strong> mold ({{ $usageStats['total_slots'] }} titik)</span>
                                <button type="button" @click="minStock = moldCount" class="font-bold underline hover:text-blue-900 cursor-pointer shrink-0">
                                    Set Min. = {{ $usageStats['mold_count'] }}
                                </button>
                            </div>
                        @else
                            <p class="mt-1 text-[11px] text-gray-400">Ambang batas stok kritis berdasarkan jumlah mold yang memakai part ini.</p>
                        @endif
                    </div>

                    <div>
                        <label for="max_shoot" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Max Shoot <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="max_shoot"
                            type="number"
                            name="max_shoot"
                            required
                            min="0"
                            value="{{ old('max_shoot', $part->max_shoot ?? 3000000) }}"
                            class="w-full h-[38px] px-3 font-mono tabular-nums text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Deskripsi Lengkap (Opsional)
                        </label>
                        <input
                            id="description"
                            type="text"
                            name="description"
                            value="{{ old('description', $part->description) }}"
                            placeholder="Rincian spesifikasi atau material..."
                            class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >
                    </div>
                </div>
            </div>

            <!-- BAGIAN 2: CATATAN & FOTO PART -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900">2. Catatan &amp; Foto Suku Cadang</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Tambahkan keterangan penyimpanan atau unggah foto referensi komponen.</p>
                </div>

                <div class="p-6 space-y-5">
                    <div>
                        <label for="item_notes" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Item Notes / Keterangan (Opsional)
                        </label>
                        <textarea
                            id="item_notes"
                            name="item_notes"
                            rows="3"
                            placeholder="Catatan lokasi rak gudang, supplier, atau spesifikasi khusus..."
                            class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                        >{{ old('item_notes', $part->item_notes) }}</textarea>
                    </div>

                    <div>
                        <label for="part_image" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            {{ $isEdit ? 'Update Foto Part (Opsional)' : 'Foto Part (Opsional)' }}
                        </label>
                        <input
                            id="part_image"
                            type="file"
                            name="image"
                            accept="image/*"
                            @change="handleImage($event)"
                            class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">
                            Format: JPG, PNG, WEBP. Maksimal 2 MB.{{ $isEdit ? ' Abaikan jika tidak ingin mengganti foto saat ini.' : '' }}
                        </p>

                        <template x-if="imagePreview">
                            <div class="mt-3 p-2 bg-gray-50 rounded-lg border border-gray-200 inline-block">
                                <img :src="imagePreview" alt="Preview foto part" class="h-28 w-auto rounded object-cover border border-gray-300">
                            </div>
                        </template>
                    </div>

                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-gray-500">
                            {{ $isEdit ? 'Perubahan nama, deskripsi, dan Min. Stock juga disinkronkan ke part terpasang di Mold.' : 'Data akan tersimpan sebagai item katalog Master Parts.' }}
                        </p>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('master-parts.index') }}" class="px-4 py-2.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold transition">
                                Batal
                            </a>
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition"
                            >
                                <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span x-text="submitting ? 'Menyimpan...' : '{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Part' }}'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
