@extends('layouts.app')

@section('content')
<style>
    .alert-header-bg {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.05) 0%, rgba(59, 130, 246, 0.05) 100%);
        border: 1px solid rgba(0,0,0,0.05);
        backdrop-filter: blur(10px);
    }
    [data-theme="dark"] .alert-header-bg {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(59, 130, 246, 0.05) 100%);
        border: 1px solid rgba(255,255,255,0.05);
    }
    
    .alert-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 1rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        align-items: center;
        padding: 1.25rem 1.5rem;
        gap: 1.5rem;
        margin-bottom: 0.75rem;
        position: relative;
        overflow: hidden;
    }
    
    .alert-card:hover {
        transform: translateY(-2px) scale(1.002);
        box-shadow: 0 12px 30px -10px rgba(0, 0, 0, 0.1);
        border-color: rgba(239, 68, 68, 0.3);
        z-index: 10;
    }
    [data-theme="dark"] .alert-card:hover {
        box-shadow: 0 12px 30px -10px rgba(0, 0, 0, 0.5);
    }

    .alert-card::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background: var(--border);
        transition: background 0.3s ease;
    }

    .alert-card:hover::before {
        background: #ef4444;
    }

    .alert-card.is-confirmed::before {
        background: #10b981;
    }
    .alert-card.is-confirmed:hover {
        border-color: rgba(16, 185, 129, 0.3);
    }

    .highlighted-alert {
        border-color: #ef4444 !important;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.3), 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04) !important;
        transform: scale(1.02) !important;
        z-index: 20;
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.08) 0%, transparent 100%) !important;
        animation: pulse-border 2s infinite;
    }
    
    @keyframes pulse-border {
        0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
        70% { box-shadow: 0 0 0 15px rgba(239, 68, 68, 0); }
        100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }

    .alert-icon-wrapper {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.3s ease;
    }

    .alert-card:hover .alert-icon-wrapper {
        transform: scale(1.1) rotate(-5deg);
    }

    .icon-new { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
    .icon-confirmed { background: rgba(16, 185, 129, 0.1); color: #10b981; }

    .alert-content {
        flex: 1;
        min-width: 0;
    }
    
    .alert-message {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--heading);
        margin-bottom: 0.3rem;
        line-height: 1.4;
    }

    .alert-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1rem;
        font-size: 0.85rem;
        color: var(--muted);
    }

    .meta-item {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .suspect-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.2rem 0.6rem;
        border-radius: 9999px;
        background: var(--surface-muted);
        border: 1px solid var(--border);
        color: var(--heading);
        font-weight: 600;
        font-size: 0.8rem;
        text-decoration: none !important;
        transition: all 0.2s ease;
    }
    
    .suspect-badge:hover {
        background: rgba(59, 130, 246, 0.1);
        border-color: rgba(59, 130, 246, 0.3);
        color: #3b82f6;
    }

    .alert-actions {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-shrink: 0;
    }

    .btn-action {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.5rem 1rem;
        border-radius: 0.75rem;
        font-size: 0.85rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
        border: 1px solid transparent;
    }

    .btn-useful {
        background: rgba(16, 185, 129, 0.1);
        color: #10b981;
    }
    .btn-useful:hover {
        background: rgba(16, 185, 129, 0.2);
        border-color: rgba(16, 185, 129, 0.3);
    }

    .btn-delete {
        background: rgba(239, 68, 68, 0.05);
        color: #ef4444;
    }
    .btn-delete:hover {
        background: rgba(239, 68, 68, 0.15);
        border-color: rgba(239, 68, 68, 0.3);
    }

    .confirmed-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.5rem 1rem;
        border-radius: 0.75rem;
        font-size: 0.85rem;
        font-weight: 800;
        background: linear-gradient(135deg, #10b981, #059669);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
    }

    /* Animation for rows */
    .fade-in-up {
        animation: fadeInUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        opacity: 0;
        transform: translateY(10px);
    }

    @keyframes fadeInUp {
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (max-width: 768px) {
        .alert-card {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        .alert-actions {
            width: 100%;
            justify-content: flex-end;
            padding-top: 1rem;
            border-top: 1px dashed var(--border);
        }
    }
</style>

<div class="card alert-header-bg rounded-2xl mb-6 shadow-sm" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.05) 0%, rgba(59, 130, 246, 0.05) 100%); border-color: rgba(16, 185, 129, 0.2);">
    <div style="display:flex; gap:1.5rem; items-center; justify-content:space-between; flex-wrap:wrap; padding: 1rem 0.5rem;">
        <div style="display:flex; gap: 1.25rem; align-items: center;">
            <div class="w-14 h-14 rounded-2xl bg-emerald-500/10 flex items-center justify-center border border-emerald-500/20">
                <svg class="w-7 h-7 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 900; margin-bottom: 0.2rem; letter-spacing: -0.02em;">Confirmed Alerts</h1>
                <p style="margin: 0; color: var(--muted); font-size: 0.95rem;">Verified biometric matches locked for investigator review and case assignment.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 font-bold text-sm">
                {{ $alerts->total() }}
            </span>
            <span class="text-sm font-bold text-gray-500 uppercase tracking-widest">Total Confirmed</span>
        </div>
    </div>
