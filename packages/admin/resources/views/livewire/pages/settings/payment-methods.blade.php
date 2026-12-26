<div>
    <x-shopper::container>
        <x-shopper::breadcrumb
            :back="route('shopper.settings.index')"
            :current="__('shopper::pages/settings/payments.title')"
        >
            <x-untitledui-chevron-left
                class="size-4 shrink-0 text-gray-300 rtl:rotate-180 dark:text-gray-600"
                aria-hidden="true"
            />
            <x-shopper::breadcrumb.link
                :link="route('shopper.settings.index')"
                :title="__('shopper::pages/settings/global.menu')"
            />
        </x-shopper::breadcrumb>
        <x-shopper::heading class="my-6" :title="__('shopper::pages/settings/payments.title')">
            <x-slot name="action">
                {{ $this->createPaymentAction }}
            </x-slot>
        </x-shopper::heading>

        {{ $this->table }}
    </x-shopper::container>

    <x-filament-actions::modals />
</div>
