<?php

namespace App\Services;

use App\Models\Tab;
use App\Models\TabMeter;
use App\Models\TabMeterLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Continuous cumulative meter service per Tab.
 *
 * Tracks Coin In, Coin Out, Total In, Total Out, Manual Add Credit,
 * Cancel Credit, and Games Played continuously across sessions, customers,
 * cashouts, and game day changes.
 */
class TabMeterService
{
    public const CATEGORY_FINANCIAL = 'financial';
    public const CATEGORY_GAMEPLAY  = 'gameplay';

    public const SOURCE_CAGE_CASHIN     = 'cage_cashin';
    public const SOURCE_CAGE_CASHOUT    = 'cage_cashout';
    public const SOURCE_BALANCE_SERVICE = 'balance_service';
    public const SOURCE_LEDGER_API      = 'ledger_api';
    public const SOURCE_HISTORY_API     = 'history_api';

    /**
     * Record a Cashier Cage Buyin (updates Total In and Manual Add Credit).
     */
    public function recordCageCashin(
        Tab $tab,
        float $amount,
        ?int $sessionId = null,
        ?string $reference = null,
        ?string $notes = 'Cage Buyin',
        array $metadata = []
    ): TabMeter {
        $amount = round(abs($amount), 2);

        return $this->applyDelta(
            tab: $tab,
            category: self::CATEGORY_FINANCIAL,
            eventType: 'CAGE_BUYIN',
            source: self::SOURCE_CAGE_CASHIN,
            totalInDelta: $amount,
            manualAddCreditDelta: $amount,
            sessionId: $sessionId,
            reference: $reference,
            notes: $notes,
            metadata: $metadata
        );
    }

    /**
     * Record a Cashier Cage Cashout (updates Total Out and Cancel Credit).
     * Never resets cumulative meters; subsequent sessions continue adding on top.
     */
    public function recordCageCashout(
        Tab $tab,
        float $amount,
        ?int $sessionId = null,
        ?string $reference = null,
        ?string $notes = 'Cage Cashout',
        array $metadata = []
    ): TabMeter {
        $amount = round(abs($amount), 2);

        return $this->applyDelta(
            tab: $tab,
            category: self::CATEGORY_FINANCIAL,
            eventType: 'CAGE_CASHOUT',
            source: self::SOURCE_CAGE_CASHOUT,
            totalOutDelta: $amount,
            cancelCreditDelta: $amount,
            sessionId: $sessionId,
            reference: $reference,
            notes: $notes,
            metadata: $metadata
        );
    }

    /**
     * Record an API / electronic transfer Buyin (updates Total In, plus Manual Add Credit if flagged manual).
     */
    public function recordApiBuyin(
        Tab $tab,
        float $amount,
        ?int $sessionId = null,
        ?string $reference = null,
        ?string $notes = null,
        string $source = self::SOURCE_BALANCE_SERVICE,
        array $metadata = []
    ): TabMeter {
        $amount = round(abs($amount), 2);
        $isManual = !empty($metadata['is_manual']);

        return $this->applyDelta(
            tab: $tab,
            category: self::CATEGORY_FINANCIAL,
            eventType: $isManual ? 'MANUAL_ADD_CREDIT' : 'API_BUYIN',
            source: $source,
            totalInDelta: $amount,
            manualAddCreditDelta: $isManual ? $amount : 0.00,
            sessionId: $sessionId,
            reference: $reference,
            notes: $notes,
            metadata: $metadata
        );
    }

    /**
     * Record an API / electronic transfer Cashout (updates Total Out, plus Cancel Credit if flagged manual).
     */
    public function recordApiCashout(
        Tab $tab,
        float $amount,
        ?int $sessionId = null,
        ?string $reference = null,
        ?string $notes = null,
        string $source = self::SOURCE_BALANCE_SERVICE,
        array $metadata = []
    ): TabMeter {
        $amount = round(abs($amount), 2);
        $isManual = !empty($metadata['is_manual']);

        return $this->applyDelta(
            tab: $tab,
            category: self::CATEGORY_FINANCIAL,
            eventType: $isManual ? 'CANCEL_CREDIT' : 'API_CASHOUT',
            source: $source,
            totalOutDelta: $amount,
            cancelCreditDelta: $isManual ? $amount : 0.00,
            sessionId: $sessionId,
            reference: $reference,
            notes: $notes,
            metadata: $metadata
        );
    }

