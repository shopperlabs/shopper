@php
    $user = shopper()
        ->auth()
        ->user();
@endphp

@if (

    shopper()
        ->auth()
        ->check() &&
    $user &&
    ($user->isAdmin() || $user->isManager()))
    <div
        x-show="barOpen"
        x-transition:enter="transition duration-300 ease-out"
        x-transition:enter-start="-translate-x-full opacity-0 rtl:translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition duration-300 ease-in"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full rtl:translate-x-full"
        class="fixed start-0 top-0 z-30 h-dvh"
    >
        <div class="h-full max-h-full p-1 duration-300 ease-out">
            <div class="w-8 rounded-md bg-gray-950/90 pb-1 backdrop-blur-xl dark:bg-gray-50/90">
                <div class="group flex size-8 items-center justify-center overflow-hidden">
                    <button
                        :class="{ 'translate-x-full rtl:-translate-x-full' : iframeOpen }"
                        x-on:click="barOpen=false"
                        class="flex size-8 items-center justify-center duration-300 ease-out"
                    >
                        <svg
                            class="relative size-4 shrink-0 opacity-60 duration-300 ease-out group-hover:opacity-100 rtl:rotate-180"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                            aria-hidden="true"
                        >
                            <path
                                d="M3.74963 12H20.2496M3.74963 12L10.2496 18.25M3.74963 12L10.2496 5.75"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </button>
                    <button
                        :class="{ '-translate-x-full rtl:translate-x-full' : !iframeOpen }"
                        x-on:click="iframeOpen=false"
                        class="absolute flex size-8 items-center justify-center duration-300 ease-out"
                    >
                        <svg
                            class="relative size-4 shrink-0 opacity-60 duration-300 ease-out group-hover:opacity-100"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                            stroke="currentColor"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <a
                    href="https://laravelshopper.dev"
                    target="_blank"
                    class="group relative text-white/70 hover:text-white dark:text-gray-950/60 dark:hover:text-gray-950"
                >
                    <span
                        class="relative z-20 flex size-8 items-center justify-center from-gray-950 to-gray-800 group-hover:bg-gradient-to-r rtl:group-hover:bg-gradient-to-l dark:group-hover:from-gray-50 dark:group-hover:to-white"
                    >
                        <x-phosphor-notebook-duotone
                            class="size-4 text-white duration-300 ease-out group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5"
                            aria-hidden="true"
                        />
                    </span>
                    <span
                        class="pointer-events-none absolute top-0 z-10 flex h-8 translate-x-6 items-center rounded-e bg-gray-800 object-right ps-2 pe-3 text-xs opacity-0 duration-300 ease-out group-hover:pointer-events-auto group-hover:translate-x-7 group-hover:opacity-100 rtl:-translate-x-6 rtl:group-hover:-translate-x-7 dark:bg-white"
                    >
                        {{ __('shopper::pages/dashboard.cards.doc_title') }}
                    </span>
                </a>

                <button
                    x-on:click="
                        iframeURL = '{{ route('shopper.dashboard') }}'
                        iframeOpen = ! (section == 'admin' && iframeOpen)
                        section = 'admin'
                    "
                    :class="{
                        'text-white dark:text-gray-950' : section == 'admin',
                        'dark:text-gray-950/60 dark:hover:text-gray-950 text-white/70 hover:text-white' : section != 'admin'
                    }"
                    class="group relative"
                >
                    <span
                        class="relative z-20 flex size-8 items-center justify-center from-gray-950 to-gray-800 group-hover:bg-gradient-to-r rtl:group-hover:bg-gradient-to-l dark:group-hover:from-gray-50 dark:group-hover:to-white"
                    >
                        <x-shopper::brand
                            class="size-4 duration-300 ease-out group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5"
                            aria-hidden="true"
                        />
                    </span>
                    <span
                        class="pointer-events-none absolute top-0 z-10 flex h-8 translate-x-6 items-center rounded-e bg-gray-800 object-right ps-2 pe-3 text-xs opacity-0 duration-300 ease-out group-hover:pointer-events-auto group-hover:translate-x-7 group-hover:opacity-100 rtl:-translate-x-6 rtl:group-hover:-translate-x-7 dark:bg-white"
                    >
                        {{ __('shopper::pages/dashboard.menu') }}
                    </span>
                </button>

                <form method="POST" action="{{ route('shopper.logout') }}" class="w-full">
                    @csrf
                    <button
                        onclick="
                            event.preventDefault()
                            this.closest('form').submit()
                        "
                        class="group relative text-white/70 hover:text-white dark:text-gray-950/60 dark:hover:text-gray-950"
                    >
                        <span
                            class="relative z-20 flex size-8 items-center justify-center from-gray-950 to-gray-800 group-hover:bg-gradient-to-r rtl:group-hover:bg-gradient-to-l dark:group-hover:from-gray-50 dark:group-hover:to-white"
                        >
                            <x-untitledui-log-out
                                class="size-4 duration-300 ease-out group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5"
                                aria-hidden="true"
                            />
                        </span>
                        <span
                            class="pointer-events-none absolute top-0 z-10 flex h-8 shrink-0 translate-x-6 items-center rounded-e bg-gray-800 object-right ps-2 pe-3 text-xs opacity-0 duration-300 ease-out group-hover:pointer-events-auto group-hover:translate-x-7 group-hover:opacity-100 rtl:-translate-x-6 rtl:group-hover:-translate-x-7 dark:bg-white"
                        >
                            {{ __('shopper::words.log_out') }}
                        </span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
