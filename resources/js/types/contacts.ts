import type { WhatsAppLabel } from './whatsapp';

export type ContactStatus = 'lead' | 'prospect' | 'customer' | 'vip' | 'churn';

export type WhatsAppContact = {
    id: number;
    name: string;
    phone: string | null;
    company: string | null;
    email: string | null;
    status: ContactStatus;
    notes: string | null;
    labels: WhatsAppLabel[];
    last_contact_at: string | null;
    chat_url: string | null;
    avatar_url: string | null;
};
