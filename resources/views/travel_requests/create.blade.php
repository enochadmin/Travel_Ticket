<x-app-layout>
    <x-slot name="pageTitle">Raise Travel Request</x-slot>

    @php
        $initialOnBehalf = (bool) old('is_on_behalf', false);
        $initialFlightType = old('flight_type', 'national');
        $initialPhone = old('phone_number', $cachedPhone ?? '');
        $showGuideInitially = !empty($showBookingCategoryPopup);
    @endphp

    <div class="max-w-4xl mx-auto pb-8"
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
            showGuideModal: {{ $showGuideInitially ? 'true' : 'false' }},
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
        @keydown.escape.window="showPreviewModal = false; showGuideModal = false">

        {{-- Top Header --}}
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-slate-100">Create Travel Ticket</h2>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                    Select who is traveling, choose your route and dates, and review your summary before submitting.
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

            {{-- Section 1: Booking Category, Traveler, Contact & Project --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 dark:bg-slate-800/50 border-b border-gray-100 dark:border-slate-800 flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                        style="background: linear-gradient(135deg,#053841,#00a8c6); color: #ffffff;">1</span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Traveler, Contact & Project</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Choose whether this ticket is for yourself or on behalf of someone else.</p>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    {{-- Booking Mode: For Myself vs On Behalf of Someone Else --}}
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400 mb-3">
                            Who is this ticket for? <span class="text-red-500">*</span>
                        </label>
                        <input type="hidden" name="is_on_behalf" :value="isOnBehalf ? 1 : 0">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- Option 1: For Myself --}}
                            <button type="button" @click="isOnBehalf = false"
                                class="relative flex items-start rounded-xl text-left transition-all duration-150 bg-white dark:bg-slate-900"
                                :style="!isOnBehalf
                                    ? 'gap: 1rem; padding: 1.125rem 1.25rem; border: 2px solid #084c57; background-color: rgba(0, 168, 198, 0.06);'
                                    : 'gap: 1rem; padding: 1.125rem 1.25rem; border: 2px solid #cbd5e1;'">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 transition-colors"
                                    :style="!isOnBehalf ? 'background-color: #053841; color: #ffffff;' : 'background-color: #f1f5f9; color: #475569;'">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0 pr-6">
                                    <p class="text-sm font-bold text-gray-900 dark:text-slate-100" style="line-height: 1.4;">For Myself</p>
                                    <p class="text-xs text-gray-600 dark:text-slate-300" style="margin-top: 0.375rem; line-height: 1.6;">
                                        Booked under <span class="font-semibold text-gray-900 dark:text-cyan-300">{{ Auth::user()->name }}</span>. Faster checkout using your profile.
                                    </p>
                                </div>
                                <span class="absolute top-4 right-4 w-5 h-5 rounded-full flex items-center justify-center transition-colors"
                                    :style="!isOnBehalf ? 'border: 2px solid #053841; background-color: #053841;' : 'border: 2px solid #cbd5e1;'">
                                    <svg x-show="!isOnBehalf" xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-white" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                </span>
                            </button>

                            {{-- Option 2: On Behalf of Someone Else --}}
                            <button type="button" @click="isOnBehalf = true"
                                class="relative flex items-start rounded-xl text-left transition-all duration-150 bg-white dark:bg-slate-900"
                                :style="isOnBehalf
                                    ? 'gap: 1rem; padding: 1.125rem 1.25rem; border: 2px solid #d97706; background-color: rgba(245, 158, 11, 0.08);'
                                    : 'gap: 1rem; padding: 1.125rem 1.25rem; border: 2px solid #cbd5e1;'">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 transition-colors"
                                    :style="isOnBehalf ? 'background-color: #d97706; color: #ffffff;' : 'background-color: #f1f5f9; color: #475569;'">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0 pr-6">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-bold text-gray-900 dark:text-slate-100" style="line-height: 1.4;">On Behalf of Someone Else</p>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-900/60 dark:text-amber-200 dark:border-amber-700">
                                            Delegated
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-600 dark:text-slate-300" style="margin-top: 0.375rem; line-height: 1.6;">
                                        Book for a colleague or guest and enter their traveler details below.
                                    </p>
                                </div>
                                <span class="absolute top-4 right-4 w-5 h-5 rounded-full flex items-center justify-center transition-colors"
                                    :style="isOnBehalf ? 'border: 2px solid #d97706; background-color: #d97706;' : 'border: 2px solid #cbd5e1;'">
                                    <svg x-show="isOnBehalf" xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-white" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                </span>
                            </button>
                        </div>
                    </div>

                    {{-- Delegated Traveler Fields --}}
                    <div x-show="isOnBehalf" x-transition
                        class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/60 dark:bg-amber-950/20 p-4 space-y-4">
                        <div class="flex items-center gap-2 text-xs font-bold text-amber-800 dark:text-amber-300">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            This ticket will be categorized as "On Behalf" across request lists and approvals.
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
                <div class="px-6 py-4 bg-gray-50 dark:bg-slate-800/50 border-b border-gray-100 dark:border-slate-800 flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                        style="background: linear-gradient(135deg,#053841,#00a8c6); color: #ffffff;">2</span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Route & Schedule</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Choose origin, destination, flight scope, and travel dates.</p>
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
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button type="button" @click="flightType = 'national'"
                                class="flex items-center gap-3 px-4 py-2.5 rounded-xl border text-left transition-all duration-150 bg-white dark:bg-slate-900 border-gray-200 dark:border-slate-700 hover:border-gray-300"
                                :style="flightType === 'national' ? 'border-color: #00a8c6; background-color: rgba(0, 168, 198, 0.08);' : ''">
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                                    :style="flightType === 'national' ? 'background-color: #00a8c6; color: #ffffff;' : 'background-color: #f1f5f9; color: #475569;'">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-slate-100 leading-tight">
                                        Domestic / National
                                    </p>
                                    <p class="text-[11px] text-gray-500 dark:text-slate-400 leading-tight mt-0.5">
                                        Within the country
                                    </p>
                                </div>
                            </button>

                            <button type="button" @click="flightType = 'international'"
                                class="flex items-center gap-3 px-4 py-2.5 rounded-xl border text-left transition-all duration-150 bg-white dark:bg-slate-900 border-gray-200 dark:border-slate-700 hover:border-gray-300"
                                :style="flightType === 'international' ? 'border-color: #00a8c6; background-color: rgba(0, 168, 198, 0.08);' : ''">
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                                    :style="flightType === 'international' ? 'background-color: #00a8c6; color: #ffffff;' : 'background-color: #f1f5f9; color: #475569;'">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-slate-100 leading-tight">
                                        International
                                    </p>
                                    <p class="text-[11px] text-gray-500 dark:text-slate-400 leading-tight mt-0.5">
                                        Cross-border (CEO approval)
                                    </p>
                                </div>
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
                <div class="px-6 py-4 bg-gray-50 dark:bg-slate-800/50 border-b border-gray-100 dark:border-slate-800 flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                        style="background: linear-gradient(135deg,#053841,#00a8c6); color: #ffffff;">3</span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Passengers & Purpose</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Add additional travelers if needed and explain the trip purpose.</p>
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

                    {{-- Spacious Form Actions --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-gray-100 dark:border-slate-800">
                        <p class="text-xs text-gray-500 dark:text-slate-400">
                            You'll see a quick summary before final submission.
                        </p>
                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <a href="{{ route('travel-requests.index') }}"
                                class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-semibold text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-700 transition">
                                Cancel
                            </a>
                            <button type="button" @click="openPreview()"
                                class="px-6 py-2.5 rounded-xl text-white text-sm font-bold shadow-md hover:opacity-95 transition flex items-center gap-2"
                                style="background: linear-gradient(135deg,#053841,#00a8c6); color: #ffffff;">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                                Review & Book Ticket
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        {{-- One-Time Informational Popup (until user requests a ticket) --}}
        <div x-show="showGuideModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" style="display: none;">
            <div class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm transition-opacity" @click="showGuideModal = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full rounded-2xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 shadow-2xl overflow-hidden"
                    style="max-width: 38rem;">
                    <div class="flex items-start justify-between gap-4"
                        style="padding: 1.5rem 1.75rem; background: linear-gradient(135deg, #053841 0%, #084c57 55%, #00a8c6 100%); color: #ffffff;">
                        <div>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider"
                                style="background-color: rgba(255,255,255,0.18); color: #e0f2fe; border: 1px solid rgba(255,255,255,0.28);">
                                Quick Update
                            </span>
                            <h3 class="text-xl font-bold mt-2" style="color: #ffffff; line-height: 1.35;">
                                Easier Ticket Booking: For Myself vs. On Behalf
                            </h3>
                        </div>
                        <button type="button" @click="showGuideModal = false"
                            class="p-1.5 rounded-lg transition hover:bg-white/10" style="color: #e0f2fe;" aria-label="Close">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div style="padding: 1.75rem; display: flex; flex-direction: column; gap: 1.25rem;">
                        <p class="text-sm text-gray-600 dark:text-slate-300" style="line-height: 1.65;">
                            We've updated the ticketing process to categorize new tickets clearly. Choosing the right option makes your requesting process easier and faster:
                        </p>

                        <div style="display: flex; flex-direction: column; gap: 0.875rem;">
                            <div class="flex items-start rounded-xl border border-teal-200 dark:border-teal-800"
                                style="gap: 1rem; padding: 1.125rem 1.25rem; background-color: rgba(0, 168, 198, 0.08);">
                                <span class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                                    style="background-color: #053841; color: #ffffff; margin-top: 0.125rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white" style="line-height: 1.4;">
                                        Click "For Myself"
                                    </p>
                                    <p class="text-xs text-gray-600 dark:text-slate-300" style="margin-top: 0.375rem; line-height: 1.65;">
                                        When <strong>you</strong> are the one traveling. Your name is used automatically so you can submit faster.
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start rounded-xl border border-amber-200 dark:border-amber-800"
                                style="gap: 1rem; padding: 1.125rem 1.25rem; background-color: rgba(245, 158, 11, 0.10);">
                                <span class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                                    style="background-color: #d97706; color: #ffffff; margin-top: 0.125rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white" style="line-height: 1.4;">
                                        Click "On Behalf of Someone Else"
                                    </p>
                                    <p class="text-xs text-gray-600 dark:text-slate-300" style="margin-top: 0.375rem; line-height: 1.65;">
                                        When booking for a <strong>colleague or guest</strong>. Just fill in their full name and optional department.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <p class="text-xs text-gray-500 dark:text-slate-400" style="line-height: 1.5;">
                            This notice will no longer appear once you submit your first ticket.
                        </p>
                    </div>

                    <div class="bg-gray-50 dark:bg-slate-800 border-t border-gray-100 dark:border-slate-800 flex justify-end"
                        style="padding: 1.125rem 1.75rem;">
                        <button type="button" @click="showGuideModal = false"
                            class="px-6 py-2.5 rounded-xl text-sm font-bold shadow-sm hover:opacity-95 transition"
                            style="background: linear-gradient(135deg,#053841,#00a8c6); color: #ffffff;">
                            Got it, Continue
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Ticket Preview Modal --}}
        <div x-show="showPreviewModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" style="display: none;">
            <div class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm transition-opacity" @click="showPreviewModal = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full rounded-2xl bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700 shadow-2xl overflow-hidden"
                    style="max-width: 34rem;">
                    <div class="text-white flex items-center justify-between gap-3"
                        style="padding: 1.375rem 1.75rem; background: linear-gradient(135deg, #053841 0%, #084c57 55%, #00a8c6 100%); color: #ffffff;">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-widest" style="color: #a5f3fc; line-height: 1.4;">Confirm Ticket</p>
                            <h3 class="text-lg font-bold mt-1" style="color: #ffffff; line-height: 1.35;">Ticket Summary</h3>
                        </div>
                        <span x-show="isOnBehalf" class="px-3 py-1 rounded-full text-xs font-bold"
                            style="background-color: #fbbf24; color: #0f172a;">
                            On Behalf
                        </span>
                        <span x-show="!isOnBehalf" class="px-3 py-1 rounded-full text-xs font-bold"
                            style="background-color: #67e8f9; color: #0f172a;">
                            For Self
                        </span>
                    </div>

                    <div style="padding: 1.75rem; display: flex; flex-direction: column; gap: 1.25rem;">
                        <div class="rounded-xl bg-gray-50 dark:bg-slate-800/70 border border-gray-200 dark:border-slate-700 flex items-center justify-between gap-4"
                            style="padding: 1rem 1.25rem;">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400" style="line-height: 1.4;">From</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-slate-100 truncate mt-0.5" x-text="originCity || '—'"></p>
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#00a8c6] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                            <div class="min-w-0 text-right">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400" style="line-height: 1.4;">To</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-slate-100 truncate mt-0.5" x-text="destinationCity || '—'"></p>
                            </div>
                        </div>

                        <dl class="text-xs" style="display: flex; flex-direction: column; gap: 0.875rem; line-height: 1.6;">
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-400">Category</dt>
                                <dd class="font-bold text-gray-800 dark:text-slate-100 text-right"
                                    x-text="isOnBehalf ? 'On Behalf of Someone Else' : 'For Myself'"></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-400">Traveler</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right"
                                    x-text="isOnBehalf ? (travelerName || '—') : @js(Auth::user()->name)"></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-400">Phone Number</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right" x-text="phoneNumber || '—'"></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-400">Travel Date</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right">
                                    <span x-text="travelDate || '—'"></span>
                                    <span x-show="returnDate" x-text="' → ' + returnDate" class="text-gray-400"></span>
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-400">Flight & Passengers</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right capitalize"
                                    x-text="flightType + ' • ' + passengerCount + ' pax'"></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-gray-400">Purpose</dt>
                                <dd class="font-semibold text-gray-800 dark:text-slate-100 text-right max-w-[260px] truncate" x-text="purpose || '—'"></dd>
                            </div>
                        </dl>
                    </div>

                    <div class="bg-gray-50 dark:bg-slate-800 border-t border-gray-100 dark:border-slate-800 flex items-center justify-end gap-3"
                        style="padding: 1.125rem 1.75rem;">
                        <button type="button" @click="showPreviewModal = false"
                            class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700 transition">
                            Edit Details
                        </button>
                        <button type="button" @click="confirmSubmit()" :disabled="isSubmitting"
                            class="px-6 py-2.5 rounded-xl text-xs font-bold shadow-sm hover:opacity-95 transition disabled:opacity-60"
                            style="background: linear-gradient(135deg,#053841,#00a8c6); color: #ffffff;">
                            <span x-text="isSubmitting ? 'Submitting...' : 'Confirm & Submit'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
