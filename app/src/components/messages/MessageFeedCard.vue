<template>
    <article
        class="rounded-2xl border px-4 py-3.5 text-list-text shadow-[0_1px_2px_rgba(15,23,42,0.04),0_10px_24px_-18px_rgba(15,23,42,0.28)] transition-[background-color,border-color,box-shadow] duration-200 ease-out motion-reduce:transition-none hover:shadow-[0_10px_24px_-16px_rgba(15,23,42,0.35)]"
        :class="
            unread
                ? 'border-primary/20 border-l-[3px] border-l-primary bg-[color-mix(in_srgb,var(--color-primary)_7%,var(--color-list-surface))]'
                : 'border-list-border bg-list-surface'
        "
    >
        <header class="flex items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl" :class="appearance.box">
                <Icon :icon="appearance.icon" class="size-5" aria-hidden="true" />
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
                    <h2 class="m-0 flex min-w-0 flex-1 items-center gap-2 text-[15px] leading-5 font-semibold text-list-text">
                        <span class="min-w-0 break-words">{{ message.title }}</span>
                        <span v-if="unread" class="size-1.5 shrink-0 rounded-full bg-primary transition-opacity duration-200 motion-reduce:transition-none" :title="t('MESSAGES_NEW_BADGE')">
                            <span class="sr-only">{{ t('MESSAGES_NEW_BADGE') }}</span>
                        </span>
                    </h2>
                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold tracking-wide uppercase" :class="appearance.badge">
                        {{ categoryLabel }}
                    </span>
                </div>
                <p class="m-0 mt-1 text-xs text-list-text-muted">{{ meta }}</p>
                <p class="mt-2 line-clamp-3 max-w-[68ch] text-sm leading-6 text-list-text-muted">{{ message.text }}</p>
            </div>
        </header>
        <footer class="mt-3 flex items-center justify-between gap-3">
            <UiReactionControl
                :options="reactionOptions"
                :model-value="selectedReaction"
                :counts="reactionCounts"
                default-id="like"
                :labels="reactionLabels"
                @select="onSelect"
            />
            <button type="button" class="inline-flex h-8 shrink-0 cursor-pointer items-center gap-1 text-sm font-semibold text-primary hover:underline focus-visible:outline-2 focus-visible:outline-primary" @click="emit('open', message)">
                {{ t('MESSAGES_READ_MORE') }}
                <Icon icon="material-symbols:arrow-forward-rounded" class="size-4" aria-hidden="true" />
            </button>
        </footer>
    </article>
</template>

<script lang="ts" setup>
    import type { FeedMessage } from '@/composables/useMessages';
    import { formatMessageDate, messageCategoryAppearance, messageSource } from '@/modules/messages/messagePresentation';
    import { emojiForReactionId, MESSAGE_REACTIONS, reactionIdForEmoji } from '@/modules/messages/reactions';
    import { UiReactionControl } from '@freelance/vue-ui';
    import { Icon } from '@iconify/vue';
    import { computed } from 'vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'MessageFeedCard' });

    const props = defineProps<{
        message: FeedMessage;
        unread?: boolean;
    }>();

    const emit = defineEmits<{
        react: [id: string, emoji: string | null];
        open: [message: FeedMessage];
    }>();

    const { t, locale } = useI18n();
    const appearance = computed(() => {
        const tone = messageCategoryAppearance(props.message.category);
        if (tone.tone === 'success') return { icon: tone.icon, box: 'bg-success-light text-success', badge: 'bg-success-light text-success' };
        if (tone.tone === 'warning') return { icon: tone.icon, box: 'bg-warning-light text-warning', badge: 'bg-warning-light text-warning' };
        return { icon: tone.icon, box: 'bg-primary-light text-primary', badge: 'bg-primary-light text-primary' };
    });
    const meta = computed(() => {
        const date = formatMessageDate(props.message.publishedAt ?? props.message.updatedAt, locale.value);
        const source = messageSource(props.message, t);
        return date ? `${date} · ${source}` : source;
    });
    const categoryLabel = computed(() =>
        props.message.category === 'company' ? t('MESSAGES_FILTER_COMPANY') : t(`MESSAGE_CATEGORY_${props.message.category.toUpperCase()}`),
    );
    const reactionOptions = computed(() =>
        MESSAGE_REACTIONS.map((item) => ({ id: item.id, emoji: item.emoji, label: t(item.labelKey) })),
    );
    const reactionCounts = computed(() =>
        MESSAGE_REACTIONS.map((item) => ({
            id: item.id,
            count: props.message.reactions.find((reaction) => reaction.emoji === item.emoji)?.count ?? 0,
        })),
    );
    const reactionTotal = computed(() => reactionCounts.value.reduce((sum, item) => sum + item.count, 0));
    const reactionLabels = computed(() => ({
        open: t('MESSAGE_REACTION_OPEN'),
        remove: t('MESSAGE_REACTION_REMOVE'),
        reactions: t('MESSAGE_REACTIONS_VIEW'),
        count: reactionTotal.value === 1 ? t('MESSAGE_REACTION_COUNT_ONE') : t('MESSAGE_REACTION_COUNT', { count: reactionTotal.value }),
    }));
    const selectedReaction = computed(() => reactionIdForEmoji(props.message.reaction));

    function onSelect(id: string | null): void {
        emit('react', props.message.id, emojiForReactionId(id));
    }
</script>
