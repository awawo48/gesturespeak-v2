import test from "node:test";
import assert from "node:assert/strict";

import {
    evaluateStaticSign,
    getDynamicModeSummary,
} from "../../public/js/sign-camera-engine.js";
import {
    KnnClassifier,
    buildFeatureVector,
    DynamicGestureEngine,
    StepSequenceClassifier,
} from "../../public/js/gesture-ai.js";

function makeHandLandmarks({ indexUp = false, middleUp = false, ringUp = false, pinkyUp = false, thumbOut = false } = {}) {
    const lm = Array.from({ length: 21 }, () => ({ x: 0.5, y: 0.6, z: 0 }));
    lm[0] = { x: 0.5, y: 0.85, z: 0 }; // wrist

    // Thumb MCP(2) & Tip(4)
    lm[2] = { x: 0.44, y: 0.72, z: 0 };
    lm[4] = { x: thumbOut ? 0.34 : 0.46, y: 0.64, z: 0 };

    // Index: MCP(5), PIP(6), TIP(8)
    lm[5] = { x: 0.45, y: 0.62, z: 0 };
    lm[6] = { x: 0.45, y: 0.52, z: 0 };
    lm[8] = { x: 0.45, y: indexUp ? 0.36 : 0.60, z: 0 };

    // Middle: MCP(9), PIP(10), TIP(12)
    lm[9] = { x: 0.50, y: 0.60, z: 0 };
    lm[10] = { x: 0.50, y: 0.50, z: 0 };
    lm[12] = { x: 0.50, y: middleUp ? 0.34 : 0.60, z: 0 };

    // Ring: MCP(13), PIP(14), TIP(16)
    lm[13] = { x: 0.55, y: 0.62, z: 0 };
    lm[14] = { x: 0.55, y: 0.52, z: 0 };
    lm[16] = { x: 0.55, y: ringUp ? 0.36 : 0.60, z: 0 };

    // Pinky: MCP(17), PIP(18), TIP(20)
    lm[17] = { x: 0.60, y: 0.65, z: 0 };
    lm[18] = { x: 0.60, y: 0.56, z: 0 };
    lm[20] = { x: 0.60, y: pinkyUp ? 0.40 : 0.64, z: 0 };

    return lm;
}

test("strictQuizMode rejects untrained static labels instead of auto-passing hand presence", () => {
    const lm = makeHandLandmarks({ indexUp: true, middleUp: true });
    const strictRes = evaluateStaticSign({
        landmarks: lm,
        targetLabel: "UNTRAINED_XYZ",
        signWord: "Untrained",
        strictQuizMode: true,
    });
    assert.equal(strictRes.matched, false);
    assert.equal(strictRes.confidence, 0);

    const practiceRes = evaluateStaticSign({
        landmarks: lm,
        targetLabel: "UNTRAINED_XYZ",
        signWord: "Untrained",
        strictQuizMode: false,
    });
    assert.equal(practiceRes.matched, true);
});

test("evaluateStaticSign matches built-in geometry shapes and rejects mismatched or moving hands", () => {
    const vHand = makeHandLandmarks({ indexUp: true, middleUp: true });
    const okV = evaluateStaticSign({
        landmarks: vHand,
        targetLabel: "V",
        signWord: "V",
        strictQuizMode: true,
    });
    assert.equal(okV.matched, true);
    assert.ok(okV.confidence >= 90);

    const wrongForFive = evaluateStaticSign({
        landmarks: vHand,
        targetLabel: "5",
        signWord: "Lima",
        strictQuizMode: true,
    });
    assert.equal(wrongForFive.matched, false);

    const movingTracker = { isStill: () => false };
    const movingRes = evaluateStaticSign({
        landmarks: vHand,
        targetLabel: "V",
        signWord: "V",
        motionTracker: movingTracker,
        strictQuizMode: true,
    });
    assert.equal(movingRes.matched, false);
});

test("evaluateStaticSign uses KNN samples when target label is trained", () => {
    const openPalm = makeHandLandmarks({ indexUp: true, middleUp: true, ringUp: true, pinkyUp: true, thumbOut: true });
    const fist = makeHandLandmarks({ thumbOut: true });
    const knn = new KnnClassifier(3);
    const vecQ = buildFeatureVector(openPalm, null);
    const vecOther = buildFeatureVector(fist, null);
    knn.load([
        { label: "Q", f: vecQ },
        { label: "Q", f: vecQ },
        { label: "Q", f: vecQ },
        { label: "X", f: vecOther },
        { label: "X", f: vecOther },
    ]);

    const hit = evaluateStaticSign({
        landmarks: openPalm,
        targetLabel: "Q",
        signWord: "Q",
        knn,
        strictQuizMode: true,
    });
    assert.equal(hit.matched, true);
    assert.ok(hit.confidence >= 50);

    const miss = evaluateStaticSign({
        landmarks: fist,
        targetLabel: "Q",
        signWord: "Q",
        knn,
        strictQuizMode: true,
    });
    assert.equal(miss.matched, false);
});

test("getDynamicModeSummary accurately detects tracker, DTW, steps, and mirror modes", () => {
    const stepClassifier = new StepSequenceClassifier();
    const dynamicEngine = new DynamicGestureEngine({ audience: "student" });

    assert.equal(
        getDynamicModeSummary({ targetLabel: "J", signWord: "J", stepClassifier, dynamicEngine }).mode,
        "tracker"
    );
    assert.equal(
        getDynamicModeSummary({ targetLabel: "BUKU", signWord: "Buku", stepClassifier, dynamicEngine }).mode,
        "mirror"
    );

    dynamicEngine.setTemplates([
        { label: "BUKU", frames: Array.from({ length: 12 }, () => new Array(63).fill(0.1)) },
    ]);
    assert.equal(
        getDynamicModeSummary({ targetLabel: "BUKU", signWord: "Buku", stepClassifier, dynamicEngine }).mode,
        "dtw"
    );

    stepClassifier.load([
        {
            label: "BUKU",
            steps: [
                { name: "Buka", f: new Array(63).fill(0.1) },
                { name: "Tutup", f: new Array(63).fill(0.2) },
            ],
        },
    ]);
    const stepInfo = getDynamicModeSummary({ targetLabel: "BUKU", signWord: "Buku", stepClassifier, dynamicEngine });
    assert.equal(stepInfo.mode, "steps");
    assert.equal(stepInfo.totalSteps, 2);
});
