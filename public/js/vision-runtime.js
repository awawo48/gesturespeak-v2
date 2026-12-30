/**
 * Sign Cilik — Shared MediaPipe Vision Runtime & Webcam Stream Lifecycle
 *
 * Centralizes:
 * - Singleton MediaPipe Tasks Vision bundle + WASM fileset loading
 * - GPU -> CPU delegate fallback when creating Hand/Face/Pose landmarkers
 * - Webcam acquisition with OverconstrainedError fallback and clean track release
 */

export const MEDIAPIPE_VISION_VERSION = "0.10.14";
export const MEDIAPIPE_VISION_BUNDLE_URL =
    `https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@${MEDIAPIPE_VISION_VERSION}/vision_bundle.mjs`;
export const MEDIAPIPE_VISION_WASM_URL =
    `https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@${MEDIAPIPE_VISION_VERSION}/wasm`;

export const MEDIAPIPE_MODEL_URLS = {
    hand: "https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task",
    face: "https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task",
    pose: "https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_lite/float16/1/pose_landmarker_lite.task",
};

let sharedRuntimePromise = null;

/**
 * Loads the MediaPipe Tasks Vision module and WASM fileset once per page.
 * Resets the cached promise on failure so subsequent retries can succeed.
 */
export async function getVisionRuntime() {
    if (!sharedRuntimePromise) {
        sharedRuntimePromise = (async () => {
            const mod = await import(MEDIAPIPE_VISION_BUNDLE_URL);
            const fileset = await mod.FilesetResolver.forVisionTasks(MEDIAPIPE_VISION_WASM_URL);
            return { mod, fileset };
        })().catch((err) => {
            sharedRuntimePromise = null;
            throw err;
        });
    }
    return sharedRuntimePromise;
}

/**
 * Creates a MediaPipe Landmarker with GPU delegate first, falling back to CPU.
 *
 * @param {object} LandmarkerClass - HandLandmarker | FaceLandmarker | PoseLandmarker
 * @param {object} fileset - FilesetResolver result
 * @param {(delegate: "GPU"|"CPU") => object} makeOptions - factory receiving delegate string
 * @param {{ onGpuFallback?: (err: unknown) => void }} [hooks]
 */
export async function createLandmarkerWithFallback(LandmarkerClass, fileset, makeOptions, hooks = {}) {
    try {
        return await LandmarkerClass.createFromOptions(fileset, makeOptions("GPU"));
    } catch (gpuErr) {
        if (typeof hooks.onGpuFallback === "function") {
            hooks.onGpuFallback(gpuErr);
        }
        return await LandmarkerClass.createFromOptions(fileset, makeOptions("CPU"));
    }
}

/**
 * Acquires a webcam MediaStream with preferred constraints, automatically
 * falling back to generic `{ video: true, audio: false }` on constraint errors.
 *
 * @param {{ videoConstraints?: MediaTrackConstraints|boolean, fallbackConstraints?: MediaStreamConstraints }} [opts]
 */
export async function acquireCameraStream(opts = {}) {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        const err = new Error("getUserMedia is not supported in this browser/context.");
        err.name = "NotSupportedError";
        throw err;
    }

    const videoConstraints = opts.videoConstraints ?? {
        width: { ideal: 640 },
        height: { ideal: 480 },
        facingMode: "user",
    };
    const fallbackConstraints = opts.fallbackConstraints ?? { video: true, audio: false };

    try {
        return await navigator.mediaDevices.getUserMedia({
            video: videoConstraints,
            audio: false,
        });
    } catch (constraintErr) {
        if (
            constraintErr &&
            (constraintErr.name === "OverconstrainedError" ||
                constraintErr.name === "ConstraintNotSatisfiedError")
        ) {
            return await navigator.mediaDevices.getUserMedia(fallbackConstraints);
        }
        throw constraintErr;
    }
}

/**
 * Stops all active media tracks on a stream and/or video element and detaches srcObject.
 *
 * @param {MediaStream|null} [stream]
 * @param {HTMLVideoElement|null} [videoEl]
 * @param {{ hideVideo?: boolean }} [opts]
 */
export function releaseCameraStream(stream = null, videoEl = null, opts = {}) {
    if (stream && typeof stream.getTracks === "function") {
        stream.getTracks().forEach((track) => track.stop());
    }
    if (videoEl) {
        if (videoEl.srcObject && typeof videoEl.srcObject.getTracks === "function") {
            videoEl.srcObject.getTracks().forEach((track) => track.stop());
        }
        videoEl.srcObject = null;
        if (opts.hideVideo) {
            videoEl.style.display = "none";
        }
    }
}