</div>

<div class="alerts-container">
    @forelse ($alerts as $index => $alert)
        <div id="alert-row-{{ $alert->id }}" class="alert-card fade-in-up {{ $alert->status === 'confirmed' ? 'is-confirmed' : '' }}" style="animation-delay: {{ $index * 0.05 }}s;">
            
            <div class="alert-icon-wrapper {{ $alert->status === 'confirmed' ? 'icon-confirmed' : 'icon-new' }}">
                @if($alert->status === 'confirmed')
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                @else
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                @endif
            </div>

            <div class="alert-content">
                <div class="alert-message">
                    {{ $alert->message }}
                </div>
                <div class="alert-meta">
                    <span class="meta-item" title="Alert Time">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $alert->created_at?->format('M d, Y • H:i:s') }}
                    </span>
                    
                    <span class="text-gray-300 dark:text-gray-600">|</span>
                    
                    <span class="meta-item">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        @if($alert->knownPerson)
                            <a href="{{ route('icis.persons.show', $alert->knownPerson) }}" class="suspect-badge">
                                {{ $alert->knownPerson->full_name }}
                            </a>
                            @if($alert->knownPerson->aliases)
                                <span class="text-xs text-gray-400 font-medium ml-1">alias: {{ $alert->knownPerson->aliases }}</span>
                            @endif
                        @else
                            <span class="suspect-badge" style="background: rgba(100,116,139,0.1); color: #64748b;">Unknown Subject</span>
                        @endif
                    </span>
                </div>
            </div>

            <div class="alert-actions">
                <div class="confirmed-badge">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Verified & Assigned
                </div>
                <a href="{{ route('icis.persons.show', $alert->knownPerson) }}" class="btn-action" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6; text-decoration: none;">
                    View Profile
                </a>
            </div>
        </div>
    @empty
        <div class="card flex flex-col items-center justify-center p-12 text-center" style="border-radius: 1.5rem; border: 2px dashed var(--border);">
            <div class="w-20 h-20 bg-gray-50 dark:bg-gray-800/50 rounded-full flex items-center justify-center mb-4">
                <svg class="w-10 h-10 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-2">No Alerts Pending</h2>
            <p class="text-gray-500 max-w-sm">All clear! There are currently no recognition alerts requiring human verification.</p>
        </div>
    @endforelse

    @if($alerts->hasPages())
        <div class="card mt-6 border-0 shadow-none bg-transparent">
            {{ $alerts->links() }}
        </div>
    @endif
</div>

