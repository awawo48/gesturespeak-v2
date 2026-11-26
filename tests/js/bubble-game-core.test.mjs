import test from "node:test";
import assert from "node:assert/strict";
import {
    GEOMETRIC_STATIC_LABELS,
    computeBubbleDimensions,
    computeSpawnXRange,
    evaluateGeometricHand,
    computeRoundStars,
    createGameSession,
} from "../../public/js/bubble-game-core.js";

function makePoseHand({ thumb = false, index = false, middle = false, ring = false, pinky = false } = {}) {
    const lm = Array.from({ length: 21 }, () => ({ x: 0.5, y: 0.6, z: 0 }));
    lm[0] = { x: 0.5, y: 0.8, z: 0 };
    // Thumb CMC/MCP(2) & Tip(4)
    lm[2] = { x: 0.45, y: 0.68, z: 0 };
    lm[4] = { x: thumb ? 0.34 : 0.47, y: 0.62, z: 0 };
    // Finger PIPs (6, 10, 14, 18) at y=0.55; Tips (8, 12, 16, 20) up=0.32 or curled=0.65
    const setFinger = (pip, tip, x, up) => {
        lm[pip] = { x, y: 0.55, z: 0 };
        lm[tip] = { x, y: up ? 0.32 : 0.65, z: 0 };
    };
    setFinger(6, 8, 0.46, index);
    setFinger(10, 12, 0.50, middle);
    setFinger(14, 16, 0.54, ring);
    setFinger(18, 20, 0.58, pinky);
    return lm;
}

test("computeSpawnXRange keeps long words out of desktop PiP zone and fits mobile 390px cleanly", () => {
    const dims = computeBubbleDimensions("TERIMA KASIH");
    assert.ok(dims.width > 110);
    assert.equal(dims.halfWidth, dims.width / 2);

    const desktop = computeSpawnXRange(1280, dims.halfWidth, true);
    assert.ok(desktop.minX >= dims.halfWidth + 12);
    assert.ok(desktop.maxX + dims.halfWidth <= Math.min(1280 * 0.66, 1280 - 280) + 1e-6);
    assert.ok(desktop.minX <= desktop.maxX);

    const mobile = computeSpawnXRange(390, dims.halfWidth, false);
    assert.ok(mobile.minX >= dims.halfWidth + 12);
    assert.ok(mobile.maxX <= 390 - dims.halfWidth - 12);
    assert.ok(mobile.minX <= mobile.maxX);
});

test("evaluateGeometricHand matches whitelisted shapes and never false-positives on KNN-only signs", () => {
    assert.ok(GEOMETRIC_STATIC_LABELS.has("B"));
    assert.ok(!GEOMETRIC_STATIC_LABELS.has("G"));

    const handB = makePoseHand({ thumb: false, index: true, middle: true, ring: true, pinky: true });
    assert.equal(evaluateGeometricHand(handB, new Set(["B", "G"])).label, "B");

    const handL = makePoseHand({ thumb: true, index: true });
    assert.equal(evaluateGeometricHand(handL, new Set(["L", "A"])).label, "L");

    const handV = makePoseHand({ index: true, middle: true });
    assert.equal(evaluateGeometricHand(handV, new Set(["V"])).label, "V");

    const hand5 = makePoseHand({ thumb: true, index: true, middle: true, ring: true, pinky: true });
    assert.equal(evaluateGeometricHand(hand5, new Set(["5"])).label, "5");

    const handI = makePoseHand({ pinky: true });
    assert.equal(evaluateGeometricHand(handI, new Set(["I"]), false).label, "I");
    assert.equal(evaluateGeometricHand(handI, new Set(["I"]), true).label, null);

    // Crucial anti-goal: open hand with only KNN-only candidates ('G', 'Q') MUST NOT match by default
    const resKnnOnly = evaluateGeometricHand(hand5, new Set(["G", "Q"]));
    assert.equal(resKnnOnly.label, null);
    assert.equal(resKnnOnly.confidence, 0);
});

