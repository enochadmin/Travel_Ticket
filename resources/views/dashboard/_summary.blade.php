<div class="mx-auto max-w-4xl space-y-6">

    <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
        <div class="px-6 py-6 sm:px-8" style="background:linear-gradient(135deg,#053841 0%,#084c57 55%,#00a8c6 100%);">
            <p class="text-xs font-semibold uppercase tracking-[0.2em]" style="color:#a5f3fc;">Dashboard</p>
            <h2 class="mt-2 text-2xl font-bold text-white sm:text-3xl">{{ $dashboardTitle }}</h2>
            <p class="mt-2 text-sm max-w-2xl" style="color:#cffafe;">{{ $dashboardSubtitle }}</p>
            <p class="mt-3 text-sm" style="color:#ecfeff;">
                {{ $totalRequests }} total request{{ $totalRequests === 1 ? '' : 's' }} ·
                Open <span class="font-semibold text-white">Reports</span> in the sidebar for detailed analysis and exports.
            </p>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <a href="{{ route('travel-requests.index', ['status' => 'approved']) }}"
           class="group rounded-2xl border border-slate-200 bg-white dark:bg-slate-900 dark:border-slate-700 p-6 hover:shadow-md hover:border-[#00a8c6] dark:hover:border-cyan-500 transition-all duration-200 cursor-pointer">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 group-hover:text-[#084c57] dark:group-hover:text-cyan-300">Approved</p>
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
            </div>
            <p class="mt-3 text-4xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $approved }}</p>
        </a>
        <a href="{{ route('travel-requests.index', ['status' => 'pending']) }}"
           class="group rounded-2xl border border-slate-200 bg-white dark:bg-slate-900 dark:border-slate-700 p-6 hover:shadow-md hover:border-[#00a8c6] dark:hover:border-cyan-500 transition-all duration-200 cursor-pointer">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 group-hover:text-[#084c57] dark:group-hover:text-cyan-300">Pending</p>
                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
            </div>
            <p class="mt-3 text-4xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $pending }}</p>
        </a>
        <a href="{{ route('travel-requests.index', ['status' => 'rejected']) }}"
           class="group rounded-2xl border border-slate-200 bg-white dark:bg-slate-900 dark:border-slate-700 p-6 hover:shadow-md hover:border-[#00a8c6] dark:hover:border-cyan-500 transition-all duration-200 cursor-pointer">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 group-hover:text-[#084c57] dark:group-hover:text-cyan-300">Rejected</p>
                <span class="h-2 w-2 rounded-full bg-rose-500"></span>
            </div>
            <p class="mt-3 text-4xl font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">{{ $rejected }}</p>
        </a>
    </div>

    <div class="rounded-2xl border border-gray-100 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm">
        <h3 class="text-base font-bold text-gray-800 dark:text-slate-100">Request Status Overview</h3>
        <p class="text-sm text-gray-500 dark:text-slate-400 mt-1 mb-4">Approved vs pending vs rejected</p>
        <div class="mx-auto max-w-md" style="height: 280px;">
            <canvas id="{{ $summaryChartId }}"></canvas>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById(@json($summaryChartId));
        if (!ctx) return;

        const isDark = document.documentElement.classList.contains('dark');
        new Chart(ctx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Approved', 'Pending', 'Rejected'],
                datasets: [{
                    data: [{{ $approved }}, {{ $pending }}, {{ $rejected }}],
                    backgroundColor: ['#00a8c6', '#f59e0b', '#64748b'],
                    borderColor: isDark ? '#0b1220' : '#ffffff',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: isDark ? '#cbd5e1' : '#4b5563', font: { size: 12 } }
                    }
                }
            }
        });
    });
</script>
