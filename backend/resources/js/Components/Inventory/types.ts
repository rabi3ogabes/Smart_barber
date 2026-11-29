import type { MoneyDto } from '@/Components/Catalog/types';

export type L = Record<string, string> | null;

export interface ProductDto {
    id: string;
    name: L;
    sku: string;
    barcode: string | null;
    usage: 'retail' | 'professional' | 'both';
    price: MoneyDto;
    cost: MoneyDto;
    is_active: boolean;
}

export interface StockRow extends ProductDto {
    on_hand: number;
    threshold: number | null;
    low: boolean;
}

export interface MovementDto {
    id: number;
    type: string;
    quantity: number;
    unit_cost: MoneyDto;
    product: { id: string; name: L; sku: string } | null;
    reason: string | null;
    transfer_group: string | null;
    source: string | null;
    at: string;
}

export interface BranchOption {
    id: string;
    name: L;
    can_count?: boolean;
}
