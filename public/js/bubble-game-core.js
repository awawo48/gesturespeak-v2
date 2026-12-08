export const GEOMETRIC_STATIC_LABELS = new Set([
    "A", "B", "C", "D", "I", "L", "V", "W", "Y", "1", "2", "3", "5",
]);

export function computeBubbleDimensions(word = "") {
    const len = String(word || "").trim().length;
    const width = Math.min(208, Math.max(68, 42 + len * 11));
    return { width, height: 60, halfWidth: width / 2 };
}

export function computeSpawnXRange(canvasWidth, bubbleHalfWidth, isDesktopPip = true) {
    const w = Math.max(320, Number(canvasWidth) || 800);
    const hw = Math.max(24, Number(bubbleHalfWidth) || 36);

    if (isDesktopPip) {
        const minX = Math.max(w * 0.08 + hw, hw + 12);
        const rightCeiling = Math.min(w * 0.66, w - 280);
        const maxX = Math.max(minX, rightCeiling - hw);
        return { minX, maxX };
    }

    const minX = hw + 12;
    const maxX = Math.max(minX, w - hw - 12);
    return { minX, maxX };
}

export function evaluateGeometricHand(lm, candidateKeys = null, isJMotion = false) {
    if (!Array.isArray(lm) || lm.length < 21) {
        return { label: null, confidence: 0 };
    }

    const allows = key => GEOMETRIC_STATIC_LABELS.has(key) && (!candidateKeys || candidateKeys.has(key));
    const pickFirst = (keys, confidence) => {
        for (const k of keys) {
            if (allows(k)) return { label: k, confidence };
        }
        return null;
    };

    const isUp = (tip, pip) => lm[tip].y < lm[pip].y;
    const indexUp = isUp(8, 6);
    const middleUp = isUp(12, 10);
    const ringUp = isUp(16, 14);
    const pinkyUp = isUp(20, 18);
    const thumbOut = Math.abs(lm[4].x - lm[2].x) > 0.05;

    let hit = null;
    if (indexUp && middleUp && ringUp && pinkyUp && thumbOut) {
        hit = pickFirst(["5"], 95);
    } else if (indexUp && middleUp && ringUp && pinkyUp && !thumbOut) {
        hit = pickFirst(["B"], 92);
    } else if (indexUp && middleUp && ringUp && !pinkyUp) {
        hit = pickFirst(["W", "3"], 92);
    } else if (indexUp && middleUp && !ringUp && !pinkyUp) {
        hit = pickFirst(["V", "2"], 94);
    } else if (indexUp && thumbOut && !middleUp && !ringUp && !pinkyUp) {
        hit = pickFirst(["L"], 93);
    } else if (indexUp && !thumbOut && !middleUp && !ringUp && !pinkyUp) {
        hit = pickFirst(["D", "1"], 93);
    } else if (!indexUp && !middleUp && !ringUp && pinkyUp && !thumbOut) {
        if (!isJMotion) hit = pickFirst(["I"], 96);
    } else if (thumbOut && pinkyUp && !indexUp && !middleUp && !ringUp) {
        hit = pickFirst(["Y"], 95);
    } else if (!indexUp && !middleUp && !ringUp && !pinkyUp && thumbOut) {
        hit = pickFirst(["A", "1"], 92);
    } else if (!indexUp && !middleUp && !ringUp && !pinkyUp && !thumbOut) {
        const cDist = Math.hypot(lm[4].x - lm[8].x, lm[4].y - lm[8].y);
        if (cDist > 0.10 && cDist < 0.24 && lm[8].y < lm[0].y) {
            hit = pickFirst(["C"], 88);
        }
    }

    return hit || { label: null, confidence: 0 };
}

export function computeRoundStars({ poppedCount, totalBubbles, bounceCount, swappedCount, lives = null }) {
    if (poppedCount < totalBubbles || (lives !== null && lives <= 0)) return 0;
    if (bounceCount === 0 && swappedCount === 0) return 3;
    if (bounceCount <= 1 && swappedCount <= 1) return 2;
    return 1;
}

