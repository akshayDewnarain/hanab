<template>
    <aside class="rounded-2xl border border-list-border bg-list-surface p-4">
        <h2 class="m-0 text-sm font-semibold text-list-text">{{ title }}</h2>
        <p v-if="body" class="m-0 mt-2 text-sm leading-6 text-list-text-muted">{{ body }}</p>
        <ol v-if="steps?.length" class="mt-3 mb-0 list-decimal space-y-2 pl-5 text-sm leading-6 text-list-text">
            <li v-for="step in steps" :key="step">{{ step }}</li>
        </ol>
    </aside>
</template>

<script lang="ts" setup>
    defineOptions({ name: 'contextual-help' });

    defineProps<{
        title: string;
        body?: string;
        steps?: string[];
    }>();
</script>
