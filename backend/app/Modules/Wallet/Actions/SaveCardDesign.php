<?php

namespace App\Modules\Wallet\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Wallet\Jobs\RefreshProgramPasses;
use App\Modules\Wallet\Models\WalletCardDesign;
use App\Modules\Wallet\Support\CardDesign;
use Illuminate\Support\Facades\DB;

/**
 * Saves a program's wallet look. Only one design is live per salon: activating this one turns the
 * others off. Every installed card is refreshed after commit.
 */
final class SaveCardDesign
{
    /**
     * @param  array<mixed>  $design
     * @param  array{en?: string|null, ar?: string|null}  $terms
     */
    public function __invoke(LoyaltyProgram $program, array $design, array $terms, bool $active): WalletCardDesign
    {
        if (! IssuePass::eligible($program)) {
            throw new AppException(ErrorCode::WalletNotAvailable);
        }
        $card = DB::transaction(function () use ($program, $design, $terms, $active) {
            $card = WalletCardDesign::query()->lockForUpdate()->firstOrNew(['program_id' => $program->id]);
            $before = $card->exists ? ['design' => $card->design, 'is_active' => $card->is_active] : null;
            $clean = array_filter(['en' => trim((string) ($terms['en'] ?? '')), 'ar' => trim((string) ($terms['ar'] ?? ''))], fn (string $t) => $t !== '');
            $card->fill(['design' => CardDesign::normalize($design), 'terms' => $clean === [] ? null : $clean, 'is_active' => $active]);
            $card->version = $card->exists ? $card->version + 1 : 1;
            $card->save();
            if ($active) {
                WalletCardDesign::query()->where('id', '!=', $card->id)->where('is_active', true)->update(['is_active' => false]);
            }
            AuditLogger::record($before === null ? 'wallet.design_created' : 'wallet.design_updated', $card, $before ?? [], ['design' => $card->design, 'is_active' => $card->is_active]);

            return $card;
        });
        RefreshProgramPasses::dispatch((int) $card->salon_id, $program->id)->afterCommit();

        return $card;
    }
}
