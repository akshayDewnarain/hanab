import { ref } from 'vue';
import http from '@/utils/http';
import type { HelpCard, HelpCategory } from '@/modules/types/help/Help.ts';

type HomePayload = {
    categories: HelpCategory[];
    getting_started: HelpCard[];
    recent: HelpCard[];
};

const categories = ref<HelpCategory[]>([]);
const gettingStarted = ref<HelpCard[]>([]);
const recent = ref<HelpCard[]>([]);
const loaded = ref(false);
const expanded = ref<Record<number, boolean>>({});
let pending: Promise<void> | null = null;

/** Shared Help Center catalog. Guides stay limited to what the reader may open. */
export function useHelpCatalog() {
    async function load(force = false): Promise<void> {
        if (loaded.value && !force) return;
        if (pending && !force) {
            await pending;
            return;
        }
        pending = http
            .get<{ data: HomePayload }>('help')
            .then((response) => {
                categories.value = response.data.data.categories ?? [];
                gettingStarted.value = response.data.data.getting_started ?? [];
                recent.value = response.data.data.recent ?? [];
                loaded.value = true;
            })
            .finally(() => {
                pending = null;
            });
        await pending;
    }

    function toggleCategory(id: number, open: boolean): void {
        expanded.value = { ...expanded.value, [id]: open };
    }

    return { categories, gettingStarted, recent, loaded, expanded, load, toggleCategory };
}
