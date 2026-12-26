<button
    x-on:click="barOpen = true;"
    :class="{ 'w-3 delay-300 translate-x-0' : !barOpen, '-translate-x-full rtl:translate-x-full' : barOpen }"
    class="group fixed start-0 top-0 z-50 flex h-8 translate-y-2 flex-col items-center justify-center overflow-hidden rounded-e-md bg-gray-900 duration-100 ease-out dark:bg-gray-50 dark:text-gray-700 dark:hover:bg-white"
>
    <svg
        :class="{ 'rtl:translate-x-px' : !barOpen, 'translate-x-full ms-4 opacity-0 rtl:-translate-x-full' : barOpen }"
        class="absolute size-5 shrink-0 -translate-x-px scale-100 opacity-60 duration-300 ease-out group-hover:opacity-100 rtl:rotate-180"
        viewBox="0 0 20 20"
        fill="currentColor"
        aria-hidden="true"
    >
        <path
            fill-rule="evenodd"
            d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z"
            clip-rule="evenodd"
        />
    </svg>
</button>
