<button {{ $attributes->merge(['type' => 'submit', 'class' => 'cc-btn-primary inline-flex items-center justify-center']) }}>
    {{ $slot }}
</button>
