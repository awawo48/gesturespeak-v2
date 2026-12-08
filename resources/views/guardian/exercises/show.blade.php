@extends('layouts.app', ['title' => $exercise->title.' - Keputusan - Sign Cilik'])

@section('content')
<header class="sc-portal-header" style="margin-bottom: 16px;">
    <div>
        <a href="{{ route('guardian.exercises.index') }}" class="sc-back-link">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Senarai Latihan
        </a>
        <div class="sc-portal-header__title-row" style="margin-top: 6px;">
            <x-sc-icon name="trofi" :size="30" />
            <h1 class="sc-portal-header__title">{{ $exercise->title }}</h1>
        </div>
        <p style="color: var(--text-muted); margin: 8px 0 0; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span class="role-badge teacher">{{ $exercise->typeLabel() }}</span>
            <span>&bull; {{ count($words) }} soalan</span>
            @if($exercise->cameraCount() > 0)
                <span>&bull; {{ $exercise->cameraCount() }} soalan kamera AI</span>
            @endif
        </p>
    </div>
</header>

<div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px;">
    @foreach(($questionSummary ?? []) as $qItem)
        <span class="ex-q-chip {{ !empty($qItem['camera']) ? 'ex-q-chip--cam' : '' }}">
            @if(!empty($qItem['camera']))
                <i class="fa-solid fa-video" aria-hidden="true"></i>
            @endif
            <span>{{ $qItem['word'] }}</span>
        </span>
    @endforeach
</div>

<div class="sc-quiet-card" style="padding: 0; overflow-x: auto;">
    <table class="sc-data-table">
        <thead>
            <tr>
                <th>Murid</th>
                <th>Skor</th>
                <th>Bintang</th>
                <th>Masa</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attempts as $a)
                <tr>
                    <td style="font-weight: 700; color: var(--primary);">
                        {{ $a->student?->avatarEmoji() }} {{ $a->student?->name ?? '-' }}
                    </td>
                    <td class="sc-num-pixel">{{ $a->score }}/{{ $a->total }}</td>
                    <td>
                        @if($a->stars > 0)
                            <span style="display: inline-flex; align-items: center; gap: 2px;" aria-label="{{ $a->stars }} bintang">
                                @for($i = 0; $i < $a->stars; $i++)
                                    <x-sc-icon name="bintang-kuiz" :size="16" />
                                @endfor
                            </span>
                        @else
                            <span style="color: var(--text-muted);">-</span>
                        @endif
                    </td>
                    <td style="color: var(--text-muted);">{{ $a->created_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; padding: 32px; color: var(--text-muted);">
                        Belum ada murid yang mencuba latihan ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
