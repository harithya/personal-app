export type WhatsAppDeviceStatus = 'connected' | 'pairing' | 'disconnected';

export type WhatsAppDevice = {
    id: number;
    gowa_device_id: string;
    name: string;
    avatar_url: string | null;
    phone_number: string | null;
    status: WhatsAppDeviceStatus;
    status_label: string;
    chats_count: number;
    unread_count: number;
    last_connected_at: string | null;
    href: string;
};

export type WhatsAppDevicePayload = {
    device: WhatsAppDevice;
};

export type PairingQrPayload = {
    qr_data_url: string | null;
    expires_in: number;
};

export type PairingCodePayload = {
    pair_code: string;
};

export type WhatsAppLabelColor =
    | 'slate'
    | 'red'
    | 'orange'
    | 'amber'
    | 'green'
    | 'teal'
    | 'blue'
    | 'purple'
    | 'pink';

export type WhatsAppLabel = {
    id: number;
    name: string;
    color: WhatsAppLabelColor;
    hex: string;
};

export type WhatsAppMessageTemplate = {
    id: number;
    name: string;
    shortcut: string;
    body: string;
    is_active: boolean;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: PaginationLink[];
};

export type WhatsAppChat = {
    id: number;
    jid: string;
    name: string;
    avatar_url: string | null;
    contact_status?: { id: number; name: string; color: WhatsAppLabelColor; hex: string; sort_order: number } | null;
    is_group: boolean;
    unread_count: number;
    last_message_preview: string | null;
    last_message_at: string | null;
    is_archived: boolean;
    archived_at: string | null;
    is_pinned: boolean;
    pinned_at: string | null;
    labels: WhatsAppLabel[];
};

export type WhatsAppMessageStatus =
    | 'pending'
    | 'sent'
    | 'delivered'
    | 'read'
    | 'failed';

export type WhatsAppMessage = {
    id: number;
    gowa_message_id: string | null;
    direction: 'incoming' | 'outgoing';
    sender_jid: string | null;
    sender_name: string | null;
    type: string;
    body: string | null;
    reply_to_message_id: string | null;
    reply_to_sender_jid: string | null;
    reply_to_body: string | null;
    media_filename: string | null;
    media_size: number | null;
    status: WhatsAppMessageStatus;
    is_starred: boolean;
    starred_at: string | null;
    sent_at: string;
    is_outgoing: boolean;
};

export type WhatsAppStarredMessage = {
    id: number;
    chat: {
        jid: string;
        name: string;
        is_group: boolean;
    };
    sender_name: string | null;
    sender_jid: string | null;
    type: string;
    body: string | null;
    media_filename: string | null;
    media_size: number | null;
    status: WhatsAppMessageStatus;
    is_outgoing: boolean;
    sent_at: string;
};

export type WhatsAppContact = {
    id: number;
    jid: string;
    name: string;
    avatar_url: string | null;
    contact_status?: { id: number; name: string; color: WhatsAppLabelColor; hex: string; sort_order: number } | null;
    is_group: boolean;
    phone: string | null;
    unread_count: number;
    last_message_at: string | null;
    contact?: {
        id: number;
        status: { id: number; name: string; color: WhatsAppLabelColor; hex: string; sort_order: number } | null;
        organization: { id: number; name: string } | null;
        email: string | null;
        notes: string | null;
        timeline_notes?: import('@/types/contacts').ContactNoteItem[];
    } | null;
};

export type WhatsAppGroupParticipant = {
    jid: string;
    phone: string | null;
    name: string | null;
    avatar_url?: string | null;
    is_admin: boolean;
};

export type WhatsAppChatInfo = {
    contact: WhatsAppContact;
    media: WhatsAppMessage[];
    documents: WhatsAppMessage[];
    participants: WhatsAppGroupParticipant[];
    statuses?: { id: number; name: string; color: WhatsAppLabelColor; hex: string; sort_order: number }[];
    organizations?: { id: number; name: string }[];
};
