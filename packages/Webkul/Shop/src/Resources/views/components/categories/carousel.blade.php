<v-categories-carousel
    src="{{ $src }}"
    title="{{ $title }}"
    navigation-link="{{ $navigationLink ?? '' }}"
>
    <x-shop::shimmer.categories.carousel
        :count="8"
        :navigation-link="$navigationLink ?? false"
    />
</v-categories-carousel>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-categories-carousel-template"
    >
        <div
            class="daj-categories-wrapper container max-lg:px-8 max-md:!px-0"
            v-if="! isLoading && categories?.length"
        >
            <!-- Section Header -->
            <div class="daj-section-header px-0 max-md:px-4" v-if="title">
                <span class="daj-section-pip"></span>
                <h2
                    class="font-dmserif text-2xl font-semibold max-md:text-xl"
                    style="color:#1a1a1a;"
                    v-text="title"
                ></h2>
            </div>

            <div class="relative">
                <div
                    ref="swiperContainer"
                    class="scrollbar-hide flex gap-10 overflow-auto scroll-smooth max-lg:gap-5 max-sm:gap-3"
                >
                    <div
                        class="daj-animate grid min-w-[120px] max-w-[120px] grid-cols-1 justify-items-center gap-3 max-md:min-w-20 max-md:max-w-20 max-md:gap-2 max-md:first:ml-4 max-sm:min-w-[64px] max-sm:max-w-[64px] max-sm:gap-1.5"
                        v-for="(category, i) in categories"
                        :class="'daj-animate-d' + Math.min(i+1,6)"
                    >
                        <a
                            :href="category.slug"
                            class="daj-category-circle h-[110px] w-[110px] rounded-full bg-zinc-100 max-md:h-20 max-md:w-20 max-sm:h-[62px] max-sm:w-[62px]"
                            :aria-label="category.name"
                        >
                            <x-shop::media.images.lazy
                                ::src="category.logo?.small_image_url || fallback"
                                ::srcset="`
                                    ${(category.logo?.small_image_url || fallback)} 60w,
                                    ${(category.logo?.medium_image_url || fallback)} 110w,
                                    ${(category.logo?.large_image_url || fallback)} 300w
                                `"
                                sizes="(max-width: 640px) 62px, 110px"
                                width="110"
                                height="110"
                                class="w-full rounded-full max-sm:h-[62px] max-sm:w-[62px]"
                                ::alt="category.name"
                            />
                        </a>

                        <a :href="category.slug">
                            <p
                                class="daj-category-name text-center text-sm font-medium max-sm:text-xs"
                                style="color:#1a1a1a;"
                                v-text="category.name"
                            ></p>
                        </a>
                    </div>
                </div>

                <!-- Left Arrow -->
                <span
                    class="daj-arrow icon-arrow-left-stylish absolute -left-10 top-9 flex h-[46px] w-[46px] cursor-pointer items-center justify-center rounded-full text-xl max-lg:-left-7 max-md:hidden"
                    role="button"
                    aria-label="@lang('shop::components.carousel.previous')"
                    tabindex="0"
                    @click="swipeLeft"
                ></span>

                <!-- Right Arrow -->
                <span
                    class="daj-arrow icon-arrow-right-stylish absolute -right-6 top-9 flex h-[46px] w-[46px] cursor-pointer items-center justify-center rounded-full text-xl max-lg:-right-7 max-md:hidden"
                    role="button"
                    aria-label="@lang('shop::components.carousel.next')"
                    tabindex="0"
                    @click="swipeRight"
                ></span>
            </div>
        </div>

        <template v-if="isLoading">
            <x-shop::shimmer.categories.carousel
                :count="8"
                :navigation-link="$navigationLink ?? false"
            />
        </template>
    </script>

    <script type="module">
        app.component('v-categories-carousel', {
            template: '#v-categories-carousel-template',

            props: ['src', 'title', 'navigationLink'],

            data() {
                return {
                    isLoading: true,
                    categories: [],
                    offset: 323,
                    fallback: "{{ bagisto_asset('images/small-product-placeholder.webp') }}"
                };
            },

            mounted() {
                this.getCategories();
            },

            updated() {
                // Trigger scroll-reveal for dynamically added items
                this.$nextTick(() => {
                    document.querySelectorAll('.daj-animate:not(.daj-visible)').forEach(el => {
                        const rect = el.getBoundingClientRect();
                        if (rect.top < window.innerHeight) el.classList.add('daj-visible');
                    });
                });
            },

            methods: {
                getCategories() {
                    this.$axios.get(this.src)
                        .then(response => {
                            this.isLoading = false;
                            this.categories = response.data.data;
                        }).catch(error => console.log(error));
                },
                swipeLeft()  { this.$refs.swiperContainer.scrollLeft -= this.offset; },
                swipeRight() { this.$refs.swiperContainer.scrollLeft += this.offset; },
            },
        });
    </script>
@endPushOnce
