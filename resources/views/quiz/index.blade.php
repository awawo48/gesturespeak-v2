@extends('layouts.app', ['title' => 'Pusat Kuiz BIM - Sign Cilik'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quiz-game-duo.css') }}?v={{ filemtime(public_path('css/quiz-game-duo.css')) }}">
@endpush

@section('content')
<div class="qgd-page">
    {{-- Top Row: Eyebrow + Bare Streak & XP Status Counters (ZERO hearts — Figma 279:3) --}}
    <div class="qgd-topbar">
        <span class="qgd-eyebrow">
            <span>PUSAT KUIZ &amp; LATIHAN BIM &middot; TANPA HAD NYAWA</span>
        </span>

        <div class="duo-bare-stats" aria-label="Status semasa murid" style="padding: 0;">
            <span class="duo-bare-stat duo-bare-stat--streak" title="Rentetan hari aktif">
                <svg class="duo-pixel-flame" width="20" height="22" viewBox="0 0 16 18" fill="none" aria-hidden="true">
                    <rect x="7" y="1" width="2" height="2" fill="#facc15"/>
                    <rect x="6" y="3" width="4" height="2" fill="#f97316"/>
                    <rect x="4" y="5" width="8" height="3" fill="#ea580c"/>
                    <rect x="3" y="8" width="10" height="5" fill="#ea580c"/>
                    <rect x="5" y="7" width="6" height="6" fill="#f97316"/>
                    <rect x="6" y="10" width="4" height="4" fill="#fde047"/>
                    <rect x="4" y="13" width="8" height="2" fill="#c2410c"/>
                    <rect x="6" y="15" width="4" height="2" fill="#9a3412"/>
                </svg>
                <span class="duo-bare-stat__val">{{ (int) ($streakDays ?? 0) }}</span>
            </span>
            <span class="duo-bare-stat duo-bare-stat--xp" title="Jumlah XP terkumpul">
                <x-sc-icon name="xp-kilat" :size="20" />
                <span class="duo-bare-stat__val">{{ $student->stars }}</span>
            </span>
        </div>
    </div>

    {{-- Dark Navy Hero Banner (#0f2942) --}}
    <section class="qgd-hero-navy" aria-label="Cabaran Kuiz & Ejaan BIM">
        <div class="qgd-hero-navy__lead">
            <div class="qgd-hero-trophy-tile" aria-hidden="true">
                <x-sc-icon name="trofi" :size="46" />
            </div>
            <div class="qgd-hero-copy">
                <h1 class="qgd-hero-title">Cabaran Kuiz &amp; Ejaan BIM</h1>
                <p class="qgd-hero-sub">
                    Asah ingatan melalui Pilihan Jawapan, Mengeja, Kamera AI &amp; Padan Pasangan. Jawab dengan tenang tanpa had nyawa dan kumpul sehingga 3 bintang setiap kuiz!
                </p>
            </div>
        </div>

        <div class="qgd-hero-right">
            <div class="qgd-hero-gold-pill" title="Jumlah bintang terkumpul">
                <img
                    src="{{ asset('media/icons/star-gold-pixel.svg') }}"
                    alt=""
                    width="24"
                    height="24"
                    decoding="async"
                    class="qgd-star-img"
                >
                <span>{{ $student->stars }} Bintang</span>
            </div>

            <img
                src="{{ asset('media/brand/mascot/kiko-pixel-celebrate.svg') }}"
                alt="Kiko Pixel"
                width="84"
                height="84"
                decoding="async"
                class="qgd-hero-kiko"
            >
        </div>
    </section>

    {{-- 2-Column Category Quiz Grid --}}
    <section aria-labelledby="senarai-kuiz-heading">
        <div class="qgd-section-head">
            <h2 id="senarai-kuiz-heading" class="qgd-section-title">
                <x-sc-icon name="bintang-kuiz" :size="28" />
                <span>Pilih Kategori Kuiz BIM</span>
            </h2>
            <span class="qgd-section-note">{{ $categories->count() }} kategori tersedia</span>
        </div>

        <div class="qgd-quiz-grid">
            @foreach($categories as $cat)
                <article class="qgd-quiz-card">
                    <div class="qgd-quiz-card__top">
                        <div class="qgd-cat-tile" aria-hidden="true">
                            <x-sc-category-icon :category="$cat" :size="44" />
                        </div>

                        <div class="qgd-stars-block">
                            <div class="qgd-stars-row" aria-label="Pencapaian {{ $cat->best_stars }} daripada 3 bintang">
                                @for($i = 1; $i <= 3; $i++)
                                    <img
                                        src="{{ asset($i <= $cat->best_stars ? 'media/icons/star-gold-pixel.svg' : 'media/icons/star-empty-pixel.svg') }}"
                                        alt=""
                                        width="22"
                                        height="22"
                                        decoding="async"
                                        class="qgd-star-img"
                                    >
                                @endfor
                            </div>
                            <span class="qgd-best-score">
                                @if($cat->attempt_count > 0)
                                    Skor Terbaik: {{ $cat->best_score }}
                                @else
                                    Belum Cuba
                                @endif
                            </span>
                        </div>
                    </div>

                    <h3 class="qgd-card-title">Kuiz {{ $cat->name }}</h3>
                    <p class="qgd-card-desc">
                        Uji penguasaan isyarat {{ $cat->name }} melalui Pilihan Jawapan, Kamera AI, Mengeja atau Padan Pasangan.
                    </p>

                    @if(($cat->camera_ready_count ?? 0) > 0)
                        <span class="qgd-cam-pill">
                            <x-sc-icon name="kamera-ai" :size="16" />
                            <span>Termasuk cabaran Kamera AI</span>
                        </span>
                    @endif

                    <div class="qgd-card-actions">
                        <a href="{{ route('quiz.play', $cat) }}" class="qgd-btn qgd-btn--emerald qgd-btn--block">
                            <i class="fa-solid fa-play" aria-hidden="true"></i>
                            <span>Kuiz Pilihan &amp; Kamera</span>
                            <span class="visually-hidden"> {{ $cat->name }}</span>
                        </a>

                        <div class="qgd-secondary-row {{ $cat->can_spell ? '' : 'qgd-secondary-row--single' }}">
                            @if($cat->can_spell)
                                <a href="{{ route('quiz.play', ['category' => $cat, 'mode' => 'spelling']) }}" class="qgd-btn qgd-btn--sky-outline">
                                    <i class="fa-solid fa-spell-check" aria-hidden="true"></i>
                                    <span>Cabaran Mengeja</span>
                                    <span class="visually-hidden"> {{ $cat->name }}</span>
                                </a>
                            @endif
                            <a href="{{ route('quiz.play', ['category' => $cat, 'mode' => 'match']) }}" class="qgd-btn qgd-btn--white">
                                <i class="fa-solid fa-table-columns" aria-hidden="true"></i>
                                <span>Padan Pasangan</span>
                                <span class="visually-hidden"> {{ $cat->name }}</span>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Latihan daripada Cikgu (Sky-Tinted #f0f9ff Cards) --}}
    @if($exercises->isNotEmpty())
        <section aria-labelledby="latihan-cikgu-heading">
            <div class="qgd-section-head">
                <h2 id="latihan-cikgu-heading" class="qgd-section-title">
                    <x-sc-icon name="guru" :size="30" />
                    <span>Latihan daripada Cikgu</span>
                </h2>
                <span class="qgd-section-note">{{ $exercises->count() }} latihan aktif</span>
            </div>

            <div class="qgd-quiz-grid">
                @foreach($exercises as $ex)
                    @php
                        $best = $exerciseBest->get($ex->id);
                        $bestStars = $best ? (int) $best->best_stars : 0;
                    @endphp
                    <article class="qgd-teacher-card">
                        <div class="qgd-quiz-card__top">
                            <span class="qgd-teacher-badge">{{ $ex->typeLabel() }}</span>
                            <div class="qgd-stars-row" aria-label="Pencapaian {{ $bestStars }} daripada 3 bintang">
                                @for($i = 1; $i <= 3; $i++)
                                    <img
                                        src="{{ asset($i <= $bestStars ? 'media/icons/star-gold-pixel.svg' : 'media/icons/star-empty-pixel.svg') }}"
                                        alt=""
                                        width="22"
                                        height="22"
                                        decoding="async"
                                        class="qgd-star-img"
                                    >
                                @endfor
                            </div>
                        </div>

                        <h3 class="qgd-card-title">{{ $ex->title }}</h3>
                        <p class="qgd-teacher-meta">
                            Oleh {{ $ex->teacher->name ?? 'Cikgu' }} &bull; {{ count($ex->items ?? []) }} soalan
                            @if($ex->cameraCount() > 0)
                                &bull; {{ $ex->cameraCount() }} kamera AI
                            @endif
                        </p>

                        <div class="qgd-card-actions">
                            <a href="{{ route('quiz.exercise', $ex) }}" class="qgd-btn qgd-btn--sky qgd-btn--block">
                                <span>Mula Latihan &rarr;</span>
                                <span class="visually-hidden"> {{ $ex->title }}</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
