<x-shopper::empty-state
    :title="__('shopper::pages/orders.refunds.empty')"
    :content="__('shopper::pages/orders.refunds.empty_description')"
>
    <svg class="h-44 w-auto sm:h-52" viewBox="0 0 360 300" fill="none" aria-hidden="true">
        <ellipse class="fill-primary-500 opacity-[0.08] dark:opacity-[0.16]" cx="180" cy="160" rx="150" ry="120" />
        <ellipse class="fill-primary-600 opacity-10" cx="176" cy="240" rx="92" ry="16" />

        <path class="fill-primary-300" d="M84 118l5 11 11 5-11 5-5 11-5-11-11-5 11-5z" />
        <path class="fill-amber-400" d="M298 158l3.4 7.4 7.4 3.4-7.4 3.4-3.4 7.4-3.4-7.4-7.4-3.4 7.4-3.4z" />

        <rect class="fill-primary-500" x="96" y="116" width="160" height="104" rx="12" />
        <rect class="fill-primary-600" x="96" y="138" width="160" height="20" />
        <g class="fill-sh-surface opacity-50">
            <rect x="112" y="180" width="52" height="6" rx="3" />
            <rect x="112" y="194" width="34" height="6" rx="3" />
        </g>

        <circle class="fill-sh-surface" cx="250" cy="112" r="28" />
        <path
            class="stroke-primary-600"
            d="M240 104h14a9 9 0 010 18h-12M246 97l-7 7 7 7"
            stroke-width="4"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    </svg>
</x-shopper::empty-state>
