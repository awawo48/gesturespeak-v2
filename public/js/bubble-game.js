import {
    computeRoundStars,
    createGameSession,
    evaluateGeometricHand,
} from "./bubble-game-core.js";
import {
    DynamicGestureEngine,
    HandMotionTracker,
    KnnClassifier,
    MotionSegmenter,
    buildFeatureVector,
    buildMultimodalVector,
    evaluateFaceSignBoost,
    extractFaceContext,
    extractPoseContext,
    isHandOnlyLabel,
    selectHandsOrder,
} from "./gesture-ai.js";

const HAND_CONNECTIONS = [
    [0, 1], [1, 2], [2, 3], [3, 4],
    [0, 5], [5, 6], [6, 7], [7, 8],
    [5, 9], [9, 10], [10, 11], [11, 12],
    [9, 13], [13, 14], [14, 15], [15, 16],
    [13, 17], [17, 18], [18, 19], [19, 20], [0, 17],
];

const normKey = s => String(s || "").trim().toUpperCase().replace(/\s+/g, "_");

function createRetroAudio() {
    let ctx = null;
    let muted = localStorage.getItem("sc_game_muted") === "1";

    const ensureCtx = () => {
        if (muted) return null;
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return null;
        if (!ctx) ctx = new AudioCtx();
        if (ctx.state === "suspended") ctx.resume().catch(() => {});
        return ctx;
    };

    const tone = (freqStart, freqEnd, durSec, type = "square", gainPeak = 0.08, delaySec = 0) => {
        const ac = ensureCtx();
        if (!ac) return;
        const t0 = ac.currentTime + delaySec;
        const osc = ac.createOscillator();
        const gain = ac.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freqStart, t0);
        if (freqEnd !== freqStart) {
            osc.frequency.exponentialRampToValueAtTime(Math.max(40, freqEnd), t0 + durSec);
        }
        gain.gain.setValueAtTime(0.001, t0);
        gain.gain.linearRampToValueAtTime(gainPeak, t0 + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.001, t0 + durSec);
        osc.connect(gain);
        gain.connect(ac.destination);
        osc.start(t0);
        osc.stop(t0 + durSec + 0.02);
    };

    return {
        isMuted: () => muted,
        toggleMute() {
            muted = !muted;
            localStorage.setItem("sc_game_muted", muted ? "1" : "0");
            return muted;
        },
        playPew: () => tone(780, 240, 0.14, "square", 0.07),
        playPop: () => {
            tone(520, 880, 0.11, "triangle", 0.09, 0.04);
            tone(880, 1175, 0.12, "square", 0.06, 0.12);
        },
        playBounce: () => tone(210, 310, 0.13, "triangle", 0.06),
        playHurt: () => {
            tone(260, 120, 0.14, "sawtooth", 0.08);
            tone(160, 90, 0.16, "square", 0.06, 0.09);
        },
        playGameOver: () => {
            [392, 349.23, 311.13, 261.63].forEach((f, idx) => {
                tone(f, f * 0.94, 0.18, "sawtooth", 0.07, idx * 0.14);
            });
        },
        playVictory: () => {
            [523.25, 659.25, 783.99, 1046.5].forEach((f, idx) => {
                tone(f, f, 0.16, "square", 0.07, idx * 0.12);
            });
        },
    };
}

function speakMalay(text, isMuted = false) {
    if (!text || isMuted) return;
    if (window.Kiko && typeof window.Kiko.speak === "function") {
        window.Kiko.speak(text);
        return;
    }
    if (!("speechSynthesis" in window)) return;
    window.speechSynthesis.cancel();
    const utter = new SpeechSynthesisUtterance(text);
    utter.lang = "ms-MY";
    utter.rate = 0.92;
    utter.pitch = 1.08;
    window.speechSynthesis.speak(utter);
}

