<ol class="dm-path" aria-label="Policy stages">
    @foreach ($steps as $s)
        <li class="{{ $s['state'] }}" @if ($s['state'] === 'current') aria-current="step" @endif>
            <strong>{{ $s['label'] }}</strong>
            <span>{{ $s['state'] === 'current' ? 'You are here' : ($s['state'] === 'done' ? 'Done' : ($loop->last ? 'Your target' : $s['detail'])) }}</span>
        </li>
    @endforeach
</ol>