test("createGameSession caps active dynamic bubbles to 1 and completes 10-bubble round with combo XP", () => {
    const pool = [
        { id: 1, ai_key: "SAYA", word: "Saya", is_static: false },
        { id: 2, ai_key: "TERIMA_KASIH", word: "Terima Kasih", is_static: false },
        { id: 3, ai_key: "J", word: "J", is_static: false },
        { id: 4, ai_key: "A", word: "A", is_static: true },
        { id: 5, ai_key: "B", word: "B", is_static: true },
    ];
    let seed = 1;
    const rng = () => ((seed = (seed * 16807) % 2147483647) - 1) / 2147483646;

    const session = createGameSession({ pool, totalBubbles: 10, maxActive: 3, holdDurationMs: 750, rng });
    const active = session.spawnUpToMax(1280, true);
    assert.equal(active.length, 3);
    assert.ok(active.filter(b => !b.is_static).length <= 1);

    for (let i = 0; i < 10; i++) {
        session.spawnUpToMax(1280, true);
        const st = session.getState();
        assert.ok(st.activeBubbles.filter(b => !b.is_static).length <= 1);

        const target = st.activeBubbles[0];
        if (target.is_static) {
            const p1 = session.applyStaticDetection({ detectedKey: target.ai_key, confidence: 85, dtMs: 500 });
            assert.equal(p1.poppedBubble, null);
            assert.equal(p1.lockedBubbleId, target.id);
            const p2 = session.applyStaticDetection({ detectedKey: target.ai_key, confidence: 85, dtMs: 300 });
            assert.equal(p2.poppedBubble.id, target.id);
            if (i === 0) assert.equal(p2.xpGained, 10);
            if (i === 1) assert.equal(p2.xpGained, 15);
        } else {
            const d1 = session.applyDynamicDetection({ detectedKey: target.ai_key, confidence: 78 });
            assert.equal(d1.poppedBubble.id, target.id);
            if (i === 0) assert.equal(d1.xpGained, 10);
            if (i === 1) assert.equal(d1.xpGained, 15);
        }
    }

    const end = session.getState();
    assert.equal(end.isFinished, true);
    assert.equal(end.poppedCount, 10);
    assert.equal(end.maxCombo, 10);
    assert.equal(end.score, 275);
});

test("bouncing resets combo without ending game, triggers 0.5x speed + auto-hint at 2 bounces, and morphs on swap at 4 bounces", () => {
    const pool = [
        { id: 1, ai_key: "A", word: "A", is_static: true },
        { id: 2, ai_key: "B", word: "B", is_static: true },
        { id: 3, ai_key: "SAYA", word: "Saya", is_static: false },
    ];
    const session = createGameSession({ pool, totalBubbles: 10, maxActive: 2, baseFallSpeed: 100, rng: () => 0.99 });
    // With rng=0.99, first bubble is dynamic 'SAYA', second must be static ('B') due to 1-dynamic cap!
    const initial = session.spawnUpToMax(1000, true);
    const staticBubble = initial.find(b => b.is_static);
    assert.ok(staticBubble);

    // Measure normal static fall delta over 0.1s
    const y0 = staticBubble.y;
    session.stepPhysics(0.1, 400);
    const normalDelta = staticBubble.y - y0;
    assert.ok(Math.abs(normalDelta - 10) < 1e-4);

    // Force 1st & 2nd bounce on staticBubble
    const bounce1 = session.stepPhysics(5, 400);
    assert.ok(bounce1.bouncedIds.includes(staticBubble.id));
    assert.equal(session.getState().isFinished, false);

    const bounce2 = session.stepPhysics(5, 400);
    assert.ok(bounce2.autoHintTriggeredIds.includes(staticBubble.id));
    assert.equal(session.getState().autoHintBubbleId, staticBubble.id);

    // Speed after 2 bounces must be 0.5x (5px over 0.1s instead of 10px)
    const yAfter2 = staticBubble.y;
    session.stepPhysics(0.1, 400);
    assert.ok(Math.abs((staticBubble.y - yAfter2) - 5) < 1e-4);

    // 3rd bounce -> swap still rejected
    session.stepPhysics(10, 400);
    assert.equal(staticBubble.bounces, 3);
    assert.equal(session.swapBubble(staticBubble.id).swapped, false);

    // 4th bounce -> canSwap = true, morphs into a DIFFERENT static sign (since 'SAYA' dynamic is already on screen!)
    session.stepPhysics(10, 400);
    assert.equal(staticBubble.bounces, 4);
    assert.equal(staticBubble.canSwap, true);
    const prevKey = staticBubble.ai_key;
    const swapRes = session.swapBubble(staticBubble.id);
    assert.equal(swapRes.swapped, true);
    assert.notEqual(swapRes.bubble.ai_key, prevKey);
    assert.equal(swapRes.bubble.is_static, true);
    assert.equal(swapRes.bubble.bounces, 0);
    assert.equal(session.getState().swappedCount, 1);
    assert.equal(session.getState().poppedCount, 0);
});

test("computeRoundStars matches 3, 2, and 1 star rules", () => {
    assert.equal(computeRoundStars({ poppedCount: 10, totalBubbles: 10, bounceCount: 2, swappedCount: 0 }), 3);
    assert.equal(computeRoundStars({ poppedCount: 10, totalBubbles: 10, bounceCount: 3, swappedCount: 0 }), 2);
    assert.equal(computeRoundStars({ poppedCount: 10, totalBubbles: 10, bounceCount: 6, swappedCount: 1 }), 2);
    assert.equal(computeRoundStars({ poppedCount: 10, totalBubbles: 10, bounceCount: 7, swappedCount: 1 }), 1);
    assert.equal(computeRoundStars({ poppedCount: 10, totalBubbles: 10, bounceCount: 0, swappedCount: 2 }), 1);
});
