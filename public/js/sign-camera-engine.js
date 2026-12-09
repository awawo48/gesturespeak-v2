/**
 * Sign Cilik — Shared Camera & Strict Quiz Recognition Engine (ES module).
 *
 * Reuses the multimodal AI primitives from ./gesture-ai.js (KNN, Derivative DTW,
 * StepSequenceClassifier, MotionSegmenter, Face/Pose context) and keeps the
 * webcam stream + MediaPipe models warm across consecutive camera quiz questions.
 */

import {
    isHandOnlyLabel,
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
    KnnClassifier,
    PredictionSmoother,
    HandMotionTracker,
    MotionSegmenter,
    DynamicGestureEngine,
    StepSequenceClassifier,
} from "./gesture-ai.js";

export const BUILTIN_STATIC_QUIZ_LABELS = new Set([
    "A", "B", "C", "D", "I", "L", "V", "W", "Y",
    "1", "2", "3", "5",
]);

/**
 * Pure static-sign evaluator shared by the camera quiz controller and JS unit tests.
 * In strictQuizMode (default: true), signs without KNN samples or a built-in geometric
 * rule will NEVER auto-pass merely from hand presence.
 */
export function evaluateStaticSign({
    landmarks,
    targetLabel,
    signWord = "",
    knn = null,
    motionTracker = null,
    faceContext = null,
    enableFaceAi = true,
    strictQuizMode = true,
}) {
    if (!landmarks || landmarks.length < 21) {
        return {
            matched: false,
            confidence: 0,
            hint: "Arahkan tangan anda ke dalam kotak kamera...",
            faceHintOk: null,
        };
    }

    const target = String(targetLabel || "").trim().toUpperCase();
    const displayWord = signWord || target;

    const isExtended = (tip, pip) => landmarks[tip].y < landmarks[pip].y;
    const indexUp = isExtended(8, 6);
    const middleUp = isExtended(12, 10);
    const ringUp = isExtended(16, 14);
    const pinkyUp = isExtended(20, 18);
    const thumbOut = Math.abs(landmarks[4].x - landmarks[2].x) > 0.05;

    const activeFaceCtx = enableFaceAi ? faceContext : null;
    const faceBoost = (!isHandOnlyLabel(target) && activeFaceCtx?.hasFace)
        ? evaluateFaceSignBoost(target, activeFaceCtx)
        : null;

    if (motionTracker && !motionTracker.isStill(0.085)) {
        return {
            matched: false,
            confidence: 40,
            hint: "Mod Statik: Tahan tangan anda pegun tanpa bergerak...",
            faceHintOk: null,
        };
    }

    if (target === "I") {
        if (isPinkyUpShape(landmarks)) {
            const jCheck = motionTracker ? motionTracker.detectJMotion() : { matched: false };
            if (jCheck && jCheck.matched) {
                return {
                    matched: false,
                    confidence: 60,
                    hint: "Ini gerakan J. Untuk isyarat I, tahan kelengkeng pegun.",
                    faceHintOk: null,
                };
            }
            return {
                matched: true,
                confidence: 96,
                hint: "Bagus! Tahan isyarat I pegun...",
                faceHintOk: null,
            };
        }
        return {
            matched: false,
            confidence: 30,
            hint: "Tegakkan hanya jari kelengkeng ke atas untuk isyarat I.",
            faceHintOk: null,
        };
    }

    if (knn && knn.size > 0 && knn.labels.includes(target)) {
        const queryVec = buildFeatureVector(landmarks, activeFaceCtx);
        const pred = knn.predict(queryVec, null, activeFaceCtx);
        if (faceBoost?.strictBlocked) {
            return {
                matched: false,
                confidence: Math.max(30, Math.min(55, pred.confidence)),
                hint: faceBoost.hintNeed || `Arahkan tangan ke kawasan wajah yang betul bagi ${displayWord}...`,
                faceHintOk: null,
            };
        }
        if (pred.label === target && pred.confidence >= 50) {
            return {
                matched: true,
                confidence: pred.confidence,
                faceHintOk: faceBoost?.hintOk || null,
                hint: faceBoost?.hintOk || `Bagus! AI mengesahkan isyarat ${displayWord} (${pred.confidence}%). Tahan...`,
            };
        }
        return {
            matched: false,
            confidence: Math.max(25, pred.label === target ? pred.confidence : 35),
            hint: faceBoost?.hintNeed || `Samakan bentuk jari dan tahan pegun untuk "${displayWord}"...`,
            faceHintOk: null,
        };
    }

    let matched = false;
    let confidence = 35;
    let hint = `Bentuk jari anda bagi isyarat "${displayWord}" dan tahan pegun...`;

    switch (target) {
        case "A":
        case "1":
            if (!indexUp && !middleUp && !ringUp && !pinkyUp && thumbOut) {
                matched = true;
                confidence = 92;
            } else {
                hint = "Genggam jari, letakkan ibu jari di sisi jari telunjuk.";
            }
            break;
        case "B":
            if (indexUp && middleUp && ringUp && pinkyUp) {
                matched = true;
                confidence = 90;
            } else {
                hint = "Tegakkan 4 jari rapat ke atas.";
            }
            break;
        case "C": {
            const cDist = Math.hypot(landmarks[4].x - landmarks[8].x, landmarks[4].y - landmarks[8].y);
            if (cDist > 0.1 && cDist < 0.25) {
                matched = true;
                confidence = 88;
            } else {
                hint = "Lengkungkan jari menyerupai huruf C.";
            }
            break;
        }
        case "D":
            if (indexUp && !middleUp && !ringUp && !pinkyUp) {
                matched = true;
                confidence = 94;
            } else {
                hint = "Tegakkan hanya jari telunjuk ke atas.";
            }
            break;
        case "L":
            if (indexUp && thumbOut && !middleUp && !ringUp && !pinkyUp) {
                matched = true;
                confidence = 93;
            } else {
                hint = "Bentuk huruf L dengan ibu jari dan jari telunjuk.";
            }
            break;
        case "V":
        case "2":
            if (indexUp && middleUp && !ringUp && !pinkyUp) {
                matched = true;
                confidence = 94;
            } else {
                hint = "Buka jari telunjuk dan jari hantu membentuk V.";
            }
            break;
        case "W":
        case "3":
            if (indexUp && middleUp && ringUp && !pinkyUp) {
                matched = true;
                confidence = 92;
            } else {
                hint = "Tegakkan 3 jari tengah ke atas.";
            }
            break;
        case "Y":
            if (thumbOut && pinkyUp && !indexUp && !middleUp && !ringUp) {
                matched = true;
                confidence = 95;
            } else {
                hint = "Buka ibu jari dan kelengkeng keluar.";
            }
            break;
        case "5":
        case "LIMA":
            if (indexUp && middleUp && ringUp && pinkyUp && thumbOut) {
                matched = true;
                confidence = 95;
            } else {
                hint = "Buka kesemua 5 jari tangan.";
            }
            break;
        default:
            if (!strictQuizMode && landmarks.length === 21) {
                matched = true;
                confidence = 85;
            } else {
                matched = false;
                confidence = 0;
                hint = `Model AI untuk "${displayWord}" sedang dimuatkan atau belum tersedia.`;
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

/**
 * Inspect which dynamic recognition pipeline is available for a dynamic sign.
 */
export function getDynamicModeSummary({ targetLabel, signWord = "", stepClassifier, dynamicEngine }) {
    const target = String(targetLabel || "").trim().toUpperCase();
    const word = signWord || target;
    const hasSteps = Boolean(stepClassifier?.hasTemplates?.(target));
    const hasDtw = Boolean(
        dynamicEngine?.templateLabels
            ?.map(l => String(l).trim().toUpperCase())
            .includes(target)
    );
    const effRule = getEffectiveFaceRule(target);

    if (hasSteps) {
        const meta = stepClassifier.getStepMeta(target);
        return {
            mode: "steps",
            label: `Urutan Langkah (${meta.totalSteps} Langkah)`,
            banner: `Ikuti setiap langkah bagi "${word}" mengikut turutan (${meta.stepNames.join(" → ")}).`,
            stepNames: meta.stepNames,
            totalSteps: meta.totalSteps,
        };
    }
    if (target === "J" || target === "Z") {
        return {
            mode: "tracker",
            label: `Penjejak Gerakan ${target}`,
            banner: `Lukis bentuk "${target}" di udara lalu berhenti sekejap.`,
            stepNames: null,
            totalSteps: 0,
        };
    }
    if (hasDtw) {
        return {
            mode: "dtw",
            label: "Mod Gerakan DTW",
            banner: `Lakukan gerakan isyarat "${word}" lalu berhenti sekejap.`,
            stepNames: null,
            totalSteps: 0,
        };
    }
    if (effRule?.hasConstraint) {
        return {
            mode: "face_rule",
            label: "Mod Zon & Ekspresi Wajah",
            banner: `Lakukan gerakan "${word}" dengan AI Wajah aktif lalu berhenti sekejap.`,
            stepNames: null,
            totalSteps: 0,
        };
    }
    return {
        mode: "mirror",
        label: "Mod Cermin",
        banner: `Isyarat "${word}" belum mempunyai templat gerakan AI.`,
        stepNames: null,
        totalSteps: 0,
    };
}

/**
 * Draw 21 hand landmarks on the mirrored overlay canvas using Sign Cilik palette.
 */
export function drawHandSkeleton(ctx, landmarks, w, h, handIdx = 0) {
    const theme = getOverlayThemeColors();
    const isPrimary = handIdx === 0;
    const keyJoints = new Set([0, 4, 8, 12, 16, 20]);

    ctx.save();
    ctx.strokeStyle = isPrimary ? theme.blueLight : theme.yellow;
    ctx.lineWidth = 3.5;
    ctx.lineCap = "round";
    ctx.lineJoin = "round";

    const connections = [
        [0, 1], [1, 2], [2, 3], [3, 4],
        [0, 5], [5, 6], [6, 7], [7, 8],
        [0, 9], [9, 10], [10, 11], [11, 12],
        [0, 13], [13, 14], [14, 15], [15, 16],
        [0, 17], [17, 18], [18, 19], [19, 20],
        [5, 9], [9, 13], [13, 17], [0, 17],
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

/**
 * Browser camera controller designed for consecutive quiz questions.
 * Keeps the MediaPipe runtime, dataset, and webcam stream alive between targets.
 */
export class QuizCameraController {
    constructor(options = {}) {
        this.datasetUrl = options.datasetUrl || "/ai/dataset";
        this.video = options.videoEl;
        this.canvas = options.canvasEl;
        this.ctx = this.canvas ? this.canvas.getContext("2d") : null;
        this.hasDynamicQuestions = Boolean(options.hasDynamicQuestions);
        this.strictQuizMode = options.strictQuizMode !== false;
        this.targetFramesRequired = options.targetFramesRequired || 5;

        this.callbacks = {
            onStatus: options.onStatus || (() => {}),
            onFeedback: options.onFeedback || (() => {}),
            onConfidence: options.onConfidence || (() => {}),
            onFaceHud: options.onFaceHud || (() => {}),
            onDynamicMode: options.onDynamicMode || (() => {}),
            onStepProgress: options.onStepProgress || (() => {}),
            onMatch: options.onMatch || (() => {}),
            onHoldHint: options.onHoldHint || (() => {}),
            onError: options.onError || (() => {}),
            onCameraStateChange: options.onCameraStateChange || (() => {}),
        };

        this.knn = new KnnClassifier(5);
        this.smoother = new PredictionSmoother(5);
        this.motionTracker = new HandMotionTracker(45);
        this.segmenter = new MotionSegmenter();
        this.dynamicEngine = new DynamicGestureEngine({ audience: "student" });
        this.stepClassifier = new StepSequenceClassifier();

        this.handLandmarker = null;
        this.faceLandmarker = null;
        this.poseLandmarker = null;
        this.visionRuntimePromise = null;
        this.initPromise = null;
        this.faceInitPromise = null;
        this.poseInitPromise = null;
        this.datasetLoaded = false;
        this.datasetPromise = null;
        this.modelLoadFailed = false;

        this.webcamRunning = false;
        this.isStartingCamera = false;
        this.activeStream = null;
        this.enableFaceAi = true;

        this.latestFaceLandmarks = null;
        this.latestFaceBlendshapes = null;
        this.latestFaceContext = null;
        this.latestPoseLandmarks = null;
        this.latestPoseContext = null;
        this.lastPrimaryWrist = null;
        this.faceFrameTick = 0;
        this.auxFrameTick = 0;
        this.lastHandTs = -1;
        this.lastFaceTs = -1;
        this.lastPoseTs = -1;
        this.lastVideoTime = -1;
        this.rafId = null;

        this.targetSign = "";
        this.signWord = "";
        this.isStaticSign = true;
        this.consecutiveMatches = 0;
        this.hasShownHoldHint = false;
        this.lastDynFeedbackUntil = 0;
        this.evaluationPaused = false;
        this.dynamicModeInfo = null;

        this._boundLoop = this._predictWebcam.bind(this);
        this._boundStop = this.stopCamera.bind(this);
        if (typeof window !== "undefined") {
            window.addEventListener("pagehide", this._boundStop);
            window.addEventListener("beforeunload", this._boundStop);
        }
    }

    async preloadDataset() {
        if (this.datasetLoaded) return true;
        if (this.datasetPromise) return this.datasetPromise;

        this.datasetPromise = (async () => {
            try {
                const resp = await fetch(this.datasetUrl, { headers: { Accept: "application/json" } });
                if (!resp.ok) return false;
                const data = await resp.json();
                this.knn.load(data.samples || []);
                if (data.sequences) this.dynamicEngine.setTemplates(data.sequences);
                if (data.steps) this.stepClassifier.load(data.steps);
                this.datasetLoaded = true;
                if (this.targetSign && !this.isStaticSign) {
                    this._refreshDynamicInfo();
                }
                return true;
            } catch (err) {
                console.warn("Gagal memuatkan dataset AI kuiz:", err);
                return false;
            } finally {
                this.datasetPromise = null;
            }
        })();

        return this.datasetPromise;
    }

    setTarget(question) {
        this.targetSign = String(question?.label || "").trim().toUpperCase();
        this.signWord = String(question?.word || this.targetSign);
        this.isStaticSign = Boolean(question?.is_static);
        this.evaluationPaused = false;
        this.consecutiveMatches = 0;
        this.hasShownHoldHint = false;
        this.lastDynFeedbackUntil = 0;
        this.lastPrimaryWrist = null;

        this.segmenter.reset();
        this.motionTracker.reset();
        this.smoother.reset();
        this.stepClassifier.reset();

        this.callbacks.onConfidence(0, "0%");

        if (!this.isStaticSign) {
            this._refreshDynamicInfo();
            if (this.webcamRunning && this.handLandmarker && !this.poseLandmarker) {
                this._initPoseMediaPipe();
            }
        } else {
            this.dynamicModeInfo = null;
            this.callbacks.onDynamicMode(null);
            this.callbacks.onStepProgress(0, null);
        }

        if (this.webcamRunning) {
            if (this.handLandmarker) {
                this._emitActiveStatus();
                this.callbacks.onFeedback(
                    this.isStaticSign
                        ? `Tunjukkan isyarat "${this.signWord}" dan tahan pegun...`
                        : `Sedia — Lakukan gerakan "${this.signWord}" lalu berhenti sekejap...`,
                    "normal"
                );
            } else {
                this.callbacks.onFeedback("Kamera aktif! Memuatkan pengesan AI...", "normal");
            }
        }
    }

    pauseEvaluation() {
        this.evaluationPaused = true;
        this.consecutiveMatches = 0;
    }

    toggleFaceAi() {
        this.enableFaceAi = !this.enableFaceAi;
        if (this.enableFaceAi) {
            if (this.webcamRunning && !this.faceLandmarker) {
                this._initFaceMediaPipe();
            }
            if (this.webcamRunning) {
                this.callbacks.onFaceHud({ visible: true, text: "Wajah: Memuat AI...", tone: "neutral" });
            }
        } else {
            this.latestFaceLandmarks = null;
            this.latestFaceBlendshapes = null;
            this.latestFaceContext = null;
            this.callbacks.onFaceHud({ visible: false, text: "", tone: "neutral" });
        }
        if (this.webcamRunning && this.handLandmarker) {
            this._emitActiveStatus();
        }
        return this.enableFaceAi;
    }

    async startCamera() {
        if (this.webcamRunning || this.isStartingCamera) return true;
        this.callbacks.onError("", { fallbackRecommended: false });

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.callbacks.onError(
                "Pelayar tidak menyokong akses kamera pada sambungan ini. Anda boleh tukar kepada soalan pilihan jawapan.",
                { fallbackRecommended: true }
            );
            return false;
        }

        this.isStartingCamera = true;
        this.callbacks.onCameraStateChange({ state: "starting" });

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

            this.activeStream = stream;
            this.video.style.display = "block";
            this.video.srcObject = stream;

            try {
                await this.video.play();
            } catch (playErr) {
                console.warn("Autoplay notice:", playErr);
            }

            if (this.video.readyState < 2) {
                await Promise.race([
                    new Promise(res => this.video.addEventListener("loadeddata", res, { once: true })),
                    new Promise(res => setTimeout(res, 1500)),
                ]);
            }

            this.canvas.width = this.video.videoWidth || 640;
            this.canvas.height = this.video.videoHeight || 480;
            this.webcamRunning = true;
            this.lastVideoTime = -1;
            this.segmenter.reset();
            this.motionTracker.reset();
            this.smoother.reset();
            this.stepClassifier.reset();
            this.consecutiveMatches = 0;
            this.hasShownHoldHint = false;
            this.lastDynFeedbackUntil = 0;
            this.lastPrimaryWrist = null;

            this.callbacks.onCameraStateChange({ state: "running" });
            this.callbacks.onFaceHud({
                visible: this.enableFaceAi,
                text: this.faceLandmarker ? "Wajah: Bersedia" : "Wajah: Memuat AI...",
                tone: "neutral",
            });

            this.preloadDataset();

            if (this.handLandmarker) {
                if (this.enableFaceAi && !this.faceLandmarker) this._initFaceMediaPipe();
                if ((!this.isStaticSign || this.hasDynamicQuestions) && !this.poseLandmarker) {
                    this._initPoseMediaPipe();
                }
                this._emitActiveStatus();
                this.callbacks.onFeedback(
                    this.isStaticSign
                        ? `Tunjukkan isyarat "${this.signWord}" dan tahan pegun...`
                        : `Sedia — Lakukan gerakan "${this.signWord}" lalu berhenti sekejap...`,
                    "normal"
                );
            } else {
                this.callbacks.onStatus(
                    this.isStaticSign ? "Memuatkan AI Tangan..." : "Memuatkan AI Dinamik...",
                    "loading"
                );
                this.callbacks.onFeedback("Kamera aktif! Memuatkan pengesan AI...", "normal");
                this._initMediaPipe();
            }

            this.rafId = window.requestAnimationFrame(this._boundLoop);
            return true;
        } catch (err) {
            console.error("Kamera kuiz tidak dapat diakses:", err);
            this._releaseStream();
            const msg = err.name === "NotAllowedError" || err.name === "PermissionDeniedError"
                ? "Akses kamera tidak dibenarkan. Anda boleh benarkan kamera di pelayar atau jawab secara pilihan jawapan."
                : err.name === "NotFoundError" || err.name === "DevicesNotFoundError"
                ? "Tiada kamera dijumpai pada peranti ini. Anda boleh jawab soalan ini secara pilihan jawapan."
                : err.name === "NotReadableError" || err.name === "TrackStartError"
                ? "Kamera sedang digunakan oleh aplikasi lain. Tutup aplikasi tersebut atau jawab secara pilihan jawapan."
                : "Gagal membuka kamera. Anda boleh jawab soalan ini secara pilihan jawapan.";
            this.callbacks.onError(msg, { fallbackRecommended: true });
            this.callbacks.onCameraStateChange({ state: "stopped" });
            return false;
        } finally {
            this.isStartingCamera = false;
        }
    }

    stopCamera() {
        this.webcamRunning = false;
        if (this.rafId !== null) {
            window.cancelAnimationFrame(this.rafId);
            this.rafId = null;
        }
        this.latestFaceLandmarks = null;
        this.latestFaceBlendshapes = null;
        this.latestFaceContext = null;
        this.latestPoseLandmarks = null;
        this.latestPoseContext = null;
        this.lastPrimaryWrist = null;
        this.segmenter.reset();
        this.motionTracker.reset();
        this.stepClassifier.reset();
        this.lastDynFeedbackUntil = 0;

        this._releaseStream();
        if (this.ctx && this.canvas) {
            this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
        }
        this.callbacks.onFaceHud({ visible: false, text: "", tone: "neutral" });
        this.callbacks.onConfidence(0, "0%");
        this.callbacks.onStatus("Kamera Ditutup", "idle");
        this.callbacks.onCameraStateChange({ state: "stopped" });
    }

    destroy() {
        this.stopCamera();
        if (typeof window !== "undefined") {
            window.removeEventListener("pagehide", this._boundStop);
            window.removeEventListener("beforeunload", this._boundStop);
        }
    }

    _releaseStream() {
        if (this.activeStream) {
            this.activeStream.getTracks().forEach(track => track.stop());
            this.activeStream = null;
        }
        if (this.video && this.video.srcObject) {
            this.video.srcObject.getTracks().forEach(track => track.stop());
            this.video.srcObject = null;
        }
        if (this.video) {
            this.video.style.display = "none";
        }
    }

    _refreshDynamicInfo() {
        this.dynamicModeInfo = getDynamicModeSummary({
            targetLabel: this.targetSign,
            signWord: this.signWord,
            stepClassifier: this.stepClassifier,
            dynamicEngine: this.dynamicEngine,
        });
        this.callbacks.onDynamicMode(this.dynamicModeInfo);
        this.callbacks.onStepProgress(0, this.dynamicModeInfo.stepNames);
    }

    _emitActiveStatus() {
        const text = this.enableFaceAi
            ? (this.isStaticSign ? "Mengimbas Tangan + Wajah" : "Dinamik: 2 Tangan + Bahu + Wajah")
            : (this.isStaticSign ? "Mengimbas Tangan" : "Dinamik: 2 Tangan + Bahu");
        this.callbacks.onStatus(text, "active");
    }

    async _getVisionRuntime() {
        if (!this.visionRuntimePromise) {
            this.visionRuntimePromise = (async () => {
                const mod = await import(
                    "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs"
                );
                const fileset = await mod.FilesetResolver.forVisionTasks(
                    "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm"
                );
                return { mod, fileset };
            })().catch(err => {
                this.visionRuntimePromise = null;
                throw err;
            });
        }
        return this.visionRuntimePromise;
    }

    async _initFaceMediaPipe() {
        if (this.faceLandmarker) return this.faceLandmarker;
        if (this.faceInitPromise) return this.faceInitPromise;

        this.faceInitPromise = (async () => {
            try {
                const { mod, fileset } = await this._getVisionRuntime();
                const { FaceLandmarker } = mod;
                const opts = delegate => ({
                    baseOptions: {
                        modelAssetPath: "https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task",
                        delegate,
                    },
                    runningMode: "VIDEO",
                    numFaces: 1,
                    outputFaceBlendshapes: true,
                    minFaceDetectionConfidence: 0.5,
                    minTrackingConfidence: 0.5,
                });
                try {
                    this.faceLandmarker = await FaceLandmarker.createFromOptions(fileset, opts("GPU"));
                } catch {
                    this.faceLandmarker = await FaceLandmarker.createFromOptions(fileset, opts("CPU"));
                }
                return this.faceLandmarker;
            } catch (err) {
                console.warn("FaceLandmarker tidak tersedia dalam kuiz:", err);
                this.callbacks.onFaceHud({ visible: this.enableFaceAi, text: "Wajah: Mod Tangan Sahaja", tone: "warn" });
                return null;
            } finally {
                this.faceInitPromise = null;
            }
        })();

        return this.faceInitPromise;
    }

    async _initPoseMediaPipe() {
        if (this.poseLandmarker) return this.poseLandmarker;
        if (this.poseInitPromise) return this.poseInitPromise;

        this.poseInitPromise = (async () => {
            try {
                const { mod, fileset } = await this._getVisionRuntime();
                const { PoseLandmarker } = mod;
                const opts = delegate => ({
                    baseOptions: {
                        modelAssetPath: "https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_lite/float16/1/pose_landmarker_lite.task",
                        delegate,
                    },
                    runningMode: "VIDEO",
                    numPoses: 1,
                    minPoseDetectionConfidence: 0.45,
                    minPosePresenceConfidence: 0.45,
                    minTrackingConfidence: 0.45,
                });
                try {
                    this.poseLandmarker = await PoseLandmarker.createFromOptions(fileset, opts("GPU"));
                } catch {
                    this.poseLandmarker = await PoseLandmarker.createFromOptions(fileset, opts("CPU"));
                }
                return this.poseLandmarker;
            } catch (err) {
                console.warn("PoseLandmarker tidak tersedia dalam kuiz:", err);
                return null;
            } finally {
                this.poseInitPromise = null;
            }
        })();

        return this.poseInitPromise;
    }

    async _initMediaPipe() {
        if (this.handLandmarker) return this.handLandmarker;
        if (this.initPromise) return this.initPromise;

        this.initPromise = (async () => {
            try {
                const { mod, fileset } = await this._getVisionRuntime();
                const { HandLandmarker } = mod;
                const opts = delegate => ({
                    baseOptions: {
                        modelAssetPath: "https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task",
                        delegate,
                    },
                    runningMode: "VIDEO",
                    numHands: this.hasDynamicQuestions || !this.isStaticSign ? 2 : 1,
                    minHandDetectionConfidence: 0.5,
                    minTrackingConfidence: 0.5,
                });
                try {
                    this.handLandmarker = await HandLandmarker.createFromOptions(fileset, opts("GPU"));
                } catch {
                    this.handLandmarker = await HandLandmarker.createFromOptions(fileset, opts("CPU"));
                }

                if (this.enableFaceAi && !this.faceLandmarker) this._initFaceMediaPipe();
                if ((this.hasDynamicQuestions || !this.isStaticSign) && !this.poseLandmarker) {
                    this._initPoseMediaPipe();
                }

                this.modelLoadFailed = false;
                if (this.webcamRunning) {
                    this._emitActiveStatus();
                    this.callbacks.onFeedback(
                        this.isStaticSign
                            ? `Tunjukkan isyarat "${this.signWord}" dan tahan pegun...`
                            : `Sedia — Lakukan gerakan "${this.signWord}" lalu berhenti sekejap...`,
                        "normal"
                    );
                }
                return this.handLandmarker;
            } catch (err) {
                console.error("Gagal memuatkan MediaPipe untuk kuiz:", err);
                this.modelLoadFailed = true;
                this.callbacks.onStatus("Model AI Luar Talian", "warn");
                this.callbacks.onError(
                    "Model AI tidak dapat dimuatkan. Sila tukar kepada soalan pilihan jawapan.",
                    { fallbackRecommended: true }
                );
                return null;
            } finally {
                this.initPromise = null;
            }
        })();

        return this.initPromise;
    }

    _predictWebcam() {
        if (!this.webcamRunning) return;

        if (!this.handLandmarker) {
            if (this.modelLoadFailed) {
                this.callbacks.onFeedback("Pengesan AI gagal dimuatkan. Gunakan pilihan jawapan di bawah.", "normal");
            }
            this.rafId = window.requestAnimationFrame(this._boundLoop);
            return;
        }

        if (this.video.readyState >= 2 && this.video.videoWidth > 0 && this.lastVideoTime !== this.video.currentTime) {
            this.lastVideoTime = this.video.currentTime;
            if (this.canvas.width !== this.video.videoWidth || this.canvas.height !== this.video.videoHeight) {
                this.canvas.width = this.video.videoWidth;
                this.canvas.height = this.video.videoHeight;
            }

            let results = null;
            const nowMs = performance.now();
            try {
                const handTs = Math.max(nowMs, this.lastHandTs + 1);
                this.lastHandTs = handTs;
                results = this.handLandmarker.detectForVideo(this.video, handTs);
            } catch (err) {
                console.warn("Ralat imbasan frame kuiz:", err);
            }

            if (!this.isStaticSign) {
                const tick = ++this.auxFrameTick;
                if ((tick % 2) === 0 && this.poseLandmarker) {
                    try {
                        const poseTs = Math.max(performance.now(), this.lastPoseTs + 1);
                        this.lastPoseTs = poseTs;
                        const poseRes = this.poseLandmarker.detectForVideo(this.video, poseTs);
                        this.latestPoseLandmarks = poseRes?.landmarks?.[0] || null;
                    } catch {}
                } else if (this.enableFaceAi && this.faceLandmarker) {
                    try {
                        const faceTs = Math.max(performance.now(), this.lastFaceTs + 1);
                        this.lastFaceTs = faceTs;
                        const faceRes = this.faceLandmarker.detectForVideo(this.video, faceTs);
                        this.latestFaceLandmarks = faceRes?.faceLandmarks?.[0] || null;
                        this.latestFaceBlendshapes = faceRes?.faceBlendshapes?.[0]?.categories || null;
                    } catch {}
                }
            } else if (this.enableFaceAi && this.faceLandmarker && (++this.faceFrameTick % 2) === 0) {
                try {
                    const faceTs = Math.max(performance.now(), this.lastFaceTs + 1);
                    this.lastFaceTs = faceTs;
                    const faceRes = this.faceLandmarker.detectForVideo(this.video, faceTs);
                    this.latestFaceLandmarks = faceRes?.faceLandmarks?.[0] || null;
                    this.latestFaceBlendshapes = faceRes?.faceBlendshapes?.[0]?.categories || null;
                } catch {}
            }

            const handsLm = (results?.landmarks?.length > 0) ? results.landmarks : [];
            const { primary: landmarks } = selectHandsOrder(handsLm, results?.handednesses || null, "Right", this.lastPrimaryWrist);
            const prevWristForVec = this.lastPrimaryWrist;
            this.lastPrimaryWrist = landmarks?.[0] ? { x: landmarks[0].x, y: landmarks[0].y } : null;

            this.latestPoseContext = (!this.isStaticSign && this.latestPoseLandmarks)
                ? extractPoseContext(this.latestPoseLandmarks)
                : null;
            this.latestFaceContext = this.enableFaceAi
                ? extractFaceContext(landmarks, this.latestFaceLandmarks, this.latestFaceBlendshapes)
                : null;

            this._updateFaceHud();

            this.ctx.save();
            this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

            if (!this.isStaticSign && this.latestPoseContext?.hasPose) {
                drawPoseAnchors(this.ctx, this.latestPoseLandmarks, this.canvas.width, this.canvas.height, this.latestPoseContext);
            }
            if (this.enableFaceAi && this.latestFaceLandmarks && this.latestFaceContext?.hasFace) {
                drawFaceAnchors(this.ctx, this.latestFaceLandmarks, this.canvas.width, this.canvas.height, this.latestFaceContext);
            }
            if (handsLm.length > 0) {
                handsLm.forEach((h, hIdx) => drawHandSkeleton(this.ctx, h, this.canvas.width, this.canvas.height, hIdx));
            }

            if (!this.evaluationPaused && this.targetSign) {
                if (!this.isStaticSign) {
                    this._evaluateDynamicFrame({
                        handsLm,
                        landmarks,
                        handednesses: results?.handednesses || null,
                        prevWristForVec,
                        nowMs,
                    });
                } else {
                    this._evaluateStaticFrame(landmarks);
                }
            }

            this.ctx.restore();
        }

        this.rafId = window.requestAnimationFrame(this._boundLoop);
    }

    _updateFaceHud() {
        if (!this.enableFaceAi) {
            this.callbacks.onFaceHud({ visible: false, text: "", tone: "neutral" });
            return;
        }
        if (!this.faceLandmarker) {
            this.callbacks.onFaceHud({ visible: true, text: "Wajah: Memuat AI...", tone: "neutral" });
        } else if (this.latestFaceContext?.hasFace) {
            const zoneTag = (this.latestFaceContext.zone && this.latestFaceContext.zone !== "bebas")
                ? ` · Zon ${this.latestFaceContext.zoneLabel}`
                : "";
            this.callbacks.onFaceHud({
                visible: true,
                text: `Wajah: ${this.latestFaceContext.expressionLabel}${zoneTag}`,
                tone: "ok",
            });
        } else {
            this.callbacks.onFaceHud({ visible: true, text: "Wajah: Tidak Kelihatan", tone: "warn" });
        }
    }

    _evaluateDynamicFrame({ handsLm, landmarks, handednesses, prevWristForVec, nowMs }) {
        if (landmarks) {
            this.motionTracker.push(landmarks);
            if (this.segmenter.state === "CAPTURING" || !this.motionTracker.isStill(0.03)) {
                const trailJoint = this.targetSign === "J" ? "pinky" : (this.targetSign === "Z" ? "index" : "palm");
                const trail = this.motionTracker.getTrail(trailJoint);
                if (trail.length > 1) {
                    const theme = getOverlayThemeColors();
                    this.ctx.save();
                    this.ctx.beginPath();
                    this.ctx.strokeStyle = this.segmenter.state === "CAPTURING" ? theme.blueLight : theme.yellow;
                    this.ctx.lineWidth = 6;
                    this.ctx.lineCap = "round";
                    this.ctx.lineJoin = "round";
                    trail.forEach((pt, i) => {
                        const tx = pt.x * this.canvas.width;
                        const ty = pt.y * this.canvas.height;
                        if (i === 0) this.ctx.moveTo(tx, ty);
                        else this.ctx.lineTo(tx, ty);
                    });
                    this.ctx.stroke();
                    this.ctx.restore();
                }
            }
        }

        const frameVec146 = landmarks
            ? buildMultimodalVector(
                handsLm,
                handednesses,
                this.enableFaceAi ? this.latestFaceContext : null,
                this.latestPoseContext,
                prevWristForVec
            )
            : null;

        if (this.stepClassifier.hasTemplates(this.targetSign)) {
            const stepRes = this.stepClassifier.update(frameVec146, {
                targetLabel: this.targetSign,
                mode: "target-locked",
                nowMs,
            });
            this.callbacks.onStepProgress(stepRes.currentStep, stepRes.stepNames);

            if (stepRes.completed) {
                const pctVal = Math.max(60, Math.min(100, Math.round(stepRes.confidence || 85)));
                this.evaluationPaused = true;
                this.callbacks.onConfidence(pctVal, `${pctVal}%`);
                this.callbacks.onFeedback(`Hebat! Semua ${stepRes.totalSteps} langkah "${this.signWord}" tepat!`, "success");
                this.callbacks.onMatch({ confidence: pctVal });
                return;
            }

            if (nowMs >= this.lastDynFeedbackUntil) {
                const nextName = stepRes.stepNames[stepRes.currentStep] || `Langkah ${stepRes.currentStep + 1}`;
                const progPct = stepRes.totalSteps > 0
                    ? Math.round(((stepRes.currentStep + (stepRes.confidence / 100) * 0.6) / stepRes.totalSteps) * 100)
                    : 0;
                const clamped = Math.min(99, progPct);
                this.callbacks.onConfidence(clamped, `${clamped}%`);
                this.callbacks.onFeedback(
                    stepRes.status === "step_advanced"
                        ? `Bagus! Sekarang buat "${nextName}"...`
                        : (stepRes.status === "timeout_reset"
                            ? `Masa langkah tamat — cuba semula dari "${stepRes.stepNames[0] || "Langkah 1"}"`
                            : (landmarks
                                ? `Buat "${nextName}" (${stepRes.currentStep + 1}/${stepRes.totalSteps})...`
                                : "Arahkan tangan & bahu anda ke dalam kotak kamera...")),
                    stepRes.status === "step_advanced" ? "success" : "normal"
                );
            }
            return;
        }

        const segRes = this.segmenter.pushFrame({
            frameVec: frameVec146,
            handsLm,
            primaryHand: landmarks,
            faceContext: this.enableFaceAi ? this.latestFaceContext : null,
            timestampMs: nowMs,
        });

        if (segRes.event === "started") {
            this.lastDynFeedbackUntil = 0;
            this.callbacks.onFeedback(`Mengesan gerakan... Buat isyarat "${this.signWord}" lalu berhenti sekejap.`, "normal");
            this.callbacks.onConfidence(35, "35%");
        } else if (segRes.state === "CAPTURING") {
            const liveProg = Math.min(72, 35 + Math.round((segRes.durationMs || 0) / 45));
            this.callbacks.onConfidence(liveProg, `${liveProg}%`);
        } else if (segRes.event === "too_short") {
            this.lastDynFeedbackUntil = nowMs + 1600;
            this.callbacks.onFeedback("Gerakan terlalu singkat. Gerakkan tangan dengan lebih jelas.", "normal");
            this.callbacks.onConfidence(20, "20%");
        } else if (segRes.event === "completed") {
            const evalRes = this.dynamicEngine.evaluateClip({
                mode: "target-locked",
                targetLabel: this.targetSign,
                clipFrames: segRes.clip,
                handsHistory: segRes.handsHistory,
                faceHistory: segRes.faceHistory,
                faceAiEnabled: this.enableFaceAi,
            });
            const pctVal = Math.max(0, Math.min(100, Math.round(evalRes.confidence || 0)));
            this.lastDynFeedbackUntil = nowMs + 2200;
            this.callbacks.onConfidence(pctVal, `${pctVal}%`);

            if (evalRes.matched) {
                this.evaluationPaused = true;
                this.callbacks.onFeedback(evalRes.hint || `Tepat sekali! Isyarat "${this.signWord}" betul!`, "success");
                this.callbacks.onMatch({ confidence: Math.max(60, pctVal || 85) });
            } else {
                this.callbacks.onFeedback(evalRes.hint || `Cuba sekali lagi gerakan "${this.signWord}"...`, "normal");
            }
        } else if (nowMs >= this.lastDynFeedbackUntil) {
            if (landmarks) {
                this.callbacks.onFeedback(`Sedia — Lakukan gerakan "${this.signWord}" lalu berhenti sekejap.`, "normal");
            } else {
                this.callbacks.onFeedback("Arahkan tangan & bahu anda ke dalam kotak kamera...", "normal");
                this.callbacks.onConfidence(0, "0%");
            }
        }
    }

    _evaluateStaticFrame(landmarks) {
        if (!landmarks) {
            this.consecutiveMatches = 0;
            this.hasShownHoldHint = false;
            this.callbacks.onFeedback("Arahkan tangan anda ke dalam kotak kamera...", "normal");
            this.callbacks.onConfidence(0, "0%");
            return;
        }

        this.motionTracker.push(landmarks);
        const evalResult = evaluateStaticSign({
            landmarks,
            targetLabel: this.targetSign,
            signWord: this.signWord,
            knn: this.knn,
            motionTracker: this.motionTracker,
            faceContext: this.latestFaceContext,
            enableFaceAi: this.enableFaceAi,
            strictQuizMode: this.strictQuizMode,
        });

        const displayConf = Math.max(0, Math.min(100, Math.round(evalResult.confidence || 0)));
        this.callbacks.onConfidence(displayConf, `${displayConf}%`);

        if (evalResult.matched) {
            this.consecutiveMatches++;
            if (this.consecutiveMatches === 2 && !this.hasShownHoldHint) {
                this.hasShownHoldHint = true;
                this.callbacks.onHoldHint();
            }
            const prefix = evalResult.faceHintOk ? `${evalResult.faceHintOk} ` : "Bagus! ";
            this.callbacks.onFeedback(
                `${prefix}Tahan (${this.consecutiveMatches}/${this.targetFramesRequired})...`,
                "success"
            );

            if (this.consecutiveMatches >= this.targetFramesRequired) {
                this.evaluationPaused = true;
                this.consecutiveMatches = 0;
                this.callbacks.onFeedback(`Tahniah! Isyarat "${this.signWord}" tepat!`, "success");
                this.callbacks.onMatch({ confidence: displayConf });
            }
        } else {
            this.consecutiveMatches = Math.max(0, this.consecutiveMatches - 1);
            if (this.consecutiveMatches === 0) this.hasShownHoldHint = false;
            this.callbacks.onFeedback(evalResult.hint, "normal");
        }
    }
}
