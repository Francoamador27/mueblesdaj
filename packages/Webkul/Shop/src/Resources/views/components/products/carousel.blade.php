<v-products-carousel
    src="{{ $src }}"
    title="{{ $title }}"
    navigation-link="{{ $navigationLink ?? '' }}"
>
    <x-shop::shimmer.products.carousel :navigation-link="$navigationLink ?? false" />
</v-products-carousel>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-products-carousel-template"
    >
        <div
            class="container mt-20 max-lg:px-8 max-md:mt-10 max-sm:mt-8 max-sm:!px-4"
            v-if="! isLoading && products.length"
        >
            <!-- Section Header -->
            <div class="mb-8 flex items-end justify-between max-md:mb-5">
                <div class="daj-section-header flex-1 mr-8" style="margin-bottom:0;">
                    <span class="daj-section-pip"></span>
                    <h2
                        class="font-dmserif text-3xl max-md:text-2xl max-sm:text-xl"
                        style="color:#1a1a1a;"
                    >
                        @{{ title }}
                    </h2>
                </div>

                <div class="flex items-center gap-5">
                    <!-- View All — mobile -->
                    <a
                        :href="navigationLink"
                        class="daj-view-all hidden max-lg:flex items-center gap-1.5 font-semibold text-sm"
                        style="color:#fd5a00;"
                        v-if="navigationLink"
                    >
                        @lang('shop::app.components.products.carousel.view-all')
                        <span class="icon-arrow-right text-lg"></span>
                    </a>

                    <!-- Arrow buttons -->
                    <template v-if="products.length > 3">
                        <span
                            v-if="products.length > 4 || (products.length > 3 && isScreenMax2xl)"
                            class="daj-arrow icon-arrow-left-stylish rtl:icon-arrow-right-stylish inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full text-lg max-lg:hidden"
                            role="button"
                            aria-label="@lang('shop::app.components.products.carousel.previous')"
                            tabindex="0"
                            @click="swipeLeft"
                        ></span>

                        <span
                            v-if="products.length > 4 || (products.length > 3 && isScreenMax2xl)"
                            class="daj-arrow icon-arrow-right-stylish rtl:icon-arrow-left-stylish inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full text-lg max-lg:hidden"
                            role="button"
                            aria-label="@lang('shop::app.components.products.carousel.next')"
                            tabindex="0"
                            @click="swipeRight"
                        ></span>
                    </template>
                </div>
            </div>

            <!-- Products Row -->
            <div
                ref="swiperContainer"
                class="flex gap-6 overflow-auto scroll-smooth scrollbar-hide pb-3 max-md:gap-5 max-sm:gap-3 max-md:pb-0 [&>*]:flex-[0]"
            >
                <x-shop::products.card
                    class="min-w-[291px] max-md:h-fit max-md:min-w-56 max-sm:min-w-[192px]"
                    v-for="product in products"
                />
            </div>

            <!-- View All — desktop -->
            <div class="mt-10 flex justify-center max-lg:hidden" v-if="navigationLink">
                <a
                    :href="navigationLink"
                    class="daj-btn-view-all"
                    :aria-label="title"
                >
                    @lang('shop::app.components.products.carousel.view-all')
                    <span class="daj-arrow-icon">→</span>
                </a>
            </div>
        </div>

        <template v-if="isLoading">
            <x-shop::shimmer.products.carousel :navigation-link="$navigationLink ?? false" />
        </template>
    </script>

    <script type="module">
        app.component('v-products-carousel', {
            template: '#v-products-carousel-template',

            props: ['src', 'title', 'navigationLink'],

            data() {
                return {
                    isLoading: true,
                    products: [],
                    offset: 323,
                    isScreenMax2xl: window.innerWidth <= 1440,
                };
            },

            mounted() { this.getProducts(); },

            created()       { window.addEventListener('resize', this.updateScreenSize); },
            beforeDestroy() { window.removeEventListener('resize', this.updateScreenSize); },

            methods: {
                getProducts() {
                    this.$axios.get(this.src)
                        .then(response => {
                            this.isLoading = false;
                            this.products = response.data.data;
                        }).catch(error => console.log(error));
                },
                updateScreenSize() { this.isScreenMax2xl = window.innerWidth <= 1440; },
                swipeLeft()  { this.$refs.swiperContainer.scrollLeft -= this.offset; },
                swipeRight() {
                    const c = this.$refs.swiperContainer;
                    c.scrollLeft = (c.scrollLeft + c.clientWidth >= c.scrollWidth) ? 0 : c.scrollLeft + this.offset;
                },
            },
        });
    </script>
@endPushOnce
