@extends('layouts.app')

@section('content')
    <div class="card">
        <div style="display:flex;gap:1rem;align-items:center;justify-content:space-between;flex-wrap:wrap;">
            <div>
                <h1>Suspect Database</h1>
                <p>Consented suspect identities with stored face templates for recognition testing.</p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Profile</th>
                        <th>Reference</th>
                        <th>Alias</th>
                        <th>Status</th>
                        <th>Date Added</th>
                        <th>Images</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($persons as $person)
                        <tr>
                            <td>
                                <a href="{{ route('icis.persons.show', $person) }}">{{ $person->full_name }}</a>
                            </td>
                            <td>{{ $person->reference_number }}</td>
                            <td>{{ $person->aliases ?? '—' }}</td>
                            <td><span class="chip">{{ $person->status }}</span></td>
                            <td>{{ $person->created_at?->format('Y-m-d') ?? '—' }}</td>
                            <td>{{ $person->face_images_count }}</td>
                            <td>
                                @if(auth()->user()?->role === 'admin')
                                    <button type="button" onclick="openDeleteModal('{{ $person->id }}', '{{ addslashes($person->full_name) }}')" style="background:none; border:none; color:#b42318; cursor:pointer; font-size:0.85rem; padding:0; text-decoration:underline; font-weight: 600;">Delete</button>
                                    <form id="delete-form-{{ $person->id }}" method="POST" action="{{ route('icis.persons.destroy', $person) }}" class="hidden">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                @else
                                    <span class="muted" style="font-size:0.85rem;">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="muted">No suspect profiles enrolled yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $persons->links() }}
    </div>

    <!-- Delete Modal -->
    <div id="actionModal" class="fixed inset-0 z-50 hidden flex items-center justify-center">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" onclick="closeModal()"></div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full mx-4 border border-gray-100 dark:border-gray-700 overflow-hidden transform scale-95 opacity-0 transition-all duration-300 relative z-10" id="actionModalContent">
            <div class="p-6">
                <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-red-600 dark:text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Delete Suspect Profile</h3>
                <p class="text-gray-600 dark:text-gray-300 text-sm mb-6">Are you sure you want to delete <strong id="deleteSuspectName"></strong>? This action will permanently remove their profile and all associated face templates.</p>
                <div class="flex items-center gap-3 w-full">
                    <button type="button" onclick="closeModal()" class="flex-1 px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition-colors">
                        No, cancel
                    </button>
                    <button type="button" onclick="confirmAction()" class="flex-1 px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold transition-colors shadow-sm shadow-red-600/20">
                        Yes, delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let targetId = null;
        
        const modal = document.getElementById('actionModal');
        const modalContent = document.getElementById('actionModalContent');
        const suspectNameEl = document.getElementById('deleteSuspectName');

        function openDeleteModal(id, name) {
            targetId = id;
            suspectNameEl.textContent = name;

            modal.classList.remove('hidden');
            setTimeout(() => {
                modalContent.classList.remove('scale-95', 'opacity-0');
                modalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeModal() {
            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                targetId = null;
            }, 300);
        }

        function confirmAction() {
            if (targetId) {
                document.getElementById('delete-form-' + targetId).submit();
            }
        }
    </script>
@endsection