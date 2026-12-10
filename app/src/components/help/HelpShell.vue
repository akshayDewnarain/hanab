<template>
    <PageLayout :label="label">
        <div class="relative flex min-h-0 flex-1 flex-col">
            <div class="min-h-0 flex-1 overflow-y-auto pt-4 pb-4">
                <div class="grid items-start gap-4" :class="context ? 'xl:grid-cols-[15rem_minmax(0,1fr)_16.5rem]' : 'xl:grid-cols-[15rem_minmax(0,1fr)]'">
                    <HelpDocNav />
                    <div class="min-w-0">
                        <slot />
                    </div>
                    <aside v-if="context" class="flex min-w-0 flex-col gap-3 xl:sticky xl:top-0">
                        <slot name="context" />
                    </aside>
                </div>
            </div>
            <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-4 bg-gradient-to-t from-list-canvas to-transparent"></div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { PageLayout } from '@freelance/vue-ui';
    import HelpDocNav from '@/components/help/HelpDocNav.vue';

    defineProps<{ label: string; context?: boolean }>();
</script>
