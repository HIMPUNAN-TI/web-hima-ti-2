<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsersController extends Controller
{
    public function index()
    {
        $users = User::with('assignedEvents')->orderByDesc('id')->get();
        $viewData = [
            'title' => 'Users & Hak Akses',
            'users' => $users,
        ];
        
        return view('admin.users.index', $viewData);
    }

    public function create()
    {
        $events = Event::orderBy('name')->get(['id', 'name', 'date']);
        return view('admin.users.add', compact('events'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'panitia', 'member'])],
        ]);

        $password = $validated['password'] ?? null;
        if ($password === null || $password === '') {
            $password = '12345678';
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($password),
            'role' => $validated['role'],
            'email_verified_at' => in_array($validated['role'], ['admin', 'panitia']) ? now() : null,
        ]);

        $this->syncPanitiaEvents($user, $request);

        return redirect()->route('users.index')->with('success', 'User berhasil dibuat.');
    }

    public function edit(User $user)
    {
        $user->load('assignedEvents');
        $events = Event::orderBy('name')->get(['id', 'name', 'date']);
        return view('admin.users.edit', compact('user', 'events'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'panitia', 'member'])],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);
        $this->syncPanitiaEvents($user, $request);

        return redirect()->route('users.index')->with('success', 'User & hak akses berhasil diperbarui.');
    }

    protected function syncPanitiaEvents(User $user, Request $request): void
    {
        if ($user->role !== 'panitia') {
            $user->assignedEvents()->detach();
            return;
        }

        $assigned = $request->input('panitia_events', []);
        $syncData = [];

        foreach ($assigned as $eventId => $perms) {
            if (!empty($perms['assigned'])) {
                $syncData[(int) $eventId] = [
                    'can_verify_payment' => !empty($perms['can_verify_payment']),
                    'can_manage_attendance' => !empty($perms['can_manage_attendance']),
                    'can_export_report' => !empty($perms['can_export_report']),
                ];
            }
        }

        $user->assignedEvents()->sync($syncData);
    }

    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->route('users.index')->with('success', 'User berhasil dihapus.');
    }
}


