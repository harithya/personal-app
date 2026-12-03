<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { cn } from 'cn';
import { contactStatus } from '@/lib/contact-status';
import type { ContactStatus } from '@/types/contacts';

const props = defineProps<{
    status: ContactStatus;
    class?: string;
}>();

const option = computed(() => contactStatus(props.status));
</script>

<template>
    <Badge variant="secondary" :class="cn('border-transparent', option.class, props.class)">
        {{ option.label }}
    </Badge>
</template>
