@extends('layouts.app', ['title' => 'Belajar: '.$sign->word.' - Sign Cilik'])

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
        border-radius: 8px;
        background: rgba(14, 34, 56, 0.88);
        border: 2px solid rgba(88, 202, 243, 0.45);
        color: #fff;
        font-weight: 700;
        text-align: center;
        backdrop-filter: blur(8px);
        transition: background-color 180ms var(--ease-out), transform 180ms var(--ease-out);
    }
    .feedback-success {
        background: rgba(4, 120, 87, 0.94) !important;
        border-color: #74e8a6 !important;
        transform: scale(1.01);
    }
    .face-hud-pill {
        padding: 0.32rem 0.65rem;
        border-radius: 6px;
        border: 2px solid rgba(88, 202, 243, 0.35);
        font-family: var(--font-pixel);
        font-size: 0.92rem;
        font-weight: 500;
        letter-spacing: 0.03em;
        color: #fff;
        background: rgba(15, 34, 56, 0.88);
        backdrop-filter: blur(6px);
        display: none;
        align-items: center;
        gap: 0.35rem;
        pointer-events: none;
    }
    .face-hud-pill.ok {
        background: rgba(4, 120, 87, 0.92);
        border-color: #74e8a6;
    }
    .face-hud-pill.warn {
        background: rgba(180, 83, 9, 0.92);
        border-color: #fde047;
    }
</style>
@endpush

@section('content')
@php
    $hasVideo = $sign->video && file_exists(public_path($sign->video));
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
            'Ulang sekali lagi di depan Kamera AI sehingga bar bertukar hijau untuk kumpul bintang.'
        );
    } elseif ($instructionSteps->count() === 2) {
        $instructionSteps->push('Ulang sekali lagi di depan Kamera AI sehingga bar bertukar hijau.');
    }

    $studentName = $student->name ?? 'Kawan';
    $initialCoachQuote = $progress->mastered
        ? "Bagus {$studentName}, awak sudah kuasai isyarat {$sign->word}. Tekan butang kuning untuk terus ke isyarat seterusnya!"
        : "Jom tunjukkan isyarat {$sign->word} di depan Kamera AI, {$studentName}. Kiko akan semak ketepatan tangan awak!";
@endphp

