import type { MoneyDto } from '@/Components/Catalog/types';

export type L = Record<string, string> | null;

export interface Compared {
    current: number | null;
    previous: number | null;
    change_pct: number | null;
}

export interface BarberRow {
    id: string | null;
    name: L;
    customers_served: number;
    bookings_completed: number;
    bookings_no_show: number;
    utilisation_pct: number | null;
    no_show_rate_pct: number | null;
    rating: number | null;
    rating_count: number;
    revenue?: MoneyDto;
    tips?: MoneyDto;
    commission?: null;
}

export interface ServiceRow {
    id: string | null;
    name: L;
    count: number;
    revenue?: MoneyDto;
}

export interface SeriesPoint {
    date: string;
    revenue_amount?: number;
    bookings_total: number;
    bookings_completed: number;
}

export interface AnalyticsPayload {
    can: { view: boolean; financial?: boolean; export?: boolean; assistant?: boolean };
    scope?: 'salon' | 'branches' | 'own';
    tiles?: {
        revenue?: {
            current: MoneyDto | null;
            previous: MoneyDto | null;
            change_pct: number | null;
            net: MoneyDto | null;
            refunds: MoneyDto | null;
            tips: MoneyDto | null;
            average_sale: MoneyDto | null;
        };
        bookings: Compared & { completed: number | null };
        utilisation: Compared;
        no_show_rate: Compared;
        customers: { new: number; returning: number; inactive: number; inactive_days: number; new_change_pct: number | null };
        memberships?: { active_members: number; mrr: MoneyDto | null; as_of: string | null };
        loyalty?: { points_issued: number; points_redeemed: number; punches_issued: number; redemptions: number };
    };
    charts?: {
        series: SeriesPoint[];
        statuses: { completed: number; cancelled: number; no_show: number; upcoming_or_open: number; total: number };
        top_services: ServiceRow[];
        barbers: BarberRow[];
    };
    computed_at?: string | null;
}

export interface AnalyticsFilters {
    range: string;
    from: string;
    to: string;
    previous: { from: string; to: string };
    branch: string | null;
    branches: { id: string; name: L }[];
    all_branches_allowed: boolean;
}
