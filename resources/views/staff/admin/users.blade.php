@extends('layouts.app')

@section('content')
    <div class="card">
        <div style="display:flex;gap:1rem;align-items:center;justify-content:space-between;flex-wrap:wrap;">
            <div>
                <h1>Security Users</h1>
                <p>Manage VISIORA console access for administrators, investigators, analysts, and operators.</p>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        @foreach ([
            'total_users' => 'Total users',
            'total_admins' => 'Administrators',
            'total_investigators' => 'Investigators',
            'total_analysts' => 'Analysts',
            'total_operators' => 'Operators',
            'migrated_accounts' => 'Migrated accounts',
        ] as $key => $label)
            <div class="card">
                <p class="muted" style="margin:0 0 .35rem;">{{ $label }}</p>
                <h2 style="margin:0;">{{ number_format((int) ($summary[$key] ?? 0)) }}</h2>
            </div>
        @endforeach
    </div>

    <form class="card" method="POST" action="{{ route('staff.admin.users.store') }}">
        @csrf
        <h2>Create User</h2>
        <div class="grid grid-2">
            <div>
                <label for="name">Full Name</label>
                <input id="name" name="name" value="{{ old('name') }}" required>
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div>
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone') }}">
            </div>
            <div>
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <option value="investigator" @selected(old('role', 'investigator') === 'investigator')>Investigator</option>
                    <option value="operator" @selected(old('role') === 'operator')>Operator</option>
                    <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                </select>
            </div>
            <div>
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
            </div>
            <div>
                <label for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required>
            </div>
        </div>
        <label style="display:flex;gap:.45rem;align-items:center;margin-top:.8rem;">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') == '1') style="width:auto;">
            Account active
        </label>
        <div style="margin-top:1rem;">
            <button type="submit">Create VISIORA User</button>
        </div>
    </form>

    <div class="card">
        <h2>User Accounts</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            {{ $user->name }}
                            @if ($user->phone)
                                <div class="muted">{{ $user->phone }}</div>
                            @endif
                        </td>
                        <td>{{ $user->email }}</td>
                        <td><span class="chip">{{ method_exists($user, 'roleLabel') ? $user->roleLabel() : ucfirst($user->role) }}</span></td>
                        <td><span class="chip">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            @if ($user->id !== auth()->id())
                                <button type="button" class="btn-secondary" style="background:#b42318; color:white; border:none; padding:0.4rem 0.8rem; font-size:0.85rem;" onclick="openDeleteModal({{ $user->id }}, '{{ addslashes($user->name) }}')">
                                    Delete
                                </button>
                                <form id="delete-form-{{ $user->id }}" method="POST" action="{{ route('staff.admin.users.destroy', $user) }}" style="display:none;">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @else
                                <span class="muted" style="font-size:0.85rem;">(You)</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $users->links() }}
    </div>

    {{-- Modern Delete Confirmation Modal --}}
    <div id="deleteModal" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-gray-900/60 backdrop-blur-sm transition-opacity">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full mx-4 border border-gray-100 dark:border-gray-700 overflow-hidden transform scale-95 opacity-0 transition-all duration-300" id="deleteModalContent">
            <div class="p-6">
                <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-red-600 dark:text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Delete User Account</h3>
                <p class="text-gray-600 dark:text-gray-300 text-sm mb-6">
                    Are you sure you want to delete <strong id="deleteUserName" class="text-gray-900 dark:text-white"></strong>? This action cannot be undone and will permanently remove their access to the console.
                </p>
                <div class="flex items-center gap-3 w-full">
                    <button type="button" onclick="closeDeleteModal()" class="flex-1 px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition-colors">
                        No, cancel
                    </button>
                    <button type="button" onclick="confirmDelete()" class="flex-1 px-4 py-2.5 rounded-xl bg-red-600 text-white font-semibold hover:bg-red-700 transition-colors shadow-sm shadow-red-600/20">
                        Yes, delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let userToDelete = null;
        const modal = document.getElementById('deleteModal');
        const modalContent = document.getElementById('deleteModalContent');
        const nameSpan = document.getElementById('deleteUserName');

        function openDeleteModal(id, name) {
            userToDelete = id;
            nameSpan.textContent = name;
            modal.classList.remove('hidden');
            // Small delay for transition
            setTimeout(() => {
                modalContent.classList.remove('scale-95', 'opacity-0');
                modalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeDeleteModal() {
            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                userToDelete = null;
            }, 300);
        }

        function confirmDelete() {
            if (userToDelete) {
                document.getElementById('delete-form-' + userToDelete).submit();
            }
        }
    </script>
@endsection
