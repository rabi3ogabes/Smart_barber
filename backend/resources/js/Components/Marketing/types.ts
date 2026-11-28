export type Words = Record<'ar' | 'en', { title: string; body: string }>;

export interface Report {
    recipients: number;
    sent: number;
    delivered: number;
    read: number;
    failed: number;
    suppressed: number;
    capped: number;
    clicked: number;
    bookings: number;
    booked_amount: { amount: number; currency: string; formatted: string };
}

export interface CampaignDto {
    id: string;
    name: string;
    channel: string;
    status: 'draft' | 'pending_approval' | 'approved' | 'sending' | 'sent' | 'cancelled';
    content: Words;
    variant_b: Words | null;
    whatsapp_template: string | null;
    whatsapp_params: string[];
    segment: string | null;
    offer_code: string | null;
    automated: boolean;
    scheduled_at: string | null;
    frequency_cap_days: number;
    attribution_days: number;
    created_by: string | null;
    created_by_id: number;
    approved_by: string | null;
    rejection_reason: string | null;
    sent_at: string | null;
    created_at: string;
    report?: Report | null;
}

export const statusTone = (s: string): 'neutral' | 'warning' | 'info' | 'accent' | 'success' | 'error' =>
    ({ draft: 'neutral', pending_approval: 'warning', approved: 'info', sending: 'accent', sent: 'success', cancelled: 'error' })[
        s
    ] as 'neutral';

export const emptyWords = (): Words => ({ ar: { title: '', body: '' }, en: { title: '', body: '' } });
