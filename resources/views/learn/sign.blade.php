@extends('layouts.app', ['title' => 'Latihan: '.$sign->word.' - Sign Cilik'])

@push('styles')
<style>
    .camera-video, .camera-canvas {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scaleX(-1);
    }
    .camera-canvas {
        pointer-events: none;
    }
    .feedback-overlay {
        position: absolute;
        bottom: 14px;
        left: 14px;
        right: 14px;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        background: rgba(15, 41, 66, 0.92);
        border: 2px solid rgba(56, 189, 248, 0.55);
        color: #ffffff;
        font-weight: 800;
        text-align: center;
        backdrop-filter: blur(8px);
        transition: background-color 180ms var(--ease-out), transform 180ms var(--ease-out);
    }
    .feedback-success {
        background: rgba(21, 128, 61, 0.95) !important;
        border-color: #86efac !important;
        transform: scale(1.01);
    }
</style>
@endpush

@section('content')
@php
    $hasVideo = $sign->video && file_exists(public_path($sign->video));
    $videoMime = match (strtolower(pathinfo((string) $sign->video, PATHINFO_EXTENSION))) {
        'webm' => 'video/webm',
        'mov' => 'video/quicktime',
        default => 'video/mp4',
    };
    $hasImage = $sign->image && file_exists(public_path($sign->image));
    $rawInstruction = trim((string) ($sign->instructions ?? ''));
    $instructionSteps = collect(preg_split('/\r\n|\r|\n|(?<=[.!?])\s+(?=[A-Z0-9])/', $rawInstruction))
        ->map(fn ($line) => trim(preg_replace('/^\d+[\.\)]\s*/', '', (string) $line)))
        ->filter()
        ->values();

    if ($instructionSteps->isEmpty()) {
        $instructionSteps = collect([
            'Tonton video atau rujukan isyarat dengan teliti dan perhatikan bentuk jari.',
            'Tunjukkan gerakan tangan di depan Kamera AI dengan cahaya yang jelas.',
            'Ulang sekali lagi sehingga bar ketepatan padanan bertukar hijau.',
        ]);
    } elseif ($instructionSteps->count() === 1) {
        $instructionSteps->push(
            $sign->is_static
                ? 'Pegang bentuk jari dengan tenang di tengah bingkai Kamera AI selama 1–2 saat.'
                : 'Lakukan gerakan tangan mengikut video contoh lalu berhenti sekejap di hujung isyarat.',
            'Ulang sekali lagi di depan Kamera AI sehingga bar bertukar hijau untuk kumpul XP.'
        );
    } elseif ($instructionSteps->count() === 2) {
        $instructionSteps->push('Ulang sekali lagi di depan Kamera AI sehingga bar bertukar hijau.');
    }

    $studentName = $student->name ?? 'Kawan';
    $sessionPct = $totalSigns > 0 ? (int) round(($currentIndex / $totalSigns) * 100) : 100;
    $initialCoachQuote = $progress->mastered
        ? "Bagus {$studentName}, awak sudah kuasai isyarat {$sign->word}. Tekan TERUSKAN untuk ke isyarat seterusnya!"
        : "Jom tunjukkan isyarat {$sign->word} di depan Kamera AI, {$studentName}. Kiko sedia menyemak ketepatan tangan awak!";
@endphp

