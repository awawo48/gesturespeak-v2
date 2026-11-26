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
        playVictory: () => {
            [523.25, 659.25, 783.99, 1046.5].forEach((f, idx) => {
                tone(f, f, 0.16, "square", 0.07, idx * 0.12);
            });
        },
    };
}

function speakMalay(text) {
    if (!text) return;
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
    const hudComboEl = document.getElementById("hud-combo");
    const hudScoreEl = document.getElementById("hud-score");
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
        holdDurationMs: 750,
        baseFallSpeed: config.stage === "huruf" ? 44 : (config.stage === "nombor" ? 40 : 36),
    });

    const knn = new KnnClassifier(5);
    const motionTracker = new HandMotionTracker(30);
    const segmenter = new MotionSegmenter();
    const dynamicEngine = new DynamicGestureEngine({ audience: "student" });

    const kikoHappyImg = new Image();
    const kikoCelebrateImg = new Image();
    if (config.assets?.kikoHappy) kikoHappyImg.src = config.assets.kikoHappy;
    if (config.assets?.kikoCelebrate) kikoCelebrateImg.src = config.assets.kikoCelebrate;

    let cssW = 960;
    let cssH = 520;
    let isDesktopPip = window.innerWidth >= 900;
    let activeStream = null;
    let handLandmarker = null;
    let faceLandmarker = null;
    let poseLandmarker = null;
    let running = false;
    let submitting = false;
    let lastFrameMs = 0;
    let lastInferMs = 0;
    let auxFrameTick = 0;
    let latestFaceCtx = null;
    let latestPoseCtx = null;
    let prevPrimaryWrist = null;
    let celebrateUntilMs = 0;
    let aimAngle = -Math.PI / 2;
    let activeHintBubbleId = null;

    const lasers = [];
    const particles = [];
    const popTexts = [];
    const clouds = [
        { x: 0.12, y: 42, w: 68, speed: 7 },
        { x: 0.44, y: 74, w: 54, speed: 5 },
        { x: 0.76, y: 36, w: 62, speed: 6 },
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
        audio.toggleMute();
        syncSoundBtn();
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
        isDesktopPip = window.innerWidth >= 900;
    };
    window.addEventListener("resize", resizeStage);
    resizeStage();

    btnPipSize?.addEventListener("click", () => {
        if (!pipContainer) return;
        const expanded = pipContainer.classList.toggle("is-expanded");
        btnPipSize.textContent = expanded ? "Kecilkan" : "Besarkan";
    });

    const renderHintCard = bubble => {
        if (!hintCard) return;
        if (!bubble) {
            hintCard.hidden = true;
            activeHintBubbleId = null;
            return;
        }
        activeHintBubbleId = bubble.id;
        hintCard.hidden = false;
        if (hintWordEl) hintWordEl.textContent = `Sasaran: ${bubble.word}`;
        if (hintInstrEl) {
            hintInstrEl.textContent = bubble.instructions ||
                (bubble.is_static
                    ? "Tiru bentuk jari di bawah dan tahan pegun ~0.8 saat di hadapan kamera."
                    : "Ikuti gerakan tangan mengikut panduan lalu berhenti sekejap.");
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

    const triggerPopVisuals = (bubble, xpGained) => {
        const grassY = cssH - 46;
        const turretX = isDesktopPip ? cssW * 0.37 : cssW * 0.5;
        const turretY = grassY - 18;
        aimAngle = Math.atan2(bubble.y - turretY, bubble.x - turretX);
        celebrateUntilMs = performance.now() + 750;

        lasers.push({ x1: turretX, y1: turretY - 12, x2: bubble.x, y2: bubble.y, ttl: 0.22 });
        popTexts.push({ x: bubble.x, y: bubble.y, text: `+${xpGained} XP!`, ttl: 0.75 });

        if (!prefersReducedMotion) {
            const colors = ["#ffe942", "#58caf3", "#22c55e", "#ffffff"];
            for (let i = 0; i < 14; i++) {
                const ang = (Math.PI * 2 * i) / 14;
                const spd = 55 + (i % 3) * 35;
                particles.push({
                    x: bubble.x,
                    y: bubble.y,
                    vx: Math.cos(ang) * spd,
                    vy: Math.sin(ang) * spd - 20,
                    color: colors[i % colors.length],
                    ttl: 0.48,
                });
            }
        }

        audio.playPew();
        audio.playPop();
        speakMalay(bubble.word);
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
            if (pipHoldFill) pipHoldFill.style.width = "100%";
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
            const turretX = isDesktopPip ? cssW * 0.37 : cssW * 0.5;
            aimAngle = Math.atan2(locked.y - (grassY - 18), locked.x - turretX);
            const pct = Math.min(100, Math.round((locked.holdMs / 750) * 100));
            if (pipDetectedEl) pipDetectedEl.textContent = `Kunci: ${locked.word} (${confidence}%)`;
            if (pipHoldFill) pipHoldFill.style.width = `${pct}%`;
        } else {
            if (pipDetectedEl) {
                pipDetectedEl.textContent = primaryHand ? "Cari isyarat buih..." : "Tunjukkan tangan di kamera";
            }
            if (pipHoldFill) pipHoldFill.style.width = "0%";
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

    const drawStage = (dtSec, nowMs) => {
        const grassY = cssH - 46;

        // 1. Sky backdrop
        const grad = ctx.createLinearGradient(0, 0, 0, grassY);
        if (config.stage === "campuran") {
            grad.addColorStop(0, "#0f2238");
            grad.addColorStop(1, "#16324f");
        } else if (config.stage === "nombor") {
            grad.addColorStop(0, "#fde68a");
            grad.addColorStop(0.55, "#e0f2fe");
            grad.addColorStop(1, "#f0f9ff");
        } else {
            grad.addColorStop(0, "#bae6fd");
            grad.addColorStop(1, "#f0f9ff");
        }
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, cssW, grassY);

        if (config.stage === "campuran") {
            ctx.fillStyle = "#ffe942";
            for (const s of nightStars) {
                ctx.fillRect(Math.round(s.x * cssW), Math.round(s.y * grassY), s.size, s.size);
            }
        }

        // 2. Pixel clouds
        ctx.fillStyle = config.stage === "campuran" ? "rgba(226, 232, 240, 0.16)" : "rgba(255, 255, 255, 0.9)";
        for (const c of clouds) {
            if (!prefersReducedMotion && running) {
                c.x += (c.speed * dtSec) / cssW;
                if (c.x > 1.08) c.x = -0.12;
            }
            const cx = Math.round(c.x * cssW);
            ctx.fillRect(cx, c.y, c.w, 14);
            ctx.fillRect(cx + 12, c.y - 8, c.w - 24, 10);
        }

        // 3. Two-layer GBA pixel grass floor
        ctx.fillStyle = "#22c55e";
        ctx.fillRect(0, grassY, cssW, 46);
        ctx.fillStyle = "#4ade80";
        ctx.fillRect(0, grassY, cssW, 10);
        ctx.fillStyle = "#15803d";
        for (let gx = 0; gx < cssW; gx += 28) {
            ctx.fillRect(gx, grassY + 10, 14, 6);
        }
        ctx.fillRect(0, grassY + 26, cssW, 20);

        // 4. Active star laser beams
        for (let i = lasers.length - 1; i >= 0; i--) {
            const l = lasers[i];
            l.ttl -= dtSec;
            if (l.ttl <= 0) {
                lasers.splice(i, 1);
                continue;
            }
            ctx.save();
            ctx.strokeStyle = "#ffe942";
            ctx.lineWidth = 6;
            ctx.setLineDash([10, 6]);
            ctx.beginPath();
            ctx.moveTo(l.x1, l.y1);
            ctx.lineTo(l.x2, l.y2);
            ctx.stroke();
            ctx.restore();
        }

        // 5. Kiko Star Turret
        const turretX = Math.round(isDesktopPip ? cssW * 0.37 : cssW * 0.5);
        const turretY = grassY - 18;
        ctx.save();
        ctx.translate(turretX, turretY - 12);
        ctx.rotate(aimAngle + Math.PI / 2);
        ctx.fillStyle = "#16324f";
        ctx.fillRect(-7, -26, 14, 24);
        ctx.fillStyle = "#ffe942";
        ctx.fillRect(-5, -28, 10, 6);
        ctx.restore();

        const kikoImg = nowMs < celebrateUntilMs && kikoCelebrateImg.complete
            ? kikoCelebrateImg
            : kikoHappyImg;
        if (kikoImg.complete && kikoImg.naturalWidth > 0) {
            ctx.drawImage(kikoImg, turretX - 28, turretY - 34, 56, 56);
        } else {
            drawPixelBox(turretX - 24, turretY - 22, 48, 36, "#26b0e5", "#0f2238", 3);
        }

        // 6. Active Bubbles
        const st = session.getState();
        for (const b of st.activeBubbles) {
            const locked = b.holdMs > 0;
            const bx = b.x - b.halfWidth;
            const by = b.y - b.height / 2;

            // Pixel drop shadow
            ctx.fillStyle = "rgba(15, 34, 56, 0.22)";
            ctx.fillRect(Math.round(bx + 3), Math.round(by + 5), Math.round(b.width - 2), Math.round(b.height));

            drawPixelBox(
                bx,
                by,
                b.width,
                b.height,
                locked ? "#ffe942" : "#ffffff",
                locked ? "#16324f" : (b.is_static ? "#26b0e5" : "#059669"),
                3
            );

            ctx.fillStyle = "#16324f";
            ctx.font = "700 20px CutePixel, Fredoka, monospace";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText(b.word, Math.round(b.x), Math.round(b.y - (b.is_static ? 2 : 7)));

            if (!b.is_static) {
                ctx.fillStyle = "#065f46";
                ctx.font = "700 10px Nunito, sans-serif";
                ctx.fillText("GERAKAN", Math.round(b.x), Math.round(b.y + 15));
            }

            if (locked) {
                const ratio = Math.min(1, b.holdMs / 750);
                const barW = b.width - 16;
                ctx.fillStyle = "rgba(22, 50, 79, 0.2)";
                ctx.fillRect(Math.round(bx + 8), Math.round(by + b.height - 10), Math.round(barW), 5);
                ctx.fillStyle = "#16a34a";
                ctx.fillRect(Math.round(bx + 8), Math.round(by + b.height - 10), Math.round(barW * ratio), 5);
            }
        }

        // 7. Confetti particles & floating XP text
        for (let i = particles.length - 1; i >= 0; i--) {
            const p = particles[i];
            p.ttl -= dtSec;
            if (p.ttl <= 0) {
                particles.splice(i, 1);
                continue;
            }
            p.x += p.vx * dtSec;
            p.y += p.vy * dtSec;
            p.vy += 120 * dtSec;
            ctx.fillStyle = p.color;
            ctx.fillRect(Math.round(p.x), Math.round(p.y), 6, 6);
        }

        for (let i = popTexts.length - 1; i >= 0; i--) {
            const t = popTexts[i];
            t.ttl -= dtSec;
            if (t.ttl <= 0) {
                popTexts.splice(i, 1);
                continue;
            }
            t.y -= 28 * dtSec;
            ctx.fillStyle = config.stage === "campuran" ? "#ffe942" : "#16324f";
            ctx.font = "700 18px CutePixel, Fredoka, monospace";
            ctx.textAlign = "center";
            ctx.fillText(t.text, Math.round(t.x), Math.round(t.y));
        }
    };

    const finishRound = async () => {
        if (submitting) return;
        submitting = true;
        running = false;
        stopCamera(); // PDPA: release the child's camera as soon as the round ends
        audio.playVictory();

        const st = session.getState();
        let stars = computeRoundStars(st);
        let msg = stars === 3
            ? "Luar biasa! 3 Bintang penuh!"
            : (stars === 2 ? "Hebat! 2 Bintang berjaya dikumpul!" : "Syabas! Teruskan bermain dan berlatih!");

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

        speakMalay(`Tahniah! Anda mendapat ${stars} bintang!`);
        if (victoryDialog && typeof victoryDialog.showModal === "function" && !victoryDialog.open) {
            victoryDialog.showModal();
        }
    };

    const tick = nowMs => {
        const dtSec = lastFrameMs ? Math.min(0.08, (nowMs - lastFrameMs) / 1000) : 0.016;
        lastFrameMs = nowMs;

        if (running) {
            session.spawnUpToMax(cssW, isDesktopPip);
            const grassY = cssH - 46;
            const phys = session.stepPhysics(dtSec, grassY);

            if (phys.bouncedIds.length > 0) {
                audio.playBounce();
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

        drawStage(dtSec, nowMs);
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