export async function initBubbleGame(config) {
    const stageCanvas = document.getElementById("bubble-stage-canvas");
    if (!stageCanvas) return;
    const ctx = stageCanvas.getContext("2d");

    const startOverlay = document.getElementById("game-start-overlay");
    const btnStart = document.getElementById("btn-start-game");
    const camErrorEl = document.getElementById("game-cam-error");
    const loadingNoteEl = document.getElementById("game-loading-note");

    const hudPoppedEl = document.getElementById("hud-popped-count");
    const hudSegmentsEl = document.getElementById("hud-segments");
    const hudLivesEl = document.getElementById("hud-lives");
    const hudComboEl = document.getElementById("hud-combo");
    const hudScoreEl = document.getElementById("hud-score");
    const btnPause = document.getElementById("btn-pause-toggle");
    const btnSound = document.getElementById("btn-sound-toggle");

    const pipContainer = document.getElementById("pip-container");
    const pipVideo = document.getElementById("pip-webcam");
    const pipCanvas = document.getElementById("pip-canvas");
    const pipCtx = pipCanvas ? pipCanvas.getContext("2d") : null;
    const pipStatusEl = document.getElementById("pip-ai-status");
    const pipDetectedEl = document.getElementById("pip-detected-label");
    const pipHoldFill = document.getElementById("pip-hold-fill");
    const btnPipSize = document.getElementById("btn-pip-size");
    const btnPipHint = document.getElementById("btn-pip-hint");

    const hintCard = document.getElementById("pip-hint-card");
    const hintWordEl = document.getElementById("hint-word");
    const hintCountdownEl = document.getElementById("hint-countdown");
    const hintInstrEl = document.getElementById("hint-instructions");
    const hintImgEl = document.getElementById("hint-img");
    const hintVideoEl = document.getElementById("hint-video");
    const btnCloseHint = document.getElementById("btn-close-hint");
    const btnSwapBubble = document.getElementById("btn-swap-bubble");

    const victoryDialog = document.getElementById("game-victory-dialog");
    const victoryStarsEl = document.getElementById("victory-stars-row");
    const victoryMsgEl = document.getElementById("victory-message");
    const victoryScoreEl = document.getElementById("victory-score");
    const victoryComboEl = document.getElementById("victory-combo");

    const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const audio = createRetroAudio();
    const pool = Array.isArray(config.pool) ? config.pool : [];
    const poolKeySet = new Set(pool.map(s => normKey(s.ai_key)));
    const hasDynamicInPool = pool.some(s => !s.is_static);

    const session = createGameSession({
        pool,
        totalBubbles: 10,
        maxActive: 3,
        maxLives: 3,
        holdDurationMs: 750,
        baseFallSpeed: config.stage === "huruf" ? 28 : (config.stage === "nombor" ? 25 : 22),
    });

    const knn = new KnnClassifier(5);
    const motionTracker = new HandMotionTracker(30);
    const segmenter = new MotionSegmenter();
    const dynamicEngine = new DynamicGestureEngine({ audience: "student" });

    const loadSprite = src => {
        const img = new Image();
        if (src) img.src = src;
        return img;
    };
    const isSpriteReady = img => Boolean(img && img.complete && img.naturalWidth > 0);

    const avatarIdleImg = loadSprite(config.assets?.avatarIdle);
    const avatarSideImg = loadSprite(config.assets?.avatarSide || config.assets?.avatarIdle);
    const avatarMoveImg = loadSprite(config.assets?.avatarMove);
    const avatarBackImg = loadSprite(config.assets?.avatarBack || config.assets?.avatarIdle);
    const avatarFireImg = loadSprite(config.assets?.avatarFire);
    const bubbleStaticImg = loadSprite(config.assets?.bubbleStatic);
    const bubbleLockedImg = loadSprite(config.assets?.bubbleLocked);
    const bubbleDynamicImg = loadSprite(config.assets?.bubbleDynamic);
    const starWandImg = loadSprite(config.assets?.starWand || config.assets?.cannonTurret);
    const pixelCloudImg = loadSprite(config.assets?.pixelCloud);
    const birdUpImg = loadSprite(config.assets?.birdUp);
    const birdDownImg = loadSprite(config.assets?.birdDown);

    let cssW = 960;
    let cssH = 520;
    const isDesktopPip = false; // Camera & hint rail are docked flush on the right outside the canvas
    let avatarX = 340;
    let avatarFacing = 1;
    let avatarMoving = false;
    let activeStream = null;
    let handLandmarker = null;
    let faceLandmarker = null;
    let poseLandmarker = null;
    let running = false;
    let manualPaused = false;
    let submitting = false;
    let lastFrameMs = 0;
    let lastInferMs = 0;
    let auxFrameTick = 0;
    let latestFaceCtx = null;
    let latestPoseCtx = null;
    let prevPrimaryWrist = null;
    let fireUntilMs = 0;
    let recoilUntilMs = 0;
    let hurtUntilMs = 0;
    let aimAngle = -Math.PI / 2;
    let activeHintBubbleId = null;
    let hintAutoCloseTimer = null;
    let hintCountdownInterval = null;

    const lasers = [];
    const particles = [];
    const popRings = [];
    const popTexts = [];
    const clouds = [
        { x: 0.1, y: 36, w: 84, h: 34, speed: 7 },
        { x: 0.44, y: 68, w: 68, h: 28, speed: 5 },
        { x: 0.76, y: 28, w: 76, h: 30, speed: 6 },
    ];
    const birds = [
        { x: 0.16, y: 88, speed: 34, dir: 1, phase: 0, scale: 1 },
        { x: 0.62, y: 54, speed: 26, dir: -1, phase: 110, scale: 0.85 },
        { x: 0.38, y: 126, speed: 40, dir: 1, phase: 220, scale: 0.9 },
    ];
    const grassFlowers = [
        { x: 0.06, color: "#ffe942" },
        { x: 0.16, color: "#ffffff" },
        { x: 0.28, color: "#fb7185" },
        { x: 0.43, color: "#ffe942" },
        { x: 0.57, color: "#ffffff" },
        { x: 0.72, color: "#fb7185" },
        { x: 0.85, color: "#ffe942" },
        { x: 0.94, color: "#58caf3" },
    ];
    const nightStars = Array.from({ length: 28 }, (_, i) => ({
        x: ((i * 97) % 94) / 100 + 0.03,
        y: ((i * 53) % 68) / 100 + 0.05,
        size: i % 3 === 0 ? 4 : 2,
    }));

    const syncSoundBtn = () => {
        if (!btnSound) return;
        const m = audio.isMuted();
        btnSound.setAttribute("aria-pressed", m ? "true" : "false");
        btnSound.textContent = m ? "Bunyi: Senyap" : "Bunyi: Hidup";
    };
    syncSoundBtn();
    btnSound?.addEventListener("click", () => {
        const mutedNow = audio.toggleMute();
        if (mutedNow && "speechSynthesis" in window) {
            window.speechSynthesis.cancel();
        }
        syncSoundBtn();
    });

    const isHintOpen = () => Boolean(hintCard && !hintCard.hidden);
    const isGamePaused = () => running && (manualPaused || document.hidden || isHintOpen());

    const syncPauseBtn = () => {
        if (!btnPause) return;
        const pausedNow = manualPaused || isHintOpen();
        btnPause.setAttribute("aria-pressed", pausedNow ? "true" : "false");
        btnPause.textContent = pausedNow ? "Sambung" : "Jeda";
    };

    btnPause?.addEventListener("click", () => {
        if (!running) return;
        if (isHintOpen()) {
            renderHintCard(null);
            manualPaused = false;
        } else {
            manualPaused = !manualPaused;
        }
        syncPauseBtn();
    });

    document.addEventListener("visibilitychange", () => {
        if (document.hidden && running && !manualPaused) {
            manualPaused = true;
            syncPauseBtn();
        }
    });

    window.addEventListener("keydown", e => {
        if (!running || e.repeat || e.target?.matches?.("input, textarea, select")) return;
        if (e.key === "p" || e.key === "P") {
            manualPaused = !manualPaused;
            syncPauseBtn();
        }
    });

    const resizeStage = () => {
        const rect = stageCanvas.getBoundingClientRect();
        cssW = Math.max(320, Math.round(rect.width || stageCanvas.clientWidth || 800));
        cssH = Math.max(320, Math.round(rect.height || stageCanvas.clientHeight || 480));
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        stageCanvas.width = Math.round(cssW * dpr);
        stageCanvas.height = Math.round(cssH * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.imageSmoothingEnabled = false;
    };
    window.addEventListener("resize", resizeStage);
    resizeStage();

    btnPipSize?.addEventListener("click", () => {
        if (!pipContainer) return;
        const expanded = pipContainer.classList.toggle("is-expanded");
        stageCanvas.closest(".arcade-stage-box")?.classList.toggle("is-pip-expanded", expanded);
        btnPipSize.textContent = expanded ? "Kecilkan" : "Besarkan";
        resizeStage();
    });

    const clearHintTimers = () => {
        if (hintAutoCloseTimer) {
            clearTimeout(hintAutoCloseTimer);
            hintAutoCloseTimer = null;
        }
        if (hintCountdownInterval) {
            clearInterval(hintCountdownInterval);
            hintCountdownInterval = null;
        }
    };

    const renderHintCard = bubble => {
        if (!hintCard) return;
        clearHintTimers();
        if (!bubble) {
            hintCard.hidden = true;
            if (hintVideoEl) hintVideoEl.pause();
            activeHintBubbleId = null;
            syncPauseBtn();
            return;
        }
        activeHintBubbleId = bubble.id;
        hintCard.hidden = false;
        syncPauseBtn();
        if (hintWordEl) hintWordEl.textContent = `Sasaran: ${bubble.word}`;
        if (hintInstrEl) {
            hintInstrEl.textContent = "Tiru gaya ini";
        }
        if (hintVideoEl) {
            if (bubble.video) {
                hintVideoEl.src = bubble.video;
                hintVideoEl.hidden = false;
                hintVideoEl.play().catch(() => {});
            } else {
                hintVideoEl.pause();
                hintVideoEl.removeAttribute("src");
                hintVideoEl.hidden = true;
            }
        }
        if (hintImgEl) {
            if (!bubble.video && bubble.image) {
                hintImgEl.src = bubble.image;
                hintImgEl.hidden = false;
            } else {
                hintImgEl.hidden = true;
            }
        }
        if (btnSwapBubble) {
            btnSwapBubble.hidden = !bubble.canSwap;
        }

        let remainingSec = 5;
        if (hintCountdownEl) hintCountdownEl.textContent = `${remainingSec}s`;
        hintCountdownInterval = setInterval(() => {
            remainingSec -= 1;
            if (hintCountdownEl && remainingSec > 0) {
                hintCountdownEl.textContent = `${remainingSec}s`;
            }
        }, 1000);
        hintAutoCloseTimer = setTimeout(() => {
            renderHintCard(null);
        }, 5000);
    };

    const lowestActiveBubble = () => {
        const st = session.getState();
        if (st.activeBubbles.length === 0) return null;
        return [...st.activeBubbles].sort((a, b) => b.y - a.y)[0];
    };

    btnPipHint?.addEventListener("click", () => {
        if (!hintCard) return;
        if (!hintCard.hidden) {
            renderHintCard(null);
            return;
        }
        renderHintCard(lowestActiveBubble());
    });

    btnCloseHint?.addEventListener("click", () => renderHintCard(null));

    btnSwapBubble?.addEventListener("click", () => {
        if (!activeHintBubbleId) return;
        const res = session.swapBubble(activeHintBubbleId);
        if (res.swapped && res.bubble) {
            audio.playBounce();
            renderHintCard(res.bubble);
        }
    });

    const syncHud = () => {
        const st = session.getState();
        if (hudPoppedEl) hudPoppedEl.textContent = `${st.poppedCount} / ${st.totalBubbles}`;
        if (hudComboEl) hudComboEl.textContent = `${st.combo}x Kombo`;
        if (hudScoreEl) hudScoreEl.textContent = `+${st.score} XP`;
        if (hudLivesEl && config.assets?.heartFull && config.assets?.heartEmpty) {
            hudLivesEl.setAttribute("aria-label", `Nyawa: ${st.lives} daripada ${st.maxLives}`);
            hudLivesEl.innerHTML = "";
            for (let i = 1; i <= st.maxLives; i++) {
                const img = document.createElement("img");
                img.src = i <= st.lives ? config.assets.heartFull : config.assets.heartEmpty;
                img.alt = "";
                img.width = 20;
                img.height = 20;
                img.style.imageRendering = "pixelated";
                hudLivesEl.appendChild(img);
            }
        }
        if (hudSegmentsEl) {
            const children = hudSegmentsEl.children;
            for (let i = 0; i < children.length; i++) {
                children[i].className = i < st.poppedCount
                    ? "game-seg is-done"
                    : (i === st.poppedCount ? "game-seg is-now" : "game-seg");
            }
        }
        if (activeHintBubbleId) {
            const liveB = st.activeBubbles.find(b => b.id === activeHintBubbleId);
            if (!liveB) {
                renderHintCard(null);
            } else if (btnSwapBubble) {
                btnSwapBubble.hidden = !liveB.canSwap;
            }
        }
    };

    const setHoldBarRatio = ratio => {
        if (!pipHoldFill) return;
        const clamped = Math.max(0, Math.min(1, ratio));
        pipHoldFill.style.transform = `scaleX(${clamped})`;
    };

    const getAvatarRunwayBounds = () => {
        const minX = 56;
        const maxX = isDesktopPip
            ? Math.max(minX, Math.min(cssW * 0.64, cssW - 300))
            : Math.max(minX, cssW - 56);
        return { minX, maxX };
    };

    const triggerPopVisuals = (bubble, xpGained) => {
        const grassY = cssH - 46;
        const turretX = Math.round(avatarX + avatarFacing * 18);
        const turretY = grassY - 18;
        aimAngle = Math.atan2(bubble.y - turretY, bubble.x - turretX);
        const now = performance.now();
        fireUntilMs = now + 520;
        if (!prefersReducedMotion) {
            recoilUntilMs = now + 110;
        }

        lasers.push({ x1: turretX, y1: turretY - 14, x2: bubble.x, y2: bubble.y, ttl: 0.22, maxTtl: 0.22 });
        popTexts.push({ x: bubble.x, y: bubble.y - 6, text: `+${xpGained} XP`, ttl: 0.78 });

        if (!prefersReducedMotion) {
            popRings.push({ x: bubble.x, y: bubble.y, r: 16, maxR: Math.max(bubble.width * 0.58, 48), ttl: 0.26, maxTtl: 0.26 });
            const colors = ["#ffe942", "#58caf3", "#22c55e", "#ffffff"];
            for (let i = 0; i < 16; i++) {
                const ang = (Math.PI * 2 * i) / 16;
                const spd = 64 + (i % 3) * 38;
                particles.push({
                    x: bubble.x,
                    y: bubble.y,
                    vx: Math.cos(ang) * spd,
                    vy: Math.sin(ang) * spd - 26,
                    color: colors[i % colors.length],
                    size: i % 2 === 0 ? 6 : 4,
                    ttl: 0.46,
                });
            }
        }

        audio.playPew();
        audio.playPop();
        speakMalay(bubble.word, audio.isMuted());
        syncHud();
    };

    const loadDatasetAndModels = async () => {
        const datasetPromise = fetch(config.datasetUrl, { headers: { Accept: "application/json" } })
            .then(r => r.json())
            .then(data => {
                const filteredStatic = (data.samples || []).filter(s => poolKeySet.has(normKey(s.label)));
                knn.load(filteredStatic);
                if (hasDynamicInPool) {
                    const filteredSeq = (data.sequences || []).filter(s => poolKeySet.has(normKey(s.label)));
                    dynamicEngine.setTemplates(filteredSeq);
                }
            })
            .catch(err => console.warn("Dataset muat turun amaran:", err));

        const mod = await import("https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs");
        const fileset = await mod.FilesetResolver.forVisionTasks(
            "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm"
        );

        const createWithFallback = async (Cls, makeOpts) => {
            try {
                return await Cls.createFromOptions(fileset, makeOpts("GPU"));
            } catch {
                return await Cls.createFromOptions(fileset, makeOpts("CPU"));
            }
        };

        handLandmarker = await createWithFallback(mod.HandLandmarker, delegate => ({
            baseOptions: {
                modelAssetPath: "https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task",
                delegate,
            },
            runningMode: "VIDEO",
            numHands: hasDynamicInPool ? 2 : 1,
            minHandDetectionConfidence: 0.5,
            minTrackingConfidence: 0.5,
        }));

        if (hasDynamicInPool) {
            createWithFallback(mod.FaceLandmarker, delegate => ({
                baseOptions: {
                    modelAssetPath: "https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task",
                    delegate,
                },
                runningMode: "VIDEO",
                numFaces: 1,
                outputFaceBlendshapes: true,
                minFaceDetectionConfidence: 0.5,
                minTrackingConfidence: 0.5,
            })).then(fl => { faceLandmarker = fl; }).catch(() => {});

            createWithFallback(mod.PoseLandmarker, delegate => ({
                baseOptions: {
                    modelAssetPath: "https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_lite/float16/1/pose_landmarker_lite.task",
                    delegate,
                },
                runningMode: "VIDEO",
                numPoses: 1,
                minPoseDetectionConfidence: 0.45,
                minPosePresenceConfidence: 0.45,
                minTrackingConfidence: 0.45,
            })).then(pl => { poseLandmarker = pl; }).catch(() => {});
        }

        await datasetPromise;
    };

    const drawPipFrame = primaryHand => {
        if (!pipCtx || !pipCanvas || !pipVideo) return;
        const w = pipCanvas.width;
        const h = pipCanvas.height;
        pipCtx.save();
        pipCtx.clearRect(0, 0, w, h);
        pipCtx.translate(w, 0);
        pipCtx.scale(-1, 1);
        if (pipVideo.readyState >= 2) {
            pipCtx.drawImage(pipVideo, 0, 0, w, h);
        }
        if (primaryHand && primaryHand.length >= 21) {
            pipCtx.strokeStyle = "#58caf3";
            pipCtx.lineWidth = 2.5;
            for (const [a, b] of HAND_CONNECTIONS) {
                pipCtx.beginPath();
                pipCtx.moveTo(primaryHand[a].x * w, primaryHand[a].y * h);
                pipCtx.lineTo(primaryHand[b].x * w, primaryHand[b].y * h);
                pipCtx.stroke();
            }
            pipCtx.fillStyle = "#ffe942";
            for (const pt of primaryHand) {
                pipCtx.beginPath();
                pipCtx.arc(pt.x * w, pt.y * h, 3.2, 0, Math.PI * 2);
                pipCtx.fill();
            }
        }
        pipCtx.restore();
    };

    const runAiStep = nowMs => {
        if (!handLandmarker || !pipVideo || pipVideo.readyState < 2) return;
        const dtMs = Math.min(160, Math.max(30, nowMs - (lastInferMs || nowMs - 70)));
        lastInferMs = nowMs;

        const handRes = handLandmarker.detectForVideo(pipVideo, nowMs);
        const handsLm = handRes?.landmarks || [];
        const prevWristForVec = prevPrimaryWrist;
        const ordered = selectHandsOrder(handsLm, handRes?.handednesses || null, "Right", prevWristForVec);
        const primaryHand = ordered.primary;
        prevPrimaryWrist = primaryHand ? { x: primaryHand[0].x, y: primaryHand[0].y } : null;

        if (hasDynamicInPool && primaryHand) {
            auxFrameTick += 1;
            if (auxFrameTick % 3 === 0 && faceLandmarker) {
                const fRes = faceLandmarker.detectForVideo(pipVideo, nowMs);
                const faceLm = fRes?.faceLandmarks?.[0] || null;
                const blends = fRes?.faceBlendshapes?.[0]?.categories || null;
                latestFaceCtx = extractFaceContext(primaryHand, faceLm, blends);
            } else if (auxFrameTick % 3 === 1 && poseLandmarker) {
                const pRes = poseLandmarker.detectForVideo(pipVideo, nowMs);
                latestPoseCtx = extractPoseContext(pRes?.landmarks?.[0] || null);
            }
        }

        drawPipFrame(primaryHand);

        const st = session.getState();
        const activeStaticKeys = new Set(st.activeBubbles.filter(b => b.is_static).map(b => b.ai_key));
        const hasActiveDynamic = st.activeBubbles.some(b => !b.is_static);

        if (primaryHand) {
            motionTracker.push(primaryHand);
        }

        // 1. Dynamic sequence check when an active dynamic bubble is on stage
        if (hasActiveDynamic) {
            const vec146 = primaryHand
                ? buildMultimodalVector(handsLm, handRes?.handednesses || null, latestFaceCtx, latestPoseCtx, prevWristForVec)
                : null;
            const segRes = segmenter.pushFrame({
                frameVec: vec146,
                handsLm,
                primaryHand,
                faceContext: latestFaceCtx,
                timestampMs: nowMs,
            });
            if (segRes.state === "CAPTURING" && pipStatusEl) {
                pipStatusEl.textContent = "Merakam Gerakan...";
            } else if (segRes.event === "completed") {
                if (pipStatusEl) pipStatusEl.textContent = "AI BIM Aktif";
                const evalRes = dynamicEngine.evaluateClip({
                    mode: "open-set",
                    clipFrames: segRes.clip,
                    handsHistory: segRes.handsHistory,
                    faceHistory: segRes.faceHistory,
                    faceAiEnabled: Boolean(faceLandmarker),
                });
                if (evalRes.matched && evalRes.label) {
                    const key = normKey(evalRes.label);
                    const dynPop = session.applyDynamicDetection({
                        detectedKey: key,
                        confidence: evalRes.confidence || 75,
                    });
                    if (dynPop.poppedBubble) {
                        if (pipDetectedEl) pipDetectedEl.textContent = `Tepat: ${dynPop.poppedBubble.word}`;
                        triggerPopVisuals(dynPop.poppedBubble, dynPop.xpGained);
                        session.spawnUpToMax(cssW, isDesktopPip);
                        return;
                    }
                }
            }
        }

        // 2. Static bubble check
        let detectedKey = null;
        let confidence = 0;

        if (primaryHand && motionTracker.isStill(0.095) && activeStaticKeys.size > 0) {
            const isJMotion = Boolean(motionTracker.detectJMotion()?.matched);
            if (knn.size > 0) {
                const feat = buildFeatureVector(primaryHand, latestFaceCtx);
                const pred = knn.predict(feat, motionTracker, latestFaceCtx);
                const predKey = normKey(pred.label);
                if (predKey && activeStaticKeys.has(predKey) && pred.confidence >= 55) {
                    const boost = (!isHandOnlyLabel(predKey) && latestFaceCtx?.hasFace)
                        ? evaluateFaceSignBoost(predKey, latestFaceCtx)
                        : null;
                    if (!boost?.strictBlocked) {
                        detectedKey = predKey;
                        confidence = pred.confidence;
                    }
                }
            }

            if (!detectedKey) {
                const geom = evaluateGeometricHand(primaryHand, activeStaticKeys, isJMotion);
                if (geom.label) {
                    detectedKey = geom.label;
                    confidence = geom.confidence;
                }
            }
        }

        const staticRes = session.applyStaticDetection({ detectedKey, confidence, dtMs });
        if (staticRes.poppedBubble) {
            if (pipDetectedEl) pipDetectedEl.textContent = `Tepat: ${staticRes.poppedBubble.word} (${confidence}%)`;
            setHoldBarRatio(1);
            triggerPopVisuals(staticRes.poppedBubble, staticRes.xpGained);
            session.spawnUpToMax(cssW, isDesktopPip);
            return;
        }

        const afterState = session.getState();
        const locked = staticRes.lockedBubbleId
            ? afterState.activeBubbles.find(b => b.id === staticRes.lockedBubbleId)
            : null;

        if (locked) {
            const grassY = cssH - 46;
            const turretX = Math.round(avatarX + avatarFacing * 18);
            aimAngle = Math.atan2(locked.y - (grassY - 18), locked.x - turretX);
            const ratio = Math.min(1, locked.holdMs / 750);
            if (pipDetectedEl) pipDetectedEl.textContent = `Kunci: ${locked.word} (${confidence}%)`;
            setHoldBarRatio(ratio);
        } else {
            if (pipDetectedEl) {
                pipDetectedEl.textContent = primaryHand ? "Cari isyarat buih..." : "Tunjukkan tangan di kamera";
            }
            setHoldBarRatio(0);
        }
    };

    const drawPixelBox = (x, y, w, h, fill, stroke, lineW = 3) => {
        const rx = Math.round(x);
        const ry = Math.round(y);
        const rw = Math.round(w);
        const rh = Math.round(h);
        ctx.fillStyle = fill;
        ctx.fillRect(rx + 3, ry, rw - 6, rh);
        ctx.fillRect(rx, ry + 3, rw, rh - 6);
        ctx.strokeStyle = stroke;
        ctx.lineWidth = lineW;
        ctx.strokeRect(rx + 2, ry + 2, rw - 4, rh - 4);
    };

    const drawPixelTree = (cx, baseY, scale, pal) => {
        const px = Math.max(2, Math.round(scale * 4));
        const x = Math.round(cx);
        const y = Math.round(baseY);

        // Trunk with dark navy pixel outline
        ctx.fillStyle = "#16324f";
        ctx.fillRect(x - px - 2, y - px * 4, px * 2 + 4, px * 4);
        ctx.fillStyle = pal.trunk;
        ctx.fillRect(x - px, y - px * 4, px * 2, px * 4);
        ctx.fillStyle = pal.trunkShade;
        ctx.fillRect(x, y - px * 4, px, px * 4);

        // Stepped chunky 8-bit round canopy (outline -> shade -> base -> highlight)
        ctx.fillStyle = "#16324f";
        ctx.fillRect(x - px * 3 - 2, y - px * 8 - 2, px * 6 + 4, px * 4 + 4);
        ctx.fillRect(x - px * 2 - 2, y - px * 10 - 2, px * 4 + 4, px * 2 + 2);
        ctx.fillRect(x - px * 4 - 2, y - px * 7, px * 8 + 4, px * 3 + 2);

        ctx.fillStyle = pal.canopyShade;
        ctx.fillRect(x - px * 4, y - px * 7, px * 8, px * 3);
        ctx.fillRect(x - px * 3, y - px * 8, px * 6, px * 4);

        ctx.fillStyle = pal.canopy;
        ctx.fillRect(x - px * 4, y - px * 7, px * 7, px * 2);
        ctx.fillRect(x - px * 3, y - px * 8, px * 5, px * 3);
        ctx.fillRect(x - px * 2, y - px * 10, px * 4, px * 2);

        ctx.fillStyle = pal.canopyLight;
        ctx.fillRect(x - px * 2, y - px * 10, px * 2, px);
        ctx.fillRect(x - px * 3, y - px * 8, px * 2, px);
    };

    const drawPixelCottage = (x, baseY, pal) => {
        const rx = Math.round(x);
        const by = Math.round(baseY);
        const w = 68;
        const h = 38;
        const topY = by - h;

        // Chimney
        ctx.fillStyle = "#16324f";
        ctx.fillRect(rx + 46, topY - 26, 12, 18);
        ctx.fillStyle = pal.roofShade;
        ctx.fillRect(rx + 48, topY - 24, 8, 14);
        // Subtle chimney smoke pixels
        ctx.fillStyle = pal.smoke;
        ctx.fillRect(rx + 50, topY - 32, 6, 4);
        ctx.fillRect(rx + 54, topY - 38, 6, 4);

        // Stepped pitched roof
        const roofLayers = [
            { dx: -6, dy: -4, rw: w + 12, rh: 8 },
            { dx: -2, dy: -10, rw: w + 4, rh: 6 },
            { dx: 4, dy: -16, rw: w - 8, rh: 6 },
            { dx: 12, dy: -22, rw: w - 24, rh: 6 },
        ];
        ctx.fillStyle = "#16324f";
        for (const r of roofLayers) {
            ctx.fillRect(rx + r.dx - 2, topY + r.dy - 2, r.rw + 4, r.rh + 2);
        }
        for (let i = 0; i < roofLayers.length; i++) {
            const r = roofLayers[i];
            ctx.fillStyle = i % 2 === 0 ? pal.roof : pal.roofLight;
            ctx.fillRect(rx + r.dx, topY + r.dy, r.rw, r.rh);
        }

        // Wall body
        ctx.fillStyle = "#16324f";
        ctx.fillRect(rx - 2, topY + 2, w + 4, h - 2);
        ctx.fillStyle = pal.wall;
        ctx.fillRect(rx, topY + 4, w, h - 4);
        ctx.fillStyle = pal.wallShade;
        ctx.fillRect(rx, topY + 4, w, 4);

        // Door
        ctx.fillStyle = "#16324f";
        ctx.fillRect(rx + 26, by - 22, 16, 22);
        ctx.fillStyle = pal.door;
        ctx.fillRect(rx + 28, by - 20, 12, 20);
        ctx.fillStyle = "#ffe942";
        ctx.fillRect(rx + 36, by - 11, 2, 2);

        // Two cozy pixel windows
        const winXs = [rx + 8, rx + 48];
        for (const wx of winXs) {
            ctx.fillStyle = "#16324f";
            ctx.fillRect(wx - 2, by - 24, 14, 14);
            ctx.fillStyle = pal.window;
            ctx.fillRect(wx, by - 22, 10, 10);
            ctx.fillStyle = "#16324f";
            ctx.fillRect(wx + 4, by - 22, 2, 10);
            ctx.fillRect(wx, by - 18, 10, 2);
        }
    };

    const drawPixelFence = (startX, count, baseY, pal) => {
        const spacing = 16;
        const postW = 6;
        const postH = 16;
        const sx = Math.round(startX);
        const by = Math.round(baseY);
        const totalW = (count - 1) * spacing + postW;

        // Horizontal rails
        ctx.fillStyle = "#16324f";
        ctx.fillRect(sx - 2, by - 13, totalW + 4, 4);
        ctx.fillRect(sx - 2, by - 6, totalW + 4, 4);
        ctx.fillStyle = pal.fenceLight;
        ctx.fillRect(sx, by - 12, totalW, 2);
        ctx.fillRect(sx, by - 5, totalW, 2);

        // Vertical wooden posts
        for (let i = 0; i < count; i++) {
            const px = sx + i * spacing;
            ctx.fillStyle = "#16324f";
            ctx.fillRect(px - 1, by - postH - 2, postW + 2, postH + 2);
            ctx.fillStyle = pal.fence;
            ctx.fillRect(px, by - postH, postW, postH);
            ctx.fillStyle = pal.fenceLight;
            ctx.fillRect(px, by - postH, 2, postH - 2);
        }
    };

    const drawHorizonHills = grassY => {
        const isNight = config.stage === "campuran";
        const isWarm = config.stage === "nombor";

        const pal = isNight
            ? {
                farHill: "#173752",
                farHillTop: "#1f4766",
                nearHill: "#1e4b5e",
                nearHillTop: "#276175",
                canopy: "#225c58",
                canopyLight: "#2f7870",
                canopyShade: "#164042",
                trunk: "#5c3b24",
                trunkShade: "#422918",
                wall: "#334e6b",
                wallShade: "#243b54",
                roof: "#5c3a4f",
                roofLight: "#734b63",
                roofShade: "#402838",
                door: "#4a3020",
                window: "#ffe942",
                smoke: "rgba(226, 232, 240, 0.24)",
                fence: "#6b472b",
                fenceLight: "#855a38",
            }
            : (isWarm
                ? {
                    farHill: "#a7d798",
                    farHillTop: "#bfe4ad",
                    nearHill: "#72bf78",
                    nearHillTop: "#8ed48e",
                    canopy: "#48a868",
                    canopyLight: "#6fcf84",
                    canopyShade: "#2f7d4d",
                    trunk: "#9a6338",
                    trunkShade: "#6e421e",
                    wall: "#fff4de",
                    wallShade: "#e8d6b7",
                    roof: "#d96b43",
                    roofLight: "#eb835b",
                    roofShade: "#a84928",
                    door: "#8c5630",
                    window: "#fef08a",
                    smoke: "rgba(255, 255, 255, 0.72)",
                    fence: "#b57948",
                    fenceLight: "#d49b6a",
                }
                : {
                    farHill: "#8cd8a8",
                    farHillTop: "#a8e6be",
                    nearHill: "#5bc47d",
                    nearHillTop: "#7ad996",
                    canopy: "#39a864",
                    canopyLight: "#65cf87",
                    canopyShade: "#247a49",
                    trunk: "#9a6338",
                    trunkShade: "#6e421e",
                    wall: "#fff8eb",
                    wallShade: "#e6dcc8",
                    roof: "#e06d4f",
                    roofLight: "#f0876b",
                    roofShade: "#b34b32",
                    door: "#8c5630",
                    window: "#bfe9ff",
                    smoke: "rgba(255, 255, 255, 0.78)",
                    fence: "#b57948",
                    fenceLight: "#d49b6a",
                });

        // 1. Far stepped 8-bit rolling meadow hills
        const farHills = [
            { x: -0.02, w: 0.34, h: 52 },
            { x: 0.28, w: 0.38, h: 64 },
            { x: 0.62, w: 0.42, h: 56 },
        ];
        for (const h of farHills) {
            const hx = Math.round(h.x * cssW);
            const hw = Math.round(h.w * cssW);
            ctx.fillStyle = pal.farHill;
            ctx.fillRect(hx, grassY - Math.round(h.h * 0.55), hw, Math.round(h.h * 0.55));
            ctx.fillRect(hx + 16, grassY - Math.round(h.h * 0.8), Math.max(24, hw - 32), Math.round(h.h * 0.25));
            ctx.fillRect(hx + 34, grassY - h.h, Math.max(18, hw - 68), Math.round(h.h * 0.2));
            // Sunlit top rim
            ctx.fillStyle = pal.farHillTop;
            ctx.fillRect(hx + 34, grassY - h.h, Math.max(18, hw - 68), 4);
            ctx.fillRect(hx + 16, grassY - Math.round(h.h * 0.8), 18, 4);
        }

        // 2. Cozy village cottage on the right-side meadow rise (hidden on ultra-narrow widths)
        if (cssW >= 420) {
            drawPixelCottage(cssW * 0.76 - 34, grassY - 14, pal);
        }

        // 3. Near rolling meadow mounds
        const nearHills = [
            { x: -0.04, w: 0.28, h: 28 },
            { x: 0.24, w: 0.24, h: 22 },
            { x: 0.52, w: 0.28, h: 26 },
            { x: 0.8, w: 0.24, h: 24 },
        ];
        for (const h of nearHills) {
            const hx = Math.round(h.x * cssW);
            const hw = Math.round(h.w * cssW);
            ctx.fillStyle = pal.nearHill;
            ctx.fillRect(hx, grassY - Math.round(h.h * 0.65), hw, Math.round(h.h * 0.65));
            ctx.fillRect(hx + 12, grassY - h.h, Math.max(16, hw - 24), Math.round(h.h * 0.35));
            ctx.fillStyle = pal.nearHillTop;
            ctx.fillRect(hx + 12, grassY - h.h, Math.max(16, hw - 24), 4);
        }

        // 4. Chunky 8-bit pixel trees framing the meadow edges
        drawPixelTree(cssW * 0.08, grassY - 4, 1.0, pal);
        if (cssW >= 540) {
            drawPixelTree(cssW * 0.17, grassY - 2, 0.78, pal);
            drawPixelTree(cssW * 0.91, grassY - 4, 1.0, pal);
        } else {
            drawPixelTree(cssW * 0.9, grassY - 4, 0.85, pal);
        }

        // 5. Cozy wooden village fence segments along the grass line
        drawPixelFence(cssW * 0.22, cssW >= 640 ? 6 : 4, grassY, pal);
        if (cssW >= 560) {
            drawPixelFence(cssW * 0.64, 5, grassY, pal);
        }
    };

    const drawReticleCorners = (x, y, w, h, pad, color) => {
        const len = 10;
        const t = 3;
        const lx = Math.round(x - pad);
        const ty = Math.round(y - pad);
        const rx = Math.round(x + w + pad);
        const by = Math.round(y + h + pad);
        ctx.fillStyle = color;
        // Top-left
        ctx.fillRect(lx, ty, len, t);
        ctx.fillRect(lx, ty, t, len);
        // Top-right
        ctx.fillRect(rx - len, ty, len, t);
        ctx.fillRect(rx - t, ty, t, len);
        // Bottom-left
        ctx.fillRect(lx, by - t, len, t);
        ctx.fillRect(lx, by - len, t, len);
        // Bottom-right
        ctx.fillRect(rx - len, by - t, len, t);
        ctx.fillRect(rx - t, by - len, t, len);
    };

    const drawStage = (dtSec, nowMs) => {
        const grassY = cssH - 46;
        ctx.imageSmoothingEnabled = false;

        // 1. Sky backdrop (warm storybook skies harmonizing with 8-bit chibi avatars)
        const grad = ctx.createLinearGradient(0, 0, 0, grassY);
        if (config.stage === "campuran") {
            grad.addColorStop(0, "#10253f");
            grad.addColorStop(1, "#1d3c61");
        } else if (config.stage === "nombor") {
            grad.addColorStop(0, "#fde68a");
            grad.addColorStop(0.52, "#fef3c7");
            grad.addColorStop(1, "#e0f2fe");
        } else {
            grad.addColorStop(0, "#bfe9ff");
            grad.addColorStop(1, "#eff9ff");
        }
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, cssW, grassY);

        if (config.stage === "campuran") {
            // Stepped 8-bit crescent moon + twinkling pixel stars
            const mx = Math.round(cssW - 86);
            const my = 30;
            ctx.fillStyle = "rgba(255, 233, 66, 0.18)";
            ctx.fillRect(mx - 4, my - 4, 30, 36);
            ctx.fillStyle = "#ffe942";
            ctx.fillRect(mx + 6, my, 16, 4);
            ctx.fillRect(mx + 2, my + 4, 12, 4);
            ctx.fillRect(mx, my + 8, 10, 12);
            ctx.fillRect(mx + 2, my + 20, 12, 4);
            ctx.fillRect(mx + 6, my + 24, 16, 4);

            for (let i = 0; i < nightStars.length; i++) {
                const s = nightStars[i];
                ctx.fillStyle = i % 4 === 0 ? "#58caf3" : "#ffe942";
                ctx.fillRect(Math.round(s.x * cssW), Math.round(s.y * grassY), s.size, s.size);
            }
        } else {
            // Stepped 8-bit warm pixel sun with pixel rays
            const sx = Math.round(cssW - 84);
            const sy = 26;
            ctx.fillStyle = config.stage === "nombor"
                ? "rgba(251, 191, 36, 0.3)"
                : "rgba(255, 233, 66, 0.28)";
            ctx.fillRect(sx - 6, sy - 6, 40, 40);
            ctx.fillStyle = "#fbbf24";
            ctx.fillRect(sx + 12, sy - 10, 4, 6);
            ctx.fillRect(sx + 12, sy + 32, 4, 6);
            ctx.fillRect(sx - 10, sy + 12, 6, 4);
            ctx.fillRect(sx + 32, sy + 12, 6, 4);
            ctx.fillStyle = "#ffe942";
            ctx.fillRect(sx + 4, sy, 20, 28);
            ctx.fillRect(sx, sy + 4, 28, 20);
            ctx.fillStyle = "#fffdf7";
            ctx.fillRect(sx + 6, sy + 6, 8, 8);
        }

        // 2. Pixel clouds (VectorCraft SVG with stepped pixel fallback)
        const cloudReady = isSpriteReady(pixelCloudImg);
        for (const c of clouds) {
            if (!prefersReducedMotion && running) {
                c.x += (c.speed * dtSec) / cssW;
                if (c.x > 1.08) c.x = -0.14;
            }
            const cx = Math.round(c.x * cssW);
            if (cloudReady) {
                ctx.save();
                ctx.globalAlpha = config.stage === "campuran" ? 0.26 : 0.94;
                ctx.drawImage(pixelCloudImg, cx, c.y, c.w, c.h);
                ctx.restore();
            } else {
                ctx.fillStyle = config.stage === "campuran" ? "rgba(226, 232, 240, 0.16)" : "rgba(255, 255, 255, 0.92)";
                ctx.fillRect(cx, c.y + 8, c.w, 14);
                ctx.fillRect(cx + 12, c.y, c.w - 24, 10);
            }
        }

        // 2b. Ambient 8-bit flying birds (day/morning) or drifting pixel fireflies (night)
        if (config.stage === "campuran") {
            ctx.save();
            for (const b of birds) {
                if (!prefersReducedMotion) {
                    b.x += (b.speed * 0.45 * b.dir * dtSec) / cssW;
                    if (b.x > 1.06) b.x = -0.06;
                    if (b.x < -0.06) b.x = 1.06;
                }
                const fx = Math.round(b.x * cssW);
                const fy = Math.round(b.y + Math.sin((nowMs + b.phase * 8) / 420) * 10);
                ctx.shadowColor = "#ffe942";
                ctx.shadowBlur = 10;
                ctx.fillStyle = "#ffe942";
                ctx.fillRect(fx, fy, 4, 4);
                ctx.fillStyle = "#58caf3";
                ctx.fillRect(fx - b.dir * 5, fy + 2, 2, 2);
            }
            ctx.restore();
        } else {
            const birdsReady = isSpriteReady(birdUpImg) && isSpriteReady(birdDownImg);
            for (const b of birds) {
                if (!prefersReducedMotion) {
                    b.x += (b.speed * b.dir * dtSec) / cssW;
                    if (b.x > 1.08) b.x = -0.08;
                    if (b.x < -0.08) b.x = 1.08;
                }
                const bx = Math.round(b.x * cssW);
                const bob = prefersReducedMotion ? 0 : Math.round(Math.sin((nowMs + b.phase * 6) / 340) * 4);
                const by = b.y + bob;
                const flapUp = Math.floor((nowMs + b.phase) / 220) % 2 === 0;
                const bw = Math.round(24 * b.scale);
                const bh = Math.round(16 * b.scale);

                ctx.save();
                ctx.translate(bx, by);
                if (b.dir < 0) ctx.scale(-1, 1);
                if (birdsReady) {
                    ctx.drawImage(flapUp ? birdUpImg : birdDownImg, -bw / 2, -bh / 2, bw, bh);
                } else {
                    ctx.fillStyle = "#16324f";
                    ctx.fillRect(-6, -2, 12, 4);
                    ctx.fillRect(-2, flapUp ? -6 : 2, 4, 4);
                }
                ctx.restore();
            }
        }

        // 3. Cozy 8-bit village meadow horizon + lush grass & warm storybook earth runway
        drawHorizonHills(grassY);

        const isNightStage = config.stage === "campuran";
        const isHurtFlash = !prefersReducedMotion && nowMs < hurtUntilMs;

        // Crisp dark navy pixel horizon border separating background from turf
        ctx.fillStyle = "#16324f";
        ctx.fillRect(0, grassY - 2, cssW, 2);

        // Lush stepped pixel grass edge
        ctx.fillStyle = isHurtFlash ? "#d63031" : (isNightStage ? "#2d8a61" : "#4ade80");
        ctx.fillRect(0, grassY, cssW, 8);

        // Tiny 8-bit pixel meadow wildflowers along the grass edge
        for (const fl of grassFlowers) {
            const fx = Math.round(fl.x * cssW);
            ctx.fillStyle = isNightStage ? "#144d38" : "#15803d";
            ctx.fillRect(fx, grassY - 4, 2, 4);
            ctx.fillStyle = fl.color;
            ctx.fillRect(fx - 2, grassY - 6, 6, 4);
        }

        // Mid grass body & stepped overhang tufts
        ctx.fillStyle = isNightStage ? "#1e6b4c" : "#22c55e";
        ctx.fillRect(0, grassY + 8, cssW, 10);
        ctx.fillStyle = isNightStage ? "#144d38" : "#15803d";
        for (let gx = 0; gx < cssW; gx += 24) {
            ctx.fillRect(gx, grassY + 12, 12, 8);
            ctx.fillRect(gx + 12, grassY + 16, 12, 4);
        }

        // Warm storybook earth & cobble path underneath
        ctx.fillStyle = isNightStage ? "#8a5c3a" : "#c08552";
        ctx.fillRect(0, grassY + 20, cssW, 26);
        ctx.fillStyle = isNightStage ? "#6c4529" : "#9a6338";
        ctx.fillRect(0, grassY + 28, cssW, 18);
        ctx.fillStyle = isNightStage ? "#4d2f1a" : "#6e421e";
        ctx.fillRect(0, grassY + 38, cssW, 8);

        // Subtle dark navy pixel shadow line under the grass overhang
        ctx.fillStyle = "#16324f";
        for (let gx = 0; gx < cssW; gx += 24) {
            ctx.fillRect(gx, grassY + 20, 12, 2);
            ctx.fillRect(gx + 12, grassY + 20, 12, 2);
        }

        // Stepped warm pixel pebbles & cobble highlights
        for (let px = 6; px < cssW; px += 36) {
            ctx.fillStyle = isNightStage ? "#a16e48" : "#d49b6a";
            ctx.fillRect(px, grassY + 23, 10, 4);
            ctx.fillStyle = isNightStage ? "#4d2f1a" : "#6e421e";
            ctx.fillRect(px + 2, grassY + 27, 8, 2);

            ctx.fillStyle = isNightStage ? "#8a5c3a" : "#c08552";
            ctx.fillRect(px + 18, grassY + 32, 12, 4);
            ctx.fillStyle = isNightStage ? "#3b2312" : "#573316";
            ctx.fillRect(px + 20, grassY + 36, 10, 2);
        }

        // 4. Avatar horizontal movement along pixel grass runway + dotted aim-line
        const st = session.getState();
        const lockedBubble = st.activeBubbles.find(b => b.holdMs > 0) || null;
        const focusBubble = lockedBubble || [...st.activeBubbles].sort((a, b) => b.y - a.y)[0] || null;
        const { minX: runMinX, maxX: runMaxX } = getAvatarRunwayBounds();

        if (!running) {
            avatarX = Math.round((runMinX + runMaxX) / 2);
            avatarMoving = false;
        } else if (focusBubble && nowMs >= fireUntilMs) {
            const desiredX = Math.max(runMinX, Math.min(runMaxX, focusBubble.x - 16));
            const diffX = desiredX - avatarX;
            if (Math.abs(diffX) > 4) {
                avatarFacing = diffX >= 0 ? 1 : -1;
                const step = Math.min(Math.abs(diffX), 185 * dtSec);
                avatarX += Math.sign(diffX) * step;
                avatarMoving = true;
            } else {
                avatarMoving = false;
            }
        } else {
            avatarX = Math.max(runMinX, Math.min(runMaxX, avatarX));
            avatarMoving = false;
        }

        const turretX = Math.round(avatarX + avatarFacing * 18);
        const turretY = grassY - 18;

        if (lockedBubble) {
            const dx = lockedBubble.x - turretX;
            const dy = lockedBubble.y - (turretY - 14);
            const dist = Math.hypot(dx, dy);
            const step = 16;
            const steps = Math.max(2, Math.floor(dist / step));
            ctx.save();
            ctx.fillStyle = "#ffe942";
            ctx.shadowColor = "#ffe942";
            ctx.shadowBlur = 10;
            for (let s = 2; s < steps; s++) {
                const t = s / steps;
                const ax = Math.round(turretX + dx * t) - 2;
                const ay = Math.round((turretY - 14) + dy * t) - 2;
                ctx.fillRect(ax, ay, 4, 4);
            }
            ctx.restore();
        }

        // 5. Active star laser beams
        for (let i = lasers.length - 1; i >= 0; i--) {
            const l = lasers[i];
            l.ttl -= dtSec;
            if (l.ttl <= 0) {
                lasers.splice(i, 1);
                continue;
            }
            ctx.save();
            ctx.strokeStyle = "#58caf3";
            ctx.lineWidth = 10;
            ctx.setLineDash([12, 8]);
            ctx.beginPath();
            ctx.moveTo(l.x1, l.y1);
            ctx.lineTo(l.x2, l.y2);
            ctx.stroke();

            // Glowing golden beam
            ctx.shadowColor = "#ffe942";
            ctx.shadowBlur = 20;
            ctx.strokeStyle = "#ffe942";
            ctx.lineWidth = 6;
            ctx.setLineDash([10, 6]);
            ctx.beginPath();
            ctx.moveTo(l.x1, l.y1);
            ctx.lineTo(l.x2, l.y2);
            ctx.stroke();

            // Bright core highlight
            ctx.shadowBlur = 10;
            ctx.strokeStyle = "#fffdf7";
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(l.x1, l.y1);
            ctx.lineTo(l.x2, l.y2);
            ctx.stroke();
            ctx.restore();
        }

        // 6. 8-Bit Star Wand (Kirby Star Rod style) + Animated Player Avatar (Idle / Move / Fire)
        const flickOffset = nowMs < recoilUntilMs ? -6 : 0;
        const wandReady = isSpriteReady(starWandImg);
        ctx.save();
        ctx.translate(turretX, turretY - 14);
        ctx.rotate(aimAngle + Math.PI / 2);
        if (wandReady) {
            ctx.drawImage(starWandImg, -26, -46 + flickOffset, 52, 52);
        } else {
            ctx.fillStyle = "#26b0e5";
            ctx.fillRect(-3, -24 + flickOffset, 6, 26);
            ctx.fillStyle = "#ffe942";
            ctx.fillRect(-7, -34 + flickOffset, 14, 12);
        }
        ctx.restore();

        const isFiring = nowMs < fireUntilMs;
        const walkFrame = !prefersReducedMotion && avatarMoving && Math.floor(nowMs / 160) % 2 === 1;
        const activeAvatarImg = isFiring && isSpriteReady(avatarFireImg)
            ? avatarFireImg
            : (avatarMoving
                ? (walkFrame && isSpriteReady(avatarMoveImg) ? avatarMoveImg : (isSpriteReady(avatarSideImg) ? avatarSideImg : avatarIdleImg))
                : (lockedBubble && isSpriteReady(avatarBackImg) ? avatarBackImg : avatarIdleImg));

        if (isSpriteReady(activeAvatarImg)) {
            const drawH = 80;
            const ratio = activeAvatarImg.naturalWidth / activeAvatarImg.naturalHeight;
            const drawW = Math.round(drawH * (Number.isFinite(ratio) && ratio > 0 ? ratio : 0.75));
            const avCenterX = Math.round(avatarX - avatarFacing * 10);
            const avTopY = Math.round(grassY - drawH + 10);
            ctx.save();
            ctx.translate(avCenterX, avTopY);
            if (avatarFacing < 0) {
                ctx.scale(-1, 1);
            }
            ctx.drawImage(activeAvatarImg, -drawW / 2, 0, drawW, drawH);
            ctx.restore();
        } else if (!wandReady) {
            drawPixelBox(Math.round(avatarX) - 24, turretY - 22, 48, 36, "#26b0e5", "#0f2238", 3);
        }

        // 7. Active Bubbles (VectorCraft SVG frames with graceful fallback)
        for (const b of st.activeBubbles) {
            const locked = b.holdMs > 0;
            const bx = Math.round(b.x - b.halfWidth);
            const by = Math.round(b.y - b.height / 2);
            const bw = Math.round(b.width);
            const bh = Math.round(b.height);

            // Pixel drop shadow
            ctx.fillStyle = "rgba(15, 34, 56, 0.24)";
            ctx.fillRect(bx + 4, by + 6, bw - 4, bh);

            const sprite = locked
                ? bubbleLockedImg
                : (b.is_static ? bubbleStaticImg : bubbleDynamicImg);

            if (isSpriteReady(sprite)) {
                ctx.drawImage(sprite, bx, by, bw, bh);
            } else {
                drawPixelBox(
                    bx,
                    by,
                    bw,
                    bh,
                    locked ? "#ffe942" : "#ffffff",
                    locked ? "#16324f" : (b.is_static ? "#26b0e5" : "#059669"),
                    3
                );
            }

            if (locked) {
                const pulsePad = prefersReducedMotion ? 5 : (5 + Math.round(Math.sin(nowMs / 90) * 2));
                drawReticleCorners(bx, by, bw, bh, pulsePad, "#ffe942");
            }

            ctx.fillStyle = "#16324f";
            ctx.font = "500 20px CutePixel, Fredoka, monospace";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText(b.word, Math.round(b.x), Math.round(b.y - (b.is_static ? 1 : 7)));

            if (!b.is_static) {
                ctx.fillStyle = "#065f46";
                ctx.font = "600 12px Nunito, sans-serif";
                ctx.fillText("Gerakan", Math.round(b.x), Math.round(b.y + 15));
            }

            if (locked) {
                const ratio = Math.min(1, b.holdMs / 750);
                const barW = bw - 20;
                ctx.fillStyle = "rgba(15, 34, 56, 0.24)";
                ctx.fillRect(bx + 10, by + bh - 10, barW, 5);
                ctx.fillStyle = "#22c55e";
                ctx.fillRect(bx + 10, by + bh - 10, Math.round(barW * ratio), 5);
            }
        }

        // 8. Pop shockwave rings, pixel confetti & floating XP text
        for (let i = popRings.length - 1; i >= 0; i--) {
            const r = popRings[i];
            r.ttl -= dtSec;
            if (r.ttl <= 0) {
                popRings.splice(i, 1);
                continue;
            }
            const progress = 1 - r.ttl / r.maxTtl;
            const curR = Math.round(r.r + (r.maxR - r.r) * progress);
            ctx.save();
            ctx.globalAlpha = Math.max(0, 1 - progress);
            ctx.strokeStyle = "#ffe942";
            ctx.lineWidth = 3;
            ctx.strokeRect(Math.round(r.x - curR), Math.round(r.y - curR * 0.65), curR * 2, Math.round(curR * 1.3));
            ctx.restore();
        }

        for (let i = particles.length - 1; i >= 0; i--) {
            const p = particles[i];
            p.ttl -= dtSec;
            if (p.ttl <= 0) {
                particles.splice(i, 1);
                continue;
            }
            p.x += p.vx * dtSec;
            p.y += p.vy * dtSec;
            p.vy += 140 * dtSec;
            ctx.fillStyle = p.color;
            ctx.fillRect(Math.round(p.x), Math.round(p.y), p.size || 6, p.size || 6);
        }

        for (let i = popTexts.length - 1; i >= 0; i--) {
            const t = popTexts[i];
            t.ttl -= dtSec;
            if (t.ttl <= 0) {
                popTexts.splice(i, 1);
                continue;
            }
            t.y -= 30 * dtSec;
            ctx.font = "500 18px CutePixel, Fredoka, monospace";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillStyle = "#0f2238";
            ctx.fillText(t.text, Math.round(t.x) + 1, Math.round(t.y) + 1);
            ctx.fillStyle = config.stage === "campuran" ? "#ffe942" : "#ffffff";
            ctx.fillText(t.text, Math.round(t.x), Math.round(t.y));
        }

        if (isGamePaused() && !isHintOpen()) {
            const label = "DIJEDA";
            const boxW = 144;
            const boxH = 44;
            const bx = Math.round((cssW - boxW) / 2);
            const by = Math.round((grassY - boxH) / 2);
            drawPixelBox(bx, by, boxW, boxH, "rgba(15, 34, 56, 0.92)", "#ffe942", 3);
            ctx.fillStyle = "#ffe942";
            ctx.font = "500 18px CutePixel, Fredoka, monospace";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText(label, Math.round(cssW / 2), Math.round(by + boxH / 2 + 1));
        }
    };

    const finishRound = async () => {
        if (submitting) return;
        submitting = true;
        running = false;
        manualPaused = false;
        renderHintCard(null);
        if (btnPause) btnPause.hidden = true;
        stopCamera(); // PDPA: release the child's camera as soon as the round ends

        const st = session.getState();
        const victoryTitleEl = document.getElementById("victory-title");

        if (st.isGameOver) {
            audio.playGameOver();
            if (victoryTitleEl) victoryTitleEl.textContent = "Tamat Nyawa";
            if (victoryStarsEl && config.assets) {
                victoryStarsEl.innerHTML = "";
                for (let i = 1; i <= 3; i++) {
                    const img = document.createElement("img");
                    img.src = config.assets.heartEmpty || config.assets.starEmpty;
                    img.alt = "";
                    img.width = 40;
                    img.height = 40;
                    img.style.imageRendering = "pixelated";
                    victoryStarsEl.appendChild(img);
                }
            }
            if (victoryMsgEl) {
                victoryMsgEl.textContent = `Anda berjaya menembak ${st.poppedCount} daripada ${st.totalBubbles} buih. Cuba lagi untuk menamatkan pusingan.`;
            }
            if (victoryScoreEl) victoryScoreEl.textContent = `+${st.score} XP`;
            if (victoryComboEl) victoryComboEl.textContent = `${st.maxCombo}x`;
            speakMalay("Nyawa telah habis. Cuba lagi ya.", audio.isMuted());
            if (victoryDialog && typeof victoryDialog.showModal === "function" && !victoryDialog.open) {
                victoryDialog.showModal();
            }
            return;
        }

        audio.playVictory();
        if (victoryTitleEl) victoryTitleEl.textContent = "Syabas, Pusingan Selesai";

        let stars = computeRoundStars(st);
        let msg = stars === 3
            ? "Luar biasa, 3 bintang penuh tanpa hilang nyawa."
            : (stars === 2 ? "Hebat, 2 bintang berjaya dikumpul." : "Syabas, anda berjaya bertahan sehingga tamat.");

        try {
            const resp = await fetch(config.submitUrl, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": config.csrfToken,
                    Accept: "application/json",
                },
                body: JSON.stringify({
                    score: st.score,
                    popped_count: st.poppedCount,
                    total_bubbles: st.totalBubbles,
                    bounce_count: st.bounceCount,
                    swapped_count: st.swappedCount,
                    max_combo: st.maxCombo,
                }),
            });
            if (resp.ok) {
                const data = await resp.json();
                stars = data.stars ?? stars;
                msg = data.message ?? msg;
                const navStars = document.getElementById("nav-star-count");
                if (navStars && data.total_stars !== undefined) {
                    navStars.textContent = String(data.total_stars);
                }
            }
        } catch (err) {
            console.warn("Simpanan skor luar talian:", err);
        }

        if (victoryStarsEl && config.assets) {
            victoryStarsEl.innerHTML = "";
            for (let i = 1; i <= 3; i++) {
                const img = document.createElement("img");
                img.src = i <= stars ? config.assets.starGold : config.assets.starEmpty;
                img.alt = "";
                img.width = 44;
                img.height = 44;
                victoryStarsEl.appendChild(img);
            }
        }
        if (victoryMsgEl) victoryMsgEl.textContent = msg;
        if (victoryScoreEl) victoryScoreEl.textContent = `+${st.score} XP`;
        if (victoryComboEl) victoryComboEl.textContent = `${st.maxCombo}x`;

        speakMalay(`Tahniah, anda mendapat ${stars} bintang`, audio.isMuted());
        if (victoryDialog && typeof victoryDialog.showModal === "function" && !victoryDialog.open) {
            victoryDialog.showModal();
        }
    };

    const tick = nowMs => {
        const dtSec = lastFrameMs ? Math.min(0.08, (nowMs - lastFrameMs) / 1000) : 0.016;
        lastFrameMs = nowMs;

        if (running && !isGamePaused()) {
            session.spawnUpToMax(cssW, isDesktopPip);
            const grassY = cssH - 46;
            const phys = session.stepPhysics(dtSec, grassY);

            if (phys.bouncedIds.length > 0) {
                hurtUntilMs = nowMs + 280;
                audio.playHurt();
                syncHud();
            }
            if (phys.autoHintTriggeredIds.length > 0) {
                const st = session.getState();
                const hintTarget = st.activeBubbles.find(b => b.id === phys.autoHintTriggeredIds[0]);
                if (hintTarget) renderHintCard(hintTarget);
            }

            if (nowMs - lastInferMs >= 70) {
                runAiStep(nowMs);
            }

            if (session.getState().isFinished) {
                drawStage(dtSec, nowMs);
                finishRound();
                return;
            }
        }

        drawStage(isGamePaused() ? 0 : dtSec, nowMs);
        requestAnimationFrame(tick);
    };

    requestAnimationFrame(tick);

    const stopCamera = () => {
        if (activeStream) {
            activeStream.getTracks().forEach(t => t.stop());
            activeStream = null;
        }
    };
    window.addEventListener("pagehide", stopCamera);

    btnStart?.addEventListener("click", async () => {
        if (running) return;
        if (camErrorEl) camErrorEl.hidden = true;
        if (!navigator.mediaDevices?.getUserMedia) {
            if (camErrorEl) {
                camErrorEl.textContent = "Pelayar ini tidak menyokong akses kamera. Sila buka melalui localhost atau HTTPS dan benarkan kamera.";
                camErrorEl.hidden = false;
            }
            return;
        }

        btnStart.disabled = true;
        if (loadingNoteEl) {
            loadingNoteEl.textContent = "Membuka kamera & memuatkan model AI BIM...";
            loadingNoteEl.hidden = false;
        }

        try {
            let stream;
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: "user" },
                    audio: false,
                });
            } catch {
                stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            }

            activeStream = stream;
            if (pipVideo) {
                pipVideo.srcObject = stream;
                await pipVideo.play().catch(() => {});
            }
            if (pipCanvas && pipVideo) {
                pipCanvas.width = pipVideo.videoWidth || 320;
                pipCanvas.height = pipVideo.videoHeight || 240;
            }

            await loadDatasetAndModels();

            if (startOverlay) startOverlay.hidden = true;
            if (pipStatusEl) pipStatusEl.textContent = "AI BIM Aktif";
            manualPaused = false;
            if (btnPause) btnPause.hidden = false;
            syncPauseBtn();
            resizeStage();
            session.spawnUpToMax(cssW, isDesktopPip);
            syncHud();
            running = true;
        } catch (err) {
            console.error("Kamera / AI gagal dimulakan:", err);
            stopCamera();
            btnStart.disabled = false;
            if (loadingNoteEl) loadingNoteEl.hidden = true;
            if (camErrorEl) {
                camErrorEl.textContent = "Akses kamera diperlukan untuk bermain Penembak Buih Bintang. Sila benarkan kebenaran kamera pada pelayar anda dan cuba lagi.";
                camErrorEl.hidden = false;
            }
        }
    });
}
