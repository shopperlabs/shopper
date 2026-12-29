<x-shopper::container class="py-5">
    <x-shopper::heading :title="__('shopper::pages/orders.refunds.title')" />

    {{ shopper()->getRenderHook(\Shopper\View\OrderRenderHook::REFUNDS_TABLE_BEFORE) }}

    <div class="mt-8">
        {{ $this->table }}
    </div>

    {{ shopper()->getRenderHook(\Shopper\View\OrderRenderHook::REFUNDS_TABLE_AFTER) }}
</x-shopper::container>
