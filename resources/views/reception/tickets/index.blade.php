<x-app-layout>
    <x-slot name="pageTitle">Approved Tickets</x-slot>

    <div class="space-y-5">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
            {{-- Header --}}
            <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-gray-800 dark:text-slate-100">Approved Tickets</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 tabular-nums">
                            {{ $tickets->total() }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-0.5">Filter and process fully approved travel requests.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('reception.tickets.export', array_merge(request()->query(), ['archived' => '0'])) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-700 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Approved CSV
                    </a>
                    <a href="{{ route('reception.tickets.export', array_merge(request()->query(), ['archived' => '1'])) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-700 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Archived CSV
                    </a>
                </div>
            </div>

            {{-- Filter Bar --}}
            <form method="GET" action="{{ route('reception.tickets.index') }}" class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">From</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}"
                               class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-sm py-2 px-3">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">To</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}"
                               class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-sm py-2 px-3">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Project</label>
                        <select name="project_id" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-sm py-2 px-3">
                            <option value="">All Projects</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}" @selected(request('project_id') == $project->id)>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Traveler</label>
                        <input type="text" name="requester" value="{{ request('requester') }}" placeholder="Name or email"
                               class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-sm py-2 px-3">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Destination</label>
                        <input type="text" name="destination" value="{{ request('destination') }}" placeholder="City"
                               class="w-full rounded-xl border border-gray-200 dark:border-slate-700 text-sm py-2 px-3">
                    </div>
                    <div class="lg:col-span-2 flex items-center gap-2">
                        <button type="submit"
                                class="flex-1 text-sm font-semibold text-white px-4 py-2 rounded-xl transition hover:opacity-95"
                                style="background-color:#084c57;">
                            Filter
                        </button>
                        <a href="{{ route('reception.tickets.index') }}"
                           class="text-sm font-semibold text-gray-600 dark:text-slate-300 px-3 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-gray-50 transition">
                            Reset
                        </a>
                    </div>
                </div>
            </form>

            <form method="POST" action="{{ route('reception.tickets.process') }}" id="process-form">
                @csrf

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800/70 text-left text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-100 dark:border-slate-800">
                                <th class="px-5 py-3.5 w-10">
                                    <input type="checkbox" id="select-all" class="rounded border-slate-300 text-[#00a8c6] focus:ring-cyan-400">
                                </th>
                                <th class="px-4 py-3.5">#</th>
                                <th class="px-5 py-3.5">Traveler</th>
                                <th class="px-5 py-3.5">Project</th>
                                <th class="px-5 py-3.5">Route</th>
                                <th class="px-5 py-3.5">Schedule</th>
                                <th class="px-5 py-3.5">Approvals</th>
                                <th class="px-5 py-3.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                            @php $start = ($tickets->currentPage() - 1) * $tickets->perPage(); @endphp
                            @forelse($tickets as $ticket)
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition {{ $ticket->is_on_behalf ? 'border-l-4 border-l-amber-400 bg-amber-50/20 dark:bg-amber-950/10' : '' }}">
                                    <td class="px-5 py-4">
                                        <input type="checkbox" name="ticket_ids[]" value="{{ $ticket->id }}"
                                            class="ticket-checkbox rounded border-slate-300 text-[#00a8c6] focus:ring-cyan-400"
                                            data-label="{{ $ticket->destination }} ({{ $ticket->primaryTravelerName() }})">
                                    </td>
                                    <td class="px-4 py-4 text-xs font-mono text-gray-400 tabular-nums">{{ $start + $loop->iteration }}</td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-semibold text-gray-800 dark:text-slate-100">{{ $ticket->primaryTravelerName() }}</span>
                                            @if($ticket->is_on_behalf || $ticket->isOnBehalfCategory())
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">
                                                    On Behalf
                                                </span>
                                            @elseif($ticket->isForSelf())
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-teal-50 text-[#084c57] border border-teal-200 dark:bg-teal-900/50 dark:text-teal-200 dark:border-teal-700">
                                                    For Self
                                                </span>
                                            @endif
                                        </div>
                                        @if($ticket->phone_number)
                                            <div class="text-xs font-semibold text-cyan-700 dark:text-cyan-400 mt-0.5">
                                                {{ $ticket->phone_number }}
                                            </div>
                                        @endif
                                        <div class="text-xs text-gray-400">
                                            {{ $ticket->is_on_behalf ? 'Booked by ' . ($ticket->user?->name ?? 'User') : ($ticket->user?->email ?? '') }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-gray-700 dark:text-slate-300 font-medium">
                                        <div>{{ $ticket->project?->name ?? '—' }}</div>
                                        @if($ticket->project?->project_code)
                                            <div class="text-[11px] font-mono text-gray-400 mt-0.5">{{ $ticket->project->project_code }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-1.5 font-semibold text-gray-800 dark:text-slate-100">
                                            <span>{{ $ticket->origin }}</span>
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-[#00a8c6] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                            </svg>
                                            <span>{{ $ticket->destination }}</span>
                                        </div>
                                        @if($ticket->purpose)
                                            <p class="text-xs text-gray-400 mt-0.5 truncate max-w-[210px]">{{ $ticket->purpose }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-600 dark:text-slate-300 tabular-nums whitespace-nowrap">
                                        <div class="font-semibold">{{ $ticket->travel_date ? \Carbon\Carbon::parse($ticket->travel_date)->format('M d, Y') : '—' }}</div>
                                        @if($ticket->return_date)
                                            <div class="text-gray-400 mt-0.5">→ {{ \Carbon\Carbon::parse($ticket->return_date)->format('M d, Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-xs whitespace-nowrap">
                                        <div><span class="text-emerald-600 dark:text-emerald-400 font-semibold">PM:</span> {{ $ticket->pm?->name ?? '—' }}</div>
                                        <div class="mt-0.5"><span class="text-emerald-600 dark:text-emerald-400 font-semibold">Dir:</span> {{ $ticket->hod?->name ?? '—' }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('reception.tickets.show', $ticket) }}"
                                           class="px-3 py-1.5 rounded-lg text-xs font-semibold text-[#084c57] dark:text-cyan-300 bg-cyan-50/80 dark:bg-cyan-950/40 hover:bg-cyan-100 dark:hover:bg-cyan-900/50 transition">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-14 text-center text-gray-400">
                                        <p class="text-sm font-semibold text-gray-600 dark:text-slate-300">No approved tickets found</p>
                                        <p class="text-xs text-gray-400 mt-1">All approved tickets have been processed or no matches were found.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Bulk Actions --}}
                <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/50 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <button type="submit" id="process-btn"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                            Process Selected Tickets
                        </button>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Selected tickets will be moved to archive after processing.</p>
                    </div>
                </div>
            </form>

            @if($tickets->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-800">
                    {{ $tickets->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Process Confirmation Modal --}}
    <div id="process-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/65 backdrop-blur-sm">
        <div class="bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-md p-6">
            <h3 class="text-lg font-bold text-gray-900 dark:text-slate-100">Process Selected Tickets?</h3>
            <p class="mt-1.5 text-xs text-gray-500 dark:text-slate-400">These tickets will be marked as processed and moved to archive.</p>

            <div class="mt-4 max-h-52 overflow-auto bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700 rounded-xl p-4 text-xs">
                <ul id="process-list" class="space-y-1.5 text-gray-700 dark:text-slate-200 font-medium"></ul>
            </div>

            <div class="flex gap-2.5 mt-5">
                <button type="button" id="cancel-process"
                    class="flex-1 py-2.5 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                    Cancel
                </button>
                <button type="button" id="confirm-process"
                    class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition">
                    Yes, Process
                </button>
            </div>
        </div>
    </div>

    <script>
        const selectAll = document.getElementById('select-all');
        const boxes = document.querySelectorAll('.ticket-checkbox');
        const form = document.getElementById('process-form');
        const processBtn = document.getElementById('process-btn');
        const modal = document.getElementById('process-modal');
        const list = document.getElementById('process-list');
        const confirmBtn = document.getElementById('confirm-process');
        const cancelBtn = document.getElementById('cancel-process');

        if (selectAll) {
            selectAll.addEventListener('change', (e) => {
                boxes.forEach(box => box.checked = e.target.checked);
            });
        }

        if (processBtn && form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                const selected = Array.from(boxes).filter(b => b.checked);

                if (selected.length === 0) {
                    alert('Please select at least one ticket.');
                    return;
                }

                list.innerHTML = '';
                selected.forEach(box => {
                    const li = document.createElement('li');
                    li.textContent = box.dataset.label || `Ticket #${box.value}`;
                    list.appendChild(li);
                });

                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        }

        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => form.submit());
        }

        if (cancelBtn) {
            cancelBtn.addEventListener('click', () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            });
        }
    </script>
</x-app-layout>
