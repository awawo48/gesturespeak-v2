@extends('layouts.app', ['title' => 'Main '.$title.' - Sign Cilik'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quiz-game-duo.css') }}?v={{ filemtime(public_path('css/quiz-game-duo.css')) }}">
@endpush

@section('content')
<div class="qgd-session" id="quiz-area">
    {{-- Full-Focus Duolingo Top Progress Bar (ZERO hearts) --}}
    <header class="qgd-session-bar" aria-label="Kemajuan sesi kuiz">
        <a href="{{ route('quiz.index') }}" class="qgd-close-btn" aria-label="Berhenti kuiz dan kembali ke senarai kuiz" title="Kembali ke Pusat Kuiz">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </a>

        <div class="qgd-progress-track" aria-label="Kemajuan kuiz">
            <div
                id="quiz-progress-bar"
                class="qgd-progress-fill"
                style="width: {{ count($questions) > 0 ? round(100 / count($questions)) : 100 }}%;"
            ></div>
        </div>

        <div class="qgd-session-meta">
            <span id="question-counter" class="qgd-q-counter">
                Soalan 1 / {{ count($questions) }}
            </span>
            <span class="qgd-xp-counter" id="score-counter">
                <x-sc-icon name="xp-kilat" :size="18" />
                <span id="score-counter-text">+0 XP</span>
            </span>
            <button
                type="button"
                class="duo-sound-toggle duo-sound-toggle--session"
                data-sc-sound-toggle
                aria-pressed="false"
                aria-label="Togol bunyi kuiz"
                title="Hidupkan atau senyapkan bunyi automatik"
            >
                <i class="fa-solid fa-volume-high" data-sc-sound-icon aria-hidden="true"></i>
            </button>
        </div>
    </header>

    {{-- Main Stage Shell --}}
    <section class="qgd-stage-shell">
        {{-- ACTIVE QUESTION CONTAINER --}}
        <div id="question-card">
            <h1 id="question-title" class="qgd-q-heading">
                Apakah isyarat yang ditunjukkan di bawah?
            </h1>

            <div id="fallback-notice" class="qgd-fallback-banner" role="status">
                Mod pilihan jawapan digunakan kerana kamera tidak aktif.
            </div>

            {{-- DARK NAVY PIXEL-CORNER MEDIA STAGE (Jenis 1: Choice & Jenis 2: Spelling) --}}
            <div id="media-stage" class="qgd-media-stage">
                <span class="qgd-pc qgd-pc--tl" aria-hidden="true"></span>
                <span class="qgd-pc qgd-pc--tr" aria-hidden="true"></span>
                <span class="qgd-pc qgd-pc--bl" aria-hidden="true"></span>
                <span class="qgd-pc qgd-pc--br" aria-hidden="true"></span>

                <div id="media-container" class="qgd-media-box">
                    {{-- Injected dynamically by JS --}}
                </div>

                {{-- Sign Video & Audio Controls (Choice + Spelling) --}}
                <div id="spell-stage-actions" class="qgd-stage-actions">
                    <button type="button" class="qgd-stage-mini-btn" id="spell-speak">
                        <i class="fa-solid fa-volume-high" aria-hidden="true"></i>
                        <span>Dengar Sebutan</span>
                    </button>
                    <button type="button" class="qgd-stage-mini-btn" id="spell-replay">
                        <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                        <span>Ulang</span>
                    </button>
                    <button type="button" class="qgd-stage-mini-btn" id="stage-slow-btn" aria-pressed="false">
                        <i class="fa-solid fa-gauge" aria-hidden="true"></i>
                        <span>Perlahan 0.5x</span>
                    </button>
                </div>
            </div>

            {{-- JENIS 1: 2x2 CHUNKY 3D OPTION CARDS (1-4) --}}
            <div class="qgd-options-grid" id="options-container">
                {{-- Option buttons injected dynamically by JS --}}
            </div>

            {{-- JENIS 2: SPELLING AREA --}}
            <div id="spell-area" class="qgd-spell-area">
                <div id="spell-slots" class="qgd-spell-slots"></div>
                <div id="spell-tiles" class="qgd-spell-tiles"></div>
                <div class="qgd-spell-bar">
                    <div class="qgd-spell-bar-left">
                        <button type="button" class="qgd-btn qgd-btn--white" id="spell-undo">
                            <i class="fa-solid fa-delete-left" aria-hidden="true"></i>
                            <span>Padam</span>
                        </button>
                    </div>
                    <button type="button" class="qgd-btn qgd-btn--emerald" id="spell-check">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>SEMAK EJAAN</span>
                    </button>
                </div>
            </div>

            {{-- JENIS 4: PADAN PASANGAN (MEJA KAD PASANGAN) --}}
            <div id="match-area" class="qgd-match-area">
                <div class="qgd-match-top">
                    <span class="qgd-match-kicker">
                        <i class="fa-solid fa-table-columns" aria-hidden="true"></i>
                        <span>Meja Kad Pasangan</span>
                    </span>
                </div>

                <div class="qgd-match-board">
                    {{-- Col 1: Pilih isyarat BIM --}}
                    <div class="qgd-match-col" aria-label="Pilih isyarat BIM">
                        <h2 class="qgd-match-col-title">1. Pilih isyarat BIM</h2>
                        <div id="match-left-list" class="qgd-match-list"></div>
                    </div>

                    {{-- Col 2: Tonton gerakan isyarat (Dark Navy Stage) --}}
                    <div class="qgd-match-col qgd-match-col--stage" aria-label="Tonton gerakan isyarat">
                        <h2 class="qgd-match-col-title">2. Tonton gerakan isyarat</h2>
                        <div id="match-stage-media" class="qgd-match-stage-media"></div>
                        <div class="qgd-match-stage-ctrls">
                            <button type="button" id="match-replay-btn" class="qgd-match-ctrl">
                                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                                <span>Ulang tonton</span>
                            </button>
                            <button type="button" id="match-slow-btn" class="qgd-match-ctrl" aria-pressed="false">
                                <i class="fa-solid fa-gauge" aria-hidden="true"></i>
                                <span>Perlahan 0.5x</span>
                            </button>
                        </div>
                    </div>

                    {{-- Col 3: Pilih perkataan sepadan --}}
                    <div class="qgd-match-col" aria-label="Pilih perkataan sepadan">
                        <h2 class="qgd-match-col-title">3. Pilih perkataan sepadan</h2>
                        <div id="match-right-list" class="qgd-match-list"></div>
                    </div>
                </div>

                {{-- Bottom Green Kiko Status Strip --}}
                <div id="match-status-strip" class="qgd-match-strip" role="status" aria-live="polite">
                    <div class="qgd-match-strip__lead">
                        <img
                            src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}"
                            alt=""
                            width="40"
                            height="40"
                            decoding="async"
                            class="qgd-match-strip__kiko"
                        >
                        <span id="match-feedback">0 daripada 4 pasangan sudah tepat &middot; Tiada had nyawa</span>
                    </div>
                </div>
            </div>

            {{-- JENIS 3: AI CAMERA SIGN CHALLENGE (2-Col Split Studio) --}}
            <div id="camera-area" class="qgd-camera-area">
                {{-- Prompt Banner --}}
                <div class="qgd-cam-banner">
                    <div class="qgd-cam-banner__lead">
                        <x-sc-icon name="kamera-ai" :size="44" />
                        <div style="min-width: 0;">
                            <div class="qgd-cam-kicker" id="camera-step-kicker">
                                SOALAN 1/{{ count($questions) }} &middot; TUNJUKKAN ISYARAT BIM DI KAMERA
                            </div>
                            <div class="qgd-cam-word" id="camera-target-word">-</div>
                            <div class="qgd-cam-meaning" id="camera-target-meaning"></div>
                        </div>
                    </div>
                    <div class="qgd-cam-banner__actions">
                        <span class="qgd-mode-pill" id="camera-mode-pill">Mod Statik</span>
                        <button type="button" class="qgd-btn qgd-btn--sky-outline" id="btn-camera-speak">
                            <i class="fa-solid fa-volume-high" aria-hidden="true"></i>
                            <span>Sebut</span>
                        </button>
                    </div>
                </div>

                {{-- Step Pill Bar --}}
                <div id="quiz-step-bar" class="qgd-step-bar" aria-live="polite"></div>

                {{-- 2-Col Split Stage --}}
                <div class="qgd-cam-split">
                    {{-- Left: Dark Navy Camera Studio Box + White Telemetry Card --}}
                    <div class="qgd-cam-col-left">
                        <div class="qgd-cam-studio" id="quiz-camera-box">
                            <video id="quiz-webcam" class="qgd-cam-video" autoplay muted playsinline></video>
                            <canvas id="quiz-output-canvas" class="qgd-cam-canvas"></canvas>

                            <span class="qgd-pc qgd-pc--tl" aria-hidden="true"></span>
                            <span class="qgd-pc qgd-pc--tr" aria-hidden="true"></span>
                            <span class="qgd-pc qgd-pc--bl" aria-hidden="true"></span>
                            <span class="qgd-pc qgd-pc--br" aria-hidden="true"></span>

                            <div class="qgd-cam-hud-label" aria-hidden="true">
                                <span>AI BIM | KUIZ KAMERA</span>
                            </div>

                            <div class="qgd-cam-hud-pills">
                                <div id="quiz-face-hud" class="qgd-hud-pill" style="display: none;">Wajah: Sedia</div>
                                <div id="quiz-ai-status" class="qgd-hud-pill">Kamera Lancar</div>
                            </div>

                            <div id="quiz-camera-placeholder" class="qgd-cam-placeholder">
                                <div style="margin-bottom: 12px;">
                                    <x-sc-icon name="kamera-ai" :size="52" />
                                </div>
                                <div style="font-family: var(--font-pixel); font-size: 1.35rem; margin-bottom: 6px;">
                                    Sedia tunjukkan isyarat di kamera?
                                </div>
                                <p style="font-size: 0.92rem; color: #cbd5e1; margin: 0 auto 16px; max-width: 36ch;">
                                    Hidupkan kamera dan tunjukkan isyarat <strong id="camera-placeholder-word" style="color: #ffe942;"></strong> di hadapan skrin.
                                </p>
                                <div id="quiz-camera-error" class="qgd-cam-error" role="alert"></div>
                                <button type="button" class="qgd-btn qgd-btn--emerald" id="btn-quiz-start-camera">
                                    <i class="fa-solid fa-video" aria-hidden="true"></i>
                                    <span>Buka Kamera AI</span>
                                </button>
                            </div>

                            <div id="quiz-feedback-overlay" class="qgd-cam-feedback" role="status" aria-live="polite">
                                <span id="quiz-feedback-text">Arahkan tangan anda ke dalam kotak kamera...</span>
                            </div>
                        </div>

                        {{-- White Ketepatan Padanan AI Telemetry Bar --}}
                        <div class="qgd-telemetry-card">
                            <div class="qgd-telemetry-row">
                                <span>Ketepatan Padanan AI</span>
                                <span id="quiz-confidence-pct" class="qgd-telemetry-pct">0%</span>
                            </div>
                            <div class="qgd-progress-track">
                                <div id="quiz-confidence-bar" class="qgd-progress-fill" style="width: 0%;"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Right: Warm Yellow Panduan Isyarat Drawer + White KAWALAN MESRA MURID Card --}}
                    <div class="qgd-cam-col-right">
                        <div class="qgd-hint-card">
                            <div class="qgd-hint-head">
                                <span class="qgd-hint-title">
                                    <i class="fa-solid fa-lightbulb" aria-hidden="true"></i>
                                    <span>Panduan Isyarat</span>
                                </span>
                                <span class="qgd-hint-badge">Markah penuh kekal</span>
                            </div>

                            <button type="button" id="btn-quiz-hint" class="qgd-btn qgd-btn--gold qgd-btn--block">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                <span>Lihat Panduan Isyarat</span>
                            </button>

                            <div id="camera-hint-drawer" class="qgd-hint-drawer-body">
                                <div id="camera-hint-media" class="qgd-hint-media"></div>
                                <p id="camera-hint-text" class="qgd-hint-text"></p>
                                <button type="button" class="qgd-btn qgd-btn--white qgd-btn--block" id="btn-close-hint">
                                    Tutup Panduan
                                </button>
                            </div>
                        </div>

                        <div class="qgd-controls-card">
                            <div class="qgd-controls-kicker">KAWALAN MESRA MURID</div>
                            <button type="button" id="btn-quiz-toggle-face" class="qgd-btn qgd-btn--white qgd-btn--block qgd-face-toggle is-active" aria-pressed="true">
                                <i class="fa-solid fa-face-smile" aria-hidden="true"></i>
                                <span>AI Wajah: Aktif</span>
                            </button>
                            <button type="button" id="btn-quiz-fallback-choice" class="qgd-btn qgd-btn--sky-outline qgd-btn--block">
                                <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                                <span>Jawab Tanpa Kamera (Pilihan)</span>
                            </button>
                            <button type="button" id="btn-quiz-skip" class="qgd-btn qgd-btn--white qgd-btn--block">
                                <span>Langkau Soalan &rarr;</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- KEPUTUSAN KUIZ (Figma 280:81 — ZERO nyawa card) --}}
        <div id="results-card" class="qgd-results">
            <div class="qgd-results-trophy" id="results-icon" aria-hidden="true">
                <img
                    src="{{ asset('media/brand/mascot/kiko-pixel-celebrate.svg') }}"
                    alt=""
                    width="72"
                    height="72"
                    decoding="async"
                    style="image-rendering: pixelated;"
                >
            </div>

            <div id="results-stars-visual" class="qgd-results-stars" aria-hidden="true">
                @for($s = 1; $s <= 3; $s++)
                    <img src="{{ asset('media/icons/star-gold-pixel.svg') }}" alt="" width="46" height="46" class="qgd-results-star">
                @endfor
            </div>

            <h2 id="results-title" class="qgd-results-title">Tahniah!</h2>
            <div id="results-stars" class="visually-hidden">3 / 3 Bintang</div>
            <p id="results-score-text" class="qgd-results-sub">
                Anda menjawab 5 daripada 5 soalan dengan tepat.
            </p>

            {{-- 3 Duolingo Chunky Colored-Header Stat Cards --}}
            <div class="qgd-stat-trio">
                <div class="qgd-stat-box qgd-stat-box--emerald">
                    <div class="qgd-stat-box__head">SKOR TEPAT</div>
                    <div class="qgd-stat-box__val" id="results-stat-score">0 / 0</div>
                </div>
                <div class="qgd-stat-box qgd-stat-box--sky">
                    <div class="qgd-stat-box__head">BINTANG KUIZ</div>
                    <div class="qgd-stat-box__val" id="results-stat-stars">0 / 3</div>
                </div>
                <div class="qgd-stat-box qgd-stat-box--gold">
                    <div class="qgd-stat-box__head">GANJARAN XP</div>
                    <div class="qgd-stat-box__val">
                        <x-sc-icon name="xp-kilat" :size="22" />
                        <span id="results-stat-xp">+0 XP</span>
                    </div>
                </div>
            </div>

            <div class="qgd-results-actions">
                <a href="{{ route('quiz.index') }}" class="qgd-btn qgd-btn--white qgd-btn--pixel">
                    <i class="fa-solid fa-list" aria-hidden="true"></i>
                    <span>SENARAI KUIZ</span>
                </a>
                <a href="{{ $replayUrl }}" class="qgd-btn qgd-btn--emerald qgd-btn--pixel">
                    <span>MAIN LAGI</span>
                    <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>
