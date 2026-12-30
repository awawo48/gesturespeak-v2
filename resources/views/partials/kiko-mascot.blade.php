{{--
    Kiko Pixel — Maskot Rasmi Tunggal Sign Cilik (48x44 GBA/SNES Pixel Art)
    Uses ONLY the official pixel SVG reactions in public/media/brand/mascot/:
    happy, celebrate, encourage, coach, poke, speaking.
    Public JS API (used by learn/* and quiz/*): window.Kiko = { say, celebrate, encourage, randomCheer, speak }
--}}
@php
    $kikoStudentName = Auth::guard('student')->check() ? Auth::guard('student')->user()->name : 'Kawan';
    $kikoInitialMood = 'happy';

    if (request()->routeIs('learn.hub')) {
        $kikoInitialMsg = "Hai {$kikoStudentName}! Saya Kiko, rakan BIM Sign Cilik. Pilih mana-mana modul di bawah, Kiko temankan awak belajar!";
    } elseif (request()->routeIs('learn.category')) {
        $catName = isset($category) ? $category->name : 'ini';
        $kikoInitialMsg = "Wah, Modul {$catName}! Klik mana-mana kad isyarat untuk tonton video dan kumpul bintang bersama Kiko.";
    } elseif (request()->routeIs('learn.sign')) {
        $sWord = isset($sign) ? $sign->word : 'isyarat ini';
        $kikoInitialMsg = "Jom tiru isyarat \"{$sWord}\"! Buka Kamera AI dan tunjukkan gaya tangan awak pada Kiko ya.";
        $kikoInitialMood = 'coach';
    } elseif (request()->routeIs('quiz.index')) {
        $kikoInitialMsg = "Masa untuk Cabaran Kuiz, {$kikoStudentName}! Jom uji ingatan dan kumpul bintang emas!";
        $kikoInitialMood = 'celebrate';
    } elseif (request()->routeIs('quiz.play')) {
        $kikoInitialMsg = 'Perhatikan video atau gambar dengan teliti... Kiko yakin awak tahu jawapannya!';
        $kikoInitialMood = 'coach';
    } else {
        $kikoInitialMsg = "Hai {$kikoStudentName}! Tekan Kiko bila-bila masa untuk dapatkan kata semangat.";
    }

    $kikoSprites = [
        'happy' => asset('media/brand/mascot/kiko-pixel-happy.svg'),
        'celebrate' => asset('media/brand/mascot/kiko-pixel-celebrate.svg'),
        'encourage' => asset('media/brand/mascot/kiko-pixel-encourage.svg'),
        'coach' => asset('media/brand/mascot/kiko-pixel-coach.svg'),
        'poke' => asset('media/brand/mascot/kiko-pixel-poke.svg'),
        'speaking' => asset('media/brand/mascot/kiko-pixel-speaking.svg'),
    ];
@endphp

<style>
    .kiko-widget {
        position: fixed;
        right: 16px;
        bottom: 14px;
        z-index: 950;
        display: flex;
        align-items: flex-end;
        gap: 0.55rem;
        pointer-events: none;
        font-family: var(--font-main, 'Nunito', sans-serif);
    }

    /* ---------- Pixel v2 Speech Bubble ---------- */
    .kiko-bubble {
        pointer-events: auto;
        position: relative;
        max-width: 280px;
        background: #ffffff;
        border: 3px solid #16324f;
        border-radius: 10px;
        padding: 0.8rem 0.95rem;
        box-shadow: 0 4px 0 #16324f;
        transform-origin: bottom right;
        transition: transform 180ms var(--ease-out, cubic-bezier(0.23, 1, 0.32, 1)),
                    opacity 180ms var(--ease-out, cubic-bezier(0.23, 1, 0.32, 1)),
                    border-color 180ms ease,
                    background-color 180ms ease;
    }

    .kiko-widget.minimized .kiko-bubble {
        opacity: 0;
        transform: scale(0.95) translateY(8px);
        pointer-events: none;
        position: absolute;
        right: 148px;
        bottom: 10px;
    }

    @media (prefers-reduced-motion: reduce) {
        .kiko-widget.minimized .kiko-bubble { transform: none; }
    }

    .kiko-bubble.pop {
        animation: kikoBubblePop 180ms var(--ease-out, cubic-bezier(0.23, 1, 0.32, 1));
    }

    @media (prefers-reduced-motion: reduce) {
        .kiko-bubble.pop { animation-name: kikoFade; }
    }

    .kiko-widget[data-mood="celebrate"] .kiko-bubble {
        border-color: #16324f;
        background-color: #fffbe0;
    }

    .kiko-widget[data-mood="encourage"] .kiko-bubble {
        border-color: #047857;
        background-color: #f0fdf6;
    }

    .kiko-widget[data-mood="coach"] .kiko-bubble {
        border-color: #166891;
        background-color: #f2fbfe;
    }

    .kiko-bubble-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-bottom: 0.35rem;
    }

    .kiko-name-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.78rem;
        font-weight: 800;
        color: #166891;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .kiko-bubble-actions {
        display: flex;
        align-items: center;
        gap: 0.3rem;
        margin-left: auto;
        flex-shrink: 0;
    }

    .kiko-mini-btn {
        width: 30px;
        height: 30px;
        border-radius: 6px;
        border: 2px solid #cbd9e8;
        background: #f8fafc;
        color: #16324f;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        transition: transform 140ms var(--ease-out, cubic-bezier(0.23, 1, 0.32, 1)), background-color 140ms ease, border-color 140ms ease;
    }

    @media (hover: hover) and (pointer: fine) {
        .kiko-mini-btn:hover { background: #e6f4fe; border-color: #166891; }
    }

    .kiko-mini-btn:active { transform: scale(0.95); }

    .kiko-mini-btn:focus-visible,
    .kiko-avatar-wrap:focus-visible {
        outline: 3px solid #16324f;
        outline-offset: 3px;
    }

    .kiko-mini-btn.is-active { background: #166891; color: #ffffff; border-color: #16324f; }

    @media (pointer: coarse) {
        .kiko-mini-btn { width: 44px; height: 44px; font-size: 0.9rem; }
    }

    .kiko-reward-pill {
        display: none;
        margin-bottom: 0.35rem;
        background: #ffe942;
        color: #16324f;
        font-family: var(--font-pixel, 'CutePixel', monospace);
        font-weight: 500;
        font-size: 0.86rem;
        padding: 0.15rem 0.6rem;
        border-radius: 6px;
        border: 2px solid #16324f;
    }

    .kiko-reward-pill i { margin-right: 0.25rem; }

    .kiko-text {
        font-size: 0.88rem;
        font-weight: 700;
        color: #16324f;
        line-height: 1.42;
        margin: 0;
    }

    /* ---------- Single Pixel Mascot Sprite (Kiko Pixel) ---------- */
    .kiko-avatar-wrap {
        pointer-events: auto;
        position: relative;
        width: 132px;
        height: 120px;
        padding: 0;
        border: 0;
        background: none;
        border-radius: 12px;
        cursor: pointer;
        user-select: none;
        -webkit-tap-highlight-color: transparent;
        flex-shrink: 0;
        filter: drop-shadow(0 6px 0 rgba(22, 50, 79, 0.22));
        transition: transform 160ms var(--ease-out, cubic-bezier(0.23, 1, 0.32, 1));
    }

    @media (hover: hover) and (pointer: fine) {
        .kiko-avatar-wrap:hover { transform: scale(1.04); }
    }

    .kiko-avatar-wrap:active { transform: scale(0.96); }

    .kiko-pixel-sprite {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: contain;
        image-rendering: pixelated;
        transform-origin: center bottom;
        will-change: transform;
    }

    .kiko-ground-shadow {
        position: absolute;
        left: 50%;
        bottom: 2px;
        width: 68px;
        height: 10px;
        margin-left: -34px;
        border-radius: 50%;
        background: rgba(22, 50, 79, 0.22);
        pointer-events: none;
        transform-origin: center;
    }

    @media (hover: hover) and (pointer: fine) {
        .kiko-avatar-wrap:hover .kiko-pixel-sprite {
            transform: translateY(-4px) scale(1.05);
        }
    }

    @media (prefers-reduced-motion: no-preference) {
        .kiko-pixel-sprite {
            animation: kikoPixelIdle 2.6s ease-in-out infinite;
        }
        .kiko-ground-shadow {
            animation: kikoShadowPulse 2.6s ease-in-out infinite;
        }
        .kiko-widget[data-mood="celebrate"] .kiko-pixel-sprite {
            animation: kikoPixelCelebrate 0.62s var(--ease-out, cubic-bezier(0.23, 1, 0.32, 1)) infinite;
        }
        .kiko-widget[data-mood="encourage"] .kiko-pixel-sprite {
            animation: kikoPixelEncourage 1.8s ease-in-out infinite;
        }
        .kiko-widget[data-mood="coach"] .kiko-pixel-sprite {
            animation: kikoPixelCoach 2.0s ease-in-out infinite;
        }
        .kiko-widget.is-speaking .kiko-pixel-sprite {
            animation: kikoPixelTalk 0.36s ease-in-out infinite;
        }
        .kiko-widget.is-poked .kiko-pixel-sprite {
            animation: kikoPixelPoke 420ms var(--ease-out, cubic-bezier(0.23, 1, 0.32, 1));
        }
        .kiko-widget.minimized .kiko-pixel-sprite,
        .kiko-widget.minimized .kiko-ground-shadow {
            animation: none;
        }
    }

    .kiko-peek-dot {
        display: none;
        position: absolute;
        top: -20px;
        right: 0;
        z-index: 3;
        background: #d63031;
        color: #ffffff;
        font-family: var(--font-pixel, 'CutePixel', monospace);
        font-size: 0.72rem;
        line-height: 1.2;
        padding: 0.1rem 0.42rem;
        border-radius: 6px;
        border: 2px solid #16324f;
        pointer-events: none;
    }

    .kiko-widget.minimized .kiko-peek-dot { display: inline-block; }

    .kiko-particles {
        position: absolute;
        inset: -20px;
        pointer-events: none;
        overflow: visible;
    }

    .kiko-particle {
        position: absolute;
        left: 55%;
        top: 45%;
        width: 12px;
        height: 12px;
        pointer-events: none;
        animation: kikoParticleFly 0.85s cubic-bezier(0.23, 1, 0.32, 1) forwards;
    }

    @keyframes kikoFade { from { opacity: 0; } }
    @keyframes kikoBubblePop { from { opacity: 0.6; transform: scale(0.95); } }
    @keyframes kikoPixelIdle {
        0%, 100% { transform: translateY(0) rotate(0deg); }
        30% { transform: translateY(-6px) rotate(-1.6deg); }
        65% { transform: translateY(-2px) rotate(1.4deg); }
    }
    @keyframes kikoShadowPulse {
        0%, 100% { transform: scaleX(1); opacity: 0.24; }
        30% { transform: scaleX(0.84); opacity: 0.14; }
        65% { transform: scaleX(0.94); opacity: 0.2; }
    }
    @keyframes kikoPixelCelebrate {
        0%, 100% { transform: translateY(0) scale(1, 1) rotate(0deg); }
        20% { transform: translateY(2px) scale(1.06, 0.93) rotate(-2deg); }
        55% { transform: translateY(-13px) scale(0.96, 1.05) rotate(3deg); }
        80% { transform: translateY(-2px) scale(1.03, 0.97) rotate(-1.5deg); }
    }
    @keyframes kikoPixelEncourage {
        0%, 100% { transform: translateY(0) rotate(-2.2deg); }
        50% { transform: translateY(-4px) rotate(2.2deg); }
    }
    @keyframes kikoPixelCoach {
        0%, 100% { transform: translateY(0) rotate(0deg); }
        45% { transform: translateY(-3px) rotate(-2.4deg) scale(1.02); }
        75% { transform: translateY(-1px) rotate(1deg); }
    }
    @keyframes kikoPixelTalk {
        0%, 100% { transform: translateY(0) scale(1, 1); }
        50% { transform: translateY(-4px) scale(1.04, 0.96); }
    }
    @keyframes kikoPixelPoke {
        0% { transform: scale(1, 1); }
        25% { transform: translateY(3px) scale(1.1, 0.88); }
        60% { transform: translateY(-14px) scale(0.95, 1.06) rotate(-4deg); }
        100% { transform: translateY(0) scale(1, 1) rotate(0deg); }
    }
    @keyframes kikoParticleFly {
        0% { opacity: 1; transform: translate(0, 0) scale(0.7); }
        100% { opacity: 0; transform: translate(var(--tx, 20px), var(--ty, -40px)) scale(1.1); }
    }

    .kiko-widget--hub-inline {
        display: none;
    }

    @media (max-width: 900px) {
        body.duo-shell .kiko-widget {
            bottom: calc(var(--duo-mobile-tab-h, 66px) + env(safe-area-inset-bottom, 0px) + 12px);
        }
    }

    @media (max-width: 640px) {
        .kiko-widget {
            left: 10px;
            right: 10px;
            bottom: 10px;
            justify-content: flex-end;
            gap: 8px;
        }
        body.duo-shell .kiko-widget {
            bottom: calc(var(--duo-mobile-tab-h, 66px) + env(safe-area-inset-bottom, 0px) + 12px);
        }
        .kiko-bubble {
            flex: 1 1 auto;
            min-width: 0;
            max-width: calc(100vw - 98px);
            padding: 0.6rem 0.75rem;
            box-sizing: border-box;
        }
        .kiko-bubble-header {
            gap: 6px;
        }
        .kiko-mini-btn {
            width: 36px;
            height: 36px;
            font-size: 0.84rem;
        }
        .kiko-text {
            font-size: 0.82rem;
            line-height: 1.38;
        }
        .kiko-avatar-wrap {
            width: 74px;
            height: 68px;
            flex-shrink: 0;
        }
    }
</style>

<div class="kiko-widget {{ request()->routeIs('learn.hub', 'learn.category', 'learn.sign') ? 'kiko-widget--hub-inline' : '' }}" id="kiko-widget" data-mood="{{ $kikoInitialMood }}">
    {{-- Speech Bubble --}}
    <div class="kiko-bubble" id="kiko-bubble" role="status" aria-live="polite">
        <div class="kiko-bubble-header">
            <span class="kiko-name-tag">
                <x-sc-icon name="mascot" :size="16" />
                <span>Kiko &middot; Rakan BIM</span>
            </span>
            <div class="kiko-bubble-actions">
                <button type="button" class="kiko-mini-btn" id="kiko-btn-speak" title="Dengar suara Kiko" aria-label="Dengar suara Kiko">
                    <i class="fa-solid fa-volume-high" aria-hidden="true"></i>
                </button>
                <button type="button" class="kiko-mini-btn" id="kiko-btn-cheer" title="Kata semangat baru" aria-label="Kata semangat baru">
                    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                </button>
                <button type="button" class="kiko-mini-btn" id="kiko-btn-min" title="Kecilkan mesej" aria-label="Kecilkan mesej Kiko">
                    <i class="fa-solid fa-minus" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        <div class="kiko-reward-pill" id="kiko-reward-pill"><i class="fa-solid fa-star" aria-hidden="true"></i><span id="kiko-reward-text">+3 Bintang</span></div>
        <p class="kiko-text" id="kiko-text">{{ $kikoInitialMsg }}</p>
    </div>

    {{-- Single Official Pixel Mascot (Kiko Pixel 48x44) --}}
    <button type="button" class="kiko-avatar-wrap" id="kiko-avatar" aria-label="Tekan Kiko untuk kata semangat" title="Tekan Kiko untuk kata semangat">
        <span class="kiko-peek-dot" aria-hidden="true">Hai</span>
        <span class="kiko-particles" id="kiko-particles" aria-hidden="true"></span>
        <span class="kiko-ground-shadow" aria-hidden="true"></span>
        <img
            id="kiko-pixel-img"
            class="kiko-pixel-sprite"
            src="{{ $kikoSprites[$kikoInitialMood] ?? $kikoSprites['happy'] }}"
            alt=""
            aria-hidden="true"
            width="132"
            height="120"
            decoding="async"
        >
    </button>
</div>

<script>
    (function () {
        const widget = document.getElementById('kiko-widget');
        const bubble = document.getElementById('kiko-bubble');
        const textEl = document.getElementById('kiko-text');
        const rewardPill = document.getElementById('kiko-reward-pill');
        const rewardText = document.getElementById('kiko-reward-text');
        const avatar = document.getElementById('kiko-avatar');
        const spriteImg = document.getElementById('kiko-pixel-img');
        const particlesBox = document.getElementById('kiko-particles');
        const btnSpeak = document.getElementById('kiko-btn-speak');
        const btnCheer = document.getElementById('kiko-btn-cheer');
        const btnMin = document.getElementById('kiko-btn-min');

        if (!widget || !textEl) return;

        const SPRITES = @json($kikoSprites);
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const COLORS = {
            party: ['#ffe942', '#58caf3', '#26b0e5', '#28c76f', '#ff8fa3'],
            soft: ['#28c76f', '#58caf3', '#ff8fa3'],
            spark: ['#ffe942', '#58caf3'],
        };

        const studentName = @json($kikoStudentName);
        const cheerLines = [
            { text: `Hebat, ${studentName}. Awak memang rajin belajar Bahasa Isyarat hari ini.`, mood: 'celebrate' },
            { text: 'Tip Kiko: Senyuman dan mimik muka buat isyarat BIM awak jauh lebih jelas.', mood: 'coach' },
            { text: 'Jangan risau kalau tersilap. Praktis sikit-sikit, lama-lama jadi juara BIM.', mood: 'encourage' },
            { text: 'Setiap isyarat baru yang awak kuasai beri 3 bintang emas. Jom kumpul banyak-banyak.', mood: 'happy' },
            { text: `Bip bip. Kiko bangga dengan usaha ${studentName}. Teruskan semangat hebat awak.`, mood: 'celebrate' },
            { text: 'Tangan yang terang di tengah kamera memudahkan AI membaca jari awak.', mood: 'coach' },
            { text: 'Belajar Bahasa Isyarat membolehkan kita berkawan dengan semua orang.', mood: 'happy' },
        ];
        let cheerIdx = 0;
        let moodResetTimer = null;
        let pokeTimer = null;

        function syncSprite() {
            let key = widget.dataset.mood || 'happy';
            if (widget.classList.contains('is-poked')) {
                key = 'poke';
            } else if (widget.classList.contains('is-speaking')) {
                key = 'speaking';
            }
            const nextSrc = SPRITES[key] || SPRITES.happy;
            if (spriteImg && spriteImg.getAttribute('src') !== nextSrc) {
                spriteImg.setAttribute('src', nextSrc);
            }
            const hubSprite = document.getElementById('hub-kiko-sprite');
            if (hubSprite) {
                if (hubSprite.getAttribute('src') !== nextSrc) {
                    hubSprite.setAttribute('src', nextSrc);
                }
                hubSprite.classList.remove('is-hopping');
                void hubSprite.offsetWidth;
                hubSprite.classList.add('is-hopping');
            }
        }

        try {
            const savedMin = sessionStorage.getItem('gs_kiko_min');
            const defaultMobileMin = window.matchMedia('(max-width: 640px)').matches;
            if (savedMin === '1' || (savedMin === null && defaultMobileMin)) {
                widget.classList.add('minimized');
            }
        } catch {}

        function setMinimized(min) {
            widget.classList.toggle('minimized', min);
            try { sessionStorage.setItem('gs_kiko_min', min ? '1' : '0'); } catch {}
        }

        function spawnParticles(colors = COLORS.party, count = 10) {
            if (!particlesBox || reduceMotion.matches) return;
            for (let i = 0; i < count; i++) {
                const star = document.createElement('span');
                star.className = 'kiko-particle';
                star.style.background = colors[i % colors.length];
                const angle = (Math.PI * 2 * i) / count + (Math.random() * 0.4 - 0.2);
                const dist = 42 + Math.random() * 34;
                star.style.setProperty('--tx', `${Math.round(Math.cos(angle) * dist)}px`);
                star.style.setProperty('--ty', `${Math.round(Math.sin(angle) * dist - 16)}px`);
                particlesBox.appendChild(star);
                setTimeout(() => star.remove(), 900);
            }
        }

        function poke() {
            clearTimeout(pokeTimer);
            widget.classList.remove('is-poked');
            void widget.offsetWidth;
            widget.classList.add('is-poked');
            syncSprite();
            pokeTimer = setTimeout(() => {
                widget.classList.remove('is-poked');
                syncSprite();
            }, 650);
        }

        const ttsBaseUrl = @json(route('tts.speak'));
        const kikoAudio = new Audio();
        kikoAudio.preload = 'none';

        function setSpeakingUi(active) {
            widget.classList.toggle('is-speaking', active);
            btnSpeak?.classList.toggle('is-active', active);
            window.SignCilikAudio?.duckBgm?.(active);
            syncSprite();
        }

        kikoAudio.addEventListener('playing', () => setSpeakingUi(true));
        kikoAudio.addEventListener('ended', () => setSpeakingUi(false));
        kikoAudio.addEventListener('pause', () => setSpeakingUi(false));

        function fallbackBrowserSpeak(clean) {
            setSpeakingUi(false);
            if (!('speechSynthesis' in window) || !clean) return;
            window.speechSynthesis.cancel();
            const utter = new SpeechSynthesisUtterance(clean);
            utter.lang = 'ms-MY';
            utter.rate = 0.92;
            utter.pitch = 1.0;
            const voices = window.speechSynthesis.getVoices();
            const myVoice = voices.find(v => (v.lang || '').toLowerCase() === 'ms-my')
                || voices.find(v => (v.lang || '').toLowerCase().startsWith('ms'))
                || voices.find(v => /malay(?!.*indones)/i.test(v.name || ''));
            if (myVoice) utter.voice = myVoice;
            utter.onstart = () => setSpeakingUi(true);
            utter.onend = () => setSpeakingUi(false);
            utter.onerror = () => setSpeakingUi(false);
            window.speechSynthesis.speak(utter);
        }

        let speakReqId = 0;

        window.addEventListener('sc:audio-change', (e) => {
            if (e?.detail?.muted) {
                try { kikoAudio.pause(); } catch {}
                if ('speechSynthesis' in window) window.speechSynthesis.cancel();
                setSpeakingUi(false);
            }
        });

        function speakKiko(text, opts = {}) {
            if (!text) return;
            const isManual = Boolean(opts && opts.manual);
            if (!isManual && window.SignCilikAudio?.isMuted()) return;
            const clean = String(text).replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE00}-\u{FE0F}]/gu, '').trim();
            if (!clean) return;

            const reqId = ++speakReqId;
            let fellBack = false;
            const triggerFallback = () => {
                if (reqId !== speakReqId || fellBack) return;
                fellBack = true;
                fallbackBrowserSpeak(clean);
            };

            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }

            try { kikoAudio.pause(); } catch {}

            setSpeakingUi(true);
            const url = `${ttsBaseUrl}?text=${encodeURIComponent(clean)}&v=my2`;
            kikoAudio.onerror = triggerFallback;
            kikoAudio.src = url;

            const playPromise = kikoAudio.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(err => {
                    if (err && err.name === 'AbortError') return;
                    triggerFallback();
                });
            }
        }

        function say(message, mood = 'happy', opts = {}) {
            if (moodResetTimer) clearTimeout(moodResetTimer);
            if (opts.openBubble !== false) {
                setMinimized(false);
            }
            widget.dataset.mood = mood;
            syncSprite();
            textEl.textContent = message;
            const hubQuote = document.getElementById('hub-kiko-quote');
            if (hubQuote) {
                hubQuote.textContent = message;
                const hubBubble = document.getElementById('hub-kiko-bubble');
                if (hubBubble) {
                    hubBubble.classList.remove('is-popping');
                    void hubBubble.offsetWidth;
                    hubBubble.classList.add('is-popping');
                }
            }

            if (rewardPill) {
                if (opts.rewardText) {
                    if (rewardText) rewardText.textContent = opts.rewardText;
                    rewardPill.style.display = 'inline-block';
                } else {
                    rewardPill.style.display = 'none';
                }
            }

            bubble.classList.remove('pop');
            void bubble.offsetWidth;
            bubble.classList.add('pop');

            if (opts.autoSpeak) {
                speakKiko(message);
            }

            if (opts.duration && opts.duration > 0) {
                moodResetTimer = setTimeout(() => {
                    widget.dataset.mood = 'happy';
                    syncSprite();
                    if (rewardPill) rewardPill.style.display = 'none';
                }, opts.duration);
            }
        }

        function celebrate(message, opts = {}) {
            const reward = opts.stars > 0 ? `+${opts.stars} Bintang Diperoleh` : (opts.rewardText || null);
            say(message, 'celebrate', {
                openBubble: true,
                rewardText: reward,
                autoSpeak: Boolean(opts.autoSpeak),
                duration: opts.duration || 5500,
            });
            spawnParticles(COLORS.party, 14);
        }

        function encourage(message, opts = {}) {
            say(message, 'encourage', {
                openBubble: true,
                autoSpeak: Boolean(opts.autoSpeak),
                duration: opts.duration || 4500,
            });
            spawnParticles(COLORS.soft, 7);
        }

        function randomCheer(autoSpeak = false) {
            const item = cheerLines[cheerIdx % cheerLines.length];
            cheerIdx++;
            say(item.text, item.mood, { openBubble: true, autoSpeak, duration: 5000 });
            spawnParticles(COLORS.spark, 8);
        }

        avatar.addEventListener('click', () => {
            poke();
            if (widget.classList.contains('minimized')) {
                setMinimized(false);
                spawnParticles(COLORS.spark, 6);
                speakKiko(textEl.textContent);
            } else {
                randomCheer(true);
            }
        });

        btnCheer?.addEventListener('click', e => {
            e.stopPropagation();
            randomCheer(true);
        });

        btnSpeak?.addEventListener('click', e => {
            e.stopPropagation();
            speakKiko(textEl.textContent, { manual: true });
            spawnParticles(COLORS.spark, 5);
        });

        btnMin?.addEventListener('click', e => {
            e.stopPropagation();
            setMinimized(true);
        });

        window.Kiko = { say, celebrate, encourage, randomCheer, speak: speakKiko };
    })();
</script>
