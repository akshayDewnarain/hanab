import http from '@/utils/http.ts';
import type { ListViewConfigInterface } from '@/modules/types/support/list-views/ListViewConfigInterface.ts';
import type { ListViewConfigData } from '@/modules/types/support/list-views/ListViewConfigData.ts';
import type { ListViewConfigScope } from '@/modules/enums/support/list-views/ListViewConfigScope.ts';
import type { ListViewPreferenceInterface } from '@/modules/types/support/list-views/ListViewPreferenceInterface.ts';
import type { ListViewSettingsInterface } from '@/modules/types/support/list-views/ListViewSettingsInterface.ts';

export type ListViewConfigPayload = {
    entity: string;
    name: string;
    description?: string | null;
    scope: ListViewConfigScope;
    configuration: ListViewConfigData;
    is_default?: boolean;
};

export default class ListViewConfig {
    static async index(entity: string): Promise<ListViewConfigInterface[]> {
        const response = await http.get('list-view-configs', { params: { entity } });
        return (response.data?.data ?? []) as ListViewConfigInterface[];
    }

    static async globalIndex(entity?: string): Promise<ListViewConfigInterface[]> {
        const response = await http.get('list-view-configs', {
            params: entity ? { entity, scope: 'global' } : { scope: 'global' },
        });
        return (response.data?.data ?? []) as ListViewConfigInterface[];
    }

    static async show(id: number): Promise<ListViewConfigInterface> {
        const response = await http.get(`list-view-configs/${id}`);
        return response.data.data as ListViewConfigInterface;
    }

    static async store(payload: ListViewConfigPayload): Promise<ListViewConfigInterface> {
        const response = await http.post('list-view-configs', payload);
        return response.data.data as ListViewConfigInterface;
    }

    static async update(
        id: number,
        payload: Partial<Pick<ListViewConfigPayload, 'name' | 'description' | 'configuration'>>,
    ): Promise<ListViewConfigInterface> {
        const response = await http.patch(`list-view-configs/${id}`, payload);
        return response.data.data as ListViewConfigInterface;
    }

    static async destroy(id: number): Promise<void> {
        await http.delete(`list-view-configs/${id}`);
    }

    static async duplicate(
        id: number,
        payload: { name?: string; description?: string | null; scope?: ListViewConfigScope } = {},
    ): Promise<ListViewConfigInterface> {
        const response = await http.post(`list-view-configs/${id}/duplicate`, payload);
        return response.data.data as ListViewConfigInterface;
    }

    static async setGlobalDefault(id: number, isDefault = true): Promise<ListViewConfigInterface> {
        const response = await http.put(`list-view-configs/${id}/default`, { is_default: isDefault });
        return response.data.data as ListViewConfigInterface;
    }

    static async preference(entity: string): Promise<ListViewPreferenceInterface & { explicit: boolean }> {
        const response = await http.get('list-view-preferences', { params: { entity } });
        return response.data.data as ListViewPreferenceInterface & { explicit: boolean };
    }

    static async savePreference(entity: string, listViewConfigId: number | null): Promise<ListViewPreferenceInterface> {
        const response = await http.put('list-view-preferences', {
            entity,
            list_view_config_id: listViewConfigId,
        });
        return response.data.data as ListViewPreferenceInterface;
    }

    static async settings(): Promise<ListViewSettingsInterface> {
        const response = await http.get('list-view-settings');
        return response.data.data as ListViewSettingsInterface;
    }

    static async saveSettings(
        payload: Omit<ListViewSettingsInterface, 'can_manage_global'>,
    ): Promise<ListViewSettingsInterface> {
        const response = await http.put('list-view-settings', payload);
        return response.data.data as ListViewSettingsInterface;
    }
}
