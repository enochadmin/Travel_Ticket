<x-app-layout>
    <x-slot name="pageTitle">{{ $ticket->archived_at ? 'Archived Ticket #' . $ticket->id : 'Approved Ticket #' . $ticket->id }}</x-slot>

    @php
        $travelDate = $ticket->travel_date ? \Illuminate\Support\Carbon::parse($ticket->travel_date) : null;
        $returnDate = $ticket->return_date ? \Illuminate\Support\Carbon::parse($ticket->return_date) : null;
        $submittedAt = $ticket->created_at ? $ticket->created_at->copy() : null;
        $archivedAt = $ticket->archived_at ? \Illuminate\Support\Carbon::parse($ticket->archived_at) : null;
        $isArchived = (bool) $archivedAt || request()->query('from') === 'archived';
        $tripLength = $travelDate
            ? ($returnDate ? $travelDate->diffInDays($returnDate) + 1 : 1)
            : null;
        $passengerCount = (int) ($ticket->passenger_count ?? 1);
        $travelerName = $ticket->primaryTravelerName();
        $travelerInitials = collect(explode(' ', trim($travelerName)))
            ->filter()
            ->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('') ?: 'TR';

        $approvalItems = [
            [
                'label' => 'Requested',
                'person' => $ticket->user?->name ?? 'Unknown requester',
                'role' => $ticket->is_on_behalf ? 'Booked on behalf of ' . $travelerName : 'Requester',
                'status' => 'Submitted',
                'time' => $submittedAt?->format('M d, Y • h:i A') ?? 'Not available',
                'dot' => 'bg-[#00a8c6]',
                'pill' => 'bg-cyan-50 text-[#084c57] dark:bg-cyan-950/50 dark:text-cyan-300',
            ],
            [
                'label' => 'PM Approval',
                'person' => $ticket->pm?->name ?? 'Not recorded',
                'role' => 'Project Manager',
                'status' => $ticket->pm ? 'Approved' : 'Skipped / N/A',
                'time' => $ticket->pm_approved_at?->format('M d, Y • h:i A') ?? 'Approval time not recorded',
                'dot' => $ticket->pm ? 'bg-emerald-500' : 'bg-slate-400',
                'pill' => $ticket->pm ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
            ],
            [
                'label' => 'Director Approval',
                'person' => $ticket->hod?->name ?? 'Not recorded',
                'role' => 'Commercial Director',
                'status' => $ticket->hod ? 'Approved' : 'Pending record',
                'time' => $ticket->hod_approved_at?->format('M d, Y • h:i A') ?? 'Approval time not recorded',
                'dot' => $ticket->hod ? 'bg-emerald-500' : 'bg-slate-400',
                'pill' => $ticket->hod ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
            ],
        ];

        $routeParams = request()->query();
        $backRoute = $isArchived
            ? route('reception.tickets.archived', $routeParams)
            : route('reception.tickets.index', $routeParams);
    @endphp

    <div x-data="{ processModal: false, bookModal: false, rejectModal: false }" class="max-w-5xl mx-auto space-y-6">

        {{-- Boarding-Pass Hero Card --}}
        <section class="rounded-2xl overflow-hidden shadow-sm border border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="px-6 py-6 sm:px-8 text-white" style="background: linear-gradient(135deg, #053841 0%, #084c57 58%, #00a8c6 100%);">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-1 rounded-lg bg-white/15 text-xs font-mono font-bold text-cyan-100">
                            Ticket #{{ $ticket->id }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-white/15 text-xs font-semibold text-white capitalize">
                            {{ $ticket->flight_type ?? 'national' }}
                        </span>
                        @if($ticket->is_on_behalf)
                            <span class="px-2.5 py-1 rounded-lg bg-amber-400 text-slate-950 text-xs font-bold">
                                On Behalf
                            </span>
                        @endif
                    </div>

                    @if($isArchived)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/15 text-white border border-white/25">
                            <span class="w-1.5 h-1.5 rounded-full bg-cyan-300"></span>
                            Archived • Processed
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/25 text-emerald-100 border border-emerald-300/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                            Approved • Ready to Process
                        </span>
                    @endif
                </div>

                {{-- Route Title --}}
                <div class="flex flex-wrap items-center gap-3 text-2xl sm:text-3xl font-extrabold tracking-tight">
                    <span>{{ $ticket->origin ?: 'Origin' }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-cyan-300 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                    <span>{{ $ticket->destination ?: 'Destination' }}</span>
                </div>

                {{-- Consistent 3-Metric Strip --}}
                <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-cyan-200">Departure</p>
                        <p class="text-sm font-bold text-white mt-0.5">{{ $travelDate?->format('M d, Y') ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-cyan-200">Return</p>
                        <p class="text-sm font-bold text-white mt-0.5">{{ $returnDate?->format('M d, Y') ?? 'One-way' }}</p>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-cyan-200">Passengers</p>
                        <p class="text-sm font-bold text-white mt-0.5">{{ $passengerCount }} {{ \Illuminate\Support\Str::plural('traveler', $passengerCount) }}{{ $tripLength ? ' • ' . $tripLength . 'd' : '' }}</p>
                    </div>
                </div>
            </div>

            @if($ticket->is_on_behalf)
                <div class="px-6 py-3 bg-amber-50/90 dark:bg-amber-950/30 border-b border-amber-200/80 dark:border-amber-800/60 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 text-amber-900 dark:text-amber-200">
                        <span class="px-2 py-0.5 rounded font-bold bg-amber-200/80 dark:bg-amber-800/70 text-amber-900 dark:text-amber-100">DELEGATED</span>
                        <span>Traveler: <strong class="font-bold">{{ $ticket->traveler_name }}</strong>
                            @if($ticket->traveler_department)
                                <span class="text-amber-700 dark:text-amber-300">({{ $ticket->traveler_department }})</span>
                            @endif
                        </span>
                    </div>
                    <span class="text-amber-700 dark:text-amber-300 font-medium">Booked by {{ $ticket->user?->name ?? 'Unknown' }}</span>
                </div>
            @endif
        </section>

        {{-- Main 2-Column Content --}}
        <div class="grid gap-6 lg:grid-cols-12 items-start">

            {{-- Left Column: Trip Details, Travelers, Purpose & Approval Trail --}}
            <div class="lg:col-span-7 space-y-5">

                {{-- Structured Trip Details --}}
                <section class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800">
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Trip Information</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 dark:divide-slate-800">
                        @foreach ([
                            ['label' => 'Project', 'value' => $ticket->project?->name ?? 'Unassigned'],
                            ['label' => 'Project Code', 'value' => $ticket->project?->project_code ?? '—', 'mono' => true],
                            ['label' => 'Contact Phone', 'value' => $ticket->phone_number ?: ($ticket->user?->phone ?: 'Not provided')],
                            ['label' => 'Origin', 'value' => $ticket->origin ?? '—'],
                            ['label' => 'Destination', 'value' => $ticket->destination ?? '—'],
                            ['label' => 'Flight Scope', 'value' => ucfirst($ticket->flight_type ?? 'national')],
                            ['label' => 'Submitted', 'value' => $submittedAt?->format('M d, Y • h:i A') ?? '—'],
                            ['label' => 'Trip Length', 'value' => $tripLength ? $tripLength . ' ' . \Illuminate\Support\Str::plural('day', $tripLength) : '—'],
                        ] as $item)
                            <div class="px-6 py-3.5 border-b border-gray-100 dark:border-slate-800">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ $item['label'] }}</p>
                                <p class="text-sm font-semibold text-gray-800 dark:text-slate-100 mt-0.5 {{ !empty($item['mono']) ? 'font-mono' : '' }}">{{ $item['value'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="p-6 space-y-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Purpose / Justification</p>
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/70 px-4 py-3 text-sm font-medium text-gray-800 dark:text-slate-100 leading-relaxed">
                                {{ $ticket->purpose ?: 'No purpose statement provided.' }}
                            </div>
                        </div>

                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#084c57] dark:text-cyan-400 mb-1.5 flex items-center gap-1.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                </svg>
                                Remarks / Additional Notes
                            </p>
                            <div class="rounded-xl {{ $ticket->remarks ? 'bg-cyan-50/75 dark:bg-cyan-950/35 border border-cyan-200/80 dark:border-cyan-800/60 text-gray-800 dark:text-slate-100 font-medium' : 'bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 text-gray-400 italic' }} px-4 py-3.5 text-sm leading-relaxed">
                                {{ $ticket->remarks ?: 'No remarks provided.' }}
                            </div>
                        </div>
                    </div>
                </section>

                {{-- All Travelers --}}
                @include('travel_requests._passengers_display', [
                    'travelRequest' => $ticket,
                    'wrapperClass' => 'bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm p-6',
                    'sectionTitle' => 'All Travelers',
                ])

                {{-- Approval Trail --}}
                <section class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Approval Trail</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                            Cleared
                        </span>
                    </div>
                    <div class="p-6 space-y-5">
                        @foreach ($approvalItems as $index => $item)
                            <div class="flex gap-4">
                                <div class="flex flex-col items-center">
                                    <div class="flex h-7 w-7 items-center justify-center rounded-full {{ $item['dot'] }} text-white text-xs font-bold flex-shrink-0">
                                        {{ $index + 1 }}
                                    </div>
                                    @if (!$loop->last)
                                        <div class="w-px flex-1 bg-gray-200 dark:bg-slate-700 mt-2"></div>
                                    @endif
                                </div>
                                <div class="flex-1 pb-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ $item['label'] }}</p>
                                            <p class="text-sm font-bold text-gray-800 dark:text-slate-100">{{ $item['person'] }}</p>
                                            <p class="text-xs text-gray-500 dark:text-slate-400">{{ $item['role'] }}</p>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item['pill'] }}">
                                            {{ $item['status'] }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-400 mt-1">{{ $item['time'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Right Column: Traveler Contact, Archive Record, Actions --}}
            <div class="lg:col-span-5 space-y-5">

                {{-- Traveler & Contact Card --}}
                <section class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm p-6 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full flex items-center justify-center text-white text-sm font-bold flex-shrink-0"
                            style="background: linear-gradient(135deg,#053841,#00a8c6);">
                            {{ $travelerInitials }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">
                                {{ $ticket->is_on_behalf ? 'Delegated Traveler' : 'Requester' }}
                            </p>
                            <p class="text-sm font-bold text-gray-800 dark:text-slate-100 truncate">{{ $travelerName }}</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400 truncate">{{ $ticket->user?->email ?? '—' }}</p>
                        </div>
                    </div>

                    @php $contactPhone = $ticket->phone_number ?: $ticket->user?->phone; @endphp
                    <div class="rounded-xl bg-cyan-50/70 dark:bg-cyan-950/30 border border-cyan-200/70 dark:border-cyan-800/60 px-4 py-3 flex items-center justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#084c57] dark:text-cyan-300">Contact Phone</p>
                            <p class="text-sm font-bold text-gray-900 dark:text-slate-100 mt-0.5">{{ $contactPhone ?: 'Not provided' }}</p>
                        </div>
                        @if($contactPhone)
                            <a href="tel:{{ $contactPhone }}"
                                class="px-3 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-cyan-200 dark:border-cyan-800 text-xs font-semibold text-[#084c57] dark:text-cyan-300 hover:bg-cyan-100 transition">
                                Call
                            </a>
                        @endif
                    </div>
                </section>

                {{-- Archive Metadata (shown for Archived Tickets) --}}
                @if($isArchived)
                    <section class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm p-6 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Archive Record</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                Completed
                            </span>
                        </div>
                        <dl class="space-y-2 text-xs">
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-400">Archived Date</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100">{{ $archivedAt?->format('M d, Y • h:i A') ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-400">Processed By</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100">{{ $ticket->archivedBy?->name ?? 'System' }}</dd>
                            </div>
                        </dl>
                    </section>
                @endif

                {{-- Reception Actions Card --}}
                <section class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm p-6 space-y-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">
                            {{ $isArchived ? 'Ticket Export & Navigation' : 'Reception Actions' }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                            {{ $isArchived ? 'This ticket has already been processed and archived.' : 'This ticket is fully approved and ready for processing.' }}
                        </p>
                    </div>

                    <div class="space-y-2.5">
                        @if(!$isArchived)
                            <button type="button" @click="processModal = true"
                                class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-sm transition">
                                Process &amp; Archive
                            </button>

                            <button type="button" @click="bookModal = true"
                                class="w-full py-2.5 px-4 text-white text-sm font-bold rounded-xl shadow-sm hover:opacity-95 transition"
                                style="background: linear-gradient(135deg,#053841,#00a8c6);">
                                Process &amp; Create Booking
                            </button>

                            <button type="button" @click="rejectModal = true"
                                class="w-full py-2.5 px-4 border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-700 dark:text-rose-300 text-sm font-bold rounded-xl transition">
                                Reject Ticket
                            </button>
                        @else
                            <a href="{{ route('reception.tickets.export', ['archived' => 1, 'ticket_id' => $ticket->id]) }}"
                                class="block w-full text-center py-2.5 px-4 text-white text-sm font-bold rounded-xl shadow-sm hover:opacity-95 transition"
                                style="background: linear-gradient(135deg,#053841,#00a8c6);">
                                Download Ticket CSV
                            </a>
                        @endif

                        <div class="grid grid-cols-2 gap-2.5 pt-1">
                            <a href="{{ $backRoute }}"
                                class="py-2.5 px-3 border border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300 text-xs font-semibold rounded-xl text-center transition">
                                ← Back
                            </a>
                            <a href="{{ route('reception.tickets.index') }}"
                                class="py-2.5 px-3 border border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300 text-xs font-semibold rounded-xl text-center transition">
                                Approved Queue
                            </a>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- Modals --}}
        <div x-show="processModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/65 backdrop-blur-sm">
            <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-md p-6" @click.outside="processModal = false">
                <h3 class="text-base font-bold text-gray-900 dark:text-slate-100">Confirm Processing</h3>
                <p class="mt-2 text-xs text-gray-500 dark:text-slate-400">Mark ticket #{{ $ticket->id }} as processed and archive it?</p>
                <div class="flex gap-2.5 mt-6">
                    <button type="button" @click="processModal = false"
                        class="flex-1 py-2.5 border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-700 dark:text-slate-300 rounded-xl">Cancel</button>
                    <form method="POST" action="{{ route('reception.tickets.process') }}" class="flex-1" data-prevent-double-submit data-submitting-text="Processing...">
                        @csrf
                        <input type="hidden" name="ticket_ids[]" value="{{ $ticket->id }}">
                        <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl">Yes, Process</button>
                    </form>
                </div>
            </div>
        </div>

        <div x-show="bookModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/65 backdrop-blur-sm">
            <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-md p-6" @click.outside="bookModal = false">
                <h3 class="text-base font-bold text-gray-900 dark:text-slate-100">Create Booking?</h3>
                <p class="mt-2 text-xs text-gray-500 dark:text-slate-400">Process ticket #{{ $ticket->id }} and proceed to booking creation.</p>
                <div class="flex gap-2.5 mt-6">
                    <button type="button" @click="bookModal = false"
                        class="flex-1 py-2.5 border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-700 dark:text-slate-300 rounded-xl">Cancel</button>
                    <form method="POST" action="{{ route('reception.tickets.process_and_book') }}" class="flex-1" data-prevent-double-submit data-submitting-text="Processing...">
                        @csrf
                        <input type="hidden" name="ticket_ids[]" value="{{ $ticket->id }}">
                        <button type="submit" class="w-full py-2.5 text-white text-xs font-bold rounded-xl" style="background: linear-gradient(135deg,#053841,#00a8c6);">Continue</button>
                    </form>
                </div>
            </div>
        </div>

        <div x-show="rejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/65 backdrop-blur-sm">
            <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-md p-6" @click.outside="rejectModal = false">
                <h3 class="text-base font-bold text-rose-600 dark:text-rose-400">Reject Ticket #{{ $ticket->id }}</h3>
                <p class="mt-1.5 text-xs text-gray-500 dark:text-slate-400">This ticket is fully approved. Rejecting it (e.g. duplicate/repeated request) will notify the requester, admins and commercial directors.</p>
                <form method="POST" action="{{ route('reception.tickets.reject', $ticket) }}" class="mt-4" data-prevent-double-submit data-submitting-text="Rejecting...">
                    @csrf
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400 mb-1.5">Rejection Reason <span class="text-rose-500">*</span></label>
                    <textarea name="rejection_reason" rows="4" required
                        placeholder="e.g. Duplicate request — an identical ticket already exists."
                        class="w-full px-3.5 py-2.5 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none"></textarea>
                    <div class="flex gap-2.5 mt-4">
                        <button type="button" @click="rejectModal = false"
                            class="flex-1 py-2.5 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300 text-xs font-semibold rounded-xl hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                            Cancel
                        </button>
                        <button type="submit"
                            class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition">
                            Confirm Rejection
                        </button>
                    </div>
                </form>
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