{{-- Custom Action Modals --}}
<div id="actionModal" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-gray-900/60 backdrop-blur-sm transition-opacity">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full mx-4 border border-gray-100 dark:border-gray-700 overflow-hidden transform scale-95 opacity-0 transition-all duration-300" id="actionModalContent">
        <div class="p-6">
            <div id="modalIconContainer" class="w-14 h-14 rounded-full flex items-center justify-center mb-5 mx-auto">
                <svg id="modalIcon" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"></svg>
            </div>
            <h3 id="modalTitle" class="text-2xl font-black text-center text-gray-900 dark:text-white mb-3 tracking-tight"></h3>
            <p id="modalDesc" class="text-gray-600 dark:text-gray-300 text-center text-sm mb-8 leading-relaxed"></p>
            <div class="flex items-center gap-3 w-full">
                <button type="button" onclick="closeModal()" class="flex-1 px-4 py-3 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 font-bold hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                    No, Cancel
                </button>
                <button id="modalConfirmBtn" type="button" onclick="confirmAction()" class="flex-1 px-4 py-3 rounded-xl text-white font-bold transition-all shadow-lg transform active:scale-95">
                    Yes, Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let currentAction = null;
    let targetId = null;
    
    const modal = document.getElementById('actionModal');
    const modalContent = document.getElementById('actionModalContent');
    const modalTitle = document.getElementById('modalTitle');
    const modalDesc = document.getElementById('modalDesc');
    const modalIconContainer = document.getElementById('modalIconContainer');
    const modalIcon = document.getElementById('modalIcon');
    const modalConfirmBtn = document.getElementById('modalConfirmBtn');

    function openModal(action, id) {
        currentAction = action;
        targetId = id;

        if (action === 'useful') {
            modalIconContainer.className = 'w-14 h-14 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center mb-5 mx-auto';
            modalIcon.className = 'w-7 h-7 text-emerald-600 dark:text-emerald-500';
            modalIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>';
            modalTitle.textContent = 'Confirm Match';
            modalDesc.textContent = 'Are you sure you want to confirm this alert? This verifies the biometric match and locks the record for investigator review.';
            modalConfirmBtn.className = 'flex-1 px-4 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition-all shadow-lg shadow-emerald-600/30 transform active:scale-95';
            modalConfirmBtn.textContent = 'Yes, Confirm';
        } else if (action === 'delete') {
            modalIconContainer.className = 'w-14 h-14 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center mb-5 mx-auto';
            modalIcon.className = 'w-7 h-7 text-red-600 dark:text-red-500';
            modalIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>';
            modalTitle.textContent = 'Discard Alert';
            modalDesc.textContent = 'Are you sure you want to discard this alert? This action permanently removes this match log from the system.';
            modalConfirmBtn.className = 'flex-1 px-4 py-3 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold transition-all shadow-lg shadow-red-600/30 transform active:scale-95';
            modalConfirmBtn.textContent = 'Yes, Discard';
        }

        modal.classList.remove('hidden');
        setTimeout(() => {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function openUsefulModal(id) { openModal('useful', id); }
    function openDeleteModal(id) { openModal('delete', id); }

    function closeModal() {
        modalContent.classList.remove('scale-100', 'opacity-100');
        modalContent.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
            currentAction = null;
            targetId = null;
        }, 300);
    }

    function confirmAction() {
        if (currentAction && targetId) {
            document.getElementById(`${currentAction}-form-${targetId}`).submit();
        }
    }

    // Handle URL Highlight parameter
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const highlightId = urlParams.get('highlight');
        
        if (highlightId) {
            const targetRow = document.getElementById(`alert-row-${highlightId}`);
            if (targetRow) {
                targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                // Add highlight styling classes
                targetRow.classList.add('highlighted-alert');
                
                // Add a permanent 'Targeted' badge indicator to the row
                const metaContainer = targetRow.querySelector('.alert-meta');
                if (metaContainer) {
                    const badge = document.createElement('span');
                    badge.className = 'meta-item';
                    badge.innerHTML = '<span style="background:#ef4444; color:white; padding:2px 8px; border-radius:12px; font-size:0.7rem; font-weight:bold; letter-spacing:1px; box-shadow: 0 0 10px rgba(239,68,68,0.5);">TARGET ALERT</span>';
                    metaContainer.prepend(badge);
                }
            }
        }
    });
</script>
@endsection