<?php

namespace App\Http\Controllers;

use App\Models\MasterDieset;
use App\Models\MasterInspection;
use App\Models\RepairTicket;
use App\Models\RepairTicketLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RepairTicketController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $statusFilter = $request->input('status', 'all');
        $priorityFilter = $request->input('priority', 'all');
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $baseQuery = RepairTicket::query();

        // KPI Metrics
        $totalTickets = (clone $baseQuery)->count();
        $openTickets = (clone $baseQuery)->where('status', 'Open')->count();
        $inProgressTickets = (clone $baseQuery)->where('status', 'In Progress')->count();
        $pendingPartTickets = (clone $baseQuery)->where('status', 'Pending Part')->count();
        $resolvedTickets = (clone $baseQuery)->whereIn('status', ['Resolved', 'Closed'])->count();
        $urgentTickets = (clone $baseQuery)->where('priority', 'Urgent')->whereNotIn('status', ['Resolved', 'Closed'])->count();

        $query = RepairTicket::with(['dieset', 'part', 'reporter', 'technician']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('damage_type', 'like', "%{$search}%")
                    ->orWhere('issue_description', 'like', "%{$search}%")
                    ->orWhere('technician_name', 'like', "%{$search}%")
                    ->orWhere('technician_notes', 'like', "%{$search}%")
                    ->orWhereHas('dieset', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('kode_mold', 'like', "%{$search}%")
                            ->orWhere('ownership', 'like', "%{$search}%");
                    })
                    ->orWhereHas('technician', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('reporter', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($statusFilter !== 'all') {
            if ($statusFilter === 'Resolved') {
                $query->whereIn('status', ['Resolved', 'Closed']);
            } else {
                $query->where('status', $statusFilter);
            }
        }

        if ($priorityFilter !== 'all') {
            $query->where('priority', $priorityFilter);
        }

        // Urutan pengerjaan disesuaikan dengan status aktif & tingkat urgensi perbaikan (Urgent -> High -> Medium -> Low)
        $tickets = $query
            ->orderByRaw("CASE WHEN status IN ('Resolved', 'Closed') THEN 1 ELSE 0 END ASC")
            ->orderByRaw("FIELD(priority, 'Urgent', 'High', 'Medium', 'Low')")
            ->orderByRaw('CASE WHEN target_completion_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('target_completion_at', 'asc')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('repair-tickets.index', compact(
            'tickets',
            'search',
            'statusFilter',
            'priorityFilter',
            'perPage',
            'totalTickets',
            'openTickets',
            'inProgressTickets',
            'pendingPartTickets',
            'resolvedTickets',
            'urgentTickets'
        ));
    }

    public function create(Request $request): View
    {
        $selectedDiesetId = (int) $request->query('dieset_id', 0);

        $molds = MasterDieset::withCount('parts')
            ->orderByRaw("FIELD(status, 'Active', 'NA')")
            ->orderBy('kode_mold', 'asc')
            ->orderBy('name', 'asc')
            ->get(['id', 'kode_mold', 'name', 'ownership', 'cavity', 'status']);

        $technicians = $this->getAssignableTechnicians();
        $damageTypes = MasterInspection::where('type', 'kerusakan')
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->pluck('name');

        $user = Auth::user();
        $canSupervise = $user && ($user->hasRole('Admin') || $user->hasRole('Supervisor'));

        return view('repair-tickets.create', compact(
            'molds',
            'selectedDiesetId',
            'technicians',
            'damageTypes',
            'canSupervise'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dieset_id' => 'required|exists:master_diesets,id',
            'part_id' => 'nullable|exists:master_parts,id',
            'damage_type' => 'required|string|max:150',
            'damage_type_custom' => 'nullable|string|max:150',
            'issue_description' => 'required|string|max:2000',
            'priority' => 'required|in:Low,Medium,High,Urgent',
            'technician_name' => 'nullable|string|max:150',
            'technician_user_id' => 'nullable|exists:users,id',
            'target_completion_at' => 'nullable|date',
            'evidence_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        $damageType = $validated['damage_type'] === '__custom__'
            ? trim((string) ($validated['damage_type_custom'] ?? ''))
            : trim($validated['damage_type']);

        if ($damageType === '') {
            return back()->withInput()->withErrors(['damage_type_custom' => 'Jenis kerusakan wajib diisi.']);
        }

        $photoPath = null;
        if ($request->hasFile('evidence_photo')) {
            $photoPath = $request->file('evidence_photo')->store('repair_tickets', 'public');
        }

        $user = Auth::user();
        $canSupervise = $user && ($user->hasRole('Admin') || $user->hasRole('Supervisor'));
        $assignedTechName = null;
        $assignedTechId = null;

        if ($canSupervise) {
            $rawTechName = trim((string) ($validated['technician_name'] ?? ''));
            if ($rawTechName !== '') {
                $assignedTechName = $rawTechName;
                $matchedUser = User::where('name', $rawTechName)->first();
                $assignedTechId = $matchedUser?->id;
            } elseif (!empty($validated['technician_user_id'])) {
                $matchedUser = User::find((int) $validated['technician_user_id']);
                $assignedTechId = $matchedUser?->id;
                $assignedTechName = $matchedUser?->name;
            }
        }

        $targetAt = !empty($validated['target_completion_at'])
            ? Carbon::parse($validated['target_completion_at'])
            : null;

        $ticket = DB::transaction(function () use ($validated, $damageType, $photoPath, $assignedTechId, $assignedTechName, $targetAt) {
            $dieset = MasterDieset::findOrFail($validated['dieset_id']);

            $ticket = RepairTicket::create([
                'ticket_number' => RepairTicket::generateTicketNumber(),
                'dieset_id' => $dieset->id,
                'part_id' => $validated['part_id'] ?? null,
                'damage_type' => $damageType,
                'reporter_user_id' => Auth::id(),
                'technician_user_id' => $assignedTechId,
                'technician_name' => $assignedTechName,
                'issue_description' => trim($validated['issue_description']),
                'priority' => $validated['priority'],
                'target_completion_at' => $targetAt,
                'evidence_photo' => $photoPath,
                'status' => ($assignedTechName || $assignedTechId) ? 'In Progress' : 'Open',
                'progress_percent' => 0,
            ]);

            $noteParts = [
                "Pengajuan tiket perbaikan mold {$dieset->name}",
                "Jenis kerusakan: {$damageType}",
                "Tingkat urgensi: {$ticket->priority}",
            ];
            if ($targetAt) {
                $noteParts[] = 'Target selesai: ' . $targetAt->format('d M Y H:i') . ' WIB';
            }
            if ($assignedTechName) {
                $noteParts[] = "Langsung ditugaskan ke: {$assignedTechName}";
            }

            RepairTicketLog::create([
                'repair_ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'action' => 'Tiket Dibuat',
                'note' => implode(' | ', $noteParts),
            ]);

            return $ticket;
        });

        return redirect()->route('repair-tickets.show', $ticket->id)
            ->with('success', "Tiket perbaikan {$ticket->ticket_number} berhasil diajukan!");
    }

    public function show($id): View
    {
        $ticket = RepairTicket::with(['dieset', 'part', 'reporter', 'technician', 'logs.user'])->findOrFail($id);
        $technicians = $this->getAssignableTechnicians();

        $user = Auth::user();
        $canSupervise = $user && ($user->hasRole('Admin') || $user->hasRole('Supervisor'));
        $canUpdateProgress = $user && ($user->hasRole('Admin') || $user->hasRole('Supervisor') || $user->hasRole('Maintenance'));

        return view('repair-tickets.show', compact('ticket', 'technicians', 'canSupervise', 'canUpdateProgress'));
    }

    public function assignTechnician(Request $request, $id): RedirectResponse
    {
        $ticket = RepairTicket::findOrFail($id);

        $validated = $request->validate([
            'technician_name' => 'nullable|string|max:150',
            'technician_user_id' => 'nullable|exists:users,id',
            'priority' => 'nullable|in:Low,Medium,High,Urgent',
            'target_completion_at' => 'nullable|date',
            'note' => 'nullable|string|max:1000',
        ]);

        $rawTechName = trim((string) ($validated['technician_name'] ?? ''));
        $matchedUser = null;
        if ($rawTechName !== '') {
            $matchedUser = User::where('name', $rawTechName)->first();
        } elseif (!empty($validated['technician_user_id'])) {
            $matchedUser = User::find((int) $validated['technician_user_id']);
            $rawTechName = $matchedUser?->name ?? '';
        }

        DB::transaction(function () use ($ticket, $validated, $rawTechName, $matchedUser) {
            $oldPriority = $ticket->priority;
            $ticket->technician_name = $rawTechName !== '' ? $rawTechName : null;
            $ticket->technician_user_id = $matchedUser?->id;

            if (!empty($validated['priority'])) {
                $ticket->priority = $validated['priority'];
            }
            if (!empty($validated['target_completion_at'])) {
                $ticket->target_completion_at = Carbon::parse($validated['target_completion_at']);
            }
            if ($rawTechName !== '' && $ticket->status === 'Open') {
                $ticket->status = 'In Progress';
            }
            $ticket->save();

            $details = [
                $rawTechName !== ''
                    ? "Tiket ditugaskan kepada {$rawTechName}."
                    : 'Penugasan teknisi dikosongkan (belum ditentukan).',
            ];
            if ($ticket->priority !== $oldPriority) {
                $details[] = "Urgensi disesuaikan oleh supervisi: {$oldPriority} -> {$ticket->priority}.";
            }
            if ($ticket->target_completion_at) {
                $details[] = 'Target selesai: ' . $ticket->target_completion_at->format('d M Y H:i') . ' WIB.';
            }
            if (!empty($validated['note'])) {
                $details[] = 'Catatan supervisi: ' . trim($validated['note']);
            }

            RepairTicketLog::create([
                'repair_ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'action' => 'Penugasan & Pengaturan Supervisi',
                'note' => implode(' ', $details),
            ]);
        });

        return back()->with('success', "Penugasan teknisi {$technician->name}, urgensi ({$ticket->priority}), dan target waktu berhasil disimpan!");
    }

    public function updateProgress(Request $request, $id): RedirectResponse
    {
        $ticket = RepairTicket::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:Open,In Progress,Pending Part,Resolved,Closed',
            'progress_percent' => 'required|integer|min:0|max:100',
            'technician_notes' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($ticket, $validated) {
            $oldStatus = $ticket->status;
            $ticket->status = $validated['status'];
            $ticket->progress_percent = (int) $validated['progress_percent'];
            $ticket->technician_notes = $validated['technician_notes'] ?? null;

            if (in_array($validated['status'], ['Resolved', 'Closed'], true) && !$ticket->resolved_at) {
                $ticket->resolved_at = Carbon::now();
            }

            $ticket->save();

            RepairTicketLog::create([
                'repair_ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'action' => 'Update Progress',
                'note' => "Status diubah dari [{$oldStatus}] ke [{$ticket->status}], progress: {$ticket->progress_percent}%." . ($ticket->technician_notes ? " Catatan teknisi: {$ticket->technician_notes}" : ''),
            ]);
        });

        return back()->with('success', 'Progress perbaikan tiket berhasil diperbarui!');
    }

    public function destroy($id): RedirectResponse
    {
        $ticket = RepairTicket::findOrFail($id);
        $ticket->delete();

        return redirect()->route('repair-tickets.index')->with('success', 'Tiket perbaikan berhasil dihapus.');
    }

    private function getAssignableTechnicians()
    {
        $techs = User::with('roles')
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', ['Maintenance', 'Supervisor', 'Admin']);
            })
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'email']);

        if ($techs->isEmpty()) {
            return User::with('roles')->orderBy('name', 'asc')->get(['id', 'name', 'email']);
        }

        return $techs;
    }
}
