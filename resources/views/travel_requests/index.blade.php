<x-app-layout>
    <x-slot name="pageTitle">Travel Requests</x-slot>

    <div class="space-y-5">

        @if (session('success'))
            <div class="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm px-5 py-3 rounded-xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 text-sm px-5 py-3 rounded-xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
            {{-- Header --}}
            <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-gray-800 dark:text-slate-100">Travel Requests</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 tabular-nums">
                            {{ $travelRequests->total() }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-0.5">
                        @hasrole('commercial-director')
                            @if(($filters['view'] ?? '') === 'personal')
                                Your personal travel requests
                            @elseif(($filters['view'] ?? '') === 'all')
                                All travel requests across every project
                            @elseif(($filters['status'] ?? '') === 'approved')
                                Travel requests with approved status
                            @elseif(($filters['status'] ?? '') === 'rejected')
                                Travel requests with rejected status
                            @else
                                Travel requests approved by the Project Manager, awaiting your approval
                            @endif
                        @else
                            All requests visible to your role
                        @endhasrole
                    </p>
                </div>

                <a href="{{ route('travel-requests.create') }}"
                    class="inline-flex items-center justify-center gap-2 text-sm font-semibold text-white px-4 py-2.5 rounded-xl shadow-sm hover:opacity-95 transition"
                    style="background: linear-gradient(135deg,#053841,#00a8c6);">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Raise New Request
                </a>
            </div>

            {{-- Quick Status & Segment Pills --}}
            <div class="px-6 py-3 border-b border-gray-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/50 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @php
                        $quickStatuses = [
                            '' => 'All',
                            'pending' => 'Pending',
                            'approved' => 'Approved',
                            'rejected' => 'Rejected',
                        ];
                        $activeStatus = $filters['status'] ?? '';
                    @endphp
                    @foreach($quickStatuses as $val => $label)
                        @php
                            $isCurrent = $val === '' ? $activeStatus === '' : $activeStatus === $val;
                            $url = $val === ''
                                ? route('travel-requests.index', array_filter(request()->except(['status', 'page'])))
                                : route('travel-requests.index', array_merge(request()->except(['status', 'page']), ['status' => $val]));
                        @endphp
                        <a href="{{ $url }}"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $isCurrent ? 'text-white shadow-sm' : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-slate-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-700' }}"
                            @if($isCurrent) style="background-color:#084c57;" @endif>
                            {{ $label }}
                        </a>
                    @endforeach

                    <span class="h-4 w-px bg-gray-200 dark:bg-slate-700 mx-1 hidden sm:inline-block"></span>

                    {{-- Delegated / On Behalf & For Self filters --}}
                    @php
                        $isForSelf = ($filters['booking_category'] ?? '') === 'for_self';
                        $isDelegated = !empty($filters['delegated_only']);
                    @endphp
                    <a href="{{ $isForSelf ? route('travel-requests.index', array_filter(request()->except(['booking_category', 'page']))) : route('travel-requests.index', array_merge(request()->except(['booking_category', 'delegated_only', 'page']), ['booking_category' => 'for_self'])) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $isForSelf ? 'bg-[#084c57] text-white shadow-sm' : 'bg-teal-50 dark:bg-teal-950/40 text-[#084c57] dark:text-teal-300 border border-teal-200/80 dark:border-teal-800/60 hover:bg-teal-100 dark:hover:bg-teal-900/40' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isForSelf ? 'bg-white' : 'bg-[#00a8c6]' }}"></span>
                        For Self
                    </a>
                    <a href="{{ $isDelegated ? route('travel-requests.index', array_filter(request()->except(['delegated_only', 'page']))) : route('travel-requests.index', array_merge(request()->except(['delegated_only', 'booking_category', 'page']), ['delegated_only' => 1])) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $isDelegated ? 'bg-amber-500 text-white shadow-sm' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 hover:bg-amber-100 dark:hover:bg-amber-900/40' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isDelegated ? 'bg-white' : 'bg-amber-500' }}"></span>
                        On Behalf Only
                    </a>

                    @hasanyrole('admin|head-office-director|commercial-director|ceo')
                        @php $isHo = !empty($filters['head_office_only']); @endphp
                        <a href="{{ $isHo ? route('travel-requests.index', array_filter(request()->except(['head_office_only', 'page']))) : route('travel-requests.index', array_merge(request()->except(['head_office_only', 'page']), ['head_office_only' => 1])) }}"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $isHo ? 'bg-cyan-600 text-white shadow-sm' : 'bg-cyan-50 dark:bg-cyan-950/40 text-[#084c57] dark:text-cyan-300 border border-cyan-200/80 dark:border-cyan-800/60 hover:bg-cyan-100' }}">
                            Head Office
                        </a>
                    @endhasanyrole
                </div>
            </div>

            {{-- Detailed Filter Bar --}}
            <form method="GET" action="{{ route('travel-requests.index') }}" class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900">
                @if(!empty($filters['view']))
                    <input type="hidden" name="view" value="{{ $filters['view'] }}">
                @endif
                @if(!empty($filters['delegated_only']))
                    <input type="hidden" name="delegated_only" value="1">
                @endif
                @if(!empty($filters['booking_category']))
                    <input type="hidden" name="booking_category" value="{{ $filters['booking_category'] }}">
                @endif
                @if(!empty($filters['head_office_only']))
                    <input type="hidden" name="head_office_only" value="1">
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="lg:col-span-3">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Search</label>
                        <div class="relative">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}"
                                placeholder="Destination, traveler, project..."
                                class="w-full pl-9 pr-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-sm focus:ring-2 focus:ring-cyan-400 focus:border-[#00a8c6] outline-none">
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Stage</label>
                        <select name="status" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-sm py-2 px-3">
                            <option value="">All Stages</option>
                            @php
                                $statusOptions = [
                                    'pending' => 'All Pending',
                                    'pending_pm' => 'Pending PM',
                                    'pending_commercial' => 'Pending Commercial',
                                    'pending_hod' => 'Pending HOD',
                                    'pending_ceo' => 'Pending CEO',
                                    'approved' => 'Approved',
                                    'rejected' => 'Rejected',
                                ];
                            @endphp
                            @foreach($statusOptions as $value => $label)
                                <option value="{{ $value }}" {{ ($filters['status'] ?? '') === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Project</label>
                        <select name="project_id" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-sm py-2 px-3">
                            <option value="">All Projects</option>
                            @foreach($projects ?? [] as $project)
                                <option value="{{ $project->id }}" {{ (string) ($filters['project_id'] ?? '') === (string) $project->id ? 'selected' : '' }}>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-1">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Flight</label>
                        <select name="flight_type" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-sm py-2 px-2.5">
                            <option value="">All</option>
                            <option value="national" {{ ($filters['flight_type'] ?? '') === 'national' ? 'selected' : '' }}>National</option>
                            <option value="international" {{ ($filters['flight_type'] ?? '') === 'international' ? 'selected' : '' }}>Intl</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2 grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">From</label>
                            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                                class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-xs py-2 px-2">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">To</label>
                            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                                class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-xs py-2 px-2">
                        </div>
                    </div>

                    <div class="lg:col-span-2 flex items-center gap-2">
                        <button type="submit"
                            class="flex-1 inline-flex items-center justify-center text-sm font-semibold text-white px-4 py-2 rounded-xl transition hover:opacity-95"
                            style="background-color:#084c57;">
                            Filter
                        </button>
                        <a href="{{ route('travel-requests.index', array_filter(['view' => $filters['view'] ?? null])) }}"
                            class="inline-flex items-center justify-center text-sm font-semibold text-gray-600 dark:text-slate-300 px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                            Reset
                        </a>
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 text-left text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-100 dark:border-slate-800">
                            <th class="px-5 py-3.5">#</th>
                            <th class="px-5 py-3.5">Traveler</th>
                            <th class="px-5 py-3.5">Route</th>
                            <th class="px-5 py-3.5">Project</th>
                            <th class="px-5 py-3.5">Schedule</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                        @forelse ($travelRequests as $travelRequest)
                            @php
                                $statusMap = [
                                    'pending_pm' => ['label' => 'Pending PM', 'dot' => 'bg-yellow-500', 'pill' => 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-950/40 dark:text-yellow-300 dark:border-yellow-800/60'],
                                    'pending_commercial' => ['label' => 'Pending Commercial', 'dot' => 'bg-yellow-500', 'pill' => 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-950/40 dark:text-yellow-300 dark:border-yellow-800/60'],
                                    'pending_hod' => ['label' => 'Pending HOD', 'dot' => 'bg-yellow-500', 'pill' => 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-950/40 dark:text-yellow-300 dark:border-yellow-800/60'],
                                    'pending_ceo' => ['label' => 'Pending CEO', 'dot' => 'bg-yellow-500', 'pill' => 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-950/40 dark:text-yellow-300 dark:border-yellow-800/60'],
                                    'approved' => ['label' => 'Approved', 'dot' => 'bg-green-500', 'pill' => 'bg-green-100 text-green-700 border-green-200 dark:bg-green-950/40 dark:text-green-300 dark:border-green-800/60'],
                                    'rejected' => ['label' => 'Rejected', 'dot' => 'bg-red-500', 'pill' => 'bg-red-100 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-800/60'],
                                ];
                                $st = $statusMap[$travelRequest->status] ?? ['label' => ucfirst(str_replace('_', ' ', $travelRequest->status)), 'dot' => 'bg-gray-400', 'pill' => 'bg-gray-100 text-gray-700 border-gray-200'];
                                $travelerName = $travelRequest->primaryTravelerName();
                                $initials = collect(explode(' ', trim($travelerName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                                $isIntl = ($travelRequest->flight_type ?? 'national') === 'international';
                            @endphp
                            <tr class="group transition hover:bg-slate-50/80 dark:hover:bg-slate-800/50 {{ $travelRequest->is_on_behalf ? 'border-l-4 border-l-amber-400 bg-amber-50/20 dark:bg-amber-950/10' : '' }}">
                                <td class="px-5 py-4 text-xs font-mono text-gray-400 tabular-nums">
                                    {{ $travelRequests->firstItem() + $loop->index }}
                                </td>

                                {{-- Traveler + On Behalf Flag --}}
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3 min-w-[180px]">
                                        <span class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 {{ $travelRequest->is_on_behalf ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 ring-2 ring-amber-300/60' : 'bg-cyan-50 text-[#084c57] dark:bg-cyan-950 dark:text-cyan-300' }}">
                                            {{ $initials ?: 'TR' }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-semibold text-gray-800 dark:text-slate-100 truncate">
                                                    {{ $travelerName }}
                                                </span>
                                                @if($travelRequest->is_on_behalf || $travelRequest->isOnBehalfCategory())
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-900/60 dark:text-amber-200 dark:border-amber-700">
                                                        On Behalf
                                                    </span>
                                                @elseif($travelRequest->isForSelf())
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide bg-teal-50 text-[#084c57] border border-teal-200 dark:bg-teal-900/50 dark:text-teal-200 dark:border-teal-700">
                                                        For Self
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-gray-400 truncate mt-0.5">
                                                @if($travelRequest->is_on_behalf)
                                                    Booked by <span class="font-medium text-gray-600 dark:text-slate-300">{{ $travelRequest->user?->name ?? 'User' }}</span>
                                                @else
                                                    {{ $travelRequest->passenger_count > 1 ? $travelRequest->passenger_count . ' passengers' : 'Solo traveler' }}
                                                @endif
                                                @if($travelRequest->phone_number)
                                                    <span class="mx-1">•</span>
                                                    <span class="font-medium text-gray-500 dark:text-slate-300">{{ $travelRequest->phone_number }}</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- Route --}}
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-1.5 font-semibold text-gray-800 dark:text-slate-100">
                                        <span>{{ $travelRequest->origin }}</span>
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-[#00a8c6] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                        </svg>
                                        <span>{{ $travelRequest->destination }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $isIntl ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                            {{ ucfirst($travelRequest->flight_type ?? 'national') }}
                                        </span>
                                        @if($travelRequest->passenger_count > 1)
                                            <span class="text-[11px] text-gray-400">{{ $travelRequest->passenger_count }} pax</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Project --}}
                                <td class="px-5 py-4">
                                    <span class="text-sm text-gray-700 dark:text-slate-300 font-medium block">
                                        {{ optional($travelRequest->project)->name ?? 'N/A' }}
                                    </span>
                                    @if(optional($travelRequest->project)->project_code)
                                        <span class="text-[11px] font-mono text-gray-400">{{ $travelRequest->project->project_code }}</span>
                                    @endif
                                </td>

                                {{-- Schedule --}}
                                <td class="px-5 py-4 text-xs text-gray-600 dark:text-slate-300 tabular-nums whitespace-nowrap">
                                    <div class="font-semibold">{{ \Carbon\Carbon::parse($travelRequest->travel_date)->format('M d, Y') }}</div>
                                    @if($travelRequest->return_date)
                                        <div class="text-gray-400 mt-0.5">→ {{ \Carbon\Carbon::parse($travelRequest->return_date)->format('M d, Y') }}</div>
                                    @endif
                                </td>

                                {{-- Status --}}
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border {{ $st['pill'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $st['dot'] }}"></span>
                                        {{ $st['label'] }}
                                    </span>
                                </td>

                                {{-- Actions --}}
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('travel-requests.show', $travelRequest) }}"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-[#084c57] dark:text-cyan-300 bg-cyan-50/70 dark:bg-cyan-950/40 hover:bg-cyan-100 dark:hover:bg-cyan-900/50 transition">
                                            View
                                        </a>
                                        @if($travelRequest->user_id === Auth::id() && Auth::user()->can('edit own ticket') && ($travelRequest->status === 'pending_pm' || $travelRequest->status === 'pending_commercial'))
                                            <a href="{{ route('travel-requests.edit', $travelRequest) }}"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 dark:text-slate-300 bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-700 transition">
                                                Edit
                                            </a>
                                        @endif
                                        @if($travelRequest->user_id === Auth::id() && Auth::user()->can('delete own ticket') && ($travelRequest->status === 'pending_pm' || ($travelRequest->status === 'pending_commercial' && (Auth::user()->hasAnyRole(['project-manager', 'head-office-manager']) || $travelRequest->project?->managerIsCommercialDirector()))))
                                            <form action="{{ route('travel-requests.destroy', $travelRequest) }}" method="POST"
                                                class="inline" data-confirm-form
                                                data-confirm-title="Delete travel request"
                                                data-confirm-message="Are you sure you want to delete this travel request? This cannot be undone."
                                                data-confirm-label="Delete">
                                                @csrf @method('DELETE')
                                                <button class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/40 hover:bg-red-100 dark:hover:bg-red-900/50 transition">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-14 text-center text-gray-400">
                                    <p class="text-sm font-semibold text-gray-600 dark:text-slate-300">No travel requests found</p>
                                    <p class="text-xs text-gray-400 mt-1">Try adjusting your filters or create a new travel request.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($travelRequests->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-800">
                    {{ $travelRequests->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
