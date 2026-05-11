@php
    /** @var \Filament\Infolists\Components\ViewEntry $this */
    /** @var \App\Models\HolidayRequest|null $record */
    $record = $getRecord();
    $notes = $record?->notes?->sortBy('created_at')->values() ?? collect();
@endphp

@if ($notes->isEmpty())
    <div class="rounded-2xl border border-dashed border-gray-300 bg-gray-50/70 px-4 py-6 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-400">
        No notes have been added to this request.
    </div>
@else
    <div class="rounded-2xl">
        <div class="space-y-4">
            @foreach ($notes as $note)
                @php
                    $isEmployeeMessage = $note->user_id === $record?->user_id;
                    $authorName = $note->user?->name ?? 'System';
                    $alignClass = $isEmployeeMessage ? 'justify-end' : 'justify-start';
                    $bubbleClass = $isEmployeeMessage
                        ? 'bg-primary-600 text-white dark:bg-primary-500'
                        : 'bg-white text-gray-900 ring-1 ring-gray-200 dark:bg-gray-800 dark:text-gray-100 dark:ring-gray-700';
                @endphp

                <div class="flex {{ $alignClass }}">
                    <div class="max-w-[85%] sm:max-w-[72%]">
                        <div class="mb-1 flex items-center gap-2 {{ $isEmployeeMessage ? 'justify-end' : 'justify-start' }}">
                            <span class="text-xs font-semibold uppercase tracking-[0.14em] {{ $isEmployeeMessage ? 'text-primary-700 dark:text-primary-300' : 'text-gray-500 dark:text-gray-400' }}">
                                {{ $authorName }}
                            </span>
                            <span class="text-[11px] {{ $isEmployeeMessage ? 'text-gray-500 dark:text-gray-400' : 'text-gray-400 dark:text-gray-500' }}">
                                {{ $note->created_at?->format('M j, Y g:i A') }}
                            </span>
                        </div>

                        <div class="rounded-2xl px-4 py-3 text-sm leading-6 shadow-sm {{ $bubbleClass }}">
                            {{ $note->message }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