<div class="sign-practice-shell">
    {{-- Consistent Portal Murid Navigation --}}
    <nav class="student-portal-nav" aria-label="Navigasi Portal Murid">
        <a href="{{ route('learn.hub') }}" class="student-portal-nav__link is-active" aria-current="page">
            <x-sc-icon name="abjad-nombor" :size="18" />
            <span>Belajar</span>
        </a>
        <a href="{{ route('quiz.index') }}" class="student-portal-nav__link">
            <x-sc-icon name="bintang-kuiz" :size="18" />
            <span>Kuiz</span>
        </a>
        <a href="{{ route('game.index') }}" class="student-portal-nav__link">
            <x-sc-icon name="permainan" :size="18" />
            <span>Permainan</span>
        </a>
        <a href="{{ route('learn.hub') }}#profil-murid" class="student-portal-nav__link">
            <x-sc-icon name="pelajar" :size="18" />
            <span>Profil</span>
        </a>
    </nav>

    {{-- TOP ACTION ROW (Figma 1:2254 & 1:2258) --}}
    <div class="sign-practice-topbar">
        <a href="{{ route('learn.category', $category) }}" class="sign-back-link">
            &larr; Kembali ke Modul {{ $category->name }}
        </a>

        <div class="sign-topbar-right">
            @if($prevSign)
                <a href="{{ route('learn.sign', [$category, $prevSign]) }}" class="sign-nav-mini-btn">
                    &larr; {{ $prevSign->word }}
                </a>
            @endif
            <span class="sign-step-pill">
                Isyarat {{ $currentIndex }}/{{ $totalSigns }}
            </span>
        </div>
    </div>

    {{-- MAIN 2-COLUMN PRACTICE WORKSPACE (Figma 1:2263 & 1:2278 — 520px + 800px) --}}
    <div class="practice-container sign-practice-grid">

        {{-- LEFT COLUMN: REFERENCE VIDEO & STEPS CARD (Figma 1:2263) --}}
        <section class="sign-ref-card" aria-label="Panduan isyarat {{ $sign->word }}">
            <div class="sign-ref-head">
                <p class="sign-ref-eyebrow">
                    {{ $category->name }} &middot; {{ $sign->is_static ? 'Isyarat statik' : 'Isyarat dinamik' }}
                </p>
                @if($progress->mastered)
                    <span class="sign-mastered-badge">
                        <x-sc-icon name="bintang-kuiz" :size="14" />
                        <span>Dikuasai</span>
                    </span>
                @endif
            </div>

            <h1 class="sign-practice-title">{{ $sign->word }}</h1>
            <p class="sign-ref-meaning">Maksud Inggeris: {{ $sign->meaning_en ?? $sign->word }}</p>

            {{-- Reference Video / Flashcard Stage (Figma 1:2267 — 236px tall) --}}
            <div class="sign-ref-player">
                @if($hasVideo)
                    <video id="sign-demo-video" controls autoplay loop muted playsinline class="sign-ref-video">
                        <source src="{{ asset($sign->video) }}" type="video/mp4">
                        Pelayar anda tidak menyokong video HTML5.
                    </video>
                @elseif($hasImage)
                    <img src="{{ asset($sign->image) }}" alt="{{ $sign->word }}" class="sign-ref-image">
                @else
                    <div class="sign-ref-fallback">
                        <x-sc-category-icon :category="$category" :size="82" />
                        <button
                            type="button"
                            class="sign-ref-play-pill"
                            onclick="speakWord('{{ addslashes($sign->word) }}')"
                        >
                            Main panduan suara &rarr;
                        </button>
                    </div>
                @endif
            </div>

            {{-- Step-by-Step Instructions (Figma 1:2271..1:2274) --}}
            <div class="sign-steps-block">
                <h2 class="sign-steps-heading">Cara buat isyarat</h2>
                <ol class="sign-steps-list">
                    @foreach($instructionSteps->take(3) as $stepIndex => $stepText)
                        <li>{{ $stepIndex + 1 }}. {{ $stepText }}</li>
                    @endforeach
                </ol>
            </div>

            {{-- Dynamic Mode Hint / Step Sequence Progress --}}
            @if($sign->label === 'J')
                <div class="sign-mode-note">
                    <span>Panduan Gerakan J: Angkat kelengkeng tegak, lukis cangkuk "J" di udara lalu berhenti sekejap.</span>
                </div>
            @elseif(!$sign->is_static)
                <div id="dynamic-mirror-banner" class="sign-mode-note">
                    <span id="dynamic-banner-text">Isyarat Dinamik: Tiru gerakan tangan <strong>{{ $sign->word }}</strong> mengikut video panduan lalu berhenti sekejap.</span>
                </div>
                <div id="step-progress-bar" class="sign-step-sequence" style="display: none;"></div>
            @endif

            {{-- Listen BM Audio Button (Figma 1:2275) --}}
            <button
                type="button"
                class="sign-listen-btn"
                onclick="speakWord('{{ addslashes($sign->word) }}')"
                title="Dengar sebutan audio perkataan ini"
            >
                <x-sc-icon name="suara-bm" :size="22" />
                <span>Dengar sebutan Bahasa Melayu</span>
            </button>
        </section>

        {{-- RIGHT COLUMN: KONSOL KAMERA AI LANGSUNG (Figma 1:2278 — Focal Dark Navy Console) --}}
        <section class="sign-ai-console" aria-label="Konsol Kamera AI Langsung">
            <div class="sign-ai-console__head">
                <h2 class="sign-ai-console__title">
                    KAMERA AI LANGSUNG &middot; {{ $sign->is_static ? 'MOD STATIK' : 'MOD DINAMIK' }}
                </h2>

                <div class="sign-ai-console__badges">
                    <button
                        type="button"
                        id="btn-toggle-face"
                        class="face-toggle-btn face-toggle-btn--dark active"
                        title="Aktifkan/Matikan Pengesan Wajah & Ekspresi BIM untuk ketepatan lebih tinggi"
                    >
                        <i class="fa-solid fa-face-smile" aria-hidden="true"></i>
                        <span>AI Wajah</span>
                    </button>
                    <span id="ai-status-badge" class="sign-fps-badge">
                        AI BIM | Kamera Lancar
                    </span>
                </div>
            </div>

            {{-- Live Camera Viewfinder (Figma 1:2282 — 420px tall) --}}
            <div class="camera-box sign-viewfinder" id="camera-box">
                <video id="webcam" class="camera-video" autoplay muted playsinline style="display: none;"></video>
                <canvas id="output_canvas" class="camera-canvas"></canvas>

                {{-- 4 Crisp Sky-Blue Corner Brackets (Figma 1:2283..1:2290) --}}
                <div class="sign-vf-corners" aria-hidden="true">
                    <span class="sign-vf-bracket sign-vf-bracket--tl"></span>
                    <span class="sign-vf-bracket sign-vf-bracket--tr"></span>
                    <span class="sign-vf-bracket sign-vf-bracket--bl"></span>
                    <span class="sign-vf-bracket sign-vf-bracket--br"></span>
                </div>

                {{-- Live Face / Dynamic Mode HUD Pills --}}
                <div class="sign-vf-hud-row">
                    <div id="face-hud-pill" class="face-hud-pill">
                        <span>Wajah: Memuat...</span>
                    </div>

                    @if(!$sign->is_static)
                        <div id="dynamic-mode-pill" class="face-hud-pill sign-vf-dyn-pill">
                            <span>Dinamik: Memuat AI...</span>
                        </div>
                    @endif
                </div>

                {{-- Viewfinder Center Idle / Ready State (Figma 1:2291..1:2293) --}}
                <div id="camera-placeholder" class="sign-vf-placeholder">
                    <div class="sign-vf-icon">
                        <x-sc-icon name="kamera-ai" :size="112" />
                    </div>
                    <p class="sign-vf-hint">Tangan kanan &amp; kiri dikesan &middot; Rangka MediaPipe aktif</p>
                    <p class="sign-vf-target">SASARAN: {{ mb_strtoupper($sign->word) }}</p>

                    <div id="camera-error" class="sign-vf-error" style="display: none;"></div>

                    <button type="button" class="sign-vf-start-btn" id="btn-start-camera">
                        <i class="fa-solid fa-video" aria-hidden="true"></i>
                        <span>Buka Kamera AI</span>
                    </button>
                </div>

                <div id="feedback-overlay" class="feedback-overlay" style="display: none; z-index: 3;">
                    <span id="feedback-text">Arahkan tangan anda ke kamera...</span>
                </div>
            </div>

            {{-- Match Accuracy Bar Row (Figma 1:2294..1:2297) --}}
            <div class="sign-accuracy-block">
                <div class="sign-accuracy-row">
                    <span class="sign-accuracy-label">Tahap ketepatan padanan isyarat</span>
                    <span id="confidence-pct" class="sign-accuracy-pct">0%</span>
                </div>
                <div class="sign-accuracy-track">
                    <div id="confidence-bar" class="sign-accuracy-fill" style="width: 0%;"></div>
                </div>
            </div>

            {{-- Bottom Console Buttons (Figma 1:2298..1:2301) --}}
            <div class="sign-console-actions">
                <button type="button" id="btn-retry-practice" class="sign-btn-retry" onclick="window.resetPracticeSession?.()">
                    Ulang latihan
                </button>

                <button type="button" id="btn-stop-camera" class="sign-btn-stop" style="display: none;">
                    <i class="fa-solid fa-stop" aria-hidden="true"></i>
                    <span>Tutup</span>
                </button>

                @if($nextSign)
                    <a href="{{ route('learn.sign', [$category, $nextSign]) }}" class="sign-btn-next">
                        Isyarat seterusnya: {{ $nextSign->word }} &rarr;
                    </a>
                @else
                    <a href="{{ route('quiz.play', $category) }}" class="sign-btn-next">
                        Tamat modul &middot; Mula Kuiz {{ $category->name }} &rarr;
                    </a>
                @endif
            </div>

            {{-- Compact Manual Completion Fallback --}}
            <div class="sign-manual-row">
                <button type="button" class="sign-manual-link" onclick="manualComplete()">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    <span>Tiada kamera? Tandakan isyarat ini sebagai selesai</span>
                </button>
            </div>
        </section>

    </div>

    {{-- BOTTOM KIKO COACH COMPANION DOCK (Figma 1:2302 — Full Width 1344x172px) --}}
    <section class="sign-kiko-dock" aria-label="Kiko Jurulatih Kamera AI">
        <div class="sign-kiko-dock__copy">
            <p class="sign-kiko-dock__eyebrow">Kiko &middot; Jurulatih Kamera AI (Mod Coach)</p>
            <p id="hub-kiko-quote" class="sign-kiko-dock__quote" aria-live="polite">
                &ldquo;{{ $initialCoachQuote }}&rdquo;
            </p>
        </div>

        <button
            type="button"
            id="hub-kiko-btn"
            onclick="window.Kiko?.say('{{ addslashes($initialCoachQuote) }}', 'coach', { autoSpeak: true, openBubble: false })"
            class="sign-kiko-dock__mascot-btn"
            aria-label="Tekan Kiko untuk dengar panduan jurulatih"
            title="Tekan Kiko"
        >
            <img
                id="hub-kiko-sprite"
                src="{{ asset('media/brand/mascot/kiko-pixel-coach.svg') }}"
                alt="Kiko Pixel Mod Coach"
                width="166"
                height="152"
                class="sign-kiko-dock__mascot"
            >
        </button>
    </section>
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

    let handLandmarker = null;
    let faceLandmarker = null;
    let poseLandmarker = null;
    let visionRuntimePromise = null;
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
            dynamicEvalModeLabel = "Mod Cermin";
            setDynamicBannerRich("Mod Cermin (Klip AI belum dirakam): Isyarat ", signWord, " belum mempunyai templat Mod Gerakan. Teruskan berlatih ikut video panduan atau klik butang selesai di bawah.");
        }

        if (dynamicModePill) {
            dynamicModePill.textContent = dynamicEvalModeLabel;
        }
        if (badge && !webcamRunning) {
            badge.innerText = "AI BIM | Kamera Lancar";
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
                    badge.innerText = "AI BIM | Kamera Lancar";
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
    async function getVisionRuntime() {
        if (!visionRuntimePromise) {
            visionRuntimePromise = (async () => {
                const mod = await import(
                    "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs"
                );
                const fileset = await mod.FilesetResolver.forVisionTasks(
                    "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm"
                );
                return { mod, fileset };
            })().catch(err => {
                visionRuntimePromise = null;
                throw err;
            });
        }
        return visionRuntimePromise;
    }

    async function initFaceMediaPipe() {
        if (faceLandmarker) return faceLandmarker;
        if (faceInitPromise) return faceInitPromise;

        faceInitPromise = (async () => {
            try {
                if (faceHudPill && webcamRunning && enableFaceAi) {
                    faceHudPill.style.display = "inline-flex";
                    faceHudPill.className = "face-hud-pill";
                    faceHudPill.innerText = "😊 Wajah: Memuat AI...";
                }
                const { mod, fileset } = await getVisionRuntime();
                const { FaceLandmarker } = mod;
                const faceOptions = delegate => ({
                    baseOptions: {
                        modelAssetPath: "https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task",
                        delegate,
                    },
                    runningMode: runningMode,
                    numFaces: 1,
                    outputFaceBlendshapes: true,
                    minFaceDetectionConfidence: 0.5,
                    minTrackingConfidence: 0.5,
                });
                try {
                    faceLandmarker = await FaceLandmarker.createFromOptions(fileset, faceOptions("GPU"));
                } catch (gpuErr) {
                    console.warn("FaceLandmarker GPU gagal, guna CPU fallback:", gpuErr);
                    faceLandmarker = await FaceLandmarker.createFromOptions(fileset, faceOptions("CPU"));
                }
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
                const { PoseLandmarker } = mod;
                const poseOptions = delegate => ({
                    baseOptions: {
                        modelAssetPath: "https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_lite/float16/1/pose_landmarker_lite.task",
                        delegate,
                    },
                    runningMode: runningMode,
                    numPoses: 1,
                    minPoseDetectionConfidence: 0.45,
                    minPosePresenceConfidence: 0.45,
                    minTrackingConfidence: 0.45,
                });
                try {
                    poseLandmarker = await PoseLandmarker.createFromOptions(fileset, poseOptions("GPU"));
                } catch (gpuErr) {
                    console.warn("PoseLandmarker GPU gagal, guna CPU fallback:", gpuErr);
                    poseLandmarker = await PoseLandmarker.createFromOptions(fileset, poseOptions("CPU"));
                }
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
                if (badge && !webcamRunning) badge.innerText = "Memuatkan Model AI...";
                const { mod, fileset } = await getVisionRuntime();
                const { HandLandmarker } = mod;
                const options = delegate => ({
                    baseOptions: {
                        modelAssetPath: "https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task",
                        delegate,
                    },
                    runningMode: runningMode,
                    numHands: isStaticSign ? 1 : 2,
                    minHandDetectionConfidence: 0.5,
                    minTrackingConfidence: 0.5,
                });

                try {
                    handLandmarker = await HandLandmarker.createFromOptions(fileset, options("GPU"));
                } catch (gpuErr) {
                    console.warn("GPU delegate gagal, guna CPU fallback:", gpuErr);
                    handLandmarker = await HandLandmarker.createFromOptions(fileset, options("CPU"));
                }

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
                            ? (isStaticSign ? "Mengimbas Tangan + Wajah 🟢" : "Dinamik: 2 Tangan + Bahu + Wajah 🟢")
                            : (isStaticSign ? "Sedang Mengimbas Tangan 🟢" : "Dinamik: 2 Tangan + Bahu 🟢");
                        badge.style.background = "#dcfce7";
                        badge.style.color = "#15803d";
                    } else {
                        badge.innerText = "Model AI Bersedia";
                    }
                }
                return handLandmarker;
            } catch (e) {
                console.error("Gagal memuatkan MediaPipe:", e);
                modelLoadFailed = true;
                if (badge) {
                    badge.innerText = webcamRunning ? "Kamera Aktif (Tanpa AI)" : "Model AI Luar Talian";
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
            let stream;
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: "user" },
                    audio: false,
                });
            } catch (constraintErr) {
                if (constraintErr.name === "OverconstrainedError" || constraintErr.name === "ConstraintNotSatisfiedError") {
                    stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                } else {
                    throw constraintErr;
                }
            }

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
                        ? (isStaticSign ? "Mengimbas Tangan + Wajah 🟢" : "Dinamik: 2 Tangan + Bahu + Wajah 🟢")
                        : (isStaticSign ? "Sedang Mengimbas Tangan 🟢" : "Dinamik: 2 Tangan + Bahu 🟢");
                    badge.style.background = "#dcfce7";
                    badge.style.color = "#15803d";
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
                    badge.innerText = isStaticSign ? "Memuatkan AI Tangan & Wajah..." : "Memuatkan AI Dinamik (2 Tangan + Bahu)...";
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
                btnStart.innerHTML = '<i class="fa-solid fa-video"></i> Buka Kamera AI';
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
        if (activeStream) {
            activeStream.getTracks().forEach(track => track.stop());
            activeStream = null;
        }
        if (video && video.srcObject) {
            video.srcObject.getTracks().forEach(track => track.stop());
            video.srcObject = null;
        }
        if (video) video.style.display = "none";
        if (canvasCtx && canvasElement) {
            canvasCtx.clearRect(0, 0, canvasElement.width, canvasElement.height);
        }
        if (placeholderEl) placeholderEl.style.display = "block";
        if (btnStop) btnStop.style.display = "none";
        if (faceHudPill) faceHudPill.style.display = "none";
        if (feedbackOverlay) feedbackOverlay.style.display = "none";
        if (confidencePct) confidencePct.innerText = "0%";
        if (confidenceBar) confidenceBar.style.width = "0%";
        if (badge) {
            badge.innerText = "Kamera Ditutup";
            badge.style.background = "#edf2f7";
            badge.style.color = "var(--text-muted)";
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
                    badge.innerText = isStaticSign ? "Mengimbas Tangan + Wajah 🟢" : "Dinamik: 2 Tangan + Bahu + Wajah 🟢";
                }
            } else {
                latestFaceLandmarks = null;
                latestFaceBlendshapes = null;
                latestFaceContext = null;
                if (faceHudPill) faceHudPill.style.display = "none";
                if (badge && webcamRunning && handLandmarker) {
                    badge.innerText = isStaticSign ? "Sedang Mengimbas Tangan 🟢" : "Dinamik: 2 Tangan + Bahu 🟢";
                }
            }
        });
    }

    window.startCamera = startCamera;
    window.stopCamera = stopCamera;
    if (btnStart) btnStart.addEventListener("click", startCamera);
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
                        faceHudPill.innerText = "😊 Wajah: Memuat AI...";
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
                        if (dynamicModePill) dynamicModePill.innerText = `✅ Lengkap! (${pctVal}%)`;
                        if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay feedback-success";
                        if (feedbackText) feedbackText.innerText = `Hebat! Semua ${stepRes.totalSteps} langkah "${signWord}" tepat! ⭐`;
                        if (confidencePct) confidencePct.innerText = pctVal + "%";
                        if (confidenceBar) confidenceBar.style.width = pctVal + "%";
                        onGestureSuccess(pctVal);
                    } else if (nowMs >= lastDynFeedbackUntil) {
                        const nextName = stepRes.stepNames[stepRes.currentStep] || `Langkah ${stepRes.currentStep + 1}`;
                        const progPct = stepRes.totalSteps > 0
                            ? Math.round(((stepRes.currentStep + (stepRes.confidence / 100) * 0.6) / stepRes.totalSteps) * 100)
                            : 0;
                        if (dynamicModePill) dynamicModePill.innerText = `🔢 Langkah ${stepRes.currentStep + 1}/${stepRes.totalSteps}`;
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
                    if (dynamicModePill) dynamicModePill.innerText = "🔴 Merakam Gerakan...";
                    if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay";
                    if (feedbackText) feedbackText.innerText = `Mengesan gerakan... Buat isyarat "${signWord}" lalu berhenti sekejap.`;
                    if (confidencePct) confidencePct.innerText = "35%";
                    if (confidenceBar) confidenceBar.style.width = "35%";
                } else if (segRes.state === "CAPTURING") {
                    if (dynamicModePill) dynamicModePill.innerText = "🔴 Merakam Gerakan...";
                    const liveProg = Math.min(72, 35 + Math.round((segRes.durationMs || 0) / 45));
                    if (confidencePct) confidencePct.innerText = liveProg + "%";
                    if (confidenceBar) confidenceBar.style.width = liveProg + "%";
                } else if (segRes.event === "too_short") {
                    lastDynFeedbackUntil = nowMs + 1800;
                    if (dynamicModePill) dynamicModePill.innerText = dynamicEvalModeLabel;
                    if (feedbackOverlay) feedbackOverlay.className = "feedback-overlay";
                    if (feedbackText) feedbackText.innerText = "Gerakan terlalu singkat (<8 frame). Gerakkan tangan dengan lebih jelas.";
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
                        if (dynamicModePill) dynamicModePill.innerText = `✅ Tepat! (${pctVal}%)`;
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

    // Draw skeleton joints on canvas (Sign Cilik theme blue & yellow)
    function drawHand(ctx, landmarks, w, h, handIdx = 0) {
        const theme = getOverlayThemeColors();
        const isPrimary = handIdx === 0;
        const keyJoints = new Set([0, 4, 8, 12, 16, 20]); // Wrist & fingertips

        ctx.save();
        ctx.strokeStyle = isPrimary ? theme.blueLight : theme.yellow;
        ctx.lineWidth = 3.5;
        ctx.lineCap = "round";
        ctx.lineJoin = "round";

        const connections = [
            [0,1],[1,2],[2,3],[3,4], // Thumb
            [0,5],[5,6],[6,7],[7,8], // Index
            [0,9],[9,10],[10,11],[11,12], // Middle
            [0,13],[13,14],[14,15],[15,16], // Ring
            [0,17],[17,18],[18,19],[19,20], // Pinky
            [5,9],[9,13],[13,17],[0,17] // Palm base
        ];

        connections.forEach(([i, j]) => {
            ctx.beginPath();
            ctx.moveTo(landmarks[i].x * w, landmarks[i].y * h);
            ctx.lineTo(landmarks[j].x * w, landmarks[j].y * h);
            ctx.stroke();
        });

        ctx.strokeStyle = theme.navy;
        ctx.lineWidth = 2;
        landmarks.forEach((p, idx) => {
            const isKey = keyJoints.has(idx);
            ctx.beginPath();
            ctx.arc(p.x * w, p.y * h, isKey ? 5.5 : 4.5, 0, 2 * Math.PI);
            ctx.fillStyle = isPrimary
                ? (isKey ? theme.yellow : theme.blueLight)
                : (isKey ? theme.blueLight : theme.yellow);
            ctx.fill();
            ctx.stroke();
        });
        ctx.restore();
    }

    // ML + Mod Gerakan + Face Context + Heuristic Hybrid Classifier for BIM Signs
    function evaluateGesture(lm, target) {
        // Tips: Thumb(4), Index(8), Middle(12), Ring(16), Pinky(20)
        // PIPs: Index(6), Middle(10), Ring(14), Pinky(18)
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

        // =====================================================================
        // DEDICATED STATIC CAMERA MODE (isStaticSign)
        // Evaluates static handshapes when held steady.
        // =====================================================================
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

        // 4. Heuristic geometry classifier fallback for static signs
        let matched = false;
        let confidence = 40;
        let hint = "Tiru kedudukan jari mengikut panduan...";

        switch(target) {
            case 'A':
            case '1':
                // Fist, thumb upright on side
                if (!indexUp && !middleUp && !ringUp && !pinkyUp && thumbOut) {
                    matched = true;
                    confidence = 92;
                } else {
                    hint = "Genggam jari, letakkan ibu jari di sisi jari telunjuk.";
                }
                break;
            case 'B':
                // Flat 4 fingers up, thumb tucked across palm
                if (indexUp && middleUp && ringUp && pinkyUp) {
                    matched = true;
                    confidence = 90;
                } else {
                    hint = "Tegakkan 4 jari rapat ke atas.";
                }
                break;
            case 'C':
                // Curved arch C-shape
                const cDist = Math.hypot(lm[4].x - lm[8].x, lm[4].y - lm[8].y);
                if (cDist > 0.1 && cDist < 0.25) {
                    matched = true;
                    confidence = 88;
                } else {
                    hint = "Lengkungkan jari menyerupai huruf C.";
                }
                break;
            case 'D':
                // Index pointing straight up, other fingers touch thumb
                if (indexUp && !middleUp && !ringUp && !pinkyUp) {
                    matched = true;
                    confidence = 94;
                } else {
                    hint = "Tegakkan hanya jari telunjuk ke atas.";
                }
                break;
            case 'L':
                // Index and thumb form 90 degree angle
                if (indexUp && thumbOut && !middleUp && !ringUp && !pinkyUp) {
                    matched = true;
                    confidence = 93;
                } else {
                    hint = "Bentuk huruf L dengan ibu jari dan jari telunjuk.";
                }
                break;
            case 'V':
            case '2':
                // Index and Middle up (Peace)
                if (indexUp && middleUp && !ringUp && !pinkyUp) {
                    matched = true;
                    confidence = 94;
                } else {
                    hint = "Buka jari telunjuk dan jari hantu membentuk V.";
                }
                break;
            case 'W':
            case '3':
                // Index, Middle, Ring up
                if (indexUp && middleUp && ringUp && !pinkyUp) {
                    matched = true;
                    confidence = 92;
                } else {
                    hint = "Tegakkan 3 jari tengah ke atas.";
                }
                break;
            case 'Y':
                // Thumb and Pinky extended (Shaka)
                if (thumbOut && pinkyUp && !indexUp && !middleUp && !ringUp) {
                    matched = true;
                    confidence = 95;
                } else {
                    hint = "Buka ibu jari dan kelengkeng keluar.";
                }
                break;
            case '5':
            case 'LIMA':
                // All 5 extended open palm
                if (indexUp && middleUp && ringUp && pinkyUp && thumbOut) {
                    matched = true;
                    confidence = 95;
                } else {
                    hint = "Buka kesemua 5 jari tangan.";
                }
                break;
            default:
                // General active hand presence check for other static signs
                if (lm && lm.length === 21) {
                    matched = true;
                    confidence = 85;
                }
        }

        // Apply BIM Face Zone & Expression verification/boost for contextual signs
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

        if (feedbackOverlay && webcamRunning) {
            feedbackOverlay.className = "feedback-overlay feedback-success";
            feedbackOverlay.style.display = "block";
        }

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
                // Update star counter on header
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
    // Text-to-Speech (Uses Google AI Studio Kiko voice with browser Web Speech fallback)
    function speakWord(text) {
        if (window.Kiko && typeof window.Kiko.speak === 'function') {
            window.Kiko.speak(text);
            return;
        }
        if (!('speechSynthesis' in window)) return;
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = 'ms-MY';
        utter.rate = 0.9;
        utter.pitch = 1.1;
        window.speechSynthesis.speak(utter);
    }
</script>
@endpush
@endsection
