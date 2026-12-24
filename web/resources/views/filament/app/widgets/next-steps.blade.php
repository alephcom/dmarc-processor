<x-filament-widgets::widget>
    <x-filament::section heading="What to do next">
        @if ($steps === [])
            <div class="dm-clear">
                <x-filament::icon icon="heroicon-o-check-circle" aria-hidden="true" />
                <div><strong>Nothing needs your attention</strong><p>We'll alert you if a sender starts failing or something changes.</p></div>
            </div>
        @else
            <ul class="dm-steps">
                @foreach ($steps as $s)
                    <li>
                        <span class="dm-icon" style="--c: var(--{{ $s['color'] }}-600); --cd: var(--{{ $s['color'] }}-400);"><x-filament::icon :icon="$s['icon']" aria-hidden="true" /></span>
                        <div><strong>{{ $s['title'] }}</strong><p>{{ $s['text'] }}</p></div>
                        <x-filament::button tag="a" color="gray" size="sm" :href="$s['url']" :aria-label="$s['action'].': '.$s['title']">{{ $s['action'] }}</x-filament::button>
                    </li>
                @endforeach
            </ul>
            @if ($more)<p class="dm-more">And {{ $more }} more. Finish these first and the rest will move up.</p>@endif
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
