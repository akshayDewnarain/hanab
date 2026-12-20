<template>
    <div ref="root" class="relative">
        <button
            type="button"
            class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            :aria-expanded="open"
            aria-haspopup="menu"
            @click="open = !open"
        >
            <Icon icon="material-symbols:add-rounded" class="size-4" aria-hidden="true" />
            {{ t('PORTAL_NAV_NEW') }}
            <Icon icon="material-symbols:expand-more-rounded" class="size-4" aria-hidden="true" />
        </button>
        <div
            v-if="open"
            class="absolute right-0 z-20 mt-2 w-72 rounded-xl border border-list-border bg-list-surface p-1.5 shadow-lg"
            role="menu"
            :aria-label="t('PORTAL_NAV_NEW')"
        >
            <RouterLink
                :to="{ name: 'portal-request-create', query: { type: 'fault' } }"
                class="flex items-start gap-3 rounded-lg px-3 py-2.5 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                role="menuitem"
                @click="open = false"
            >
                <Icon icon="material-symbols:report-outline-rounded" class="mt-0.5 size-5 shrink-0 text-primary" aria-hidden="true" />
                <span>
                    <span class="block text-sm font-semibold text-list-text">{{ t('PORTAL_ACTION_FAULT') }}</span>
                    <span class="mt-0.5 block text-xs leading-5 text-list-text-muted">{{ t('PORTAL_ACTION_FAULT_HINT') }}</span>
                </span>
            </RouterLink>
            <RouterLink
                :to="{ name: 'portal-request-create', query: { type: 'maintenance' } }"
                class="flex items-start gap-3 rounded-lg px-3 py-2.5 hover:bg-list-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                role="menuitem"
                @click="open = false"
            >
                <Icon icon="material-symbols:handyman-outline-rounded" class="mt-0.5 size-5 shrink-0 text-primary" aria-hidden="true" />
                <span>
                    <span class="block text-sm font-semibold text-list-text">{{ t('PORTAL_ACTION_MAINTENANCE') }}</span>
                    <span class="mt-0.5 block text-xs leading-5 text-list-text-muted">{{ t('PORTAL_ACTION_MAINTENANCE_HINT') }}</span>
                </span>
            </RouterLink>
        </div>
    </div>
</template>

<script lang="ts" setup>
    import { onBeforeUnmount, onMounted, ref } from 'vue';
    import { RouterLink } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';

    defineOptions({ name: 'portal-create-menu' });

    const { t } = useI18n();
    const open = ref(false);
    const root = ref<HTMLElement | null>(null);

    function onPointer(event: PointerEvent): void {
        if (!open.value) return;
        if (root.value?.contains(event.target as Node)) return;
        open.value = false;
    }

    function onKey(event: KeyboardEvent): void {
        if (event.key === 'Escape') open.value = false;
    }

    onMounted(() => {
        window.addEventListener('pointerdown', onPointer);
        window.addEventListener('keydown', onKey);
    });

    onBeforeUnmount(() => {
        window.removeEventListener('pointerdown', onPointer);
        window.removeEventListener('keydown', onKey);
    });
</script>