    /**
     * Record a manual credit addition or cancellation adjustment (CREDIT / ADJUST).
     */
    public function recordCreditAdjustment(
        Tab $tab,
        float $signedAmount,
        ?int $sessionId = null,
        ?string $reference = null,
        ?string $notes = null,
        string $source = self::SOURCE_BALANCE_SERVICE,
        array $metadata = []
    ): TabMeter {
        $signedAmount = round($signedAmount, 2);

        if ($signedAmount >= 0) {
            return $this->applyDelta(
                tab: $tab,
                category: self::CATEGORY_FINANCIAL,
                eventType: 'MANUAL_ADD_CREDIT',
                source: $source,
                totalInDelta: $signedAmount,
                manualAddCreditDelta: $signedAmount,
                sessionId: $sessionId,
                reference: $reference,
                notes: $notes,
                metadata: $metadata
            );
        }

        $absAmount = abs($signedAmount);

        return $this->applyDelta(
            tab: $tab,
            category: self::CATEGORY_FINANCIAL,
            eventType: 'CANCEL_CREDIT',
            source: $source,
            totalOutDelta: $absAmount,
            cancelCreditDelta: $absAmount,
            sessionId: $sessionId,
            reference: $reference,
            notes: $notes,
            metadata: $metadata
        );
    }

    /**
     * Record a void/cancel credit event from ledger API.
     */
    public function recordVoidCancellation(
        Tab $tab,
        float $amount,
        ?int $sessionId = null,
        ?string $reference = null,
        ?string $notes = null,
        string $source = self::SOURCE_LEDGER_API,
        array $metadata = []
    ): TabMeter {
        $amount = round(abs($amount), 2);

        return $this->applyDelta(
            tab: $tab,
            category: self::CATEGORY_FINANCIAL,
            eventType: 'CANCEL_CREDIT',
            source: $source,
            totalOutDelta: $amount,
            cancelCreditDelta: $amount,
            sessionId: $sessionId,
            reference: $reference,
            notes: $notes,
            metadata: $metadata
        );
    }

    /**
     * Record a complete game round (Coin In + Coin Out + Games Played),
     * deduplicated across balance_service and history_api by (tab_id, game_no).
     */
    public function recordGameplayRound(
        Tab $tab,
        float $betAmount,
        float $winAmount,
        ?string $gameNo = null,
        ?string $gameType = null,
        ?int $sessionId = null,
        string $source = self::SOURCE_BALANCE_SERVICE,
        ?string $notes = null,
        array $metadata = []
    ): ?TabMeter {
        $betAmount = round(max(0, $betAmount), 2);
        $winAmount = round(max(0, $winAmount), 2);

        if ($betAmount <= 0 && $winAmount <= 0) {
            return null;
        }

        $cleanGameNo = $this->normalizeGameNo($gameNo);

        return DB::transaction(function () use ($tab, $betAmount, $winAmount, $cleanGameNo, $gameType, $sessionId, $source, $notes, $metadata) {
            $meter = $this->lockOrCreateMeter($tab);

            if ($this->isGameplayAlreadyMetered($tab->id, $cleanGameNo, $source)) {
                return $meter;
            }

            return $this->persistDelta(
                meter: $meter,
                tab: $tab,
                category: self::CATEGORY_GAMEPLAY,
                eventType: $source === self::SOURCE_HISTORY_API ? 'HISTORY_ROUND' : 'GAME_RESULT',
                source: $source,
                coinInDelta: $betAmount,
                coinOutDelta: $winAmount,
                gamesPlayedDelta: 1,
                sessionId: $sessionId,
                gameNo: $cleanGameNo,
                gameType: $gameType,
                reference: $cleanGameNo,
                notes: $notes,
                metadata: $metadata
            );
        });
    }

    /**
     * Record a standalone gameplay win payout (Coin Out + Games Played).
     */
    public function recordGameplayWin(
        Tab $tab,
        float $winAmount,
        ?string $gameNo = null,
        ?string $gameType = null,
        ?int $sessionId = null,
        string $source = self::SOURCE_BALANCE_SERVICE,
        ?string $notes = null,
        array $metadata = []
    ): TabMeter {
        $winAmount   = round(abs($winAmount), 2);
        $cleanGameNo = $this->normalizeGameNo($gameNo);

        return DB::transaction(function () use ($tab, $winAmount, $cleanGameNo, $gameType, $sessionId, $source, $notes, $metadata) {
            $meter = $this->lockOrCreateMeter($tab);

            if ($this->isGameplayAlreadyMetered($tab->id, $cleanGameNo, $source)) {
                return $meter;
            }

            return $this->persistDelta(
                meter: $meter,
                tab: $tab,
                category: self::CATEGORY_GAMEPLAY,
                eventType: 'WIN',
                source: $source,
                coinOutDelta: $winAmount,
                gamesPlayedDelta: empty($metadata['skip_game_count']) ? 1 : 0,
                sessionId: $sessionId,
                gameNo: $cleanGameNo,
                gameType: $gameType,
                reference: $cleanGameNo,
                notes: $notes,
                metadata: $metadata
            );
        });
    }

