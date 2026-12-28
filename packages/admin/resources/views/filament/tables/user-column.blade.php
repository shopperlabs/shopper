@php
    $user = $getUser();
@endphp

@if ($user)
    <div class="flex w-max max-w-80 items-center gap-2">
        <img
            class="size-8 shrink-0 rounded-full object-cover"
            src="{{ $user->picture }}"
            alt="{{ $user->full_name }}"
        />
        <span class="text-sh-fg min-w-0 text-sm/5 font-medium wrap-anywhere whitespace-normal">
            {{ $user->full_name }}
        </span>
        @if ($showsCurrentUserBadge() &&$user->id ===shopper()->auth()->id())
            <x-filament::badge color="gray" size="sm">
                {{ __('shopper::words.me') }}
            </x-filament::badge>
        @endif
    </div>
@endif
