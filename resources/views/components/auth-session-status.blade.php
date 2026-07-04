@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm']) }} style="color:#22c55e">
        {{ $status }}
    </div>
@endif
