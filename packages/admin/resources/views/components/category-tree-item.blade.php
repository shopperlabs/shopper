@props([
    'category',
    'depth' => 0,
])

<li data-sort-item data-id="{{ $category->id }}">
    <div
        @class([
            'shadow-xm border-sh-border bg-sh-surface mb-px flex items-center rounded-xl border px-2 py-3',
            'rounded-ss-none border-t-0' => $isFirstChild ?? false,
        ])
    >
        <div class="flex flex-1 items-center gap-2" data-sort-handle>
            <x-untitledui-dots-grid class="text-sh-fg-muted size-5 cursor-grab" aria-hidden="true" />
            <div
                @class([
                    'size-2 shrink-0 rounded-full',
                    'bg-success-600' => $category->is_enabled,
                    'bg-sh-fg-muted' => ! $category->is_enabled,
                ])
            ></div>
            <span class="text-sh-fg text-sm font-medium">
                {{ $category->name }}
            </span>

            @if ($category->children->isNotEmpty())
                <button
                    type="button"
                    aria-label="{{ __('shopper::words.collapse') }}"
                    class="text-sh-fg-muted hover:text-sh-fg-secondary rounded p-0.5"
                    x-on:click="
                        $el.closest('[data-sort-item]')
                            .querySelector('[data-children]')
                            .classList.toggle('hidden')
                    "
                >
                    <x-untitledui-chevron-down class="size-4" aria-hidden="true" />
                </button>
            @endif
        </div>
        <span class="text-sh-fg-muted ms-auto max-w-48 shrink-0 truncate text-xs"><bdi>/{{ $category->slug }}</bdi></span>
    </div>

    <ul data-children x-data="nestedSortable({ parentId: '{{ $category->id }}' })" class="ps-6">
        @foreach ($category->children->sortBy('position') as $child)
            <x-shopper::category-tree-item :category="$child" :depth="$depth + 1" :is-first-child="$loop->first" />
        @endforeach
    </ul>
</li>
