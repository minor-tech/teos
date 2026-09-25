<?php

// app/Console/Commands/AiUsage.php

namespace App\Console\Commands;

use App\Models\AiCall;
use App\Services\Ai\AiProvider;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('teos:ai-usage {--days=30 : How many days back}')]
#[Description('AI calls, tokens and estimated cost per provider and model (to watch free credits)')]
class AiUsage extends Command
{
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $provider = AiProvider::current();

        $this->components->info("Provider in use: {$provider->name} ({$provider->model})".($provider->configured() ? '' : ' — no API key set'));

        $rows = AiCall::query()
            ->where('created_at', '>=', now()->subDays($days)->startOfDay())
            ->select([
                'provider',
                'model',
                DB::raw('count(*) as calls'),
                DB::raw("sum(case when status = 'ok' then 1 else 0 end) as ok"),
                DB::raw('sum(input_tokens) as input_tokens'),
                DB::raw('sum(output_tokens) as output_tokens'),
                DB::raw('sum(cost_micro_usd) as cost'),
            ])
            ->groupBy('provider', 'model')
            ->orderBy('provider')
            ->get();

        if ($rows->isEmpty()) {
            $this->components->info("No AI calls in the last {$days} days.");

            return self::SUCCESS;
        }

        $this->table(
            ['Provider', 'Model', 'Calls', 'OK', 'Input tokens', 'Output tokens', 'Est. cost (USD)'],
            $rows->map(fn ($row) => [
                $row->provider ?? '?',
                $row->model,
                (int) $row->calls,
                (int) $row->ok,
                number_format((int) $row->input_tokens),
                number_format((int) $row->output_tokens),
                number_format(((int) $row->cost) / 1_000_000, 4),
            ])->all(),
        );

        $today = AiCall::query()->where('created_at', '>=', now()->startOfDay())->count();
        $this->line("Calls today: {$today}. Free providers log a cost of 0; their credits are counted per call.");

        return self::SUCCESS;
    }
}
