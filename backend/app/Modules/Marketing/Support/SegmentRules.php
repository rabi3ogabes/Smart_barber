<?php

namespace App\Modules\Marketing\Support;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customer\Actions\AnonymiseCustomer;
use App\Modules\Customer\Models\Customer;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The segment builder's rules (ADR-016): a tree `{match: all|any, rules: [{field, op, value}]}`
 * validated strictly and turned into one query on the salon's customers. Every field is a fact
 * the database holds; anonymised (deleted) customers never match.
 */
final class SegmentRules
{
    /** field => allowed operators */
    public const FIELDS = [
        'last_visit_days' => ['lte', 'gte'],   // visited within N days / not for N days
        'inactive_days' => ['gte'],            // last visit at least N days ago
        'visit_count' => ['gte', 'lte', 'eq'],
        'total_spent' => ['gte', 'lte'],       // minor units
        'favourite_service' => ['eq'],         // most-booked completed service (public id)
        'branch' => ['eq'],                    // preferred branch or a visit there (public id)
        'barber' => ['eq'],                    // preferred barber or a visit with them (public id)
        'membership' => ['eq'],                // active | none | plan public id
        'loyalty_points' => ['gte'],
        'birthday_within_days' => ['lte'],     // 0–31
        'tag' => ['eq'],
        'locale' => ['eq'],                    // ar | en
    ];

    /**
     * @param  mixed  $tree
     * @return array{match: string, rules: list<array{field: string, op: string, value: mixed}>}
     */
    public static function validate($tree): array
    {
        $fail = fn (string $why) => throw new AppException(ErrorCode::ValidationFailed, errors: ['rules' => [__('ui.segments.invalid', ['why' => $why])]]);
        if (! is_array($tree) || ! in_array($tree['match'] ?? null, ['all', 'any'], true) || ! is_array($tree['rules'] ?? null)) {
            $fail('match/rules');
        }
        if (count($tree['rules']) > 20) {
            $fail('too many rules');
        }
        $out = [];
        foreach ($tree['rules'] as $r) {
            $field = is_array($r) ? ($r['field'] ?? null) : null;
            $op = is_array($r) ? ($r['op'] ?? null) : null;
            $value = is_array($r) ? ($r['value'] ?? null) : null;
            if (! is_string($field) || ! isset(self::FIELDS[$field]) || ! in_array($op, self::FIELDS[$field], true)) {
                $fail((string) $field);
            }
            $numeric = in_array($field, ['last_visit_days', 'inactive_days', 'visit_count', 'total_spent', 'loyalty_points', 'birthday_within_days'], true);
            if ($numeric && (! is_numeric($value) || (int) $value < 0 || ($field === 'birthday_within_days' && (int) $value > 31))) {
                $fail($field);
            }
            if (! $numeric && (! is_string($value) || $value === '' || mb_strlen($value) > 64)) {
                $fail($field);
            }
            $out[] = ['field' => $field, 'op' => (string) $op, 'value' => $numeric ? (int) $value : $value];
        }

        return ['match' => $tree['match'], 'rules' => $out];
    }

    /**
     * Customers matching the tree (inside the current salon).
     *
     * @param  array{match: string, rules: list<array{field: string, op: string, value: mixed}>}  $tree
     * @return Builder<Customer>
     */
    public static function query(array $tree, ?CarbonImmutable $now = null): Builder
    {
        $now ??= CarbonImmutable::now();
        $q = Customer::query()->where('name', '!=', AnonymiseCustomer::DELETED_NAME);
        if ($tree['rules'] === []) {
            return $q;
        }

        return $q->where(function (Builder $outer) use ($tree, $now) {
            foreach ($tree['rules'] as $rule) {
                $method = $tree['match'] === 'any' ? 'orWhere' : 'where';
                $outer->{$method}(fn (Builder $q) => self::apply($q, $rule, $now));
            }
        });
    }

    /**
     * @param  Builder<Customer>  $q
     * @param  array{field: string, op: string, value: mixed}  $r
     */
    private static function apply(Builder $q, array $r, CarbonImmutable $now): void
    {
        $v = $r['value'];
        $cmp = ['gte' => '>=', 'lte' => '<=', 'eq' => '='][$r['op']];
        $completed = fn ($b) => $b->select(DB::raw(1))->from('bookings')->whereColumn('bookings.customer_id', 'customers.id')->where('bookings.status', 'completed');

        match ($r['field']) {
            'last_visit_days' => $r['op'] === 'lte'
                ? $q->where('last_visit_at', '>=', $now->subDays((int) $v))
                : $q->where('last_visit_at', '<=', $now->subDays((int) $v)),
            'inactive_days' => $q->where('last_visit_at', '<=', $now->subDays((int) $v)),
            'visit_count' => $q->where('visits_count', $cmp, (int) $v),
            'total_spent' => $q->where('total_spent_amount', $cmp, (int) $v),
            'favourite_service' => $q->whereRaw('(select bs.service_id from booking_services bs join bookings b on b.id = bs.booking_id
                where b.customer_id = customers.id and b.status = ? and bs.service_id is not null group by bs.service_id order by count(*) desc, bs.service_id limit 1) = ?',
                ['completed', (int) Service::query()->where('public_id', $v)->value('id')]),
            'branch' => (function () use ($q, $v, $completed) {
                $id = (int) Branch::query()->where('public_id', $v)->value('id');
                $q->where(fn ($w) => $w->where('preferred_branch_id', $id)->orWhereExists(fn ($b) => $completed($b)->where('bookings.branch_id', $id)));
            })(),
            'barber' => (function () use ($q, $v, $completed) {
                $id = (int) Barber::query()->where('public_id', $v)->value('id');
                $q->where(fn ($w) => $w->where('preferred_barber_id', $id)->orWhereExists(fn ($b) => $completed($b)->where('bookings.barber_id', $id)));
            })(),
            'membership' => (function () use ($q, $v) {
                $active = fn ($m) => $m->select(DB::raw(1))->from('customer_memberships')->whereColumn('customer_memberships.customer_id', 'customers.id')->whereIn('customer_memberships.status', ['active', 'paused']);
                match ($v) {
                    'active' => $q->whereExists($active),
                    'none' => $q->whereNotExists($active),
                    default => $q->whereExists(fn ($m) => $active($m)->where('customer_memberships.plan_id', (int) MembershipPlan::query()->where('public_id', $v)->value('id'))),
                };
            })(),
            'loyalty_points' => $q->whereExists(fn ($l) => $l->select(DB::raw(1))->from('loyalty_accounts')->whereColumn('loyalty_accounts.customer_id', 'customers.id')->where('points_balance', '>=', (int) $v)),
            'birthday_within_days' => $q->whereNotNull('birthday')->whereIn(DB::raw("DATE_FORMAT(birthday, '%m-%d')"),
                collect(range(0, (int) $v))->map(fn (int $d) => $now->addDays($d)->format('m-d'))->all()),
            'tag' => $q->whereJsonContains('tags', (string) $v),
            'locale' => $q->where('locale', (string) $v),
            default => null,
        };
    }
}
