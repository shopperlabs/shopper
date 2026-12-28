<div>
    @if ($this->products->isNotEmpty())
        <x-shopper::card class="[&>div:first-of-type]:p-0">
            <div class="p-4">
                <h3 class="font-heading text-sh-fg text-base font-semibold">
                    {{ __('shopper::pages/dashboard.low_stock.heading') }}
                </h3>
                <p class="text-sh-fg-muted mt-1 text-sm">
                    {{ __('shopper::pages/dashboard.low_stock.description') }}
                </p>
            </div>

            <div class="border-sh-border border-t">
                <table class="fi-ta-table divide-sh-border w-full table-fixed divide-y text-start">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell px-3 py-2 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                <span class="fi-ta-header-cell-label text-sh-fg truncate text-sm font-semibold">
                                    {{ __('shopper::words.product') }}
                                </span>
                            </th>
                            <th class="fi-ta-header-cell w-24 px-3 py-2 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                <span class="fi-ta-header-cell-label text-sh-fg text-sm font-semibold">
                                    {{ __('shopper::words.stock') }}
                                </span>
                            </th>
                            <th
                                class="fi-ta-header-cell w-32 px-3 py-2 max-sm:hidden sm:first-of-type:ps-6 sm:last-of-type:pe-6"
                            >
                                <span class="fi-ta-header-cell-label text-sh-fg text-sm font-semibold">
                                    {{ __('shopper::forms.label.safety_stock') }}
                                </span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-sh-border divide-y">
                        @foreach ($this->products as $item)
                            <tr>
                                <td
                                    class="fi-ta-cell overflow-hidden p-0 first-of-type:ps-1 last-of-type:pe-1 sm:first-of-type:ps-3 sm:last-of-type:pe-3"
                                >
                                    <div class="flex min-w-0 items-center gap-3 px-3 py-2">
                                        <img
                                            class="ring-sh-border size-8 shrink-0 rounded-lg object-cover ring-1"
                                            src="{{ $item['thumbnail'] }}"
                                            alt=""
                                        />
                                        @can('products.edit')
                                            <x-shopper::link
                                                :href="route('shopper.products.edit.inventory', $item['id'])"
                                                class="text-sh-fg min-w-0 text-sm hover:underline"
                                                title="{{ $item['name'] }}"
                                            >
                                                <span class="line-clamp-2">{{ $item['name'] }}</span>
                                            </x-shopper::link>
                                        @else
                                            <span class="text-sh-fg line-clamp-2 text-sm" title="{{ $item['name'] }}">
                                                {{ $item['name'] }}
                                            </span>
                                        @endcan
                                    </div>
                                </td>
                                <td
                                    class="fi-ta-cell p-0 first-of-type:ps-1 last-of-type:pe-1 sm:first-of-type:ps-3 sm:last-of-type:pe-3"
                                >
                                    <div class="px-3 py-2">
                                        <x-filament::badge
                                            size="sm"
                                            class="w-max"
                                            :color="$item['stock'] > 0 ? 'warning' : 'danger'"
                                        >
                                            {{ $item['stock'] }}
                                        </x-filament::badge>
                                    </div>
                                </td>
                                <td
                                    class="fi-ta-cell p-0 first-of-type:ps-1 last-of-type:pe-1 max-sm:hidden sm:first-of-type:ps-3 sm:last-of-type:pe-3"
                                >
                                    <div class="text-sh-fg-secondary px-3 py-2 text-sm font-medium tabular-nums">
                                        {{ $item['security_stock'] }}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-shopper::card>
    @endif
</div>
