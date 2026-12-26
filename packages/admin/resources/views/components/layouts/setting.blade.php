<x-shopper::layouts.app :title="$title ?? null">
    <x-slot name="subHeading">
        <div
            class="sticky top-12 z-10 border-y border-gray-200 bg-white backdrop-blur-xs lg:border-t-0 dark:border-white/10 dark:bg-gray-950"
        >
            <div
                x-data="{
                    displayLeftArrow: false,
                    displayRightArrow: true,
                    direction: document.dir === 'rtl' ? -1 : 1,
                    element: document.getElementById('setting-tabs'),
                    currentTab: document
                        .getElementById('setting-tabs')
                        .querySelector('.current'),

                    slideLeft() {
                        this.element.scrollLeft -= 100 * this.direction
                        this.onScroll()
                    },
                    slideRight() {
                        this.element.scrollLeft += 100 * this.direction
                        this.onScroll()
                    },
                    onScroll() {
                        let scrollPosition = this.element.scrollLeft * this.direction
                        this.displayLeftArrow = scrollPosition >= 20
                        let maxScrollPosition =
                            this.element.scrollWidth - this.element.clientWidth - 20
                        this.displayRightArrow = scrollPosition <= maxScrollPosition
                    },
                    scrollToActive() {
                        if (this.currentTab) {
                            let tabPosition =
                                this.direction === 1
                                    ? this.currentTab.offsetLeft
                                    : this.element.clientWidth -
                                      this.currentTab.offsetLeft -
                                      this.currentTab.offsetWidth
                            this.element.scrollLeft = (tabPosition - 50) * this.direction
                        }
                    },
                }"
                x-init="scrollToActive()"
                class="relative overflow-hidden"
            >
                <div
                    x-cloak
                    x-show="displayLeftArrow"
                    x-transition:enter="transition duration-300 ease-out"
                    x-transition:enter-start="-translate-x-2 opacity-0 rtl:translate-x-2"
                    x-transition:enter-end="translate-x-0 opacity-100"
                    x-transition:leave="transition duration-300 ease-in"
                    x-transition:leave-start="translate-x-0 opacity-100"
                    x-transition:leave-end="-translate-x-2 opacity-0 rtl:translate-x-2"
                    class="absolute top-0 flex h-full w-24 items-center bg-linear-to-r from-white px-3 rtl:bg-linear-to-l dark:from-gray-950"
                >
                    <button
                        @click="slideLeft()"
                        type="button"
                        class="flex size-8 items-center justify-center rounded-full text-gray-400 transition duration-200 ease-in-out hover:bg-gray-50 focus:outline-none dark:bg-gray-800 dark:text-gray-500"
                    >
                        <x-untitledui-chevron-left class="size-6 rtl:rotate-180" aria-hidden="true" />
                    </button>
                </div>
                <nav
                    @scroll="onScroll()"
                    class="hide-scroll -mb-px flex space-x-8 overflow-x-auto scroll-smooth ps-6 pe-10"
                    aria-label="Tabs"
                    id="setting-tabs"
                >
                    @foreach (resolve(\Shopper\Settings\SettingManager::class)->all() as $menu)
                        <x-shopper::menu.nav-setting :$menu />
                    @endforeach
                </nav>
                <div
                    x-show="displayRightArrow"
                    x-transition:enter="transition duration-300 ease-out"
                    x-transition:enter-start="translate-x-2 opacity-0 rtl:-translate-x-2"
                    x-transition:enter-end="translate-x-0 opacity-100"
                    x-transition:leave="transition duration-300 ease-in"
                    x-transition:leave-start="translate-x-0 opacity-100"
                    x-transition:leave-end="translate-x-2 opacity-0 rtl:-translate-x-2"
                    class="absolute end-0 top-0 flex h-full w-24 items-center justify-end bg-linear-to-l from-white px-3 rtl:bg-linear-to-r dark:from-gray-950"
                >
                    <button
                        @click="slideRight()"
                        type="button"
                        class="flex size-8 items-center justify-center rounded-full text-gray-400 transition duration-200 ease-in-out hover:bg-gray-50 focus:outline-none dark:bg-gray-800 dark:text-gray-500"
                    >
                        <x-untitledui-chevron-right class="size-6 rtl:rotate-180" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-5">
        {{ $slot }}
    </div>
</x-shopper::layouts.app>
