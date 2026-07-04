@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-bold text-sm mb-2']) }} style="color:var(--cc-text)">
    {{ $value ?? $slot }}
</label>
