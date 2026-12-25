<x-app-layout>
    <x-slot name="pageTitle">{{ !empty($isDeletedView) ? 'Deleted Requests' : 'Travel Requests' }}</x-slot>

    @php
        $isCm = Auth::user()->hasRole('commercial-director');
        $isDeleted = !empty($isDeletedView);
        $activeOutdated = (string) ($filters['outdated'] ?? '');
        $activeStatus = (string) ($filters['status'] ?? '');
        $cmView = (string) ($filters['view'] ?? '');
        $hasAdvancedFilters = !empty($filters['date_from']) || !empty($filters['date_to']) || ($isCm && $activeOutdated !== '');
        $selectableIds = ($isCm && !$isDeleted)
            ? $travelRequests->getCollection()->filter(fn ($r) => $r->archived_at === null)->pluck('id')->values()->all()
            : [];
    @endphp

    <style>
        .tr-shell {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }
        html.dark .tr-shell {
            background: #0f172a;
            border-color: #1e293b;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
        }

        /* Header */
        .tr-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px 22px;
            border-bottom: 1px solid #eef2f6;
        }
        html.dark .tr-header { border-bottom-color: #1e293b; }
        .tr-title-row { display: flex; align-items: center; gap: 10px; }
        .tr-title { font-size: 18px; font-weight: 700; color: #0f172a; letter-spacing: -0.02em; margin: 0; }
        html.dark .tr-title { color: #f8fafc; }
        .tr-count {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 2px 9px; border-radius: 999px; font-size: 12px; font-weight: 600;
            background: #f1f5f9; color: #475569; font-variant-numeric: tabular-nums;
        }
        html.dark .tr-count { background: #1e293b; color: #cbd5e1; }
        .tr-subtitle { font-size: 12.5px; color: #64748b; margin: 3px 0 0; }
        html.dark .tr-subtitle { color: #94a3b8; }

        /* Buttons — uniform height, crisp borders, cohesive palette */
        .tr-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            height: 36px; padding: 0 14px; border-radius: 8px;
            font-size: 13px; font-weight: 600; white-space: nowrap;
            text-decoration: none; cursor: pointer; transition: background 0.15s, border-color 0.15s, color 0.15s;
            border: 1px solid transparent;
        }
        .tr-btn-primary { background: #084c57; color: #ffffff; border-color: #084c57; }
        .tr-btn-primary:hover { background: #063b44; }
        .tr-btn-secondary {
            background: #ffffff; color: #334155; border-color: #cbd5e1;
        }
        .tr-btn-secondary:hover { background: #f8fafc; border-color: #94a3b8; }
        html.dark .tr-btn-secondary {
            background: #1e293b; color: #e2e8f0; border-color: #334155;
        }
        html.dark .tr-btn-secondary:hover { background: #293548; }
        .tr-btn-ghost {
            background: transparent; color: #475569; border-color: #e2e8f0;
        }
        .tr-btn-ghost:hover { background: #f1f5f9; color: #0f172a; }
        html.dark .tr-btn-ghost { color: #cbd5e1; border-color: #334155; }
        html.dark .tr-btn-ghost:hover { background: #1e293b; }
        .tr-btn-danger {
            background: #ffffff; color: #dc2626; border-color: #fecaca;
        }
        .tr-btn-danger:hover { background: #fef2f2; border-color: #f87171; }
        html.dark .tr-btn-danger { background: transparent; color: #f87171; border-color: #7f1d1d; }
        html.dark .tr-btn-danger:hover { background: rgba(127, 29, 29, 0.25); }

        .tr-btn-sm { height: 30px; padding: 0 11px; font-size: 12px; border-radius: 7px; }

        /* CM underline tabs */
        .tr-tabs {
            display: flex; align-items: center; gap: 4px;
            padding: 0 22px; border-bottom: 1px solid #eef2f6;
            overflow-x: auto; background: #ffffff;
        }
        html.dark .tr-tabs { background: #0f172a; border-bottom-color: #1e293b; }
        .tr-tab {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 11px 12px; font-size: 12.5px; font-weight: 600;
            color: #64748b; text-decoration: none; white-space: nowrap;
            border-bottom: 2px solid transparent; transition: color 0.15s, border-color 0.15s;
        }
        .tr-tab:hover { color: #0f172a; }
        html.dark .tr-tab { color: #94a3b8; }
        html.dark .tr-tab:hover { color: #f1f5f9; }
        .tr-tab.active { color: #084c57; border-bottom-color: #084c57; }
        html.dark .tr-tab.active { color: #38bdf8; border-bottom-color: #38bdf8; }
        .tr-tab-badge {
            padding: 1px 6px; border-radius: 999px; font-size: 10.5px; font-weight: 700;
            background: #e2e8f0; color: #334155; font-variant-numeric: tabular-nums;
        }
        .tr-tab.active .tr-tab-badge { background: #084c57; color: #ffffff; }
        html.dark .tr-tab-badge { background: #1e293b; color: #cbd5e1; }

        /* Unified toolbar: segmented status control + subtle scope toggles */
        .tr-toolbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 10px 14px; padding: 12px 22px;
            background: #f8fafc; border-bottom: 1px solid #eef2f6;
        }
        html.dark .tr-toolbar { background: #0b1220; border-bottom-color: #1e293b; }

        .tr-segmented {
            display: inline-flex; align-items: center; gap: 2px;
            padding: 3px; border-radius: 9px;
            background: #e9eff5; border: 1px solid #dde6ee;
            overflow-x: auto; max-width: 100%;
        }
        html.dark .tr-segmented { background: #1e293b; border-color: #334155; }
        .tr-seg-item {
            padding: 5px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;
            color: #475569; text-decoration: none; white-space: nowrap; transition: all 0.15s;
        }
        .tr-seg-item:hover { color: #0f172a; }
        html.dark .tr-seg-item { color: #94a3b8; }
        html.dark .tr-seg-item:hover { color: #f8fafc; }
        .tr-seg-item.active {
            background: #ffffff; color: #084c57;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
        }
        html.dark .tr-seg-item.active { background: #0f172a; color: #f8fafc; }

        .tr-chips { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .tr-chip {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 11px; border-radius: 7px; font-size: 12px; font-weight: 500;
            background: #ffffff; color: #475569; border: 1px solid #d5dfe8;
            text-decoration: none; white-space: nowrap; transition: all 0.15s;
        }
        .tr-chip:hover { border-color: #94a3b8; color: #0f172a; }
        html.dark .tr-chip { background: #1e293b; color: #cbd5e1; border-color: #334155; }
        html.dark .tr-chip:hover { border-color: #475569; color: #f8fafc; }
        .tr-chip.active {
            background: #084c57; color: #ffffff; border-color: #084c57; font-weight: 600;
        }
        html.dark .tr-chip.active { background: #e2e8f0; color: #0f172a; border-color: #e2e8f0; }

        /* Compact Filter Grid (no overflowing vertical stack!) */
        .tr-filter-form {
            padding: 14px 22px;
            border-bottom: 1px solid #eef2f6;
            background: #ffffff;
        }
        html.dark .tr-filter-form { background: #0f172a; border-bottom-color: #1e293b; }
        .tr-filter-grid {
            display: grid;
            grid-template-columns: minmax(210px, 1.8fr) repeat(3, minmax(120px, 1fr)) auto;
            gap: 10px;
            align-items: end;
        }
        @media (max-width: 1120px) {
            .tr-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .tr-filter-search { grid-column: 1 / -1; }
            .tr-filter-actions { grid-column: 1 / -1; justify-content: flex-end; }
        }
        @media (max-width: 600px) {
            .tr-filter-grid { grid-template-columns: 1fr; }
        }
        .tr-adv-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(140px, 210px));
            gap: 10px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed #e2e8f0;
        }
        html.dark .tr-adv-grid { border-top-color: #1e293b; }
        @media (max-width: 640px) {
            .tr-adv-grid { grid-template-columns: 1fr; }
        }

        .tr-label {
            display: block; font-size: 11px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.04em;
            color: #64748b; margin-bottom: 5px;
        }
        html.dark .tr-label { color: #94a3b8; }

        .tr-input-wrap { position: relative; }
        .tr-input-icon {
            position: absolute; left: 11px; top: 50%; transform: translateY(-50%);
            width: 16px; height: 16px; color: #94a3b8; pointer-events: none;
        }
        .tr-control {
            width: 100%; height: 36px; padding: 0 11px;
            border-radius: 8px; border: 1px solid #cbd5e1;
            background: #ffffff; color: #0f172a;
            font-size: 13px; line-height: 36px;
            outline: none; transition: border-color 0.15s, box-shadow 0.15s;
            box-sizing: border-box;
        }
        .tr-control-search { padding-left: 36px !important; }
        .tr-control:focus {
            border-color: #084c57;
            box-shadow: 0 0 0 3px rgba(8, 76, 87, 0.12);
        }
        html.dark .tr-control {
            background: #1e293b; border-color: #334155; color: #f1f5f9;
        }
        html.dark .tr-control:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
        }
        .tr-filter-actions {
            display: flex; align-items: center; gap: 8px; flex-wrap: nowrap;
        }

        /* Clean, spacious Table */
        .tr-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .tr-table {
            width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;
        }
        .tr-table thead th {
            padding: 11px 14px;
            font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
            color: #64748b; background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        html.dark .tr-table thead th {
            color: #94a3b8; background: #131e2e; border-bottom-color: #1e293b;
        }
        .tr-table tbody td {
            padding: 13px 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #1e293b;
        }
        html.dark .tr-table tbody td {
            border-bottom-color: #1e293b; color: #e2e8f0;
        }
        .tr-table tbody tr:last-child td { border-bottom: none; }
        .tr-table tbody tr { transition: background 0.12s; }
        .tr-table tbody tr:hover { background: #f8fafc; }
        html.dark .tr-table tbody tr:hover { background: rgba(30, 41, 59, 0.55); }
        .tr-row-delegated td:first-child { box-shadow: inset 3px 0 0 #d97706; }

        .tr-avatar {
            width: 32px; height: 32px; border-radius: 999px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700;
            background: #eef6f8; color: #084c57; border: 1px solid #d5e8ec;
        }
        .tr-avatar-delegated { background: #fef3c7; color: #92400e; border-color: #fde68a; }
        html.dark .tr-avatar { background: #17343c; color: #7dd3fc; border-color: #214a55; }
        html.dark .tr-avatar-delegated { background: rgba(180, 83, 9, 0.25); color: #fcd34d; border-color: rgba(217, 119, 6, 0.4); }

        .tr-primary-text { font-weight: 600; color: #0f172a; line-height: 1.3; }
        html.dark .tr-primary-text { color: #f8fafc; }
        .tr-meta-text { font-size: 11.5px; color: #64748b; line-height: 1.3; margin-top: 2px; }
        html.dark .tr-meta-text { color: #94a3b8; }

        .tr-route-line {
            display: inline-flex; align-items: center; gap: 6px;
            font-weight: 600; color: #0f172a; white-space: nowrap;
        }
        html.dark .tr-route-line { color: #f8fafc; }

        /* Single-line calm status pills */
        .tr-status {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 10px; border-radius: 999px;
            font-size: 11.5px; font-weight: 600; white-space: nowrap;
            border: 1px solid transparent;
        }
        .tr-status-dot { width: 6px; height: 6px; border-radius: 999px; flex-shrink: 0; }
        .tr-status-pending { background: #fef9c3; color: #854d0e; border-color: #fde047; }
        .tr-status-pending .tr-status-dot { background: #ca8a04; }
        .tr-status-approved { background: #dcfce7; color: #166534; border-color: #bbf7d0; }
        .tr-status-approved .tr-status-dot { background: #16a34a; }
        .tr-status-rejected { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .tr-status-rejected .tr-status-dot { background: #dc2626; }
        .tr-status-default { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
        .tr-status-default .tr-status-dot { background: #64748b; }
        html.dark .tr-status-pending { background: rgba(161, 98, 7, 0.2); color: #fde047; border-color: rgba(202, 138, 4, 0.35); }
        html.dark .tr-status-approved { background: rgba(22, 101, 52, 0.22); color: #86efac; border-color: rgba(22, 163, 74, 0.35); }
        html.dark .tr-status-rejected { background: rgba(153, 27, 27, 0.22); color: #fca5a5; border-color: rgba(220, 38, 38, 0.35); }

        .tr-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px; }
        .tr-empty { padding: 48px 20px; text-align: center; color: #64748b; }
        .tr-pager { padding: 14px 22px; border-top: 1px solid #eef2f6; }
        html.dark .tr-pager { border-top-color: #1e293b; }
    </style>

    @if($isCm)
        @include('travel_requests._cm_cleanup_popup', ['showCmCleanupGuide' => $showCmCleanupGuide ?? false])
    @endif

    <div class="space-y-4">

        @if (session('success'))
            <div class="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm px-4 py-3 rounded-xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 text-sm px-4 py-3 rounded-xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-red-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                {{ session('error') }}
            </div>
        @endif

        <div class="tr-shell"
            x-data="{
                showMoreFilters: @js($hasAdvancedFilters),
                selectedIds: [],
                allSelectableIds: @js($selectableIds),
                toggleAll(checked) {
                    this.selectedIds = checked ? [...this.allSelectableIds] : [];
                },
                toggleOne(id) {
                    if (this.selectedIds.includes(id)) {
                        this.selectedIds = this.selectedIds.filter(x => x !== id);
                    } else {
                        this.selectedIds = [...this.selectedIds, id];
                    }
                }
            }">

            {{-- Header --}}
            <div class="tr-header">
                <div>
                    <div class="tr-title-row">
                        <h2 class="tr-title">{{ $isDeleted ? 'Deleted Requests' : 'Travel Requests' }}</h2>
                        <span class="tr-count">{{ $travelRequests->total() }}</span>
                    </div>
                    <p class="tr-subtitle">
                        @if($isCm)
                            @if($isDeleted)
                                Soft-deleted requests you can restore or permanently remove.
                            @elseif($activeOutdated !== '')
                                Old unprocessed travel requests ready for review or cleanup.
                            @elseif($cmView === 'personal')
                                Your personal travel requests.
                            @elseif($cmView === 'all')
                                All travel requests across every project.
                            @elseif($activeStatus === 'approved')
                                Travel requests with approved status.
                            @elseif($activeStatus === 'rejected')
                                Travel requests with rejected status.
                            @else
                                PM-approved requests awaiting your review.
                            @endif
                        @else
                            All travel requests visible to your role.
                        @endif
                    </p>
                </div>

                <a href="{{ route('travel-requests.create') }}" class="tr-btn tr-btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4" />
                    </svg>
                    New Request
                </a>
            </div>

            {{-- Commercial Director Navigation Tabs --}}
            @if($isCm)
                <div class="tr-tabs">
                    @php
                        $cmTabs = [
                            [
                                'label' => 'Awaiting CM',
                                'url' => route('travel-requests.index'),
                                'active' => !$isDeleted && $activeOutdated === '' && $cmView === '' && $activeStatus === '',
                            ],
                            [
                                'label' => 'All Requests',
                                'url' => route('travel-requests.index', ['view' => 'all']),
                                'active' => !$isDeleted && $activeOutdated === '' && $cmView === 'all',
                            ],
                            [
                                'label' => 'Old / Outdated',
                                'url' => route('travel-requests.index', ['view' => 'all', 'outdated' => 1]),
                                'active' => !$isDeleted && $activeOutdated !== '',
                            ],
                            [
                                'label' => 'My Requests',
                                'url' => route('travel-requests.index', ['view' => 'personal']),
                                'active' => !$isDeleted && $cmView === 'personal',
                            ],
                            [
                                'label' => 'Deleted',
                                'url' => route('travel-requests.index', ['view' => 'deleted']),
                                'active' => $isDeleted,
                                'badge' => $deletedCount ?? 0,
                            ],
                        ];
                    @endphp
                    @foreach($cmTabs as $tab)
                        <a href="{{ $tab['url'] }}" class="tr-tab {{ $tab['active'] ? 'active' : '' }}">
                            <span>{{ $tab['label'] }}</span>
                            @if(isset($tab['badge']) && $tab['badge'] > 0)
                                <span class="tr-tab-badge">{{ $tab['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Unified Status Segmented Control & Scope Toggles --}}
            @if(!$isDeleted)
                <div class="tr-toolbar">
                    <div class="tr-segmented">
                        @php
                            $quickStatuses = [
                                '' => 'All',
                                'pending' => 'Pending',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                            ];
                        @endphp
                        @foreach($quickStatuses as $val => $label)
                            @php
                                $isCurrent = $val === '' ? $activeStatus === '' : $activeStatus === $val;
                                $url = $val === ''
                                    ? route('travel-requests.index', array_filter(request()->except(['status', 'page'])))
                                    : route('travel-requests.index', array_merge(request()->except(['status', 'page']), ['status' => $val]));
                            @endphp
                            <a href="{{ $url }}" class="tr-seg-item {{ $isCurrent ? 'active' : '' }}">{{ $label }}</a>
                        @endforeach
                    </div>

                    <div class="tr-chips">
                        @php
                            $isForSelf = ($filters['booking_category'] ?? '') === 'for_self';
                            $isDelegated = !empty($filters['delegated_only']);
                        @endphp
                        <a href="{{ $isForSelf ? route('travel-requests.index', array_filter(request()->except(['booking_category', 'page']))) : route('travel-requests.index', array_merge(request()->except(['booking_category', 'delegated_only', 'page']), ['booking_category' => 'for_self'])) }}"
                            class="tr-chip {{ $isForSelf ? 'active' : '' }}">
                            For Self
                        </a>
                        <a href="{{ $isDelegated ? route('travel-requests.index', array_filter(request()->except(['delegated_only', 'page']))) : route('travel-requests.index', array_merge(request()->except(['delegated_only', 'booking_category', 'page']), ['delegated_only' => 1])) }}"
                            class="tr-chip {{ $isDelegated ? 'active' : '' }}">
                            On Behalf
                        </a>
                        @hasanyrole('admin|head-office-director|commercial-director|ceo')
                            @php $isHo = !empty($filters['head_office_only']); @endphp
                            <a href="{{ $isHo ? route('travel-requests.index', array_filter(request()->except(['head_office_only', 'page']))) : route('travel-requests.index', array_merge(request()->except(['head_office_only', 'page']), ['head_office_only' => 1])) }}"
                                class="tr-chip {{ $isHo ? 'active' : '' }}">
                                Head Office
                            </a>
                        @endhasanyrole
                        @if($isCm)
                            <a href="{{ $activeOutdated !== '' ? route('travel-requests.index', array_filter(request()->except(['outdated', 'page']))) : route('travel-requests.index', array_merge(request()->except(['outdated', 'page']), ['view' => 'all', 'outdated' => 1])) }}"
                                class="tr-chip {{ $activeOutdated !== '' ? 'active' : '' }}">
                                Outdated
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Compact 1-Row Filter Grid --}}
            <form method="GET" action="{{ route('travel-requests.index') }}" class="tr-filter-form">
                @if(!empty($filters['view']))
                    <input type="hidden" name="view" value="{{ $filters['view'] }}">
                @endif
                @if(!empty($filters['delegated_only']))
                    <input type="hidden" name="delegated_only" value="1">
                @endif
                @if(!empty($filters['booking_category']))
                    <input type="hidden" name="booking_category" value="{{ $filters['booking_category'] }}">
                @endif
                @if(!empty($filters['head_office_only']))
                    <input type="hidden" name="head_office_only" value="1">
                @endif

                <div class="tr-filter-grid">
                    <div class="tr-filter-search">
                        <label class="tr-label" for="tr-keyword">Search</label>
                        <div class="tr-input-wrap">
                            <svg class="tr-input-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input id="tr-keyword" type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}"
                                placeholder="Destination, traveler..."
                                class="tr-control tr-control-search">
                        </div>
                    </div>

                    <div>
                        <label class="tr-label" for="tr-status">Stage</label>
                        <select id="tr-status" name="status" class="tr-control">
                            <option value="">All Stages</option>
                            @php
                                $statusOptions = [
                                    'pending' => 'All Pending',
                                    'pending_pm' => 'Pending PM',
                                    'pending_commercial' => 'Pending CM',
                                    'pending_hod' => 'Pending HOD',
                                    'pending_ceo' => 'Pending CEO',
                                    'approved' => 'Approved',
                                    'rejected' => 'Rejected',
                                ];
                            @endphp
                            @foreach($statusOptions as $value => $label)
                                <option value="{{ $value }}" {{ $activeStatus === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="tr-label" for="tr-project">Project</label>
                        <select id="tr-project" name="project_id" class="tr-control">
                            <option value="">All Projects</option>
                            @foreach($projects ?? [] as $project)
                                <option value="{{ $project->id }}" {{ (string) ($filters['project_id'] ?? '') === (string) $project->id ? 'selected' : '' }}>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="tr-label" for="tr-flight">Flight</label>
                        <select id="tr-flight" name="flight_type" class="tr-control">
                            <option value="">All Flights</option>
                            <option value="national" {{ ($filters['flight_type'] ?? '') === 'national' ? 'selected' : '' }}>National</option>
                            <option value="international" {{ ($filters['flight_type'] ?? '') === 'international' ? 'selected' : '' }}>International</option>
                        </select>
                    </div>

                    <div class="tr-filter-actions">
                        <button type="button" @click="showMoreFilters = !showMoreFilters" class="tr-btn tr-btn-ghost" title="Toggle date and age filters">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            Dates
                        </button>
                        <button type="submit" class="tr-btn tr-btn-primary">Filter</button>
                        <a href="{{ route('travel-requests.index', array_filter(['view' => $filters['view'] ?? null])) }}" class="tr-btn tr-btn-secondary">Reset</a>
                    </div>
                </div>

                {{-- Expandable Date & Age Filters --}}
                <div x-show="showMoreFilters" x-cloak class="tr-adv-grid">
                    <div>
                        <label class="tr-label" for="tr-from">From Date</label>
                        <input id="tr-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="tr-control">
                    </div>
                    <div>
                        <label class="tr-label" for="tr-to">To Date</label>
                        <input id="tr-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="tr-control">
                    </div>
                    @if($isCm && !$isDeleted)
                        <div>
                            <label class="tr-label" for="tr-outdated">Age / Outdated</label>
                            <select id="tr-outdated" name="outdated" class="tr-control">
                                <option value="">All Ages</option>
                                <option value="10" {{ in_array($activeOutdated, ['1', '10'], true) ? 'selected' : '' }}>10+ days old</option>
                                <option value="15" {{ $activeOutdated === '15' ? 'selected' : '' }}>15+ days (Critical)</option>
                                <option value="30" {{ $activeOutdated === '30' ? 'selected' : '' }}>30+ days old</option>
                                <option value="past_due" {{ $activeOutdated === 'past_due' ? 'selected' : '' }}>Past travel date</option>
                            </select>
                        </div>
                    @endif
                </div>
            </form>

            {{-- Bulk Soft-Delete Action Bar (CM) --}}
            @if($isCm && !$isDeleted)
                <div x-show="selectedIds.length > 0" x-cloak
                    style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 22px;background:#fef2f2;border-bottom:1px solid #fecaca;">
                    <span style="font-size:12.5px;font-weight:600;color:#991b1b;">
                        <span x-text="selectedIds.length"></span> request(s) selected
                    </span>
                    <div class="tr-actions">
                        <button type="button" @click="selectedIds = []" class="tr-btn tr-btn-secondary tr-btn-sm">Clear</button>
                        <form action="{{ route('travel-requests.bulk-destroy') }}" method="POST"
                            data-confirm-form
                            data-confirm-title="Move selected requests to Deleted requests"
                            data-confirm-message="Soft-delete the selected unprocessed requests? You can restore them later from the Deleted tab."
                            data-confirm-label="Move to Deleted">
                            @csrf
                            <template x-for="id in selectedIds" :key="id">
                                <input type="hidden" name="ticket_ids[]" :value="id">
                            </template>
                            <button type="submit" class="tr-btn tr-btn-sm" style="background:#dc2626;color:#fff;border-color:#dc2626;">
                                Delete Selected
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Streamlined Table --}}
            <div class="tr-table-wrap">
                <table class="tr-table">
                    <thead>
                        <tr>
                            @if($isCm && !$isDeleted)
                                <th style="width:36px;padding-right:4px;">
                                    @if(count($selectableIds) > 0)
                                        <input type="checkbox"
                                            class="rounded border-gray-300 text-[#084c57] focus:ring-[#084c57]"
                                            :checked="allSelectableIds.length > 0 && selectedIds.length === allSelectableIds.length"
                                            @change="toggleAll($event.target.checked)"
                                            aria-label="Select all unprocessed requests on page">
                                    @endif
                                </th>
                            @endif
                            <th style="width:44px;">#</th>
                            <th>Traveler</th>
                            <th>Route</th>
                            <th>Project</th>
                            <th>{{ $isDeleted ? 'Deleted' : 'Travel Date' }}</th>
                            <th>Status</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($travelRequests as $travelRequest)
                            @php
                                $statusMap = [
                                    'pending_pm' => ['label' => 'Pending PM', 'class' => 'tr-status-pending'],
                                    'pending_commercial' => ['label' => 'Pending CM', 'class' => 'tr-status-pending'],
                                    'pending_hod' => ['label' => 'Pending HOD', 'class' => 'tr-status-pending'],
                                    'pending_ceo' => ['label' => 'Pending CEO', 'class' => 'tr-status-pending'],
                                    'approved' => ['label' => 'Approved', 'class' => 'tr-status-approved'],
                                    'rejected' => ['label' => 'Rejected', 'class' => 'tr-status-rejected'],
                                ];
                                $st = $statusMap[$travelRequest->status] ?? ['label' => ucfirst(str_replace('_', ' ', $travelRequest->status)), 'class' => 'tr-status-default'];
                                $travelerName = $travelRequest->primaryTravelerName();
                                $initials = collect(explode(' ', trim($travelerName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                                $isDelegatedRow = $travelRequest->is_on_behalf || $travelRequest->isOnBehalfCategory();
                                $isIntl = ($travelRequest->flight_type ?? 'national') === 'international';
                                $ageDays = $travelRequest->ageDays();
                                $canRequesterDelete = !$isDeleted
                                    && $travelRequest->user_id === Auth::id()
                                    && Auth::user()->can('delete own ticket')
                                    && ($travelRequest->status === 'pending_pm'
                                        || ($travelRequest->status === 'pending_commercial'
                                            && (Auth::user()->hasAnyRole(['project-manager', 'head-office-manager']) || $travelRequest->project?->managerIsCommercialDirector())));
                                $canCmSoftDelete = !$isDeleted && $isCm && $travelRequest->archived_at === null;
                                $projectName = optional($travelRequest->project)->name ?? '—';
                                $projectCode = optional($travelRequest->project)->project_code;
                            @endphp
                            <tr class="{{ $isDelegatedRow ? 'tr-row-delegated' : '' }}">
                                @if($isCm && !$isDeleted)
                                    <td style="padding-right:4px;">
                                        @if($canCmSoftDelete)
                                            <input type="checkbox"
                                                class="rounded border-gray-300 text-[#084c57] focus:ring-[#084c57]"
                                                :checked="selectedIds.includes({{ $travelRequest->id }})"
                                                @change="toggleOne({{ $travelRequest->id }})"
                                                aria-label="Select request #{{ $travelRequest->id }}">
                                        @endif
                                    </td>
                                @endif

                                <td style="font-size:12px;color:#94a3b8;font-variant-numeric:tabular-nums;">
                                    {{ $travelRequests->firstItem() + $loop->index }}
                                </td>

                                {{-- Clean Traveler cell (no loud pill clutter, phone shown on detail view) --}}
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;min-width:170px;max-width:250px;">
                                        <span class="tr-avatar {{ $isDelegatedRow ? 'tr-avatar-delegated' : '' }}">
                                            {{ $initials ?: 'TR' }}
                                        </span>
                                        <div style="min-width:0;">
                                            <div class="tr-primary-text" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $travelerName }}">
                                                {{ $travelerName }}
                                            </div>
                                            <div class="tr-meta-text" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                                @if($isDelegatedRow)
                                                    <span style="color:#b45309;font-weight:600;">On behalf</span> · {{ $travelRequest->user?->name ?? 'User' }}
                                                @elseif($travelRequest->passenger_count > 1)
                                                    {{ $travelRequest->passenger_count }} passengers
                                                @else
                                                    For self
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Single-line Route --}}
                                <td>
                                    <div class="tr-route-line">
                                        <span>{{ $travelRequest->origin }}</span>
                                        <span style="color:#0ea5b7;font-weight:700;">→</span>
                                        <span>{{ $travelRequest->destination }}</span>
                                    </div>
                                    <div class="tr-meta-text">
                                        {{ $isIntl ? 'International' : 'National' }}
                                        @if($travelRequest->passenger_count > 1)
                                            · {{ $travelRequest->passenger_count }} pax
                                        @endif
                                    </div>
                                </td>

                                {{-- Clean Project cell --}}
                                <td style="max-width:210px;">
                                    <div class="tr-primary-text" style="font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $projectName }}">
                                        {{ $projectName }}
                                    </div>
                                    @if($projectCode)
                                        <div class="tr-meta-text" style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">
                                            {{ $projectCode }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Travel Date / Deleted Meta --}}
                                <td style="white-space:nowrap;font-variant-numeric:tabular-nums;">
                                    @if($isDeleted)
                                        <div class="tr-primary-text" style="font-weight:500;">
                                            {{ optional($travelRequest->deleted_at)->format('M d, Y') ?? '—' }}
                                        </div>
                                        <div class="tr-meta-text">
                                            By {{ optional($travelRequest->deletedBy)->name ?? 'Unknown' }}
                                        </div>
                                    @else
                                        <div class="tr-primary-text" style="font-weight:500;">
                                            {{ \Carbon\Carbon::parse($travelRequest->travel_date)->format('M d, Y') }}
                                        </div>
                                        @if($travelRequest->return_date)
                                            <div class="tr-meta-text">
                                                Return {{ \Carbon\Carbon::parse($travelRequest->return_date)->format('M d') }}
                                            </div>
                                        @elseif($isCm && $travelRequest->archived_at === null && $ageDays >= 10)
                                            <div class="tr-meta-text" style="color:{{ $ageDays > 15 ? '#dc2626' : '#b45309' }};font-weight:600;">
                                                {{ $ageDays }}d unprocessed
                                            </div>
                                        @endif
                                    @endif
                                </td>

                                {{-- Single-line calm Status Pill --}}
                                <td style="white-space:nowrap;">
                                    <span class="tr-status {{ $st['class'] }}">
                                        <span class="tr-status-dot"></span>
                                        {{ $st['label'] }}
                                    </span>
                                </td>

                                {{-- Unified Actions --}}
                                <td style="text-align:right;white-space:nowrap;">
                                    <div class="tr-actions">
                                        @if($isDeleted)
                                            <form action="{{ route('travel-requests.restore', $travelRequest->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="tr-btn tr-btn-secondary tr-btn-sm">Restore</button>
                                            </form>
                                            <form action="{{ route('travel-requests.force-delete', $travelRequest->id) }}" method="POST"
                                                class="inline" data-confirm-form
                                                data-confirm-title="Permanently delete travel request"
                                                data-confirm-message="Permanently remove request #{{ $travelRequest->id }}? This cannot be undone."
                                                data-confirm-label="Delete Forever">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="tr-btn tr-btn-danger tr-btn-sm">Delete Forever</button>
                                            </form>
                                        @else
                                            <a href="{{ route('travel-requests.show', $travelRequest) }}" class="tr-btn tr-btn-secondary tr-btn-sm">
                                                View
                                            </a>
                                            @if($travelRequest->user_id === Auth::id() && Auth::user()->can('edit own ticket') && ($travelRequest->status === 'pending_pm' || $travelRequest->status === 'pending_commercial'))
                                                <a href="{{ route('travel-requests.edit', $travelRequest) }}" class="tr-btn tr-btn-ghost tr-btn-sm">
                                                    Edit
                                                </a>
                                            @endif
                                            @if($canRequesterDelete || $canCmSoftDelete)
                                                <form action="{{ route('travel-requests.destroy', $travelRequest) }}" method="POST"
                                                    class="inline" data-confirm-form
                                                    data-confirm-title="{{ $canCmSoftDelete ? 'Move to Deleted requests' : 'Delete travel request' }}"
                                                    data-confirm-message="{{ $canCmSoftDelete ? 'Soft-delete this unprocessed request? You can restore it anytime from the Deleted tab.' : 'Are you sure you want to delete this travel request? This cannot be undone.' }}"
                                                    data-confirm-label="{{ $canCmSoftDelete ? 'Move to Deleted' : 'Delete' }}">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="tr-btn tr-btn-danger tr-btn-sm">Delete</button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($isCm && !$isDeleted) ? 8 : 7 }}" class="tr-empty">
                                    <div style="font-size:14px;font-weight:600;color:#334155;">
                                        {{ $isDeleted ? 'No deleted requests' : 'No travel requests found' }}
                                    </div>
                                    <div style="font-size:12.5px;color:#94a3b8;margin-top:4px;">
                                        {{ $isDeleted ? 'Unprocessed requests removed by the Commercial Director appear here.' : 'Try adjusting your filters or create a new travel request.' }}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($travelRequests->hasPages())
                <div class="tr-pager">
                    {{ $travelRequests->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
