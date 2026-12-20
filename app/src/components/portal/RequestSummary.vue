<template>
    <aside class="rounded-2xl border border-list-border bg-list-surface p-4 xl:sticky xl:top-3">
        <h2 class="m-0 text-sm font-semibold text-list-text">{{ title }}</h2>
        <dl class="mt-3 grid gap-0">
            <div v-for="item in items" :key="item.label" class="border-t border-list-border py-2.5 first:border-t-0 first:pt-0">
                <dt class="text-xs font-medium text-list-text-muted">{{ item.label }}</dt>
                <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ item.value }}</dd>
            </div>
        </dl>
    </aside>
</template>

<script lang="ts" setup>
    defineOptions({ name: 'request-summary' });

    defineProps<{
        title: string;
        items: { label: string; value: string }[];
    }>();
</script>
