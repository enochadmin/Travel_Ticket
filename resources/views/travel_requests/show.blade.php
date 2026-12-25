<x-app-layout>
    <x-slot name="pageTitle">Travel Request Details</x-slot>

    @if (session('success'))
        <div
            class="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm px-5 py-3 rounded-xl mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @php
        $statusMap = [
            'pending_pm' => ['label' => 'Pending PM', 'class' => 'trs-status-pending'],
            'pending_commercial' => ['label' => 'Pending CM', 'class' => 'trs-status-pending'],
            'pending_hod' => ['label' => 'Pending CM', 'class' => 'trs-status-pending'],
            'pending_ceo' => ['label' => 'Pending CEO', 'class' => 'trs-status-pending'],
            'approved' => ['label' => 'Approved', 'class' => 'trs-status-approved'],
            'rejected' => ['label' => 'Rejected', 'class' => 'trs-status-rejected'],
        ];
        $s = $statusMap[$travelRequest->status] ?? ['label' => ucfirst(str_replace('_', ' ', $travelRequest->status)), 'class' => 'trs-status-neutral'];
        $pmProjectIds = Auth::user()->hasAnyRole(['project-manager', 'head-office-manager'])
            ? Auth::user()->approverProjectIds()
            : collect();
        $isHeadOfficeManager = Auth::user()->hasRole('head-office-manager');
        $isDelegated = $travelRequest->is_on_behalf || $travelRequest->isOnBehalfCategory();
        $isIntl = ($travelRequest->flight_type ?? 'national') === 'international';
        $requester = $travelRequest->user;
    @endphp

    <style>
        .trs-back {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 13px; font-weight: 600; color: #475569;
            text-decoration: none; margin-bottom: 12px; transition: color 0.15s;
        }
        .trs-back:hover { color: #084c57; }
        html.dark .trs-back { color: #94a3b8; }
        html.dark .trs-back:hover { color: #f1f5f9; }

        .trs-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }
        html.dark .trs-card {
            background: #0f172a;
            border-color: #1e293b;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
        }

        .trs-hero {
            padding: 20px 24px;
            background: #ffffff;
            border-bottom: 1px solid #eef2f6;
        }
        html.dark .trs-hero {
            background: #0f172a;
            border-bottom-color: #1e293b;
        }

        .trs-hero-top {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .trs-hero-title-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }
        .trs-request-title {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0f172a;
            margin: 0;
            line-height: 1.2;
        }
        html.dark .trs-request-title { color: #f8fafc; }

        .trs-badge-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .trs-chip {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 10px; border-radius: 7px;
            font-size: 11.5px; font-weight: 600; white-space: nowrap;
            border: 1px solid #dbe4ec; background: #f8fafc; color: #334155;
        }
        html.dark .trs-chip {
            background: #1e293b; border-color: #334155; color: #cbd5e1;
        }
        .trs-chip-intl { background: #eef2ff; border-color: #c7d2fe; color: #3730a3; }
        html.dark .trs-chip-intl { background: rgba(67, 56, 202, 0.2); border-color: rgba(129, 140, 248, 0.35); color: #a5b4fc; }
        .trs-chip-delegated { background: #fffbeb; border-color: #fde68a; color: #92400e; }
        html.dark .trs-chip-delegated { background: rgba(180, 83, 9, 0.2); border-color: rgba(217, 119, 6, 0.35); color: #fcd34d; }

        .trs-status {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 12px; border-radius: 999px;
            font-size: 12px; font-weight: 600; white-space: nowrap;
            border: 1px solid transparent;
        }
        .trs-status-dot { width: 6px; height: 6px; border-radius: 999px; flex-shrink: 0; }
        .trs-status-pending { background: #fef9c3; color: #854d0e; border-color: #fde047; }
        .trs-status-pending .trs-status-dot { background: #ca8a04; }
        .trs-status-approved { background: #dcfce7; color: #166534; border-color: #bbf7d0; }
        .trs-status-approved .trs-status-dot { background: #16a34a; }
        .trs-status-rejected { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .trs-status-rejected .trs-status-dot { background: #dc2626; }
        .trs-status-neutral { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
        .trs-status-neutral .trs-status-dot { background: #64748b; }
        html.dark .trs-status-pending { background: rgba(161, 98, 7, 0.22); color: #fde047; border-color: rgba(202, 138, 4, 0.35); }
        html.dark .trs-status-approved { background: rgba(22, 101, 52, 0.24); color: #86efac; border-color: rgba(22, 163, 74, 0.35); }
        html.dark .trs-status-rejected { background: rgba(153, 27, 27, 0.24); color: #fca5a5; border-color: rgba(220, 38, 38, 0.35); }

        .trs-requester-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e9eff5;
        }
        html.dark .trs-requester-bar {
            background: #131e2e;
            border-color: #1e293b;
        }
        .trs-requester-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .trs-avatar {
            width: 38px; height: 38px; border-radius: 999px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            overflow: hidden; font-size: 13px; font-weight: 700;
            background: #e6f2f5; color: #084c57; border: 1px solid #cfe3e8;
        }
        .trs-avatar img { width: 100%; height: 100%; object-fit: cover; }
        html.dark .trs-avatar {
            background: #16323a; color: #93c5d1; border-color: #214a55;
        }
        .trs-req-label {
            font-size: 11px; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.04em; color: #64748b; line-height: 1.2;
        }
        html.dark .trs-req-label { color: #94a3b8; }
        .trs-req-name {
            font-size: 14px; font-weight: 600; color: #0f172a; line-height: 1.3; margin-top: 2px;
        }
        html.dark .trs-req-name { color: #f8fafc; }

        .trs-approver-note {
            font-size: 12px; color: #475569; line-height: 1.35;
        }
        html.dark .trs-approver-note { color: #94a3b8; }
        .trs-approver-note strong { color: #0f172a; font-weight: 600; }
        html.dark .trs-approver-note strong { color: #f1f5f9; }
    </style>

    <div class="max-w-3xl space-y-5">

        <a href="{{ route('travel-requests.index') }}" class="trs-back">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Travel Requests
        </a>

        {{-- Header card --}}
        <div class="trs-card">
            <div class="trs-hero">
                <div class="trs-hero-top">
                    <div class="trs-hero-title-group">
                        <h2 class="trs-request-title">Request #{{ $travelRequest->id }}</h2>
                        <span class="trs-chip {{ $isIntl ? 'trs-chip-intl' : '' }}">
                            {{ $isIntl ? 'International' : 'National' }}
                        </span>
                    </div>

                    <div class="trs-badge-group">
                        @if($isDelegated)
                            <span class="trs-chip trs-chip-delegated">On Behalf</span>
                        @elseif($travelRequest->isForSelf())
                            <span class="trs-chip">For Self</span>
                        @endif
                        <span class="trs-status {{ $s['class'] }}">
                            <span class="trs-status-dot"></span>
                            {{ $s['label'] }}
                        </span>
                    </div>
                </div>

                {{-- Clean aligned requester bar --}}
                <div class="trs-requester-bar">
                    <div class="trs-requester-left">
                        <span class="trs-avatar">
                            @if($requester && method_exists($requester, 'avatarUrl') && $requester->avatarUrl())
                                <img src="{{ $requester->avatarUrl() }}" alt="{{ $requester->name }}">
                            @else
                                {{ $requester && method_exists($requester, 'initials') ? $requester->initials() : 'TR' }}
                            @endif
                        </span>
                        <div style="min-width:0;">
                            <div class="trs-req-label">Submitted by</div>
                            <div class="trs-req-name">{{ $requester?->name ?? 'Unknown' }}</div>
                        </div>
                    </div>

                    @if($travelRequest->status === 'pending_pm')
                        @php $pm = $travelRequest->project?->manager; @endphp
                        <div class="trs-approver-note">
                            Expected Approver:
                            @if($pm)
                                <strong>{{ $pm->name }}</strong> ({{ $pm->email }})
                            @else
                                <span style="color:#dc2626;font-weight:600;">No PM assigned</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            @if($travelRequest->is_on_behalf)
                <div class="px-6 py-3 bg-amber-50/85 dark:bg-amber-950/30 border-b border-amber-200/80 dark:border-amber-800/60 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 text-amber-900 dark:text-amber-200">
                        <span class="px-2 py-0.5 rounded-md font-bold bg-amber-200/80 dark:bg-amber-800/70 text-amber-900 dark:text-amber-100">DELEGATED</span>
                        <span>Traveler: <strong class="font-bold">{{ $travelRequest->traveler_name }}</strong>
                            @if($travelRequest->traveler_department)
                                <span class="text-amber-700 dark:text-amber-300">({{ $travelRequest->traveler_department }})</span>
                            @endif
                        </span>
                    </div>
                    <span class="text-amber-700 dark:text-amber-300 font-medium">Booked by {{ $requester?->name ?? 'Unknown' }}</span>
                </div>
            @endif

            {{-- Details grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-0 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 dark:divide-slate-800">
                @php
                    $fields = [
                        ['label' => 'Project', 'value' => optional($travelRequest->project)->name ?? 'N/A'],
                        ['label' => 'Project Code', 'value' => optional($travelRequest->project)->project_code ?? '—'],
                        ['label' => 'Contact Phone', 'value' => $travelRequest->phone_number ?: ($travelRequest->user?->phone ?: 'Not provided')],
                        ['label' => 'Origin (Starting Place)', 'value' => $travelRequest->origin],
                        ['label' => 'Destination', 'value' => $travelRequest->destination],
                        ['label' => 'Number of Passengers', 'value' => $travelRequest->passenger_count],
                        ['label' => 'Flight Type', 'value' => ucfirst($travelRequest->flight_type ?? 'national')],
                        ['label' => 'Travel Date', 'value' => $travelRequest->travel_date],
                        ['label' => 'Return Date', 'value' => $travelRequest->return_date ?? 'Not specified'],
                        ['label' => 'Submitted', 'value' => $travelRequest->created_at->format('M d, Y H:i')],
                    ];
                @endphp
                @foreach($fields as $field)
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800">
                        <p class="text-[11px] text-gray-400 font-bold uppercase tracking-wider mb-1">{{ $field['label'] }}</p>
                        <p class="text-sm font-semibold text-gray-800 dark:text-slate-100 {{ $field['label'] === 'Project Code' ? 'font-mono' : '' }}">{{ $field['value'] }}</p>
                    </div>
                @endforeach
            </div>

            {{-- Purpose & Remarks (Prominent Section) --}}
            <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-800 space-y-4">
                <div>
                    <p class="text-[11px] text-gray-400 font-bold uppercase tracking-wider mb-1.5">Purpose / Reason</p>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/70 px-4 py-3 text-sm font-medium text-gray-800 dark:text-slate-100 leading-relaxed">
                        {{ $travelRequest->purpose ?: 'No purpose provided.' }}
                    </div>
                </div>

                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#084c57] dark:text-cyan-400 mb-1.5 flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                        </svg>
                        Remarks / Additional Notes
                    </p>
                    <div class="rounded-xl {{ $travelRequest->remarks ? 'bg-cyan-50/70 dark:bg-cyan-950/30 border border-cyan-200/80 dark:border-cyan-800/60 text-gray-800 dark:text-slate-100' : 'bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 text-gray-400 italic' }} px-4 py-3.5 text-sm leading-relaxed">
                        {{ $travelRequest->remarks ?: 'No remarks provided.' }}
                    </div>
                </div>
            </div>

            @include('travel_requests._passengers_display', ['travelRequest' => $travelRequest])

            @include('travel_requests._approval_history')

            {{-- Rejection Reason (visible to everyone on the ticket) --}}
            @if($travelRequest->status === 'rejected' && $travelRequest->rejection_reason)
                <div class="px-6 py-4 border-t border-rose-100 dark:border-rose-900/60 bg-rose-50 dark:bg-rose-950/30">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-rose-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                        <div>
                            <p class="text-xs text-rose-600 dark:text-rose-400 font-bold uppercase tracking-wider mb-1">Rejection Reason</p>
                            <p class="text-sm text-rose-800 dark:text-rose-200 font-medium">{{ $travelRequest->rejection_reason }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Approval Actions --}}
        <div x-data="{ rejectModal: false, rejectAction: '', rejectReason: '' }" class="flex flex-wrap gap-3 items-center">

            @if(Auth::user()->hasAnyRole(['project-manager', 'head-office-manager']) && $travelRequest->status === 'pending_pm' && $pmProjectIds->contains((int) $travelRequest->project_id))
                <form action="{{ route('travel-requests.approve', $travelRequest) }}" method="POST" data-prevent-double-submit data-submitting-text="Approving...">
                    @csrf @method('PATCH')
                    <button
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                        </svg>
                        {{ $isHeadOfficeManager ? 'Approve as Head Office Manager' : 'Approve as PM' }}
                    </button>
                </form>
                <button type="button"
                    @click="rejectAction='{{ route('travel-requests.reject', $travelRequest) }}'; rejectModal=true"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-700 dark:text-rose-300 text-sm font-bold transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    {{ $isHeadOfficeManager ? 'Reject as Head Office Manager' : 'Reject as PM' }}
                </button>
            @endif

            @if(Auth::user()->hasRole('commercial-director') && in_array($travelRequest->status, ['pending_commercial', 'pending_hod'], true))
                <form action="{{ route('travel-requests.approve', $travelRequest) }}" method="POST" data-prevent-double-submit data-submitting-text="Approving...">
                    @csrf @method('PATCH')
                    <button
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                        </svg>
                        Approve as Commercial Director
                    </button>
                </form>
                <button type="button"
                    @click="rejectAction='{{ route('travel-requests.reject', $travelRequest) }}'; rejectModal=true"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-700 dark:text-rose-300 text-sm font-bold transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Reject as Commercial Director
                </button>
            @endif

            @if(Auth::user()->hasRole('ceo') && $travelRequest->status === 'pending_ceo')
                <form action="{{ route('travel-requests.approve', $travelRequest) }}" method="POST" data-prevent-double-submit data-submitting-text="Approving...">
                    @csrf @method('PATCH')
                    <button
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                        </svg>
                        Approve as CEO
                    </button>
                </form>
                <button type="button"
                    @click="rejectAction='{{ route('travel-requests.reject', $travelRequest) }}'; rejectModal=true"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-700 dark:text-rose-300 text-sm font-bold transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Reject as CEO
                </button>
            @endif

            @php
                $canRequesterDelete = $travelRequest->user_id === Auth::id()
                    && Auth::user()->can('delete own ticket')
                    && ($travelRequest->status === 'pending_pm'
                        || ($travelRequest->status === 'pending_commercial'
                            && (Auth::user()->hasAnyRole(['project-manager', 'head-office-manager']) || $travelRequest->project?->managerIsCommercialDirector())));
                $canCmSoftDelete = Auth::user()->hasRole('commercial-director') && $travelRequest->archived_at === null;
            @endphp
            @if($canRequesterDelete || $canCmSoftDelete)
                <form action="{{ route('travel-requests.destroy', $travelRequest) }}" method="POST"
                    data-prevent-double-submit data-submitting-text="Deleting..."
                    data-confirm-form
                    data-confirm-title="{{ $canCmSoftDelete ? 'Move request to Deleted requests' : 'Delete travel request' }}"
                    data-confirm-message="{{ $canCmSoftDelete ? 'Soft-delete this unprocessed request? You can restore it anytime from the Deleted requests tab.' : 'Are you sure you want to delete this travel request? This cannot be undone.' }}"
                    data-confirm-label="{{ $canCmSoftDelete ? 'Move to Deleted' : 'Delete' }}">
                    @csrf @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-sm font-semibold transition">
                        {{ $canCmSoftDelete ? 'Delete Request' : 'Delete Request' }}
                    </button>
                </form>
            @endif

            <a href="{{ route('travel-requests.index') }}"
                class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-sm font-semibold text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                ← Back to List
            </a>

            {{-- Rejection Reason Modal with Quick-Select Chips --}}
            <div x-show="rejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
                style="background: rgba(2, 11, 16, 0.62); backdrop-filter: blur(4px);"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-md p-6"
                    @click.outside="rejectModal = false"
                    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100">

                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-full bg-rose-100 dark:bg-rose-950 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-800 dark:text-slate-100">Reject Travel Request</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">Visible to the requester and recorded in history.</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1.5 mb-3">
                        @foreach(['Schedule / date conflict', 'Budget constraints', 'Insufficient justification', 'Wrong project selected'] as $preset)
                            <button type="button" @click="rejectReason = @js($preset)"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-rose-50 hover:text-rose-700 dark:hover:bg-rose-950/50 dark:hover:text-rose-300 transition">
                                {{ $preset }}
                            </button>
                        @endforeach
                    </div>

                    <form :action="rejectAction" method="POST" data-prevent-double-submit data-submitting-text="Rejecting...">
                        @csrf
                        @method('PATCH')
                        <div class="mb-4">
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400 mb-1.5">
                                Rejection Reason <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="rejection_reason" x-model="rejectReason" rows="4" required
                                placeholder="e.g. Budget constraints, insufficient justification, travel dates conflict..."
                                class="w-full px-3.5 py-2.5 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none"></textarea>
                        </div>
                        <div class="flex gap-2.5">
                            <button type="button" @click="rejectModal = false"
                                class="flex-1 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300 font-semibold text-sm hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                                Cancel
                            </button>
                            <button type="submit"
                                class="flex-1 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-sm transition">
                                Confirm Rejection
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            document.querySelectorAll('form[data-prevent-double-submit]').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    if (form.dataset.submitting === 'true') {
                        e.preventDefault();
                        return;
                    }
                    form.dataset.submitting = 'true';
                    var btn = form.querySelector('button[type="submit"]');
                    if (btn) {
                        btn.disabled = true;
                        btn.dataset.originalHtml = btn.innerHTML;
                        btn.innerHTML = form.getAttribute('data-submitting-text') || 'Saving...';
                    }
                });
            });
        })();
    </script>
</x-app-layout>
