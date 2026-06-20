<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class StaffAdminController extends Controller
{
    public function users(Request $request)
    {
        $this->assertAdmin($request->user());

        $roles = ['admin', 'investigator', 'analyst', 'operator', 'staff'];
        $users = User::query()
            ->whereIn('role', $roles)
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 WHEN 'investigator' THEN 1 WHEN 'analyst' THEN 2 WHEN 'operator' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('staff.admin.users', [
            'users' => $users,
            'summary' => [
                'total_users' => User::query()->whereIn('role', $roles)->count(),
                'total_admins' => User::query()->where('role', 'admin')->count(),
                'total_investigators' => User::query()->where('role', 'investigator')->count(),
                'total_analysts' => User::query()->where('role', 'analyst')->count(),
                'total_operators' => User::query()->where('role', 'operator')->count(),
                'migrated_accounts' => User::query()->where('role', 'staff')->count(),
                'active_users' => User::query()->whereIn('role', $roles)->where('is_active', true)->count(),
                'inactive_users' => User::query()->whereIn('role', $roles)->where('is_active', false)->count(),
            ],
        ]);
    }

    public function storeUser(Request $request)
    {
        $this->assertAdmin($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:admin,investigator,operator'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newUser = User::create([
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'phone' => filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null,
            'role' => (string) $validated['role'],
            'password' => (string) $validated['password'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record($request->user(), 'USER_CREATED', $newUser, [
            'email' => $newUser->email,
            'role' => $newUser->role,
        ], $request->ip(), $request->userAgent());

        return redirect()
            ->route('staff.admin.users')
            ->with('status', 'VISIORA user '.$newUser->name.' created successfully.');
    }

    private function assertAdmin(?User $user): void
    {
        if (!$user || $user->role !== 'admin') {
            abort(403, 'Unauthorized access.');
        }
    }

    public function destroy(Request $request, User $user)
    {
        $this->assertAdmin($request->user());
        
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        AuditLog::record($request->user(), 'USER_DELETED', $user, [
            'details' => "Deleted user: {$user->name} ({$user->email})"
        ]);

        $user->delete();

        return back()->with('success', 'User account deleted successfully.');
    }
}
