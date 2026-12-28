<x-shopper::container class="py-12">
    {{ shopper()->getRenderHook(\Shopper\View\LayoutRenderHook::DASHBOARD_START) }}

    @if ($this->showSetupGuide)
        <livewire:shopper-setup-guide />
    @else
        <div class="space-y-8">
            <livewire:shopper-dashboard.stat-cards lazy />

            @can('orders.browse')
                <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <livewire:shopper-dashboard.revenue-chart />
                    </div>
                    <div>
                        <livewire:shopper-dashboard.top-selling-products lazy />
                    </div>
                </div>

                <livewire:shopper-dashboard.recent-orders lazy />
            @endcan

            @can('products.browse')
                <livewire:shopper-dashboard.low-stock lazy />
            @endcan
        </div>
    @endif

    {{ shopper()->getRenderHook(\Shopper\View\LayoutRenderHook::DASHBOARD_END) }}
</x-shopper::container>
