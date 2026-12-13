<x-app-layout>
    <x-slot name="pageTitle">Reports</x-slot>

    <div class="mx-auto max-w-6xl space-y-6">

        @include('reports._nav')

        {{-- Header & Export --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-slate-100">Travel Requests Report</h2>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Filter, analyze, and export travel request activity across projects.</p>
            </div>
            @include('reports._export', ['route' => 'reports.export.travel-requests', 'filters' => $filters])
        </div>

        {{-- Summary KPI Strip --}}
        <div class="grid gap-3 grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-2xl border border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total</p>
                <p class="mt-1.5 text-2xl font-extrabold text-gray-800 dark:text-slate-100 tabular-nums">{{ $stats['total'] }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-200/70 dark:border-emerald-900/60 bg-emerald-50/70 dark:bg-emerald-950/30 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Approved</p>
                <p class="mt-1.5 text-2xl font-extrabold text-emerald-800 dark:text-emerald-300 tabular-nums">{{ $stats['approved'] }}</p>
            </div>
            <div class="rounded-2xl border border-rose-200/70 dark:border-rose-900/60 bg-rose-50/70 dark:bg-rose-950/30 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-400">Rejected</p>
                <p class="mt-1.5 text-2xl font-extrabold text-rose-800 dark:text-rose-300 tabular-nums">{{ $stats['rejected'] }}</p>
            </div>
            <div class="rounded-2xl border border-amber-200/70 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/30 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Pending PM</p>
                <p class="mt-1.5 text-2xl font-extrabold text-amber-800 dark:text-amber-300 tabular-nums">{{ $stats['pending_pm'] }}</p>
            </div>
            <div class="rounded-2xl border border-purple-200/70 dark:border-purple-900/60 bg-purple-50/70 dark:bg-purple-950/30 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700 dark:text-purple-400">Pending Comm.</p>
                <p class="mt-1.5 text-2xl font-extrabold text-purple-800 dark:text-purple-300 tabular-nums">{{ $stats['pending_commercial'] }}</p>
            </div>
            <div class="rounded-2xl border border-cyan-200/70 dark:border-cyan-900/60 bg-cyan-50/70 dark:bg-cyan-950/30 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#084c57] dark:text-cyan-400">Pending CEO</p>
                <p class="mt-1.5 text-2xl font-extrabold text-[#053841] dark:text-cyan-300 tabular-nums">{{ $stats['pending_ceo'] }}</p>
            </div>
        </div>

        {{-- Quick Filters + Filter Form --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
            <div class="px-6 py-3.5 border-b border-gray-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/50 flex flex-wrap items-center gap-2">
                <a href="{{ route('reports.index') }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ empty($filters['head_office_only']) && empty($filters['status']) ? 'text-white shadow-sm' : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-slate-300 border border-gray-200 dark:border-slate-700 hover:bg-gray-50' }}"
                    @if(empty($filters['head_office_only']) && empty($filters['status'])) style="background-color:#084c57;" @endif>
                    All Projects
                </a>
                <a href="{{ route('reports.index', ['head_office_only' => 1]) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ !empty($filters['head_office_only']) ? 'bg-purple-600 text-white shadow-sm' : 'bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 border border-purple-200/70 dark:border-purple-800/60 hover:bg-purple-100' }}">
                    Head Office Only
                </a>
                <a href="{{ route('reports.index', ['status' => 'approved']) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ ($filters['status'] ?? '') === 'approved' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800/60 hover:bg-emerald-100' }}">
                    Approved
                </a>
                <a href="{{ route('reports.index', ['status' => 'rejected']) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ ($filters['status'] ?? '') === 'rejected' ? 'bg-rose-600 text-white shadow-sm' : 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200/70 dark:border-rose-800/60 hover:bg-rose-100' }}">
                    Rejected
                </a>
                <a href="{{ route('reports.index', ['status' => 'pending_commercial']) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ ($filters['status'] ?? '') === 'pending_commercial' ? 'bg-amber-500 text-white shadow-sm' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200/70 dark:border-amber-800/60 hover:bg-amber-100' }}">
                    Pending Commercial
                </a>
            </div>

            <form action="{{ route('reports.index') }}" method="GET" class="p-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Project</label>
                    <select name="project_id" class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 outline-none">
                        <option value="">All Projects</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}" {{ ($filters['project_id'] ?? '') == $project->id ? 'selected' : '' }}>
                                {{ $project->name }}{{ $project->isHeadOffice() ? ' (Head Office)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Status</label>
                    <select name="status" class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 outline-none">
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
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Destination</label>
                    <input type="text" name="destination" value="{{ $filters['destination'] ?? '' }}"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 outline-none"
                        placeholder="Country / City">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Purpose</label>
                    <input type="text" name="purpose" value="{{ $filters['purpose'] ?? '' }}"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 outline-none"
                        placeholder="Reason for travel">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">From</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">To</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}"
                        class="w-full border border-gray-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-cyan-400 outline-none">
                </div>

                <div class="flex items-end">
                    <label class="flex items-center gap-2 cursor-pointer pb-2">
                        <input type="checkbox" name="head_office_only" value="1"
                            {{ !empty($filters['head_office_only']) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-[#00a8c6] focus:ring-cyan-400">
                        <span class="text-sm font-medium text-gray-700 dark:text-slate-200">Head Office only</span>
                    </label>
                </div>

                <div class="flex items-end justify-end gap-2">
                    <a href="{{ route('reports.index') }}"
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

        {{-- Charts --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
                <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100 mb-4">Requests per Project</h3>
                <div style="height: 260px;">
                    <canvas id="reportChart"></canvas>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
                <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100 mb-4">Status Breakdown</h3>
                <div style="height: 260px;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Detailed Results Table --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between">
                <h3 class="text-base font-bold text-gray-800 dark:text-slate-100">Detailed Results</h3>
                <span class="text-xs bg-cyan-50 dark:bg-cyan-950 text-[#084c57] dark:text-cyan-300 px-3 py-1 rounded-full font-semibold tabular-nums">
                    {{ $travelRequests->total() }} records
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 text-left text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-100 dark:border-slate-800">
                            <th class="px-5 py-3.5">#</th>
                            <th class="px-5 py-3.5">Traveler</th>
                            <th class="px-5 py-3.5">Project</th>
                            <th class="px-5 py-3.5">Route / Purpose</th>
                            <th class="px-5 py-3.5">Travel Date</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                        @forelse ($travelRequests as $record)
                            @php
                                $statusMap = [
                                    'pending_pm' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-300',
                                    'pending_hod' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-300',
                                    'pending_commercial' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-300',
                                    'pending_ceo' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-300',
                                    'approved' => 'bg-green-100 text-green-700 dark:bg-green-950/40 dark:text-green-300',
                                    'rejected' => 'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-300',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition {{ $record->is_on_behalf ? 'border-l-4 border-l-amber-400' : '' }}">
                                <td class="px-5 py-4 text-xs font-mono text-gray-400">{{ $record->id }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-semibold text-gray-800 dark:text-slate-100">{{ $record->primaryTravelerName() }}</span>
                                        @if($record->is_on_behalf || $record->isOnBehalfCategory())
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">On Behalf</span>
                                        @elseif($record->isForSelf())
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-teal-50 text-[#084c57] border border-teal-200 dark:bg-teal-900/50 dark:text-teal-200 dark:border-teal-700">For Self</span>
                                        @endif
                                    </div>
                                    @if($record->phone_number)
                                        <p class="text-xs text-gray-400 mt-0.5">{{ $record->phone_number }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-gray-600 dark:text-slate-300">
                                    <div>
                                        {{ optional($record->project)->name ?? 'N/A' }}
                                        @if(optional($record->project)->isHeadOffice())
                                            <span class="ml-1 rounded-full bg-purple-100 text-purple-700 px-1.5 py-0.5 text-[10px] font-bold">HO</span>
                                        @endif
                                    </div>
                                    @if(optional($record->project)->project_code)
                                        <div class="text-[11px] font-mono text-gray-400 mt-0.5">{{ $record->project->project_code }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-semibold text-gray-800 dark:text-slate-200">{{ $record->origin }} → {{ $record->destination }}</span>
                                    <p class="text-xs text-gray-400 truncate max-w-[240px]">{{ $record->purpose }}</p>
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-500 dark:text-slate-400 tabular-nums">{{ $record->travel_date }}</td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $statusMap[$record->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ ucfirst(str_replace('_', ' ', $record->status)) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('travel-requests.show', $record) }}"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold text-[#084c57] dark:text-cyan-300 bg-cyan-50/80 dark:bg-cyan-950/40 hover:bg-cyan-100 transition">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                                    No records found matching the selected filters.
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

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#cbd5e1' : '#64748b';
            const gridColor = isDark ? '#1e293b' : '#f1f5f9';

            const reportCtx = document.getElementById('reportChart');
            if (reportCtx) {
                new Chart(reportCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($chartData['labels']) !!},
                        datasets: [{
                            label: 'Requests',
                            data: {!! json_encode($chartData['data']) !!},
                            backgroundColor: ['#084c57', '#00a8c6', '#22c1d6', '#10b981', '#0ea5e9', '#f59e0b', '#ef4444'],
                            borderRadius: 8,
                            maxBarThickness: 36,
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

            const statusCtx = document.getElementById('statusChart');
            if (statusCtx) {
                new Chart(statusCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: {!! json_encode($statusChartData['labels']) !!},
                        datasets: [{
                            data: {!! json_encode($statusChartData['data']) !!},
                            backgroundColor: ['#10b981', '#ef4444', '#f59e0b', '#8b5cf6', '#00a8c6'],
                            borderColor: isDark ? '#0f172a' : '#ffffff',
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { color: textColor, usePointStyle: true, font: { size: 11 } } }
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>
