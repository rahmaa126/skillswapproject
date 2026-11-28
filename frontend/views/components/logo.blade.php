@props([
    'variant' => 'auto', // 'light' (white for dark bg), 'dark' (purple for light bg), or 'auto' (adapts based on light/dark mode)
    'height' => '32px',
    'class' => '',
])

@if($variant === 'light')
    <img 
        src="{{ asset('images/logo-light.png') }}" 
        alt="SkillSwap Logo" 
        class="skillswap-logo skillswap-logo-light {{ $class }}" 
        style="height: {{ $height }}; width: auto; object-fit: contain; {{ $attributes->get('style') }}"
        {{ $attributes->except('style') }}
    >
@elseif($variant === 'dark')
    <img 
        src="{{ asset('images/logo-dark.png') }}" 
        alt="SkillSwap Logo" 
        class="skillswap-logo skillswap-logo-dark {{ $class }}" 
        style="height: {{ $height }}; width: auto; object-fit: contain; {{ $attributes->get('style') }}"
        {{ $attributes->except('style') }}
    >
@else
    {{-- Adaptive: Shows dark logo on light backgrounds, light logo on dark backgrounds --}}
    <picture class="skillswap-logo-picture {{ $class }}">
        <source srcset="{{ asset('images/logo-light.png') }}" media="(prefers-color-scheme: dark)">
        <img 
            src="{{ asset('images/logo-dark.png') }}" 
            alt="SkillSwap Logo" 
            class="skillswap-logo" 
            style="height: {{ $height }}; width: auto; object-fit: contain; {{ $attributes->get('style') }}"
            {{ $attributes->except('style') }}
        >
    </picture>
@endif

