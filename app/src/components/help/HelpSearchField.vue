<template>
    <form @submit.prevent="submit">
        <div class="relative">
            <Icon class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-list-text-muted" icon="material-symbols:search-rounded" />
            <input
                v-model="term"
                class="help-search-input h-10 w-full rounded-xl border border-list-border bg-list-surface pr-9 pl-9 text-sm text-list-text"
                type="search"
                role="searchbox"
                autocomplete="off"
                :placeholder="t('HELP_SEARCH_PLACEHOLDER')"
                :aria-label="t('HELP_SEARCH_PLACEHOLDER')"
            />
            <button
                class="absolute top-1/2 right-2 inline-flex size-6 -translate-y-1/2 items-center justify-center rounded text-list-text-muted hover:text-list-text"
                :class="term ? '' : 'invisible'"
                type="button"
                :disabled="!term"
                :tabindex="term ? 0 : -1"
                :aria-label="t('HELP_CLEAR_SEARCH')"
                @click="clear"
            >
                <Icon class="size-4" icon="material-symbols:close-rounded" />
            </button>
        </div>
    </form>
</template>

<script lang="ts" setup>
    import { ref, watch } from 'vue';
    import { useRoute, useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';

    const props = defineProps<{ categoryId?: string }>();
    const { t } = useI18n();
    const route = useRouter();
    const current = useRoute();
    const term = ref(typeof current.query.q === 'string' ? current.query.q : '');

    watch(
        () => current.query.q,
        (value) => {
            const next = typeof value === 'string' ? value : '';
            if (next !== term.value) term.value = next;
        },
    );

    function submit(): void {
        const typed = term.value.trim();
        if (!typed) {
            void route.replace({ name: 'admin-help' });
            return;
        }
        const query: Record<string, string> = { q: typed };
        if (props.categoryId) query.category_id = props.categoryId;
        void route.push({ name: 'admin-help-search', query });
    }

    function clear(): void {
        term.value = '';
        submit();
    }
</script>

<style scoped>
    .help-search-input::-webkit-search-cancel-button,
    .help-search-input::-webkit-search-decoration {
        -webkit-appearance: none;
        appearance: none;
        display: none;
    }
</style>
