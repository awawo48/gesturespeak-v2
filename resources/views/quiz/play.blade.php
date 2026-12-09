@extends('layouts.app', ['title' => 'Main '.$title.' - Sign Cilik'])

@section('content')
{{-- Consistent Portal Murid Navigation --}}
<nav class="student-portal-nav" aria-label="Navigasi Portal Murid">
    <a href="{{ route('learn.hub') }}" class="student-portal-nav__link">
        <x-sc-icon name="abjad-nombor" :size="18" />
        <span>Belajar</span>
    </a>
    <a href="{{ route('quiz.index') }}" class="student-portal-nav__link is-active" aria-current="page">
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

<div class="top-action-bar" style="margin-bottom: var(--space-4);">
    <a href="{{ route('quiz.index') }}" class="btn btn-outline">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Berhenti Kuiz
    </a>

    <div style="display: flex; gap: var(--space-4); align-items: center; flex-wrap: wrap;">
        <span id="question-counter" class="pixel-code" style="color: var(--text-dark);">
            Soalan 1 / {{ count($questions) }}
        </span>
        <span class="star-pill quiz-xp-pill" id="score-counter">
            <x-sc-icon name="xp-kilat" :size="18" />
            <span id="score-counter-text">0 Mata</span>
        </span>
    </div>
</div>