export function createGameSession({
    pool = [],
    totalBubbles = 10,
    maxActive = 3,
    maxLives = 3,
    holdDurationMs = 750,
    baseFallSpeed = 54,
    rng = Math.random,
} = {}) {
    let nextId = 1;
    let activeBubbles = [];
    let poppedCount = 0;
    let score = 0;
    let combo = 0;
    let maxCombo = 0;
    let bounceCount = 0;
    let swappedCount = 0;
    let lives = Math.max(1, Number(maxLives) || 3);
    let autoHintBubbleId = null;

    const pickSign = (forbidKeys = new Set(), allowDynamic = true) => {
        if (pool.length === 0) return null;
        let candidates = allowDynamic ? pool : pool.filter(s => s.is_static);
        if (candidates.length === 0) candidates = pool;

        const distinct = candidates.filter(s => !forbidKeys.has(s.ai_key));
        const bucket = distinct.length > 0 ? distinct : candidates;
        const idx = Math.min(bucket.length - 1, Math.floor(rng() * bucket.length));
        return bucket[idx];
    };

    const spawnUpToMax = (canvasWidth = 960, isDesktopPip = true) => {
        while (
            activeBubbles.length < maxActive &&
            poppedCount + activeBubbles.length < totalBubbles &&
            pool.length > 0
        ) {
            const hasDynamic = activeBubbles.some(b => !b.is_static);
            const activeKeys = new Set(activeBubbles.map(b => b.ai_key));
            const sign = pickSign(activeKeys, !hasDynamic);
            if (!sign) break;

            // If pool has ONLY dynamic signs and 1 is already active, wait until it pops
            if (!sign.is_static && hasDynamic) break;

            const dims = computeBubbleDimensions(sign.word);
            const { minX, maxX } = computeSpawnXRange(canvasWidth, dims.halfWidth, isDesktopPip);
            let x = minX + rng() * Math.max(0, maxX - minX);
            if (activeBubbles.length > 0 && maxX > minX) {
                let bestX = x;
                let bestClearance = -Infinity;
                for (let attempt = 0; attempt < 8; attempt++) {
                    const cand = attempt === 0 ? x : minX + rng() * (maxX - minX);
                    let minClearance = Infinity;
                    for (const other of activeBubbles) {
                        const gap = Math.abs(cand - other.x) - (dims.halfWidth + other.halfWidth);
                        if (gap < minClearance) minClearance = gap;
                    }
                    if (minClearance >= 14) {
                        bestX = cand;
                        break;
                    }
                    if (minClearance > bestClearance) {
                        bestClearance = minClearance;
                        bestX = cand;
                    }
                }
                x = bestX;
            }

            activeBubbles.push({
                id: nextId++,
                signId: sign.id,
                ai_key: sign.ai_key,
                label: sign.label ?? sign.ai_key,
                word: sign.word,
                is_static: Boolean(sign.is_static),
                image: sign.image || null,
                video: sign.video || null,
                instructions: sign.instructions || null,
                x,
                y: 36 + activeBubbles.length * 18,
                width: dims.width,
                height: dims.height,
                halfWidth: dims.halfWidth,
                holdMs: 0,
                bounces: 0,
                canSwap: false,
            });
        }
        return activeBubbles;
    };

    const popBubble = bubble => {
        const xpGained = 10 + 5 * Math.min(combo, 5);
        score += xpGained;
        combo += 1;
        if (combo > maxCombo) maxCombo = combo;
        poppedCount += 1;
        if (autoHintBubbleId === bubble.id) autoHintBubbleId = null;
        activeBubbles = activeBubbles.filter(b => b.id !== bubble.id);
        return { poppedBubble: bubble, xpGained };
    };

    const stepPhysics = (dtSec, grassY) => {
        const bouncedIds = [];
        const autoHintTriggeredIds = [];
        const dt = Math.max(0, Number(dtSec) || 0);
        if (lives <= 0 || poppedCount >= totalBubbles) {
            return { bouncedIds, autoHintTriggeredIds };
        }

        // Progressive challenge: bubbles speed up gently as player pops more
        const rampMult = 1 + poppedCount * 0.03;

        for (const b of activeBubbles) {
            const typeMult = b.is_static ? 1 : 0.35;
            const slowMult = b.bounces >= 1 ? 0.72 : 1;
            b.y += baseFallSpeed * rampMult * typeMult * slowMult * dt;

            if (b.y + b.height / 2 >= grassY) {
                b.y = 36;
                b.bounces += 1;
                b.holdMs = 0;
                bounceCount += 1;
                combo = 0;
                lives = Math.max(0, lives - 1);
                bouncedIds.push(b.id);

                if (b.bounces === 1 && lives > 0) {
                    autoHintBubbleId = b.id;
                    autoHintTriggeredIds.push(b.id);
                }
                if (b.bounces >= 2) {
                    b.canSwap = true;
                }
                if (lives <= 0) {
                    break;
                }
            }
        }

        return { bouncedIds, autoHintTriggeredIds };
    };

    const applyStaticDetection = ({ detectedKey, confidence = 0, dtMs = 70, minConfidence = 55 } = {}) => {
        let target = null;
        if (detectedKey && confidence >= minConfidence) {
            const matches = activeBubbles
                .filter(b => b.is_static && b.ai_key === detectedKey)
                .sort((a, b) => b.y - a.y);
            target = matches[0] || null;
        }

        for (const b of activeBubbles) {
            if (target && b.id === target.id) {
                b.holdMs += dtMs;
            } else {
                b.holdMs = Math.max(0, b.holdMs - dtMs * 1.5);
            }
        }

        if (target && target.holdMs >= holdDurationMs) {
            const res = popBubble(target);
            return { ...res, lockedBubbleId: target.id };
        }

        return {
            poppedBubble: null,
            lockedBubbleId: target ? target.id : null,
            xpGained: 0,
        };
    };

    const applyDynamicDetection = ({ detectedKey, confidence = 0, minConfidence = 52 } = {}) => {
        if (!detectedKey || confidence < minConfidence) {
            return { poppedBubble: null, xpGained: 0 };
        }
        const target = activeBubbles
            .filter(b => !b.is_static && b.ai_key === detectedKey)
            .sort((a, b) => b.y - a.y)[0];

        if (!target) return { poppedBubble: null, xpGained: 0 };
        return popBubble(target);
    };

    const swapBubble = bubbleId => {
        const b = activeBubbles.find(item => item.id === bubbleId);
        if (!b || b.bounces < 2) {
            return { swapped: false, bubble: null };
        }

        const otherDynamicExists = activeBubbles.some(item => item.id !== b.id && !item.is_static);
        const forbid = new Set(activeBubbles.map(item => item.ai_key));
        forbid.add(b.ai_key);

        let nextSign = pickSign(forbid, !otherDynamicExists);
        if (!nextSign || (pool.length > 1 && nextSign.ai_key === b.ai_key)) {
            nextSign = pickSign(new Set([b.ai_key]), !otherDynamicExists);
        }
        if (!nextSign) return { swapped: false, bubble: null };

        const dims = computeBubbleDimensions(nextSign.word);
        b.signId = nextSign.id;
        b.ai_key = nextSign.ai_key;
        b.label = nextSign.label ?? nextSign.ai_key;
        b.word = nextSign.word;
        b.is_static = Boolean(nextSign.is_static);
        b.image = nextSign.image || null;
        b.video = nextSign.video || null;
        b.instructions = nextSign.instructions || null;
        b.width = dims.width;
        b.height = dims.height;
        b.halfWidth = dims.halfWidth;
        b.bounces = 0;
        b.canSwap = false;
        b.holdMs = 0;
        if (autoHintBubbleId === b.id) autoHintBubbleId = null;
        swappedCount += 1;

        return { swapped: true, bubble: b };
    };

    const getState = () => ({
        activeBubbles,
        poppedCount,
        totalBubbles,
        score,
        combo,
        maxCombo,
        bounceCount,
        swappedCount,
        lives,
        maxLives,
        isWon: poppedCount >= totalBubbles && lives > 0,
        isGameOver: lives <= 0,
        isFinished: poppedCount >= totalBubbles || lives <= 0,
        autoHintBubbleId,
    });

    return {
        spawnUpToMax,
        stepPhysics,
        applyStaticDetection,
        applyDynamicDetection,
        swapBubble,
        getState,
    };
}
