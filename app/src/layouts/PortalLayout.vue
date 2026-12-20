<template>
    <main class="portal-shell flex h-dvh max-h-dvh w-full max-w-full overflow-hidden bg-list-canvas text-list-text">
        <div class="hidden h-full md:block">
            <Sidebar variant="portal" />
        </div>

        <div v-if="menuOpen" class="fixed inset-0 z-40 md:hidden">
            <div class="absolute inset-0 bg-slate-900/40" @click="menuOpen = false" />
            <div class="relative h-full w-60">
                <Sidebar variant="portal" />
            </div>
        </div>

        <div class="flex h-full min-h-0 min-w-0 w-full flex-col overflow-hidden">
            <PortalTopbar
                :customer-name="customerName"
                :menu-open="menuOpen"
                :show-menu-button="isCompact"
                @toggle-menu="menuOpen = !menuOpen"
            />
            <div class="min-h-0 min-w-0 flex-1 overflow-y-auto">
                <router-view />
            </div>
            <ModalContainer />
        </div>
    </main>
</template>

<script lang="ts" setup>
    import { onMounted, onBeforeUnmount, ref, watch } from 'vue';
    import { useRoute } from 'vue-router';
    import Sidebar from '@/components/navigation/Sidebar.vue';
    import PortalTopbar from '@/components/portal/PortalTopbar.vue';
    import ModalContainer from '@/components/modals/ModalContainer.vue';
    import http from '@/utils/http';
    import type { PortalMe } from '@/modules/types/field-service/portal.ts';

    defineOptions({ name: 'portal-layout' });

    const route = useRoute();
    const customerName = ref('');
    const menuOpen = ref(false);
    const isCompact = ref(false);

    function updateCompact(): void {
        isCompact.value = window.innerWidth < 768;
        if (!isCompact.value) menuOpen.value = false;
    }

    watch(() => route.fullPath, () => {
        menuOpen.value = false;
    });

    onMounted(async () => {
        updateCompact();
        window.addEventListener('resize', updateCompact);
        try {
            const response = await http.get<{ data: PortalMe }>('portal/me');
            customerName.value = response.data.data.customer.name;
        } catch {
            customerName.value = '';
        }
    });

    onBeforeUnmount(() => {
        window.removeEventListener('resize', updateCompact);
    });
</script>

<style scoped>
    .portal-shell {
        --color-sidebar-background: #00416e;
        --color-sidebar-background-gradient-from: #0a5284;
        --color-sidebar-background-gradient-to: #002d4d;
        --color-sidebar-hover-background: rgb(0 45 77 / 0.42);
        --color-sidebar-active-gradient-from: rgb(0 45 77 / 0.72);
        --color-sidebar-active-gradient-to: rgb(0 32 56 / 0.56);
        --color-sidebar-item-highlight-dark: rgb(0 45 77 / 0.5);
        --color-sidebar-border-highlight: rgb(255 255 255 / 0.16);
        --color-sidebar-text-muted: rgb(255 255 255 / 0.74);
    }
</style>
