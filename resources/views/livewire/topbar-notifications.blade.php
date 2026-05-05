<div
    wire:poll.30s
    class="fi-no-database"
>
    <x-filament::dropdown
        placement="bottom-end"
        teleport
        width="md"
    >
        <x-slot name="trigger">
            <x-filament::icon-button
                :badge="$unreadNotificationsCount ?: null"
                color="gray"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedBell"
                icon-size="lg"
                label="Notifications"
                class="fi-topbar-database-notifications-btn"
            />
        </x-slot>

        @if ($items)
            <x-filament::dropdown.list>
                @foreach ($items as $item)
                    <x-filament::dropdown.list.item
                        :badge="$item['badge'] ?? null"
                        :badge-color="$item['badgeColor'] ?? 'primary'"
                        color="gray"
                        :href="$item['url'] ?? null"
                        :icon="$item['icon'] ?? null"
                        :icon-color="$item['iconColor'] ?? 'gray'"
                        tag="a"
                    >
                        <div class="flex w-full items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-gray-950 dark:text-white">
                                    {{ $item['label'] }}
                                </div>

                                @if (filled($item['description'] ?? null))
                                    <div class="mt-1 whitespace-normal text-xs text-gray-500 dark:text-gray-400">
                                        {{ $item['description'] }}
                                    </div>
                                @endif
                            </div>

                            @if (filled($item['meta'] ?? null))
                                <span class="shrink-0 text-xs text-gray-400">
                                    {{ $item['meta'] }}
                                </span>
                            @endif
                        </div>
                    </x-filament::dropdown.list.item>
                @endforeach
            </x-filament::dropdown.list>

            @if (! $isAdminPanel && $unreadNotificationsCount > 0)
                <x-filament::dropdown.list>
                    <x-filament::dropdown.list.item
                        color="primary"
                        :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck"
                        wire:click="markAllAsRead"
                    >
                        Mark all as read
                    </x-filament::dropdown.list.item>
                </x-filament::dropdown.list>
            @endif
        @else
            <div>
                <div class="rounded-xl bg-white px-4 py-6 text-center shadow-sm dark:bg-gray-900">
                    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400">
                        <x-filament::icon
                            :icon="$isAdminPanel ? \Filament\Support\Icons\Heroicon::OutlinedInbox : \Filament\Support\Icons\Heroicon::OutlinedBellSlash"
                            class="h-5 w-5"
                        />
                    </div>

                    <div class="mt-3 text-sm font-medium text-gray-950 dark:text-white">
                        {{ $isAdminPanel ? 'No pending approvals' : 'No notifications yet' }}
                    </div>

                    <div class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                        {{ $isAdminPanel ? 'New vacation and holiday requests will appear here.' : 'Approved and rejected requests will appear here.' }}
                    </div>
                </div>
            </div>
        @endif
    </x-filament::dropdown>
</div>
