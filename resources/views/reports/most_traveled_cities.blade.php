<x-app-layout>
    <x-slot name="pageTitle">Most Requested Cities</x-slot>

    <div class="mx-auto max-w-6xl space-y-6">

        @include('reports._nav')

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-slate-100">Most Requested Cities</h2>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Top destinations and origins ranked by ticket volume.</p>
            </div>
            @include('reports._export', ['route' => 'reports.export.most-traveled-cities', 'filters' => $filters])
        </div>

        {{-- Summary --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Requests in scope</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-800 dark:text-slate-100 tabular-nums">{{ $totalRequests }}</p>
            </div>
            <div class="rounded-2xl border border-cyan-200/70 bg-cyan-50/70 dark:bg-cyan-950/30 dark:border-cyan-900/60 p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#084c57] dark:text-cyan-400">Cities ranked</p>
                <p class="mt-2 text-3xl font-extrabold text-[#053841] dark:text-cyan-300 tabular-nums">{{ $cityStats->count() }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-200/70 bg-emerald-50/70 dark:bg-emerald-950/30 dark:border-emerald-900/60 p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Top city</p>
                @if($topCity)
                    <p class="mt-2 text-xl font-extrabold text-emerald-800 dark:text-emerald-300">{{ $topCity->city }}</p>
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-0.5">{{ $topCity->request_count }} request{{ $topCity->request_count === 1 ? '' : 's' }}</p>
                @else
                    <p class="mt-2 text-xl font-extrabold text-emerald-800 dark:text-emerald-300">—</p>
                @endif
            </div>
        </div>

        {{-- City field tabs --}}
        <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700">
            @foreach([
                'destination' => 'Destinations',
                'origin' => 'Origins',
                'all' => 'All Cities',
            ] as $value => $label)
                <a href="{{ route('reports.most-traveled-cities', array_merge($filters, ['city_field' => $value])) }}"
                    class="px-4 py-1.5 rounded-lg text-xs font-semibold transition {{ $cityField === $value ? 'text-white shadow-sm' : 'text-gray-600 dark:text-slate-300 hover:text-gray-900 dark:hover:text-white' }}"
                    @if($cityField === $value) style="background-color:#084c57;" @endif>
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Filters --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 p-6">
            <h2 class="text-base font-bold text-gray-700 dark:text-slate-100 mb-4">Filter Data</h2>
            <form action="{{ route('reports.most-traveled-cities') }}" method="GET"
                class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

                <input type="hidden" name="city_field" value="{{ $cityField }}">

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Project</label>
                    <select name="project_id"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-300 outline-none transition">
                        <option value="">All Projects</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}" {{ ($filters['project_id'] ?? '') == $project->id ? 'selected' : '' }}>
                                {{ $project->name }}{{ $project->isHeadOffice() ? ' (Head Office)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Status</label>
                    <select name="status"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-300 outline-none transition">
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
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">From</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-indigo-300 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">To</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-indigo-300 outline-none transition">
                </div>

                <div class="flex items-end">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="head_office_only" value="1"
                            {{ !empty($filters['head_office_only']) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                        <span class="text-sm font-medium text-gray-700 dark:text-slate-200">Head Office projects only</span>
                    </label>
                </div>

                <div class="sm:col-span-2 xl:col-span-4 flex justify-end gap-3 pt-1">
                    <a href="{{ route('reports.most-traveled-cities', ['city_field' => $cityField]) }}"
                        class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-sm font-medium text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition">
                        Clear
                    </a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-white text-sm font-semibold transition hover:opacity-95"
                        style="background: linear-gradient(135deg,#053841,#00a8c6);">
                        Apply Filters
                    </button>
                </div>
            </form>
        </div>

        {{-- #1 City Spotlight & Why It's Requested --}}
        @if($topCity && !empty($topCityInsights))
            <div class="rounded-2xl border border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
                <div class="px-6 py-4 text-white flex flex-wrap items-center justify-between gap-3"
                    style="background: linear-gradient(135deg, #053841 0%, #084c57 58%, #00a8c6 100%);">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-cyan-200">#1 Most Requested City</p>
                        <h3 class="text-xl font-extrabold mt-0.5">{{ $topCity->city }}
                            @if($topCity->region)
                                <span class="text-xs font-medium text-cyan-200 ml-1.5">({{ $topCity->region }})</span>
                            @endif
                        </h3>
                    </div>
                    <div class="flex items-center gap-3 text-xs">
                        <span class="px-3 py-1 rounded-full bg-white/15 font-bold">{{ $topCity->request_count }} requests ({{ $topCityInsights['share_percent'] }}%)</span>
                        <span class="px-3 py-1 rounded-full bg-white/15 font-bold">{{ $topCity->passenger_count }} passengers</span>
                    </div>
                </div>

                <div class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                    <div class="lg:col-span-5 space-y-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">Primary Reasons / Purposes</p>
                            <div class="space-y-2">
                                @forelse($topCityInsights['top_purposes'] as $purpose => $cnt)
                                    <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 dark:bg-slate-800/60 px-3.5 py-2 text-xs">
                                        <span class="font-medium text-gray-700 dark:text-slate-200 truncate">{{ $purpose }}</span>
                                        <span class="font-bold text-[#084c57] dark:text-cyan-300 tabular-nums">{{ $cnt }}</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400">No purpose details recorded.</p>
                                @endforelse
                            </div>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">Top Requesting Projects</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($topCityInsights['top_projects'] as $projName => $cnt)
                                    <span class="px-2.5 py-1 rounded-lg bg-cyan-50 dark:bg-cyan-950/50 text-[#084c57] dark:text-cyan-300 text-xs font-semibold">
                                        {{ $projName }} ({{ $cnt }})
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-7">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">6-Month Demand Trend for {{ $topCity->city }}</p>
                        <div style="height: 185px;">
                            <canvas id="topCityTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Chart --}}
        @if($cityStats->isNotEmpty())
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
                <h2 class="text-base font-bold text-gray-800 dark:text-slate-100 mb-1">
                    Top {{ min(10, $cityStats->count()) }} Cities
                    @if($cityField === 'destination')
                        (by destination)
                    @elseif($cityField === 'origin')
                        (by origin)
                    @else
                        (origin + destination combined)
                    @endif
                </h2>
                <p class="text-xs text-gray-500 dark:text-slate-400 mb-4">Number of travel requests selecting each city</p>
                <div style="height: 300px;">
                    <canvas id="cityChart"></canvas>
                </div>
            </div>
        @endif

        {{-- Rankings table --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between">
                <h2 class="text-base font-bold text-gray-700 dark:text-slate-100">City Rankings</h2>
                <span class="text-xs bg-purple-100 dark:bg-purple-950 text-purple-700 dark:text-purple-300 px-2.5 py-1 rounded-full font-semibold">
                    {{ $cityStats->count() }} cities
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-slate-800 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <th class="px-6 py-3 w-16">Rank</th>
                            <th class="px-6 py-3">City</th>
                            <th class="px-6 py-3">Region</th>
                            <th class="px-6 py-3 text-right">Requests</th>
                            <th class="px-6 py-3 text-right">Passengers</th>
                            <th class="px-6 py-3">Share</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-slate-800">
                        @php $maxCount = $cityStats->max('request_count') ?: 1; @endphp
                        @forelse ($cityStats as $row)
                            <tr class="hover:bg-indigo-50/30 dark:hover:bg-slate-800/50 transition">
                                <td class="px-6 py-4">
                                    @if($row->rank <= 3)
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold
                                            {{ $row->rank === 1 ? 'bg-yellow-100 text-yellow-800' : ($row->rank === 2 ? 'bg-gray-200 text-gray-700' : 'bg-amber-100 text-amber-800') }}">
                                            {{ $row->rank }}
                                        </span>
                                    @else
                                        <span class="text-gray-400 font-semibold">{{ $row->rank }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-semibold text-gray-800 dark:text-slate-100">{{ $row->city }}</td>
                                <td class="px-6 py-4 text-gray-500 dark:text-slate-400">{{ $row->region ?? '—' }}</td>
                                <td class="px-6 py-4 text-right font-bold text-[#084c57] dark:text-cyan-300 tabular-nums">{{ $row->request_count }}</td>
                                <td class="px-6 py-4 text-right text-gray-600 dark:text-slate-300 tabular-nums">{{ $row->passenger_count }}</td>
                                <td class="px-6 py-4 min-w-[140px]">
                                    @php $pct = round(($row->request_count / $maxCount) * 100); @endphp
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-2 rounded-full bg-gray-100 dark:bg-slate-800 overflow-hidden">
                                            <div class="h-full rounded-full" style="width: {{ $pct }}%; background: linear-gradient(90deg,#084c57,#00a8c6);"></div>
                                        </div>
                                        <span class="text-xs text-gray-400 w-8 text-right tabular-nums">{{ $pct }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                    No travel requests match the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($cityStats->isNotEmpty())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const isDark = document.documentElement.classList.contains('dark');
                const textColor = isDark ? '#cbd5e1' : '#6b7280';
                const gridColor = isDark ? '#1f2937' : '#f1f5f9';
                const ctx = document.getElementById('cityChart');

                const trendCtx = document.getElementById('topCityTrendChart');
                if (trendCtx) {
                    new Chart(trendCtx.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: {!! json_encode($topCityInsights['monthly_labels'] ?? []) !!},
                            datasets: [{
                                label: 'Requests',
                                data: {!! json_encode($topCityInsights['monthly_counts'] ?? []) !!},
                                borderColor: '#00a8c6',
                                backgroundColor: 'rgba(0, 168, 198, 0.14)',
                                fill: true,
                                tension: 0.35,
                                pointBackgroundColor: '#084c57',
                                pointRadius: 4,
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

                if (ctx) {
                    new Chart(ctx.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: {!! json_encode($chartData['labels']) !!},
                            datasets: [{
                                label: 'Requests',
                                data: {!! json_encode($chartData['data']) !!},
                                backgroundColor: '#00a8c6',
                                borderRadius: 8,
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    ticks: { stepSize: 1, color: textColor },
                                    grid: { color: gridColor },
                                },
                                y: {
                                    ticks: { color: textColor },
                                    grid: { display: false },
                                }
                            }
                        }
                    });
                }
            });
        </script>
    @endif
</x-app-layout>
