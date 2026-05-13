<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-rose-600 dark:text-rose-400">Calendar</p>
                <h3 class="mt-2 text-lg font-semibold text-gray-950 dark:text-white">Holidays this month</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $showPersonalStatus ? 'Official holidays with your request status when available.' : 'Keep the month in view without leaving the dashboard.' }}
                </p>
            </div>
        </div>

        @if ($items->isEmpty())
            <div class="mt-6 rounded-2xl border border-dashed border-gray-300 px-4 py-8 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                No holidays registered for this month.
            </div>
        @else
            <div class="mt-6 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($items as $item)
                    <a class="rounded-2xl border px-4 py-4 transition hover:shadow-sm {{ $item['is_upcoming'] ? 'border-rose-200 bg-rose-50/70 hover:bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10 dark:hover:bg-rose-500/15' : 'border-gray-200 bg-white/80 hover:border-gray-300 dark:border-white/10 dark:bg-white/5 dark:hover:border-white/20' }}" href="{{ $item['url'] }}" wire:navigate>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $item['name'] }}</p>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $item['date']->format('l, M j') }}</p>
                            </div>
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item['is_movable'] ? 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300' : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300' }}">
                                {{ $item['is_movable'] ? 'Movable' : 'Fixed' }}
                            </span>
                        </div>

                        @if ($showPersonalStatus && filled($item['request_status']))
                            <div class="mt-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                    {{ match ($item['request_tone']) {
                                        'success' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                                        'warning' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                                        'danger' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                                        'primary' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
                                        default => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
                                    } }}">
                                    {{ $item['request_status'] }}
                                </span>
                            </div>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
