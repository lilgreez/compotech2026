<x-app-layout>
    <x-slot name="title">DAS - Master User</x-slot>

    <div
        class="max-w-7xl mx-auto space-y-6"
        x-data="{
            currentView: 'table',
            showDeleteModal: false,
            submitting: false,
            baseUrl: @js(url('/operators')),
            formData: { id: '', nik: '', name: '', email: '', department: '', role_id: '' },

            openAdd() {
                this.submitting = false;
                this.currentView = 'add';
            },
            openEdit(user) {
                this.submitting = false;
                this.formData = {
                    id: user.id,
                    nik: user.nik || '',
                    name: user.name || '',
                    email: user.email || '',
                    department: user.department || '',
                    role_id: user.role_id || ''
                };
                this.currentView = 'edit';
            },
            openDelete(user) {
                this.submitting = false;
                this.formData = { id: user.id, name: user.name, email: user.email };
                this.showDeleteModal = true;
            }
        }"
        @keydown.escape.window="showDeleteModal = false"
    >
        <!-- Header Card -->
        <div class="bg-white rounded-xl border border-gray-200 px-6 py-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="p-2.5 bg-slate-900 rounded-lg text-white shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-gray-900 tracking-tight">Master User</h1>
                        <p class="text-xs text-gray-500 mt-0.5">Kelola seluruh akun pengguna, kredensial login, departemen, dan penugasan role sistem.</p>
                    </div>
                </div>

                <div x-show="currentView === 'table'" class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('rbac.index') }}" class="h-9 px-3.5 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold transition inline-flex items-center whitespace-nowrap">
                        Master Roles
                    </a>
                    <button
                        type="button"
                        @click="openAdd()"
                        class="h-9 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah User</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Flash Messages -->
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
                <p class="font-bold mb-1">Terdapat kesalahan input:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- =============================================================== -->
        <!-- TABLE VIEW: ALL USER ACCOUNTS                                   -->
        <!-- =============================================================== -->
        <div x-show="currentView === 'table'" class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
            <!-- Role Filter Tabs -->
            <div class="px-5 pt-4 border-b border-gray-200 bg-slate-50/70 flex flex-wrap items-center gap-1.5">
                <a
                    href="{{ route('operators.index', array_filter(['search' => $search ?: null, 'per_page' => $perPage])) }}"
                    class="px-3.5 py-2 text-xs font-semibold rounded-t-lg border-b-2 transition inline-flex items-center gap-1.5 {{ $roleFilter === 'all' ? 'border-blue-600 text-blue-700 bg-white' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-white/60' }}"
                >
                    <span>Semua User</span>
                    <span class="px-1.5 py-0.5 rounded text-[11px] tabular-nums {{ $roleFilter === 'all' ? 'bg-blue-50 text-blue-700' : 'bg-gray-200/80 text-gray-600' }}">{{ $totalUsers }}</span>
                </a>

                @foreach($roles as $role)
                    <a
                        href="{{ route('operators.index', array_filter(['role' => $role->name, 'search' => $search ?: null, 'per_page' => $perPage])) }}"
                        class="px-3.5 py-2 text-xs font-semibold rounded-t-lg border-b-2 transition inline-flex items-center gap-1.5 {{ $roleFilter === $role->name ? 'border-blue-600 text-blue-700 bg-white' : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-white/60' }}"
                    >
                        <span>{{ $role->name }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[11px] tabular-nums {{ $roleFilter === $role->name ? 'bg-blue-50 text-blue-700' : 'bg-gray-200/80 text-gray-600' }}">{{ $role->users_count }}</span>
                    </a>
                @endforeach
            </div>

            <!-- Search & Per-Page Bar -->
            <div class="p-4 border-b border-gray-100">
                <form method="GET" action="{{ route('operators.index') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    @if($roleFilter !== 'all')
                        <input type="hidden" name="role" value="{{ $roleFilter }}">
                    @endif

                    <div class="flex items-center gap-2 text-xs text-gray-600">
                        <span>Tampilkan</span>
                        <select name="per_page" onchange="this.form.submit()" class="h-9 border-gray-300 rounded-lg text-xs text-gray-700 bg-white focus:ring-blue-500 focus:border-blue-500">
                            @foreach([10, 25, 50, 100] as $opt)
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
                                placeholder="Cari NIK, Nama, Email, atau Departemen..."
                                class="h-9 w-full pl-9 pr-3 text-xs bg-white border border-gray-300 rounded-lg text-gray-900 focus:ring-blue-500 focus:border-blue-500"
                            >
                        </div>
                        <button type="submit" class="h-9 px-3.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold cursor-pointer transition whitespace-nowrap">
                            Cari
                        </button>
                        @if($search !== '' || $roleFilter !== 'all')
                            <a href="{{ route('operators.index') }}" class="h-9 px-3 bg-white hover:bg-gray-50 border border-gray-300 text-gray-600 rounded-lg text-xs font-semibold inline-flex items-center whitespace-nowrap transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left whitespace-nowrap">
                    <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 border-b border-gray-200 tracking-wider">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 font-semibold text-center border-r border-gray-200 w-14">No.</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold border-r border-gray-200">NIK</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold border-r border-gray-200">Nama & Email Login</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold text-center border-r border-gray-200">Role</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold border-r border-gray-200">Departemen</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold text-center w-40">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($users as $index => $user)
                            @php
                                $primaryRole = $user->roles->first();
                                $roleName = $primaryRole?->name ?? 'Belum Ada Role';
                                $roleBadge = match($roleName) {
                                    'Admin' => 'bg-slate-900 text-white border-slate-900',
                                    'Supervisor' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'Maintenance' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'Operator' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'PPIC' => 'bg-slate-100 text-slate-700 border-slate-300',
                                    default => 'bg-red-50 text-red-700 border-red-200',
                                };
                                $isSelf = (int) $user->id === (int) auth()->id();
                                $userPayload = [
                                    'id' => $user->id,
                                    'nik' => $user->nik ?? '',
                                    'name' => $user->name,
                                    'email' => $user->email,
                                    'department' => $user->department ?? '',
                                    'role_id' => $primaryRole?->id ?? '',
                                ];
                            @endphp
                            <tr class="bg-white hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5 text-center text-gray-500 border-r border-gray-100 tabular-nums">
                                    {{ $users->firstItem() + $index }}
                                </td>

                                <td class="px-5 py-3.5 border-r border-gray-100">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-semibold text-slate-800 tabular-nums">
                                        {{ $user->nik ?: '-' }}
                                    </span>
                                </td>

                                <td class="px-5 py-3.5 border-r border-gray-100">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 rounded-lg bg-blue-50 border border-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0 uppercase">
                                            {{ substr($user->name, 0, 2) }}
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900 flex items-center gap-1.5">
                                                <span>{{ $user->name }}</span>
                                                @if($isSelf)
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Anda</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-gray-500 mt-0.5">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-3.5 text-center border-r border-gray-100">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $roleBadge }}">
                                        {{ $roleName }}
                                    </span>
                                </td>

                                <td class="px-5 py-3.5 text-gray-600 border-r border-gray-100">
                                    {{ $user->department ?: '-' }}
                                </td>

                                <td class="px-5 py-3.5 text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="openEdit(@js($userPayload))"
                                            class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold cursor-pointer inline-flex items-center gap-1 transition"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            <span>Edit</span>
                                        </button>
                                        @if($isSelf)
                                            <button
                                                type="button"
                                                disabled
                                                title="Tidak dapat menghapus akun yang sedang login"
                                                class="px-3 py-1.5 bg-gray-100 text-gray-400 border border-gray-200 rounded-lg text-xs font-semibold cursor-not-allowed inline-flex items-center gap-1"
                                            >
                                                <span>Delete</span>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                @click="openDelete(@js($userPayload))"
                                                class="px-3 py-1.5 bg-white hover:bg-red-50 text-red-600 border border-red-200 rounded-lg text-xs font-semibold cursor-pointer inline-flex items-center gap-1 transition"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                <span>Delete</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center bg-white">
                                    <div class="max-w-sm mx-auto">
                                        <div class="w-12 h-12 mx-auto rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-800">Belum ada data akun user</p>
                                        <p class="text-xs text-gray-500 mt-1">Sesuaikan filter pencarian atau klik tombol "Tambah User" di atas.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages() || $users->total() > 0)
                <div class="px-5 py-3.5 border-t border-gray-200 bg-gray-50 flex flex-col sm:flex-row items-center justify-between text-xs text-gray-500 gap-3">
                    <div class="tabular-nums">
                        Menampilkan <strong class="text-gray-800">{{ $users->firstItem() ?? 0 }}</strong> sampai <strong class="text-gray-800">{{ $users->lastItem() ?? 0 }}</strong> dari <strong class="text-gray-800">{{ $users->total() }}</strong> user
                    </div>
                    <div>
                        {{ $users->links() }}
                    </div>
                </div>
            @endif
        </div>

        <!-- =============================================================== -->
        <!-- ADD USER FORM                                                   -->
        <!-- =============================================================== -->
        <div x-show="currentView === 'add'" x-cloak style="display: none;" class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50/70 flex items-center gap-3">
                <button type="button" @click="currentView = 'table'" class="w-9 h-9 rounded-lg border border-gray-200 bg-white text-gray-500 hover:text-gray-900 flex items-center justify-center cursor-pointer transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </button>
                <div>
                    <h3 class="text-base font-bold text-gray-900">Tambah Akun User Baru</h3>
                    <p class="text-xs text-gray-500">Buat kredensial login baru dan tentukan role akses pengguna.</p>
                </div>
            </div>

            <form action="{{ route('operators.store') }}" method="POST" @submit="submitting = true" class="p-6">
                @csrf
                <div class="max-w-3xl space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Nama Lengkap <span class="text-red-600">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Budi Santoso" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Alamat Email (Login) <span class="text-red-600">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" required placeholder="contoh@ifu.com" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">NIK</label>
                            <input type="text" name="nik" value="{{ old('nik') }}" placeholder="Contoh: OPR-002" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Role Akses <span class="text-red-600">*</span></label>
                            <select name="role_id" required class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 bg-white focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- Pilih Role --</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Departemen</label>
                            <input type="text" name="department" value="{{ old('department') }}" placeholder="Contoh: Produksi Diecast / Moldshop / PPIC" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="border-t border-gray-100 pt-4">
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Password <span class="text-red-600">*</span></label>
                            <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="border-t border-gray-100 pt-4">
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Konfirmasi Password <span class="text-red-600">*</span></label>
                            <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi password" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-200 flex justify-end gap-2">
                        <button type="button" @click="currentView = 'table'" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan User'"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- =============================================================== -->
        <!-- EDIT USER FORM                                                  -->
        <!-- =============================================================== -->
        <div x-show="currentView === 'edit'" x-cloak style="display: none;" class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50/70 flex items-center gap-3">
                <button type="button" @click="currentView = 'table'" class="w-9 h-9 rounded-lg border border-gray-200 bg-white text-gray-500 hover:text-gray-900 flex items-center justify-center cursor-pointer transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </button>
                <div>
                    <h3 class="text-base font-bold text-gray-900">Edit Data Akun User</h3>
                    <p class="text-xs text-gray-500" x-text="`${formData.name} (${formData.email})`"></p>
                </div>
            </div>

            <form :action="`${baseUrl}/${formData.id}`" method="POST" @submit="submitting = true" class="p-6">
                @csrf
                @method('PUT')
                <div class="max-w-3xl space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Nama Lengkap <span class="text-red-600">*</span></label>
                            <input type="text" name="name" x-model="formData.name" required class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Alamat Email (Login) <span class="text-red-600">*</span></label>
                            <input type="email" name="email" x-model="formData.email" required class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">NIK</label>
                            <input type="text" name="nik" x-model="formData.nik" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Role Akses <span class="text-red-600">*</span></label>
                            <select name="role_id" x-model="formData.role_id" required class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 bg-white focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- Pilih Role --</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Departemen</label>
                            <input type="text" name="department" x-model="formData.department" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="border-t border-gray-100 pt-4">
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Password Baru</label>
                            <input type="password" name="password" placeholder="Kosongkan jika tidak diubah" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="border-t border-gray-100 pt-4">
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" placeholder="Kosongkan jika tidak diubah" class="w-full border-gray-300 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">
                        Kosongkan kolom password jika hanya memperbarui profil, email, departemen, atau role user.
                    </div>

                    <div class="pt-4 border-t border-gray-200 flex justify-end gap-2">
                        <button type="button" @click="currentView = 'table'" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- =============================================================== -->
        <!-- DELETE CONFIRMATION MODAL                                       -->
        <!-- =============================================================== -->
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
                    <h3 class="text-base font-bold text-gray-900">Hapus Akun User?</h3>
                    <p class="text-xs text-gray-500 mt-0.5" x-text="`${formData.name} (${formData.email})`"></p>
                </div>
                <form :action="`${baseUrl}/${formData.id}`" method="POST" @submit="submitting = true" class="p-6 space-y-4">
                    @csrf
                    @method('DELETE')
                    <p class="text-xs text-gray-600 leading-relaxed">
                        Anda yakin ingin menghapus akun <strong class="text-gray-900" x-text="formData.name"></strong>? Akses login pengguna ini akan dicabut permanen.
                    </p>
                    <div class="pt-3 border-t border-gray-200 flex justify-end gap-2">
                        <button type="button" @click="showDeleteModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-xs font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-text="submitting ? 'Menghapus...' : 'Ya, Hapus Akun'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
