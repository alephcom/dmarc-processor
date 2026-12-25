@if ($url = filament()->getUrl())
    <div>
        <x-filament::link :href="$url" icon="heroicon-m-arrow-left">
            Back to dashboard
        </x-filament::link>
    </div>
@endif
