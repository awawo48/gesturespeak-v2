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

test("losing lives resets combo, triggers auto-hint at 1st miss, swap at 2nd miss, and game over at 0 lives", () => {
    const pool = [
        { id: 1, ai_key: "A", word: "A", is_static: true },
        { id: 2, ai_key: "B", word: "B", is_static: true },
        { id: 3, ai_key: "SAYA", word: "Saya", is_static: false },
    ];
    const session = createGameSession({ pool, totalBubbles: 10, maxActive: 2, maxLives: 3, baseFallSpeed: 100, rng: () => 0.99 });
    const initial = session.spawnUpToMax(1000, true);
    const staticBubble = initial.find(b => b.is_static);
    assert.ok(staticBubble);
    assert.equal(session.getState().lives, 3);

    // Measure normal static fall delta over 0.1s
    const y0 = staticBubble.y;
    session.stepPhysics(0.1, 500);
    assert.ok(Math.abs((staticBubble.y - y0) - 10) < 1e-4);

    // 1st miss -> 2 lives left, triggers auto-hint, slows bubble to 0.72x, swap still rejected
    const miss1 = session.stepPhysics(5, 500);
    assert.ok(miss1.bouncedIds.includes(staticBubble.id));
    assert.ok(miss1.autoHintTriggeredIds.includes(staticBubble.id));
    assert.equal(session.getState().lives, 2);
    assert.equal(session.getState().isGameOver, false);
    assert.equal(session.swapBubble(staticBubble.id).swapped, false);

    // Speed after 1 miss is 0.72x (7.2px over 0.1s)
    const yAfter1 = staticBubble.y;
    session.stepPhysics(0.1, 500);
    assert.ok(Math.abs((staticBubble.y - yAfter1) - 7.2) < 1e-4);

    // 2nd miss -> 1 life left, canSwap = true
    session.stepPhysics(6.5, 500);
    assert.equal(session.getState().lives, 1);
    assert.equal(staticBubble.canSwap, true);
    const prevKey = staticBubble.ai_key;
    const swapRes = session.swapBubble(staticBubble.id);
    assert.equal(swapRes.swapped, true);
    assert.notEqual(swapRes.bubble.ai_key, prevKey);
    assert.equal(swapRes.bubble.is_static, true);
    assert.equal(session.getState().swappedCount, 1);

    // 3rd miss -> 0 lives -> Game Over!
    session.stepPhysics(6, 500);
    assert.equal(session.getState().lives, 0);
    assert.equal(session.getState().isGameOver, true);
    assert.equal(session.getState().isWon, false);
    assert.equal(session.getState().isFinished, true);
});

test("computeRoundStars matches 3-heart star rules", () => {
    assert.equal(computeRoundStars({ poppedCount: 10, totalBubbles: 10, bounceCount: 0, swappedCount: 0, lives: 3 }), 3);
    assert.equal(computeRoundStars({ poppedCount: 10, totalBubbles: 10, bounceCount: 1, swappedCount: 0, lives: 2 }), 2);
    assert.equal(computeRoundStars({ poppedCount: 10, totalBubbles: 10, bounceCount: 1, swappedCount: 1, lives: 2 }), 2);
    assert.equal(computeRoundStars({ poppedCount: 10, totalBubbles: 10, bounceCount: 2, swappedCount: 0, lives: 1 }), 1);
    assert.equal(computeRoundStars({ poppedCount: 6, totalBubbles: 10, bounceCount: 3, swappedCount: 0, lives: 0 }), 0);
});

test("spawnUpToMax avoids horizontal overlap between active bubbles when canvas space permits", () => {
    const pool = [
        { id: 1, ai_key: "A", word: "A", is_static: true },
        { id: 2, ai_key: "B", word: "B", is_static: true },
        { id: 3, ai_key: "C", word: "C", is_static: true },
    ];
    let i = 0;
    const seq = [0.5, 0.5, 0.5, 0.1, 0.5, 0.5, 0.9, 0.2, 0.8];
    const rng = () => seq[i++ % seq.length];
    const session = createGameSession({ pool, totalBubbles: 10, maxActive: 3, rng });
    const bubbles = session.spawnUpToMax(1200, true);
    assert.equal(bubbles.length, 3);
    for (let a = 0; a < bubbles.length; a++) {
        for (let b = a + 1; b < bubbles.length; b++) {
            const minGap = bubbles[a].halfWidth + bubbles[b].halfWidth;
            assert.ok(Math.abs(bubbles[a].x - bubbles[b].x) >= minGap, "bubbles should not overlap horizontally");
        }
    }
});
