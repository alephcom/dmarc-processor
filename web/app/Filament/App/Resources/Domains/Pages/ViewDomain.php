<?php

namespace App\Filament\App\Resources\Domains\Pages;

use App\Filament\App\Resources\Domains\DomainResource;
use App\Filament\App\Resources\Domains\Widgets\DomainReportersTable;
use App\Filament\App\Resources\Domains\Widgets\DomainSourcesTable;
use App\Filament\App\Resources\Domains\Widgets\DomainStatsOverview;
use App\Filament\App\Resources\Domains\Widgets\DomainVolumeChart;
use App\Filament\Shared\ReportActions;
use App\Models\Domain;
use App\Reports\ShareLinks;
use App\Services\DomainStats;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

class ViewDomain extends ViewRecord
{
    protected static string $resource = DomainResource::class;

    /** Reporting period in days; kept in the URL so links and reloads keep it. */
    #[Url(as: 'period')]
    public int $days = 30;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->days = DomainStats::normalisePeriod($this->days);
    }

    public function getTitle(): string|Htmlable
    {
        return $this->record->name;
    }

    public function getBreadcrumb(): string
    {
        return 'Overview';
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make(array_map(
                fn (int $days, string $label) => Action::make('period'.$days)
                    ->label($label)
                    ->icon($days === $this->days ? Heroicon::Check : null)
                    ->url(DomainResource::getUrl('view', ['record' => $this->record]).'?period='.$days),
                array_keys(DomainStats::PERIODS),
                DomainStats::PERIODS,
            ))
                ->label(DomainStats::PERIODS[$this->days])
                ->icon(Heroicon::OutlinedCalendar)
                ->button()
                ->color('gray'),
            ReportActions::group(
                fn () => route('reports.domain', ['domain' => $this->record, 'period' => $this->days]),
                fn () => ShareLinks::domain($this->record, $this->days),
            ),
            Action::make('setup')
                ->label('Continue setup')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('primary')
                ->url(fn (Domain $record) => DomainResource::getUrl('setup', ['record' => $record]))
                ->visible(fn (Domain $record) => $record->isOnboarding() && DomainResource::canEdit($record)),
            ActionGroup::make([
                Action::make('rawReports')
                    ->label('Raw reports')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (Domain $record) => DomainResource::getUrl('reports', ['record' => $record])),
                Action::make('setupWizard')
                    ->label('Setup wizard')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->url(fn (Domain $record) => DomainResource::getUrl('setup', ['record' => $record]))
                    ->visible(fn (Domain $record) => ! $record->isOnboarding() && DomainResource::canEdit($record)),
                EditAction::make(),
            ])
                ->label('More')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->button()
                ->color('gray'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        // An empty chart says nothing: leave it out until the first report.
        return $this->record->first_report_at ? [DomainStatsOverview::class, DomainVolumeChart::class] : [DomainStatsOverview::class];
    }

    protected function getFooterWidgets(): array
    {
        return [DomainSourcesTable::class, DomainReportersTable::class];
    }

    public function getWidgetData(): array
    {
        return [...parent::getWidgetData(), 'days' => $this->days];
    }
}
