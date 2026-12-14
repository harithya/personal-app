export type ContactStatus = 'lead' | 'prospect' | 'customer' | 'vip' | 'churn';

export type ContactStatusItem = {
    id: number;
    name: string;
    color: string;
    hex: string;
    sort_order: number;
};

export type ContactOrganizationItem = {
    id: number;
    name: string;
};

export type ContactNoteItem = {
    id: number;
    body: string;
    created_at: string;
};

export type WhatsAppContact = {
    id: number;
    name: string;
    phone: string | null;
    phone_normalized: string | null;
    email: string | null;
    avatar_url: string | null;
    notes: string | null;
    timeline_notes?: ContactNoteItem[];
    contact_status_id: number | null;
    status: ContactStatusItem | null;
    contact_organization_id: number | null;
    organization: ContactOrganizationItem | null;
    chat_url: string | null;
    last_contact_at: string | null;
};
