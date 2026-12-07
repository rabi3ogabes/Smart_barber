<?php

namespace Database\Seeders;

use App\Core\Features\Feature as F;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\PlanFeature;
use App\Modules\Billing\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

/**
 * The starting catalog (ADR-019): Starter, Professional, Enterprise and six add-ons. Prices are
 * PLACEHOLDERS in QAR minor units — the Super Admin sets the real ones in the console. Longer
 * periods are discounted (3 months 5%, 6 months 10%, 12 months 17%). Safe to re-run: rows are
 * matched by code and only created, never overwritten, so prices edited in the console survive.
 */
class BillingCatalogSeeder extends Seeder
{
    private const PERIOD_DISCOUNT_BP = [1 => 0, 3 => 500, 6 => 1000, 12 => 1700];

    public function run(): void
    {
        $plans = [
            'starter' => [
                'name' => ['en' => 'Starter', 'ar' => 'المبتدئة'], 'monthly' => 29900, 'sort' => 1,
                'description' => ['en' => 'One branch, booking, smart queue and loyalty.', 'ar' => 'فرع واحد مع الحجز والطابور الذكي والولاء.'],
                'limits' => ['branches' => 1, 'staff_seats' => 5, 'bookings_per_month' => 1000, 'ai_generations_per_month' => 0, 'whatsapp_messages_per_month' => 0, 'storage_gb' => 5],
                'features' => [F::LOYALTY, F::SMART_QUEUE, F::REBOOKING],
            ],
            'professional' => [
                'name' => ['en' => 'Professional', 'ar' => 'الاحترافية'], 'monthly' => 59900, 'sort' => 2,
                'description' => ['en' => 'Up to three branches with AI Hair Studio, WhatsApp, marketing, inventory and commissions.', 'ar' => 'حتى ثلاثة فروع مع استوديو الشعر بالذكاء الاصطناعي وواتساب والتسويق والمخزون والعمولات.'],
                'limits' => ['branches' => 3, 'staff_seats' => 15, 'bookings_per_month' => 5000, 'ai_generations_per_month' => 300, 'whatsapp_messages_per_month' => 1000, 'storage_gb' => 25],
                'features' => [F::LOYALTY, F::SMART_QUEUE, F::REBOOKING, F::MEMBERSHIP, F::AI_STUDIO, F::WHATSAPP, F::MARKETING, F::INVENTORY, F::COMMISSION],
            ],
            'enterprise' => [
                'name' => ['en' => 'Enterprise', 'ar' => 'المؤسسات'], 'monthly' => 129900, 'sort' => 3,
                'description' => ['en' => 'Unlimited branches and staff, every module and the AI business assistant.', 'ar' => 'فروع وموظفون بلا حدود، وكل الوحدات ومساعد الأعمال الذكي.'],
                'limits' => ['branches' => null, 'staff_seats' => null, 'bookings_per_month' => null, 'ai_generations_per_month' => 2000, 'whatsapp_messages_per_month' => 10000, 'storage_gb' => 200],
                'features' => F::all(),
            ],
        ];
        foreach ($plans as $code => $p) {
            $plan = SubscriptionPlan::query()->firstOrCreate(['code' => $code], [
                'name' => $p['name'], 'description' => $p['description'], 'currency' => 'QAR', 'prices' => $this->prices($p['monthly']),
                'limits' => $p['limits'], 'trial_days' => 14, 'is_public' => true, 'is_active' => true, 'sort_order' => $p['sort'],
            ]);
            if ($plan->wasRecentlyCreated) {
                foreach ($p['features'] as $f) {
                    PlanFeature::query()->create(['plan_id' => $plan->id, 'feature_key' => $f, 'limits' => $f === F::ASSISTANT ? ['questions_per_month' => 500] : null]);
                }
            }
        }

        $addons = [
            'ai_studio' => [F::AI_STUDIO, ['en' => 'AI Hair Studio', 'ar' => 'استوديو الشعر الذكي'], 9900, ['ai_generations_per_month' => 300]],
            'whatsapp' => [F::WHATSAPP, ['en' => 'WhatsApp', 'ar' => 'واتساب'], 7900, ['whatsapp_messages_per_month' => 2000]],
            'marketing' => [F::MARKETING, ['en' => 'Marketing', 'ar' => 'التسويق'], 9900, null],
            'advanced_pos' => [F::ADVANCED_POS, ['en' => 'Advanced POS', 'ar' => 'نقطة البيع المتقدمة'], 4900, null],
            'membership' => [F::MEMBERSHIP, ['en' => 'Memberships', 'ar' => 'العضويات'], 4900, null],
            'assistant' => [F::ASSISTANT, ['en' => 'AI Business Assistant', 'ar' => 'مساعد الأعمال الذكي'], 9900, null],
            'wallet_cards' => [F::WALLET_CARDS, ['en' => 'Digital wallet cards', 'ar' => 'بطاقات المحفظة الرقمية'], 4900, null],
            'nearby_alerts' => [F::NEARBY_ALERTS, ['en' => 'Nearby alerts', 'ar' => 'تنبيهات القرب'], 5900, null],
        ];
        $sort = 1;
        foreach ($addons as $code => [$feature, $name, $monthly, $limits]) {
            Addon::query()->firstOrCreate(['code' => $code], [
                'feature_key' => $feature, 'name' => $name, 'currency' => 'QAR', 'prices' => $this->prices($monthly), 'limits' => $limits, 'is_active' => true, 'sort_order' => $sort++,
            ]);
        }
    }

    /** @return array<int, int> */
    private function prices(int $monthly): array
    {
        $out = [];
        foreach (self::PERIOD_DISCOUNT_BP as $months => $bp) {
            $exact = intdiv($monthly * $months * (10000 - $bp) + 5000, 10000);
            $out[$months] = intdiv($exact + 50, 100) * 100; // whole riyals
        }

        return $out;
    }
}