    /**
     * Record a standalone gameplay loss (Coin In + Games Played).
     */
    public function recordGameplayLoss(
        Tab $tab,
        float $betAmount,
        ?string $gameNo = null,
        ?string $gameType = null,
        ?int $sessionId = null,
        string $source = self::SOURCE_BALANCE_SERVICE,
        ?string $notes = null,
        array $metadata = []
    ): TabMeter {
        $betAmount   = round(abs($betAmount), 2);
        $cleanGameNo = $this->normalizeGameNo($gameNo);

        return DB::transaction(function () use ($tab, $betAmount, $cleanGameNo, $gameType, $sessionId, $source, $notes, $metadata) {
            $meter = $this->lockOrCreateMeter($tab);

            if ($this->isGameplayAlreadyMetered($tab->id, $cleanGameNo, $source)) {
                return $meter;
            }

            return $this->persistDelta(
                meter: $meter,
                tab: $tab,
                category: self::CATEGORY_GAMEPLAY,
                eventType: 'LOSS',
                source: $source,
                coinInDelta: $betAmount,
                gamesPlayedDelta: empty($metadata['skip_game_count']) ? 1 : 0,
                sessionId: $sessionId,
                gameNo: $cleanGameNo,
                gameType: $gameType,
                reference: $cleanGameNo,
                notes: $notes,
                metadata: $metadata
            );
        });
    }

    /**
     * Record a bet wager placement (Coin In only; Games Played increments on settlement/win).
     */
    public function recordGameplayBet(
        Tab $tab,
        float $betAmount,
        ?string $gameNo = null,
        ?string $gameType = null,
        ?int $sessionId = null,
        string $source = self::SOURCE_BALANCE_SERVICE,
        ?string $notes = null,
        array $metadata = []
    ): TabMeter {
        $betAmount   = round(abs($betAmount), 2);
        $cleanGameNo = $this->normalizeGameNo($gameNo);

        return DB::transaction(function () use ($tab, $betAmount, $cleanGameNo, $gameType, $sessionId, $source, $notes, $metadata) {
            $meter = $this->lockOrCreateMeter($tab);

            if ($this->isGameplayAlreadyMetered($tab->id, $cleanGameNo, $source)) {
                return $meter;
            }

            return $this->persistDelta(
                meter: $meter,
                tab: $tab,
                category: self::CATEGORY_GAMEPLAY,
                eventType: 'BET',
                source: $source,
                coinInDelta: $betAmount,
                gamesPlayedDelta: 0,
                sessionId: $sessionId,
                gameNo: $cleanGameNo,
                gameType: $gameType,
                reference: $cleanGameNo,
                notes: $notes,
                metadata: $metadata
            );
        });
    }

    /**
     * Ensure an initial zero-initialized meter row exists for a Tab.
     */
    public function ensureMeterExists(Tab $tab): TabMeter
    {
        return DB::transaction(fn () => $this->lockOrCreateMeter($tab));
    }

    private function applyDelta(
        Tab $tab,
        string $category,
        string $eventType,
        string $source,
        float $coinInDelta = 0.00,
        float $coinOutDelta = 0.00,
        float $totalInDelta = 0.00,
        float $totalOutDelta = 0.00,
        float $manualAddCreditDelta = 0.00,
        float $cancelCreditDelta = 0.00,
        int $gamesPlayedDelta = 0,
        ?int $sessionId = null,
        ?string $gameNo = null,
        ?string $gameType = null,
        ?string $reference = null,
        ?string $notes = null,
        array $metadata = []
    ): TabMeter {
        return DB::transaction(function () use (
            $tab,
            $category,
            $eventType,
            $source,
            $coinInDelta,
            $coinOutDelta,
            $totalInDelta,
            $totalOutDelta,
            $manualAddCreditDelta,
            $cancelCreditDelta,
            $gamesPlayedDelta,
            $sessionId,
            $gameNo,
            $gameType,
            $reference,
            $notes,
            $metadata
        ) {
            $meter = $this->lockOrCreateMeter($tab);

            return $this->persistDelta(
                meter: $meter,
                tab: $tab,
                category: $category,
                eventType: $eventType,
                source: $source,
                coinInDelta: $coinInDelta,
                coinOutDelta: $coinOutDelta,
                totalInDelta: $totalInDelta,
                totalOutDelta: $totalOutDelta,
                manualAddCreditDelta: $manualAddCreditDelta,
                cancelCreditDelta: $cancelCreditDelta,
                gamesPlayedDelta: $gamesPlayedDelta,
                sessionId: $sessionId,
                gameNo: $gameNo,
                gameType: $gameType,
                reference: $reference,
                notes: $notes,
                metadata: $metadata
            );
        });
    }

