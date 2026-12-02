@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-white/20 bg-tendaku-avocado/20 px-4 py-3 font-medium text-sm text-white']) }}>
        {{ \App\Support\AuthStatusMessage::translate($status) }}
    </div>
@endif
