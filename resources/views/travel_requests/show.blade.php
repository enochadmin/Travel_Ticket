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
            'pending_pm' => ['label' => 'Pending PM', 'dot' => 'bg-amber-400', 'color' => 'bg-amber-50 text-amber-800 border-amber-200/80 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800'],
            'pending_commercial' => ['label' => 'Pending Commercial Director', 'dot' => 'bg-purple-500', 'color' => 'bg-purple-50 text-purple-800 border-purple-200/80 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800'],
            // legacy status kept for backward compatibility
            'pending_hod' => ['label' => 'Pending Commercial Director', 'dot' => 'bg-purple-500', 'color' => 'bg-purple-50 text-purple-800 border-purple-200/80 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800'],
            'pending_ceo' => ['label' => 'Pending CEO', 'dot' => 'bg-cyan-500', 'color' => 'bg-cyan-50 text-[#084c57] border-cyan-200/80 dark:bg-cyan-950/50 dark:text-cyan-300 dark:border-cyan-800'],
            'approved' => ['label' => 'Approved', 'dot' => 'bg-emerald-500', 'color' => 'bg-emerald-50 text-emerald-800 border-emerald-200/80 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800'],
            'rejected' => ['label' => 'Rejected', 'dot' => 'bg-rose-500', 'color' => 'bg-rose-50 text-rose-800 border-rose-200/80 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800'],
        ];
        $s = $statusMap[$travelRequest->status] ?? ['label' => $travelRequest->status, 'dot' => 'bg-gray-400', 'color' => 'bg-gray-100 text-gray-700 border-gray-200'];
        $pmProjectIds = Auth::user()->hasAnyRole(['project-manager', 'head-office-manager'])
            ? Auth::user()->approverProjectIds()
            : collect();
        $isHeadOfficeManager = Auth::user()->hasRole('head-office-manager');
    @endphp

    <div class="max-w-3xl space-y-5">

        {{-- Header card --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
            <div class="px-6 py-5 border-b border-white/10 flex flex-wrap items-center justify-between gap-4 text-white"
                style="background: linear-gradient(135deg, #053841 0%, #084c57 58%, #00a8c6 100%);">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-extrabold tracking-tight text-white">Request #{{ $travelRequest->id }}</h2>
                        <span class="px-2 py-0.5 rounded-md bg-white/15 text-[11px] font-semibold text-cyan-100 capitalize">
                            {{ $travelRequest->flight_type ?? 'national' }}
                        </span>
                    </div>
                    <p class="text-xs text-cyan-100/85 mt-1.5 flex items-center gap-2 flex-wrap">Submitted by
                        <span class="inline-flex items-center gap-2">
                            <x-user-badge :user="$travelRequest->user" size="sm" />
                            <span class="font-semibold text-white">{{ $travelRequest->user->name }}</span>
                        </span>
                    </p>
                    @if($travelRequest->status === 'pending_pm')
                        @php
                            $pm = $travelRequest->project?->manager;
                        @endphp
                        <div class="mt-2.5 text-xs">
                            <span class="text-amber-300 font-semibold">Approval State: Pending</span>
                            <span class="mx-1.5 text-cyan-200/50">•</span>
                            <span class="text-cyan-100/90">Expected Approver:
                                @if($pm)
                                    <span class="font-semibold text-white">{{ $pm->name }}</span>
                                    <span class="text-cyan-200/80">({{ $pm->email }})</span>
                                @else
                                    <span class="text-rose-300">No Project Manager assigned</span>
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    @if($travelRequest->is_on_behalf || $travelRequest->isOnBehalfCategory())
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-400 text-slate-950 shadow-sm">
                            On Behalf Ticket
                        </span>
                    @elseif($travelRequest->isForSelf())
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-teal-100 text-[#053841] shadow-sm">
                            For Self Ticket
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border {{ $s['color'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $s['dot'] }}"></span>
                        {{ $s['label'] }}
                    </span>
                </div>
            </div>

            @if($travelRequest->is_on_behalf)
                <div class="px-6 py-3.5 bg-amber-50/85 dark:bg-amber-950/30 border-b border-amber-200/80 dark:border-amber-800/60 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 text-amber-900 dark:text-amber-200">
                        <span class="px-2 py-0.5 rounded-md font-bold bg-amber-200/80 dark:bg-amber-800/70 text-amber-900 dark:text-amber-100">DELEGATED</span>
                        <span>Traveler: <strong class="font-bold">{{ $travelRequest->traveler_name }}</strong>
                            @if($travelRequest->traveler_department)
                                <span class="text-amber-700 dark:text-amber-300">({{ $travelRequest->traveler_department }})</span>
                            @endif
                        </span>
                    </div>
                    <span class="text-amber-700 dark:text-amber-300 font-medium">Submitted by {{ $travelRequest->user->name }}</span>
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
