<template>
    <section class="flex flex-col bg-list-surface text-list-text">
        <header class="border-b border-list-border px-4 py-3">
            <h2 class="m-0 text-base font-semibold">{{ t('USERS_PENDING_TITLE') }}</h2>
            <p class="m-0 mt-1 text-sm text-list-text-muted">{{ t('USERS_PENDING_BODY') }}</p>
        </header>
        <dl class="grid gap-2 px-4 py-4 text-sm">
            <div>
                <dt class="text-list-text-muted">{{ t('LOGIN_EMAIL') }}</dt>
                <dd class="m-0 font-medium">{{ details.email }}</dd>
            </div>
            <div>
                <dt class="text-list-text-muted">{{ t('USERS_STATUS') }}</dt>
                <dd class="m-0 font-medium">{{ t('USERS_INVITE_PENDING') }}</dd>
            </div>
            <div v-if="details.expires_at">
                <dt class="text-list-text-muted">{{ t('USERS_EXPIRES_AT') }}</dt>
                <dd class="m-0 font-medium">{{ formattedExpiry }}</dd>
            </div>
            <div v-if="details.role_name">
                <dt class="text-list-text-muted">{{ t('USERS_ROLE') }}</dt>
                <dd class="m-0 font-medium">{{ details.role_name }}</dd>
            </div>
            <p class="m-0 text-list-text-muted">{{ t('USERS_PENDING_NONE_SENT') }}</p>
        </dl>
        <footer class="flex flex-wrap justify-end gap-2 border-t border-list-border px-4 py-3">
            <button type="button" class="inline-flex h-10 cursor-pointer items-center rounded-full px-4 text-sm font-semibold" @click="dismissModal">{{ t('USERS_CLOSE') }}</button>
            <button type="button" class="inline-flex h-10 cursor-pointer items-center rounded-full border border-list-border px-4 text-sm font-semibold" @click="view">{{ t('USERS_VIEW_INVITATION') }}</button>
            <button type="button" class="inline-flex h-10 cursor-pointer items-center rounded-full bg-primary px-4 text-sm font-semibold text-on-brand" @click="revoke">{{ t('USERS_REVOKE_CONFIRM') }}</button>
        </footer>
    </section>
</template>

<script lang="ts" setup>
    import ConfirmationModal from '@/components/modals/content-modals/ConfirmationModal.vue';
    import { useModalService } from '@/composables/useModalService';
    import { useToastService } from '@/composables/useToastService';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType';
    import { ModalType } from '@/modules/enums/support/modals/ModalType';
    import { ModalVariant } from '@/modules/enums/support/modals/ModalVariant';
    import http from '@/utils/http';
    import { computed, inject } from 'vue';
    import { useI18n } from 'vue-i18n';

    defineOptions({ name: 'InvitationConflictModal' });

    const incoming = defineProps<{
        props: {
            email: string;
            expires_at?: string | null;
            invitation_id: number;
            role_name?: string | null;
            onView: (email: string) => void;
            onChanged: () => void;
        };
    }>();

    const dismissModal = inject<() => void>('dismissModal', () => undefined);
    const { t, locale } = useI18n();
    const modalService = useModalService();
    const toast = useToastService();
    const details = incoming.props;
    const formattedExpiry = computed(() => {
        if (!details.expires_at) return '';
        const date = new Date(details.expires_at);
        if (Number.isNaN(date.getTime())) return details.expires_at;
        return new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
    });

    function view(): void {
        details.onView(details.email);
        dismissModal();
    }

    async function revoke(): Promise<void> {
        const confirmed = await modalService.open({
            title: 'USERS_REVOKE_TITLE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: ConfirmationModal,
            props: { message: 'USERS_REVOKE_BODY', variant: ModalVariant.WARNING },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'USERS_REVOKE_CONFIRM', variant: ModalActionType.PRIMARY, target: ModalActionTarget.CONFIRM },
            ],
        });
        if (confirmed.type !== ModalResultType.ACCEPT) return;
        try {
            await http.post(`user-invitations/${details.invitation_id}/revoke`);
            toast.success('USERS_REVOKED');
            details.onChanged();
            dismissModal();
        } catch {
            toast.error('USERS_INVITE_FAILED');
        }
    }
</script>
