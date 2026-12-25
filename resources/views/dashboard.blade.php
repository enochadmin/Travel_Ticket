<x-app-layout>
    <x-slot name="pageTitle">Dashboard</x-slot>

    {{-- ===================== ADMIN DASHBOARD ===================== --}}
    @hasrole('admin')
    <div class="space-y-8">

        {{-- Stat Cards (clickable, unified EEC palette) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @php
                $adminCards = [
                    ['label' => 'Total Users', 'value' => $totalUsers, 'href' => route('users.index'), 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
                    ['label' => 'Total Projects', 'value' => $totalProjects, 'href' => route('projects.index'), 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                    ['label' => 'Active Projects', 'value' => $activeProjects, 'href' => route('projects.index', ['status' => 'active']), 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                    ['label' => 'Unassigned Users', 'value' => $unassignedUsers, 'href' => route('users.index', ['unassigned' => 1]), 'icon' => 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636'],
                ];
            @endphp
            @foreach($adminCards as $card)
                <a href="{{ $card['href'] }}"
                   class="group bg-white dark:bg-slate-900 rounded-2xl shadow-sm p-5 flex items-center justify-between border border-slate-200 dark:border-slate-700 hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all duration-200 cursor-pointer">
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider mb-1 group-hover:text-[#084c57] dark:group-hover:text-cyan-300 transition-colors">{{ $card['label'] }}</p>
                        <p class="text-3xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $card['value'] }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0 bg-cyan-50 text-[#084c57] dark:bg-cyan-950/50 dark:text-cyan-300 border border-cyan-100 dark:border-cyan-900/60 group-hover:bg-[#084c57] group-hover:text-white dark:group-hover:bg-cyan-500 dark:group-hover:text-slate-950 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}" />
                        </svg>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Charts Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- 1. Users by Role (Doughnut) --}}
            <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100 flex flex-col">
                <h2 class="text-base font-bold text-gray-800 mb-4">Users Distribution by Role</h2>
                <div class="flex-1 relative" style="min-height: 250px;">
                    <canvas id="roleChart"></canvas>
                </div>
            </div>

            {{-- 2. Projects by Discipline (Bar) --}}
            <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100 flex flex-col">
                <h2 class="text-base font-bold text-gray-800 mb-4">Projects by Discipline</h2>
                <div class="flex-1 relative" style="min-height: 250px;">
                    <canvas id="disciplineChart"></canvas>
                </div>
            </div>

            {{-- 3. Projects by Status (Pie) --}}
            <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100 flex flex-col">
                <h2 class="text-base font-bold text-gray-800 mb-4">Projects by Status</h2>
                <div class="flex-1 relative" style="min-height: 250px;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>

            {{-- 4. Users per Project (Horizontal Bar) --}}
            <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100 flex flex-col">
                <h2 class="text-base font-bold text-gray-800 mb-4">Users per Project</h2>
                <div class="flex-1 relative" style="min-height: 250px;">
                    <canvas id="projectUsersChart"></canvas>
                </div>
            </div>

        </div>

        {{-- Latest Users Feed --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden mt-6">
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">Recently Registered Users</h2>
                <a href="{{ route('users.index') }}"
                    class="text-xs font-semibold text-[#00a8c6] hover:text-[#084c57] dark:text-cyan-400 dark:hover:text-cyan-300">Manage all users →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 uppercase text-xs font-semibold">
                        <tr>
                            <th class="px-6 py-3 text-left">Name</th>
                            <th class="px-6 py-3 text-left">Role</th>
                            <th class="px-6 py-3 text-left">Assigned Project</th>
                            <th class="px-6 py-3 text-right">Joined</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($latestUsers as $u)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $u->name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $u->email }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="bg-cyan-50 border border-cyan-200 text-[#084c57] dark:bg-cyan-950/40 dark:border-cyan-800 dark:text-cyan-300 px-2.5 py-1 rounded-md text-xs font-bold uppercase tracking-wider">
                                        {{ $u->roles->first()?->name ?? 'None' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    @if($u->project)
                                        <span class="text-slate-700 dark:text-slate-300 font-medium">{{ $u->project->name }}</span>
                                    @else
                                        <span class="text-rose-500 italic text-xs">Unassigned</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right text-slate-500 dark:text-slate-400 text-xs">
                                    {{ $u->created_at->diffForHumans() }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-slate-400">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    {{-- Admin Chart Scripts --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chartTheme = () => {
                const isDark = document.documentElement.classList.contains('dark');
                return {
                    isDark,
                    text: isDark ? '#e2e8f0' : '#475569',
                    grid: isDark ? 'rgba(148, 163, 184, 0.2)' : 'rgba(148, 163, 184, 0.3)',
                    border: isDark ? '#0b1220' : '#ffffff',
                    tooltipBg: isDark ? 'rgba(2, 6, 23, 0.95)' : 'rgba(17, 24, 39, 0.9)'
                };
            };

            const applyChartTheme = () => {
                const t = chartTheme();
                Chart.defaults.color = t.text;
                Chart.defaults.borderColor = t.grid;
                return t;
            };

            const t = applyChartTheme();
            window.__charts = window.__charts || [];

            const commonOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { font: { family: "'Inter', sans-serif" } } },
                    tooltip: { backgroundColor: t.tooltipBg, padding: 12, cornerRadius: 8, titleFont: { size: 14 } }
                }
            };

            // 1. Roles Doughnut
            const roleCtx = document.getElementById('roleChart');
            if (roleCtx) {
                const roleChart = new Chart(roleCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: {!! json_encode($roleChartLabels) !!},
                        datasets: [{
                            data: {!! json_encode($roleChartData) !!},
                            backgroundColor: ['#053841', '#084c57', '#0b6270', '#00a8c6', '#22c1d6', '#6fe3f2', '#94a3b8'],
                            borderWidth: 2, borderColor: t.border
                        }]
                    },
                    options: { ...commonOptions, cutout: '65%' }
                });
                window.__charts.push(roleChart);
            }

            // Center-text plugin for the status doughnut (shows the total count)
            const projectCenterPlugin = {
                id: 'projectCenter',
                afterDraw(chart) {
                    const { ctx } = chart;
                    const meta = chart.getDatasetMeta(0);
                    if (!meta.data.length) return;
                    const total = chart.data.datasets[0].data.reduce((a, b) => a + (Number(b) || 0), 0);
                    const center = meta.data[0];
                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.font = "800 24px 'Inter', sans-serif";
                    ctx.fillStyle = t.text;
                    ctx.fillText(String(total), center.x, center.y - 8);
                    ctx.font = "500 11px 'Inter', sans-serif";
                    ctx.fillStyle = '#94a3b8';
                    ctx.fillText('Projects', center.x, center.y + 13);
                    ctx.restore();
                }
            };

            const disciplineColors = {
                'Infrastructure': '#084c57',
                'Water': '#00a8c6',
                'Building': '#22c1d6',
                'Head-Office': '#0b6270'
            };

            // 2. Projects by Discipline — horizontal bars, one color per discipline
            const discCtx = document.getElementById('disciplineChart');
            if(discCtx) {
                const discLabels = {!! json_encode($disciplineChartLabels) !!};
                const disciplineChart = new Chart(discCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: discLabels,
                        datasets: [{
                            label: 'Total Projects',
                            data: {!! json_encode($disciplineChartData) !!},
                            backgroundColor: discLabels.map(l => disciplineColors[l] || '#94a3b8'),
                            borderRadius: 6,
                            borderSkipped: false,
                            barPercentage: 0.6
                        }]
                    },
                    options: {
                        ...commonOptions,
                        indexAxis: 'y',
                        plugins: { legend: { display: false }, tooltip: commonOptions.plugins.tooltip },
                        scales: {
                            x: { beginAtZero: true, ticks: { stepSize: 1, color: t.text }, grid: { color: t.grid } },
                            y: { grid: { display: false }, ticks: { color: t.text, font: { family: "'Inter', sans-serif", weight: '600' } } }
                        }
                    }
                });
                window.__charts.push(disciplineChart);
            }

            // 3. Projects by Status — doughnut with center total and status-colored slices
            const statusCtx = document.getElementById('statusChart');
            if(statusCtx) {
                const statusLabels = {!! json_encode($statusChartLabels) !!};
                const statusColorMap = {
                    'Active': '#00a8c6',
                    'On-Hold': '#f59e0b',
                    'Completed': '#084c57',
                    'Cancelled': '#ef4444'
                };
                const statusChart = new Chart(statusCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: statusLabels,
                        datasets: [{
                            data: {!! json_encode($statusChartData) !!},
                            backgroundColor: statusLabels.map(l => statusColorMap[l] || '#94a3b8'),
                            borderWidth: 2, borderColor: t.border,
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        ...commonOptions,
                        cutout: '64%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    font: { family: "'Inter', sans-serif" },
                                    generateLabels: (chart) => {
                                        const data = chart.data;
                                        return data.labels.map((label, i) => ({
                                            text: `${label}  (${data.datasets[0].data[i]})`,
                                            fillStyle: data.datasets[0].backgroundColor[i],
                                            strokeStyle: data.datasets[0].backgroundColor[i],
                                            hidden: false,
                                            index: i
                                        }));
                                    }
                                }
                            },
                            tooltip: commonOptions.plugins.tooltip
                        }
                    }
                }, [projectCenterPlugin]);
                window.__charts.push(statusChart);
            }

            // 4. Users per Project Vertical Bar
            const upCtx = document.getElementById('projectUsersChart');
            if(upCtx) {
                const projectUsersChart = new Chart(upCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($projectUsersChartLabels) !!},
                        datasets: [{
                            label: 'Assigned Users',
                            data: {!! json_encode($projectUsersChartData) !!},
                            backgroundColor: '#00a8c6',
                            borderRadius: 6
                        }]
                    },
                    options: {
                        ...commonOptions,
                        plugins: { legend: { display: false }, tooltip: commonOptions.plugins.tooltip },
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1, color: t.text }, grid: { color: t.grid } },
                            x: { grid: { display: false }, ticks: { color: t.text } }
                        }
                    }
                });
                window.__charts.push(projectUsersChart);
            }

            window.addEventListener('themechange', () => {
                const nt = applyChartTheme();
                (window.__charts || []).forEach((chart) => {
                    if (chart?.options?.scales) {
                        if (chart.options.scales.x?.ticks) chart.options.scales.x.ticks.color = nt.text;
                        if (chart.options.scales.y?.ticks) chart.options.scales.y.ticks.color = nt.text;
                        if (chart.options.scales.x?.grid) chart.options.scales.x.grid.color = nt.grid;
                        if (chart.options.scales.y?.grid) chart.options.scales.y.grid.color = nt.grid;
                    }
                    if (chart?.data?.datasets) {
                        chart.data.datasets.forEach((ds) => {
                            if (Array.isArray(ds.borderColor) || typeof ds.borderColor === 'string') {
                                ds.borderColor = nt.border;
                            }
                        });
                    }
                    chart.update();
                });
            });
        });
    </script>
    @endhasrole

    {{-- ===================== CEO DASHBOARD ===================== --}}
    @hasrole('ceo')
    <div class="space-y-8">

        {{-- CEO Stat Cards --}}
        <h2 class="text-2xl font-bold text-gray-800">Executive Overview</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            @php
                $ceoCards = [
                    ['label' => 'Total Projects', 'value' => $totalProjects, 'from' => '#3b82f6', 'to' => '#60a5fa', 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                    ['label' => 'Total Requests', 'value' => $totalRequests, 'from' => '#8b5cf6', 'to' => '#a78bfa', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                    ['label' => 'Approved Requests', 'value' => $approved, 'from' => '#10b981', 'to' => '#34d399', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                    ['label' => 'Rejected Requests', 'value' => $rejected, 'from' => '#ef4444', 'to' => '#f87171', 'icon' => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'],
                ];
            @endphp
            @foreach($ceoCards as $card)
                <div class="bg-white rounded-2xl shadow-sm p-6 flex items-center justify-between border border-gray-100">
                    <div>
                        <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">{{ $card['label'] }}</p>
                        <p class="text-3xl font-extrabold text-gray-800">{{ $card['value'] }}</p>
                    </div>
                    <div class="w-14 h-14 rounded-2xl flex items-center justify-center flex-shrink-0 shadow-sm"
                        style="background: linear-gradient(135deg,{{ $card['from'] }},{{ $card['to'] }})">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-white" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}" />
                        </svg>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- CEO Chart: Compare Requests Across Projects --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Pie chart card (separate DIV) --}}
            <div class="lg:col-span-1 bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
                <h3 class="text-sm font-semibold text-gray-700 mb-3 text-center">Requests by Status</h3>
                <div class="relative" style="height:220px;">
                    <canvas id="ceoStatusChart"></canvas>
                </div>
            </div>

            {{-- Bar chart card (separate DIV) --}}
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
                <h2 class="text-lg font-bold text-gray-800 mb-4">Project Request Volume Comparison</h2>
                <div style="height:320px;">
                    <canvas id="ceoChart"></canvas>
                </div>
            </div>
        </div>

        {{-- CEO: Active Projects Cards (clickable, shows approved requests per project) --}}
        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-base font-bold text-gray-800 mb-4">Active Projects — Approved Requests</h3>
            @if($projects->isEmpty())
                <p class="text-sm text-gray-500">No projects available.</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($projects as $project)
                        @php
                            $approvedCount = $project->travelRequests->where('status', 'approved')->count();
                        @endphp
                        <a href="{{ route('travel-requests.index', ['project_id' => $project->id, 'status' => 'approved']) }}"
                           class="group block bg-gray-50 hover:bg-white border border-gray-100 rounded-xl p-4 transition">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-semibold text-gray-800">{{ $project->name }}</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ optional($project->manager)->name ?? 'No manager' }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-2xl font-bold text-indigo-600">{{ $approvedCount }}</p>
                                    <p class="text-xs text-gray-500">Approved</p>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Dynamic Projects Accordion Using Alpine.js --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
                <h2 class="text-lg font-bold text-gray-800">Projects Breakdown</h2>
                <span
                    class="text-xs bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full font-bold uppercase tracking-wider">Click
                    to Expand</span>
            </div>

            @php
                $projectChunks = $projects->chunk(5);
                $chunksCount = $projectChunks->count();
            @endphp

            <div x-data="{ page: 0, pages: {{ $chunksCount }}, expandedProject: null }" class="px-6 py-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-gray-800">Projects Breakdown</h2>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="page = Math.max(0, page - 1)"
                            :disabled="page === 0"
                            class="px-3 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 disabled:opacity-50">
                            ‹
                        </button>
                        <button type="button" @click="page = Math.min(pages - 1, page + 1)"
                            :disabled="page >= pages - 1"
                            class="px-3 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 disabled:opacity-50">
                            ›
                        </button>
                    </div>
                </div>

                <div class="overflow-hidden mt-4">
                    <div class="flex transition-transform duration-300" :style="`transform: translateX(-${page * 100}%);`">
                        @foreach($projectChunks as $chunk)
                            <div class="w-full flex-shrink-0 px-2">
                                <div class="divide-y divide-gray-100">
                                    @foreach($chunk as $project)
                                        @php
                                            $projectApproved = $project->travelRequests->where('status', 'approved');
                                            $projectRejected = $project->travelRequests->where('status', 'rejected');
                                        @endphp
                                        <div class="project-accordion">
                                            {{-- Accordion Header --}}
                                            <button
                                                @click="expandedProject === {{ $project->id }} ? expandedProject = null : expandedProject = {{ $project->id }}"
                                                class="w-full px-6 py-5 flex items-center justify-between hover:bg-gray-50 transition duration-150 focus:outline-none">
                                                <div class="flex items-center gap-4">
                                                    <div
                                                        class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold">
                                                        {{ substr($project->name, 0, 1) }}
                                                    </div>
                                                    <div class="text-left">
                                                        <p class="font-bold text-gray-800 text-base">{{ $project->name }}</p>
                                                        <p class="text-xs text-gray-500 mt-0.5">Manager: <span
                                                                class="font-medium text-gray-700">{{ optional($project->manager)->name ?? 'Unassigned' }}</span>
                                                        </p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-6">
                                                    <div class="flex gap-3 text-sm">
                                                        <span
                                                            class="bg-green-100 text-green-800 px-2 py-1 rounded-md font-semibold font-mono">{{ $projectApproved->count() }}
                                                            ✓</span>
                                                        <span
                                                            class="bg-red-100 text-red-800 px-2 py-1 rounded-md font-semibold font-mono">{{ $projectRejected->count() }}
                                                            ✗</span>
                                                    </div>
                                                    <svg class="w-5 h-5 text-gray-400 transition-transform duration-200"
                                                        :class="expandedProject === {{ $project->id }} ? 'transform rotate-180' : ''"
                                                        xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                            clip-rule="evenodd" />
                                                    </svg>
                                                </div>
                                            </button>

                                            {{-- Accordion Content --}}
                                            <div x-show="expandedProject === {{ $project->id }}" x-collapse
                                                class="bg-gray-50 border-t border-gray-100 px-6 py-4">

                                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                                    {{-- Approved List --}}
                                                    <div class="bg-white rounded-xl shadow-sm border border-green-100 overflow-hidden">
                                                        <h3 class="bg-green-500 text-white text-xs font-bold uppercase py-2 px-4">Approved
                                                            Requests</h3>
                                                        @if($projectApproved->isEmpty())
                                                            <p class="p-4 text-sm text-gray-500 italic">No approved requests.</p>
                                                        @else
                                                            <ul class="divide-y divide-gray-100">
                                                                @foreach($projectApproved as $req)
                                                                    <li class="p-4 text-sm">
                                                                        <div class="flex justify-between items-start mb-2">
                                                                            <span
                                                                                class="font-semibold text-gray-800">{{ optional($req->user)->name }}</span>
                                                                            <span
                                                                                class="text-xs text-gray-500 font-medium">{{ $req->destination }}</span>
                                                                        </div>
                                                                        <div
                                                                            class="text-xs text-gray-600 bg-gray-50 p-2 rounded border border-gray-100">
                                                                            <p class="mb-1"><span class="font-medium">Approved On:</span>
                                                                                {{ $req->updated_at->format('M d, Y H:i') }}</p>
                                                                            <p class="mb-1"><span class="font-medium text-purple-700">PM:</span>
                                                                                {{ optional($req->pm)->name ?? 'N/A' }}</p>
                                                                            <p><span class="font-medium text-green-700">Director:</span>
                                                                                {{ optional($req->hod)->name ?? 'N/A' }}</p>
                                                                        </div>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        @endif
                                                    </div>

                                                    {{-- Rejected List --}}
                                                    <div class="bg-white rounded-xl shadow-sm border border-red-100 overflow-hidden">
                                                        <h3 class="bg-red-500 text-white text-xs font-bold uppercase py-2 px-4">Rejected
                                                            Requests</h3>
                                                        @if($projectRejected->isEmpty())
                                                            <p class="p-4 text-sm text-gray-500 italic">No rejected requests.</p>
                                                        @else
                                                            <ul class="divide-y divide-gray-100">
                                                                @foreach($projectRejected as $req)
                                                                    <li class="p-4 text-sm">
                                                                        <div class="flex justify-between items-start mb-2">
                                                                            <span
                                                                                class="font-semibold text-gray-800">{{ optional($req->user)->name }}</span>
                                                                            <span
                                                                                class="text-xs text-gray-500 font-medium">{{ $req->destination }}</span>
                                                                        </div>
                                                                        <div
                                                                            class="text-xs text-gray-600 bg-gray-50 p-2 rounded border border-gray-100">
                                                                            <p class="mb-1"><span class="font-medium">Rejected On:</span>
                                                                                {{ $req->updated_at->format('M d, Y H:i') }}</p>
                                                                            @if($req->hod_id)
                                                                                <p><span class="font-medium text-red-700">Rejected By Director:</span>
                                                                                    {{ optional($req->hod)->name }}</p>
                                                                            @elseif($req->pm_id)
                                                                                <p><span class="font-medium text-red-700">Rejected By PM:</span>
                                                                                    {{ optional($req->pm)->name }}</p>
                                                                            @else
                                                                                <p><span class="font-medium text-red-700">Rejected By:</span> Unknown</p>
                                                                            @endif
                                                                        </div>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctxCeo = document.getElementById('ceoChart');
            if (ctxCeo) {
                // Ensure ceoChartLabels contains only project names and ceoChartData matches its length
                // If you generate these in the controller, use:
                // $ceoChartLabels = $projects->pluck('name')->toArray();
                // $ceoChartData = $projects->map(fn($p) => $p->travelRequests->count())->toArray();
                const labels = {!! json_encode($ceoChartLabels) !!};
                const data = {!! json_encode($ceoChartData) !!};
                if (labels.length !== data.length) {
                    console.warn('ceoChartLabels and ceoChartData length mismatch!');
                }
                // Build colors to highlight highest and lowest bars
                const numericData = data.map(v => Number(v) || 0);
                const maxVal = Math.max(...numericData);
                const minVal = Math.min(...numericData);
                const bgColors = numericData.map(v => {
                    if (v === maxVal && v === minVal) return '#3b82f6'; // all equal
                    if (v === maxVal) return '#ef4444'; // highest in red
                    if (v === minVal) return '#10b981'; // lowest in green
                    return '#3b82f6'; // default blue
                });

                // choose stepSize = 1 for small ranges to make counts clear
                const maxCount = maxVal;
                const stepSize = maxCount <= 10 ? 1 : undefined;

                new Chart(ctxCeo.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Ticket Count',
                            data: numericData,
                            backgroundColor: bgColors,
                            borderRadius: 6,
                            borderSkipped: false,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: 'rgba(17, 24, 39, 0.9)',
                                titleFont: { size: 14, family: "'Inter', sans-serif" },
                                bodyFont: { size: 13, family: "'Inter', sans-serif" },
                                padding: 12,
                                cornerRadius: 8,
                                displayColors: false,
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: stepSize ? { stepSize: stepSize, color: '#6b7280' } : { color: '#6b7280' },
                                grid: { color: '#f3f4f6', drawBorder: false }
                            },
                            x: {
                                type: 'category',
                                ticks: { color: '#4b5563', font: { weight: '600' } },
                                grid: { display: false, drawBorder: false }
                            }
                        },
                        interaction: { intersect: false, mode: 'index' }
                    }
                });
                }

                // Status pie chart (Approved / Rejected / Pending PM / Pending Commercial)
                const statusCtx = document.getElementById('ceoStatusChart');
                if (statusCtx) {
                    const statusLabels = {!! json_encode($ceoStatusChartLabels) !!};
                    const statusData = {!! json_encode($ceoStatusChartData) !!};
                    new Chart(statusCtx.getContext('2d'), {
                        type: 'pie',
                        data: {
                            labels: statusLabels,
                            datasets: [{
                                data: statusData,
                                backgroundColor: ['#10b981', '#ef4444', '#f59e0b', '#8b5cf6'],
                                borderColor: '#ffffff',
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom', labels: { font: { family: "'Inter', sans-serif" } } },
                                tooltip: { backgroundColor: 'rgba(17, 24, 39, 0.9)', padding: 10, cornerRadius: 6 }
                            }
                        }
                    });
            }
        });
    </script>
    @endhasrole

    {{-- ============= COMMERCIAL DIRECTOR DASHBOARD ============= --}}
    @hasrole('commercial-director')
    @include('travel_requests._cm_cleanup_popup', ['showCmCleanupGuide' => $showCmCleanupGuide ?? false])
    <div class="space-y-6">
        {{-- Header --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
            <div class="px-6 py-6 sm:px-8" style="background:linear-gradient(135deg,#053841 0%,#084c57 55%,#00a8c6 100%);">
                <p class="text-xs font-semibold uppercase tracking-[0.2em]" style="color:#a5f3fc;">Dashboard</p>
                <h2 class="mt-2 text-2xl font-bold text-white sm:text-3xl">{{ $dashboardTitle }}</h2>
                <p class="mt-2 text-sm max-w-2xl" style="color:#cffafe;">{{ $dashboardSubtitle }}</p>
            </div>
        </div>

        {{-- KPI Cards (unified neutral cards with subtle status dots) --}}
        <div class="grid gap-4 sm:grid-cols-4">
            <a href="{{ route('travel-requests.index', ['status' => 'approved']) }}"
               class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all duration-200">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Approved</p>
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $approved }}</p>
            </a>
            <a href="{{ route('travel-requests.index', ['status' => 'pending_commercial']) }}"
               class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all duration-200">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pending</p>
                    @if($pending > 0)
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            Action
                        </span>
                    @else
                        <span class="h-2 w-2 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                    @endif
                </div>
                <p class="mt-3 text-3xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $pending }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    @if($pending > 0){{ $pending }} waiting for your approval @else Nothing waiting on you @endif
                </p>
            </a>
            <a href="{{ route('travel-requests.index', ['status' => 'rejected']) }}"
               class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all duration-200">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rejected</p>
                    <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $rejected }}</p>
            </a>
            <a href="{{ route('travel-requests.index', ['view' => 'all']) }}"
               class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all duration-200">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total</p>
                    <span class="h-2 w-2 rounded-full bg-[#00a8c6]"></span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $totalRequests }}</p>
            </a>
        </div>

        {{-- ===== COMPACT COMMERCIAL REVIEW QUEUE BAR ===== --}}
        @php
            $ageTones = [
                'critical' => [
                    'label' => 'Critical',
                    'badge' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:ring-rose-900',
                    'text' => 'text-rose-600 dark:text-rose-400',
                    'bar' => 'bg-rose-500',
                ],
                'watch' => [
                    'label' => 'Watch',
                    'badge' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:ring-amber-800',
                    'text' => 'text-amber-600 dark:text-amber-400',
                    'bar' => 'bg-amber-400',
                ],
                'fresh' => [
                    'label' => 'On track',
                    'badge' => 'bg-cyan-50 text-[#084c57] ring-1 ring-cyan-200 dark:bg-cyan-950/50 dark:text-cyan-300 dark:ring-cyan-800',
                    'text' => 'text-[#00a8c6] dark:text-cyan-400',
                    'bar' => 'bg-[#00a8c6]',
                ],
            ];

            $ageTone = fn (?int $days) => $days === null
                ? 'fresh'
                : ($days > $pendingAgeThresholds['critical'] ? 'critical' : ($days >= $pendingAgeThresholds['watch'] ? 'watch' : 'fresh'));
        @endphp

        <div x-data="{ open: {{ $pendingViewOpen ? 'true' : 'false' }}, filtersOpen: {{ $pendingFiltersActive ? 'true' : 'false' }} }"
             class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">

            {{-- Compact single-row queue bar --}}
            <div class="flex flex-col gap-4 px-6 py-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-cyan-50 text-[#084c57] dark:bg-cyan-950/60 dark:text-cyan-300">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <div>
                            <div class="flex items-baseline gap-2">
                                <span class="text-sm font-bold text-slate-800 dark:text-slate-100">Commercial Review Queue</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold text-white tabular-nums" style="background-color:#084c57;">{{ $pendingTotal }}</span>
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                @foreach($ageTones as $tone => $style)
                                    <span class="inline-flex items-center gap-1">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $style['bar'] }}"></span>
                                        {{ $style['label'] }}: <strong class="font-mono text-slate-700 dark:text-slate-200">{{ $pendingAging[$tone] }}</strong>
                                    </span>
                                @endforeach
                                @if($pendingAging['oldest_days'] !== null)
                                    <span>· Oldest: <strong class="{{ $ageTones[$ageTone($pendingAging['oldest_days'])]['text'] }}">{{ $pendingAging['oldest_days'] }}d</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-cyan-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter</span>
                    </button>

                    <button type="button" @click="open = !open"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-cyan-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <span x-text="open ? 'Hide breakdown' : 'By project'">By project</span>
                        <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <a href="{{ route('travel-requests.index', ['status' => 'pending_commercial']) }}"
                       class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold text-white transition hover:opacity-90"
                       style="background-color:#084c57;">
                        Review all ({{ $pendingGrandTotal }}) →
                    </a>
                </div>
            </div>

            {{-- Active filter summary strip (only shown when filters are active) --}}
            @if($pendingFiltersActive)
                @php
                    $dateBasisLabel = $pendingDateType === 'created_at' ? 'Requested on' : 'Travel date';
                    $rangeLabel = ($pendingFrom || $pendingTo) ? ($pendingFrom ?: '…') . ' → ' . ($pendingTo ?: '…') : null;
                    $projectLabel = $pendingProject ? optional($pendingProjectOptions->firstWhere('id', (int) $pendingProject))->name : null;
                    $filterSummary = collect([$rangeLabel ? $dateBasisLabel . ': ' . $rangeLabel : null, $projectLabel])->filter()->implode(' · ');
                @endphp
                <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/60 px-6 py-2 text-xs dark:border-slate-800 dark:bg-slate-800/40">
                    <span class="truncate text-slate-500 dark:text-slate-400">Filtered: <strong class="text-slate-700 dark:text-slate-200">{{ $filterSummary }}</strong></span>
                    <a href="{{ route('dashboard', ['pending_view' => 1]) }}" class="font-semibold text-[#00a8c6] hover:underline">Clear</a>
                </div>
            @endif

            <form method="GET" action="{{ route('dashboard') }}" x-show="filtersOpen" x-cloak
                  x-transition:enter="transition ease-out duration-200"
                  x-transition:enter-start="opacity-0 -translate-y-1"
                  x-transition:enter-end="opacity-100 translate-y-0"
                  class="border-t border-slate-100 bg-slate-50/70 px-6 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                <input type="hidden" name="pending_view" value="1">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="lg:col-span-1">
                        <label for="pending_from" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">From</label>
                        <input id="pending_from" type="date" name="pending_from" value="{{ $pendingFrom }}"
                            class="w-full rounded-lg border-slate-200 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div class="lg:col-span-1">
                        <label for="pending_to" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">To</label>
                        <input id="pending_to" type="date" name="pending_to" value="{{ $pendingTo }}"
                            class="w-full rounded-lg border-slate-200 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div class="lg:col-span-1">
                        <label for="pending_date_type" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">Date basis</label>
                        <select id="pending_date_type" name="pending_date_type"
                            class="w-full rounded-lg border-slate-200 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <option value="travel_date" {{ $pendingDateType === 'travel_date' ? 'selected' : '' }}>Travel date</option>
                            <option value="created_at" {{ $pendingDateType === 'created_at' ? 'selected' : '' }}>Requested on</option>
                        </select>
                    </div>
                    <div class="lg:col-span-1">
                        <label for="pending_project" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">Project</label>
                        <select id="pending_project" name="pending_project"
                            class="w-full rounded-lg border-slate-200 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <option value="">All projects</option>
                            @foreach($pendingProjectOptions as $project)
                                <option value="{{ $project->id }}" {{ (int) $pendingProject === (int) $project->id ? 'selected' : '' }}>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2 lg:col-span-1">
                        <button type="submit"
                            class="inline-flex w-full items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition hover:opacity-90"
                            style="background-color:#084c57;">
                            Apply
                        </button>
                        <a href="{{ route('dashboard', ['pending_view' => 1]) }}"
                            class="inline-flex w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            Clear
                        </a>
                    </div>
                </div>
            </form>

            {{-- Project breakdown --}}
            <div x-show="open" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="border-t border-slate-100 px-6 py-5 dark:border-slate-800">
                @if($pendingProjects->isEmpty())
                    <div class="py-6 text-center">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Nothing pending for this filter</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">All tickets in this scope have already been decided.</p>
                    </div>
                @else
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100">Ticket age per project</h4>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Oldest first · age counted from the request date</span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach($pendingProjects as $row)
                            @php
                                $tone = $ageTone($row['oldest_days']);
                                $linkParams = array_filter([
                                    'status' => 'pending_commercial',
                                    'project_id' => $row['id'],
                                    'date_from' => $pendingDateType === 'travel_date' ? $pendingFrom : null,
                                    'date_to' => $pendingDateType === 'travel_date' ? $pendingTo : null,
                                ]);
                                $counts = $row['buckets'];
                            @endphp
                            <a href="{{ route('travel-requests.index', $linkParams) }}"
                               class="group flex flex-col rounded-xl border border-slate-200 bg-white p-4 transition hover:border-[#00a8c6] hover:shadow-md dark:border-slate-700 dark:bg-slate-900/80
                                      border-l-4 {{ $tone === 'critical' ? 'border-l-rose-500' : ($tone === 'watch' ? 'border-l-amber-400' : 'border-l-[#00a8c6]') }}">

                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-800 group-hover:text-[#084c57] dark:text-slate-100 dark:group-hover:text-cyan-300">
                                            {{ $row['name'] }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-slate-400">
                                            {{ $row['total'] }} pending · avg {{ $row['avg_days'] }}d
                                        </p>
                                    </div>

                                    {{-- Age since the request date — the star of this card --}}
                                    <div class="flex flex-col items-center">
                                        <span class="inline-flex h-12 min-w-[3.25rem] flex-col items-center justify-center rounded-xl px-2 leading-none {{ $ageTones[$tone]['badge'] }}">
                                            <span class="text-xl font-extrabold">{{ $row['oldest_days'] }}</span>
                                            <span class="mt-0.5 text-[9px] font-bold uppercase tracking-wider opacity-80">days</span>
                                        </span>
                                        <span class="mt-1 text-[10px] font-bold uppercase tracking-wider {{ $ageTones[$tone]['text'] }}">
                                            {{ $ageTones[$tone]['label'] }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Aging split: red / amber / green --}}
                                <div class="mt-3 flex h-2 w-full overflow-hidden rounded-full bg-white/70 ring-1 ring-inset ring-gray-200 dark:bg-slate-700 dark:ring-slate-600">
                                    @foreach(['critical', 'watch', 'fresh'] as $bucket)
                                        @if($counts[$bucket] > 0)
                                            <div class="h-full {{ $ageTones[$bucket]['bar'] }}"
                                                 style="width: {{ round($counts[$bucket] / max(1, $row['total']) * 100, 2) }}%"
                                                 title="{{ $ageTones[$bucket]['label'] }}: {{ $counts[$bucket] }}"></div>
                                        @endif
                                    @endforeach
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-semibold">
                                    @foreach(['critical', 'watch', 'fresh'] as $bucket)
                                        <span class="inline-flex items-center gap-1 {{ $counts[$bucket] > 0 ? $ageTones[$bucket]['text'] : 'text-gray-400 dark:text-slate-500' }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $counts[$bucket] > 0 ? $ageTones[$bucket]['bar'] : 'bg-gray-300 dark:bg-slate-600' }}"></span>
                                            {{ $counts[$bucket] }} {{ strtolower($ageTones[$bucket]['label']) }}
                                        </span>
                                    @endforeach
                                </div>

                                <div class="mt-3 flex items-center justify-between border-t border-white/70 pt-2 text-[11px] text-gray-500 dark:border-slate-700 dark:text-slate-400">
                                    <span>
                                        @if($row['oldest_requested_at'])
                                            Since {{ $row['oldest_requested_at']->format('M d, Y') }}
                                        @endif
                                    </span>
                                    <span>
                                        @if($row['next_travel'])
                                            Next travel {{ $row['next_travel']->format('M d') }}
                                        @endif
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gray-50 px-4 py-3 text-sm dark:bg-slate-800/60">
                        <span class="font-semibold text-gray-700 dark:text-slate-200">
                            {{ $pendingProjects->count() }} {{ \Illuminate\Support\Str::plural('project', $pendingProjects->count()) }} ·
                            {{ $pendingTotal }} pending {{ \Illuminate\Support\Str::plural('ticket', $pendingTotal) }}
                        </span>
                        <a href="{{ route('travel-requests.index', array_filter([
                                'status' => 'pending_commercial',
                                'project_id' => $pendingProject,
                                'date_from' => $pendingDateType === 'travel_date' ? $pendingFrom : null,
                                'date_to' => $pendingDateType === 'travel_date' ? $pendingTo : null,
                            ])) }}"
                            class="text-xs font-semibold text-amber-700 hover:text-amber-900 dark:text-amber-400">
                            Open in ticket list →
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Trend Cards --}}
        <div class="grid gap-6 sm:grid-cols-2">
            {{-- Month Trend --}}
            <div class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm">
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Monthly Volume</p>
                        <p class="mt-1.5 text-3xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $currentMonthRequests }} <span class="text-sm font-semibold text-slate-400">requests</span></p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">
                        @if($monthTrendPercent > 0)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                ↑ +{{ $monthTrendPercent }}%
                            </span>
                        @elseif($monthTrendPercent < 0)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">
                                ↓ {{ $monthTrendPercent }}%
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">0%</span>
                        @endif
                    </div>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">Compared to <strong class="text-slate-700 dark:text-slate-200">{{ $lastMonthRequests }}</strong> requests last month</p>

                <div class="mt-5" style="height: 140px;">
                    <canvas id="monthTrendChart"></canvas>
                </div>
            </div>

            {{-- Request Status Chart --}}
            <div class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Distribution</p>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">Request Status Overview</h3>
                    </div>
                    <span class="text-xs font-semibold text-[#084c57] dark:text-cyan-300 bg-cyan-50 dark:bg-cyan-950/50 px-2.5 py-1 rounded-full tabular-nums">
                        {{ $totalRequests }} total
                    </span>
                </div>
                <div class="mx-auto max-w-xs" style="height: 195px;">
                    <canvas id="{{ $summaryChartId }}"></canvas>
                </div>
            </div>
        </div>

        {{-- Charts Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Top Destinations Chart --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Routes</p>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Top Destinations</h2>
                    </div>
                    <a href="{{ route('reports.most-traveled-cities') }}" class="text-xs font-semibold text-[#00a8c6] hover:text-[#084c57] dark:text-cyan-400">
                        City insights →
                    </a>
                </div>
                <div class="flex-1" style="height: 280px;">
                    <canvas id="topDestinationsChart"></canvas>
                </div>
            </div>

            {{-- Top Travelers --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Processed Trips</p>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Top Travelers</h2>
                    </div>
                    <a href="{{ route('reports.frequent-travelers') }}" class="text-xs font-semibold text-[#00a8c6] hover:text-[#084c57] dark:text-cyan-400">
                        All travelers →
                    </a>
                </div>
                <div class="space-y-3 flex-1">
                    @forelse($topTravelers as $index => $traveler)
                        <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-700/60">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-bold text-xs flex-shrink-0 {{ $index === 0 ? 'text-white' : 'bg-cyan-50 dark:bg-cyan-950 text-[#084c57] dark:text-cyan-300' }}"
                                    @if($index === 0) style="background: linear-gradient(135deg,#053841,#00a8c6);" @endif>
                                    {{ $index + 1 }}
                                </span>
                                <span class="font-semibold text-sm text-slate-800 dark:text-slate-100 truncate">{{ $traveler->user_name }}</span>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-cyan-50 dark:bg-cyan-950/60 text-[#084c57] dark:text-cyan-300 text-xs font-bold tabular-nums flex-shrink-0">
                                {{ $traveler->trip_count }} {{ \Illuminate\Support\Str::plural('trip', $traveler->trip_count) }}
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400 text-center py-8">No processed travelers yet</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Quick Links to Reports --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <a href="{{ route('reports.travel-trend-analysis') }}" class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all">
                <div class="w-10 h-10 rounded-xl bg-cyan-50 dark:bg-cyan-950/50 text-[#084c57] dark:text-cyan-300 flex items-center justify-center mb-3 group-hover:bg-[#084c57] group-hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <h3 class="font-bold text-sm text-slate-800 dark:text-slate-100">Travel Trends</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Compare periods &amp; analyze growth</p>
            </a>

            <a href="{{ route('reports.most-requested-projects') }}" class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all">
                <div class="w-10 h-10 rounded-xl bg-cyan-50 dark:bg-cyan-950/50 text-[#084c57] dark:text-cyan-300 flex items-center justify-center mb-3 group-hover:bg-[#084c57] group-hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <h3 class="font-bold text-sm text-slate-800 dark:text-slate-100">Most Requested Projects</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Project demand, peaks &amp; breakdown</p>
            </a>

            <a href="{{ route('reports.index') }}" class="group rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#00a8c6] dark:hover:border-cyan-500 hover:shadow-md transition-all">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 flex items-center justify-center mb-3 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="font-bold text-sm text-slate-800 dark:text-slate-100">All Reports</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Access complete reports &amp; exports</p>
            </a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#e2e8f0' : '#475569';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.2)' : 'rgba(148, 163, 184, 0.3)';
            const borderColor = isDark ? '#0b1220' : '#ffffff';

            // Summary Chart
            const summaryCtx = document.getElementById(@json($summaryChartId));
            if (summaryCtx) {
                new Chart(summaryCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Approved', 'Pending', 'Rejected'],
                        datasets: [{
                            data: [{!! $approved !!}, {!! $pending !!}, {!! $rejected !!}],
                            backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                            borderWidth: 2, borderColor: borderColor
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { font: { family: "'Inter', sans-serif" } } },
                            tooltip: { backgroundColor: 'rgba(17, 24, 39, 0.9)', padding: 12, cornerRadius: 8 }
                        }
                    }
                });
            }

            // Month Trend Chart (This Month vs Last Month)
            const trendCtx = document.getElementById('monthTrendChart');
            if (trendCtx) {
                new Chart(trendCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($trendChartLabels) !!},
                        datasets: [{
                            label: 'Requests',
                            data: {!! json_encode($trendChartData) !!},
                            borderColor: '#00a8c6',
                            backgroundColor: 'rgba(0, 168, 198, 0.14)',
                            fill: true,
                            tension: 0.35,
                            pointBackgroundColor: '#084c57',
                            pointBorderColor: '#ffffff',
                            pointRadius: 5,
                            pointHoverRadius: 7,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: 'rgba(17, 24, 39, 0.9)',
                                padding: 10,
                                cornerRadius: 8,
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { stepSize: 1, color: textColor },
                                grid: { color: gridColor }
                            },
                            x: {
                                ticks: { color: textColor },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            // Top Destinations Chart
            const destCtx = document.getElementById('topDestinationsChart');
            if (destCtx) {
                new Chart(destCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($destinationChartLabels) !!},
                        datasets: [{
                            label: 'Number of Requests',
                            data: {!! json_encode($destinationChartData) !!},
                            backgroundColor: '#00a8c6',
                            borderRadius: 6,
                            borderSkipped: false,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: 'rgba(17, 24, 39, 0.9)',
                                padding: 12,
                                cornerRadius: 8,
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: { stepSize: 1, color: textColor },
                                grid: { color: gridColor }
                            },
                            y: {
                                ticks: { color: textColor },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }
        });
    </script>
    @endhasrole

    {{-- ============= HEAD-OFFICE-DIRECTOR (LEGACY) DASHBOARD ============= --}}
    @hasrole('head-office-director')
    <div class="space-y-8">
        {{-- Stat Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            @php
                $hodCards = [
                    ['label' => 'Awaiting My Approval', 'value' => $pendingHod, 'from' => '#3b82f6', 'to' => '#60a5fa', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                    ['label' => 'Approved', 'value' => $approved, 'from' => '#10b981', 'to' => '#34d399', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                    ['label' => 'Rejected', 'value' => $rejected, 'from' => '#ef4444', 'to' => '#f87171', 'icon' => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'],
                ];
            @endphp
            @foreach($hodCards as $card)
                <div class="bg-white rounded-2xl shadow-sm p-5 flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                        style="background: linear-gradient(135deg,{{ $card['from'] }},{{ $card['to'] }})">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-800">{{ $card['value'] }}</p>
                        <p class="text-xs text-gray-500 font-medium">{{ $card['label'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Approval Queue --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between"
                style="background: linear-gradient(90deg,#eff6ff,#fff)">
                <h2 class="text-base font-semibold text-gray-700">🗂 Requests Awaiting HOD Approval</h2>
                <span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded-full font-semibold">{{ $pendingHod }}
                    pending</span>
            </div>
            @if($hodQueue->isEmpty())
                <div class="p-8 text-center">
                    <p class="text-4xl mb-3">✅</p>
                </div>
            @else
                <div class="divide-y divide-gray-50">
                    @foreach($hodQueue as $req)
                        <div class="flex items-center justify-between px-6 py-4">
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-gray-800 text-sm">{{ $req->user->name }}</p>
                            </div>
                            <div class="flex items-center gap-2 ml-4">
                                <form action="{{ route('travel-requests.approve', $req) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <button
                                        class="text-xs bg-green-500 hover:bg-green-600 text-white px-3 py-1.5 rounded-lg">Approve</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    @endhasrole

    {{-- ============= PROJECT MANAGER / HEAD OFFICE MANAGER DASHBOARD ============= --}}
    @hasanyrole('project-manager|head-office-manager')
        @include('dashboard._summary')
    @endhasanyrole

    {{-- ============= REQUESTER (regular user) DASHBOARD ============= --}}
    @hasrole('user')
    @php
        $finalNotification = Auth::user()->unreadNotifications()
            ->whereIn('data->type', ['success', 'error'])
            ->latest()
            ->first();
    @endphp

    {{-- Final Status Popup --}}
    @if($finalNotification)
        <div x-data="{ showPopup: true }" x-show="showPopup"
            class="fixed inset-0 z-[100] flex items-center justify-center p-4"
            style="background: rgba(0,0,0,0.5);"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100">
            <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full p-8 relative text-center"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-90"
                x-transition:enter-end="opacity-100 scale-100">

                {{-- Icon --}}
                @if($finalNotification->data['type'] === 'success')
                    <div class="w-20 h-20 rounded-full bg-green-100 flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-green-700 mb-2">Ticket Approved! 🎉</h2>
                @else
                    <div class="w-20 h-20 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-red-700 mb-2">Ticket Rejected</h2>
                @endif

                <p class="text-gray-600 text-sm mb-6">{{ $finalNotification->data['message'] }}</p>

                <div class="flex gap-3 justify-center">
                    <a href="{{ route('notifications.read', $finalNotification->id) }}"
                        class="px-5 py-2.5 rounded-xl font-semibold text-sm {{ $finalNotification->data['type'] === 'success' ? 'bg-green-500 hover:bg-green-600 text-white' : 'bg-red-500 hover:bg-red-600 text-white' }} transition">
                        View Ticket
                    </a>
                    <form method="POST" action="{{ route('notifications.markAllRead') }}">
                        @csrf
                        <button type="submit" @click="showPopup = false"
                            class="px-5 py-2.5 rounded-xl font-semibold text-sm bg-gray-100 hover:bg-gray-200 text-gray-700 transition">
                            Dismiss
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="space-y-8">

        {{-- Slim header: who you are, where you sit, and the one action that matters --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#00a8c6] dark:text-cyan-400">My travel</p>
                <h2 class="mt-1 truncate text-2xl font-bold text-slate-800 dark:text-slate-100">Welcome back, {{ Auth::user()->name }}</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ optional(Auth::user()->project)->name ?? 'No project assigned' }}
                    <span class="mx-1 text-slate-300 dark:text-slate-600">·</span>
                    {{ $myApproved }} {{ \Illuminate\Support\Str::plural('trip', $myApproved) }} taken
                </p>
            </div>

            @if(Auth::user()->project_id)
                <a href="{{ route('travel-requests.create') }}"
                   class="inline-flex shrink-0 items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:opacity-90"
                   style="background-color:#084c57;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Raise ticket
                </a>
            @else
                <p class="shrink-0 rounded-xl bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                    You are not assigned to a project yet. Contact your admin.
                </p>
            @endif
        </div>

        {{-- Compact clickable stat chips --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @php
                $myCards = [
                    ['label' => 'Tickets', 'value' => $myTotal, 'dot' => 'bg-[#00a8c6]', 'href' => route('travel-requests.index')],
                    ['label' => 'Pending', 'value' => $myPending, 'dot' => 'bg-amber-500', 'href' => route('travel-requests.index', ['status' => 'pending'])],
                    ['label' => 'Approved', 'value' => $myApproved, 'dot' => 'bg-emerald-500', 'href' => route('travel-requests.index', ['status' => 'approved'])],
                    ['label' => 'Rejected', 'value' => $myRejected, 'dot' => 'bg-rose-500', 'href' => route('travel-requests.index', ['status' => 'rejected'])],
                ];
            @endphp
            @foreach($myCards as $card)
                <a href="{{ $card['href'] }}"
                   class="group flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3.5 shadow-sm transition hover:border-[#00a8c6] hover:shadow-md dark:border-slate-700 dark:bg-slate-900 dark:hover:border-cyan-500">
                    <span class="h-2 w-2 shrink-0 rounded-full {{ $card['dot'] }}"></span>
                    <div class="min-w-0">
                        <p class="text-xl font-bold leading-none text-slate-800 dark:text-slate-100 tabular-nums">{{ $card['value'] }}</p>
                        <p class="mt-1 text-[11px] font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400 group-hover:text-[#084c57] dark:group-hover:text-cyan-300">{{ $card['label'] }}</p>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- ===== My travel report: trend, destinations, project, latest trips ===== --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

            {{-- 12-month trend (approved trips) --}}
            <div class="min-w-0 overflow-hidden rounded-2xl border border-gray-100 bg-white p-5 shadow-sm lg:col-span-2 dark:border-slate-700 dark:bg-slate-900">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">My travel trend</h3>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-slate-400">Approved trips per month · last 12 months</p>
                    </div>
                    <p class="text-xs font-semibold text-sky-600 dark:text-sky-400">
                        {{ $travelTrendTotal }} {{ \Illuminate\Support\Str::plural('trip', $travelTrendTotal) }}
                    </p>
                </div>
                <div class="mt-4" style="height: 190px;">
                    <canvas id="myTravelTrendChart"></canvas>
                </div>
            </div>

            {{-- Where they travel most --}}
            <div class="min-w-0 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Where you travel most</h3>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-slate-400">Top destinations</p>

                @if($topDestinations->isEmpty())
                    <p class="mt-6 text-sm text-gray-400 dark:text-slate-500">No approved trips yet.</p>
                @else
                    @php $destinationMax = max(1, $topDestinations->max('count')); @endphp
                    <div class="mt-4 space-y-3">
                        @foreach($topDestinations as $destination)
                            <div>
                                <div class="flex items-baseline justify-between gap-2 text-xs">
                                    <span class="truncate font-semibold text-gray-700 dark:text-slate-200">{{ $destination['name'] }}</span>
                                    <span class="shrink-0 font-mono text-gray-500 dark:text-slate-400">{{ $destination['count'] }}</span>
                                </div>
                                <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-slate-700">
                                    <div class="h-full rounded-full bg-sky-500"
                                         style="width: {{ (int) round($destination['count'] / $destinationMax * 100) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Project split --}}
                <div class="mt-5 border-t border-gray-100 pt-4 dark:border-slate-700">
                    <p class="text-xs font-bold uppercase tracking-wide text-gray-500 dark:text-slate-400">Travelled under</p>
                    @if($projectShare->isEmpty())
                        <p class="mt-2 text-sm text-gray-400 dark:text-slate-500">—</p>
                    @else
                        <div class="mt-2 space-y-1.5">
                            @foreach($projectShare->take(4) as $share)
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="inline-flex min-w-0 items-center gap-1.5 text-gray-700 dark:text-slate-200">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-400"></span>
                                        <span class="truncate">{{ $share['name'] }}</span>
                                    </span>
                                    <span class="shrink-0 font-mono text-gray-500 dark:text-slate-400">
                                        {{ $myApproved > 0 ? (int) round($share['count'] / $myApproved * 100) : 0 }}%
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Latest travel history: last trip + next upcoming --}}
            <div class="min-w-0 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm lg:col-span-2 dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-baseline justify-between gap-2">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Latest travel history</h3>
                    <a href="{{ route('travel-requests.index') }}" class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400">All tickets →</a>
                </div>

                @if(! $latestPastTrip && ! $nextUpcomingTrip)
                    <p class="mt-4 rounded-xl bg-gray-50 px-4 py-6 text-center text-sm text-gray-500 dark:bg-slate-800/60 dark:text-slate-400">
                        No approved trips yet. Your history shows up here once a ticket is approved.
                    </p>
                @else
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        {{-- Last trip --}}
                        <div class="rounded-xl border border-gray-100 p-4 dark:border-slate-700">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-gray-400 dark:text-slate-500">Last trip</p>
                            @if($latestPastTrip)
                                <p class="mt-1.5 truncate text-sm font-bold text-gray-800 dark:text-slate-100">{{ $latestPastTrip->destination }}</p>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-slate-400">
                                    {{ \Illuminate\Support\Carbon::parse($latestPastTrip->travel_date)->format('M d, Y') }}
                                    <span class="mx-1 text-gray-300 dark:text-slate-600">·</span>
                                    {{ optional($latestPastTrip->project)->name ?? 'No project' }}
                                </p>
                                <a href="{{ route('travel-requests.show', $latestPastTrip) }}"
                                   class="mt-2 inline-block text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400">View ticket →</a>
                            @else
                                <p class="mt-2 text-sm text-gray-400 dark:text-slate-500">No past trips yet.</p>
                            @endif
                        </div>

                        {{-- Next trip --}}
                        <div class="rounded-xl border border-sky-100 bg-sky-50/50 p-4 dark:border-sky-900 dark:bg-sky-950/20">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-sky-600 dark:text-sky-400">Next trip</p>
                            @if($nextUpcomingTrip)
                                @php
                                    $daysAway = (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($nextUpcomingTrip->travel_date)->startOfDay(), false);
                                @endphp
                                <p class="mt-1.5 truncate text-sm font-bold text-gray-800 dark:text-slate-100">{{ $nextUpcomingTrip->destination }}</p>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-slate-400">
                                    {{ \Illuminate\Support\Carbon::parse($nextUpcomingTrip->travel_date)->format('M d, Y') }}
                                    <span class="mx-1 text-gray-300 dark:text-slate-600">·</span>
                                    {{ optional($nextUpcomingTrip->project)->name ?? 'No project' }}
                                </p>
                                <p class="mt-2 inline-flex items-center gap-1 rounded-full bg-sky-600 px-2 py-0.5 text-[11px] font-bold text-white">
                                    {{ $daysAway === 0 ? 'Today' : 'In ' . $daysAway . ' ' . \Illuminate\Support\Str::plural('day', $daysAway) }}
                                </p>
                            @else
                                <p class="mt-2 text-sm text-gray-400 dark:text-slate-500">Nothing scheduled.</p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- Small reminder: pending tickets waiting on others --}}
            <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Waiting for approval</h3>
                    <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                </div>
                <p class="mt-2 text-3xl font-extrabold leading-none text-slate-800 dark:text-slate-100 tabular-nums">{{ $myPending }}</p>
                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                    {{ \Illuminate\Support\Str::plural('ticket', $myPending) }} still moving through the approval chain.
                </p>
                @if($myPending > 0)
                    <a href="{{ route('travel-requests.index') }}"
                       class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[#00a8c6] hover:underline dark:text-cyan-400">
                        Track them →
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Personal trend chart --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('myTravelTrendChart');
            if (!canvas || typeof Chart === 'undefined') return;

            const labels = @json($travelTrend->pluck('label'));
            const counts = @json($travelTrend->pluck('count'));
            const peak = Math.max(1, ...counts);

            new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        data: counts,
                        backgroundColor: counts.map(value => value === 0 ? 'rgba(0,168,198,0.16)' : 'rgba(0,168,198,0.88)'),
                        borderRadius: 4,
                        maxBarThickness: 22,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.parsed.y} ${ctx.parsed.y === 1 ? 'trip' : 'trips'}`,
                            },
                        },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 10 }, color: '#94a3b8' } },
                        y: {
                            beginAtZero: true,
                            suggestedMax: peak,
                            ticks: { stepSize: 1, precision: 0, font: { size: 10 }, color: '#94a3b8' },
                            grid: { color: 'rgba(148,163,184,0.18)' },
                            border: { display: false },
                        },
                    },
                },
            });
        });
    </script>
    @endhasrole

</x-app-layout>
