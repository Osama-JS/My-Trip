<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PruneApiLogsCommand extends Command
{
    protected $signature = 'logs:prune-api
                            {--search-days=14 : Delete unlinked search/filter API logs older than N days}
                            {--booking-days=90 : Delete non-search API logs older than N days}
                            {--dry-run : Show counts without deleting}';

    protected $description = 'Safely prune bloated flight_api_logs, hotel_api_logs, and insurance_api_logs in small chunks';

    public function handle(): int
    {
        $searchDays = max(1, (int) $this->option('search-days'));
        $bookingDays = max(7, (int) $this->option('booking-days'));
        $dryRun = (bool) $this->option('dry-run');

        $searchCutoff = now()->subDays($searchDays);
        $bookingCutoff = now()->subDays($bookingDays);

        $tables = [
            'flight_api_logs' => [
                'link_column' => 'booking_id',
                'ephemeral'   => ['search', 'validateFare', 'getFareRules', 'getExtraServices'],
            ],
            'hotel_api_logs' => [
                'link_column' => 'booking_id',
                'ephemeral'   => ['search', 'nextToken', 'filter', 'getHotelContent', 'roomRates', 'checkRoomRates'],
            ],
            'insurance_api_logs' => [
                'link_column' => 'policy_id',
                'ephemeral'   => ['quote'],
            ],
        ];

        $totalDeleted = 0;

        foreach ($tables as $table => $cfg) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $linkCol = $cfg['link_column'];
            $hasLinkCol = Schema::hasColumn($table, $linkCol);
            $ephemeralActions = $cfg['ephemeral'];

            // 1. Prune heavy unlinked search/ephemeral logs older than --search-days
            $searchQuery = DB::table($table)
                ->when($hasLinkCol, fn ($q) => $q->whereNull($linkCol))
                ->whereIn('action', $ephemeralActions)
                ->where('created_at', '<', $searchCutoff);

            $searchCount = (clone $searchQuery)->count();

            // 2. Prune older unlinked logs older than --booking-days (preserving linked booking/policy logs)
            $oldQuery = DB::table($table)
                ->when($hasLinkCol, fn ($q) => $q->whereNull($linkCol))
                ->where('created_at', '<', $bookingCutoff);

            $oldCount = (clone $oldQuery)->count();

            if ($dryRun) {
                $this->info("[DRY-RUN] {$table}: would prune {$searchCount} search logs (> {$searchDays}d) and {$oldCount} unlinked logs (> {$bookingDays}d).");
                continue;
            }

            $deleted = $this->deleteInChunks($table, function ($q) use ($hasLinkCol, $linkCol, $ephemeralActions, $searchCutoff) {
                if ($hasLinkCol) {
                    $q->whereNull($linkCol);
                }
                $q->whereIn('action', $ephemeralActions)
                  ->where('created_at', '<', $searchCutoff);
            });

            $deleted += $this->deleteInChunks($table, function ($q) use ($hasLinkCol, $linkCol, $bookingCutoff) {
                if ($hasLinkCol) {
                    $q->whereNull($linkCol);
                }
                $q->where('created_at', '<', $bookingCutoff);
            });

            $totalDeleted += $deleted;
            $this->info("Pruned {$deleted} rows from {$table}.");
        }

        if (!$dryRun) {
            $this->info("Total pruned API log rows: {$totalDeleted}");
        }

        return self::SUCCESS;
    }

    protected function deleteInChunks(string $table, callable $constraint): int
    {
        $total = 0;
        do {
            $ids = DB::table($table)->where($constraint)->limit(200)->pluck('id');
            if ($ids->isEmpty()) {
                break;
            }
            $total += DB::table($table)->whereIn('id', $ids)->delete();
        } while ($ids->count() === 200);

        return $total;
    }
}
