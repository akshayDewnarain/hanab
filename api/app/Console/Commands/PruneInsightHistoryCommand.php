<?php

namespace App\Console\Commands;

use Domain\Insights\Models\DashboardRun;
use Domain\Insights\Models\DashboardRunDailyStat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneInsightHistoryCommand extends Command
{
    protected $signature = 'insights:prune-history';

    protected $description = 'Delete dashboard prompt history older than the configured retention and keep daily counts.';

    public function handle(): int
    {
        $days = (int) config('insights.history_retention_days', 90);
        if ($days < 1) {
            $this->info('Dashboard prompt history retention is disabled.');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($days);
        $deleted = 0;

        DashboardRun::query()
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(200, function ($runs) use (&$deleted): void {
                DB::transaction(function () use ($runs, &$deleted): void {
                    $buckets = [];
                    foreach ($runs as $run) {
                        $day = $run->created_at?->toDateString();
                        if ($day === null) {
                            continue;
                        }
                        $key = implode('|', [
                            $day,
                            (string) $run->status,
                            (string) ($run->interpreter_version ?? ''),
                            (string) ($run->prompt_template_version ?? ''),
                            (string) ($run->model ?? ''),
                        ]);
                        if (! isset($buckets[$key])) {
                            $buckets[$key] = [
                                'day' => $day,
                                'status' => (string) $run->status,
                                'interpreter_version' => (string) ($run->interpreter_version ?? ''),
                                'prompt_template_version' => (string) ($run->prompt_template_version ?? ''),
                                'model' => (string) ($run->model ?? ''),
                                'total' => 0,
                                'repair_attempted' => 0,
                                'repair_succeeded' => 0,
                            ];
                        }
                        $buckets[$key]['total']++;
                        $buckets[$key]['repair_attempted'] += $run->repair_attempted ? 1 : 0;
                        $buckets[$key]['repair_succeeded'] += $run->repair_succeeded ? 1 : 0;
                    }

                    foreach ($buckets as $bucket) {
                        $stat = DashboardRunDailyStat::query()->firstOrCreate(
                            [
                                'day' => $bucket['day'],
                                'status' => $bucket['status'],
                                'interpreter_version' => $bucket['interpreter_version'],
                                'prompt_template_version' => $bucket['prompt_template_version'],
                                'model' => $bucket['model'],
                            ],
                            ['total' => 0, 'repair_attempted' => 0, 'repair_succeeded' => 0],
                        );
                        $stat->incrementEach([
                            'total' => $bucket['total'],
                            'repair_attempted' => $bucket['repair_attempted'],
                            'repair_succeeded' => $bucket['repair_succeeded'],
                        ]);
                    }

                    $ids = $runs->pluck('id')->all();
                    if ($ids !== []) {
                        DashboardRun::query()->whereIn('id', $ids)->delete();
                        $deleted += count($ids);
                    }
                });
            });

        $this->info("Pruned {$deleted} dashboard runs older than {$days} days.");

        return self::SUCCESS;
    }
}
