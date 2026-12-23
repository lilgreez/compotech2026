<x-app-layout>
    <x-slot name="title">DAS - Detail SPK {{ $moldRequest->spk_number }}</x-slot>

    @php
        $progressInit = [
            'total_progress' => (int) $moldRequest->total_progress,
            'status' => $moldRequest->status,
            'vendor_name' => $moldRequest->vendor_name ?? '',
            'pic_name' => $moldRequest->pic_name ?? '',
            'last_progress_note' => $moldRequest->last_progress_note ?? '',
        ];
    @endphp

    <div x-data="{
        showMaterialModal: false,
        showProgressModal: false,
        activeStage: { id: '', stage_name: '', status: 'Pending', notes: '' },
        showStageModal: false,
        progressForm: @js($progressInit),
        openStageModal(stage) {
            this.activeStage = {
                id: stage.id,
                stage_name: stage.stage_name || '',
                status: stage.status || 'Pending',
                notes: stage.notes || ''
            };
            this.showStageModal = true;
        },
        setQuickProgress(val) {
            this.progressForm.total_progress = val;
            if (val >= 100) {
                this.progressForm.status = 'Completed';
            } else if (val > 0 && this.progressForm.status !== 'Cancelled') {
                this.progressForm.status = 'In Progress';
            }
        }
    }" @keydown.escape.window="showMaterialModal = false; showStageModal = false; showProgressModal = false">
        <!-- Page Header -->
        <div class="px-6 py-5 bg-white border-b border-gray-200 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div class="flex items-center space-x-3.5">
                <a href="{{ route('mold-requests.index') }}" class="p-2 text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition border border-gray-200" title="Kembali ke Daftar SPK">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="font-bold text-xl text-gray-900 leading-tight font-mono">{{ $moldRequest->spk_number }}</h2>

                        @if($moldRequest->status === 'Completed')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Selesai (Completed)
                            </span>
                        @elseif($moldRequest->status === 'In Progress')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                In Progress
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                                {{ $moldRequest->status }}
                            </span>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500 mt-1">
                        <span class="font-semibold text-gray-800">{{ $moldRequest->mold_name }}</span>
                        <span class="text-gray-300">|</span>
                        <span>Ownership: <strong class="text-gray-700 uppercase">{{ $moldRequest->customer }}</strong></span>
                        <span class="text-gray-300">|</span>
                        <span>Vendor Eksternal: <strong class="text-blue-700">{{ $moldRequest->vendor_name ?: 'Belum diisi' }}</strong></span>
                    </div>
                </div>
            </div>

            @if($canUpdateProgress)
                <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                    <button type="button" @click="showProgressModal = true" class="flex-1 sm:flex-none px-4 py-2 bg-blue-600 text-white rounded-lg text-xs font-bold hover:bg-blue-700 transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        <span>Update Progress IFU</span>
                    </button>
                    <button type="button" @click="showMaterialModal = true" class="flex-1 sm:flex-none px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah Kebutuhan Part</span>
                    </button>
                </div>
            @endif
        </div>

        <div class="p-6 max-w-7xl mx-auto space-y-6">

            <!-- Alert Notifications -->
            @if (session('success'))
                <div class="bg-emerald-50 text-emerald-800 p-4 rounded-xl text-sm font-medium border border-emerald-200 flex items-center">
                    <svg class="w-5 h-5 mr-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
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

            <!-- Progress Tracker Overview Card -->
            <div class="bg-white rounded-xl border border-gray-200 p-6">
                <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-5 mb-4">
                    <div>
                        <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider block">Progress Pembuatan Mold Baru</span>
                        <div class="flex items-baseline gap-2.5 mt-0.5">
                            <h3 class="text-3xl font-bold text-gray-900 font-mono tabular-nums">{{ $moldRequest->total_progress }}%</h3>
                            <span class="text-xs text-gray-500">diperbarui oleh pihak Moldshop / IFU</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 text-xs w-full lg:w-auto">
                        <div>
                            <span class="text-gray-400 block text-[11px] font-medium">Vendor Pembuat:</span>
                            <span class="font-bold text-gray-900">{{ $moldRequest->vendor_name ?: 'Belum diisi' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[11px] font-medium">Mulai Pengerjaan:</span>
                            <span class="font-bold text-gray-800 font-mono tabular-nums">{{ $moldRequest->start_date ? $moldRequest->start_date->format('d M Y') : '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[11px] font-medium">Target Selesai:</span>
                            <span class="font-bold text-gray-800 font-mono tabular-nums">{{ $moldRequest->target_date ? $moldRequest->target_date->format('d M Y') : '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[11px] font-medium">PIC Monitoring IFU:</span>
                            <span class="font-bold text-gray-800">{{ $moldRequest->pic_name ?: 'Belum ditentukan' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[11px] font-medium">Update Terakhir IFU:</span>
                            <span class="font-bold text-gray-800 block">{{ $moldRequest->lastUpdater ? $moldRequest->lastUpdater->name : ($moldRequest->creator ? $moldRequest->creator->name : 'System') }}</span>
                            @if($moldRequest->progress_updated_at)
                                <span class="text-[10px] text-gray-500 font-mono tabular-nums">{{ $moldRequest->progress_updated_at->format('d M Y, H:i') }} WIB</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Big Progress Bar -->
                <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden">
                    <div class="h-3 rounded-full transition-all duration-300 {{ $moldRequest->total_progress >= 100 ? 'bg-emerald-600' : ($moldRequest->total_progress >= 50 ? 'bg-blue-600' : 'bg-amber-500') }}"
                         style="width: {{ $moldRequest->total_progress }}%"></div>
                </div>

                @if($moldRequest->last_progress_note)
                    <div class="mt-4 p-3.5 bg-blue-50/70 border border-blue-200 rounded-lg text-xs text-slate-800">
                        <span class="font-bold text-blue-900 block mb-0.5">Catatan Update Progress Terbaru (IFU / Moldshop):</span>
                        <span>{{ $moldRequest->last_progress_note }}</span>
                    </div>
                @endif

                @if($moldRequest->notes)
                    <div class="mt-4 pt-3.5 border-t border-gray-100 text-xs text-gray-600 flex items-start gap-2">
                        <span class="font-bold text-gray-700 shrink-0">Catatan Spesifikasi:</span>
                        <span>{{ $moldRequest->notes }}</span>
                    </div>
                @endif
            </div>

            <!-- SECTION 1: TAHAPAN PENGERJAAN SPK (5 TAHAPAN STANDAR) -->
            <div class="bg-white rounded-xl border border-gray-200 p-6">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-5 pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Tahapan Fabrikasi Pembuatan Mold (5 Tahapan Standar)</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Tim Moldshop / IFU dapat memperbarui status tiap tahapan sesuai laporan vendor, atau memakai tombol Update Progress IFU untuk persentase langsung.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    @foreach($moldRequest->stages as $stage)
                        @php
                            $stagePayload = [
                                'id' => $stage->id,
                                'stage_name' => $stage->stage_name,
                                'status' => $stage->status,
                                'notes' => $stage->notes ?? '',
                            ];
                        @endphp
                        <div class="border rounded-xl p-4 flex flex-col justify-between {{ $stage->status === 'Completed' ? 'border-emerald-300 bg-emerald-50/30' : ($stage->status === 'In Progress' ? 'border-blue-300 bg-blue-50/20' : 'border-gray-200 bg-gray-50/40') }}">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-mono font-bold text-gray-400">Step {{ $stage->stage_order }}</span>
                                    @if($stage->status === 'Completed')
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Completed</span>
                                    @elseif($stage->status === 'In Progress')
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-blue-100 text-blue-800">In Progress</span>
                                    @else
                                        <span class="text-[10px] font-medium px-2 py-0.5 rounded bg-gray-200 text-gray-700">Pending</span>
                                    @endif
                                </div>
                                <h4 class="font-bold text-gray-900 text-sm">{{ $stage->stage_name }}</h4>
                                <p class="text-xs text-gray-500 mt-0.5">Bobot: <span class="font-bold text-gray-700 font-mono tabular-nums">{{ $stage->weight_percent }}%</span></p>

                                @if($stage->notes)
                                    <p class="text-[11px] text-gray-600 mt-2.5 bg-white p-2 rounded-lg border border-gray-200">
                                        "{{ $stage->notes }}"
                                    </p>
                                @endif

                                @if($stage->completed_at)
                                    <div class="text-[10px] text-emerald-700 font-mono tabular-nums mt-2">
                                        Selesai: {{ $stage->completed_at->format('d M Y') }}
                                    </div>
                                @endif
                            </div>

                            @if($canUpdateProgress)
                                <div class="mt-4 pt-3 border-t border-gray-200/70">
                                    <button type="button" @click="openStageModal(@js($stagePayload))" class="w-full py-1.5 px-3 bg-white hover:bg-gray-100 text-gray-800 border border-gray-300 rounded-lg text-xs font-semibold transition flex items-center justify-center gap-1 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        Update Tahapan
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- SECTION 2: CHECKLIST PART & MATERIAL -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <div class="p-5 border-b border-gray-200 bg-gray-50/70 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Checklist Kebutuhan Part & Material Mold</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Daftar kebutuhan suku cadang, baja blok, dan material cetakan untuk SPK ini</p>
                    </div>
                    @if($canUpdateProgress)
                        <button type="button" @click="showMaterialModal = true" class="px-3.5 py-1.5 bg-blue-600 text-white rounded-lg text-xs font-bold hover:bg-blue-700 transition inline-flex items-center gap-1 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Tambah Part / Material
                        </button>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left whitespace-nowrap">
                        <thead class="text-[11px] text-gray-500 uppercase tracking-wider bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3 text-center w-12 border-r border-gray-200">No.</th>
                                <th class="px-5 py-3 border-r border-gray-200">Nama Part / Komponen</th>
                                <th class="px-4 py-3 text-center border-r border-gray-200 w-32">Kebutuhan Qty</th>
                                <th class="px-4 py-3 text-center border-r border-gray-200 w-32">Tersedia Qty</th>
                                <th class="px-4 py-3 text-center border-r border-gray-200 w-36">Status Pengadaan</th>
                                <th class="px-5 py-3 border-r border-gray-200">Catatan</th>
                                @if($canUpdateProgress)
                                    <th class="px-4 py-3 text-center w-20">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($moldRequest->materials as $idx => $mat)
                                <tr class="bg-white hover:bg-slate-50 transition">
                                    <td class="px-4 py-3 text-center text-gray-500 border-r border-gray-100 font-mono tabular-nums text-xs">{{ $idx + 1 }}</td>
                                    <td class="px-5 py-3 font-bold text-gray-900 border-r border-gray-100 text-xs">{{ $mat->part_name }}</td>
                                    <td class="px-4 py-3 text-center border-r border-gray-100 font-bold font-mono tabular-nums text-xs">{{ $mat->required_qty }} pcs</td>
                                    <td class="px-4 py-3 text-center border-r border-gray-100 font-bold font-mono tabular-nums text-xs text-blue-600">{{ $mat->available_qty }} pcs</td>
                                    <td class="px-4 py-3 text-center border-r border-gray-100">
                                        @if($mat->status === 'Tersedia' || $mat->status === 'Selesai')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $mat->status }}</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">{{ $mat->status }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-gray-500 text-xs border-r border-gray-100">{{ $mat->notes ?: '-' }}</td>
                                    @if($canUpdateProgress)
                                        <td class="px-4 py-3 text-center">
                                            <form action="{{ route('mold-requests.materials.destroy', [$moldRequest->id, $mat->id]) }}" method="POST" onsubmit="return confirm('Hapus part material ini dari checklist SPK?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-semibold px-2 py-1 hover:bg-rose-50 rounded transition cursor-pointer">Hapus</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canUpdateProgress ? 7 : 6 }}" class="px-6 py-10 text-center text-gray-400 text-xs">
                                        <p class="font-medium text-gray-600">Belum ada checklist kebutuhan part untuk SPK ini.</p>
                                        @if($canUpdateProgress)
                                            <p class="text-[11px] text-gray-400 mt-0.5">Klik tombol "Tambah Part / Material" di atas untuk menambahkan daftar kebutuhan.</p>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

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
                            <p class="text-xs text-gray-500 mt-0.5">{{ $moldRequest->spk_number }} ({{ $moldRequest->mold_name }})</p>
                        </div>
                        <button type="button" @click="showProgressModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form action="{{ route('mold-requests.progress.update', $moldRequest->id) }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')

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
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Catatan Update Progress (IFU / Moldshop)</label>
                            <textarea name="last_progress_note" rows="3" x-model="progressForm.last_progress_note" placeholder="Catat laporan progress terbaru dari vendor, jadwal trial, atau kendala..." class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500"></textarea>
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

            <!-- MODAL: UPDATE TAHAPAN -->
            <div x-show="showStageModal"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
                 style="display: none;"
                 x-cloak>
                <div class="bg-white rounded-xl shadow-lg w-full max-w-md overflow-hidden border border-gray-200"
                     @click.away="showStageModal = false">
                    <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <h3 class="text-gray-900 font-bold text-sm">
                            Update Tahapan: <span x-text="activeStage ? activeStage.stage_name : ''"></span>
                        </h3>
                        <button type="button" @click="showStageModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form :action="'{{ url('/mold-requests/' . $moldRequest->id . '/stages') }}/' + (activeStage ? activeStage.id : '')" method="POST" class="p-6 space-y-4">
                        @csrf @method('PUT')

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Status Tahapan <span class="text-red-500">*</span></label>
                            <select name="status" class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 bg-white focus:ring-blue-500 focus:border-blue-500 font-medium" x-model="activeStage.status">
                                <option value="Pending">Pending (Belum Mulai)</option>
                                <option value="In Progress">In Progress (Sedang Dikerjakan)</option>
                                <option value="Completed">Completed (Tahapan Selesai)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Catatan Progress / Hasil Pengerjaan</label>
                            <textarea name="notes" rows="3" placeholder="Catatan progress dari vendor atau hasil verifikasi IFU..." class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500 placeholder:text-gray-400" x-model="activeStage.notes"></textarea>
                        </div>

                        <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                            <button type="button" @click="showStageModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-lg text-xs font-bold hover:bg-blue-700 transition inline-flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL: TAMBAH MATERIAL -->
            <div x-show="showMaterialModal"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
                 style="display: none;"
                 x-cloak>
                <div class="bg-white rounded-xl shadow-lg w-full max-w-md overflow-hidden border border-gray-200"
                     @click.away="showMaterialModal = false">
                    <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <h3 class="text-gray-900 font-bold text-sm">Tambah Kebutuhan Part / Material</h3>
                        <button type="button" @click="showMaterialModal = false" aria-label="Tutup modal" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form action="{{ route('mold-requests.materials.store', $moldRequest->id) }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Nama Part / Material <span class="text-red-500">*</span></label>
                            <input type="text" name="part_name" required placeholder="Contoh: Core Block Baja SKD61, Angular Pin, Spring" class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Dibutuhkan (Qty) <span class="text-red-500">*</span></label>
                                <input type="number" name="required_qty" required min="1" value="1" class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Tersedia (Qty)</label>
                                <input type="number" name="available_qty" min="0" value="0" class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Status Pengadaan</label>
                            <select name="status" class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 bg-white focus:ring-blue-500 focus:border-blue-500 font-medium">
                                <option value="Menunggu Pengadaan">Menunggu Pengadaan</option>
                                <option value="Tersedia">Tersedia</option>
                                <option value="Selesai">Selesai</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">Catatan Spesifikasi</label>
                            <input type="text" name="notes" placeholder="Catatan supplier, ukuran dimensi, grade material..." class="w-full border-gray-300 rounded-lg text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500 placeholder:text-gray-400">
                        </div>

                        <div class="flex justify-end space-x-2.5 pt-3 border-t border-gray-100">
                            <button type="button" @click="showMaterialModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-lg text-xs font-bold hover:bg-blue-700 transition inline-flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                Tambahkan Material
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
