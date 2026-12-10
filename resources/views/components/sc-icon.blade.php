@props([
    'name',
    'size' => 24,
    'alt' => '',
    'class' => '',
])

@php
    $allowed = [
        'abjad-nombor', 'bintang-kuiz', 'buku', 'guru', 'haiwan',
        'ibu-bapa', 'kamera-ai', 'keluarga', 'keluarga-guru', 'kod-pin',
        'nombor', 'pelajar', 'pelajar-cemerlang', 'perasaan', 'permainan', 'robot-ai',
        'soalan', 'suara-bm', 'trofi', 'ucapan', 'xp-kilat',
    ];
    $relPath = $name === 'mascot'
        ? 'media/brand/signcilik-icon.svg'
        : (in_array($name, $allowed, true)
            ? "media/icons/icon-{$name}.svg"
            : 'media/icons/icon-buku.svg');
    $absPath = public_path($relPath);
    $src = asset($relPath) . (file_exists($absPath) ? '?v=' . filemtime($absPath) : '');
@endphp

<img
    src="{{ $src }}"
    alt="{{ $alt }}"
    width="{{ $size }}"
    height="{{ $size }}"
    @if($alt === '') aria-hidden="true" @endif
    decoding="async"
    {{ $attributes->merge(['class' => trim("sc-icon {$class}")]) }}
>
