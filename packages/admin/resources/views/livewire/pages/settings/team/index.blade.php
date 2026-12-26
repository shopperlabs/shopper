<x-shopper::container>
    <x-shopper::heading :title="__('shopper::pages/settings/staff.header_title')" />

    <div class="divide-sh-border mt-10 divide-y">
        <div class="pb-10">
            <div class="flex items-center gap-3">
                <h2 class="text-sh-fg font-medium">
                    {{ __('shopper::pages/settings/staff.role_available') }}
                </h2>

                @if ($this->createRoleAction->isVisible())
                    {{ $this->createRoleAction }}
                @endif
            </div>
            <p class="text-sh-fg-muted mt-2 max-w-3xl text-sm">
                {{ __('shopper::pages/settings/staff.role_available_summary') }}
            </p>
            <div class="mt-6 grid gap-5 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($roles as $role)
                    <x-shopper::card class="[&>header]:min-h-10 [&>header]:py-2">
                        <x-slot:title>
                            <div class="flex items-center justify-between">
                                <span class="text-sh-fg-muted text-xs leading-4 font-semibold tracking-wider uppercase">
                                    {{ $role->users->count() }}
                                    {{ \Illuminate\Support\Str::plural(__('shopper::words.account'), $role->users->count()) }}
                                </span>
                                <div class="ms-4 flex overflow-hidden">
                                    @foreach ($role->users as $admin)
                                        <img
                                            class="{{ $loop->first ? '' : '-ms-1' }} shadow-solid inline-block size-6 rounded-full object-cover"
                                            src="{{ $admin->picture }}"
                                            alt=""
                                        />
                                    @endforeach
                                </div>
                            </div>
                        </x-slot>
                        <div class="relative">
                            <h3 class="text-sh-fg leading-6 font-medium">
                                {{ $role->display_name }}
                            </h3>
                            <p
                                class="itemps-center text-primary-600 dark:text-primary-400 group-hover:text-primary-500 mt-1.5 inline-flex gap-2 text-xs"
                            >
                                {{ __('shopper::words.view_details') }}
                                <x-untitledui-arrow-narrow-right class="size-4 rtl:rotate-180" aria-hidden="true" />
                            </p>
                            <x-shopper::link :href="route('shopper.settings.users.role', $role)">
                                <span class="absolute inset-0"></span>
                            </x-shopper::link>
                        </div>
                    </x-shopper::card>
                @endforeach
            </div>
        </div>

        <div class="space-y-6 py-10">
            <div class="space-y-3 sm:flex sm:items-center sm:justify-between sm:space-y-0 sm:space-x-4">
                <div class="max-w-2xl min-w-0 flex-1">
                    <h2 class="text-sh-fg font-medium">
                        {{ __('shopper::pages/settings/staff.admin_accounts') }}
                    </h2>
                    <p class="text-sh-fg-muted mt-3 text-sm">
                        {{ __('shopper::pages/settings/staff.admin_accounts_summary') }}
                    </p>
                </div>
                <div>
                    <x-filament::button
                        wire:click="$dispatch('openPanel', {
                            component: 'shopper-slide-overs.create-team-member'
                        })"
                    >
                        <x-untitledui-user-plus class="me-2 size-5" aria-hidden="true" />
                        {{ __('shopper::pages/settings/staff.add_admin') }}
                    </x-filament::button>
                </div>
            </div>

            <livewire:shopper-settings.team.administrators />
        </div>
    </div>

    <x-filament-actions::modals />
</x-shopper::container>
