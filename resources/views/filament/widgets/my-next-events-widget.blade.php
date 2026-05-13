<x-filament-widgets::widget>
    <x-filament::section>
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600 dark:text-blue-400">Next up</p>
            <h3 class="mt-2 text-lg font-semibold text-gray-950 dark:text-white">My next events</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">What is coming up in your schedule, without extra noise.</p>
        </div>

        @if ($items->isEmpty())
            <div class="mt-6 rounded-2xl border border-dashed border-gray-300 px-4 py-8 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                No upcoming personal events right now.
            </div>
        @else
            <div class="mt-6 space-y-3">
                @foreach ($items as $item)
                    <a class="flex items-center justify-between gap-4 rounded-2xl border border-gray-200 px-4 py-3 transition hover:border-blue-200 hover:bg-blue-50/60 dark:border-white/10 dark:hover:border-blue-500/30 dark:hover:bg-blue-500/10" href="{{ $item['url'] }}" wire:navigate>
                        <div class="flex items-center gap-3">
                            <div class="rounded-2xl bg-gray-100 p-2 text-gray-600 dark:bg-white/10 dark:text-gray-300">
                                <x-filament::icon :icon="$item['icon']" class="fi-size-5" />
                            </div>
                            <div>
                                <p class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</p>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $item['subtitle'] }}</p>
                            </div>
                        </div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $item['date']->format('M j') }}</p>
                    </a>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
