<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-violet-600 dark:text-violet-400">Recent activity</p>
                <h3 class="mt-2 text-lg font-semibold text-gray-950 dark:text-white">My latest requests</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Recent statuses from both vacations and holiday moves.</p>
            </div>
        </div>

        <div class="mt-6 grid gap-4 xl:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 bg-white/80 p-4 shadow-sm dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Vacations</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Your latest vacation requests</p>
                    </div>
                    <a class="text-xs font-medium text-violet-700 hover:text-violet-600 dark:text-violet-300 dark:hover:text-violet-200" href="{{ \App\Filament\Resources\VacationRequests\VacationRequestResource::getUrl(panel: 'employee') }}" wire:navigate>
                        View all
                    </a>
                </div>

                @if ($vacationItems->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-gray-300 px-4 py-6 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                        No vacation requests yet.
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($vacationItems as $item)
                            <a class="block rounded-2xl border border-gray-200 px-4 py-3 transition hover:border-violet-200 hover:bg-violet-50/60 dark:border-white/10 dark:hover:border-violet-500/30 dark:hover:bg-violet-500/10" href="{{ $item['url'] }}" wire:navigate>
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</p>
                                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $item['meta'] }}</p>
                                    </div>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                        {{ match ($item['tone']) {
                                            'success' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                                            'warning' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                                            'danger' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                                            'primary' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
                                            default => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
                                        } }}">
                                        {{ $item['status'] }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white/80 p-4 shadow-sm dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Holiday moves</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Your latest holiday changes</p>
                    </div>
                    <a class="text-xs font-medium text-sky-700 hover:text-sky-600 dark:text-sky-300 dark:hover:text-sky-200" href="{{ \App\Filament\Resources\Holidays\HolidayResource::getUrl(panel: 'employee') }}" wire:navigate>
                        View all
                    </a>
                </div>

                @if ($holidayItems->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-gray-300 px-4 py-6 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                        No holiday move requests yet.
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($holidayItems as $item)
                            <a class="block rounded-2xl border border-gray-200 px-4 py-3 transition hover:border-sky-200 hover:bg-sky-50/60 dark:border-white/10 dark:hover:border-sky-500/30 dark:hover:bg-sky-500/10" href="{{ $item['url'] }}" wire:navigate>
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</p>
                                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $item['meta'] }}</p>
                                    </div>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                        {{ match ($item['tone']) {
                                            'success' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                                            'warning' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                                            'danger' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                                            'primary' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
                                            default => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
                                        } }}">
                                        {{ $item['status'] }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
