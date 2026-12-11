<x-app-layout>
    <x-slot name="pageTitle">Most Requested Projects</x-slot>

    <div class="mx-auto max-w-6xl space-y-6">

        @include('reports._nav')

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-slate-100">Most Requested Projects</h2>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Project travel demand, peak periods, and approval performance.</p>
            </div>
            @include('reports._export', ['route' => 'reports.export.most-requested-projects', 'filters' => $filters])
        </div>

        {{-- Summary KPI Strip --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Requests in Scope</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800 dark:text-slate-100 tabular-nums">{{ $totalRequests }}</p>
            </div>
            <div class="rounded-2xl border border-cyan-200/70 bg-cyan-50/70 dark:bg-cyan-950/30 dark:border-cyan-900/60 p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#084c57] dark:text-cyan-400">Projects Ranked</p>
                <p class="mt-2 text-3xl font-extrabold text-[#053841] dark:text-cyan-300 tabular-nums">{{ $projectStats->count() }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-200/70 bg-emerald-50/70 dark:bg-emerald-950/30 dark:border-emerald-900/60 p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">#1 Top Project</p>
                @if($topProject)
                    <p class="mt-2 text-lg font-extrabold text-emerald-800 dark:text-emerald-300 truncate">{{ $topProject->project_name }}</p>
                    <p class="text-xs text-emerald-700 dark:text-emerald-400 mt-0.5">
                        {{ $topProject->request_count }} {{ \Illuminate\Support\Str::plural('request', $topProject->request_count) }}
                        @if($topProject->project_code) · <span class="font-mono">{{ $topProject->project_code }}</span>@endif
                    </p>
                @else
                    <p class="mt-2 text-xl font-extrabold text-emerald-800 dark:text-emerald-300">—</p>
                @endif
            </div>
        </div>

        {{-- #1 Project Deep-Dive Analytics --}}
        @if($topProject && !empty($topProjectInsights))
            <div class="rounded-2xl border border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
                <div class="px-6 py-5 text-white flex flex-wrap items-center justify-between gap-4"
                    style="background: linear-gradient(135deg, #053841 0%, #084c57 58%, #00a8c6 100%);">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-amber-400 text-slate-950">Top Demand</span>
                            @if($topProject->project_code)
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-mono bg-white/15 text-cyan-100">{{ $topProject->project_code }}</span>
                            @endif
                        </div>
                        <h3 class="text-xl font-extrabold mt-1.5">{{ $topProject->project_name }}</h3>
                        <p class="text-xs text-cyan-100/90 mt-0.5">
                            Accounts for <strong>{{ $topProjectInsights['share_percent'] }}%</strong> of all travel requests in scope
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="px-3 py-1.5 rounded-xl bg-white/15 font-bold">{{ $topProjectInsights['approval_rate'] }}% Approved</span>
                        <span class="px-3 py-1.5 rounded-xl bg-white/15 font-bold">{{ $topProject->passenger_count }} Passengers</span>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    {{-- Peak & Split Metrics --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/70 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Peak Month</p>
                            <p class="text-base font-extrabold text-gray-800 dark:text-slate-100 mt-1">{{ $topProjectInsights['peak_month_label'] }}</p>
                            <p class="text-xs text-[#00a8c6] font-semibold mt-0.5">{{ $topProjectInsights['peak_month_count'] }} requests</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/70 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Peak Travel Date</p>
                            <p class="text-base font-extrabold text-gray-800 dark:text-slate-100 mt-1">{{ $topProjectInsights['peak_date_label'] }}</p>
                            <p class="text-xs text-[#00a8c6] font-semibold mt-0.5">{{ $topProjectInsights['peak_date_count'] }} departures</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/70 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Flight Split</p>
                            <p class="text-base font-extrabold text-gray-800 dark:text-slate-100 mt-1 tabular-nums">
                                {{ $topProjectInsights['national_count'] }} Nat / {{ $topProjectInsights['international_count'] }} Intl
                            </p>
                            <p class="text-xs text-gray-400 mt-0.5">Flight scope</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/70 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">On Behalf</p>
                            <p class="text-base font-extrabold text-amber-700 dark:text-amber-300 mt-1 tabular-nums">{{ $topProjectInsights['on_behalf_count'] }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">Delegated tickets</p>
                        </div>
                    </div>

                    {{-- Monthly Peak Timeline + Top Destinations / Purposes --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-7">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">Monthly Request Timeline — {{ $topProject->project_name }}</p>
                            <div style="height: 220px;">
                                <canvas id="topProjectTrendChart"></canvas>
                            </div>
                        </div>

                        <div class="lg:col-span-5 space-y-4">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">Top Destinations for Project</p>
                                <div class="space-y-2">
                                    @forelse($topProjectInsights['top_destinations'] as $dest => $cnt)
                                        <div class="flex items-center justify-between rounded-xl bg-slate-50 dark:bg-slate-800/60 px-3.5 py-2 text-xs">
                                            <span class="font-semibold text-gray-700 dark:text-slate-200">{{ $dest }}</span>
                                            <span class="font-bold text-[#084c57] dark:text-cyan-300 tabular-nums">{{ $cnt }} trips</span>
                                        </div>
                                    @empty
                                        <p class="text-xs text-gray-400">No destinations recorded.</p>
                                    @endforelse
                                </div>
                            </div>

                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">Top Reasons</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($topProjectInsights['top_purposes'] as $purpose => $cnt)
                                        <span class="px-2.5 py-1 rounded-lg bg-cyan-50 dark:bg-cyan-950/50 text-[#084c57] dark:text-cyan-300 text-xs font-medium">
                                            {{ \Illuminate\Support\Str::limit($purpose, 34) }} ({{ $cnt }})
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Filters --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100 mb-4">Filter Data</h3>
            <form action="{{ route('reports.most-requested-projects') }}" method="GET"
                class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Project</label>
                    <select name="project_id" class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm">
                        <option value="">All Projects</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}" {{ ($filters['project_id'] ?? '') == $project->id ? 'selected' : '' }}>
                                {{ $project->name }}{{ $project->isHeadOffice() ? ' (Head Office)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">Status</label>
                    <select name="status" class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm">
                        <option value="">All Statuses</option>
                        @foreach([
                            'pending_pm' => 'Pending PM',
                            'pending_commercial' => 'Pending Commercial',
                            'pending_ceo' => 'Pending CEO',
                            'approved' => 'Approved',
                            'rejected' => 'Rejected',
                        ] as $val => $label)
                            <option value="{{ $val }}" {{ ($filters['status'] ?? '') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">From</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase mb-1.5">To</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div class="flex items-end">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="head_office_only" value="1"
                            {{ !empty($filters['head_office_only']) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-[#00a8c6] focus:ring-cyan-400">
                        <span class="text-sm font-medium text-gray-700 dark:text-slate-200">Head Office projects only</span>
                    </label>
                </div>

                <div class="sm:col-span-2 xl:col-span-3 flex justify-end gap-2.5">
                    <a href="{{ route('reports.most-requested-projects') }}"
                        class="px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-sm font-semibold text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                        Clear
                    </a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-white text-sm font-semibold transition hover:opacity-95"
                        style="background: linear-gradient(135deg,#053841,#00a8c6);">
                        Apply Filters
                    </button>
                </div>
            </form>
        </div>

        {{-- Top 10 Projects Chart --}}
        @if($projectStats->isNotEmpty())
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
                <h3 class="text-base font-bold text-gray-800 dark:text-slate-100 mb-4">Top {{ min(10, $projectStats->count()) }} Projects by Request Volume</h3>
                <div style="height: 300px;">
                    <canvas id="projectChart"></canvas>
                </div>
            </div>
        @endif

        {{-- Rankings Table --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between">
                <h3 class="text-base font-bold text-gray-800 dark:text-slate-100">Project Rankings</h3>
                <span class="text-xs bg-cyan-50 dark:bg-cyan-950 text-[#084c57] dark:text-cyan-300 px-3 py-1 rounded-full font-semibold">
                    {{ $projectStats->count() }} projects
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 text-left text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-100 dark:border-slate-800">
                            <th class="px-5 py-3.5 w-16">Rank</th>
                            <th class="px-5 py-3.5">Project</th>
                            <th class="px-5 py-3.5">Region</th>
                            <th class="px-5 py-3.5 text-right">Requests</th>
                            <th class="px-5 py-3.5 text-right">Approved</th>
                            <th class="px-5 py-3.5 text-right">Pending</th>
                            <th class="px-5 py-3.5 text-right">Rejected</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                        @forelse ($projectStats as $row)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition">
                                <td class="px-5 py-4 font-bold text-gray-400 tabular-nums">{{ $row->rank }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-semibold text-gray-800 dark:text-slate-100">{{ $row->project_name }}</span>
                                        @if($row->is_head_office)
                                            <span class="rounded-full bg-purple-100 text-purple-700 px-2 py-0.5 text-[10px] font-bold uppercase">HO</span>
                                        @endif
                                    </div>
                                    @if($row->project_code)
                                        <span class="text-[11px] font-mono text-gray-400">{{ $row->project_code }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-gray-500 dark:text-slate-400">{{ $row->region ?? '—' }}</td>
                                <td class="px-5 py-4 text-right font-bold text-[#084c57] dark:text-cyan-300 tabular-nums">{{ $row->request_count }}</td>
                                <td class="px-5 py-4 text-right text-emerald-600 dark:text-emerald-400 font-semibold tabular-nums">{{ $row->approved_count }}</td>
                                <td class="px-5 py-4 text-right text-amber-600 dark:text-amber-400 font-semibold tabular-nums">{{ $row->pending_count }}</td>
                                <td class="px-5 py-4 text-right text-rose-600 dark:text-rose-400 font-semibold tabular-nums">{{ $row->rejected_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                                    No travel requests match the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#cbd5e1' : '#64748b';
            const gridColor = isDark ? '#1e293b' : '#f1f5f9';

            const topTrendCtx = document.getElementById('topProjectTrendChart');
            if (topTrendCtx) {
                new Chart(topTrendCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($topProjectInsights['monthly_labels'] ?? []) !!},
                        datasets: [{
                            label: 'Requests',
                            data: {!! json_encode($topProjectInsights['monthly_counts'] ?? []) !!},
                            backgroundColor: '#00a8c6',
                            borderRadius: 6,
                            maxBarThickness: 32,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1, color: textColor }, grid: { color: gridColor } },
                            x: { ticks: { color: textColor }, grid: { display: false } }
                        }
                    }
                });
            }

            const projCtx = document.getElementById('projectChart');
            if (projCtx) {
                new Chart(projCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($chartData['labels']) !!},
                        datasets: [{
                            label: 'Requests',
                            data: {!! json_encode($chartData['data']) !!},
                            backgroundColor: '#084c57',
                            borderRadius: 8,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { beginAtZero: true, ticks: { stepSize: 1, color: textColor }, grid: { color: gridColor } },
                            y: { ticks: { color: textColor }, grid: { display: false } }
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>
