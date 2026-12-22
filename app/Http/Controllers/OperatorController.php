<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class OperatorController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $roleFilter = (string) $request->input('role', 'all');
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $roles = Role::withCount('users')->orderBy('id')->get();
        $totalUsers = User::count();

        $query = User::with('roles');

        if ($roleFilter !== '' && $roleFilter !== 'all') {
            if ($roleFilter === 'unassigned') {
                $query->doesntHave('roles');
            } else {
                $query->whereHas('roles', function ($q) use ($roleFilter) {
                    $q->where('roles.name', $roleFilter);
                });
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        return view('admin.operators.index', compact(
            'users',
            'roles',
            'totalUsers',
            'roleFilter',
            'search',
            'perPage'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => 'nullable|string|max:100|unique:users,nik',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'department' => 'nullable|string|max:255',
            'role_id' => 'required|integer|exists:roles,id',
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'nik' => $validated['nik'] ? trim($validated['nik']) : null,
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'department' => $validated['department'] ? trim($validated['department']) : null,
                'password' => Hash::make($validated['password']),
                'email_verified_at' => now(),
            ]);

            $user->roles()->sync([(int) $validated['role_id']]);

            return $user;
        });

        return back()->with('success', "Akun user {$user->name} ({$user->email}) berhasil ditambahkan!");
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $user = User::with('roles')->findOrFail($id);

        $validated = $request->validate([
            'nik' => 'nullable|string|max:100|unique:users,nik,' . $user->id,
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'department' => 'nullable|string|max:255',
            'role_id' => 'required|integer|exists:roles,id',
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        // Cegah Admin mencabut role Admin dari dirinya sendiri
        $targetRole = Role::findOrFail($validated['role_id']);
        if ((int) $user->id === (int) auth()->id() && $targetRole->name !== 'Admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan role Admin dari akun Anda sendiri.');
        }

        DB::transaction(function () use ($user, $validated, $request) {
            $user->nik = $validated['nik'] ? trim($validated['nik']) : null;
            $user->name = trim($validated['name']);
            $user->email = strtolower(trim($validated['email']));
            $user->department = $validated['department'] ? trim($validated['department']) : null;

            if ($request->filled('password')) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();
            $user->roles()->sync([(int) $validated['role_id']]);
        });

        return back()->with('success', "Data akun user {$user->name} berhasil diperbarui!");
    }

    public function destroy($id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "Akun user {$name} berhasil dihapus!");
    }
}
