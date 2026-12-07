/** Wallet card design (App\Modules\Wallet\Support\CardDesign::normalize). */
export type L = { ar?: string | null; en?: string | null };
export interface CardDesign {
    preset: string;
    layout: 'rows_5' | 'rows_4' | 'two_rows' | 'one_row';
    icon: string;
    frame: 'circle' | 'square' | 'none';
    empty_style: 'outline' | 'faded' | 'solid';
    background: string;
    text: string;
    accent: string;
    stamp: string;
    empty: string;
    logo: string | null;
    wordmark: string | null;
    label_stamps: { en: string; ar: string };
    label_name: { en: string; ar: string };
    show_visits: boolean;
    show_reward: boolean;
}
export interface StampIcon {
    key: string;
    label: { en: string; ar: string };
    svg: string;
}
/** PassView::toArray — what the desk scan returns. */
export interface ScannedCard {
    id: string;
    salon: string;
    program: { id: string; name: string };
    customer: { id: string; name: string };
    stamps: number;
    required: number;
    left: number;
    visits: number;
    rewards: unknown[];
    reward_ready: boolean;
    reward_label: string;
    design: CardDesign;
    code: string;
    url: string;
    active: boolean;
    apple_added: boolean;
    google_added: boolean;
    locale: 'ar' | 'en';
}
