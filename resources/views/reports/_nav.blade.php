@php
    $navQuery = request()->only(['project_id', 'status', 'destination', 'purpose', 'start_date', 'end_date', 'head_office_only', 'city_field']);
@endphp

<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 px-4 py-3 shadow-sm flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex flex-wrap gap-1.5">
        <a href="{{ route('reports.index', $navQuery) }}"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('reports.index') ? 'text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
            @if(request()->routeIs('reports.index')) style="background: linear-gradient(135deg,#053841,#00a8c6);" @endif>
            Travel Requests
        </a>
        @hasanyrole('admin|commercial-director|project-manager')
        <a href="{{ route('reports.most-traveled-cities', $navQuery) }}"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('reports.most-traveled-cities') ? 'text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
            @if(request()->routeIs('reports.most-traveled-cities')) style="background: linear-gradient(135deg,#053841,#00a8c6);" @endif>
            Most Requested Cities
        </a>
        @endhasanyrole
        @hasanyrole('admin|commercial-director|head-office-director|ceo')
        <a href="{{ route('reports.most-requested-projects', $navQuery) }}"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('reports.most-requested-projects') ? 'text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
            @if(request()->routeIs('reports.most-requested-projects')) style="background: linear-gradient(135deg,#053841,#00a8c6);" @endif>
            Most Requested Projects
        </a>
        @endhasanyrole
        @hasanyrole('admin|commercial-director')
        <a href="{{ route('reports.travel-trend-analysis', $navQuery) }}"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('reports.travel-trend-analysis') ? 'text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
            @if(request()->routeIs('reports.travel-trend-analysis')) style="background: linear-gradient(135deg,#053841,#00a8c6);" @endif>
            Travel Trends
        </a>
        <a href="{{ route('reports.frequent-travelers', $navQuery) }}"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ request()->routeIs('reports.frequent-travelers') ? 'text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
            @if(request()->routeIs('reports.frequent-travelers')) style="background: linear-gradient(135deg,#053841,#00a8c6);" @endif>
            Frequent Travelers
        </a>
        @endhasanyrole
    </div>

    @if(!empty($scopeLabel))
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-cyan-50 dark:bg-cyan-950/50 text-[#084c57] dark:text-cyan-300 border border-cyan-200/70 dark:border-cyan-800/60">
            {{ $scopeLabel }}
        </span>
    @endif
</div>
