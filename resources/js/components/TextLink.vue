<script setup lang="ts">
import { computed } from 'vue';
import { Method } from '@inertiajs/core';
import { Link } from '@inertiajs/vue3';

interface Props {
    href: string;
    tabindex?: number;
    method?: Method;
    as?: string;
    class?: string;
}

const props = defineProps<Props>();

const linkClass = computed(() => {
    return props.class
        ? props.class
        : 'text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500';
});
</script>

<template>
    <Link :href="href" :tabindex="tabindex" :method="method" :as="as" :class="linkClass">
        <slot />
    </Link>
</template>
