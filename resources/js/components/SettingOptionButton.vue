<script setup lang="ts">
import type { Component } from 'vue';
import { PhCheck } from '@phosphor-icons/vue';
import { Button } from '@/components/ui/button';

defineProps<{
    selected: boolean;
    label: string;
    description: string;
    icon: Component;
}>();

defineEmits<{ select: [] }>();
</script>

<template>
    <Button
        type="button"
        :variant="selected ? 'secondary' : 'outline'"
        :class="['h-auto w-full items-center justify-start gap-3 p-4 text-left whitespace-normal', selected ? 'ring-1 ring-primary/30' : '']"
        :aria-pressed="selected"
        @click="$emit('select')">
        <component :is="icon" weight="duotone" class="size-5 shrink-0" />
        <span class="min-w-0 flex-1">
            <span class="block text-sm font-medium">{{ label }}</span>
            <span class="block text-xs font-normal text-muted-foreground">{{ description }}</span>
        </span>
        <PhCheck v-if="selected" weight="bold" class="size-4 shrink-0 text-primary" />
    </Button>
</template>
