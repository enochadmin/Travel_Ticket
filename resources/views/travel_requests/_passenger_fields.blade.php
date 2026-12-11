@php
    $requesterName = $requesterName ?? Auth::user()->name;
    $passengerCount = (int) old('passenger_count', $passengerCount ?? 1);
    $additionalPassengers = old('additional_passengers', $additionalPassengers ?? []);
@endphp

<div
    x-data="{
        passengerCount: {{ max(1, $passengerCount) }},
        requesterName: @js($requesterName),
        additionalNames: @js(array_values($additionalPassengers)),
        syncFields() {
            const needed = Math.max(0, this.passengerCount - 1);
            while (this.additionalNames.length < needed) {
                this.additionalNames.push('');
            }
            if (this.additionalNames.length > needed) {
                this.additionalNames = this.additionalNames.slice(0, needed);
            }
        }
    }"
    x-init="syncFields()"
    class="space-y-4"
>
    <div>
        <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200 mb-1.5">
            Number of Passengers <span class="text-red-500">*</span>
        </label>
        <input
            type="number"
            name="passenger_count"
            x-model.number="passengerCount"
            @input="syncFields(); $dispatch('passenger-count-changed', passengerCount)"
            min="1"
            required
            class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 focus:border-[#00a8c6] outline-none transition @error('passenger_count') border-red-400 @enderror"
            placeholder="e.g. 1"
        >
        @error('passenger_count')
            <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>
        @enderror
        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1.5">
            Passenger 1 counts as the primary traveler. Add full names for any additional travelers.
        </p>
    </div>

    <div class="rounded-xl border border-cyan-200/80 dark:border-cyan-800/60 bg-cyan-50/60 dark:bg-cyan-950/30 px-4 py-3 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#084c57] dark:text-cyan-300 mb-0.5">
                Passenger 1 (<span x-text="typeof isOnBehalf !== 'undefined' && isOnBehalf ? 'Delegated Traveler' : 'Requester'">Requester</span>)
            </p>
            <p class="text-sm font-semibold text-gray-800 dark:text-slate-100 truncate"
               x-text="(typeof isOnBehalf !== 'undefined' && isOnBehalf) ? (travelerName.trim() || 'Enter traveler name above') : requesterName">
                {{ $requesterName }}
            </p>
        </div>
        <template x-if="typeof isOnBehalf !== 'undefined' && isOnBehalf">
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 flex-shrink-0">
                On Behalf
            </span>
        </template>
    </div>

    <template x-if="passengerCount > 1">
        <div class="space-y-3">
            <p class="text-sm font-semibold text-gray-700">Additional Passengers</p>
            <template x-for="(name, index) in additionalNames" :key="index">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">
                        <span x-text="'Passenger ' + (index + 2) + ' — Full Name (including grandfather)'"></span>
                        <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        :name="'additional_passengers[' + index + ']'"
                        x-model="additionalNames[index]"
                        required
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-300 focus:border-indigo-400 outline-none transition"
                        placeholder="e.g. Abebe Kebede Alemu"
                    >
                </div>
            </template>
            @error('additional_passengers')
                <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>
            @enderror
            @if ($errors->has('additional_passengers.*'))
                <p class="text-red-500 text-xs mt-1.5">Please enter the full name for each additional passenger.</p>
            @endif
        </div>
    </template>
</div>
