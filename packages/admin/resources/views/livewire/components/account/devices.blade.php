<div class="mt-10 pb-10 sm:mt-0">
    <div class="lg:grid lg:grid-cols-3 lg:gap-x-12 lg:gap-y-6">
        <div class="lg:col-span-1">
            <x-shopper::section-heading
                :title="__('shopper::pages/auth.account.device_title')"
                :description="__('shopper::pages/auth.account.device_description')"
            />
        </div>
        <div class="mt-5 lg:col-span-2 lg:mt-0 lg:max-w-3xl">
            @if (count($this->sessions) > 0)
                <x-shopper::card>
                    <x-slot name="title">
                        <p class="text-sh-fg-muted text-sm">
                            {{ __('shopper::pages/auth.account.empty_device') }}
                        </p>
                    </x-slot>

                    <div class="divide-sh-border divide-y">
                        @foreach ($this->sessions as $session)
                            <div class="flex items-center justify-between py-2">
                                <div class="flex items-center space-x-3">
                                    <div class="text-sh-fg-muted shrink-0">
                                        @if ($session->agent->isDesktop())
                                            <x-untitledui-monitor-02 class="size-6" aria-hidden="true" />
                                        @else
                                            <x-untitledui-phone class="size-6" aria-hidden="true" />
                                        @endif
                                    </div>
                                    <div>
                                        <div class="flex items-center">
                                            <h4 class="text-sh-fg-muted text-sm">
                                                <span class="text-success-600 dark:text-success-400">
                                                    {{
                                                        __('shopper::words.browser_platform', [
                                                            'browser' => $session->agent->browser(),
                                                            'platform' => $session->agent->platform(),
                                                        ])
                                                    }}
                                                </span>
                                                - {{ $session->ip_address }}
                                            </h4>
                                            @if ($session->is_current_device)
                                                <x-filament::badge color="success" class="ms-2">
                                                    {{ __('shopper::pages/auth.account.current_device') }}
                                                </x-filament::badge>
                                            @else
                                                <span class="text-sh-fg-muted ms-2 text-xs">
                                                    {{ __('shopper::pages/auth.account.device_last_activity') }}
                                                    {{ $session->last_active }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-sh-fg-muted mt-0.5 text-sm leading-4">
                                            @if ($session->location)
                                                {{ $session->location->cityName }},
                                                {{ $session->location->regionName }},
                                                {{ $session->location->countryName }}
                                            @else
                                                {{ __('shopper::pages/auth.account.device_location') }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                @if (! $session->is_current_device)
                                    <div class="ms-4">
                                        {{ $this->logoutOtherBrowsersAction }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-shopper::card>
            @else
                <div
                    class="border-warning-400 bg-warning-50 ring-warning-100 dark:bg-warning-800/20 dark:ring-warning-800/50 rounded-lg border-s-4 p-4 ring-1"
                >
                    <div class="flex">
                        <div class="shrink-0">
                            <x-untitledui-alert-triangle class="text-warning-400 size-5" aria-hidden="true" />
                        </div>
                        <div class="text-warning-500 ms-3">
                            <p class="text-sm">
                                {{ __('shopper::pages/auth.account.device_enabled_feature') }}
                                <a
                                    href="https://laravel.com/docs/session"
                                    target="_blank"
                                    class="hover:text-warning-600 font-medium underline transition duration-150 ease-in-out"
                                >
                                    {{ __('shopper::words.learn_more') }}
                                    <span class="inline-block rtl:rotate-180" aria-hidden="true">&rarr;</span>
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-filament-actions::modals />
</div>
