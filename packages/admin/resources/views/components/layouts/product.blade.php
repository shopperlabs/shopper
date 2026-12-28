@props([
    'title' => null,
])

@php
    $product = request()->route('product');
    $groups = resolve(\Shopper\Navigation\Product\ProductSectionManager::class)->groupedForProduct($product);

    resolve(\Shopper\Sidebar\Breadcrumbs\Breadcrumbs::class)->prepend(
        new \Shopper\Sidebar\Breadcrumbs\Breadcrumb(text: $product->name, url: route('shopper.products.edit', $product)),
    );

    $editPath = trim(parse_url(route('shopper.products.edit', ['product' => $product]), PHP_URL_PATH) ?? '', '/');
    $currentRest = ltrim(\Illuminate\Support\Str::after(trim(request()->path(), '/'), $editPath), '/');
    $currentSegment = $currentRest === '' ? '' : \Illuminate\Support\Str::before($currentRest, '/');
@endphp

<x-shopper::layouts.app :$title>
    <div class="bg-sh-surface border-sh-border top-0 z-10 border-b py-5 md:sticky md:py-8">
        <x-shopper::container>
            <x-shopper::heading>
                <x-slot:title>
                    <div class="min-w-0 space-y-2">
                        @if ($product->type)
                            <x-filament::badge
                                :color="$product->type->getColor()"
                                :icon="$product->type->getIcon()"
                                class="inline-flex"
                            >
                                {{ $product->type->getLabel() }}
                            </x-filament::badge>
                        @endif

                        {{-- A long name wraps: truncation never applied here and the page scrolled sideways. --}}
                        <h2 class="font-heading text-sh-fg text-2xl font-bold wrap-anywhere sm:text-3xl sm:leading-9">
                            {{ $product->name }}
                        </h2>
                    </div>
                </x-slot>

                <x-slot:action>
                    <livewire:shopper-products.delete-action :$product :key="'product-delete-' . $product->getKey()" />
                </x-slot>
            </x-shopper::heading>

            {{ shopper()->getRenderHook(\Shopper\View\ProductRenderHook::EDIT_HEADER_AFTER) }}
        </x-shopper::container>
    </div>

    <div
        x-data="{
            collapsed:
                localStorage.getItem('shopper-product-section-collapsed') === 'true',
        }"
        x-init="
            $watch('collapsed', (value) =>
                localStorage.setItem('shopper-product-section-collapsed', value),
            )
        "
    >
        {{-- Below `md` the sections are a horizontal strip above the content instead of a column beside it. --}}
        <div class="flex flex-col gap-5 py-5 md:flex-row md:gap-0 md:py-8">
            <aside class="shrink-0 px-4 transition-all duration-200 md:pe-0" :class="collapsed ? 'md:w-15' : 'md:w-58'">
                <div class="md:sticky md:top-34 md:space-y-6">
                    <div class="flex max-md:hidden" :class="collapsed ? 'justify-center' : 'justify-end'">
                        <button
                            type="button"
                            x-on:click="collapsed = ! collapsed"
                            class="text-sh-fg-muted hover:bg-sh-sidebar-hover hover:text-sh-fg inline-flex size-8 items-center justify-center rounded-lg transition"
                            :aria-label="collapsed ? @js(__('shopper::words.expand')) : @js(__('shopper::words.collapse'))"
                            x-tooltip="{
                                content: () => (collapsed ? @js(__('shopper::words.expand')) : @js(__('shopper::words.collapse'))),
                                placement: document.dir === 'rtl' ? 'left' : 'right',
                                theme: $store.theme,
                            }"
                        >
                            <span
                                class="inline-flex transition-transform duration-200"
                                :class="collapsed ? 'rotate-180' : ''"
                            >
                                <x-filament::icon icon="untitledui-chevron-left-double" class="size-4 rtl:rotate-180" />
                            </span>
                        </button>
                    </div>

                    {{ shopper()->getRenderHook(\Shopper\View\ProductRenderHook::EDIT_TABS_BEFORE) }}

                    <nav
                        class="flex gap-1 max-md:overflow-x-auto md:block"
                        :class="collapsed ? 'md:space-y-1' : 'md:space-y-6'"
                        aria-label="{{ __('shopper::pages/products.single') }}"
                        x-init="$nextTick(() => {
                            const current = $el.querySelector('[aria-current=page]');
                            if (current) $el.scrollLeft = current.offsetLeft - $el.offsetLeft;
                        })"
                    >
                        @foreach ($groups as $group)
                            <div class="shrink-0">
                                @if ($group['label'])
                                    <p
                                        class="text-sh-fg-muted px-3 text-xs font-semibold tracking-wider uppercase max-md:hidden"
                                        :class="collapsed && 'md:hidden'"
                                    >
                                        {{ $group['label'] }}
                                    </p>
                                @endif

                                <ul
                                    role="list"
                                    class="flex gap-1 md:block md:space-y-0.5"
                                    :class="! collapsed && @js((bool) $group['label']) ? 'md:mt-2' : ''"
                                >
                                    @foreach ($group['items'] as $section)
                                        @php
                                            $permission = $section->permission();
                                        @endphp

                                        @if ($permission &&! auth()->user()?->can($permission))
                                            @continue
                                        @endif

                                        @php
                                            $url = $section->url($product);
                                            $sectionRest = ltrim(\Illuminate\Support\Str::after(trim(parse_url($url, PHP_URL_PATH) ?? '', '/'), $editPath), '/');
                                            $sectionSegment = $sectionRest === '' ? '' : \Illuminate\Support\Str::before($sectionRest, '/');
                                            $isActive = $sectionSegment === $currentSegment;
                                        @endphp

                                        <li x-bind:class="collapsed && 'md:flex md:flex-col md:items-center'">
                                            <a
                                                href="{{ $url }}"
                                                wire:navigate
                                                @class([
                                                    'group flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium whitespace-nowrap transition max-md:min-h-11',
                                                    'bg-sh-sidebar-hover text-sh-fg' => $isActive,
                                                    'text-sh-fg-secondary hover:bg-sh-sidebar-hover hover:text-sh-fg' => ! $isActive,
                                                ])
                                                :class="collapsed && 'md:inline-flex md:justify-center md:p-2'"
                                                x-tooltip="{
                                                    content: @js($section->name()),
                                                    placement: document.dir === 'rtl' ? 'left' : 'right',
                                                    theme: $store.theme,
                                                    onShow: () => collapsed,
                                                }"
                                                @if ($isActive) aria-current="page" @endif
                                            >
                                                <x-filament::icon
                                                    :icon="$section->icon()"
                                                    @class(['size-5 shrink-0', 'text-sh-fg' => $isActive, 'text-sh-fg-muted group-hover:text-sh-fg-secondary' => ! $isActive])
                                                />

                                                <span class="truncate" :class="collapsed && 'md:hidden'">
                                                    {{ $section->name() }}
                                                </span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach

                        {{ shopper()->getRenderHook(\Shopper\View\ProductRenderHook::EDIT_TABS_END) }}
                    </nav>
                </div>
            </aside>

            <div class="min-w-0 flex-1 px-4 lg:px-6">
                {{ shopper()->getRenderHook(\Shopper\View\ProductRenderHook::EDIT_CONTENT_BEFORE) }}

                {{ $slot }}

                {{ shopper()->getRenderHook(\Shopper\View\ProductRenderHook::EDIT_CONTENT_AFTER) }}
            </div>
        </div>
    </div>
</x-shopper::layouts.app>
