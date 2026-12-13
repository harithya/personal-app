<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { cn } from 'cn';
import type { ContactStatusItem } from '@/types/contacts';

const props = defineProps<{
    status: ContactStatusItem;
    class?: string;
}>();
</script>

<template>
    <Badge
        variant="secondary"
        :class="cn('border-transparent', props.class)"
        :style="{
            backgroundColor: `${props.status.hex}1a`,
            color: props.status.hex,
        }">
        {{ props.status.name }}
    </Badge>
</template>
