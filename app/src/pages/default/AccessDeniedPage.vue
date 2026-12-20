<template>
    <section class="mx-auto flex min-h-dvh max-w-lg flex-col items-start justify-center gap-3 px-6">
        <h1 class="m-0 text-2xl font-semibold text-list-text">{{ t('MODULE_ACCESS_DENIED_TITLE') }}</h1>
        <p class="m-0 text-sm leading-6 text-list-text-muted">{{ t('MODULE_ACCESS_DENIED_BODY') }}</p>
        <button type="button" class="cursor-pointer rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-brand" @click="logout">
            {{ t('SIDEBAR_ITEM_LOGOUT') }}
        </button>
    </section>
</template>

<script lang="ts" setup>
    import { useI18n } from 'vue-i18n';
    import { useRouter } from 'vue-router';
    import http from '@/utils/http';
    import { useAuthStore } from '@/stores/auth';

    const { t } = useI18n();
    const router = useRouter();
    const auth = useAuthStore();

    async function logout(): Promise<void> {
        try {
            await http.post('/logout', {}, { baseURL: import.meta.env.VITE_API_URL + '/api' });
        } finally {
            auth.logout();
            await router.push({ name: 'login' });
        }
    }
</script>
