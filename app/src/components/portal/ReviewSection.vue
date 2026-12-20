<template>
    <section class="rounded-2xl border border-list-border bg-list-surface p-4">
        <div class="mb-3 flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-list-canvas text-primary" aria-hidden="true">
                    <Icon :icon="icon" class="size-5" />
                </span>
                <h2 class="m-0 text-sm font-semibold text-list-text">{{ title }}</h2>
            </div>
            <button
                type="button"
                class="cursor-pointer text-xs font-semibold text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                @click="$emit('edit')"
            >
                {{ editLabel }}
            </button>
        </div>
        <dl class="grid gap-3 sm:grid-cols-2">
            <div v-for="item in items" :key="item.label" :class="item.wide ? 'sm:col-span-2' : ''">
                <dt class="text-xs font-medium text-list-text-muted">{{ item.label }}</dt>
                <dd class="m-0 mt-0.5 whitespace-pre-wrap break-words text-sm font-semibold text-list-text">{{ item.value }}</dd>
            </div>
        </dl>
    </section>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';

    defineOptions({ name: 'review-section' });

    defineProps<{
        title: string;
        icon: string;
        editLabel: string;
        items: { label: string; value: string; wide?: boolean }[];
    }>();

    defineEmits<{
        edit: [];
    }>();
</script>
