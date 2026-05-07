@php
    /** @var \App\Models\Holiday $holiday */
    /** @var \App\Models\HolidayRequest|null $request */
    $latestNote = $request?->notes->sortByDesc('created_at')->first();
    $status = $request?->status?->label();
@endphp

<div class="space-y-5 pb-2">
    <div class="rounded-2xl border border-danger-200 bg-gradient-to-r from-danger-50 via-white to-warning-50 p-5 dark:border-danger-800 dark:from-danger-950/40 dark:via-gray-950 dark:to-warning-950/20">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-2">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-danger-600 dark:text-danger-400">
                    Rejected request
                </p>
                <h3 class="text-lg font-semibold text-gray-950 dark:text-white">
                    {{ $holiday->name }}
                </h3>
                <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-300">
                    Review the rejection details below, then choose a new valid date and add any context you want to send back with your updated request.
                </p>
            </div>

            @if ($status)
                <span class="inline-flex items-center rounded-full bg-danger-100 px-3 py-1 text-xs font-medium text-danger-700 dark:bg-danger-900/40 dark:text-danger-300">
                    {{ $status }}
                </span>
            @endif
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Original holiday</p>
            <p class="mt-3 text-2xl font-semibold text-gray-950 dark:text-white">
                {{ $holiday->date?->format('F j, Y') }}
            </p>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                This is the fixed date of the holiday you are trying to move.
            </p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Previously requested date</p>
            <p class="mt-3 text-2xl font-semibold text-gray-950 dark:text-white">
                {{ $request?->requested_date?->format('F j, Y') ?? 'Not available' }}
            </p>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                Supervisor:
                <span class="font-medium text-gray-900 dark:text-gray-100">
                    {{ $request?->supervisor?->user?->name ?? 'Not assigned' }}
                </span>
            </p>
        </div>
    </div>

    <div class="rounded-2xl border border-danger-200 bg-white p-5 shadow-sm dark:border-danger-900/60 dark:bg-gray-900">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-danger-600 dark:text-danger-400">Rejection note</p>
                <h4 class="mt-1 text-sm font-medium text-gray-950 dark:text-white">
                    {{ $latestNote?->user?->name ?? 'Admin review' }}
                </h4>
            </div>

            @if ($latestNote?->created_at)
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $latestNote->created_at->format('M j, Y g:i A') }}
                </p>
            @endif
        </div>

        <div class="mt-4 rounded-xl bg-danger-50/70 p-4 text-sm leading-6 text-gray-700 dark:bg-danger-950/30 dark:text-gray-200">
            {{ $latestNote?->message ?? 'No rejection note was recorded for this request.' }}
        </div>
    </div>

    @if ($request?->notes?->count() > 1)
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Request history</p>

            <div class="mt-4 space-y-3">
                @foreach ($request->notes->sortByDesc('created_at') as $note)
                    <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-950">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $note->user?->name ?? 'System' }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $note->created_at?->format('M j, Y g:i A') }}
                            </p>
                        </div>
                        <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                            {{ $note->message }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
