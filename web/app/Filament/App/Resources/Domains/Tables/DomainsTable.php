<?php

namespace App\Filament\App\Resources\Domains\Tables;

use App\Filament\App\Resources\Domains\DomainResource;
use App\Models\Domain;
use App\Services\PolicyAdvisor;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DomainsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Domain')->searchable()->sortable()->weight('medium'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => Domain::STATUS_LABELS[$state] ?? $state)
                    ->color(fn (string $state) => Domain::statusColor($state)),
                TextColumn::make('dns_verified_at')->label('DMARC record')->badge()
                    ->state(fn (Domain $record) => $record->dns_verified_at ? 'Live' : ($record->dns_checked_at ? 'Not found' : 'Not checked'))
                    ->color(fn (Domain $record) => $record->dns_verified_at ? 'success' : 'warning'),
                TextColumn::make('current_policy')->label('Policy')->placeholder('—')
                    ->formatStateUsing(fn (string $state) => PolicyAdvisor::name($state))
                    ->description(fn (Domain $record) => $record->current_policy ? PolicyAdvisor::label($record->current_policy, (int) ($record->current_pct ?? 100)) : null),
                TextColumn::make('last_report_at')->label('Last report')->since()->placeholder('Never')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Domain::STATUS_LABELS),
            ])
            ->defaultSort('name')
            ->recordActions([
                // No View button: clicking a row opens the domain.
                Action::make('setup')
                    ->label('Continue setup')
                    ->icon(Heroicon::ArrowRight)
                    ->iconPosition(IconPosition::After)
                    ->url(fn (Domain $record) => DomainResource::getUrl('setup', ['record' => $record]))
                    ->visible(fn (Domain $record) => $record->dns_verified_at === null && DomainResource::canEdit($record)),
                EditAction::make()->color('gray'),
            ])
            ->recordUrl(fn (Domain $record) => DomainResource::getUrl('view', ['record' => $record]))
            ->emptyStateIcon(Heroicon::OutlinedGlobeAlt)
            ->emptyStateHeading('No domains yet')
            ->emptyStateDescription('Add a domain and we\'ll walk you through publishing its DMARC record.');
    }
}
