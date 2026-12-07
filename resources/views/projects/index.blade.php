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
            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <th class="px-6 py-3">Code / Name</th>
                            <th class="px-6 py-3">Discipline</th>
                            <th class="px-6 py-3">Location / Region</th>
                            <th class="px-6 py-3">Manager</th>
                            <th class="px-6 py-3">Period</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($projects as $project)
                            @php
                                $statusMap = [
                                    'active' => 'bg-green-100 text-green-700',
                                    'on-hold' => 'bg-yellow-100 text-yellow-700',
                                    'completed' => 'bg-blue-100 text-blue-700',
                                    'cancelled' => 'bg-red-100 text-red-700',
                                ];
                                $disciplineColor = [
                                    'Infrastructure' => 'bg-indigo-100 text-indigo-700',
                                    'Water' => 'bg-cyan-100 text-cyan-700',
                                    'Building' => 'bg-orange-100 text-orange-700',
                                    'Head-Office' => 'bg-purple-100 text-purple-700',
                                ];
                            @endphp
                            <tr class="hover:bg-indigo-50/30 transition">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-gray-800">{{ $project->name }}</p>
                                    @if($project->project_code)
                                        <p class="text-xs text-gray-400 mt-0.5">{{ $project->project_code }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($project->discipline)
                                        <span
                                            class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $disciplineColor[$project->discipline] ?? 'bg-gray-100 text-gray-600' }}">
                                            {{ $project->discipline }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-gray-700">{{ $project->location ?? '—' }}</p>
                                    @if($project->region)
                                        <p class="text-xs text-gray-400">{{ $project->region }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600">
                                    {{ optional($project->manager)->name ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-gray-500 text-xs">
                                    @if($project->start_date)
                                        {{ $project->start_date->format('M d, Y') }}<br>
                                        <span class="text-gray-400">→
                                            {{ $project->end_date?->format('M d, Y') ?? 'Ongoing' }}</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusMap[$project->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ ucwords(str_replace('-', ' ', $project->status)) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-3">
                                    <a href="{{ route('projects.show', $project) }}"
                                        class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">View</a>
                                    <a href="{{ route('projects.edit', $project) }}"
                                        class="text-xs font-semibold text-gray-500 hover:text-gray-700">Edit</a>
                                    <form action="{{ route('projects.destroy', $project) }}" method="POST" class="inline"
                                        data-confirm-form
                                        data-confirm-title="Delete project"
                                        data-confirm-message="Are you sure you want to delete {{ $project->name }}? All linked records and memberships will be removed."
                                        data-confirm-label="Delete">
                                        @csrf @method('DELETE')
                                        <button
                                            class="text-xs font-semibold text-red-500 hover:text-red-700">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                                    <p class="text-3xl mb-2">📂</p>
                                    No projects yet. <a href="{{ route('projects.create') }}"
                                        class="text-indigo-600 hover:underline">Create the first one →</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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