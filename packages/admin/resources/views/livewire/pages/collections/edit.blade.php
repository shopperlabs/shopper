<x-shopper::container class="py-5">
    <x-shopper::breadcrumb :back="route('shopper.collections.index')">
        <x-untitledui-chevron-left
            class="size-4 shrink-0 text-gray-300 rtl:rotate-180 dark:text-gray-600"
            aria-hidden="true"
        />
        <x-shopper::breadcrumb.link
            :link="route('shopper.collections.index')"
            :title="__('shopper::pages/collections.menu')"
        />
    </x-shopper::breadcrumb>

    <x-shopper::heading class="mt-6" :title="$collection->name" />

    {{ shopper()->getRenderHook(\Shopper\View\CollectionRenderHook::EDIT_FORM_BEFORE) }}

    <form wire:submit="store" class="mt-8 border-t border-gray-200 pt-10 dark:border-white/20">
        <div class="space-y-10">
            {{ $this->form }}

            <div class="border-t border-gray-200 py-8 dark:border-white/10">
                <div class="flex justify-end">
                    <x-filament::button type="submit" wire.loading.attr="disabled">
                        <x-shopper::loader wire:loading wire:target="store" class="text-white" />
                        {{ __('shopper::forms.actions.update') }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    </form>

    {{ shopper()->getRenderHook(\Shopper\View\CollectionRenderHook::EDIT_FORM_AFTER) }}
</x-shopper::container>
