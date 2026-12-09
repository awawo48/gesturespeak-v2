@props([
    'student' => null,
    'avatarKey' => null,
    'size' => 44,
    'full' => false,
    'alt' => '',
    'class' => '',
])

@php
    if ($student) {
        $src = $student->avatarUrl($full);
        $bg = $student->avatarBg();
    } else {
        $raw = strtolower(trim((string) $avatarKey));
        $key = isset(\App\Models\Student::PIXEL_AVATARS[$raw])
            ? $raw
            : (\App\Models\Student::LEGACY_AVATAR_MAP[$raw] ?? 'adam');
        $meta = \App\Models\Student::PIXEL_AVATARS[$key];
        $src = asset($full ? $meta['full'] : $meta['head']);
        $bg = $meta['bg'];
    }
    $imgSize = max(18, (int) round($size * 0.8));
@endphp

<span
    {{ $attributes->merge(['class' => trim("sc-pixel-avatar {$class}")]) }}
    style="width: {{ $size }}px; height: {{ $size }}px; background: {{ $bg }};"
    @if($alt === '') aria-hidden="true" @endif
>
    <img
        src="{{ $src }}"
        alt="{{ $alt }}"
        width="{{ $imgSize }}"
        height="{{ $imgSize }}"
        decoding="async"
        style="width: {{ $imgSize }}px; height: {{ $imgSize }}px; object-fit: contain; image-rendering: pixelated; display: block;"
    >
</span>
