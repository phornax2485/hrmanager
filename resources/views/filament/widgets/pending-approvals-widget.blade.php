<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-600 dark:text-amber-400">Action queue</p>
                <h3 class="mt-2 text-lg font-semibold text-gray-950 dark:text-white">Pending approvals</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">The items that need a decision first.</p>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-right dark:border-amber-500/20 dark:bg-amber-500/10">
                <p class="text-xs uppercase tracking-[0.2em] text-amber-700 dark:text-amber-300">Total</p>
                <p class="mt-1 text-2xl font-semibold text-amber-900 dark:text-amber-100">{{ $total }}</p>
            </div>
        </div>

        <div class="mt-6 grid gap-4 xl:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 bg-white/80 p-4 shadow-sm dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Vacation requests</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Pending review</p>
                    </div>
                    <a class="text-xs font-medium text-amber-700 hover:text-amber-600 dark:text-amber-300 dark:hover:text-amber-200" href="{{ \App\Filament\Resources\VacationRequests\VacationRequestResource::getUrl(panel: 'admin') }}" wire:navigate>
                        Open queue
                    </a>
                </div>

                @if ($vacationItems->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-gray-300 px-4 py-6 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                        No vacation approvals waiting right now.
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($vacationItems as $item)
                            <a class="block rounded-2xl border border-gray-200 px-4 py-3 transition hover:border-amber-200 hover:bg-amber-50/70 dark:border-white/10 dark:hover:border-amber-500/30 dark:hover:bg-amber-500/10" href="{{ $item['url'] }}" wire:navigate>
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <p class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</p>
                                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $item['subtitle'] }}</p>
                                    </div>
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                        Review
                                    </span>
                                </div>
                                <p class="mt-2 text-xs uppercase tracking-[0.16em] text-gray-400 dark:text-gray-500">{{ $item['meta'] }}</p>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white/80 p-4 shadow-sm dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Holiday move requests</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Requested dates waiting for review</p>
                    </div>
                    <a class="text-xs font-medium text-sky-700 hover:text-sky-600 dark:text-sky-300 dark:hover:text-sky-200" href="{{ \App\Filament\Resources\HolidayRequests\HolidayRequestResource::getUrl(panel: 'admin') }}" wire:navigate>
                        Open queue
                    </a>
                </div>

                @if ($holidayItems->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-gray-300 px-4 py-6 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                        No holiday approvals waiting right now.
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($holidayItems as $item)
                            <a class="block rounded-2xl border border-gray-200 px-4 py-3 transition hover:border-sky-200 hover:bg-sky-50/70 dark:border-white/10 dark:hover:border-sky-500/30 dark:hover:bg-sky-500/10" href="{{ $item['url'] }}" wire:navigate>
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <p class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</p>
                                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $item['subtitle'] }}</p>
                                    </div>
                                    <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-medium text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">
                                        Review
                                    </span>
                                </div>
                                <p class="mt-2 text-xs uppercase tracking-[0.16em] text-gray-400 dark:text-gray-500">{{ $item['meta'] }}</p>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
