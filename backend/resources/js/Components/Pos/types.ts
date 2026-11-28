import type { MoneyDto } from '@/Components/Catalog/types';

export type L = { ar?: string | null; en?: string | null };
export type OrderStatus = 'draft' | 'completed' | 'partially_refunded' | 'refunded' | 'void';
export type ItemType = 'service' | 'addon' | 'product' | 'tip' | 'due' | 'membership';

export interface OrderItem {
    id: number;
    type: ItemType;
    name: L;
    quantity: number;
    unit_price: MoneyDto;
    discount: MoneyDto;
    tax: MoneyDto;
    tax_rate_bp: number;
    total: MoneyDto;
    barber: { id: string; name: L } | null;
    refunded_quantity: number;
}
export interface OrderPayment {
    id: string;
    kind: 'payment' | 'refund';
    status: 'pending' | 'succeeded' | 'failed' | 'cancelled';
    method: { code: string | null; name: L | null; type: string | null };
    amount: MoneyDto;
    tendered: MoneyDto | null;
    change: MoneyDto | null;
    at: string;
}
export interface OrderDto {
    id: string;
    status: OrderStatus;
    booking: string | null;
    customer: { id: string; name: string; phone: string; balance_owed: MoneyDto } | null;
    items: OrderItem[];
    discounts: {
        id: number;
        item: number | null;
        source: 'manual' | 'loyalty' | 'membership' | 'offer_code';
        calc: 'fixed' | 'percent';
        value: number;
        amount: MoneyDto;
        reason: string;
        approved: boolean;
    }[];
    totals: Record<'subtotal' | 'discount' | 'tax' | 'tip' | 'total' | 'paid' | 'refunded' | 'due', MoneyDto>;
    payments: OrderPayment[];
    invoices: { id: string; number: string; kind: 'invoice' | 'credit_note'; total: MoneyDto }[];
    completed_at: string | null;
    created_at: string;
    can: { edit: boolean; discount: boolean; complete: boolean; void: boolean; refund: boolean; balance_due: boolean };
}
export interface PaymentMethodDto {
    code: string;
    name: L;
    type: 'cash' | 'card_terminal' | 'online' | 'wallet' | 'other';
}

/** Minor units → a plain decimal string for inputs (display only; the server holds the money). */
export function toDecimal(m: MoneyDto | null | undefined, scale = 2): string {
    return m ? (m.amount / 10 ** scale).toFixed(scale) : '';
}

/** A typed decimal ("12.5") → integer minor units for the API; NaN when not a valid amount. */
export function toMinor(input: string, scale = 2): number {
    const clean = input
        .replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
        .replace(/,/g, '.')
        .trim();
    if (!/^\d+(\.\d+)?$/.test(clean)) return Number.NaN;
    const [whole, frac = ''] = clean.split('.');
    if (frac.length > scale) return Number.NaN;
    return Number(whole) * 10 ** scale + Number(frac.padEnd(scale, '0') || '0');
}

export function currencyScale(currency: string): number {
    try {
        return new Intl.NumberFormat('en', { style: 'currency', currency }).resolvedOptions().maximumFractionDigits ?? 2;
    } catch {
        return 2;
    }
}
