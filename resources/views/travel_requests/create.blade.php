<x-app-layout>
    <x-slot name="pageTitle">Raise Travel Request</x-slot>

    @php
        $initialOnBehalf = (bool) old('is_on_behalf', false);
        $initialFlightType = old('flight_type', 'national');
        $initialPhone = old('phone_number', $cachedPhone ?? '');
    @endphp

    <div class="max-w-4xl mx-auto"
        x-data="{
            isOnBehalf: {{ $initialOnBehalf ? 'true' : 'false' }},
            travelerName: @js(old('traveler_name', '')),
            travelerDepartment: @js(old('traveler_department', '')),
            phoneNumber: @js($initialPhone),
            flightType: @js($initialFlightType),
            travelDate: @js(old('travel_date', '')),
            returnDate: @js(old('return_date', '')),
            purpose: @js(old('purpose', '')),
            passengerCount: {{ max(1, (int) old('passenger_count', 1)) }},
            originCity: @js(old('origin', '')),
            destinationCity: @js(old('destination', '')),
            projectName: @js(!empty($preselectedProject) ? $preselectedProject->name : ''),
            showPreviewModal: false,
            isSubmitting: false,
            syncCityValues() {
                const originEl = this.$refs.ticketForm?.querySelector('input[name=origin]');
                const destEl = this.$refs.ticketForm?.querySelector('input[name=destination]');
                if (originEl) this.originCity = originEl.value;
                if (destEl) this.destinationCity = destEl.value;
            },
            openPreview() {
                this.syncCityValues();
                const form = this.$refs.ticketForm;
                if (form && !form.reportValidity()) {
                    return;
                }
                this.showPreviewModal = true;
            },
            confirmSubmit() {
                if (this.isSubmitting) return;
                this.isSubmitting = true;
                this.$refs.ticketForm.submit();
            }
        }"
        @passenger-count-changed.window="passengerCount = $event.detail || 1"
        @keydown.escape.window="showPreviewModal = false">

        {{-- Top Header --}}
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-slate-100">Create Travel Ticket</h2>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                    Fill in your trip details below. You will review a quick summary before final submission.
                </p>
            </div>
            <a href="{{ route('travel-requests.index') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back to Requests
            </a>
        </div>

        <form x-ref="ticketForm" action="{{ route('travel-requests.store') }}" method="POST" class="space-y-5">
            @csrf

            {{-- Section 1: Traveler, Contact & Project --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold text-white" style="background: linear-gradient(135deg,#053841,#00a8c6);">1</span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Traveler, Contact & Project</h3>
                        <p class="text-xs text-gray-400">Specify who is traveling, contact phone number, and project.</p>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    {{-- Booking Mode: Self vs On Behalf --}}
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400 mb-2">
                            Who is this ticket for?
                        </label>
                        <input type="hidden" name="is_on_behalf" :value="isOnBehalf ? 1 : 0">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button type="button" @click="isOnBehalf = false"
                                class="flex items-start gap-3 p-3.5 rounded-xl border text-left transition"
                                :class="!isOnBehalf
                                    ? 'border-[#084c57] text-white shadow-sm ring-2 ring-cyan-500/25'
                                    : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-gray-300 dark:hover:border-slate-600'"
                                :style="!isOnBehalf ? 'background: linear-gradient(135deg, #053841, #00a8c6);' : ''">
                                <span class="mt-0.5 w-4 h-4 rounded-full border flex items-center justify-center flex-shrink-0"
                                    :class="!isOnBehalf ? 'border-white bg-white' : 'border-gray-300 dark:border-slate-600'">
                                    <span class="w-2 h-2 rounded-full bg-[#084c57]" x-show="!isOnBehalf"></span>
                                </span>
                                <div>
                                    <p class="text-sm font-bold" :class="!isOnBehalf ? 'text-white' : 'text-gray-800 dark:text-slate-100'">For Myself</p>
                                    <p class="text-xs mt-0.5" :class="!isOnBehalf ? 'text-cyan-100' : 'text-gray-500 dark:text-slate-400'">Booked under {{ Auth::user()->name }}</p>
                                </div>
                            </button>

                            <button type="button" @click="isOnBehalf = true"
                                class="flex items-start gap-3 p-3.5 rounded-xl border text-left transition"
                                :class="isOnBehalf
                                    ? 'border-amber-600 text-white shadow-sm ring-2 ring-amber-500/25'
                                    : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-gray-300 dark:hover:border-slate-600'"
                                :style="isOnBehalf ? 'background: linear-gradient(135deg, #b45309, #f59e0b);' : ''">
                                <span class="mt-0.5 w-4 h-4 rounded-full border flex items-center justify-center flex-shrink-0"
                                    :class="isOnBehalf ? 'border-white bg-white' : 'border-gray-300 dark:border-slate-600'">
                                    <span class="w-2 h-2 rounded-full bg-amber-600" x-show="isOnBehalf"></span>
                                </span>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-bold" :class="isOnBehalf ? 'text-white' : 'text-gray-800 dark:text-slate-100'">On Behalf of Someone Else</p>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                                            :class="isOnBehalf ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300'">Flagged</span>
                                    </div>
                                    <p class="text-xs mt-0.5" :class="isOnBehalf ? 'text-amber-100' : 'text-gray-500 dark:text-slate-400'">Ticket stands out as delegated</p>
                                </div>
                            </button>
                        </div>
                    </div>

                    {{-- Delegated Traveler Fields --}}
                    <div x-show="isOnBehalf" x-transition
                        class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-950/20 p-4 space-y-4">
                        <div class="flex items-center gap-2 text-xs font-bold text-amber-800 dark:text-amber-300">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            This ticket will be flagged with an "On Behalf" badge in all request lists & approvals.
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">
                                    Traveler Full Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="traveler_name" x-model="travelerName"
                                    :required="isOnBehalf"
                                    class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-400 focus:border-amber-500 outline-none transition @error('traveler_name') border-red-400 @enderror"
                                    placeholder="e.g. Dawit Bekele Tadesse">
                                @error('traveler_name')<p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">
                                    Department / Role <span class="text-gray-400 font-normal">(optional)</span>
                                </label>
                                <input type="text" name="traveler_department" x-model="travelerDepartment"
                                    class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-400 focus:border-amber-500 outline-none transition"
                                    placeholder="e.g. Site Engineer">
                            </div>
                        </div>
                    </div>

                    {{-- Phone Number & Project --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">
                                Contact Phone Number <span class="text-red-500">*</span>
                            </label>
                            <input type="tel" name="phone_number" x-model="phoneNumber" required
                                class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 focus:border-[#00a8c6] outline-none transition @error('phone_number') border-red-400 @enderror"
                                placeholder="e.g. +251 911 234 567">
                            @error('phone_number')<p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>@enderror
                            @if(!empty($cachedPhone))
                                <p class="text-[11px] text-cyan-700 dark:text-cyan-400 mt-1">
                                    Auto-filled from your previous ticket (editable).
                                </p>
                            @endif
                        </div>

                        <div>
                            @if(!empty($preselectedProject))
                                <input type="hidden" name="project_id" value="{{ $preselectedProject->id }}">
                                <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">Project</label>
                                <div class="bg-cyan-50/70 dark:bg-cyan-950/30 border border-cyan-200 dark:border-cyan-800/60 text-[#084c57] dark:text-cyan-200 px-4 py-2.5 rounded-xl text-sm font-semibold flex items-center justify-between">
                                    <span class="truncate">{{ $preselectedProject->name }}</span>
                                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-white/80 dark:bg-slate-800 text-[#00a8c6]">Assigned</span>
                                </div>
                            @else
                                <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">
                                    Select Project <span class="text-red-500">*</span>
                                </label>
                                <select name="project_id" required
                                    @change="projectName = $event.target.options[$event.target.selectedIndex]?.text || ''"
                                    class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 focus:border-[#00a8c6] outline-none transition @error('project_id') border-red-400 @enderror">
                                    <option value="">-- Choose a Project --</option>
                                    @foreach($projects as $project)
                                        <option value="{{ $project->id }}" {{ old('project_id', request('project_id', Auth::user()->project_id)) == $project->id ? 'selected' : '' }}>
                                            {{ $project->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('project_id')<p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>@enderror
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Route & Schedule --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold text-white" style="background: linear-gradient(135deg,#053841,#00a8c6);">2</span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Route & Schedule</h3>
                        <p class="text-xs text-gray-400">Choose origin, destination, flight scope, and travel dates.</p>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-city-search-select
                            name="origin"
                            label="Origin (From)"
                            :cities="$cities"
                            :value="old('origin')"
                            :required="true"
                            placeholder="Search origin city..."
                        />
                        <x-city-search-select
                            name="destination"
                            label="Destination (To)"
                            :cities="$cities"
                            :value="old('destination')"
                            :required="true"
                            placeholder="Search destination city..."
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-2">
                            Flight Type <span class="text-red-500">*</span>
                        </label>
                        <input type="hidden" name="flight_type" :value="flightType">
                        <div class="grid grid-cols-2 gap-3">
                            <button type="button" @click="flightType = 'national'"
                                class="px-4 py-2.5 rounded-xl border text-sm font-semibold transition flex items-center justify-center gap-2"
                                :class="flightType === 'national'
                                    ? 'border-[#084c57] text-white shadow-sm ring-2 ring-cyan-500/25'
                                    : 'border-gray-200 dark:border-slate-700 text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800'"
                                :style="flightType === 'national' ? 'background: linear-gradient(135deg, #053841, #00a8c6);' : ''">
                                Domestic / National
                            </button>
                            <button type="button" @click="flightType = 'international'"
                                class="px-4 py-2.5 rounded-xl border text-sm font-semibold transition flex items-center justify-center gap-2"
                                :class="flightType === 'international'
                                    ? 'border-[#084c57] text-white shadow-sm ring-2 ring-cyan-500/25'
                                    : 'border-gray-200 dark:border-slate-700 text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800'"
                                :style="flightType === 'international' ? 'background: linear-gradient(135deg, #053841, #00a8c6);' : ''">
                                International
                            </button>
                        </div>
                        @error('flight_type')<p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">
                                Travel Date <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="travel_date" x-model="travelDate" value="{{ old('travel_date') }}" required
                                class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 focus:border-[#00a8c6] outline-none transition @error('travel_date') border-red-400 @enderror">
                            @error('travel_date')<p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">
                                Return Date <span class="text-gray-400 font-normal">(optional)</span>
                            </label>
                            <input type="date" name="return_date" x-model="returnDate" value="{{ old('return_date') }}"
                                class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 focus:border-[#00a8c6] outline-none transition @error('return_date') border-red-400 @enderror">
                            @error('return_date')<p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 3: Passengers & Purpose --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold text-white" style="background: linear-gradient(135deg,#053841,#00a8c6);">3</span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Passengers & Purpose</h3>
                        <p class="text-xs text-gray-400">Add additional travelers if needed and explain the trip purpose.</p>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    @include('travel_requests._passenger_fields', [
                        'passengerCount' => old('passenger_count', 1),
                        'additionalPassengers' => old('additional_passengers', []),
                    ])

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">
                            Purpose / Reason <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="purpose" x-model="purpose" value="{{ old('purpose') }}" required
                            class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 focus:border-[#00a8c6] outline-none transition @error('purpose') border-red-400 @enderror"
                            placeholder="e.g. Project site visit, client meeting">
                        @error('purpose')<p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">
                            Remarks / Additional Details <span class="text-gray-400 font-normal">(optional)</span>
                        </label>
                        <textarea name="remarks" rows="3"
                            class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 focus:border-[#00a8c6] outline-none transition"
                            placeholder="Any extra notes, preferred flight time, accommodation needs...">{{ old('remarks') }}</textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-slate-800">
                        <a href="{{ route('travel-requests.index') }}"
                            class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-sm font-semibold text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                            Cancel
                        </a>
                        <button type="button" @click="openPreview()"
                            class="px-6 py-2.5 rounded-xl text-white text-sm font-bold shadow-md hover:opacity-95 transition flex items-center gap-2"
                            style="background: linear-gradient(135deg,#053841,#00a8c6);">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Book Ticket
                        </button>
                    </div>
                </div>
            </div>
        </form>

        {{-- Simple Ticket Preview Modal (shown on Book Ticket click) --}}
        <div x-show="showPreviewModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" style="display: none;">
            <div class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm transition-opacity" @click="showPreviewModal = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700 shadow-2xl overflow-hidden">
                    <div class="px-5 py-4 text-white flex items-center justify-between"
                        style="background: linear-gradient(135deg, #053841 0%, #084c57 55%, #00a8c6 100%);">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-widest text-cyan-200">Confirm Ticket</p>
                            <h3 class="text-base font-bold">Ticket Summary</h3>
                        </div>
                        <span x-show="isOnBehalf" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-400 text-slate-950">
                            On Behalf
                        </span>
                    </div>

                    <div class="p-5 space-y-4">
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-700 p-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">From</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-slate-100 truncate" x-text="originCity || '—'"></p>
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#00a8c6] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                            <div class="min-w-0 text-right">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">To</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-slate-100 truncate" x-text="destinationCity || '—'"></p>
                            </div>
                        </div>

                        <dl class="space-y-2.5 text-xs">
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-400">Traveler</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right"
                                    x-text="isOnBehalf ? (travelerName || '—') : @js(Auth::user()->name)"></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-400">Phone Number</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right" x-text="phoneNumber || '—'"></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-400">Travel Date</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right">
                                    <span x-text="travelDate || '—'"></span>
                                    <span x-show="returnDate" x-text="' → ' + returnDate" class="text-gray-400"></span>
                                </dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-400">Flight & Passengers</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right capitalize"
                                    x-text="flightType + ' • ' + passengerCount + ' pax'"></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-400">Purpose</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right max-w-[230px] truncate" x-text="purpose || '—'"></dd>
                            </div>
                        </dl>
                    </div>

                    <div class="px-5 py-3.5 bg-gray-50 dark:bg-slate-800/60 border-t border-gray-100 dark:border-slate-800 flex items-center justify-end gap-2.5">
                        <button type="button" @click="showPreviewModal = false"
                            class="px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800 transition">
                            Edit Details
                        </button>
                        <button type="button" @click="confirmSubmit()" :disabled="isSubmitting"
                            class="px-5 py-2 rounded-xl text-white text-xs font-bold shadow-sm hover:opacity-95 transition disabled:opacity-60"
                            style="background: linear-gradient(135deg,#053841,#00a8c6);">
                            <span x-text="isSubmitting ? 'Submitting...' : 'Confirm & Submit'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