</div>

{{-- Duolingo Full-Width Bottom Confirmation Bar (Choice & Spelling) --}}
<div id="quiz-confirm-bar" class="qgd-confirm-bar" role="status" aria-live="polite">
    <div class="qgd-confirm-inner">
        <div class="qgd-confirm-lead">
            <img
                id="confirm-kiko-img"
                src="{{ asset('media/brand/mascot/kiko-pixel-celebrate.svg') }}"
                alt=""
                width="52"
                height="52"
                class="qgd-confirm-kiko"
            >
            <div>
                <div id="confirm-bar-title" class="qgd-confirm-title">Tepat sekali!</div>
                <div id="confirm-bar-sub" class="qgd-confirm-sub">Hebat! Teruskan ke soalan seterusnya.</div>
            </div>
        </div>
        <button type="button" id="btn-next-question" class="qgd-btn qgd-btn--emerald qgd-btn--pixel">
            <span>SOALAN SETERUSNYA &rarr;</span>
        </button>
    </div>
</div>

@push('scripts')
<script type="module">
    import { QuizCameraController } from "{{ asset('js/sign-camera-engine.js') }}";

    const questions = @json($questions);
    const hasCameraQuestions = @json((bool) ($hasCameraQuestions ?? false));
    const assetBase = @json(asset(''));
    const datasetUrl = @json(route('ai.public_dataset'));
    const submitUrl = @json($submitUrl);
    const quizMode = @json($mode);

    const kikoCelebrateSrc = @json(asset('media/brand/mascot/kiko-pixel-celebrate.svg'));
    const kikoEncourageSrc = @json(asset('media/brand/mascot/kiko-pixel-encourage.svg'));
    const starGoldSrc = @json(asset('media/icons/star-gold-pixel.svg'));
    const starEmptySrc = @json(asset('media/icons/star-empty-pixel.svg'));

    let currentIndex = 0;
    let score = 0;
    const isMatchQuiz = quizMode === "match" && questions[0]?.type === "match";
    const totalQuestions = isMatchQuiz ? (questions[0].items || []).length : questions.length;
    let cameraFallbackActive = false;
    let cameraLocked = false;
    let spellPicked = [];
    let spellLocked = false;
    let matchSelectedId = null;
    let matchSlowMode = false;
    let matchActiveVideo = null;
    const matchMatchedIds = new Set();
    const matchMissedIds = new Set();

    const questionCounter = document.getElementById("question-counter");
    const scoreCounterText = document.getElementById("score-counter-text");
    const quizProgressBar = document.getElementById("quiz-progress-bar");
    const questionTitle = document.getElementById("question-title");
    const fallbackNotice = document.getElementById("fallback-notice");
    const mediaStage = document.getElementById("media-stage");
    const mediaContainer = document.getElementById("media-container");
    const spellStageActions = document.getElementById("spell-stage-actions");
    const optionsContainer = document.getElementById("options-container");
    const questionCard = document.getElementById("question-card");
    const resultsCard = document.getElementById("results-card");

    const confirmBar = document.getElementById("quiz-confirm-bar");
    const confirmKikoImg = document.getElementById("confirm-kiko-img");
    const confirmBarTitle = document.getElementById("confirm-bar-title");
    const confirmBarSub = document.getElementById("confirm-bar-sub");
    const btnNextQuestion = document.getElementById("btn-next-question");

    const spellArea = document.getElementById("spell-area");
    const spellSlots = document.getElementById("spell-slots");
    const spellTiles = document.getElementById("spell-tiles");

    // Match UI refs
    const matchArea = document.getElementById("match-area");
    const matchLeftList = document.getElementById("match-left-list");
    const matchRightList = document.getElementById("match-right-list");
    const matchStageMedia = document.getElementById("match-stage-media");
    const matchFeedback = document.getElementById("match-feedback");
    const matchStatusStrip = document.getElementById("match-status-strip");
    const matchReplayBtn = document.getElementById("match-replay-btn");
    const matchSlowBtn = document.getElementById("match-slow-btn");

    // Camera UI refs
    const cameraArea = document.getElementById("camera-area");
    const cameraStepKicker = document.getElementById("camera-step-kicker");
    const cameraTargetWord = document.getElementById("camera-target-word");
    const cameraTargetMeaning = document.getElementById("camera-target-meaning");
    const cameraModePill = document.getElementById("camera-mode-pill");
    const cameraPlaceholderWord = document.getElementById("camera-placeholder-word");
    const quizStepBar = document.getElementById("quiz-step-bar");
    const hintDrawer = document.getElementById("camera-hint-drawer");
    const hintMedia = document.getElementById("camera-hint-media");
    const hintText = document.getElementById("camera-hint-text");
    const btnCloseHint = document.getElementById("btn-close-hint");
    const btnCameraSpeak = document.getElementById("btn-camera-speak");
    const btnStartCamera = document.getElementById("btn-quiz-start-camera");
    const btnToggleFace = document.getElementById("btn-quiz-toggle-face");
    const btnHint = document.getElementById("btn-quiz-hint");
    const btnSkip = document.getElementById("btn-quiz-skip");
    const btnFallbackChoice = document.getElementById("btn-quiz-fallback-choice");
    const cameraPlaceholder = document.getElementById("quiz-camera-placeholder");
    const cameraError = document.getElementById("quiz-camera-error");
    const faceHud = document.getElementById("quiz-face-hud");
    const aiStatus = document.getElementById("quiz-ai-status");
    const feedbackOverlay = document.getElementById("quiz-feedback-overlay");
    const feedbackText = document.getElementById("quiz-feedback-text");
    const confidencePct = document.getElementById("quiz-confidence-pct");
    const confidenceBar = document.getElementById("quiz-confidence-bar");

    let cameraController = null;

    function formatDynamicModeLabel(info) {
        if (!info) return "Mod Gerakan";
        if (info.mode === "steps") return "Mod Urutan Langkah";
        if (info.mode === "face") return "Mod Zon & Ekspresi Wajah";
        if (info.mode === "mirror") return "Mod Cermin";
        return "Mod Gerakan";
    }

    if (hasCameraQuestions) {
        const hasDynamicInQuiz = questions.some(q => q.type === "camera" && !q.is_static);
        cameraController = new QuizCameraController({
            datasetUrl,
            videoEl: document.getElementById("quiz-webcam"),
            canvasEl: document.getElementById("quiz-output-canvas"),
            hasDynamicQuestions: hasDynamicInQuiz,
            strictQuizMode: true,
            onStatus(text, tone) {
                if (!aiStatus) return;
                aiStatus.textContent = tone === "active" ? "Kamera Lancar" : (text || "Kamera Ditutup");
                aiStatus.className = "qgd-hud-pill" + (tone === "active" ? " is-ok" : (tone === "warn" ? " is-warn" : ""));
            },
            onFeedback(text, tone) {
                if (feedbackText) feedbackText.textContent = text || "Arahkan tangan anda ke dalam kotak kamera...";
                if (feedbackOverlay) {
                    feedbackOverlay.className = "qgd-cam-feedback" + (tone === "success" ? " is-success" : "");
                }
            },
            onConfidence(pct, label) {
                if (confidencePct) confidencePct.textContent = label;
                if (confidenceBar) {
                    confidenceBar.style.width = pct + "%";
                    confidenceBar.style.background = pct >= 85 ? "#15803d" : "#0369a1";
                }
            },
            onFaceHud({ visible, text, tone }) {
                if (!faceHud) return;
                faceHud.style.display = visible ? "inline-flex" : "none";
                faceHud.textContent = text;
                faceHud.className = "qgd-hud-pill" + (tone === "ok" ? " is-ok" : (tone === "warn" ? " is-warn" : ""));
            },
            onDynamicMode(info) {
                if (!cameraModePill) return;
                if (info) {
                    cameraModePill.textContent = formatDynamicModeLabel(info);
                }
            },
            onStepProgress(currentStep, stepNames) {
                renderStepBar(currentStep, stepNames);
            },
            onHoldHint() {
                window.Kiko?.say("Bagus! Tahan tangan awak sekejap lagi!", "happy", { openBubble: false, duration: 2200 });
            },
            onMatch() {
                handleCameraMatch();
            },
            onError(msg, meta) {
                if (!cameraError) return;
                if (msg) {
                    cameraError.textContent = msg;
                    cameraError.style.display = "block";
                    if (meta?.fallbackRecommended && btnFallbackChoice) {
                        btnFallbackChoice.classList.remove("qgd-btn--sky-outline");
                        btnFallbackChoice.classList.add("qgd-btn--emerald");
                    }
                } else {
                    cameraError.textContent = "";
                    cameraError.style.display = "none";
                }
            },
            onCameraStateChange({ state }) {
                if (state === "starting") {
                    if (btnStartCamera) {
                        btnStartCamera.disabled = true;
                        btnStartCamera.textContent = "Membuka Kamera...";
                    }
                } else if (state === "running") {
                    if (cameraPlaceholder) cameraPlaceholder.style.display = "none";
                    if (feedbackOverlay) feedbackOverlay.style.display = "block";
                    if (btnStartCamera) {
                        btnStartCamera.disabled = false;
                        btnStartCamera.innerHTML = '<i class="fa-solid fa-video" aria-hidden="true"></i><span>Buka Kamera AI</span>';
                    }
                } else {
                    if (cameraPlaceholder) cameraPlaceholder.style.display = "flex";
                    if (feedbackOverlay) feedbackOverlay.style.display = "none";
                    if (btnStartCamera) {
                        btnStartCamera.disabled = false;
                        btnStartCamera.innerHTML = '<i class="fa-solid fa-video" aria-hidden="true"></i><span>Buka Kamera AI</span>';
                    }
                }
            },
        });

        cameraController.preloadDataset();
    }

    function hideConfirmBar() {
        if (confirmBar) {
            confirmBar.classList.remove("is-open", "is-wrong");
        }
    }

    function showConfirmBar(isCorrect, title, subtitle) {
        window.SignCilikAudio?.playSfx?.(isCorrect ? "correct" : "wrong");
        if (!confirmBar) return;
        confirmBar.classList.toggle("is-wrong", !isCorrect);
        confirmBar.classList.add("is-open");
        if (confirmKikoImg) {
            confirmKikoImg.src = isCorrect ? kikoCelebrateSrc : kikoEncourageSrc;
        }
        if (confirmBarTitle) confirmBarTitle.textContent = title;
        if (confirmBarSub) confirmBarSub.textContent = subtitle;
        if (btnNextQuestion) {
            btnNextQuestion.className = "qgd-btn qgd-btn--pixel " + (isCorrect ? "qgd-btn--emerald" : "qgd-btn--danger");
            btnNextQuestion.innerHTML = currentIndex + 1 >= totalQuestions
                ? '<span>LIHAT KEPUTUSAN &rarr;</span>'
                : '<span>SOALAN SETERUSNYA &rarr;</span>';
            btnNextQuestion.focus();
        }
    }

    if (btnNextQuestion) {
        btnNextQuestion.addEventListener("click", () => {
            hideConfirmBar();
            currentIndex++;
            renderQuestion();
        });
    }

    function renderStepBar(currentStep, stepNames) {
        if (!quizStepBar) return;
        if (!stepNames || !stepNames.length) {
            quizStepBar.style.display = "none";
            quizStepBar.replaceChildren();
            return;
        }
        quizStepBar.style.display = "flex";
        const nodes = [];
        stepNames.forEach((name, idx) => {
            const pill = document.createElement("span");
            pill.className = "qgd-step-pill" + (idx < currentStep ? " is-done" : (idx === currentStep ? " is-active" : ""));
            pill.textContent = `${idx + 1}. ${name}`;
            nodes.push(pill);
            if (idx < stepNames.length - 1) {
                const arrow = document.createElement("span");
                arrow.style.color = "#64748b";
                arrow.style.fontWeight = "800";
                arrow.textContent = "→";
                nodes.push(arrow);
            }
        });
        quizStepBar.replaceChildren(...nodes);
    }

    function updateScoreBadge() {
        if (scoreCounterText) {
            scoreCounterText.textContent = "+" + (score * 10) + " XP";
        }
    }

    function closeHintDrawer() {
        if (hintDrawer) hintDrawer.style.display = "none";
        if (hintMedia) hintMedia.replaceChildren();
    }

    function openHintDrawer(q) {
        if (!hintDrawer || !hintMedia || !hintText) return;
        hintMedia.replaceChildren();
        if (q.video) {
            const vid = document.createElement("video");
            vid.src = /^https?:\/\//i.test(q.video) ? q.video : (assetBase + q.video);
            vid.autoplay = true;
            vid.loop = true;
            vid.muted = true;
            vid.playsInline = true;
            vid.controls = true;
            hintMedia.appendChild(vid);

            const slowBtn = document.createElement("button");
            slowBtn.type = "button";
            slowBtn.className = "qgd-btn qgd-btn--white";
            slowBtn.style.cssText = "min-block-size: 44px; margin-top: 8px; width: 100%; font-size: 0.86rem;";
            slowBtn.setAttribute("aria-pressed", "false");
            slowBtn.innerHTML = '<i class="fa-solid fa-gauge" aria-hidden="true"></i><span>Perlahan 0.5x</span>';
            let hintSlow = false;
            slowBtn.onclick = () => {
                hintSlow = !hintSlow;
                vid.playbackRate = hintSlow ? 0.5 : 1;
                slowBtn.setAttribute("aria-pressed", hintSlow ? "true" : "false");
                slowBtn.classList.toggle("is-active", hintSlow);
            };
            hintMedia.appendChild(slowBtn);
            hintMedia.style.display = "flex";
            hintMedia.style.flexDirection = "column";
        } else if (q.image) {
            const img = document.createElement("img");
            img.src = assetBase + q.image;
            img.alt = "Panduan isyarat " + q.word;
            hintMedia.appendChild(img);
            hintMedia.style.display = "flex";
        } else {
            hintMedia.style.display = "none";
        }
        hintText.textContent = q.instructions || ("Tiru gerakan isyarat " + q.word + " di hadapan kamera.");
        hintDrawer.style.display = "block";
    }

    let stageSlowMode = false;

    function wireStageVideoControls(q, { showSpeak = false } = {}) {
        const speakBtn = document.getElementById("spell-speak");
        const replayBtn = document.getElementById("spell-replay");
        const slowBtn = document.getElementById("stage-slow-btn");
        const hasVideo = Boolean(q && q.video);

        if (speakBtn) {
            speakBtn.style.display = showSpeak ? "inline-flex" : "none";
            speakBtn.onclick = () => speak(q.display || q.word, true);
        }
        if (replayBtn) {
            replayBtn.style.display = (hasVideo || showSpeak) ? "inline-flex" : "none";
            replayBtn.onclick = () => {
                const vid = mediaContainer.querySelector("video");
                if (vid) {
                    vid.currentTime = 0;
                    vid.playbackRate = stageSlowMode ? 0.5 : 1;
                    vid.play().catch(() => {});
                } else if (showSpeak) {
                    speak(q.display || q.word, true);
                }
            };
        }
        if (slowBtn) {
            slowBtn.style.display = hasVideo ? "inline-flex" : "none";
            slowBtn.setAttribute("aria-pressed", stageSlowMode ? "true" : "false");
            slowBtn.classList.toggle("is-active", stageSlowMode);
            slowBtn.onclick = () => {
                stageSlowMode = !stageSlowMode;
                slowBtn.setAttribute("aria-pressed", stageSlowMode ? "true" : "false");
                slowBtn.classList.toggle("is-active", stageSlowMode);
                const vid = mediaContainer.querySelector("video");
                if (vid) {
                    vid.playbackRate = stageSlowMode ? 0.5 : 1;
                }
            };
        }
        if (spellStageActions) {
            spellStageActions.classList.toggle("is-visible", hasVideo || showSpeak);
        }
    }

    function renderMediaBox(q) {
        mediaContainer.replaceChildren();
        if (q.video) {
            const vid = document.createElement("video");
            vid.src = /^https?:\/\//i.test(q.video) ? q.video : (assetBase + q.video);
            vid.autoplay = true;
            vid.loop = true;
            vid.muted = true;
            vid.playsInline = true;
            vid.playbackRate = stageSlowMode ? 0.5 : 1;
            vid.addEventListener("loadeddata", () => {
                vid.playbackRate = stageSlowMode ? 0.5 : 1;
            }, { once: true });
            mediaContainer.appendChild(vid);
        } else if (q.image) {
            const img = document.createElement("img");
            img.src = assetBase + q.image;
            img.alt = "Gambar isyarat";
            mediaContainer.appendChild(img);
        } else {
            const txt = document.createElement("div");
            txt.className = "qgd-media-fallback-word";
            txt.textContent = q.display || q.word;
            mediaContainer.appendChild(txt);
        }
    }

    function renderSpelling(q) {
        hideConfirmBar();
        cameraArea.style.display = "none";
        if (matchArea) matchArea.style.display = "none";
        mediaStage.style.display = "block";
        if (spellStageActions) spellStageActions.classList.add("is-visible");
        optionsContainer.style.display = "none";
        spellArea.style.display = "block";
        fallbackNotice.style.display = "none";
        spellPicked = [];
        spellLocked = false;

        const hasMedia = q.video || q.image;
        questionTitle.textContent = hasMedia
            ? "Eja perkataan bagi isyarat ini" + (q.meaning_en ? " (" + q.meaning_en + ")" : "")
            : "Eja perkataan ini: " + q.display;
        speak(hasMedia ? "Eja perkataan ini" : q.display);

        spellTiles.replaceChildren();
        q.tiles.forEach((ch, i) => {
            const b = document.createElement("button");
            b.type = "button";
            b.className = "qgd-spell-tile spell-tile";
            b.textContent = ch;
            b.dataset.idx = String(i);
            b.onclick = () => {
                if (spellLocked || spellPicked.length >= q.word.length) return;
                spellPicked.push({ ch, idx: i });
                b.disabled = true;
                drawSlots(q);
            };
            spellTiles.appendChild(b);
        });

        const speakBtn = document.getElementById("spell-speak");
        const replayBtn = document.getElementById("spell-replay");
        wireStageVideoControls(q, { showSpeak: true });
        document.getElementById("spell-undo").onclick = () => {
            if (spellLocked || !spellPicked.length) return;
            const last = spellPicked.pop();
            const tile = spellTiles.querySelector('[data-idx="' + last.idx + '"]');
            if (tile) tile.disabled = false;
            drawSlots(q);
        };
        document.getElementById("spell-check").onclick = () => checkSpelling(q);
        drawSlots(q);
    }

    function drawSlots(q, state) {
        spellSlots.replaceChildren();
        for (let i = 0; i < q.word.length; i++) {
            const s = document.createElement("div");
            const hasVal = Boolean(spellPicked[i]);
            s.className = "qgd-spell-slot spell-slot"
                + (hasVal && !state ? " is-filled" : "")
                + (state ? " " + state : "");
            s.textContent = hasVal ? spellPicked[i].ch : "";
            spellSlots.appendChild(s);
        }
    }

    function checkSpelling(q) {
        if (spellLocked) return;
        if (spellPicked.length < q.word.length) {
            window.Kiko?.encourage("Lengkapkan semua huruf dahulu ya!", { duration: 1200 });
            return;
        }
        spellLocked = true;
        spellTiles.querySelectorAll(".spell-tile").forEach(b => { b.disabled = true; });
        const answer = spellPicked.map(p => p.ch).join("");
        if (answer === q.word) {
            drawSlots(q, "ok");
            score++;
            updateScoreBadge();
            speak("Betul! " + q.word.split("").join(" "));
            window.Kiko?.celebrate("Hebat! Ejaan \"" + q.word + "\" betul!", { duration: 1500 });
            showConfirmBar(true, "Ejaan Tepat! +10 XP", "Hebat! Ejaan \"" + q.word + "\" betul sepenuhnya.");
        } else {
            drawSlots(q, "bad");
            speak("Ejaan yang betul ialah " + q.word.split("").join(" "));
            window.Kiko?.encourage("Hampir! Ejaan sebenar ialah \"" + q.word + "\".", { duration: 1500 });
            showConfirmBar(false, "Hampir Tepat!", "Ejaan yang betul ialah \"" + q.word + "\". Jom teruskan!");
        }
    }

    function renderChoice(q, isFallback = false) {
        hideConfirmBar();
        cameraArea.style.display = "none";
        spellArea.style.display = "none";
        if (matchArea) matchArea.style.display = "none";
        mediaStage.style.display = "block";
        optionsContainer.style.display = "grid";
        fallbackNotice.style.display = isFallback ? "block" : "none";
        questionTitle.textContent = "Apakah isyarat yang ditunjukkan di bawah?";

        renderMediaBox(q);
        wireStageVideoControls(q, { showSpeak: false });

        optionsContainer.replaceChildren();
        (q.options || []).forEach((opt, idx) => {
            const btn = document.createElement("button");
            btn.type = "button";
            btn.className = "qgd-option-card option-btn";
            btn.dataset.value = opt;

            const badge = document.createElement("span");
            badge.className = "qgd-option-num";
            badge.textContent = String(idx + 1);

            const txt = document.createElement("span");
            txt.className = "qgd-option-text";
            txt.textContent = opt;

            btn.appendChild(badge);
            btn.appendChild(txt);
            btn.onclick = () => selectAnswer(btn, opt, q.word);
            optionsContainer.appendChild(btn);
        });
    }

    function renderCameraQuestion(q) {
        hideConfirmBar();
        if (cameraFallbackActive || !cameraController) {
            renderChoice(q, true);
            return;
        }

        cameraLocked = false;
        closeHintDrawer();
        fallbackNotice.style.display = "none";
        mediaStage.style.display = "none";
        optionsContainer.style.display = "none";
        spellArea.style.display = "none";
        if (matchArea) matchArea.style.display = "none";
        cameraArea.style.display = "flex";

        questionTitle.textContent = "Tunjukkan isyarat BIM ini di hadapan kamera";
        if (cameraStepKicker) {
            cameraStepKicker.textContent = "SOALAN " + (currentIndex + 1) + "/" + totalQuestions + " · TUNJUKKAN ISYARAT BIM DI KAMERA";
        }
        cameraTargetWord.textContent = q.word;
        cameraTargetMeaning.textContent = q.meaning_en && q.meaning_en !== q.word ? q.meaning_en : "Tunjukkan di hadapan kamera AI";
        cameraPlaceholderWord.textContent = q.word;
        cameraModePill.textContent = q.is_static ? "Mod Statik" : "Mod Gerakan";

        if (confidenceBar) {
            confidenceBar.style.width = "0%";
            confidenceBar.style.background = "#0369a1";
        }
        if (confidencePct) confidencePct.textContent = "0%";

        cameraController.setTarget(q);

        speak("Tunjukkan isyarat bagi " + q.word);
        window.Kiko?.say(
            cameraController.webcamRunning
                ? "Sekarang cuba tunjukkan isyarat \"" + q.word + "\" pada kamera!"
                : "Masa untuk cabaran kamera! Hidupkan kamera dan tunjukkan isyarat \"" + q.word + "\"!",
            "coach",
            { openBubble: false, duration: 4000 }
        );
    }

    function handleCameraMatch() {
        const q = questions[currentIndex];
        if (!q || cameraLocked) return;
        cameraLocked = true;
        closeHintDrawer();

        score++;
        updateScoreBadge();
        if (confidenceBar) {
            confidenceBar.style.width = "100%";
            confidenceBar.style.background = "#15803d";
        }
        if (confidencePct) confidencePct.textContent = "100%";

        speak("Betul! Isyarat " + q.word + " tepat!");
        window.Kiko?.celebrate(
            "Yeay! Isyarat \"" + q.word + "\" sangat tepat!",
            { duration: 1600 }
        );

        const nextIsCamera = questions[currentIndex + 1]?.type === "camera" && !cameraFallbackActive;
        if (nextIsCamera) {
            cameraController?.pauseEvaluation();
        } else {
            cameraController?.stopCamera();
        }

        setTimeout(() => {
            currentIndex++;
            renderQuestion();
        }, 2400);
    }

    function renderMatchStage(item) {
        if (!matchStageMedia) return;
        matchStageMedia.replaceChildren();
        matchActiveVideo = null;

        if (!item) return;

        if (item.video) {
            const vid = document.createElement("video");
            vid.src = assetBase + item.video;
            vid.autoplay = true;
            vid.loop = true;
            vid.muted = true;
            vid.playsInline = true;
            vid.className = "qgd-match-video";
            vid.playbackRate = matchSlowMode ? 0.5 : 1;
            vid.addEventListener("loadedmetadata", () => {
                vid.playbackRate = matchSlowMode ? 0.5 : 1;
            });
            matchActiveVideo = vid;
            matchStageMedia.appendChild(vid);
        } else if (item.image) {
            const img = document.createElement("img");
            img.src = assetBase + item.image;
            img.alt = "Isyarat " + item.slot;
            img.className = "qgd-match-img";
            matchStageMedia.appendChild(img);
        } else {
            const fallback = document.createElement("div");
            fallback.className = "qgd-match-fallback";
            const badge = document.createElement("span");
            badge.className = "qgd-match-fallback__tag";
            badge.textContent = "Isyarat #" + item.slot;
            const label = document.createElement("div");
            label.className = "qgd-match-fallback__label";
            label.textContent = item.label || ("Isyarat " + item.slot);
            fallback.appendChild(badge);
            fallback.appendChild(label);
            matchStageMedia.appendChild(fallback);
        }
    }

    function renderMatchBoard(q) {
        hideConfirmBar();
        const items = q.items || [];
        const options = q.options || [];

        cameraArea.style.display = "none";
        spellArea.style.display = "none";
        mediaStage.style.display = "none";
        optionsContainer.style.display = "none";
        fallbackNotice.style.display = "none";
        if (matchArea) matchArea.style.display = "flex";

        questionTitle.textContent = "Padankan setiap isyarat BIM dengan perkataan yang tepat";

        const selectLeft = (id) => {
            if (matchMatchedIds.has(id)) return;
            matchSelectedId = id;
            const chosen = items.find(it => it.id === id);
            renderMatchStage(chosen);
            refreshLeftButtons();
        };

        const updateMatchHud = (customMsg = null, isWarn = false) => {
            questionCounter.textContent = "Pasangan " + matchMatchedIds.size + " / " + items.length;
            if (quizProgressBar && items.length > 0) {
                const pct = Math.max(12, Math.round((matchMatchedIds.size / items.length) * 100));
                quizProgressBar.style.width = pct + "%";
            }
            if (matchFeedback) {
                matchFeedback.textContent = customMsg
                    || (matchMatchedIds.size + " daripada " + items.length + " pasangan sudah tepat · Tiada had nyawa");
            }
            if (matchStatusStrip) {
                matchStatusStrip.classList.toggle("is-warn", isWarn);
            }
            updateScoreBadge();
        };

        const refreshLeftButtons = () => {
            if (!matchLeftList) return;
            matchLeftList.querySelectorAll(".qgd-match-card").forEach(btn => {
                const id = Number(btn.dataset.id);
                const isMatched = matchMatchedIds.has(id);
                const isSelected = !isMatched && id === matchSelectedId;
                btn.classList.toggle("is-selected", isSelected);
                btn.classList.toggle("is-matched", isMatched);
                btn.disabled = isMatched;
                btn.setAttribute("aria-pressed", isSelected ? "true" : "false");
                const statusEl = btn.querySelector(".qgd-match-card__status");
                if (statusEl) {
                    statusEl.textContent = isMatched ? "Padan ✓" : (isSelected ? "Dipilih" : "Tonton");
                }
            });
        };

        if (matchLeftList) {
            matchLeftList.replaceChildren();
            items.forEach(item => {
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "qgd-match-card";
                btn.dataset.id = String(item.id);

                const lead = document.createElement("span");
                lead.className = "qgd-match-card__lead";
                const title = document.createElement("span");
                title.textContent = "Isyarat " + item.slot;
                const sub = document.createElement("span");
                sub.className = "qgd-match-card__sub";
                sub.textContent = item.is_static ? "Isyarat statik" : "Isyarat gerakan";
                lead.appendChild(title);
                lead.appendChild(sub);

                const status = document.createElement("span");
                status.className = "qgd-match-card__status";
                status.textContent = "Tonton";

                btn.appendChild(lead);
                btn.appendChild(status);
                btn.addEventListener("click", () => selectLeft(item.id));
                matchLeftList.appendChild(btn);
            });
        }

        if (matchRightList) {
            matchRightList.replaceChildren();
            options.forEach(opt => {
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "qgd-match-word";
                btn.dataset.id = String(opt.id);

                const wordEl = document.createElement("span");
                wordEl.textContent = opt.word;
                btn.appendChild(wordEl);

                btn.addEventListener("click", () => {
                    if (matchMatchedIds.has(opt.id) || matchSelectedId === null) return;

                    if (opt.id === matchSelectedId) {
                        matchMatchedIds.add(opt.id);
                        if (!matchMissedIds.has(opt.id)) {
                            score++;
                        }
                        btn.classList.remove("is-wrong");
                        btn.classList.add("is-matched");
                        btn.disabled = true;
                        wordEl.textContent = "✓ " + opt.word;
                        window.SignCilikAudio?.playSfx?.("correct");
                        speak("Betul! " + opt.word);
                        window.Kiko?.celebrate("Hebat! Pasangan \"" + opt.word + "\" tepat!", { duration: 1400 });

                        const nextItem = items.find(it => !matchMatchedIds.has(it.id));
                        matchSelectedId = nextItem ? nextItem.id : null;
                        refreshLeftButtons();
                        updateMatchHud(
                            matchMatchedIds.size + " daripada " + items.length + " pasangan sudah tepat · Tiada had nyawa",
                            false
                        );

                        if (nextItem) {
                            renderMatchStage(nextItem);
                        } else {
                            setTimeout(() => finishQuiz(), 1800);
                        }
                    } else {
                        matchMissedIds.add(matchSelectedId);
                        btn.classList.add("is-wrong");
                        updateMatchHud(
                            "Belum tepat — tonton semula isyarat di tengah dan cuba lagi · Tiada had nyawa",
                            true
                        );
                        window.SignCilikAudio?.playSfx?.("wrong");
                        window.Kiko?.encourage("Cuba perhatikan video isyarat sekali lagi ya!", { duration: 1300 });
                        setTimeout(() => btn.classList.remove("is-wrong"), 600);
                    }
                });

                matchRightList.appendChild(btn);
            });
        }

        if (matchReplayBtn) {
            matchReplayBtn.onclick = () => {
                if (matchActiveVideo) {
                    matchActiveVideo.currentTime = 0;
                    matchActiveVideo.play().catch(() => {});
                }
            };
        }

        if (matchSlowBtn) {
            matchSlowBtn.onclick = () => {
                matchSlowMode = !matchSlowMode;
                matchSlowBtn.setAttribute("aria-pressed", matchSlowMode ? "true" : "false");
                matchSlowBtn.classList.toggle("is-active", matchSlowMode);
                if (matchActiveVideo) {
                    matchActiveVideo.playbackRate = matchSlowMode ? 0.5 : 1;
                }
            };
        }

        if (items.length > 0) {
            selectLeft(items[0].id);
        }
        updateMatchHud();
    }

    function renderQuestion() {
        if (isMatchQuiz) {
            renderMatchBoard(questions[0]);
            return;
        }

        if (currentIndex >= totalQuestions) {
            finishQuiz();
            return;
        }

        const q = questions[currentIndex];
        questionCounter.textContent = "Soalan " + (currentIndex + 1) + " / " + totalQuestions;
        if (quizProgressBar && totalQuestions > 0) {
            quizProgressBar.style.width = Math.round(((currentIndex + 1) / totalQuestions) * 100) + "%";
        }

        if (q.type === "camera") {
            renderCameraQuestion(q);
            return;
        }

        if (cameraController?.webcamRunning) {
            cameraController.stopCamera();
        }

        if (currentIndex > 0) {
            window.Kiko?.say(
                "Soalan ke-" + (currentIndex + 1) + "! Perhatikan isyarat ini baik-baik ya!",
                "coach",
                { openBubble: false }
            );
        }

        if (q.type === "spell") {
            renderMediaBox(q);
            renderSpelling(q);
            return;
        }

        renderChoice(q, false);
    }

    function selectAnswer(btn, selected, correct) {
        const allBtns = optionsContainer.querySelectorAll(".option-btn");
        allBtns.forEach(b => { b.disabled = true; });

        const labelSpan = btn.querySelector(".qgd-option-text");
        if (selected.toUpperCase() === correct.toUpperCase()) {
            btn.classList.add("option-correct");
            if (labelSpan) labelSpan.textContent = "✓ " + (btn.dataset.value || selected);
            score++;
            updateScoreBadge();
            speak("Betul!");
            window.Kiko?.celebrate(
                "Yeay! Tepat sekali! Jawapan \"" + correct + "\" memang betul!",
                { duration: 1500 }
            );
            showConfirmBar(true, "Tepat sekali! +10 XP", "Jawapan \"" + correct + "\" betul! Teruskan usaha anda.");
        } else {
            btn.classList.add("option-wrong");
            if (labelSpan) labelSpan.textContent = "✕ " + (btn.dataset.value || selected);
            speak("Jawapan yang betul ialah " + correct);
            window.Kiko?.encourage(
                "Hampir tepat! Jawapan sebenar ialah \"" + correct + "\". Cuba soalan seterusnya ya!",
                { duration: 1500 }
            );
            allBtns.forEach(b => {
                const raw = b.dataset.value || "";
                if (raw.toUpperCase() === correct.toUpperCase()) {
                    b.classList.add("option-correct");
                    const sp = b.querySelector(".qgd-option-text");
                    if (sp) sp.textContent = "✓ " + raw;
                }
            });
            showConfirmBar(false, "Cuba lagi di soalan seterusnya!", "Jawapan yang tepat ialah \"" + correct + "\".");
        }
    }

    // Wire camera controls
    if (btnStartCamera) {
        btnStartCamera.addEventListener("click", () => {
            cameraController?.startCamera();
        });
    }

    if (btnCameraSpeak) {
        btnCameraSpeak.addEventListener("click", () => {
            const q = questions[currentIndex];
            if (q) speak(q.word, true);
        });
    }

    if (btnToggleFace) {
        btnToggleFace.addEventListener("click", () => {
            if (!cameraController) return;
            const enabled = cameraController.toggleFaceAi();
            btnToggleFace.classList.toggle("is-active", enabled);
            btnToggleFace.setAttribute("aria-pressed", enabled ? "true" : "false");
            const lbl = btnToggleFace.querySelector("span");
            if (lbl) lbl.textContent = enabled ? "AI Wajah: Aktif" : "AI Wajah: Ditutup";
        });
    }

    if (btnHint) {
        btnHint.addEventListener("click", () => {
            const q = questions[currentIndex];
            if (!q) return;
            if (hintDrawer && hintDrawer.style.display === "block") {
                closeHintDrawer();
            } else {
                openHintDrawer(q);
            }
        });
    }

    if (btnCloseHint) {
        btnCloseHint.addEventListener("click", closeHintDrawer);
    }

    if (btnSkip) {
        btnSkip.addEventListener("click", () => {
            if (cameraLocked) return;
            cameraLocked = true;
            closeHintDrawer();
            window.Kiko?.encourage("Tidak mengapa, jom cuba soalan seterusnya!", { duration: 1200 });

            const nextIsCamera = questions[currentIndex + 1]?.type === "camera" && !cameraFallbackActive;
            if (nextIsCamera) {
                cameraController?.pauseEvaluation();
            } else {
                cameraController?.stopCamera();
            }

            setTimeout(() => {
                currentIndex++;
                renderQuestion();
            }, 500);
        });
    }

    if (btnFallbackChoice) {
        btnFallbackChoice.addEventListener("click", () => {
            if (cameraLocked) return;
            closeHintDrawer();
            cameraFallbackActive = true;
            cameraController?.stopCamera();
            const q = questions[currentIndex];
            if (q) {
                renderChoice(q, true);
            }
        });
    }

    async function finishQuiz() {
        hideConfirmBar();
        cameraController?.stopCamera();
        closeHintDrawer();
        questionCard.style.display = "none";
        resultsCard.style.display = "block";
        if (quizProgressBar) quizProgressBar.style.width = "100%";

        const ratio = totalQuestions > 0 ? score / totalQuestions : 0;
        let starCount = 0;
        if (ratio >= 0.8) {
            starCount = 3;
            document.getElementById("results-title").textContent = "Tahniah! Luar Biasa!";
        } else if (ratio >= 0.5) {
            starCount = 2;
            document.getElementById("results-title").textContent = "Tahniah! Hebat Sekali!";
        } else if (ratio > 0) {
            starCount = 1;
            document.getElementById("results-title").textContent = "Bagus! Teruskan Berlatih";
        } else {
            document.getElementById("results-title").textContent = "Cuba Lagi Ya!";
        }

        const starsVis = document.getElementById("results-stars-visual");
        if (starsVis) {
            starsVis.replaceChildren();
            for (let i = 1; i <= 3; i++) {
                const img = document.createElement("img");
                img.src = i <= starCount ? starGoldSrc : starEmptySrc;
                img.alt = "";
                img.width = 46;
                img.height = 46;
                img.className = "qgd-results-star";
                starsVis.appendChild(img);
            }
        }

        document.getElementById("results-stars").textContent = starCount + " / 3 Bintang";
        document.getElementById("results-stat-score").textContent = score + " / " + totalQuestions;
        document.getElementById("results-stat-stars").textContent = starCount + " / 3";
        document.getElementById("results-stat-xp").textContent = "+" + (score * 10) + " XP";
        document.getElementById("results-score-text").textContent = isMatchQuiz
            ? ("Anda memadankan " + score + " daripada " + totalQuestions + " pasangan dengan tepat pada cubaan pertama.")
            : ("Anda menjawab " + score + " daripada " + totalQuestions + " soalan dengan tepat.");

        window.SignCilikAudio?.playSfx?.("complete");
        speak("Tahniah! Anda dapat " + starCount + " bintang!");
        window.Kiko?.celebrate(
            "Tahniah tamatkan kuiz! Awak dapat " + score + "/" + totalQuestions + " betul!",
            { stars: starCount, duration: 7000 }
        );

        try {
            const resp = await fetch(submitUrl, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content"),
                    "Accept": "application/json",
                },
                body: JSON.stringify({ score, total: totalQuestions, mode: quizMode }),
            });
            const data = await resp.json();
            if (data.success && data.total_stars !== undefined) {
                const navStar = document.getElementById("nav-star-count");
                if (navStar) navStar.textContent = data.total_stars;
            }
        } catch (e) {
            console.error("Gagal menyimpan skor kuiz:", e);
        }
    }

    function speak(text, manual = false) {
        window.SignCilikAudio?.speak(text, { manual });
    }

    renderQuestion();
</script>
@endpush
@endsection
