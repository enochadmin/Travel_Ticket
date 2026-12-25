@if(!empty($showCmCleanupGuide))
    <div x-data="{
            open: true,
            saving: false,
            async dismissOnly() {
                if (this.saving) return;
                this.saving = true;
                this.open = false;
                try {
                    await fetch(@js(route('travel-requests.cm-guide-seen')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({}),
                    });
                } catch (_) {
                    // Non-blocking dismiss.
                } finally {
                    this.saving = false;
                }
            }
        }"
        x-show="open"
        x-cloak
        @keydown.escape.window="if (open) dismissOnly()"
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cm-cleanup-guide-title">
        <div class="fixed inset-0 bg-slate-950/65 backdrop-blur-sm" @click="dismissOnly()"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-6 py-5 dark:border-slate-800">
                    <div class="flex items-start gap-3.5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:ring-amber-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                New Feature
                            </p>
                            <h3 id="cm-cleanup-guide-title" class="mt-0.5 text-base font-bold text-slate-900 dark:text-slate-100">
                                You can now remove Old (unprocessed) requests
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="space-y-3 px-6 py-5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    <p>
                        Keep your Role's queue focused by filtering outdated, unprocessed travel requests and soft-deleting them individually or in bulk.
                    </p>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                        <ul class="space-y-1.5">
                            <li>• Filter by age (<strong>10+ days</strong>, <strong>15+ days</strong>, <strong>30+ days</strong>, or <strong>Past travel date</strong>).</li>
                            <li>• Removed items are safely moved to the new <strong>Deleted requests</strong> tab where you can review or restore them anytime.</li>
                        </ul>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50/80 px-6 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                    <button type="button"
                        @click="dismissOnly()"
                        :disabled="saving"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                        Got it
                    </button>
                    <form method="POST" action="{{ route('travel-requests.cm-guide-seen') }}" class="inline">
                        @csrf
                        <input type="hidden" name="redirect_to" value="{{ route('travel-requests.index', ['view' => 'all', 'outdated' => 1]) }}">
                        <button type="submit"
                            class="rounded-xl px-4 py-2 text-xs font-semibold text-white transition hover:opacity-95"
                            style="background-color:#084c57;">
                            Filter Old Requests →
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif
