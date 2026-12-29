<x-shopper::container>
    <x-shopper::heading :title="__('shopper::pages/settings/global.location.menu')">
        <x-slot name="action">
            @can('inventories.create')
                <div class="flex">
                    <x-filament::button tag="a" :href="route('shopper.settings.locations.create')" wire:navigate>
                        {{ __('shopper::forms.actions.add_label', ['label' => __('shopper::pages/settings/global.location.single')]) }}
                    </x-filament::button>
                </div>
            @endcan
        </x-slot>
    </x-shopper::heading>

    <div class="mt-10 lg:grid lg:grid-cols-3 lg:gap-x-12 lg:gap-y-6">
        <div class="lg:col-span-1">
            <div>
                <x-shopper::section-heading
                    :title="__('shopper::pages/settings/global.location.menu')"
                    :description="__('shopper::pages/settings/global.location.description')"
                />
                <x-filament::section.description class="text-sh-fg-muted mt-4 text-sm">
                    {{ __('shopper::pages/settings/global.location.count', ['count' => $inventories->count()]) }}
                </x-filament::section.description>
            </div>
        </div>
        <div class="mt-5 lg:col-span-2 lg:mt-0">
            <x-shopper::card class="[&>div:first-of-type]:p-0">
                <ul class="divide-sh-border divide-y">
                    @foreach ($inventories as $inventory)
                        <li class="p-4">
                            <div class="flex items-end gap-6">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between">
                                        <p
                                            class="text-primary-600 dark:text-primary-500 truncate text-sm leading-5 font-medium"
                                        >
                                            {{ $inventory->name }}
                                        </p>
                                        @if ($inventory->is_default)
                                            <div class="ms-2 flex shrink-0">
                                                <x-filament::badge color="gray">
                                                    {{ __('shopper::words.default') }}
                                                </x-filament::badge>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="mt-2 sm:flex sm:flex-wrap sm:justify-between sm:gap-x-4 sm:gap-y-2">
                                        <div class="sm:flex sm:flex-wrap sm:gap-x-4 sm:gap-y-2">
                                            @if ($inventory->country)
                                                <div class="text-sh-fg-muted flex items-center gap-2 text-sm">
                                                    <img
                                                        src="{{ $inventory->country->svg_flag }}"
                                                        alt="{{ $inventory->country->translated_name }} flag"
                                                        class="size-5 shrink-0 rounded-full object-cover"
                                                    />
                                                    {{ $inventory->country->translated_name }}
                                                </div>
                                            @endif

                                            <div class="text-sh-fg-muted mt-2 flex items-center gap-2 text-sm sm:mt-0">
                                                <x-untitledui-marker-pin-02
                                                    class="text-sh-fg-muted size-5 shrink-0"
                                                    aria-hidden="true"
                                                />
                                                {{ $inventory->city }}
                                            </div>
                                            <div class="text-sh-fg-muted mt-2 flex items-center gap-2 text-sm sm:mt-0">
                                                <x-untitledui-phone
                                                    class="text-sh-fg-muted size-5 shrink-0"
                                                    aria-hidden="true"
                                                />
                                                <bdi>
                                                    {{ $inventory->phone_number ?? __('shopper::words.number_not_set') }}
                                                </bdi>
                                            </div>
                                        </div>
                                        <div class="text-sh-fg-muted mt-2 flex items-center text-sm sm:mt-0">
                                            <x-untitledui-calendar
                                                class="text-sh-fg-muted size-5 shrink-0"
                                                aria-hidden="true"
                                            />
                                            <span class="ms-2">
                                                {{ __('shopper::words.added_on') }}
                                                <time
                                                    class="capitalize"
                                                    datetime="{{ $inventory->created_at->format('d-m-Y') }}"
                                                >
                                                    {{ $inventory->created_at->translatedFormat('j F Y') }}
                                                </time>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <x-shopper::link
                                        :href="route('shopper.settings.locations.edit', $inventory)"
                                        class="hover:bg-sh-muted inline-flex size-10 items-center justify-center rounded-full"
                                    >
                                        <x-untitledui-edit-03
                                            class="text-primary-600 dark:text-primary-500 size-5"
                                            aria-hidden="true"
                                        />
                                    </x-shopper::link>
                                    @if (! $inventory->is_default && $this->removeAction->isVisible())
                                        {{ ($this->removeAction)(['id' => $inventory->id]) }}
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-shopper::card>
        </div>
    </div>

    <x-filament-actions::modals />

    <x-shopper::learn-more :name="__('shopper::pages/settings/global.location.menu')" link="locations" />
</x-shopper::container>
