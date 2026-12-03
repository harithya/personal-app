import type { ContactStatus } from '@/types/contacts';

export type ContactStatusOption = {
    value: ContactStatus;
    label: string;
    class: string;
    dot: string;
};

export const contactStatuses: ContactStatusOption[] = [
    {
        value: 'lead',
        label: 'Lead',
        class: 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
        dot: 'bg-sky-500',
    },
    {
        value: 'prospect',
        label: 'Prospek',
        class: 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
        dot: 'bg-amber-500',
    },
    {
        value: 'customer',
        label: 'Customer',
        class: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
        dot: 'bg-emerald-500',
    },
    {
        value: 'vip',
        label: 'VIP',
        class: 'bg-violet-500/10 text-violet-600 dark:text-violet-400',
        dot: 'bg-violet-500',
    },
    {
        value: 'churn',
        label: 'Churn',
        class: 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
        dot: 'bg-rose-500',
    },
];

export function contactStatus(status: ContactStatus): ContactStatusOption {
    return (
        contactStatuses.find((option) => option.value === status) ??
        contactStatuses[0]
    );
}
