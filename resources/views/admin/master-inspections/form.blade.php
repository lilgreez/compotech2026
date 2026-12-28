<x-app-layout>
    @php
        $tabLabels = [
            'kerusakan' => 'Jenis Kerusakan',
            'tindakan' => 'Tindakan Perbaikan',
            'alasan' => 'Alasan / Reasons',
        ];
        $selectedType = old('type', $inspection->type ?: $tab);
        $currentLabel = $tabLabels[$selectedType] ?? 'Item Kamus Inspeksi';
    @endphp

    <x-slot name="title">DAS - {{ $isEdit ? 'Edit Master Inspection' : 'Tambah ' . $currentLabel }}</x-slot>

    <div class="max-w-3xl mx-auto space-y-6" x-data="{ submitting: false }">
        <!-- Header Card -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('master-inspections.index', ['tab' => $selectedType]) }}" class="w-9 h-9 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 flex items-center justify-center shrink-0 transition" title="Kembali ke Master Inspection">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </a>
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-gray-900 tracking-tight">
                        {{ $isEdit ? 'Edit Data Master Inspection' : 'Tambah ' . $currentLabel }}
                    </h1>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Kamus standarisasi pilihan dropdown pada formulir checksheet inspeksi mold dan tiket perbaikan.
                    </p>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 text-red-800 px-5 py-4 rounded-xl text-xs border border-red-200">
                <p class="font-bold mb-1">Periksa kembali isian Master Inspection:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ $isEdit ? route('master-inspections.update', $inspection->id) : route('master-inspections.store') }}"
            method="POST"
            @submit="submitting = true"
            class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden"
        >
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="px-6 py-4 bg-slate-50/70 border-b border-gray-200">
                <h2 class="text-sm font-bold text-gray-900">Detail Item Kamus Inspeksi</h2>
                <p class="text-xs text-gray-500 mt-0.5">Pilih kategori kamus dan masukkan nama standar yang jelas dan konsisten.</p>
            </div>

            <div class="p-6 space-y-5">
                <div>
                    <label for="type" class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Kategori Kamus <span class="text-red-600">*</span>
                    </label>
                    <select
                        id="type"
                        name="type"
                        required
                        class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg bg-white font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                    >
                        <option value="kerusakan" {{ $selectedType === 'kerusakan' ? 'selected' : '' }}>Jenis Kerusakan</option>
                        <option value="tindakan" {{ $selectedType === 'tindakan' ? 'selected' : '' }}>Tindakan Perbaikan</option>
                        <option value="alasan" {{ $selectedType === 'alasan' ? 'selected' : '' }}>Alasan / Reasons</option>
                    </select>
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Nama Item <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        required
                        value="{{ old('name', $inspection->name) }}"
                        placeholder="Contoh: Retak / Crack pada Cavity, Polishing Ulang, Overheat..."
                        class="w-full h-[38px] px-3 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                    >
                    <p class="text-[11px] text-gray-400 mt-1">Item ini akan langsung tersedia pada pilihan formulir inspeksi dan pengajuan tiket perbaikan.</p>
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Deskripsi / Penjelasan Tambahan (Opsional)
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        placeholder="Keterangan singkat kriteria atau contoh kasus untuk panduan operator dan teknisi..."
                        class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                    >{{ old('description', $inspection->description) }}</textarea>
                </div>

                <div class="pt-4 border-t border-gray-200 flex items-center justify-end gap-2">
                    <a href="{{ route('master-inspections.index', ['tab' => $selectedType]) }}" class="px-4 py-2.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold transition">
                        Batal
                    </a>
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed transition"
                    >
                        <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span x-text="submitting ? 'Menyimpan...' : '{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Data' }}'"></span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
