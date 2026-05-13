<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-emerald-600 dark:text-emerald-400">Today</p>
                <h3 class="mt-2 text-lg font-semibold text-gray-950 dark:text-white">Who is away right now</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Approved vacations and confirmed holiday days for today.</p>
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-right dark:border-emerald-500/20 dark:bg-emerald-500/10">
                <p class="text-xs uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-300">Employees</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-900 dark:text-emerald-100">{{ $total }}</p>
            </div>
        </div>

        @if ($items->isEmpty())
            <div class="mt-6 rounded-2xl border border-dashed border-gray-300 px-4 py-8 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                No absences recorded for today.
            </div>
        @else
            <div class="mt-6 space-y-3">
                @foreach ($items as $item)
                    <a class="flex items-center justify-between gap-4 rounded-2xl border border-gray-200 px-4 py-3 transition hover:border-emerald-200 hover:bg-emerald-50/60 dark:border-white/10 dark:hover:border-emerald-500/30 dark:hover:bg-emerald-500/10" href="{{ $item['url'] }}" wire:navigate>
                        <div class="flex items-center gap-3">
                            <div class="rounded-2xl bg-gray-100 p-2 text-gray-600 dark:bg-white/10 dark:text-gray-300">
                                <x-filament::icon :icon="$item['icon']" class="fi-size-5" />
                            </div>
                            <div>
                                <p class="font-medium text-gray-950 dark:text-white">{{ $item['employee_name'] }}</p>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $item['details'] }}</p>
                            </div>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item['tone'] === 'success' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300' }}">
                            {{ $item['reason'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
