/** Billing shapes shared by the salon billing page and the Super Admin console (ADR-019). */
export type L = Record<string, string> | null;
export interface Money {
    amount: number;
    currency: string;
    formatted: string;
}
export interface Plan {
    id: string;
    code: string;
    name: L;
    description: L;
    currency: string;
    prices: { months: number; price: Money | null }[];
    limits: Record<string, number | null>;
    trial_days: number;
    is_public: boolean;
    is_active: boolean;
    sort_order: number;
    features: string[];
    subscribers?: number;
}
export interface Addon {
    id: string;
    code: string;
    feature: string;
    name: L;
    currency: string;
    prices: { months: number; price: Money | null }[];
    limits: Record<string, number>;
    is_active: boolean;
}
export interface Subscription {
    id: string;
    status: string;
    plan: { id: string; code: string; name: L } | null;
    period_months: number;
    price: Money;
    recurring: Money;
    trial_ends_at: string | null;
    current_period_start: string;
    current_period_end: string;
    cancel_at_period_end: boolean;
    grace_ends_at: string | null;
    suspended_at: string | null;
    cancelled_at: string | null;
    coupon: string | null;
    addons: { id: string; code: string; name: L; price: Money; started_at: string }[];
}
export interface Invoice {
    id: string;
    number: string;
    status: 'open' | 'paid' | 'void';
    reason: string;
    overdue: boolean;
    lines: { description: L; amount: Money }[];
    subtotal: Money;
    discount: Money;
    credit: Money;
    tax: Money;
    total: Money;
    issued_at: string;
    due_at: string;
    paid_at: string | null;
    voided_at: string | null;
    void_reason: string | null;
    salon?: { id: string; name: L };
}
export interface Meter {
    key: string;
    used: number;
    limit: number | null;
    percent: number | null;
    level: 'ok' | 'warning' | 'reached' | 'not_included';
    hard: boolean;
    monthly: boolean;
    label: L;
    unit: 'bytes' | 'count';
}
export const PERIODS = [1, 3, 6, 12] as const;

export const statusTone = (s: string | null | undefined): 'neutral' | 'accent' | 'success' | 'warning' | 'error' | 'info' =>
    (({ trialing: 'info', active: 'success', past_due: 'warning', grace: 'warning', suspended: 'error', cancelled: 'neutral', open: 'warning', paid: 'success', void: 'neutral' }) as Record<string, 'info' | 'success' | 'warning' | 'error' | 'neutral'>)[s ?? ''] ?? 'neutral';
