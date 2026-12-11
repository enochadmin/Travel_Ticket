<x-app-layout>
    <x-slot name="pageTitle">Reception Dashboard</x-slot>

    <div class="mx-auto max-w-5xl space-y-6">

        {{-- Welcome --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-slate-100">Welcome back, {{ Auth::user()->name }}</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">
                    Process approved travel tickets and keep the queue moving.
                </p>
            </div>
            <a href="{{ route('reception.tickets.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:opacity-95"
                style="background:linear-gradient(135deg,#053841,#00a8c6);">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                Open Approved Queue
            </a>
        </div>

        {{-- Key stats (clickable, unified EEC palette) --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <a href="{{ route('reception.tickets.index') }}"
               class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Awaiting Processing</p>
                    <span class="h-2 w-2 rounded-full bg-[#00a8c6]"></span>
                </div>
                <p class="mt-2 text-3xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $pendingProcessing }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tickets ready for booking</p>
            </a>
            <a href="{{ route('reception.tickets.archived') }}"
               class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Processed</p>
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                </div>
                <p class="mt-2 text-3xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $archivedTotal }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Already completed tickets</p>
            </a>
            <a href="{{ route('reception.tickets.index') }}"
               class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Approved</p>
                    <span class="h-2 w-2 rounded-full bg-[#084c57] dark:bg-cyan-300"></span>
                </div>
                <p class="mt-2 text-3xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $approvedTotal }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">All approved tickets</p>
            </a>
        </div>

        {{-- Recent queue --}}
        <div class="rounded-2xl border border-gray-100 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 px-6 py-4">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-slate-100">Upcoming Tickets</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Nearest travel dates in the active queue</p>
                </div>
                @if($pendingProcessing > 6)
                    <a href="{{ route('reception.tickets.index') }}" class="text-xs font-semibold text-[#00a8c6] hover:text-[#084c57] dark:text-cyan-400">
                        View all {{ $pendingProcessing }} →
                    </a>
                @endif
            </div>

            @if($recentPending->count() > 0)
                <div class="divide-y divide-gray-50 dark:divide-slate-800">
                    @foreach($recentPending as $ticket)
                        <div class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition {{ $ticket->is_on_behalf ? 'border-l-4 border-l-amber-400' : '' }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="text-sm font-semibold text-gray-800 dark:text-slate-100 truncate">
                                        {{ $ticket->primaryTravelerName() }}
                                    </p>
                                    @if($ticket->is_on_behalf)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">On Behalf</span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5 truncate">
                                    {{ $ticket->origin }} → {{ $ticket->destination }}
                                    · {{ optional($ticket->project)->name ?? 'No project' }}@if(optional($ticket->project)->project_code) <span class="font-mono text-gray-400">({{ $ticket->project->project_code }})</span>@endif
                                    @if($ticket->phone_number)
                                        · <span class="font-medium text-cyan-700 dark:text-cyan-400">{{ $ticket->phone_number }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-3 flex-shrink-0">
                                <span class="text-xs text-gray-500 dark:text-slate-400 tabular-nums">
                                    {{ \Carbon\Carbon::parse($ticket->travel_date)->format('M d, Y') }}
                                </span>
                                <a href="{{ route('reception.tickets.show', $ticket) }}"
                                    class="text-xs font-semibold text-[#084c57] hover:text-white dark:text-cyan-300 bg-cyan-50 hover:bg-[#084c57] dark:bg-cyan-950/60 dark:hover:bg-cyan-500 dark:hover:text-slate-950 px-3 py-1.5 rounded-lg transition">
                                    Open
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-cyan-50 text-[#00a8c6] dark:bg-cyan-950/50 dark:text-cyan-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Queue is clear</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">No approved tickets waiting to be processed.</p>
                </div>
            @endif
        </div>

        {{-- Quick links --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <a href="{{ route('reception.tickets.index') }}"
                class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm transition hover:border-[#00a8c6] dark:hover:border-cyan-500">
                <p class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-[#084c57] dark:group-hover:text-cyan-300">
                    Approved Tickets
                </p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Review and process the live approval queue.</p>
            </a>
            <a href="{{ route('reception.tickets.archived') }}"
                class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm transition hover:border-[#00a8c6] dark:hover:border-cyan-500">
                <p class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-[#084c57] dark:group-hover:text-cyan-300">
                    Archived Tickets
                </p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Browse tickets that have already been processed.</p>
            </a>
        </div>
    </div>
</x-app-layout>
