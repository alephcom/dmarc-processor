<?php

namespace App\Filament\App\Widgets;

use App\Alerts\Severity;
use App\Filament\App\Resources\Alerts\AlertResource;
use App\Filament\App\Resources\Domains\DomainResource;
use App\Models\Alert;
use App\Models\Domain;
use App\Services\DomainStats;
use App\Services\PolicyAdvisor;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard to-do list: what needs a person's attention, most urgent first, each with a link to where it is fixed.
 * Shown once reports arrive; before that {@see GettingStarted} says what to do.
 */
class NextSteps extends Widget
{
    /** Rows shown; the rest are counted. */
    public const SHOWN = 5;

    /** The policy check runs several queries per domain, so very large workspaces check only this many and say so. */
    public const POLICY_CHECKS = 25;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.app.widgets.next-steps';

    public static function canView(): bool
    {
        return GettingStarted::tenantHasReports();
    }

    protected function getViewData(): array
    {
        $steps = $this->steps();

        return ['steps' => array_slice($steps, 0, self::SHOWN), 'more' => max(0, count($steps) - self::SHOWN)];
    }

    /** @return list<array{icon: string, color: string, title: string, text: string, action: string, url: string}> */
    private function steps(): array
    {
        // Widget queries are not tenant-scoped automatically; scope explicitly.
        $tenantId = Filament::getTenant()?->getKey() ?? 0;
        $steps = [];

        $freeLimit = config('dmarc.public_site.enabled') ? (int) config('dmarc.public_site.free_monthly_emails') : 0;
        if ($freeLimit > 0) {
            $allDomainIds = Domain::query()->where('tenant_id', $tenantId)->pluck('id')->all();
            $total = $allDomainIds !== [] ? app(DomainStats::class)->totals($allDomainIds, 30)['total'] : 0;
            if ($total > $freeLimit) {
                $installUrl = rtrim((string) config('dmarc.public_site.repo_url'), '/').'/blob/main/docs/INSTALL.md';
                $steps[] = [
                    'icon' => 'heroicon-o-exclamation-triangle',
                    'color' => 'warning',
                    'title' => 'Over the '.number_format($freeLimit).'-email monthly limit',
                    'text' => 'Your domains sent '.number_format($total).' emails in the last 30 days. This limit uses the honour system, though we reserve the right to begin throttling in the future.',
                    'action' => 'Self-host guide',
                    'url' => $installUrl,
                ];
            }
        }

        $alerts = Alert::query()->open()->where('tenant_id', $tenantId)
            ->whereDoesntHave('domain', fn (Builder $q) => $q->where('status', Domain::STATUS_PAUSED))
            ->whereIn('severity', [Severity::CRITICAL, Severity::WARNING])->latest('opened_at')->get()
            ->sortByDesc(fn (Alert $a) => Severity::ORDER[$a->severity] ?? 0);
        foreach ($alerts as $a) {
            $steps[] = [
                'icon' => 'heroicon-o-bell-alert', 'color' => Severity::color($a->severity),
                'title' => $a->title, 'text' => str($a->body)->limit(160, preserveWords: true)->toString(),
                'action' => 'View alert', 'url' => AlertResource::getUrl('view', ['record' => $a]),
            ];
        }

        $domains = fn (): Builder => Domain::query()->where('tenant_id', $tenantId)->where('status', '!=', Domain::STATUS_PAUSED)->orderBy('name');

        foreach ($domains()->whereNull('dns_verified_at')->get() as $d) {
            $canEdit = DomainResource::canEdit($d);
            $steps[] = [
                'icon' => 'heroicon-o-wrench-screwdriver', 'color' => 'warning',
                'title' => "Finish setting up {$d->name}", 'text' => 'Its DMARC record isn\'t live yet, so we aren\'t receiving reports for it.',
                'action' => $canEdit ? 'Continue setup' : 'View domain',
                'url' => DomainResource::getUrl($canEdit ? 'setup' : 'view', ['record' => $d]),
            ];
        }

        $live = $domains()->whereNotNull('dns_verified_at')->get()->keyBy('id');
        foreach ($this->sendersToReview($live->modelKeys()) as $id => $n) {
            $steps[] = [
                'icon' => 'heroicon-o-magnifying-glass', 'color' => 'info',
                'title' => 'Review '.$n.' '.str('sender')->plural($n).' on '.$live[$id]->name,
                'text' => 'Failing DMARC and not sorted yet. Is it a service you use, or someone pretending to be you?',
                'action' => 'Review senders', 'url' => DomainResource::getUrl('view', ['record' => $live[$id]]).'#senders',
            ];
        }

        $advisor = app(PolicyAdvisor::class);
        $candidates = $live->filter(fn (Domain $d) => $advisor->waitedLongEnough($d));
        foreach ($candidates->take(self::POLICY_CHECKS) as $d) {
            $advice = $advisor->advise($d);
            if ($advice->status === 'ready') {
                $steps[] = [
                    'icon' => 'heroicon-o-shield-check', 'color' => 'success',
                    'title' => "{$d->name}: ".lcfirst($advice->headline), 'text' => 'Your legitimate mail is passing. The policy guide has the new record to publish.',
                    'action' => 'See the record', 'url' => DomainResource::getUrl('view', ['record' => $d]).'#policy-guide',
                ];
            }
        }

        $unchecked = $candidates->count() - self::POLICY_CHECKS;
        if ($unchecked > 0) {
            $steps[] = [
                'icon' => 'heroicon-o-shield-check', 'color' => 'gray',
                'title' => 'Check the policy guide on '.$unchecked.' more '.str('domain')->plural($unchecked),
                'text' => 'They may be ready for a stricter policy. This list only checks the first '.self::POLICY_CHECKS.' domains.',
                'action' => 'View domains', 'url' => DomainResource::getUrl('index'),
            ];
        }

        return $steps;
    }

    /**
     * Domains with failing senders nobody has classified. Senders marked suspicious are already dealt with.
     *
     * @param  list<int>  $domainIds
     * @return array<int, int> domain id => number of senders, most first
     */
    private function sendersToReview(array $domainIds): array
    {
        return DB::table('daily_source_stats AS s')
            ->join('domain_sources AS d', fn ($j) => $j->on('d.domain_id', '=', 's.domain_id')->on('d.source_key', '=', 's.source_key'))
            ->whereIn('s.domain_id', $domainIds)->where('s.day', '>=', DomainStats::from(30))
            ->where('d.classification', 'unknown')
            ->groupBy('s.domain_id', 's.source_key')
            ->havingRaw('SUM(s.total) > SUM(s.dmarc_pass)')
            ->select('s.domain_id')->get()
            ->countBy('domain_id')->sortDesc()->all();
    }
}
