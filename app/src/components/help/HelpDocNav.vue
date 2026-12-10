<template>
    <nav class="rounded-2xl border border-list-border bg-list-surface p-2 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]" :aria-label="t('HELP_DOCS_NAV')">
        <button
            type="button"
            class="flex h-10 w-full cursor-pointer items-center justify-between rounded-xl px-2 text-sm font-semibold text-list-text xl:hidden"
            :aria-expanded="mobileOpen"
            aria-controls="help-doc-nav"
            @click="mobileOpen = !mobileOpen"
        >
            <span class="inline-flex items-center gap-2">
                <Icon class="size-4 text-primary" icon="material-symbols:menu-book-outline-rounded" aria-hidden="true" />
                {{ t('HELP_NAV') }}
            </span>
            <Icon :icon="mobileOpen ? 'material-symbols:expand-less-rounded' : 'material-symbols:expand-more-rounded'" class="size-5 text-list-text-muted" aria-hidden="true" />
        </button>
        <div id="help-doc-nav" :class="mobileOpen ? 'mt-1' : 'mt-1 hidden xl:block'">
            <HelpSearchField v-if="showSearch" class="mb-2 px-1" />
            <router-link
                class="flex h-9 items-center gap-2 rounded-lg px-2 text-sm font-medium transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                :class="overview ? 'bg-primary-light text-primary' : 'text-list-text hover:bg-list-canvas'"
                :to="{ name: 'admin-help' }"
                :aria-current="overview ? 'page' : undefined"
            >
                <Icon class="size-4 shrink-0" icon="material-symbols:home-outline-rounded" aria-hidden="true" />
                {{ t('HELP_OVERVIEW') }}
            </router-link>
            <p class="m-0 px-2 pt-3 pb-1 text-xs font-semibold tracking-wide text-list-text-muted">{{ t('HELP_NAV') }}</p>
            <div v-for="category in sections" :key="category.id" class="mt-0.5">
                <button
                    type="button"
                    class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-left text-sm font-medium transition-colors duration-200 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                    :class="category.slug === activeCategorySlug ? 'bg-primary-light text-primary' : 'text-list-text'"
                    :aria-expanded="isOpen(category.id)"
                    :aria-controls="`help-category-${category.id}`"
                    @click="toggle(category.id)"
                >
                    <Icon class="size-4 shrink-0 text-primary" :icon="category.icon || 'material-symbols:menu-book-outline-rounded'" aria-hidden="true" />
                    <span class="min-w-0 flex-1 truncate">{{ category.name }}</span>
                    <Icon
                        class="size-4 shrink-0 text-list-text-muted transition-transform duration-200 motion-reduce:transition-none"
                        :class="isOpen(category.id) ? 'rotate-90' : ''"
                        icon="material-symbols:chevron-right-rounded"
                        aria-hidden="true"
                    />
                </button>
                <Collapsible :id="`help-category-${category.id}`" :open="isOpen(category.id)">
                    <div class="flex flex-col py-0.5">
                        <router-link
                            v-for="guide in category.guides"
                            :key="guide.id"
                            class="rounded-lg py-1.5 pr-2 pl-8 text-sm transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                            :class="guide.slug === activeSlug ? 'bg-primary-light font-medium text-primary' : 'text-list-text hover:bg-list-canvas'"
                            :to="{ name: 'admin-help-article', params: { slug: guide.slug } }"
                            :aria-current="guide.slug === activeSlug ? 'page' : undefined"
                            :title="guide.title"
                        >
                            <span class="block truncate">{{ guide.title }}</span>
                        </router-link>
                    </div>
                </Collapsible>
            </div>
        </div>
    </nav>
</template>

<script lang="ts" setup>
    import { computed, onMounted, ref, watch } from 'vue';
    import { useRoute } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { Collapsible } from '@freelance/vue-ui';
    import HelpSearchField from '@/components/help/HelpSearchField.vue';
    import { useHelpCatalog } from '@/composables/useHelpCatalog';

    const { t } = useI18n();
    const route = useRoute();
    const { categories, expanded, load, toggleCategory } = useHelpCatalog();
    const mobileOpen = ref(false);
    const activeSlug = computed(() => (route.name === 'admin-help-article' && typeof route.params.slug === 'string' ? route.params.slug : ''));
    const activeCategorySlug = computed(() => (route.name === 'admin-help-category' && typeof route.params.slug === 'string' ? route.params.slug : ''));
    const overview = computed(() => route.name === 'admin-help');
    const showSearch = computed(() => route.name === 'admin-help-article' || route.name === 'admin-help-category');
    const sections = computed(() => categories.value.filter((category) => (category.guides?.length ?? 0) > 0));

    function containsActive(id: number): boolean {
        const category = sections.value.find((item) => item.id === id);
        if (!category) return false;
        if (category.slug === activeCategorySlug.value) return true;
        return !!category.guides?.some((guide) => guide.slug === activeSlug.value);
    }

    function isOpen(id: number): boolean {
        if (id in expanded.value) return expanded.value[id] === true;
        return containsActive(id);
    }

    function toggle(id: number): void {
        toggleCategory(id, !isOpen(id));
    }

    watch(
        () => route.fullPath,
        () => {
            mobileOpen.value = false;
        },
    );

    onMounted(() => void load());
</script>
