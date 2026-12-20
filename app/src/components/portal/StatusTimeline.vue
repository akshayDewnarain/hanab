<template>
    <ol class="relative m-0 list-none p-0">
        <li v-for="(item, index) in items" :key="item.id" class="relative flex gap-3 pb-4 last:pb-0">
            <div class="relative flex w-6 shrink-0 justify-center">
                <span v-if="index < items.length - 1" class="absolute top-6 bottom-[-1rem] w-px bg-list-border" aria-hidden="true" />
                <span
                    class="relative z-[1] grid size-6 place-items-center rounded-full text-xs font-semibold"
                    :class="item.state === 'upcoming' ? 'border border-list-border bg-list-surface text-list-text-muted' : 'bg-primary text-on-brand'"
                >
                    <Icon v-if="item.state === 'complete'" icon="material-symbols:check-rounded" class="size-3.5" aria-hidden="true" />
                    <span v-else>{{ index + 1 }}</span>
                </span>
            </div>
            <div class="min-w-0 pt-0.5">
                <p class="m-0 text-sm font-semibold" :class="item.state === 'upcoming' ? 'text-list-text-muted' : 'text-list-text'">{{ item.title }}</p>
                <p class="m-0 mt-0.5 text-xs leading-5 text-list-text-muted">{{ item.description }}</p>
            </div>
        </li>
    </ol>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';

    defineOptions({ name: 'status-timeline' });

    defineProps<{
        items: { id: string; title: string; description: string; state: 'complete' | 'active' | 'upcoming' }[];
    }>();
</script>
