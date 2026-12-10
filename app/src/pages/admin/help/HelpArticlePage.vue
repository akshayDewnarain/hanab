<template>
    <HelpShell :context="showContext" :label="article?.title || t('HELP_TITLE')">
        <div v-if="loading" class="flex min-h-40 items-center justify-center" role="status">
            <span class="size-10 animate-spin rounded-full border-2 border-list-border border-t-primary motion-reduce:animate-none" />
            <span class="sr-only">{{ t('HELP_LOADING') }}</span>
        </div>
        <p v-else-if="missing" class="m-0 rounded-2xl border border-list-border bg-list-surface px-4 py-8 text-sm text-list-text">{{ t('HELP_UNAVAILABLE') }}</p>
        <article
            v-else-if="article"
            ref="surface"
            class="ui-list-in min-w-0 overflow-hidden rounded-2xl border border-list-border bg-list-surface shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]"
        >
            <header class="relative isolate overflow-hidden bg-[linear-gradient(115deg,color-mix(in_srgb,var(--color-header-fade,#f6f9fe)_82%,white)_0%,var(--color-list-surface)_58%)] px-5 py-5 sm:px-6">
                <svg class="pointer-events-none absolute inset-0 z-0 h-full w-full max-md:translate-x-[16%] max-md:opacity-75" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                    <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-70" />
                    <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-50" />
                </svg>
                <span
                    v-if="categoryIcon"
                    class="pointer-events-none absolute right-5 bottom-3 z-[1] grid size-16 place-items-center rounded-2xl bg-primary-light text-primary max-sm:hidden"
                    aria-hidden="true"
                >
                    <Icon class="size-8" :icon="categoryIcon" />
                </span>
                <div class="relative z-[1] flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 max-w-2xl">
                        <router-link
                            v-if="article.category"
                            class="inline-flex items-center gap-1.5 rounded-full bg-primary-light px-2.5 py-0.5 text-xs font-semibold text-primary"
                            :to="{ name: 'admin-help-category', params: { slug: article.category.slug } }"
                        >
                            <Icon class="size-3.5" :icon="categoryIcon || 'material-symbols:menu-book-outline-rounded'" aria-hidden="true" />
                            {{ article.category.name }}
                        </router-link>
                        <h1 class="m-0 mt-2 text-2xl font-semibold text-list-text">{{ article.title }}</h1>
                        <p v-if="article.summary" class="m-0 mt-1 max-w-xl text-sm leading-6 text-list-text-muted">{{ article.summary }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <router-link
                            v-if="featurePath"
                            class="inline-flex h-9 items-center gap-1.5 rounded-full border border-list-border bg-list-surface px-3 text-sm font-medium text-list-text transition-colors duration-200 hover:border-primary hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                            :to="featurePath"
                        >
                            {{ t('HELP_OPEN_FEATURE') }}
                        </router-link>
                        <router-link
                            v-if="article.can_edit"
                            class="inline-flex h-9 items-center gap-1.5 rounded-full border border-list-border bg-list-surface px-3 text-sm font-medium text-list-text transition-colors duration-200 hover:border-primary hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                            :to="{ name: 'admin-help-edit', params: { id: article.id } }"
                        >
                            <Icon icon="material-symbols:edit-outline-rounded" class="size-4" aria-hidden="true" />
                            {{ t('HELP_EDIT') }}
                        </router-link>
                    </div>
                </div>
            </header>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-list-border px-5 py-3 text-xs text-list-text-muted sm:px-6">
                <span class="inline-flex items-center gap-1.5">
                    <Icon class="size-3.5" icon="material-symbols:calendar-today-outline-rounded" aria-hidden="true" />
                    {{ t('HELP_UPDATED', { date: updated }) }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <Icon class="size-3.5" icon="material-symbols:schedule-outline-rounded" aria-hidden="true" />
                    {{ t('HELP_READING_TIME', { count: minutes }) }}
                </span>
            </div>
            <div class="px-5 py-5 sm:px-6">
                <div v-if="headings.length >= 2" class="mb-4 xl:hidden">
                    <button
                        type="button"
                        class="flex h-10 w-full cursor-pointer items-center justify-between rounded-xl border border-list-border px-3 text-sm font-medium text-list-text"
                        :aria-expanded="contentsOpen"
                        aria-controls="help-contents"
                        @click="contentsOpen = !contentsOpen"
                    >
                        {{ t('HELP_IN_ARTICLE') }}
                        <Icon :icon="contentsOpen ? 'material-symbols:expand-less-rounded' : 'material-symbols:expand-more-rounded'" class="size-5 text-list-text-muted" aria-hidden="true" />
                    </button>
                    <Collapsible id="help-contents" :open="contentsOpen">
                        <UiTableOfContents class="pt-2" :label="t('HELP_IN_ARTICLE')" :items="headings" :active-id="activeId" :show-label="false" @select="goTo" />
                    </Collapsible>
                </div>
                <UiRichTextContent :document="article.content" :images="images" :destinations="destinations" :callout-labels="calloutLabels" @enlarge="enlarged = $event" />
                <section v-if="leftover.length" class="mt-5 flex flex-col gap-4">
                    <h2 class="m-0 text-base font-semibold text-list-text">{{ t('HELP_SCREENSHOTS') }}</h2>
                    <figure v-for="shot in leftover" :key="shot.id" class="m-0 max-w-3xl">
                        <button
                            type="button"
                            class="block w-full cursor-zoom-in overflow-hidden rounded-xl border border-list-border bg-list-canvas shadow-[0_16px_36px_-24px_rgba(15,23,42,0.55)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            :aria-label="shot.alt"
                            @click="enlarged = { src: shot.url, alt: shot.alt, caption: shot.caption }"
                        >
                            <img class="h-auto w-full object-contain" :src="shot.url" :alt="shot.alt" />
                        </button>
                        <figcaption v-if="shot.caption" class="mt-2 text-sm text-list-text-muted">{{ shot.caption }}</figcaption>
                    </figure>
                </section>
                <section class="mt-8 flex flex-wrap items-end justify-between gap-4 border-t border-list-border pt-4">
                    <div>
                        <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('HELP_FEEDBACK_QUESTION') }}</h2>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full border px-3 text-sm font-medium transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-60 motion-reduce:transition-none"
                                :class="article.feedback.mine === true ? 'border-primary bg-primary-light text-primary' : 'border-list-border text-list-text hover:border-primary'"
                                :disabled="savingFeedback"
                                :aria-pressed="article.feedback.mine === true"
                                @click="feedback(true)"
                            >
                                <Icon icon="material-symbols:thumb-up-outline-rounded" class="size-4" aria-hidden="true" />
                                {{ t('HELP_HELPFUL') }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full border px-3 text-sm font-medium transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-60 motion-reduce:transition-none"
                                :class="article.feedback.mine === false ? 'border-primary bg-primary-light text-primary' : 'border-list-border text-list-text hover:border-primary'"
                                :disabled="savingFeedback"
                                :aria-pressed="article.feedback.mine === false"
                                @click="feedback(false)"
                            >
                                <Icon icon="material-symbols:thumb-down-outline-rounded" class="size-4" aria-hidden="true" />
                                {{ t('HELP_NOT_HELPFUL') }}
                            </button>
                        </div>
                        <p v-if="thanks" class="m-0 mt-2 text-sm text-list-text-muted">{{ t('HELP_FEEDBACK_THANKS') }}</p>
                        <p v-else-if="feedbackError" class="m-0 mt-2 text-sm text-error">{{ t('HELP_FEEDBACK_FAILED') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <router-link
                            v-if="article.previous"
                            class="inline-flex h-9 items-center gap-1.5 rounded-full border border-list-border px-3 text-sm font-medium text-list-text transition-colors duration-200 hover:border-primary hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                            :to="{ name: 'admin-help-article', params: { slug: article.previous.slug } }"
                        >
                            <Icon icon="material-symbols:arrow-back-rounded" class="size-4" aria-hidden="true" />
                            {{ t('HELP_PREVIOUS_ARTICLE') }}
                        </router-link>
                        <router-link
                            v-if="article.next"
                            class="inline-flex h-9 max-w-full items-center gap-1.5 rounded-full bg-primary px-3 text-sm font-semibold text-on-brand transition-colors duration-200 hover:bg-highlight-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                            :to="{ name: 'admin-help-article', params: { slug: article.next.slug } }"
                        >
                            <span class="truncate">{{ t('HELP_NEXT_ARTICLE', { title: article.next.title }) }}</span>
                            <Icon icon="material-symbols:arrow-forward-rounded" class="size-4 shrink-0" aria-hidden="true" />
                        </router-link>
                    </div>
                </section>
            </div>
        </article>
        <template v-if="showContext" #context>
            <div v-if="headings.length >= 2" class="hidden rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] xl:block">
                <UiTableOfContents :label="t('HELP_IN_ARTICLE')" :items="headings" :active-id="activeId" @select="goTo" />
            </div>
            <section v-if="related.length" class="rounded-2xl border border-list-border bg-list-surface p-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)]">
                <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('HELP_RELATED') }}</h2>
                <div class="mt-2 flex flex-col">
                    <router-link
                        v-for="item in related"
                        :key="item.id"
                        class="flex items-center gap-2 rounded-lg px-2 py-2 text-sm text-list-text transition-colors duration-200 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                        :to="{ name: 'admin-help-article', params: { slug: item.slug } }"
                    >
                        <Icon class="size-4 shrink-0 text-list-text-muted" icon="material-symbols:description-outline-rounded" aria-hidden="true" />
                        <span class="min-w-0 flex-1 truncate">{{ item.title }}</span>
                        <Icon class="size-4 shrink-0 text-list-text-muted" icon="material-symbols:chevron-right-rounded" aria-hidden="true" />
                    </router-link>
                </div>
            </section>
        </template>
        <UiImageLightbox :open="enlarged !== null" :src="enlarged?.src ?? ''" :alt="enlarged?.alt ?? ''" :caption="enlarged?.caption" :close-label="t('HELP_CLOSE')" @close="enlarged = null" />
    </HelpShell>
</template>

<script lang="ts" setup>
    import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
    import { useRoute } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { Collapsible, UiImageLightbox, UiTableOfContents } from '@freelance/vue-ui';
    import { documentText, richTextHeadings, UiRichTextContent } from '@freelance/vue-ui/editor';
    import http from '@/utils/http';
    import HelpShell from '@/components/help/HelpShell.vue';
    import { imageIds } from '@/modules/help/document';
    import { useHelpCatalog } from '@/composables/useHelpCatalog';
    import { useHelpDestinations } from '@/composables/useHelpDestinations';
    import type { HelpArticle } from '@/modules/types/help/Help.ts';

    type Shot = { id: number; url: string; alt: string; caption: string | null };
    type Enlarged = { src: string; alt: string; caption: string | null };

    const { t, locale } = useI18n();
    const { destinations, load: loadDestinations } = useHelpDestinations();
    const { categories, load: loadCatalog } = useHelpCatalog();
    const route = useRoute();
    const article = ref<HelpArticle | null>(null);
    const missing = ref(false);
    const loading = ref(true);
    const shots = ref<Shot[]>([]);
    const enlarged = ref<Enlarged | null>(null);
    const thanks = ref(false);
    const feedbackError = ref(false);
    const contentsOpen = ref(false);
    const savingFeedback = ref(false);
    const activeId = ref<string | null>(null);
    const surface = ref<HTMLElement | null>(null);
    let observer: IntersectionObserver | null = null;
    const headings = computed(() => (article.value ? richTextHeadings(article.value.content) : []));
    const images = computed(() => Object.fromEntries(shots.value.map((shot) => [String(shot.id), shot.url])));
    const leftover = computed(() => {
        if (!article.value) return [];
        const used = imageIds(article.value.content);
        return shots.value.filter((shot) => !used.has(String(shot.id)));
    });
    const related = computed(() => (article.value?.related ?? []).slice(0, 4));
    const showContext = computed(() => headings.value.length >= 2 || related.value.length > 0);
    const categoryIcon = computed(() => {
        const slug = article.value?.category?.slug;
        if (!slug) return '';
        return categories.value.find((category) => category.slug === slug)?.icon || '';
    });
    const calloutLabels = computed(() => ({
        note: t('HELP_NOTE'),
        tip: t('HELP_TIP'),
        warning: t('HELP_WARNING'),
    }));
    const minutes = computed(() => {
        if (!article.value) return 1;
        const words = documentText(article.value.content).split(/\s+/).filter(Boolean).length;
        return Math.max(1, Math.round(words / 200));
    });
    const featurePath = computed(() => {
        const path = article.value?.feature_path ?? '';
        if (!path.startsWith('/') || path.startsWith('//') || path.includes('..')) return '';
        return path;
    });
    const updated = computed(() => {
        if (!article.value?.updated_at) return '';
        return new Intl.DateTimeFormat(locale.value === 'nl' ? 'nl-NL' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' }).format(
            new Date(article.value.updated_at),
        );
    });

    function revoke(): void {
        for (const shot of shots.value) URL.revokeObjectURL(shot.url);
        shots.value = [];
    }

    function scrollParent(element: HTMLElement | null): HTMLElement | null {
        let node = element?.parentElement ?? null;
        while (node) {
            const overflow = getComputedStyle(node).overflowY;
            if (overflow === 'auto' || overflow === 'scroll') return node;
            node = node.parentElement;
        }
        return null;
    }

    function observe(): void {
        observer?.disconnect();
        observer = null;
        if (headings.value.length < 2 || typeof IntersectionObserver === 'undefined') return;
        observer = new IntersectionObserver(
            (entries) => {
                const visible = entries
                    .filter((entry) => entry.isIntersecting)
                    .sort((left, right) => right.intersectionRatio - left.intersectionRatio)[0];
                if (visible?.target.id) activeId.value = visible.target.id;
            },
            { root: scrollParent(surface.value), rootMargin: '-10% 0px -70% 0px', threshold: [0, 1] },
        );
        for (const heading of headings.value) {
            const element = document.getElementById(heading.id);
            if (element) observer.observe(element);
        }
    }

    function goTo(id: string): void {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        document.getElementById(id)?.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
        activeId.value = id;
        contentsOpen.value = false;
        const next = `#${id}`;
        if (window.location.hash !== next) {
            history.replaceState(history.state, '', `${window.location.pathname}${window.location.search}${next}`);
        }
    }

    async function load(): Promise<void> {
        revoke();
        observer?.disconnect();
        missing.value = false;
        loading.value = true;
        article.value = null;
        enlarged.value = null;
        thanks.value = false;
        feedbackError.value = false;
        try {
            const response = await http.get<{ data: HelpArticle }>(`help/articles/slug/${route.params.slug}`);
            article.value = response.data.data;
            for (const file of article.value.attachments ?? []) {
                try {
                    const image = await http.get(`help/screenshots/${file.id}`, { responseType: 'blob' });
                    shots.value.push({
                        id: file.id,
                        url: URL.createObjectURL(image.data),
                        alt: file.alt_text,
                        caption: file.caption,
                    });
                } catch {
                    // A missing screenshot leaves the guide readable.
                }
            }
            activeId.value = headings.value[0]?.id ?? null;
            await nextTick();
            observe();
            const hash = route.hash.replace(/^#/, '');
            if (hash && document.getElementById(hash)) goTo(hash);
        } catch {
            missing.value = true;
        } finally {
            loading.value = false;
        }
    }

    async function feedback(helpful: boolean): Promise<void> {
        if (!article.value || savingFeedback.value || article.value.feedback.mine === helpful) return;
        savingFeedback.value = true;
        feedbackError.value = false;
        try {
            await http.post(`help/articles/${article.value.id}/feedback`, { helpful });
            const previous = article.value.feedback.mine;
            if (previous === true) article.value.feedback.helpful = Math.max(0, article.value.feedback.helpful - 1);
            if (previous === false) article.value.feedback.not_helpful = Math.max(0, article.value.feedback.not_helpful - 1);
            if (helpful) article.value.feedback.helpful += 1;
            else article.value.feedback.not_helpful += 1;
            article.value.feedback.mine = helpful;
            thanks.value = true;
        } catch {
            feedbackError.value = true;
        } finally {
            savingFeedback.value = false;
        }
    }

    watch(() => route.params.slug, () => void load());
    onMounted(() => {
        void loadDestinations();
        void loadCatalog();
        void load();
    });
    onBeforeUnmount(() => {
        observer?.disconnect();
        revoke();
    });
</script>
