<template>
    <button
        type="button"
        role="switch"
        :id="id"
        :aria-checked="modelValue"
        :class="[
            'relative h-6 w-11 shrink-0 overflow-hidden rounded-full border shadow-sm transition-colors duration-200',
            trackClass,
            disabled ? 'pointer-events-none cursor-not-allowed opacity-50' : 'cursor-pointer',
        ]"
        @click="!disabled && (modelValue = !modelValue)"
    >
        <span
            :class="[
                'absolute top-1 left-1 size-4 rounded-full bg-white shadow-sm transition-transform duration-200 ease-out motion-reduce:transition-none',
                modelValue ? 'translate-x-5' : 'translate-x-0',
            ]"
        />
    </button>
</template>

<script lang="ts" setup>
    import { computed } from 'vue';

    const modelValue = defineModel<boolean>({ default: false });

    const props = withDefaults(
        defineProps<{
            id?: string;
            disabled?: boolean;
            /** `status`: green track when on, red when off; `neutral`: theme defaults. */
            tone?: 'neutral' | 'status';
        }>(),
        { tone: 'neutral' },
    );

    const trackClass = computed(() => {
        if (props.tone === 'status') {
            return modelValue.value
                ? 'border-emerald-700 bg-emerald-600'
                : 'border-rose-600 bg-rose-500';
        }
        return [
            'border-gray-300',
            modelValue.value ? 'bg-[var(--color-background)]' : 'bg-gray-300',
        ];
    });
</script>
