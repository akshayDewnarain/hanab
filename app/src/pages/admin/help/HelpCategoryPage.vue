<template>
    <HelpShell :label="category?.name || t('HELP_CATEGORY')">
        <p v-if="missing" class="m-0 rounded-2xl border border-list-border bg-list-surface px-4 py-8 text-sm text-list-text">{{ t('HELP_UNAVAILABLE') }}</p>
        <template v-else-if="category">
            <header class="ui-list-in relative isolate overflow-hidden rounded-2xl border border-list-border bg-[linear-gradient(110deg,var(--color-list-surface)_42%,var(--color-header-fade,#f6f9fe)_100%)] px-5 py-5 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                <svg class="pointer-events-none absolute inset-0 z-0 h-full w-full max-md:translate-x-[16%] max-md:opacity-75" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                    <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-50" />
                    <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-[0.38]" />
                </svg>
                <div class="relative z-[1] flex items-start gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-light text-primary">
                        <Icon class="size-5" :icon="category.icon || 'material-symbols:menu-book-outline-rounded'" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <h1 class="m-0 text-xl font-semibold text-list-text">{{ category.name }}</h1>
                        <p v-if="category.description" class="m-0 mt-1 max-w-2xl text-sm text-list-text-muted">{{ category.description }}</p>
                        <p class="m-0 mt-1 text-xs font-medium text-list-text-muted">{{ t('HELP_ARTICLE_COUNT', { count: articles.length }) }}</p>
                    </div>
                </div>
            </header>
            <div class="mt-3">
                <label class="relative block">
                    <Icon class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-list-text-muted" icon="material-symbols:search-rounded" />
                    <input
                        v-model="filter"
                        class="h-10 w-full rounded-xl border border-list-border bg-list-surface pr-3 pl-9 text-sm text-list-text"
                        type="search"
                        :placeholder="t('HELP_SEARCH_PLACEHOLDER')"
                        :aria-label="t('HELP_FILTER_GUIDES')"
                    />
                </label>
            </div>
            <p v-if="!filtered.length" class="m-0 mt-4 rounded-2xl border border-dashed border-list-border bg-list-surface px-4 py-8 text-center text-sm text-list-text-muted">
                {{ filter.trim() ? t('HELP_NO_RESULTS') : t('HELP_EMPTY') }}
            </p>
            <div v-else class="mt-3 flex flex-col gap-2">
                <HelpArticleCard v-for="article in filtered" :key="article.id" :article="article" :show-category="false" />
            </div>
        </template>
    </HelpShell>
</template>

<script lang="ts" setup>
    import { computed, onMounted, ref, watch } from 'vue';
    import { useRoute } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import http from '@/utils/http';
    import HelpArticleCard from '@/components/help/HelpArticleCard.vue';
    import HelpShell from '@/components/help/HelpShell.vue';
    import type { HelpCard, HelpCategory } from '@/modules/types/help/Help.ts';

    const { t } = useI18n();
    const route = useRoute();
    const category = ref<HelpCategory | null>(null);
    const articles = ref<HelpCard[]>([]);
    const missing = ref(false);
    const filter = ref('');
    const filtered = computed(() => {
        const needle = filter.value.trim().toLowerCase();
        if (!needle) return articles.value;
        return articles.value.filter((article) => `${article.title} ${article.summary ?? ''}`.toLowerCase().includes(needle));
    });

    async function load(): Promise<void> {
        missing.value = false;
        filter.value = '';
        const listed = await http.get<{ data: HelpCategory[] }>('help/categories');
        const match = (listed.data.data ?? []).find((item) => item.slug === route.params.slug);
        if (!match) {
            category.value = null;
            articles.value = [];
            missing.value = true;
            return;
        }
        category.value = match;
        const results = await http.get<{ data: HelpCard[] }>('help/search', { params: { category_id: match.id } });
        articles.value = results.data.data ?? [];
    }

    watch(() => route.params.slug, () => void load());
    onMounted(load);
</script>
