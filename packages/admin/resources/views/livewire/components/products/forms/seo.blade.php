<div class="space-y-8">
    <x-shopper::section-heading
        :title="__('shopper::words.seo.title')"
        :description="__('shopper::words.seo.description', ['name' => __('shopper::pages/products.single')])"
    />
    <div class="grid gap-6 lg:grid-cols-2 lg:gap-x-10">
        <form wire:submit="store">
            {{ $this->form }}

            <div class="mt-8">
                <div class="flex justify-end">
                    <x-filament::button type="submit" wire:loading.attr="disabled">
                        <x-shopper::loader wire:loading wire:target="store" class="text-white" />
                        {{ __('shopper::forms.actions.update') }}
                    </x-filament::button>
                </div>
            </div>
        </form>

        <div class="max-w-xl">
            <h4 class="text-sh-fg-secondary text-sm leading-5">
                {{ __('shopper::words.seo.sub_description') }}
            </h4>
            <div
                class="bg-sh-muted ring-sh-border mt-5 flex h-auto flex-col overflow-hidden rounded-xl p-1 shadow-sm ring-1"
            >
                <div class="flex w-full items-center justify-between p-1.5">
                    <div class="flex items-center space-x-2">
                        <div class="size-3 rounded-full bg-red-500"></div>
                        <div class="size-3 rounded-full bg-yellow-500"></div>
                        <div class="bg-success-500 size-3 rounded-full"></div>
                    </div>
                    <x-untitledui-google-chrome class="text-sh-fg-muted size-5" strike-width="1.5" aria-hidden="true" />
                </div>
                <div class="bg-sh-surface ring-sh-border mt-1 size-full overflow-auto rounded-lg p-4 ring-1">
                    <div class="flex flex-col">
                        <h3 class="text-primary-600 dark:text-primary-500 leading-6 font-medium">
                            {{ $data['seo_title'] }}
                        </h3>
                        <span class="text-success-600 dark:text-success-400 mt-1 truncate text-sm leading-5">
                            {{ parse_url(config('app.url'), PHP_URL_HOST) }} › {{ $data['slug'] }}
                        </span>
                        <p class="text-whitespace-no-wrap text-sh-fg-muted mt-1 text-sm leading-5">
                            {{ $data['seo_description'] }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
