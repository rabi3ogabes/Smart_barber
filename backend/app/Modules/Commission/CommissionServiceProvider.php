<?php

namespace App\Modules\Commission;

use App\Modules\Commission\Actions\CommissionLedger;
use App\Modules\Commission\Models\CommissionRule;
use App\Modules\Commission\Models\CommissionStatement;
use App\Modules\Pos\Events\PosOrderCompleting;
use App\Modules\Pos\Events\PosOrderRefunding;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Commission module (L6): rules, the commission ledger and statements (ADR-018). Earns and
 * reversals are written inside the POS checkout and refund transactions.
 */
final class CommissionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap(['commission_rule' => CommissionRule::class, 'commission_statement' => CommissionStatement::class]);
        Event::listen(PosOrderCompleting::class, fn (PosOrderCompleting $e) => app(CommissionLedger::class)->earn($e->order));
        Event::listen(PosOrderRefunding::class, fn (PosOrderRefunding $e) => app(CommissionLedger::class)->reverse($e->order, $e->parts));
    }
}
