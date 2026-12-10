<template>
    <div v-if="options.label" class="flex flex-col gap-1">
        <label :for="options.name" class="text-sm font-medium">
            {{ t(options.label) }}
            <span v-if="options.required" class="text-red-500 font-bold">*</span>
        </label>

        <!-- Dropdown trigger button -->
        <div ref="triggerRef" class="relative block w-full min-w-0 text-left group">
            <div>
                <div
                    :id="options.name"
                    :class="[
                        'inline-flex h-10 w-full items-center gap-x-2 rounded-lg border px-3 text-sm text-list-text',
                        options.disabled
                            ? 'cursor-not-allowed bg-list-canvas opacity-70'
                            : 'cursor-pointer bg-list-surface transition-colors duration-200 hover:border-primary',
                        error ? 'border-error' : 'border-list-border',
                        !options.disabled && isOpen ? 'border-primary ring-2 ring-primary/20' : '',
                    ]"
                    role="button"
                    tabindex="0"
                    :aria-expanded="isOpen ? 'true' : 'false'"
                    aria-haspopup="listbox"
                    @click="toggleDropdown"
                    @keydown.enter.prevent="toggleDropdown"
                    @keydown.space.prevent="toggleDropdown"
                >
                    <span
                        :class="{
                            'text-[var(--color-placeholder)]': isPlaceholder,
                            'text-list-text': !isPlaceholder,
                        }"
                        class="w-full pr-16 text-left"
                    >
                        {{ selectedLabel }}
                    </span>
                    <div class="flex absolute right-0 h-full items-center gap-x-1 pr-2">
                        <Icon
                            :class="{ 'rotate-180': isOpen }"
                            class="pointer-events-none size-5 text-list-text-muted transition-transform duration-200 ease-in-out"
                            icon="material-symbols:expand-more-rounded"
                        />
                        <button
                            v-if="!options.hideClearButton && !options.disabled && !isPlaceholder"
                            class="inline-flex size-7 shrink-0 items-center justify-center rounded-md text-list-text-muted transition-colors duration-200 hover:bg-list-canvas hover:text-list-text"
                            type="button"
                            :aria-label="t('FORM_CLEAR_SELECTION')"
                            @click.stop="clear()"
                        >
                            <Icon class="size-4" icon="material-symbols:close-rounded" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Teleport to body: fixed positioning matches viewport (avoids transformed ancestors e.g. detail page stagger). -->
            <Teleport to="body">
                <Transition name="fade">
                    <div
                        v-if="isOpen && !options.disabled"
                        ref="dropdownRef"
                        :style="dropdownStyles"
                        aria-labelledby="options-menu"
                        aria-orientation="vertical"
                        class="bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-2 ring-[var(--color-primary)] ring-opacity-5 overflow-auto focus:outline-none sm:text-sm"
                        role="menu"
                    >
                        <!-- Loading state -->
                        <div v-if="loading" class="px-4 py-2 text-sm text-gray-500">{{ t('FORM_LOADING') }}...</div>

                        <!-- Error state -->
                        <div v-else-if="loadError" class="px-4 py-2 text-sm text-red-500">
                            {{ loadError }}
                        </div>

                        <!-- Options -->
                        <template v-else>
                            <div
                                v-for="option in items"
                                :key="getOptionKey(option)"
                                :class="[
                                    'px-4 py-2 text-sm cursor-pointer select-none relative hover:bg-gray-100 flex items-center gap-2',
                                ]"
                                role="menuitem"
                                @click="handleOptionSelect(option)"
                            >
                                <!-- Selection indicator dot -->
                                <div
                                    v-if="selectedOptions.some((o) => o.value === option.value)"
                                    class="w-2 h-2 rounded-full bg-[var(--color-primary)] flex-shrink-0"
                                ></div>
                                <div v-else class="w-2 h-2 rounded-full flex-shrink-0"></div>
                                <span
                                    :class="{
                                        'font-semibold': selectedOptions.some((o) => o.value === option.value),
                                    }"
                                >
                                    {{ getDisplayLabel(getOptionLabel(option)) }}
                                </span>
                            </div>

                            <!-- No options -->
                            <div v-if="items.length === 0" class="px-4 py-2 text-sm text-gray-500">
                                {{ t('FORM_NO_OPTIONS') }}
                            </div>
                        </template>
                    </div>
                </Transition>
            </Teleport>
        </div>

        <!-- Error message -->
        <p v-if="error" class="text-xs text-error">{{ t(error) }}</p>
    </div>
</template>

<script lang="ts" setup>
    import { defineComponent } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useSelectField } from '@/composables/forms/useSelectField';
    import { useI18n } from 'vue-i18n';
    import type { SelectFieldOptions } from '@/modules/types/support/inputs/SelectFieldOptions.ts';

    defineComponent({ name: 'SelectFieldComponent' });

    const props = defineProps<{
        options: SelectFieldOptions;
        error?: string;
        modelValue: string | number | (string | number)[] | null;
    }>();

    const emit = defineEmits<{
        (e: 'update:modelValue', value: string | number | Array<string | number> | null): void;
        (e: 'blur'): void;
    }>();

    const { t } = useI18n();

    const {
        isOpen,
        triggerRef,
        toggleDropdown,
        handleOptionSelect,
        clear,
        selectedLabel,
        isPlaceholder,
        selectedOptions,
        items,
        loading,
        loadError,
        dropdownRef,
        dropdownStyles,
        // updatePlacement,
        getOptionKey,
        getOptionLabel,
        getDisplayLabel,
    } = useSelectField(props, emit);
</script>
