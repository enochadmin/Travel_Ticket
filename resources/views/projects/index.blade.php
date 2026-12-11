<x-app-layout>
    <x-slot name="pageTitle">Projects</x-slot>

    <div class="space-y-5">

        @if (session('success'))
            <div
                class="flex items-center gap-3 bg-green-50 border border-green-200 text-green-800 text-sm px-5 py-3 rounded-xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-green-500 flex-shrink-0" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            {{-- Header --}}
            <div
                class="px-6 py-5 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">All Projects</h2>
                    <p class="text-xs text-gray-400 mt-0.5">{{ $projects->total() }} projects registered</p>
                </div>

                {{-- Actions Container --}}
                <div class="flex items-center gap-3" x-data="{ showImportModal: false }">
                    {{-- Export Button --}}
                    <a href="{{ route('projects.export') }}"
                        class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition flex items-center gap-2 hidden sm:flex">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-500" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        Export
                    </a>

                    {{-- Import Button (Triggers Modal) --}}
                    <button @click="showImportModal = true"
                        class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition flex items-center gap-2 hidden sm:flex">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-500" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Import
                    </button>

                    <a href="{{ route('projects.create') }}"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-white px-4 py-2.5 rounded-xl transition hover:opacity-95"
                        style="background: linear-gradient(135deg,#053841,#00a8c6);">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        New Project
                    </a>

                    {{-- Alpine Import Modal --}}
                    <div x-show="showImportModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"
                        aria-labelledby="modal-title" role="dialog" aria-modal="true" style="display: none;">
                        <div class="fixed inset-0 bg-gray-900 bg-opacity-75 transition-opacity"
                            @click="showImportModal = false"></div>
                        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                            <div
                                class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100">
                                <div class="bg-white px-6 py-5">
                                    <h3 class="text-lg font-bold text-gray-900 mb-2">Import Projects via Excel</h3>
                                    <p class="text-sm text-gray-500 mb-4">Upload an Excel (.xlsx) file to bulk create or
                                        update projects.</p>

                                    {{-- Download Template Action --}}
                                    <div
                                        class="bg-cyan-50 border border-cyan-100 rounded-lg p-3 mb-5 flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-[#00a8c6]"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span class="text-sm font-semibold text-[#053841]">Need the correct
                                                format?</span>
                                        </div>
                                        <a href="{{ route('projects.template') }}"
                                            class="text-sm font-bold text-[#084c57] hover:text-[#00a8c6] underline">Download
                                            Template</a>
                                    </div>

                                    <form action="{{ route('projects.import') }}" method="POST"
                                        enctype="multipart/form-data" id="importProjectsForm">
                                        @csrf
                                        <label class="block mb-2 text-sm font-semibold text-gray-700">Select
                                            File</label>
                                        <input type="file" name="file" accept=".xlsx,.csv" required
                                            class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-cyan-50 file:text-[#084c57] hover:file:bg-cyan-100 border border-gray-200 rounded-xl" />
                                    </form>
                                </div>
                                <div class="bg-gray-50 px-6 py-4 border-t border-gray-100 text-right">
                                    <button @click="showImportModal = false" type="button"
                                        class="mr-3 text-sm font-semibold text-gray-600 hover:text-gray-800 transition">Cancel</button>
                                    <button type="button"
                                        onclick="document.getElementById('importProjectsForm').submit()"
                                        class="px-5 py-2 rounded-xl text-white text-sm font-semibold transition hover:opacity-90"
                                        style="background-color:#084c57;">
                                        Upload & Import
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Search & Filter Tabs --}}
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/40 space-y-3">
            <form method="GET" action="{{ route('projects.index') }}"
                class="flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="relative flex-1 max-w-md">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2"
                        fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="search" name="search" value="{{ $search ?? '' }}"
                        placeholder="Search projects by name, code or location…"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm focus:ring-2 focus:ring-cyan-300 focus:border-[#00a8c6] outline-none transition">
                </div>
                @if($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl text-white text-sm font-semibold transition hover:opacity-90"
                    style="background-color:#084c57;">
                    Search
                </button>
                @if($search !== '')
                    <a href="{{ route('projects.index', $status ? ['status' => $status] : []) }}"
                        class="text-xs font-medium text-gray-500 hover:text-gray-700 transition">Clear search</a>
                @endif
            </form>

            <div class="flex flex-wrap items-center gap-2">
                @php
                    $tabs = ['active' => 'Active', 'on-hold' => 'On Hold', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'head-office' => 'Head Office'];
                @endphp
                <a href="{{ route('projects.index', array_filter(['search' => $search ?: null])) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ ! $status ? 'text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100' }}"
                    @if(! $status) style="background-color:#084c57;" @endif>
                    All Projects
                </a>
                @foreach($tabs as $val => $label)
                    <a href="{{ route('projects.index', array_filter(['status' => $val, 'search' => $search ?: null])) }}"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $status === $val ? 'text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100' }}"
                        @if($status === $val) style="background-color:#084c57;" @endif>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Cards or Table View --}}
            @hasanyrole('commercial-director|ceo')
                @php
                    $maxRequested = max(1, (int) $projects->max('requested_tickets_count'));
                @endphp
                <div class="p-6 bg-slate-50/60 dark:bg-slate-900/40">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @forelse ($projects as $project)
                            @php
                                $statusMeta = [
                                    'active' => ['dot' => 'bg-emerald-500', 'pill' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'],
                                    'on-hold' => ['dot' => 'bg-amber-400', 'pill' => 'bg-amber-50 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300'],
                                    'completed' => ['dot' => 'bg-[#00a8c6]', 'pill' => 'bg-cyan-50 text-[#084c57] dark:bg-cyan-950/50 dark:text-cyan-300'],
                                    'cancelled' => ['dot' => 'bg-rose-500', 'pill' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300'],
                                ][$project->status] ?? ['dot' => 'bg-slate-400', 'pill' => 'bg-slate-100 text-slate-700'];

                                $requested = (int) ($project->requested_tickets_count ?? 0);
                                $approved = (int) ($project->approved_tickets_count ?? 0);
                                $approvalRate = $requested > 0 ? (int) round(($approved / $requested) * 100) : 0;
                                $loadPercent = $requested > 0 ? max(8, (int) round(($requested / $maxRequested) * 100)) : 0;
                            @endphp
                            <a href="{{ route('projects.show', $project) }}"
                               class="group flex flex-col h-full bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all">
                                <div class="p-5 border-b border-slate-100 dark:border-slate-800">
                                    <div class="flex items-center justify-between gap-2 mb-2.5">
                                        <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $project->discipline ?? 'Project' }}
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $statusMeta['pill'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                                            {{ ucwords(str_replace('-', ' ', $project->status)) }}
                                        </span>
                                    </div>
                                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-100 group-hover:text-[#084c57] dark:group-hover:text-cyan-300 transition-colors line-clamp-1">
                                        {{ $project->name }}
                                    </h3>
                                    @if($project->project_code)
                                        <p class="text-xs font-mono text-slate-400 mt-0.5">{{ $project->project_code }}</p>
                                    @endif
                                </div>

                                {{-- Creative Ticket Load & Approval Ratio Meter --}}
                                <div class="p-5 space-y-4 flex-grow">
                                    <div>
                                        <div class="flex items-baseline justify-between text-xs mb-1.5">
                                            <span class="font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Ticket Load</span>
                                            <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">
                                                {{ $requested }} {{ \Illuminate\Support\Str::plural('request', $requested) }}
                                            </span>
                                        </div>
                                        <div class="h-2 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-300"
                                                 style="width: {{ $loadPercent }}%; background: linear-gradient(90deg, #084c57 0%, #00a8c6 100%);"></div>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="flex items-baseline justify-between text-xs mb-1.5">
                                            <span class="font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Approved</span>
                                            <span class="font-bold text-[#084c57] dark:text-cyan-300 tabular-nums">
                                                {{ $approved }} / {{ $requested }} <span class="text-slate-400 font-normal">({{ $approvalRate }}%)</span>
                                            </span>
                                        </div>
                                        <div class="h-2 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-300"
                                                 style="width: {{ $approvalRate }}%; background-color:#22c1d6;"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 flex items-center justify-between text-xs mt-auto">
                                    <div class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 min-w-0">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span class="truncate" title="{{ $project->location }}">{{ $project->location ?? 'N/A' }}</span>
                                    </div>
                                    <span class="font-semibold text-[#00a8c6] group-hover:text-[#084c57] dark:text-cyan-400 flex-shrink-0">
                                        View →
                                    </span>
                                </div>
                            </a>
                        @empty
                            <div class="col-span-full py-12 text-center text-slate-400 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700">
                                No projects yet. <a href="{{ route('projects.create') }}" class="text-[#00a8c6] hover:underline font-semibold">Create the first one →</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            @else
            {{-- Dynamic Admin Table + Optional Grid Switcher --}}
            <div x-data="{
                viewMode: localStorage.getItem('eec_projects_view') || 'table',
                setView(mode) {
                    this.viewMode = mode;
                    localStorage.setItem('eec_projects_view', mode);
                }
            }">
                @php
                    $maxRequested = max(1, (int) $projects->max('requested_tickets_count'));
                @endphp

                {{-- View Switcher Bar --}}
                <div class="px-6 py-2.5 border-b border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-between gap-3">
                    <span class="text-xs font-medium text-gray-400">
                        Showing {{ $projects->firstItem() ?? 0 }}–{{ $projects->lastItem() ?? 0 }} of {{ $projects->total() }} projects
                    </span>
                    <div class="inline-flex items-center p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700">
                        <button type="button" @click="setView('table')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold transition"
                            :class="viewMode === 'table' ? 'bg-white dark:bg-slate-700 text-gray-800 dark:text-slate-100 shadow-sm' : 'text-gray-500 dark:text-slate-400 hover:text-gray-700'">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            Table
                        </button>
                        <button type="button" @click="setView('grid')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold transition"
                            :class="viewMode === 'grid' ? 'bg-white dark:bg-slate-700 text-gray-800 dark:text-slate-100 shadow-sm' : 'text-gray-500 dark:text-slate-400 hover:text-gray-700'">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            Cards
                        </button>
                    </div>
                </div>

                {{-- Table Mode --}}
                <div x-show="viewMode === 'table'" class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800/70 text-left text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-100 dark:border-slate-800">
                                <th class="px-5 py-3.5">Project</th>
                                <th class="px-5 py-3.5">Location</th>
                                <th class="px-5 py-3.5">Manager</th>
                                <th class="px-5 py-3.5">Ticket Activity</th>
                                <th class="px-5 py-3.5">Timeline</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                            @forelse ($projects as $project)
                                @php
                                    $statusMeta = [
                                        'active' => ['dot' => 'bg-emerald-500', 'pill' => 'bg-emerald-50 text-emerald-700 border-emerald-200/70 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'],
                                        'on-hold' => ['dot' => 'bg-amber-400', 'pill' => 'bg-amber-50 text-amber-800 border-amber-200/70 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'],
                                        'completed' => ['dot' => 'bg-[#00a8c6]', 'pill' => 'bg-cyan-50 text-[#084c57] border-cyan-200/70 dark:bg-cyan-950/40 dark:text-cyan-300 dark:border-cyan-800/60'],
                                        'cancelled' => ['dot' => 'bg-rose-500', 'pill' => 'bg-rose-50 text-rose-700 border-rose-200/70 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'],
                                    ][$project->status] ?? ['dot' => 'bg-slate-400', 'pill' => 'bg-slate-100 text-slate-700 border-slate-200'];

                                    $disciplineColor = [
                                        'Infrastructure' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300',
                                        'Water' => 'bg-cyan-50 text-cyan-700 dark:bg-cyan-950/50 dark:text-cyan-300',
                                        'Building' => 'bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300',
                                        'Head-Office' => 'bg-purple-50 text-purple-700 dark:bg-purple-950/50 dark:text-purple-300',
                                    ];

                                    $requested = (int) ($project->requested_tickets_count ?? 0);
                                    $approved = (int) ($project->approved_tickets_count ?? 0);
                                    $approvalRate = $requested > 0 ? (int) round(($approved / $requested) * 100) : 0;
                                    $managerName = optional($project->manager)->name;
                                    $managerInitials = $managerName
                                        ? collect(explode(' ', trim($managerName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('')
                                        : null;
                                @endphp
                                <tr class="group hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition">
                                    <td class="px-5 py-4">
                                        <div class="flex items-start gap-2.5">
                                            <div class="min-w-0">
                                                <a href="{{ route('projects.show', $project) }}"
                                                    class="font-bold text-gray-800 dark:text-slate-100 hover:text-[#00a8c6] dark:hover:text-cyan-300 transition block">
                                                    {{ $project->name }}
                                                </a>
                                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                                    @if($project->project_code)
                                                        <span class="text-[11px] font-mono text-gray-400">{{ $project->project_code }}</span>
                                                    @endif
                                                    @if($project->discipline)
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $disciplineColor[$project->discipline] ?? 'bg-gray-100 text-gray-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                                            {{ $project->discipline }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-gray-700 dark:text-slate-200 font-medium">{{ $project->location ?? '—' }}</p>
                                        @if($project->region)
                                            <p class="text-xs text-gray-400 mt-0.5">{{ $project->region }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($managerName)
                                            <div class="flex items-center gap-2">
                                                <span class="w-7 h-7 rounded-full bg-cyan-50 dark:bg-cyan-950 text-[#084c57] dark:text-cyan-300 text-[11px] font-bold flex items-center justify-center flex-shrink-0">
                                                    {{ $managerInitials }}
                                                </span>
                                                <span class="text-gray-700 dark:text-slate-200 font-medium truncate max-w-[140px]">{{ $managerName }}</span>
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400 italic">Commercial Dir.</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 min-w-[160px]">
                                        <div class="flex items-center justify-between text-xs mb-1">
                                            <span class="font-semibold text-gray-700 dark:text-slate-200 tabular-nums">{{ $requested }} {{ \Illuminate\Support\Str::plural('ticket', $requested) }}</span>
                                            <span class="text-[11px] text-gray-400 tabular-nums">{{ $approvalRate }}% appr.</span>
                                        </div>
                                        <div class="h-1.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-300"
                                                style="width: {{ $requested > 0 ? max(8, $approvalRate) : 0 }}%; background: linear-gradient(90deg, #084c57 0%, #22c1d6 100%);"></div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-gray-500 dark:text-slate-400 text-xs whitespace-nowrap tabular-nums">
                                        @if($project->start_date)
                                            <div class="font-medium text-gray-700 dark:text-slate-300">{{ $project->start_date->format('M d, Y') }}</div>
                                            <div class="text-gray-400 mt-0.5">→ {{ $project->end_date?->format('M d, Y') ?? 'Ongoing' }}</div>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusMeta['pill'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                                            {{ ucwords(str_replace('-', ' ', $project->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('projects.show', $project) }}"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-[#084c57] dark:text-cyan-300 bg-cyan-50/70 dark:bg-cyan-950/40 hover:bg-cyan-100 dark:hover:bg-cyan-900/50 transition">
                                                View
                                            </a>
                                            <a href="{{ route('projects.edit', $project) }}"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-gray-600 dark:text-slate-300 bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-700 transition">
                                                Edit
                                            </a>
                                            <form action="{{ route('projects.destroy', $project) }}" method="POST" class="inline"
                                                data-confirm-form
                                                data-confirm-title="Delete project"
                                                data-confirm-message="Are you sure you want to delete {{ $project->name }}? All linked records and memberships will be removed."
                                                data-confirm-label="Delete">
                                                @csrf @method('DELETE')
                                                <button class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/40 hover:bg-red-100 dark:hover:bg-red-900/50 transition">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                                        <p class="text-sm font-semibold text-gray-600 dark:text-slate-300">No projects yet</p>
                                        <a href="{{ route('projects.create') }}" class="text-xs text-[#00a8c6] hover:underline font-semibold mt-1 inline-block">Create the first one →</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Cards Mode --}}
                <div x-show="viewMode === 'grid'" x-cloak class="p-6 bg-slate-50/60 dark:bg-slate-900/40">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        @forelse ($projects as $project)
                            @php
                                $requested = (int) ($project->requested_tickets_count ?? 0);
                                $approved = (int) ($project->approved_tickets_count ?? 0);
                                $approvalRate = $requested > 0 ? (int) round(($approved / $requested) * 100) : 0;
                                $loadPercent = $requested > 0 ? max(8, (int) round(($requested / $maxRequested) * 100)) : 0;
                            @endphp
                            <div class="flex flex-col bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden hover:border-[#00a8c6] transition">
                                <div class="p-5 border-b border-slate-100 dark:border-slate-800">
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $project->discipline ?? 'Project' }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-gray-500 dark:text-slate-400 capitalize">
                                            {{ str_replace('-', ' ', $project->status) }}
                                        </span>
                                    </div>
                                    <a href="{{ route('projects.show', $project) }}" class="text-base font-bold text-slate-800 dark:text-slate-100 hover:text-[#00a8c6] line-clamp-1">
                                        {{ $project->name }}
                                    </a>
                                    @if($project->project_code)
                                        <p class="text-xs font-mono text-slate-400 mt-0.5">{{ $project->project_code }}</p>
                                    @endif
                                </div>
                                <div class="p-5 space-y-3 flex-grow text-xs">
                                    <div class="flex justify-between text-slate-500 dark:text-slate-400">
                                        <span>Ticket Load</span>
                                        <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $requested }} ({{ $approvalRate }}% approved)</span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                        <div class="h-full rounded-full" style="width: {{ $loadPercent }}%; background: linear-gradient(90deg, #084c57 0%, #22c1d6 100%);"></div>
                                    </div>
                                    <p class="text-slate-500 dark:text-slate-400 pt-1">Manager: <strong class="text-slate-700 dark:text-slate-200">{{ optional($project->manager)->name ?? 'Commercial Dir.' }}</strong></p>
                                </div>
                                <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 flex items-center justify-between text-xs">
                                    <span class="text-slate-400 truncate">{{ $project->location ?? 'N/A' }}</span>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('projects.show', $project) }}" class="font-semibold text-[#00a8c6] hover:underline">View</a>
                                        <a href="{{ route('projects.edit', $project) }}" class="font-semibold text-slate-500 hover:underline">Edit</a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full py-12 text-center text-slate-400">No projects yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            @endhasanyrole

            @if($projects->hasPages())
                <div class="px-6 py-4 border-t border-gray-100">
                    {{ $projects->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>