<div class="quiz-card" id="quiz-area">
    {{-- VISUAL PROGRESS BAR (Immediate Feedback) --}}
    <div style="margin-bottom: var(--space-5);" aria-label="Kemajuan kuiz">
        <div class="progress-track" style="height: 14px;">
            <div id="quiz-progress-bar" class="progress-fill" style="width: {{ count($questions) > 0 ? round(100 / count($questions)) : 100 }}%;"></div>
        </div>
    </div>

    {{-- QUESTIONS CONTAINER --}}
    <div id="question-card">
        <h1 id="question-title" style="font-size: clamp(1.2rem, 2.2vw, 1.5rem); color: var(--text-muted); margin-bottom: var(--space-4);">
            Apakah isyarat yang ditunjukkan di bawah?
        </h1>

        <div id="fallback-notice" class="quiz-fallback-notice" role="status">
            Mod pilihan jawapan digunakan kerana kamera tidak aktif.
        </div>

        {{-- MEDIA DISPLAY (Choice & Spelling) --}}
        <div id="media-stage" class="pixel-stage" style="margin-bottom: var(--space-5);">
            <span class="pixel-corner pixel-corner--tl" aria-hidden="true"></span>
            <span class="pixel-corner pixel-corner--tr" aria-hidden="true"></span>
            <span class="pixel-corner pixel-corner--bl" aria-hidden="true"></span>
            <span class="pixel-corner pixel-corner--br" aria-hidden="true"></span>
            <div id="media-container" style="max-height: 260px; min-height: 200px; display: flex; align-items: center; justify-content: center; background: #f8fafc; border-radius: var(--radius-md); overflow: hidden; border: 2px solid var(--border-light);">
                {{-- Injected dynamically by JS --}}
            </div>
        </div>

        <div class="options-grid" id="options-container">
            {{-- Option buttons injected dynamically by JS --}}
        </div>

        {{-- SPELLING AREA --}}
        <div id="spell-area" style="display: none;">
            <div id="spell-slots" class="spell-slots"></div>
            <div id="spell-tiles" class="spell-tiles"></div>
            <div style="display: flex; gap: var(--space-3); justify-content: center; margin-top: var(--space-5); flex-wrap: wrap;">
                <button type="button" class="btn btn-outline" id="spell-speak">
                    <i class="fa-solid fa-volume-high" aria-hidden="true"></i> Dengar Sebutan
                </button>
                <button type="button" class="btn btn-outline" id="spell-undo">
                    <i class="fa-solid fa-delete-left" aria-hidden="true"></i> Padam
                </button>
                <button type="button" class="btn btn-quiz-primary" id="spell-check">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Semak Ejaan
                </button>
            </div>
        </div>

        {{-- PADAN PASANGAN (MEJA KAD PASANGAN) AREA --}}
        <div id="match-area" class="quiz-match-area" style="display: none;">
            <div class="quiz-match-header">
                <span class="quiz-match-kicker">Meja Kad Pasangan</span>
                <p id="match-feedback" class="quiz-match-feedback" role="status" aria-live="polite">
                    Pilih satu isyarat di kiri, tonton video di tengah, kemudian pilih perkataan sepadan di kanan.
                </p>
            </div>

            <div class="quiz-match-board">
                {{-- Column 1: Pick BIM Sign --}}
                <div class="quiz-match-col" aria-label="Pilih isyarat BIM">
                    <h2 class="quiz-match-col__title">1. Pilih Isyarat BIM</h2>
                    <div id="match-left-list" class="quiz-match-list"></div>
                </div>

                {{-- Column 2: Watch Sign Video/Image + Replay & Slow 0.5x --}}
                <div class="quiz-match-col quiz-match-col--stage" aria-label="Tonton isyarat BIM">
                    <h2 class="quiz-match-col__title">2. Tonton Isyarat</h2>
                    <div id="match-stage-media" class="quiz-match-stage-media"></div>
                    <div class="quiz-match-stage-controls">
                        <button type="button" id="match-replay-btn" class="btn btn-outline quiz-match-ctrl-btn">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Ulang</span>
                        </button>
                        <button type="button" id="match-slow-btn" class="btn btn-outline quiz-match-ctrl-btn" aria-pressed="false">
                            <i class="fa-solid fa-gauge" aria-hidden="true"></i>
                            <span>Perlahan 0.5x</span>
                        </button>
                    </div>
                </div>

                {{-- Column 3: Pick Matching Word --}}
                <div class="quiz-match-col" aria-label="Pilih perkataan sepadan">
                    <h2 class="quiz-match-col__title">3. Pilih Perkataan</h2>
                    <div id="match-right-list" class="quiz-match-list"></div>
                </div>
            </div>
        </div>

        {{-- AI CAMERA SIGN CHALLENGE AREA --}}
        <div id="camera-area" style="display: none;">
            <div class="quiz-camera-prompt">
                <div class="quiz-camera-prompt__lead">
                    <x-sc-icon name="kamera-ai" :size="40" />
                    <div style="min-width: 0;">
                        <div class="quiz-camera-prompt__word" id="camera-target-word">-</div>
                        <div class="quiz-camera-prompt__meta" id="camera-target-meaning"></div>
                    </div>
                </div>
                <div class="quiz-camera-prompt__actions">
                    <span class="quiz-camera-mode-pill" id="camera-mode-pill">Mod Statik</span>
                    <button type="button" class="btn btn-outline quiz-audio-btn" id="btn-camera-speak">
                        <i class="fa-solid fa-volume-high" aria-hidden="true"></i> Sebut
                    </button>
                </div>
            </div>

            <div id="quiz-step-bar" class="quiz-step-bar" aria-live="polite"></div>

            {{-- OPTIONAL HINT DRAWER (Child-friendly: full point still awarded) --}}
            <div id="camera-hint-drawer" class="quiz-hint-drawer">
                <div class="quiz-hint-drawer__head">
                    <span class="quiz-hint-drawer__title">
                        <i class="fa-solid fa-lightbulb" aria-hidden="true" style="color: var(--secondary-text);"></i>
                        Panduan isyarat
                    </span>
                    <button type="button" class="btn btn-outline quiz-hint-close-btn" id="btn-close-hint">
                        Tutup
                    </button>
                </div>
                <div id="camera-hint-media" class="quiz-hint-drawer__media"></div>
                <p id="camera-hint-text" style="margin: 0; font-size: 0.9rem; color: var(--text-dark);"></p>
            </div>

            {{-- CAMERA STUDIO BOX --}}
            <div class="camera-box quiz-camera-stage" id="quiz-camera-box">
                <video id="quiz-webcam" class="quiz-camera-video" autoplay muted playsinline style="display: none;"></video>
                <canvas id="quiz-output-canvas" class="quiz-camera-canvas"></canvas>

                <div class="pixel-reticle" aria-hidden="true">
                    <span class="pixel-corner pixel-corner--tl"></span>
                    <span class="pixel-corner pixel-corner--tr"></span>
                    <span class="pixel-corner pixel-corner--bl"></span>
                    <span class="pixel-corner pixel-corner--br"></span>
                    <div class="pixel-cam-hud">
                        <span class="pixel-bars"><i></i><i></i><i></i><i></i></span>
                        <span class="pixel-hud-label">AI BIM | KUIZ KAMERA</span>
                    </div>
                </div>

                <div class="quiz-camera-hud-top">
                    <div id="quiz-face-hud" class="quiz-hud-pill" style="display: none;">Wajah: Memuat AI...</div>
                    <div id="quiz-ai-status" class="quiz-hud-pill" style="margin-left: auto;">Kamera Ditutup</div>
                </div>

                <div id="quiz-camera-placeholder" class="quiz-camera-placeholder">
                    <div style="margin-bottom: 12px;">
                        <x-sc-icon name="kamera-ai" :size="52" />
                    </div>
                    <div style="font-weight: 700; font-size: 1.05rem; margin-bottom: 6px;">
                        Sedia untuk tunjukkan isyarat?
                    </div>
                    <p style="font-size: 0.9rem; color: #e2e8f0; margin: 0 auto 16px;">
                        Hidupkan kamera dan tunjukkan isyarat <strong id="camera-placeholder-word"></strong> ke arah skrin.
                    </p>
                    <div id="quiz-camera-error" class="quiz-camera-error" role="alert"></div>
                    <div style="display: flex; justify-content: center; gap: 8px; flex-wrap: wrap;">
                        <button type="button" class="btn btn-accent btn-kid" id="btn-quiz-start-camera">
                            <i class="fa-solid fa-video" aria-hidden="true"></i> Buka Kamera AI
                        </button>
                    </div>
                </div>

                <div id="quiz-feedback-overlay" class="quiz-camera-feedback" role="status" aria-live="polite">
                    <span id="quiz-feedback-text">Arahkan tangan anda ke dalam kotak kamera...</span>
                </div>
            </div>

            {{-- CONFIDENCE TELEMETRY BAR --}}
            <div class="quiz-camera-telemetry">
                <div class="quiz-camera-telemetry__row">
                    <span>Ketepatan padanan AI</span>
                    <span id="quiz-confidence-pct" class="quiz-camera-telemetry__pct">0%</span>
                </div>
                <div class="progress-track" style="height: 14px;">
                    <div id="quiz-confidence-bar" class="progress-fill" style="width: 0%; background: var(--secondary-light);"></div>
                </div>
            </div>

            {{-- KID-FRIENDLY CAMERA CONTROLS --}}
            <div class="quiz-camera-controls">
                <button type="button" id="btn-quiz-toggle-face" class="quiz-camera-toggle is-active" aria-pressed="true">
                    <i class="fa-solid fa-face-smile" aria-hidden="true"></i> AI Wajah
                </button>
                <button type="button" id="btn-quiz-hint" class="btn btn-outline">
                    <i class="fa-solid fa-lightbulb" aria-hidden="true"></i> Lihat Petunjuk
                </button>
                <button type="button" id="btn-quiz-skip" class="btn btn-outline">
                    <i class="fa-solid fa-forward-step" aria-hidden="true"></i> Langkau Soalan
                </button>
                <button type="button" id="btn-quiz-fallback-choice" class="btn btn-outline">
                    <i class="fa-solid fa-list-check" aria-hidden="true"></i> Jawab Tanpa Kamera
                </button>
            </div>
        </div>
    </div>

    {{-- RESULTS CARD (HIDDEN AT START) --}}
    <div id="results-card" style="display: none; padding: var(--space-4) 0;">
        <div style="margin-bottom: var(--space-3);" id="results-icon" aria-hidden="true">
            <x-sc-icon name="trofi" :size="68" />
        </div>
        <h2 style="font-size: 2rem; margin-bottom: var(--space-2);" id="results-title">Tahniah</h2>
        <div id="results-stars" class="pixel-code" style="font-size: 1.5rem; margin-bottom: var(--space-3); color: var(--primary);">3 / 3 Bintang</div>
        <p style="font-size: 1.1rem; color: var(--text-muted); margin-bottom: var(--space-6);" id="results-score-text">
            Anda menjawab 5 daripada 5 soalan dengan tepat.
        </p>

        <div style="display: flex; justify-content: center; gap: var(--space-4); flex-wrap: wrap;">
            <a href="{{ $replayUrl }}" class="btn btn-quiz-primary btn-kid">
                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Main Lagi
            </a>
            <a href="{{ route('quiz.index') }}" class="btn btn-outline btn-kid">
                <i class="fa-solid fa-trophy" aria-hidden="true"></i> Senarai Kuiz
            </a>
        </div>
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
    const optionsContainer = document.getElementById("options-container");
    const questionCard = document.getElementById("question-card");
    const resultsCard = document.getElementById("results-card");

    const spellArea = document.getElementById("spell-area");
    const spellSlots = document.getElementById("spell-slots");
    const spellTiles = document.getElementById("spell-tiles");

    // Match UI refs
    const matchArea = document.getElementById("match-area");
    const matchLeftList = document.getElementById("match-left-list");
    const matchRightList = document.getElementById("match-right-list");
    const matchStageMedia = document.getElementById("match-stage-media");
    const matchFeedback = document.getElementById("match-feedback");
    const matchReplayBtn = document.getElementById("match-replay-btn");
    const matchSlowBtn = document.getElementById("match-slow-btn");

    // Camera UI refs
    const cameraArea = document.getElementById("camera-area");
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
                aiStatus.textContent = text;
                aiStatus.className = "quiz-hud-pill" + (tone === "active" ? " is-ok" : (tone === "warn" ? " is-warn" : ""));
            },
            onFeedback(text, tone) {
                if (feedbackText) feedbackText.textContent = text;
                if (feedbackOverlay) {
                    feedbackOverlay.className = "quiz-camera-feedback" + (tone === "success" ? " is-success" : "");
                }
            },
            onConfidence(pct, label) {
                if (confidencePct) confidencePct.textContent = label;
                if (confidenceBar) {
                    confidenceBar.style.width = pct + "%";
                    confidenceBar.style.background = pct >= 85 ? "var(--pixel-green)" : "var(--secondary-light)";
                }
            },
            onFaceHud({ visible, text, tone }) {
                if (!faceHud) return;
                faceHud.style.display = visible ? "inline-flex" : "none";
                faceHud.textContent = text;
                faceHud.className = "quiz-hud-pill" + (tone === "ok" ? " is-ok" : (tone === "warn" ? " is-warn" : ""));
            },
            onDynamicMode(info) {
                if (!cameraModePill) return;
                if (info) {
                    cameraModePill.textContent = info.label;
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
                        btnFallbackChoice.classList.remove("btn-outline");
                        btnFallbackChoice.classList.add("btn-accent");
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
                        btnStartCamera.innerHTML = '<i class="fa-solid fa-video" aria-hidden="true"></i> Buka Kamera AI';
                    }
                } else {
                    if (cameraPlaceholder) cameraPlaceholder.style.display = "block";
                    if (feedbackOverlay) feedbackOverlay.style.display = "none";
                    if (btnStartCamera) {
                        btnStartCamera.disabled = false;
                        btnStartCamera.innerHTML = '<i class="fa-solid fa-video" aria-hidden="true"></i> Buka Kamera AI';
                    }
                }
            },
        });

        // Preload AI dataset in background while student answers initial choice questions
        cameraController.preloadDataset();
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
            pill.className = "quiz-step-pill" + (idx < currentStep ? " is-done" : (idx === currentStep ? " is-active" : ""));
            pill.textContent = `${idx + 1}. ${name}`;
            nodes.push(pill);
            if (idx < stepNames.length - 1) {
                const arrow = document.createElement("span");
                arrow.style.color = "var(--text-muted)";
                arrow.style.fontWeight = "700";
                arrow.textContent = "→";
                nodes.push(arrow);
            }
        });
        quizStepBar.replaceChildren(...nodes);
    }

    function updateScoreBadge() {
        if (scoreCounterText) {
            scoreCounterText.textContent = score + " Mata";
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
            vid.src = assetBase + q.video;
            vid.autoplay = true;
            vid.loop = true;
            vid.muted = true;
            vid.playsInline = true;
            vid.controls = true;
            hintMedia.appendChild(vid);
            hintMedia.style.display = "flex";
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

    function renderMediaBox(q) {
        mediaContainer.replaceChildren();
        if (q.video) {
            const vid = document.createElement("video");
            vid.src = assetBase + q.video;
            vid.autoplay = true;
            vid.loop = true;
            vid.muted = true;
            vid.playsInline = true;
            vid.style.maxHeight = "250px";
            vid.style.width = "auto";
            mediaContainer.appendChild(vid);
        } else if (q.image) {
            const img = document.createElement("img");
            img.src = assetBase + q.image;
            img.alt = "Gambar isyarat";
            img.style.maxHeight = "200px";
            img.style.objectFit = "contain";
            mediaContainer.appendChild(img);
        } else {
            const txt = document.createElement("div");
            txt.textContent = q.word;
            txt.style.fontSize = "4.5rem";
            txt.style.fontFamily = "var(--font-display)";
            txt.style.color = "var(--primary)";
            mediaContainer.appendChild(txt);
        }
    }

    function renderSpelling(q) {
        cameraArea.style.display = "none";
        if (matchArea) matchArea.style.display = "none";
        mediaStage.style.display = "";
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
            b.className = "spell-tile";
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

        document.getElementById("spell-speak").onclick = () => speak(q.display || q.word);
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
            s.className = "spell-slot" + (state ? " " + state : "");
            s.textContent = spellPicked[i] ? spellPicked[i].ch : "";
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
        } else {
            drawSlots(q, "bad");
            speak("Ejaan yang betul ialah " + q.word.split("").join(" "));
            window.Kiko?.encourage("Hampir! Ejaan sebenar ialah \"" + q.word + "\".", { duration: 1500 });
        }
        setTimeout(() => { currentIndex++; renderQuestion(); }, 1800);
    }

    function renderChoice(q, isFallback = false) {
        cameraArea.style.display = "none";
        spellArea.style.display = "none";
        if (matchArea) matchArea.style.display = "none";
        mediaStage.style.display = "";
        optionsContainer.style.display = "";
        fallbackNotice.style.display = isFallback ? "block" : "none";
        questionTitle.textContent = "Apakah isyarat yang ditunjukkan di bawah?";

        renderMediaBox(q);

        optionsContainer.replaceChildren();
        (q.options || []).forEach(opt => {
            const btn = document.createElement("button");
            btn.type = "button";
            btn.className = "option-btn";
            btn.dataset.value = opt;
            btn.textContent = opt;
            btn.onclick = () => selectAnswer(btn, opt, q.word);
            optionsContainer.appendChild(btn);
        });
    }

    function renderCameraQuestion(q) {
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
        cameraArea.style.display = "block";

        questionTitle.textContent = "Tunjukkan isyarat ini menggunakan kamera";
        cameraTargetWord.textContent = q.word;
        cameraTargetMeaning.textContent = q.meaning_en && q.meaning_en !== q.word ? q.meaning_en : "Tunjukkan di hadapan kamera AI";
        cameraPlaceholderWord.textContent = q.word;
        cameraModePill.textContent = q.is_static ? "Mod Statik (Pegun)" : "Mod Dinamik (Gerakan)";

        if (confidenceBar) {
            confidenceBar.style.width = "0%";
            confidenceBar.style.background = "var(--secondary-light)";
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
            confidenceBar.style.background = "var(--pixel-green)";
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
        }, 1600);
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
            vid.className = "quiz-match-video";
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
            img.className = "quiz-match-img";
            matchStageMedia.appendChild(img);
        } else {
            const fallback = document.createElement("div");
            fallback.className = "quiz-match-fallback";
            const badge = document.createElement("span");
            badge.className = "quiz-match-fallback__tag";
            badge.textContent = "Isyarat #" + item.slot;
            const label = document.createElement("div");
            label.className = "quiz-match-fallback__label";
            label.textContent = item.label || ("Isyarat " + item.slot);
            fallback.appendChild(badge);
            fallback.appendChild(label);
            matchStageMedia.appendChild(fallback);
        }
    }

    function renderMatchBoard(q) {
        const items = q.items || [];
        const options = q.options || [];

        cameraArea.style.display = "none";
        spellArea.style.display = "none";
        mediaStage.style.display = "none";
        optionsContainer.style.display = "none";
        fallbackNotice.style.display = "none";
        if (matchArea) matchArea.style.display = "block";

        questionTitle.textContent = "Padankan setiap isyarat BIM dengan perkataan yang tepat";

        const selectLeft = (id) => {
            if (matchMatchedIds.has(id)) return;
            matchSelectedId = id;
            const chosen = items.find(it => it.id === id);
            renderMatchStage(chosen);
            refreshLeftButtons();
        };

        const updateMatchHud = () => {
            questionCounter.textContent = "Pasangan " + matchMatchedIds.size + " / " + items.length;
            if (quizProgressBar && items.length > 0) {
                const pct = Math.max(12, Math.round((matchMatchedIds.size / items.length) * 100));
                quizProgressBar.style.width = pct + "%";
            }
            updateScoreBadge();
        };

        const refreshLeftButtons = () => {
            if (!matchLeftList) return;
            matchLeftList.querySelectorAll(".quiz-match-card").forEach(btn => {
                const id = Number(btn.dataset.id);
                const isMatched = matchMatchedIds.has(id);
                const isSelected = !isMatched && id === matchSelectedId;
                btn.classList.toggle("is-selected", isSelected);
                btn.classList.toggle("is-matched", isMatched);
                btn.disabled = isMatched;
                btn.setAttribute("aria-pressed", isSelected ? "true" : "false");
                const statusEl = btn.querySelector(".quiz-match-card__status");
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
                btn.className = "quiz-match-card";
                btn.dataset.id = String(item.id);

                const lead = document.createElement("span");
                lead.className = "quiz-match-card__lead";
                const title = document.createElement("span");
                title.className = "quiz-match-card__title";
                title.textContent = "Isyarat " + item.slot;
                const sub = document.createElement("span");
                sub.className = "quiz-match-card__sub";
                sub.textContent = item.is_static ? "Isyarat statik" : "Isyarat gerakan";
                lead.appendChild(title);
                lead.appendChild(sub);

                const status = document.createElement("span");
                status.className = "quiz-match-card__status";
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
                btn.className = "quiz-match-word-btn";
                btn.dataset.id = String(opt.id);

                const wordEl = document.createElement("span");
                wordEl.className = "quiz-match-word-btn__word";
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
                        if (matchFeedback) {
                            matchFeedback.textContent = "Tepat! \"" + opt.word + "\" berjaya dipadankan.";
                            matchFeedback.className = "quiz-match-feedback is-ok";
                        }
                        speak("Betul! " + opt.word);
                        window.Kiko?.celebrate("Hebat! Pasangan \"" + opt.word + "\" tepat!", { duration: 1400 });

                        const nextItem = items.find(it => !matchMatchedIds.has(it.id));
                        matchSelectedId = nextItem ? nextItem.id : null;
                        refreshLeftButtons();
                        updateMatchHud();

                        if (nextItem) {
                            renderMatchStage(nextItem);
                        } else {
                            setTimeout(() => finishQuiz(), 900);
                        }
                    } else {
                        matchMissedIds.add(matchSelectedId);
                        btn.classList.add("is-wrong");
                        if (matchFeedback) {
                            matchFeedback.textContent = "Belum tepat — tonton semula isyarat di tengah dan cuba lagi.";
                            matchFeedback.className = "quiz-match-feedback is-warn";
                        }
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

        if (selected.toUpperCase() === correct.toUpperCase()) {
            btn.classList.add("option-correct");
            btn.textContent = "✔ " + (btn.dataset.value || btn.textContent);
            score++;
            updateScoreBadge();
            speak("Betul!");
            window.Kiko?.celebrate(
                "Yeay! Tepat sekali! Jawapan \"" + correct + "\" memang betul!",
                { duration: 1500 }
            );
        } else {
            btn.classList.add("option-wrong");
            btn.textContent = "✖ " + (btn.dataset.value || btn.textContent);
            speak("Jawapan yang betul ialah " + correct);
            window.Kiko?.encourage(
                "Hampir tepat! Jawapan sebenar ialah \"" + correct + "\". Cuba soalan seterusnya ya!",
                { duration: 1500 }
            );
            allBtns.forEach(b => {
                const raw = b.dataset.value || b.textContent;
                if (raw.toUpperCase() === correct.toUpperCase()) {
                    b.classList.add("option-correct");
                    b.textContent = "✔ " + raw;
                }
            });
        }

        setTimeout(() => {
            currentIndex++;
            renderQuestion();
        }, 1500);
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
            if (q) speak(q.word);
        });
    }

    if (btnToggleFace) {
        btnToggleFace.addEventListener("click", () => {
            if (!cameraController) return;
            const enabled = cameraController.toggleFaceAi();
            btnToggleFace.classList.toggle("is-active", enabled);
            btnToggleFace.setAttribute("aria-pressed", enabled ? "true" : "false");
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
            }, 600);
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
        cameraController?.stopCamera();
        closeHintDrawer();
        questionCard.style.display = "none";
        resultsCard.style.display = "block";
        if (quizProgressBar) quizProgressBar.style.width = "100%";

        const ratio = totalQuestions > 0 ? score / totalQuestions : 0;
        let starCount = 0;
        if (ratio >= 0.8) {
            starCount = 3;
            document.getElementById("results-title").textContent = "Luar Biasa!";
        } else if (ratio >= 0.5) {
            starCount = 2;
            document.getElementById("results-title").textContent = "Hebat Sekali!";
        } else if (ratio > 0) {
            starCount = 1;
            document.getElementById("results-title").textContent = "Bagus! Teruskan Berlatih";
        } else {
            document.getElementById("results-title").textContent = "Cuba Lagi Ya!";
        }

        document.getElementById("results-stars").textContent = starCount + " / 3 Bintang";
        document.getElementById("results-score-text").textContent = isMatchQuiz
            ? ("Anda memadankan " + score + " daripada " + totalQuestions + " pasangan dengan tepat pada cubaan pertama.")
            : ("Anda menjawab " + score + " daripada " + totalQuestions + " soalan dengan tepat.");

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

    function speak(text) {
        if (window.Kiko && typeof window.Kiko.speak === "function") {
            window.Kiko.speak(text);
            return;
        }
        if (!("speechSynthesis" in window)) return;
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = "ms-MY";
        utter.rate = 0.95;
        window.speechSynthesis.speak(utter);
    }

    // Start Question 1
    renderQuestion();
</script>
@endpush
@endsection
