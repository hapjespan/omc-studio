import { computed, ref, shallowReactive, shallowRef, triggerRef } from 'vue';

export interface Variant {
    fresh: { readonly value: string[] };
    record(ids: string[]): void;
}

export function baseline(newElements: string[]): Variant {
    const seen = ref<string[]>([]);
    return {
        fresh: computed(() => newElements.filter((id) => !seen.value.includes(id))),
        record: (ids) => {
            seen.value = [...seen.value, ...ids];
        },
    };
}

export function refSetReplaced(newElements: string[]): Variant {
    const seen = ref(new Set<string>());
    return {
        fresh: computed(() => newElements.filter((id) => !seen.value.has(id))),
        record: (ids) => {
            seen.value = new Set([...seen.value, ...ids]);
        },
    };
}

export function shallowReactiveSet(newElements: string[]): Variant {
    const seen = shallowReactive(new Set<string>());
    return {
        fresh: computed(() => newElements.filter((id) => !seen.has(id))),
        record: (ids) => {
            ids.forEach((id) => seen.add(id));
        },
    };
}

export function shallowRefSetTriggered(newElements: string[]): Variant {
    const seen = shallowRef(new Set<string>());
    return {
        fresh: computed(() => newElements.filter((id) => !seen.value.has(id))),
        record: (ids) => {
            const before = seen.value.size;
            ids.forEach((id) => seen.value.add(id));
            if (seen.value.size !== before) triggerRef(seen);
        },
    };
}

export const variants = { baseline, refSetReplaced, shallowReactiveSet, shallowRefSetTriggered };
