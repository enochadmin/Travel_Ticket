<x-app-layout>
    <x-slot name="pageTitle">{{ $project->name }}</x-slot>

    @php
        $statusMap = [
            'active' => ['label' => 'Active', 'dot' => 'bg-emerald-400', 'color' => 'bg-emerald-500/20 text-emerald-100 border-emerald-300/30'],
            'on-hold' => ['label' => 'On Hold', 'dot' => 'bg-amber-400', 'color' => 'bg-amber-500/20 text-amber-100 border-amber-300/30'],
            'completed' => ['label' => 'Completed', 'dot' => 'bg-cyan-300', 'color' => 'bg-cyan-500/20 text-cyan-100 border-cyan-300/30'],
            'cancelled' => ['label' => 'Cancelled', 'dot' => 'bg-rose-400', 'color' => 'bg-rose-500/20 text-rose-100 border-rose-300/30'],
        ];
        $s = $statusMap[$project->status] ?? ['label' => ucfirst($project->status), 'dot' => 'bg-slate-300', 'color' => 'bg-white/15 text-white border-white/20'];
        $tickets = $project->travelRequests->sortByDesc('created_at')->values();
        $avatarColors = ['#084c57', '#00a8c6', '#0e7490', '#0284c7', '#059669', '#0f766e', '#2563eb', '#4f46e5'];
    @endphp

    <div class="max-w-6xl mx-auto space-y-6">

        @if (session('success'))
            <div class="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm px-5 py-3 rounded-xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ session('success') }}
            </div>
        @endif

        {{-- Project Overview Hero Banner --}}
        <div class="rounded-2xl overflow-hidden shadow-sm border border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="px-6 py-6 sm:px-8 text-white" style="background: linear-gradient(135deg, #053841 0%, #084c57 58%, #00a8c6 100%);">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap mb-2">
                            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-white/15 text-cyan-100">
                                {{ $project->discipline ?? 'Project' }}
                            </span>
                            @if($project->project_code)
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-mono bg-white/10 text-cyan-100">
                                    {{ $project->project_code }}
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $s['color'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $s['dot'] }}"></span>
                                {{ $s['label'] }}
                            </span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $project->name }}</h2>
                        <div class="mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-cyan-100/90">
                            <span>Location: <strong class="text-white">{{ $project->location ?? '—' }}{{ $project->region ? ' (' . $project->region . ')' : '' }}</strong></span>
                            <span>Manager: <strong class="text-white">{{ optional($project->manager)->name ?? 'Commercial Director' }}</strong></span>
                            @if($project->start_date)
                                <span>Timeline: <strong class="text-white">{{ $project->start_date->format('M d, Y') }} → {{ $project->end_date?->format('M d, Y') ?? 'Ongoing' }}</strong></span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        @hasanyrole('admin|head-office-director|commercial-director|ceo')
                            <a href="{{ route('projects.edit', $project) }}"
                                class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-semibold border border-white/20 transition">
                                Edit Project
                            </a>
                            <a href="{{ route('projects.index') }}"
                                class="px-4 py-2 rounded-xl bg-white text-[#084c57] text-xs font-bold hover:bg-cyan-50 transition">
                                All Projects
                            </a>
                        @endhasanyrole
                    </div>
                </div>
            </div>

            {{-- KPI Summary Strip --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 dark:divide-slate-800">
                <div class="p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Tickets</p>
                    <p class="text-2xl font-extrabold text-gray-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total_requests'] ?? 0 }}</p>
                </div>
                <div class="p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Pending PM</p>
                    <p class="text-2xl font-extrabold text-amber-700 dark:text-amber-300 mt-1 tabular-nums">{{ $stats['pending_pm'] ?? 0 }}</p>
                </div>
                <div class="p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">Pending Comm.</p>
                    <p class="text-2xl font-extrabold text-purple-700 dark:text-purple-300 mt-1 tabular-nums">{{ $stats['pending_commercial'] ?? 0 }}</p>
                </div>
                <div class="p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Approved</p>
                    <p class="text-2xl font-extrabold text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums">{{ $stats['approved'] ?? 0 }}</p>
                </div>
                <div class="p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Rejected</p>
                    <p class="text-2xl font-extrabold text-rose-700 dark:text-rose-300 mt-1 tabular-nums">{{ $stats['rejected'] ?? 0 }}</p>
                </div>
                <div class="p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#00a8c6]">Members</p>
                    <p class="text-2xl font-extrabold text-[#084c57] dark:text-cyan-300 mt-1 tabular-nums">{{ $project->members->count() }}</p>
                </div>
            </div>
        </div>

        {{-- Mini Report: Tickets per Month / Quarter / Year + Project Members --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- Mini Report Chart & Period Breakdown --}}
            <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden"
                x-data="{
                    period: 'monthly',
                    reportData: @js($periodReport),
                    chartInstance: null,
                    init() {
                        this.$nextTick(() => this.renderChart());
                    },
                    switchPeriod(p) {
                        this.period = p;
                        this.$nextTick(() => this.renderChart());
                    },
                    currentItems() {
                        return this.reportData[this.period] || [];
                    },
                    renderChart() {
                        const canvas = this.$refs.projectReportCanvas;
                        if (!canvas || typeof Chart === 'undefined') return;
                        const items = this.currentItems();
                        const isDark = document.documentElement.classList.contains('dark');
                        const textColor = isDark ? '#cbd5e1' : '#64748b';
                        const gridColor = isDark ? '#1e293b' : '#f1f5f9';

                        if (this.chartInstance) {
                            this.chartInstance.destroy();
                        }

                        this.chartInstance = new Chart(canvas.getContext('2d'), {
                            type: 'bar',
                            data: {
                                labels: items.map(i => i.label),
                                datasets: [
                                    {
                                        label: 'Total Tickets',
                                        data: items.map(i => i.total),
                                        backgroundColor: '#00a8c6',
                                        borderRadius: 6,
                                        maxBarThickness: 28,
                                    },
                                    {
                                        label: 'Approved',
                                        data: items.map(i => i.approved),
                                        backgroundColor: '#10b981',
                                        borderRadius: 6,
                                        maxBarThickness: 28,
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: { color: textColor, usePointStyle: true, boxWidth: 8 }
                                    }
                                },
                                scales: {
                                    x: { grid: { display: false }, ticks: { color: textColor } },
                                    y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } }
                                }
                            }
                        });
                    }
                }">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Project Ticket Analytics</h3>
                        <p class="text-xs text-gray-400">Ticket volume & approvals for {{ $periodReport['year'] }}</p>
                    </div>
                    <div class="inline-flex p-0.5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700">
                        <button type="button" @click="switchPeriod('monthly')"
                            class="px-3 py-1 rounded-lg text-xs font-semibold transition"
                            :class="period === 'monthly' ? 'bg-white dark:bg-slate-700 text-gray-800 dark:text-slate-100 shadow-sm' : 'text-gray-500 dark:text-slate-400'">
                            Month
                        </button>
                        <button type="button" @click="switchPeriod('quarterly')"
                            class="px-3 py-1 rounded-lg text-xs font-semibold transition"
                            :class="period === 'quarterly' ? 'bg-white dark:bg-slate-700 text-gray-800 dark:text-slate-100 shadow-sm' : 'text-gray-500 dark:text-slate-400'">
                            Quarter
                        </button>
                        <button type="button" @click="switchPeriod('yearly')"
                            class="px-3 py-1 rounded-lg text-xs font-semibold transition"
                            :class="period === 'yearly' ? 'bg-white dark:bg-slate-700 text-gray-800 dark:text-slate-100 shadow-sm' : 'text-gray-500 dark:text-slate-400'">
                            Year
                        </button>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    <div style="height: 230px;">
                        <canvas x-ref="projectReportCanvas"></canvas>
                    </div>

                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                        <template x-for="item in currentItems()" :key="item.label">
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/70 px-3 py-2">
                                <p class="text-[11px] font-bold text-gray-500 dark:text-slate-400" x-text="item.label"></p>
                                <p class="text-sm font-extrabold text-gray-800 dark:text-slate-100 tabular-nums mt-0.5">
                                    <span x-text="item.total"></span>
                                    <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400" x-text="'(' + item.approved + ' ok)'"></span>
                                </p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Project Members (Read-Only Roster) --}}
            <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-slate-100">Project Members</h3>
                        <p class="text-xs text-gray-400">{{ $project->members->count() }} assigned team members</p>
                    </div>
                </div>

                <div class="p-4 max-h-[380px] overflow-y-auto divide-y divide-gray-100 dark:divide-slate-800">
                    @forelse($project->members as $member)
                        @php
                            $parts = collect(explode(' ', trim($member->name)))->filter();
                            $initials = $parts->map(fn($part) => \Illuminate\Support\Str::substr($part, 0, 1))->take(2)->implode('');
                            $color = $avatarColors[$loop->index % count($avatarColors)];
                            $roleName = ucwords(str_replace('-', ' ', $member->roles->first()?->name ?? 'user'));
                        @endphp
                        <div class="py-3 px-2 flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full flex items-center justify-center text-white font-bold text-xs flex-shrink-0"
                                style="background:{{ $color }};">
                                {{ strtoupper($initials ?: \Illuminate\Support\Str::substr($member->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-semibold text-gray-800 dark:text-slate-100 truncate">{{ $member->name }}</p>
                                    @if((int) $member->id === (int) $project->manager_id)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-cyan-50 text-[#084c57] dark:bg-cyan-950 dark:text-cyan-300">Manager</span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-400 truncate">{{ $roleName }} • {{ $member->email }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-gray-400">No members assigned to this project yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Project Ticket Details Table --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden"
            x-data="{ statusFilter: 'all', searchQuery: '' }">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-slate-100">Project Ticket Details</h3>
                    <p class="text-xs text-gray-400">{{ $tickets->count() }} total travel tickets raised under this project</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <input type="search" x-model="searchQuery" placeholder="Filter traveler or route..."
                        class="rounded-xl border border-gray-200 dark:border-slate-700 px-3 py-1.5 text-xs focus:ring-2 focus:ring-cyan-400 outline-none">
                    <select x-model="statusFilter"
                        class="rounded-xl border border-gray-200 dark:border-slate-700 px-3 py-1.5 text-xs">
                        <option value="all">All Statuses</option>
                        <option value="pending_pm">Pending PM</option>
                        <option value="pending_commercial">Pending Commercial</option>
                        <option value="pending_ceo">Pending CEO</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
            </div>

            @if($tickets->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800/70 text-left text-[11px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-100 dark:border-slate-800">
                                <th class="px-5 py-3.5">Traveler</th>
                                <th class="px-5 py-3.5">Route</th>
                                <th class="px-5 py-3.5">Travel Date</th>
                                <th class="px-5 py-3.5">Purpose</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                            @foreach($tickets as $req)
                                @php
                                    $map = [
                                        'pending_pm' => ['label' => 'Pending PM', 'color' => 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-950/40 dark:text-yellow-300 dark:border-yellow-800/60'],
                                        'pending_commercial' => ['label' => 'Pending Commercial', 'color' => 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-950/40 dark:text-yellow-300 dark:border-yellow-800/60'],
                                        'pending_ceo' => ['label' => 'Pending CEO', 'color' => 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-950/40 dark:text-yellow-300 dark:border-yellow-800/60'],
                                        'approved' => ['label' => 'Approved', 'color' => 'bg-green-100 text-green-700 border-green-200 dark:bg-green-950/40 dark:text-green-300 dark:border-green-800/60'],
                                        'rejected' => ['label' => 'Rejected', 'color' => 'bg-red-100 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-800/60'],
                                    ];
                                    $rs = $map[$req->status] ?? ['label' => ucfirst(str_replace('_', ' ', $req->status)), 'color' => 'bg-gray-100 text-gray-800 border-gray-200'];
                                    $tName = $req->primaryTravelerName();
                                    $searchHaystack = strtolower($tName . ' ' . $req->origin . ' ' . $req->destination . ' ' . $req->purpose);
                                @endphp
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition {{ $req->is_on_behalf ? 'border-l-4 border-l-amber-400' : '' }}"
                                    x-show="(statusFilter === 'all' || statusFilter === @js($req->status)) && (searchQuery.trim() === '' || @js($searchHaystack).includes(searchQuery.trim().toLowerCase()))">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-semibold text-gray-800 dark:text-slate-100">{{ $tName }}</span>
                                            @if($req->is_on_behalf || $req->isOnBehalfCategory())
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">On Behalf</span>
                                            @elseif($req->isForSelf())
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-teal-50 text-[#084c57] border border-teal-200 dark:bg-teal-900/50 dark:text-teal-200 dark:border-teal-700">For Self</span>
                                            @endif
                                        </div>
                                        @if($req->phone_number)
                                            <p class="text-xs text-gray-400 mt-0.5">{{ $req->phone_number }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 font-semibold text-gray-800 dark:text-slate-100">
                                        {{ $req->origin }} → {{ $req->destination }}
                                        <span class="block text-[11px] font-normal text-gray-400 capitalize">{{ $req->flight_type ?? 'national' }} • {{ $req->passenger_count }} pax</span>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-600 dark:text-slate-300 tabular-nums whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($req->travel_date)->format('M d, Y') }}
                                        @if($req->return_date)
                                            <span class="block text-gray-400">→ {{ \Carbon\Carbon::parse($req->return_date)->format('M d, Y') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-600 dark:text-slate-300 max-w-[220px] truncate" title="{{ $req->purpose }}">
                                        {{ $req->purpose }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium border {{ $rs['color'] }}">
                                            {{ $rs['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('travel-requests.show', $req) }}"
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold text-[#084c57] dark:text-cyan-300 bg-cyan-50/80 dark:bg-cyan-950/40 hover:bg-cyan-100 dark:hover:bg-cyan-900/50 transition">
                                            {{ $req->status === 'pending_pm' ? 'Review' : 'View' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-10 text-center text-gray-400">
                    <p class="text-sm font-semibold text-gray-600 dark:text-slate-300">No travel tickets found for this project.</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
