@props(['position' => 'bottom-right', 'duration' => 3000, 'max' => 4])

@php
    $validationMessages = collect($errors->getBags())
        ->flatMap(fn ($bag) => $bag->all())
        ->unique()
        ->values()
        ->all();

    $payload = [
        'config' => ['position' => $position, 'duration' => (int) $duration, 'max' => (int) $max],
        'flashes' => collect([
            ['type' => 'success', 'message' => session('success')],
            ['type' => 'success', 'message' => session('status')],
            ['type' => 'error', 'message' => session('error')],
            ['type' => 'warning', 'message' => session('warning')],
            ['type' => 'info', 'message' => session('info')],
            ['type' => 'error', 'message' => $validationMessages],
        ])->filter(fn (array $flash): bool => filled($flash['message']))->values()->all(),
    ];
@endphp

{{-- Data only, never executed. @json escapes < and >, so a message cannot close the tag. --}}
<script type="application/json" data-toast-config>@json($payload)</script>