<div class="duo-session-page">
    {{-- 1. FULL-FOCUS DUOLINGO TOP PROGRESS BAR (Figma 212:862 — NO hearts!) --}}
    <header class="duo-session-topbar" aria-label="Kemajuan sesi latihan">
        <a
            href="{{ route('learn.category', $category) }}"
            class="duo-session-close"
            aria-label="Tutup sesi dan kembali ke {{ $category->name }}"
            title="Kembali ke Buku Panduan Unit"
        >
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </a>

        <div
            class="duo-session-progress"
            role="progressbar"
            aria-valuenow="{{ $sessionPct }}"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-label="Isyarat {{ $currentIndex }} daripada {{ $totalSigns }}"
        >
            <div class="duo-session-progress__fill" style="width: {{ max(12, min(100, $sessionPct)) }}%;"></div>
        </div>

        <div class="duo-session-xp-bare" title="Ganjaran sesi latihan">
            <x-sc-icon name="xp-kilat" :size="20" />
            <span>+10</span>
        </div>

        <button
            type="button"
            class="duo-sound-toggle duo-sound-toggle--session"
            data-sc-sound-toggle
            aria-pressed="false"
            aria-label="Togol bunyi sesi"
            title="Hidupkan atau senyapkan bunyi automatik"
        >
            <i class="fa-solid fa-volume-high" data-sc-sound-icon aria-hidden="true"></i>
        </button>
    </header>

    {{-- 2. HEADING ROW: "Tunjukkan isyarat ini" + Sky 3D Dengar Button (Figma 212:862) --}}
    <div class="duo-session-heading-row">
        <div class="duo-session-heading-left">
            <h1 class="duo-session-heading">Tunjukkan isyarat ini</h1>
            @if($prevSign)
                <a href="{{ route('learn.sign', [$category, $prevSign]) }}" class="duo-session-prev-link">
                    &larr; {{ $prevSign->word }}
                </a>
            @endif
        </div>

        <button
            type="button"
            class="duo-btn-sky-soft duo-session-listen-btn"
            onclick="speakWord('{{ addslashes($sign->word) }}', true)"
            title="Dengar sebutan audio perkataan ini"
        >
            <x-sc-icon name="suara-bm" :size="20" />
            <span>Dengar</span>
        </button>
    </div>

    {{-- 3. 2-COLUMN FOCUSED STAGE (Left 400px Sign Card | Right FILL Dark Navy Kamera AI — Figma 212:862) --}}
    <div class="practice-container duo-session-stage">
        {{-- LEFT COLUMN: Crisp White Sign Card --}}
        <section class="duo-sign-card" aria-label="Panduan isyarat {{ $sign->word }}">
            <div class="duo-sign-card__pills">
                <span class="duo-pill-sky-xs">{{ $category->name }}</span>
                @if($progress->mastered)
                    <span class="duo-pill-emerald">&#10003; Dikuasai</span>
                @endif
            </div>

            <div class="duo-sign-card__word-row">
                <h2 class="duo-sign-card__word">{{ $sign->word }}</h2>
                <p class="duo-sign-card__meaning">{{ $sign->meaning_en ?? $sign->word }}</p>
            </div>

            {{-- Dark-Navy Video / Image Showcase Frame --}}
            <div class="duo-sign-media">
                @if($hasVideo)
                    <video id="sign-demo-video" controls autoplay loop muted playsinline class="duo-sign-video">
                        <source src="{{ asset($sign->video) }}" type="{{ $videoMime }}">
                        Pelayar anda tidak menyokong video HTML5.
                    </video>
                @elseif($hasImage)
                    <img src="{{ asset($sign->image) }}" alt="{{ $sign->word }}" class="duo-sign-image">
                @else
                    <div class="duo-sign-fallback">
                        <span class="duo-sign-fallback__disc" aria-hidden="true">
                            <x-sc-category-icon :category="$category" :size="58" />
                        </span>
                        <p class="duo-sign-fallback__note">Video panduan belum tersedia</p>
                        <button
                            type="button"
                            class="duo-sign-fallback__btn"
                            onclick="speakWord('{{ addslashes($sign->word) }}', true)"
                        >
                            <i class="fa-solid fa-volume-high" aria-hidden="true"></i>
                            <span>Dengar Sebutan</span>
                        </button>
                    </div>
                @endif
            </div>

            @if($hasVideo)
                <div class="duo-sign-video-ctrls" role="group" aria-label="Kawalan video isyarat">
                    <button type="button" id="sign-replay-btn" class="duo-video-ctrl-btn">
                        <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                        <span>Ulang</span>
                    </button>
                    <button type="button" id="sign-slow-btn" class="duo-video-ctrl-btn" aria-pressed="false">
                        <i class="fa-solid fa-gauge" aria-hidden="true"></i>
                        <span>Perlahan 0.5x</span>
                    </button>
                </div>
            @endif

            {{-- "Cara isyarat" Bordered Hint Box (Figma 212:862) --}}
            <div class="duo-sign-hint-box">
                <h3 class="duo-sign-hint-box__title">Cara isyarat</h3>
                <p class="duo-sign-hint-box__lead">{{ $instructionSteps->first() }}</p>
            </div>

            {{-- Dynamic Mode Hint / Step Sequence Progress --}}
            @if($sign->label === 'J')
                <div class="duo-sign-dynamic-note">
                    <span>Panduan Gerakan J: Angkat kelengkeng tegak, lukis cangkuk &ldquo;J&rdquo; di udara lalu berhenti sekejap.</span>
                </div>
            @elseif(!$sign->is_static)
                <div id="dynamic-mirror-banner" class="duo-sign-dynamic-note">
                    <span id="dynamic-banner-text">Isyarat Dinamik: Tiru gerakan tangan <strong>{{ $sign->word }}</strong> mengikut video panduan lalu berhenti sekejap.</span>
                </div>
                <div id="step-progress-bar" class="sign-step-sequence" style="display: none;"></div>
            @endif
        </section>

        {{-- RIGHT COLUMN (FILL): Dark Navy #0f2942 Kamera AI Studio Box (Figma 212:862) --}}
        <section class="duo-camera-studio" aria-label="Kamera AI Langsung">
            <div class="duo-camera-studio__head">
                <div class="duo-camera-studio__title-wrap">
                    <span class="duo-camera-studio__dot" aria-hidden="true"></span>
                    <h2 class="duo-camera-studio__title">Kamera AI</h2>
                </div>

                <div class="duo-camera-studio__pills">
                    <button
                        type="button"
                        id="btn-toggle-face"
                        class="face-toggle-btn face-toggle-btn--dark active"
                        title="Aktifkan/Matikan Pengesan Wajah & Ekspresi BIM untuk ketepatan lebih tinggi"
                    >
                        <span class="duo-camera-pill-dot" aria-hidden="true"></span>
                        <span>AI Wajah</span>
                    </button>
                    <span id="ai-status-badge" class="duo-camera-status-pill">
                        Kamera Lancar
                    </span>
                </div>
            </div>

            {{-- Live Webcam & Canvas Stage with Sky-Blue Pixel Corner Brackets --}}
            <div class="camera-box duo-camera-viewfinder" id="camera-box">
                <video id="webcam" class="camera-video" autoplay muted playsinline style="display: none;"></video>
                <canvas id="output_canvas" class="camera-canvas"></canvas>

                <div class="sign-vf-corners" aria-hidden="true">
                    <span class="sign-vf-bracket sign-vf-bracket--tl"></span>
                    <span class="sign-vf-bracket sign-vf-bracket--tr"></span>
                    <span class="sign-vf-bracket sign-vf-bracket--bl"></span>
                    <span class="sign-vf-bracket sign-vf-bracket--br"></span>
                </div>

                <div class="sign-vf-hud-row">
                    <div id="face-hud-pill" class="face-hud-pill">
                        <span>Wajah: Memuat...</span>
                    </div>

                    <div id="match-top-pill" class="duo-camera-match-pill {{ $progress->mastered ? 'is-visible' : '' }}">
                        <span class="duo-camera-pill-dot" aria-hidden="true"></span>
                        <span>Isyarat dikesan tepat</span>
                    </div>

                    @if(!$sign->is_static)
                        <div id="dynamic-mode-pill" class="face-hud-pill sign-vf-dyn-pill">
                            <span>Dinamik: Memuat AI...</span>
                        </div>
                    @endif
                </div>

                <div id="camera-placeholder" class="duo-camera-placeholder">
                    <div class="duo-camera-placeholder__ring">
                        <x-sc-icon name="kamera-ai" :size="64" />
                    </div>
                    <p class="duo-camera-placeholder__target">{{ mb_strtoupper($sign->word) }}</p>
                    <p class="duo-camera-placeholder__hint">Tangan jelas dalam bingkai &middot; Privasi terjamin</p>

                    <div id="camera-error" class="sign-vf-error" style="display: none;"></div>

                    <button type="button" class="duo-btn-emerald duo-camera-start-btn" id="btn-start-camera">
                        <i class="fa-solid fa-video" aria-hidden="true"></i>
                        <span>Buka Kamera AI</span>
                    </button>
                </div>

                <div id="feedback-overlay" class="feedback-overlay" style="display: none; z-index: 3;">
                    <span id="feedback-text">Arahkan tangan anda ke kamera...</span>
                </div>
            </div>

            {{-- Inner Dark Box Telemetry Bar: Ketepatan Padanan (Figma 212:862) --}}
            <div class="duo-camera-telemetry">
                <div class="duo-camera-telemetry__row">
                    <span class="duo-camera-telemetry__label">Ketepatan Padanan</span>
                    <span id="confidence-pct" class="duo-camera-telemetry__pct">{{ $progress->mastered ? '96%' : '0%' }}</span>
                </div>
                <div class="duo-camera-telemetry__track">
                    <div id="confidence-bar" class="duo-camera-telemetry__fill" style="width: {{ $progress->mastered ? '96%' : '0%' }};"></div>
                </div>
            </div>

            {{-- Footer Meta & Secondary Camera Controls (Figma 212:862) --}}
            <div class="duo-camera-aux-row">
                <span class="duo-camera-watermark">SIGN CILIK &middot; KAMERA BIM</span>

                <div class="duo-camera-aux-right">
                    <button type="button" id="btn-stop-camera" class="duo-btn-danger-sm" style="display: none;">
                        <i class="fa-solid fa-stop" aria-hidden="true"></i>
                        <span>Tutup Kamera</span>
                    </button>

                    <button type="button" class="duo-camera-manual-btn" onclick="manualComplete()">
                        <span class="duo-camera-studio__dot duo-camera-studio__dot--xs" aria-hidden="true"></span>
                        <span>Tiada kamera? Tandakan selesai</span>
                    </button>
                </div>
            </div>
        </section>
    </div>

    {{-- 4. FULL-WIDTH DUOLINGO BOTTOM CONFIRMATION BAR (Figma 212:862) --}}
    <footer
        id="duo-session-footer"
        class="duo-session-footer {{ $progress->mastered ? 'is-success' : '' }}"
        aria-label="Maklum balas Kiko dan kawalan seterusnya"
    >
        <div class="duo-session-footer__inner">
            <div class="duo-session-footer__kiko">
                <button
                    type="button"
                    id="hub-kiko-btn"
                    onclick="window.Kiko?.say('{{ addslashes($initialCoachQuote) }}', 'coach', { autoSpeak: true, openBubble: false })"
                    class="duo-session-kiko-btn"
                    aria-label="Tekan Kiko untuk dengar panduan"
                    title="Tekan Kiko"
                >
                    <img
                        id="hub-kiko-sprite"
                        src="{{ asset('media/brand/mascot/kiko-pixel-coach.svg') }}"
                        alt="Kiko Pixel Mod Coach"
                        width="54"
                        height="50"
                        class="duo-session-kiko-img"
                    >
                </button>
                <div class="duo-session-footer__copy">
                    <p class="duo-session-footer__kicker">
                        {{ $progress->mastered ? 'Hebat! Isyarat dikuasai!' : 'Kiko · Jurulatih Kamera AI' }}
                    </p>
                    <p id="hub-kiko-quote" class="duo-session-footer__quote" aria-live="polite">
                        @if($progress->mastered)
                            <x-sc-icon name="xp-kilat" :size="16" class="duo-inline-xp" /> +10 XP diperoleh &middot; Tekan TERUSKAN untuk ke isyarat seterusnya!
                        @else
                            {{ $initialCoachQuote }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="duo-session-footer__actions">
                <button type="button" id="btn-retry-practice" class="duo-btn-white duo-session-retry-btn" onclick="window.resetPracticeSession?.()">
                    <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                    <span>Ulang</span>
                </button>

                @if($nextSign)
                    <a href="{{ route('learn.sign', [$category, $nextSign]) }}" class="duo-btn-emerald duo-session-next-btn">
                        <span>TERUSKAN &rarr;</span>
                    </a>
                @else
                    <a href="{{ route('learn.complete', $category) }}" class="duo-btn-emerald duo-session-next-btn">
                        <span>TERUSKAN &rarr;</span>
                    </a>
                @endif
            </div>
        </div>
    </footer>

    {{-- 5. CHILD-SAFE CAMERA PERMISSION MODAL (Figma 214:313 — 08 · Kebenaran Kamera AI) --}}
    <dialog id="camera-permission-modal" class="duo-cam-modal" aria-labelledby="cam-modal-title">
        <div class="duo-cam-modal__card">
            <button type="button" id="btn-close-cam-modal" class="duo-cam-modal__close" aria-label="Tutup tetingkap kebenaran kamera">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>

            <div class="duo-cam-modal__visual" aria-hidden="true">
                <img
                    src="{{ asset('media/brand/mascot/kiko-pixel-camera.svg') }}"
                    alt="Kiko Pixel Kamera"
                    width="72"
                    height="68"
                >
                <span class="duo-cam-modal__cam-tile">
                    <x-sc-icon name="kamera-ai" :size="44" />
                </span>
            </div>

            <h2 id="cam-modal-title" class="duo-cam-modal__title">Buka Kamera untuk Latihan</h2>
            <p class="duo-cam-modal__sub">
                Kiko lihat tangan kamu dan beri tanda betul terus di skrin.
            </p>

            <ul class="duo-cam-modal__list">
                <li>
                    <span class="duo-cam-modal__ic duo-cam-modal__ic--green" aria-hidden="true">
                        <i class="fa-solid fa-shield-halved"></i>
                    </span>
                    <div>
                        <strong>Selamat &amp; peribadi</strong>
                        <span>Video kamera tidak pernah dirakam.</span>
                    </div>
                </li>
                <li>
                    <span class="duo-cam-modal__ic duo-cam-modal__ic--sky" aria-hidden="true">
                        <i class="fa-solid fa-hand"></i>
                    </span>
                    <div>
                        <strong>Tunjuk tangan di tengah</strong>
                        <span>Kiko semak bentuk jari kamu dengan cepat.</span>
                    </div>
                </li>
                <li>
                    <span class="duo-cam-modal__ic duo-cam-modal__ic--amber" aria-hidden="true">
                        <i class="fa-solid fa-sliders"></i>
                    </span>
                    <div>
                        <strong>Boleh tutup bila-bila masa</strong>
                        <span>Guna mod tanpa kamera jika mahu.</span>
                    </div>
                </li>
            </ul>

            <button type="button" id="btn-confirm-camera" class="duo-btn-emerald duo-btn-block">
                <span>BENARKAN KAMERA</span>
            </button>
            <button type="button" id="btn-skip-camera" class="duo-cam-modal__skip">
                Guna Mod Tanpa Kamera
            </button>
        </div>
    </dialog>
</div>

{{-- JAVASCRIPT: MEDIAPIPE HANDS + TTS + ASYNC PROGRESS --}}
@push('scripts')
{{-- MediaPipe Tasks Vision CDN --}}
<script type="module">
    import {
        isHandOnlyLabel,
        normaliseLandmarks,
        extractFaceContext,
        extractPoseContext,
        selectHandsOrder,
        buildFeatureVector,
        buildMultimodalVector,
        drawFaceAnchors,
        drawHandSkeleton,
        drawPoseAnchors,
        getOverlayThemeColors,
        getEffectiveFaceRule,
        evaluateFaceSignBoost,
        isPinkyUpShape,
        isIndexPointingShape,
        KnnClassifier,
        PredictionSmoother,
        HandMotionTracker,
        MotionSegmenter,
        DynamicGestureEngine,
        StepSequenceClassifier
    } from "{{ asset('js/gesture-ai.js') }}";
    import {
        MEDIAPIPE_MODEL_URLS,
        getVisionRuntime,
        createLandmarkerWithFallback,
        acquireCameraStream,
        releaseCameraStream,
    } from "{{ asset('js/vision-runtime.js') }}";

    let handLandmarker = null;
    let faceLandmarker = null;
    let poseLandmarker = null;
    let initPromise = null;
    let faceInitPromise = null;
    let poseInitPromise = null;
    let modelLoadFailed = false;
    let runningMode = "VIDEO";
    let webcamRunning = false;
    let isStartingCamera = false;
    let activeStream = null;
    let enableFaceAi = true;
    let latestFaceLandmarks = null;
    let latestFaceBlendshapes = null;
    let latestFaceContext = null;
    let latestPoseLandmarks = null;
    let latestPoseContext = null;
    let lastPrimaryWrist = null;
    let faceFrameTick = 0;
    let auxFrameTick = 0;
    let lastHandTs = -1;
    let lastFaceTs = -1;
    let lastPoseTs = -1;

    const video = document.getElementById("webcam");
    const canvasElement = document.getElementById("output_canvas");
    const canvasCtx = canvasElement ? canvasElement.getContext("2d") : null;
    const placeholderEl = document.getElementById("camera-placeholder");
    const errorEl = document.getElementById("camera-error");
    const btnStart = document.getElementById("btn-start-camera");
    const btnStop = document.getElementById("btn-stop-camera");
    const btnToggleFace = document.getElementById("btn-toggle-face");
    const faceHudPill = document.getElementById("face-hud-pill");
    const dynamicModePill = document.getElementById("dynamic-mode-pill");
    const dynamicBannerText = document.getElementById("dynamic-banner-text");
    const stepProgressBar = document.getElementById("step-progress-bar");
    const feedbackOverlay = document.getElementById("feedback-overlay");
    const feedbackText = document.getElementById("feedback-text");
    const confidenceBar = document.getElementById("confidence-bar");
    const confidencePct = document.getElementById("confidence-pct");
    const badge = document.getElementById("ai-status-badge");
    const sessionFooter = document.getElementById("duo-session-footer");

    const targetSign = @json(strtoupper($sign->label));
    const signWord = @json($sign->word);
    const isStaticSign = {{ $sign->is_static ? 'true' : 'false' }};
    let isMastered = {{ $progress->mastered ? 'true' : 'false' }};
    let consecutiveMatches = 0;
    let lastDynFeedbackUntil = 0;
    let hasSucceeded = false;
    let hasShownHoldHint = false;

    const knn = new KnnClassifier(5);
    const smoother = new PredictionSmoother(5);
    const motionTracker = new HandMotionTracker(45);
    const segmenter = new MotionSegmenter();
    const dynamicEngine = new DynamicGestureEngine({ audience: "student" });
    const stepClassifier = new StepSequenceClassifier();
    let mlReady = false;
    let dynamicEvalModeLabel = "Menyemak mod AI...";

    function renderStepProgress(currentStep, stepNames) {
        if (!stepProgressBar) return;
        if (!stepNames || !stepNames.length) {
            stepProgressBar.style.display = "none";
            return;
        }
        stepProgressBar.style.display = "flex";
        const nodes = [];
        stepNames.forEach((name, idx) => {
            const pill = document.createElement("span");
            const done = idx < currentStep;
            const active = idx === currentStep;
            pill.style.cssText = `padding:0.25rem 0.65rem;border-radius:999px;font-size:0.78rem;font-weight:800;border:1.5px solid ${done ? "#15803d" : (active ? "#0369a1" : "#cbd5e1")};background:${done ? "#dcfce7" : (active ? "#e0f2fe" : "#f1f5f9")};color:${done ? "#14532d" : (active ? "#0369a1" : "#475569")};`;
            pill.textContent = `${idx + 1}. ${name}${done ? " ✓" : ""}`;
            nodes.push(pill);
            if (idx < stepNames.length - 1) {
                const arrow = document.createElement("span");
                arrow.style.cssText = "color:#94a3b8;font-weight:800;font-size:0.8rem;";
                arrow.textContent = "→";
                nodes.push(arrow);
            }
        });
        stepProgressBar.replaceChildren(...nodes);
    }

    function setDynamicBannerRich(prefixText, word, suffixText) {
        if (!dynamicBannerText) return;
        const nodes = [];
        if (prefixText) nodes.push(document.createTextNode(prefixText));
        if (word) {
            const strongEl = document.createElement("strong");
            strongEl.textContent = word;
            nodes.push(strongEl);
        }
        if (suffixText) nodes.push(document.createTextNode(suffixText));
        dynamicBannerText.replaceChildren(...nodes);
    }

    function refreshDynamicModeIndicators() {
        if (isStaticSign) return;
        const hasSteps = stepClassifier.hasTemplates(targetSign);
        const hasMotionTpl = dynamicEngine.templateLabels.map(l => String(l).trim().toUpperCase()).includes(targetSign);
        const effRule = getEffectiveFaceRule(targetSign);

        if (hasSteps) {
            const meta = stepClassifier.getStepMeta(targetSign);
            dynamicEvalModeLabel = `Urutan ${meta.totalSteps} Langkah`;
            setDynamicBannerRich("Mod Urutan Langkah: Ikuti setiap pose bagi isyarat ", signWord, ` mengikut turutan (${meta.stepNames.join(" → ")}).`);
            renderStepProgress(0, meta.stepNames);
        } else if (targetSign === "J" || targetSign === "Z") {
            renderStepProgress(0, null);
            dynamicEvalModeLabel = `Penjejak ${targetSign}`;
            setDynamicBannerRich("Isyarat Dinamik: Lukis bentuk ", targetSign, " di udara mengikut panduan lalu berhenti sekejap.");
        } else if (hasMotionTpl) {
            renderStepProgress(0, null);
            dynamicEvalModeLabel = "Mod Gerakan Aktif";
            setDynamicBannerRich("Isyarat Dinamik (Mod Gerakan): Tiru gerakan tangan ", signWord, " mengikut video panduan lalu berhenti sekejap.");
        } else if (effRule.hasConstraint) {
            renderStepProgress(0, null);
            dynamicEvalModeLabel = "Mod Peraturan Wajah";
            setDynamicBannerRich("Isyarat Dinamik (Zon/Ekspresi Wajah): Lakukan gerakan ", signWord, " dengan AI Wajah aktif lalu berhenti sekejap.");
        } else {
            renderStepProgress(0, null);
            dynamicEvalModeLabel = "Latihan Bebas";
            setDynamicBannerRich("Latihan Bebas: Tiru video panduan untuk isyarat ", signWord, ", kemudian tekan Selesai di bawah.");
        }

        if (dynamicModePill) {
            dynamicModePill.textContent = dynamicEvalModeLabel;
        }
        if (badge && !webcamRunning) {
            badge.innerText = "Kamera Lancar";
        }
    }

    function showCameraError(msg) {
        if (!errorEl) return;
        if (msg) {
            errorEl.textContent = msg;
            errorEl.style.display = "block";
        } else {
            errorEl.textContent = "";
            errorEl.style.display = "none";
        }
    }

    async function loadDataset() {
        try {
            const resp = await fetch("{{ route('ai.public_dataset') }}", { headers: { Accept: "application/json" } });
            if (resp.ok) {
                const data = await resp.json();
                knn.load(data.samples || []);
                if (data.sequences) {
                    dynamicEngine.setTemplates(data.sequences);
                }
                if (data.steps) {
                    stepClassifier.load(data.steps);
                }
                mlReady = knn.labels.includes(targetSign)
                    || dynamicEngine.templateLabels.map(l => String(l).trim().toUpperCase()).includes(targetSign)
                    || stepClassifier.hasTemplates(targetSign);
                if (!isStaticSign) {
                    refreshDynamicModeIndicators();
                } else if (mlReady && badge && !webcamRunning) {
                    badge.innerText = "Kamera Lancar";
                }
            }
        } catch (e) {
            console.warn("Gagal memuatkan dataset AI:", e);
        }
    }
    if (!isStaticSign) {
        refreshDynamicModeIndicators();
    }
    loadDataset();

    // Shared MediaPipe WASM Runtime + Hybrid Hand & Face Landmarkers
    async function initFaceMediaPipe() {
        if (faceLandmarker) return faceLandmarker;
        if (faceInitPromise) return faceInitPromise;

        faceInitPromise = (async () => {
            try {
                if (faceHudPill && webcamRunning && enableFaceAi) {
                    faceHudPill.style.display = "inline-flex";
                    faceHudPill.className = "face-hud-pill";
                    faceHudPill.innerText = "Wajah: Memuat AI...";
                }
                const { mod, fileset } = await getVisionRuntime();
                faceLandmarker = await createLandmarkerWithFallback(mod.FaceLandmarker, fileset, delegate => ({
                    baseOptions: {
                        modelAssetPath: MEDIAPIPE_MODEL_URLS.face,
                        delegate,
                    },
                    runningMode: runningMode,
                    numFaces: 1,
                    outputFaceBlendshapes: true,
                    minFaceDetectionConfidence: 0.5,
                    minTrackingConfidence: 0.5,
                }), {
                    onGpuFallback: (gpuErr) => console.warn("FaceLandmarker GPU gagal, guna CPU fallback:", gpuErr),
                });
                return faceLandmarker;
            } catch (err) {
                console.warn("Gagal memuatkan FaceLandmarker (mod tangan sahaja diteruskan):", err);
                if (faceHudPill) {
                    faceHudPill.innerText = "Wajah: Mod Tangan Sahaja";
                    faceHudPill.className = "face-hud-pill warn";
                }
                return null;
            } finally {
                faceInitPromise = null;
            }
        })();

        return faceInitPromise;
    }

    async function initPoseMediaPipe() {
        if (isStaticSign || poseLandmarker) return poseLandmarker;
        if (poseInitPromise) return poseInitPromise;

        poseInitPromise = (async () => {
            try {
                const { mod, fileset } = await getVisionRuntime();
                poseLandmarker = await createLandmarkerWithFallback(mod.PoseLandmarker, fileset, delegate => ({
                    baseOptions: {
                        modelAssetPath: MEDIAPIPE_MODEL_URLS.pose,
                        delegate,
                    },
                    runningMode: runningMode,
                    numPoses: 1,
                    minPoseDetectionConfidence: 0.45,
                    minPosePresenceConfidence: 0.45,
                    minTrackingConfidence: 0.45,
                }), {
                    onGpuFallback: (gpuErr) => console.warn("PoseLandmarker GPU gagal, guna CPU fallback:", gpuErr),
                });
                return poseLandmarker;
            } catch (err) {
                console.warn("Gagal memuatkan PoseLandmarker (fallback trajektori kamera):", err);
                return null;
            } finally {
                poseInitPromise = null;
            }
        })();

        return poseInitPromise;
    }

    async function initMediaPipe() {
        if (handLandmarker) return handLandmarker;
        if (initPromise) return initPromise;

        initPromise = (async () => {
            try {
                if (badge && !webcamRunning) badge.innerText = "Memuatkan AI...";
                const { mod, fileset } = await getVisionRuntime();
                handLandmarker = await createLandmarkerWithFallback(mod.HandLandmarker, fileset, delegate => ({
                    baseOptions: {
                        modelAssetPath: MEDIAPIPE_MODEL_URLS.hand,
                        delegate,
                    },
                    runningMode: runningMode,
                    numHands: isStaticSign ? 1 : 2,
                    minHandDetectionConfidence: 0.5,
                    minTrackingConfidence: 0.5,
                }), {
                    onGpuFallback: (gpuErr) => console.warn("GPU delegate gagal, guna CPU fallback:", gpuErr),
                });

                if (enableFaceAi && !faceLandmarker) {
                    initFaceMediaPipe();
                }
                if (!isStaticSign && !poseLandmarker) {
                    initPoseMediaPipe();
                }

                modelLoadFailed = false;
                if (badge) {
                    if (webcamRunning) {
                        badge.innerText = enableFaceAi
                            ? (isStaticSign ? "Mengimbas Tangan + Wajah" : "Mengimbas Gerakan & Wajah")
                            : (isStaticSign ? "Mengimbas Tangan" : "Mengimbas Gerakan Tangan");
                        badge.style.background = "#dcfce7";
                        badge.style.color = "#14532d";
                    } else {
                        badge.innerText = "Kamera Lancar";
                    }
                }
                return handLandmarker;
            } catch (e) {
                console.error("Gagal memuatkan MediaPipe:", e);
                modelLoadFailed = true;
                if (badge) {
                    badge.innerText = webcamRunning ? "Kamera Aktif (Mod Cermin)" : "AI Luar Talian";
                }
                return null;
            } finally {
                initPromise = null;
            }
        })();

        return initPromise;
    }

    // Start Webcam immediately on button click (do not block camera opening on CDN download)
    async function startCamera() {
        if (webcamRunning || isStartingCamera) return;
        showCameraError("");

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            const insecureMsg = "Pelayar menyekat akses kamera. Sila buka laman ini melalui http://localhost (atau https://) dan benarkan akses kamera.";
            showCameraError(insecureMsg);
            return;
        }

        isStartingCamera = true;
        if (btnStart) {
            btnStart.disabled = true;
            btnStart.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Membuka Kamera...';
        }

        try {
            const stream = await acquireCameraStream();

            activeStream = stream;
            video.style.display = "block";
            video.srcObject = stream;

            try {
                await video.play();
            } catch (playErr) {
                console.warn("Autoplay notice:", playErr);
            }

            if (video.readyState < 2) {
                await Promise.race([
                    new Promise(res => video.addEventListener("loadeddata", res, { once: true })),
                    new Promise(res => setTimeout(res, 1500)),
                ]);
            }

            canvasElement.width = video.videoWidth || 640;
            canvasElement.height = video.videoHeight || 480;
            if (placeholderEl) placeholderEl.style.display = "none";
            if (btnStop) btnStop.style.display = "inline-flex";
            if (faceHudPill) faceHudPill.style.display = enableFaceAi ? "inline-flex" : "none";
            if (feedbackOverlay) {
                feedbackOverlay.className = "feedback-overlay";
                feedbackOverlay.style.display = "block";
            }

            webcamRunning = true;

            if (!hasSucceeded) {
                window.Kiko?.say(
                    "Kamera dah aktif! Cuba tunjukkan isyarat \"" + signWord + "\" pada Kiko!",
                    "coach",
                    { duration: 4500 }
                );
            }

            segmenter.reset();
            motionTracker.reset();
            smoother.reset();
            lastPrimaryWrist = null;
            consecutiveMatches = 0;
            hasShownHoldHint = false;
            lastDynFeedbackUntil = 0;
            lastVideoTime = -1;

            if (handLandmarker) {
                if (enableFaceAi && !faceLandmarker) initFaceMediaPipe();
                if (!isStaticSign && !poseLandmarker) initPoseMediaPipe();
                if (badge) {
                    badge.innerText = enableFaceAi
                        ? (isStaticSign ? "Mengimbas Tangan + Wajah" : "Mengimbas Gerakan & Wajah")
                        : (isStaticSign ? "Mengimbas Tangan" : "Mengimbas Gerakan Tangan");
                    badge.style.background = "#dcfce7";
                    badge.style.color = "#14532d";
                }
                if (hasSucceeded) {
                    if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay feedback-success";
                    if (feedbackText) feedbackText.innerText = `Isyarat "${signWord}" sudah selesai!`;
                } else if (feedbackText) {
                    feedbackText.innerText = isStaticSign
                        ? "Arahkan tangan anda ke dalam kotak kamera..."
                        : `Sedia — Lakukan gerakan "${signWord}" lalu berhenti sekejap...`;
                }
            } else {
                if (badge) {
                    badge.innerText = isStaticSign ? "Memuatkan AI..." : "Memuatkan AI Dinamik...";
                    badge.style.background = "#fef9c3";
                    badge.style.color = "#92400e";
                }
                if (feedbackText) feedbackText.innerText = "Kamera aktif! Memuatkan pengesan AI...";
                initMediaPipe();
            }

            window.requestAnimationFrame(predictWebcam);
        } catch (err) {
            console.error("Kamera tidak dapat diakses:", err);
            activeStream?.getTracks().forEach(t => t.stop());
            activeStream = null;
            video.srcObject = null;
            video.style.display = "none";

            const msg = err.name === "NotAllowedError" || err.name === "PermissionDeniedError"
                ? "Akses kamera ditolak. Sila klik ikon kunci/kamera di bar alamat pelayar dan pilih 'Allow' (Benarkan)."
                : err.name === "NotFoundError" || err.name === "DevicesNotFoundError"
                ? "Tiada kamera dijumpai pada peranti ini."
                : err.name === "NotReadableError" || err.name === "TrackStartError"
                ? "Kamera sedang digunakan oleh aplikasi atau tab lain. Sila tutup aplikasi tersebut dan cuba lagi."
                : "Gagal membuka kamera: " + (err.message || err.name);
            showCameraError(msg);
        } finally {
            isStartingCamera = false;
            if (btnStart) {
                btnStart.disabled = false;
                btnStart.innerHTML = '<i class="fa-solid fa-video"></i> <span>Buka Kamera AI</span>';
            }
        }
    }

    // Stop Webcam
    function stopCamera() {
        webcamRunning = false;
        latestFaceLandmarks = null;
        latestFaceBlendshapes = null;
        latestFaceContext = null;
        latestPoseLandmarks = null;
        latestPoseContext = null;
        lastPrimaryWrist = null;
        segmenter.reset();
        motionTracker.reset();
        lastDynFeedbackUntil = 0;
        releaseCameraStream(activeStream, video, { hideVideo: true });
        activeStream = null;
        if (canvasCtx && canvasElement) {
            canvasCtx.clearRect(0, 0, canvasElement.width, canvasElement.height);
        }
        if (placeholderEl) placeholderEl.style.display = "flex";
        if (btnStop) btnStop.style.display = "none";
        if (faceHudPill) faceHudPill.style.display = "none";
        if (feedbackOverlay) feedbackOverlay.style.display = "none";
        if (confidencePct) confidencePct.innerText = "0%";
        if (confidenceBar) confidenceBar.style.width = "0%";
        if (badge) {
            badge.innerText = "Kamera Ditutup";
            badge.style.background = "#1e3a5f";
            badge.style.color = "#e0f2fe";
        }
    }

    if (btnToggleFace) {
        btnToggleFace.addEventListener("click", () => {
            enableFaceAi = !enableFaceAi;
            btnToggleFace.classList.toggle("active", enableFaceAi);
            if (enableFaceAi) {
                if (webcamRunning && !faceLandmarker) initFaceMediaPipe();
                if (faceHudPill && webcamRunning) faceHudPill.style.display = "inline-flex";
                if (badge && webcamRunning && handLandmarker) {
                    badge.innerText = isStaticSign ? "Mengimbas Tangan + Wajah" : "Dinamik: 2 Tangan + Bahu + Wajah";
                }
            } else {
                latestFaceLandmarks = null;
                latestFaceBlendshapes = null;
                latestFaceContext = null;
                if (faceHudPill) faceHudPill.style.display = "none";
                if (badge && webcamRunning && handLandmarker) {
                    badge.innerText = isStaticSign ? "Mengimbas Tangan" : "Dinamik: 2 Tangan + Bahu";
                }
            }
        });
    }

    const camModal = document.getElementById("camera-permission-modal");
    const btnConfirmCam = document.getElementById("btn-confirm-camera");
    const btnCloseCamModal = document.getElementById("btn-close-cam-modal");
    const btnSkipCam = document.getElementById("btn-skip-camera");
    const matchTopPill = document.getElementById("match-top-pill");

    function requestCameraWithGuide() {
        if (camModal && typeof camModal.showModal === "function" && !sessionStorage.getItem("sc_cam_consent")) {
            camModal.showModal();
            return;
        }
        startCamera();
    }

    if (btnConfirmCam) {
        btnConfirmCam.addEventListener("click", () => {
            sessionStorage.setItem("sc_cam_consent", "1");
            if (camModal?.open) camModal.close();
            startCamera();
        });
    }
    if (btnCloseCamModal) {
        btnCloseCamModal.addEventListener("click", () => {
            if (camModal?.open) camModal.close();
        });
    }
    if (btnSkipCam) {
        btnSkipCam.addEventListener("click", () => {
            if (camModal?.open) camModal.close();
            window.manualComplete?.();
        });
    }

    window.startCamera = startCamera;
    window.stopCamera = stopCamera;
    if (btnStart) btnStart.addEventListener("click", requestCameraWithGuide);
    if (btnStop) btnStop.addEventListener("click", stopCamera);
    window.addEventListener("pagehide", stopCamera);
    window.addEventListener("beforeunload", stopCamera);

    // Prediction Loop (Hand every frame + Face interleaved every 2nd frame)
    let lastVideoTime = -1;
    function predictWebcam() {
        if (!webcamRunning) return;

        if (!handLandmarker) {
            if (modelLoadFailed && feedbackText) {
                feedbackText.innerText = "Kamera aktif (Mod Cermin). Tiru isyarat di sebelah dan tekan selesai di bawah.";
            }
            window.requestAnimationFrame(predictWebcam);
            return;
        }

        if (video.readyState >= 2 && video.videoWidth > 0 && lastVideoTime !== video.currentTime) {
            lastVideoTime = video.currentTime;
            if (canvasElement.width !== video.videoWidth || canvasElement.height !== video.videoHeight) {
                canvasElement.width = video.videoWidth;
                canvasElement.height = video.videoHeight;
            }

            let results = null;
            const nowMs = performance.now();
            try {
                const handTs = Math.max(nowMs, lastHandTs + 1);
                lastHandTs = handTs;
                results = handLandmarker.detectForVideo(video, handTs);
            } catch (detectErr) {
                console.warn("Ralat imbasan frame:", detectErr);
            }

            if (!isStaticSign) {
                const tick = ++auxFrameTick;
                if ((tick % 2) === 0 && poseLandmarker) {
                    try {
                        const poseTs = Math.max(performance.now(), lastPoseTs + 1);
                        lastPoseTs = poseTs;
                        const poseRes = poseLandmarker.detectForVideo(video, poseTs);
                        latestPoseLandmarks = poseRes?.landmarks?.[0] || null;
                    } catch (poseErr) {
                        console.warn("Ralat imbasan bahu:", poseErr);
                    }
                } else if (enableFaceAi && faceLandmarker) {
                    try {
                        const faceTs = Math.max(performance.now(), lastFaceTs + 1);
                        lastFaceTs = faceTs;
                        const faceRes = faceLandmarker.detectForVideo(video, faceTs);
                        latestFaceLandmarks = faceRes?.faceLandmarks?.[0] || null;
                        latestFaceBlendshapes = faceRes?.faceBlendshapes?.[0]?.categories || null;
                    } catch (faceErr) {
                        console.warn("Ralat imbasan wajah:", faceErr);
                    }
                }
            } else if (enableFaceAi && faceLandmarker && (++faceFrameTick % 2) === 0) {
                try {
                    const faceTs = Math.max(performance.now(), lastFaceTs + 1);
                    lastFaceTs = faceTs;
                    const faceRes = faceLandmarker.detectForVideo(video, faceTs);
                    latestFaceLandmarks = faceRes?.faceLandmarks?.[0] || null;
                    latestFaceBlendshapes = faceRes?.faceBlendshapes?.[0]?.categories || null;
                } catch (faceErr) {
                    console.warn("Ralat imbasan wajah:", faceErr);
                }
            }

            const handsLm = (results && results.landmarks && results.landmarks.length > 0)
                ? results.landmarks
                : [];
            const { primary: landmarks } = selectHandsOrder(handsLm, results?.handednesses || null, "Right", lastPrimaryWrist);
            const prevWristForVec = lastPrimaryWrist;
            lastPrimaryWrist = landmarks?.[0] ? { x: landmarks[0].x, y: landmarks[0].y } : null;

            latestPoseContext = (!isStaticSign && latestPoseLandmarks)
                ? extractPoseContext(latestPoseLandmarks)
                : null;
            latestFaceContext = enableFaceAi
                ? extractFaceContext(landmarks, latestFaceLandmarks, latestFaceBlendshapes)
                : null;

            if (faceHudPill) {
                if (!enableFaceAi) {
                    faceHudPill.style.display = "none";
                } else {
                    faceHudPill.style.display = "inline-flex";
                    if (!faceLandmarker) {
                        faceHudPill.innerText = "Wajah: Memuat AI...";
                        faceHudPill.className = "face-hud-pill";
                    } else if (latestFaceContext?.hasFace) {
                        const zoneTag = (latestFaceContext.zone && latestFaceContext.zone !== "bebas")
                            ? ` • Zon ${latestFaceContext.zoneLabel}`
                            : "";
                        faceHudPill.innerText = `Wajah: ${latestFaceContext.expressionLabel}${zoneTag}`;
                        faceHudPill.className = "face-hud-pill ok";
                    } else {
                        faceHudPill.innerText = "Wajah: Tidak Kelihatan";
                        faceHudPill.className = "face-hud-pill warn";
                    }
                }
            }

            canvasCtx.save();
            canvasCtx.clearRect(0, 0, canvasElement.width, canvasElement.height);

            if (!isStaticSign && latestPoseContext?.hasPose) {
                drawPoseAnchors(canvasCtx, latestPoseLandmarks, canvasElement.width, canvasElement.height, latestPoseContext);
            }

            if (enableFaceAi && latestFaceLandmarks && latestFaceContext?.hasFace) {
                drawFaceAnchors(canvasCtx, latestFaceLandmarks, canvasElement.width, canvasElement.height, latestFaceContext);
            }

            if (handsLm.length > 0) {
                handsLm.forEach((h, hIdx) => drawHand(canvasCtx, h, canvasElement.width, canvasElement.height, hIdx));
            }

            if (hasSucceeded) {
                // Keep camera preview & skeleton responsive, but stop re-evaluating or re-prompting Kiko once succeeded.
            } else if (!isStaticSign) {
                // DEDICATED DYNAMIC CLIP PIPELINE (Auto Mula–Gerak–Tamat, 146-dim 2-hand + Pose + Face)
                if (landmarks) {
                    motionTracker.push(landmarks);
                    if (segmenter.state === "CAPTURING" || !motionTracker.isStill(0.03)) {
                        const trailJoint = targetSign === 'J' ? 'pinky' : (targetSign === 'Z' ? 'index' : 'palm');
                        const trail = motionTracker.getTrail(trailJoint);
                        if (trail.length > 1) {
                            const theme = getOverlayThemeColors();
                            canvasCtx.save();
                            canvasCtx.beginPath();
                            canvasCtx.strokeStyle = segmenter.state === "CAPTURING" ? theme.blueLight : theme.yellow;
                            canvasCtx.lineWidth = 6;
                            canvasCtx.lineCap = "round";
                            canvasCtx.lineJoin = "round";
                            canvasCtx.shadowColor = segmenter.state === "CAPTURING" ? theme.blueDark : theme.yellowDark;
                            canvasCtx.shadowBlur = 14;
                            trail.forEach((pt, i) => {
                                const tx = pt.x * canvasElement.width;
                                const ty = pt.y * canvasElement.height;
                                if (i === 0) canvasCtx.moveTo(tx, ty);
                                else canvasCtx.lineTo(tx, ty);
                            });
                            canvasCtx.stroke();
                            canvasCtx.restore();
                        }
                    }
                }

                const frameVec146 = landmarks
                    ? buildMultimodalVector(
                        handsLm,
                        results?.handednesses || null,
                        enableFaceAi ? latestFaceContext : null,
                        latestPoseContext,
                        prevWristForVec
                    )
                    : null;

                // Auto-activate Step-by-Step mode when this dynamic sign has recorded `steps`
                if (stepClassifier.hasTemplates(targetSign)) {
                    const stepRes = stepClassifier.update(frameVec146, {
                        targetLabel: targetSign,
                        mode: "target-locked",
                        nowMs,
                    });
                    renderStepProgress(stepRes.currentStep, stepRes.stepNames);

                    if (stepRes.completed) {
                        const pctVal = Math.max(60, Math.min(100, Math.round(stepRes.confidence || 85)));
                        lastDynFeedbackUntil = nowMs + 2400;
                        if (dynamicModePill) dynamicModePill.innerText = `Lengkap! (${pctVal}%)`;
                        if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay feedback-success";
                        if (feedbackText) feedbackText.innerText = `Hebat! Semua ${stepRes.totalSteps} langkah "${signWord}" tepat!`;
                        if (confidencePct) confidencePct.innerText = pctVal + "%";
                        if (confidenceBar) confidenceBar.style.width = pctVal + "%";
                        onGestureSuccess(pctVal);
                    } else if (nowMs >= lastDynFeedbackUntil) {
                        const nextName = stepRes.stepNames[stepRes.currentStep] || `Langkah ${stepRes.currentStep + 1}`;
                        const progPct = stepRes.totalSteps > 0
                            ? Math.round(((stepRes.currentStep + (stepRes.confidence / 100) * 0.6) / stepRes.totalSteps) * 100)
                            : 0;
                        if (dynamicModePill) dynamicModePill.innerText = `Langkah ${stepRes.currentStep + 1}/${stepRes.totalSteps}`;
                        if (feedbackOverlay) feedbackOverlay.className = stepRes.status === "step_advanced" ? "feedback-overlay feedback-success" : "feedback-overlay";
                        if (feedbackText) {
                            feedbackText.innerText = stepRes.status === "step_advanced"
                                ? `Bagus! Sekarang buat "${nextName}"...`
                                : (stepRes.status === "timeout_reset"
                                    ? `Masa tamat — cuba semula dari "${stepRes.stepNames[0] || "Langkah 1"}"`
                                    : (landmarks ? `Buat "${nextName}" (${stepRes.currentStep + 1}/${stepRes.totalSteps})...` : "Arahkan tangan & bahu anda ke dalam kotak kamera..."));
                        }
                        if (confidencePct) confidencePct.innerText = Math.min(99, progPct) + "%";
                        if (confidenceBar) confidenceBar.style.width = Math.min(99, progPct) + "%";
                    }
                } else {
                const segRes = segmenter.pushFrame({
                    frameVec: frameVec146,
                    handsLm,
                    primaryHand: landmarks,
                    faceContext: enableFaceAi ? latestFaceContext : null,
                    timestampMs: nowMs,
                });

                if (segRes.event === "started") {
                    lastDynFeedbackUntil = 0;
                    if (dynamicModePill) dynamicModePill.innerText = "Merakam Gerakan...";
                    if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay";
                    if (feedbackText) feedbackText.innerText = `Mengesan gerakan... Buat isyarat "${signWord}" lalu berhenti sekejap.`;
                    if (confidencePct) confidencePct.innerText = "35%";
                    if (confidenceBar) confidenceBar.style.width = "35%";
                } else if (segRes.state === "CAPTURING") {
                    if (dynamicModePill) dynamicModePill.innerText = "Merakam Gerakan...";
                    const liveProg = Math.min(72, 35 + Math.round((segRes.durationMs || 0) / 45));
                    if (confidencePct) confidencePct.innerText = liveProg + "%";
                    if (confidenceBar) confidenceBar.style.width = liveProg + "%";
                } else if (segRes.event === "too_short") {
                    lastDynFeedbackUntil = nowMs + 1800;
                    if (dynamicModePill) dynamicModePill.innerText = dynamicEvalModeLabel;
                    if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay";
                    if (feedbackText) feedbackText.innerText = "Gerakkan tangan lebih perlahan dan jelas.";
                    if (confidencePct) confidencePct.innerText = "20%";
                    if (confidenceBar) confidenceBar.style.width = "20%";
                } else if (segRes.event === "completed") {
                    const evalRes = dynamicEngine.evaluateClip({
                        mode: "target-locked",
                        targetLabel: targetSign,
                        clipFrames: segRes.clip,
                        handsHistory: segRes.handsHistory,
                        faceHistory: segRes.faceHistory,
                        faceAiEnabled: enableFaceAi,
                    });
                    const pctVal = Math.max(0, Math.min(100, Math.round(evalRes.confidence || 0)));
                    lastDynFeedbackUntil = nowMs + 2400;

                    if (confidencePct) confidencePct.innerText = evalRes.status === "mirror" ? "Cermin" : (pctVal + "%");
                    if (confidenceBar) confidenceBar.style.width = pctVal + "%";

                    if (evalRes.matched) {
                        if (dynamicModePill) dynamicModePill.innerText = `Tepat! (${pctVal}%)`;
                        if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay feedback-success";
                        if (feedbackText) feedbackText.innerText = evalRes.hint;
                        onGestureSuccess(Math.max(60, pctVal || 85));
                    } else {
                        if (dynamicModePill) dynamicModePill.innerText = dynamicEvalModeLabel;
                        if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay";
                        if (feedbackText) feedbackText.innerText = evalRes.hint;
                    }
                } else if (nowMs >= lastDynFeedbackUntil) {
                    if (dynamicModePill) dynamicModePill.innerText = dynamicEvalModeLabel;
                    if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay";
                    if (landmarks) {
                        if (feedbackText) {
                            feedbackText.innerText = `Sedia — Tiru gerakan "${signWord}" lalu berhenti sekejap.`;
                        }
                    } else {
                        if (feedbackText) feedbackText.innerText = "Arahkan tangan & bahu anda ke dalam kotak kamera...";
                        if (confidencePct) confidencePct.innerText = "0%";
                        if (confidenceBar) confidenceBar.style.width = "0%";
                    }
                }
                }
            } else if (landmarks) {
                const featVec = buildFeatureVector(landmarks, enableFaceAi ? latestFaceContext : null);
                motionTracker.push(landmarks);

                // Evaluate static BIM gesture (Hand + Face Hybrid)
                const evalResult = evaluateGesture(landmarks, targetSign);
                const displayConf = Math.max(0, Math.min(100, Math.round(evalResult.confidence || 0)));
                if (confidencePct) confidencePct.innerText = displayConf + "%";
                if (confidenceBar) confidenceBar.style.width = displayConf + "%";

                const targetFramesRequired = 5;

                if (evalResult.matched) {
                    consecutiveMatches++;
                    if (consecutiveMatches === 2 && !hasShownHoldHint) {
                        hasShownHoldHint = true;
                        window.Kiko?.say(
                            "Wah, betul tu! Tahan tangan awak sekejap lagi!",
                            "happy",
                            { openBubble: false, duration: 2500 }
                        );
                    }
                    if (feedbackText) {
                        const praisePrefix = evalResult.faceHintOk ? `${evalResult.faceHintOk} ` : "Bagus! ";
                        feedbackText.innerText = `${praisePrefix}Tahan (${consecutiveMatches}/${targetFramesRequired})...`;
                    }
                    if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay feedback-success";

                    if (consecutiveMatches >= targetFramesRequired) {
                        if (feedbackText) feedbackText.innerText = `Tahniah! Isyarat "${signWord}" tepat!`;
                        onGestureSuccess(displayConf);
                        consecutiveMatches = 0;
                    }
                } else {
                    consecutiveMatches = Math.max(0, consecutiveMatches - 1);
                    if (consecutiveMatches === 0) hasShownHoldHint = false;
                    if (feedbackText) feedbackText.innerText = evalResult.hint || "Arahkan jari mengikut panduan...";
                    if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay";
                }
            } else {
                consecutiveMatches = 0;
                hasShownHoldHint = false;
                if (feedbackText) feedbackText.innerText = "Arahkan tangan anda ke dalam kotak kamera...";
                if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay";
                if (confidencePct) confidencePct.innerText = "0%";
                if (confidenceBar) confidenceBar.style.width = "0%";
            }
            canvasCtx.restore();
        }

        window.requestAnimationFrame(predictWebcam);
    }

    // Draw skeleton joints on canvas (delegated to shared gesture-ai.js helper)
    function drawHand(ctx, landmarks, w, h, handIdx = 0) {
        drawHandSkeleton(ctx, landmarks, w, h, handIdx);
    }

    // ML + Mod Gerakan + Face Context + Heuristic Hybrid Classifier for BIM Signs
    function evaluateGesture(lm, target) {
        const isExtended = (tip, pip) => lm[tip].y < lm[pip].y;

        const indexUp = isExtended(8, 6);
        const middleUp = isExtended(12, 10);
        const ringUp = isExtended(16, 14);
        const pinkyUp = isExtended(20, 18);
        const thumbOut = Math.abs(lm[4].x - lm[2].x) > 0.05;

        const activeFaceCtx = enableFaceAi ? latestFaceContext : null;
        const faceBoost = (!isHandOnlyLabel(target) && activeFaceCtx?.hasFace)
            ? evaluateFaceSignBoost(target, activeFaceCtx)
            : null;

        if (motionTracker && !motionTracker.isStill(0.085)) {
            return {
                matched: false,
                confidence: 40,
                hint: "Mod Statik: Tahan tangan anda pegun (jangan gerakkan tangan)..."
            };
        }

        if (target === 'I') {
            const isPinky = isPinkyUpShape(lm);
            if (isPinky) {
                const jCheck = motionTracker ? motionTracker.detectJMotion() : { matched: false };
                if (jCheck && jCheck.matched) {
                    return {
                        matched: false,
                        confidence: 60,
                        hint: "Ini gerakan J (cangkuk). Untuk isyarat I, tahan tangan pegun tanpa melukis cangkuk."
                    };
                }
                return {
                    matched: true,
                    confidence: 96,
                    hint: "Bagus! Tahan isyarat I pegun..."
                };
            }
            return {
                matched: false,
                confidence: 30,
                hint: "Tegakkan hanya jari kelengkeng ke atas untuk isyarat I."
            };
        }

        // Static KNN Classifier (Multimodal 78-feature fusion when face context is trained)
        if (knn.size > 0 && knn.labels.includes(target)) {
            const queryVec = buildFeatureVector(lm, activeFaceCtx);
            const pred = knn.predict(queryVec, null, activeFaceCtx);
            if (faceBoost?.strictBlocked) {
                return {
                    matched: false,
                    confidence: Math.max(30, Math.min(55, pred.confidence)),
                    hint: faceBoost.hintNeed || ("Arahkan tangan ke kawasan wajah yang betul bagi " + signWord + "...")
                };
            }
            if (pred.label === target && pred.confidence >= 50) {
                return {
                    matched: true,
                    confidence: pred.confidence,
                    faceHintOk: faceBoost?.hintOk || null,
                    hint: faceBoost?.hintOk || ("Bagus! Kamera Statik mengesahkan isyarat " + signWord + " (" + pred.confidence + "%). Tahan...")
                };
            }
            return {
                matched: false,
                confidence: Math.max(25, pred.label === target ? pred.confidence : 35),
                hint: faceBoost?.hintNeed || ("Samakan bentuk jari dan tahan pegun mengikut panduan '" + signWord + "'...")
            };
        }

        // Heuristic geometry classifier fallback for static signs
        let matched = false;
        let confidence = 40;
        let hint = "Tiru kedudukan jari mengikut panduan...";

        switch(target) {
            case 'A':
            case '1':
                if (!indexUp && !middleUp && !ringUp && !pinkyUp && thumbOut) {
                    matched = true;
                    confidence = 92;
                } else {
                    hint = "Genggam jari, letakkan ibu jari di sisi jari telunjuk.";
                }
                break;
            case 'B':
                if (indexUp && middleUp && ringUp && pinkyUp) {
                    matched = true;
                    confidence = 90;
                } else {
                    hint = "Tegakkan 4 jari rapat ke atas.";
                }
                break;
            case 'C':
                const cDist = Math.hypot(lm[4].x - lm[8].x, lm[4].y - lm[8].y);
                if (cDist > 0.1 && cDist < 0.25) {
                    matched = true;
                    confidence = 88;
                } else {
                    hint = "Lengkungkan jari menyerupai huruf C.";
                }
                break;
            case 'D':
                if (indexUp && !middleUp && !ringUp && !pinkyUp) {
                    matched = true;
                    confidence = 94;
                } else {
                    hint = "Tegakkan hanya jari telunjuk ke atas.";
                }
                break;
            case 'L':
                if (indexUp && thumbOut && !middleUp && !ringUp && !pinkyUp) {
                    matched = true;
                    confidence = 93;
                } else {
                    hint = "Bentuk huruf L dengan ibu jari dan jari telunjuk.";
                }
                break;
            case 'V':
            case '2':
                if (indexUp && middleUp && !ringUp && !pinkyUp) {
                    matched = true;
                    confidence = 94;
                } else {
                    hint = "Buka jari telunjuk dan jari hantu membentuk V.";
                }
                break;
            case 'W':
            case '3':
                if (indexUp && middleUp && ringUp && !pinkyUp) {
                    matched = true;
                    confidence = 92;
                } else {
                    hint = "Tegakkan 3 jari tengah ke atas.";
                }
                break;
            case 'Y':
                if (thumbOut && pinkyUp && !indexUp && !middleUp && !ringUp) {
                    matched = true;
                    confidence = 95;
                } else {
                    hint = "Buka ibu jari dan kelengkeng keluar.";
                }
                break;
            case '5':
            case 'LIMA':
                if (indexUp && middleUp && ringUp && pinkyUp && thumbOut) {
                    matched = true;
                    confidence = 95;
                } else {
                    hint = "Buka kesemua 5 jari tangan.";
                }
                break;
            default:
                if (lm && lm.length === 21) {
                    matched = true;
                    confidence = 85;
                }
        }

        let faceHintOk = null;
        if (faceBoost) {
            if (faceBoost.strictBlocked) {
                matched = false;
                confidence = 45;
                hint = faceBoost.hintNeed || hint;
            } else {
                confidence = Math.min(98, Math.max(25, confidence + faceBoost.bonus));
                if (matched && faceBoost.hintOk) {
                    faceHintOk = faceBoost.hintOk;
                    hint = faceBoost.hintOk;
                } else if (!matched && faceBoost.hintNeed) {
                    hint = faceBoost.hintNeed;
                }
            }
        }

        return { matched, confidence, hint, faceHintOk };
    }

    // Trigger Success Event (once per sign session so Kiko does not spam)
    let isSaving = false;
    async function onGestureSuccess(conf) {
        if (hasSucceeded || isSaving) return;
        hasSucceeded = true;
        isSaving = true;
        consecutiveMatches = 0;

        if (sessionFooter) {
            sessionFooter.classList.add("is-success");
        }
        if (matchTopPill) {
            matchTopPill.classList.add("is-visible");
        }

        if (feedbackOverlay && webcamRunning) {
            feedbackOverlay.className = "feedback-overlay feedback-success";
            feedbackOverlay.style.display = "block";
        }

        window.SignCilikAudio?.playSfx?.("correct");
        speakWord("Tahniah! Isyarat anda betul!");

        // AJAX POST to save progress
        try {
            const resp = await fetch("{{ route('learn.progress.record', $sign) }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    "Accept": "application/json"
                },
                body: JSON.stringify({ confidence: conf, mastered: true })
            });
            const data = await resp.json();
            if (data.success) {
                isMastered = true;
                const starNav = document.getElementById("nav-star-count");
                if (starNav) starNav.innerText = data.total_stars;

                if (data.stars_awarded > 0) {
                    window.Kiko?.celebrate(
                        "YEAY!! Tahniah! Awak berjaya menguasai isyarat \"" + signWord + "\"!",
                        { stars: data.stars_awarded }
                    );
                } else {
                    window.Kiko?.celebrate(
                        "Hebat sekali! Isyarat \"" + signWord + "\" awak sangat tepat dan kemas!"
                    );
                }
            }
        } catch (e) {
            console.error("Gagal menyimpan kemajuan:", e);
        } finally {
            isSaving = false;
        }
    }

    window.manualComplete = function() {
        if (hasSucceeded) return;
        if (webcamRunning && feedbackText) {
            feedbackText.innerText = `Tahniah! Isyarat "${signWord}" selesai!`;
        }
        onGestureSuccess(90);
    };

    window.resetPracticeSession = function() {
        hasSucceeded = false;
        isSaving = false;
        consecutiveMatches = 0;
        hasShownHoldHint = false;
        if (sessionFooter) {
            sessionFooter.classList.remove("is-success");
        }
        if (confidenceBar) confidenceBar.style.width = "0%";
        if (confidencePct) confidencePct.innerText = "0%";
        if (feedbackOverlay) {
            feedbackOverlay.className = "feedback-overlay";
            if (feedbackText) feedbackText.innerText = "Sedia untuk cuba semula! Tunjukkan isyarat " + signWord + ".";
        }
        const demoVideo = document.getElementById("sign-demo-video");
        if (demoVideo && typeof demoVideo.play === "function") {
            demoVideo.currentTime = 0;
            demoVideo.play().catch(() => {});
        }
        window.Kiko?.say("Jom cuba semula isyarat \"" + signWord + "\"! Kiko bersedia menyemak tangan awak.", "coach", { autoSpeak: false, openBubble: false });
    };
</script>

<script>
    // Sign demo video slow-motion (0.5x) & replay controls for Deaf/HoH learners
    (function () {
        const demoVideo = document.getElementById('sign-demo-video');
        const btnReplay = document.getElementById('sign-replay-btn');
        const btnSlow = document.getElementById('sign-slow-btn');
        let slowActive = false;

        if (demoVideo && btnReplay) {
            btnReplay.addEventListener('click', () => {
                demoVideo.currentTime = 0;
                demoVideo.playbackRate = slowActive ? 0.5 : 1;
                demoVideo.play().catch(() => {});
            });
        }
        if (demoVideo && btnSlow) {
            btnSlow.addEventListener('click', () => {
                slowActive = !slowActive;
                demoVideo.playbackRate = slowActive ? 0.5 : 1;
                btnSlow.setAttribute('aria-pressed', slowActive ? 'true' : 'false');
                btnSlow.classList.toggle('is-active', slowActive);
            });
        }
    })();

    // Text-to-Speech (delegated to shared window.SignCilikAudio.speak)
    function speakWord(text, manual = false) {
        window.SignCilikAudio?.speak(text, { manual });
    }
</script>
@endpush
@endsection