    private function lockOrCreateMeter(Tab $tab): TabMeter
    {
        $meter = TabMeter::where('tab_id', $tab->id)->lockForUpdate()->first();
        if ($meter) {
            return $meter;
        }

        try {
            return TabMeter::create([
                'tab_id'            => $tab->id,
                'coin_in'           => 0.00,
                'coin_out'          => 0.00,
                'total_in'          => 0.00,
                'total_out'         => 0.00,
                'manual_add_credit' => 0.00,
                'cancel_credit'     => 0.00,
                'games_played'      => 0,
            ]);
        } catch (QueryException $e) {
            return TabMeter::where('tab_id', $tab->id)->lockForUpdate()->firstOrFail();
        }
    }

    private function persistDelta(
        TabMeter $meter,
        Tab $tab,
        string $category,
        string $eventType,
        string $source,
        float $coinInDelta = 0.00,
        float $coinOutDelta = 0.00,
        float $totalInDelta = 0.00,
        float $totalOutDelta = 0.00,
        float $manualAddCreditDelta = 0.00,
        float $cancelCreditDelta = 0.00,
        int $gamesPlayedDelta = 0,
        ?int $sessionId = null,
        ?string $gameNo = null,
        ?string $gameType = null,
        ?string $reference = null,
        ?string $notes = null,
        array $metadata = []
    ): TabMeter {
        $now = now();

        $meter->coin_in           = round((float) $meter->coin_in + $coinInDelta, 2);
        $meter->coin_out          = round((float) $meter->coin_out + $coinOutDelta, 2);
        $meter->total_in          = round((float) $meter->total_in + $totalInDelta, 2);
        $meter->total_out         = round((float) $meter->total_out + $totalOutDelta, 2);
        $meter->manual_add_credit = round((float) $meter->manual_add_credit + $manualAddCreditDelta, 2);
        $meter->cancel_credit     = round((float) $meter->cancel_credit + $cancelCreditDelta, 2);
        $meter->games_played      = max(0, ((int) $meter->games_played) + $gamesPlayedDelta);
        $meter->last_event_at     = $now;
        $meter->save();

        TabMeterLog::create([
            'tab_id'                  => $tab->id,
            'session_id'              => $sessionId,
            'category'                => $category,
            'event_type'              => $eventType,
            'source'                  => $source,
            'game_no'                 => $gameNo,
            'game_type'               => $gameType,
            'reference'               => $reference,
            'coin_in_delta'           => $coinInDelta,
            'coin_out_delta'          => $coinOutDelta,
            'total_in_delta'          => $totalInDelta,
            'total_out_delta'         => $totalOutDelta,
            'manual_add_credit_delta' => $manualAddCreditDelta,
            'cancel_credit_delta'     => $cancelCreditDelta,
            'games_played_delta'      => $gamesPlayedDelta,
            'notes'                   => $notes ? substr($notes, 0, 255) : null,
            'metadata'                => !empty($metadata) ? $metadata : null,
        ]);

        return $meter;
    }

    /**
     * Prevent double-counting when both /history/{game} and balance endpoints
     * report the same (tab_id, game_no) round.
     */
    private function isGameplayAlreadyMetered(int $tabId, ?string $gameNo, string $source): bool
    {
        if ($gameNo === null) {
            return false;
        }

        $query = TabMeterLog::where('tab_id', $tabId)
            ->where('category', self::CATEGORY_GAMEPLAY)
            ->where('game_no', $gameNo);

        // If history API arrives, skip if ANY gameplay source (balance_service or history_api) already metered it.
        // If balance_service arrives, only skip if history_api already metered this exact (tab_id, game_no).
        if ($source !== self::SOURCE_HISTORY_API) {
            $query->where('source', self::SOURCE_HISTORY_API);
        }

        return $query->exists();
    }

    private function normalizeGameNo(?string $gameNo): ?string
    {
        $trimmed = $gameNo !== null ? trim($gameNo) : '';
        return $trimmed !== '' ? substr($trimmed, 0, 100) : null;
    }
}
