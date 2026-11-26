# Penembak Buih Bintang (8-Bit Camera AI Game) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membina permainan arked 8-bit wajib Kamera AI **Penembak Buih Bintang** (`/game` & `/game/play/{stage}`) dalam Sign Cilik supaya murid menembak 10 buih isyarat BIM menggunakan pengecaman tangan/wajah masa nyata, mengumpul Kombo, `+XP` dan `1–3 Bintang`, serta membuktikan janji halaman utama *"Belajar Bahasa Isyarat Malaysia sambil bermain"*.

**Architecture:** Pengawal Laravel baharu (`GameController`) dan jadual `game_attempts` membekalkan kolam isyarat aktif yang ditapis ketat daripada `gesture_samples` (`static` dan `sequence` `>= 8` bingkai) serta senarai putih geometri eksplisit, dan mengesahkan pemarkahan bintang pusingan. Di sisi pelayar, logik fizik/keadaan tulen (`public/js/bubble-game-core.js`) diasingkan daripada pemapar `<canvas>` 2D + audio 8-bit + gelung Kamera AI PiP (`public/js/bubble-game.js`) yang menggunakan semula `KnnClassifier`, `MotionSegmenter`, dan `DynamicGestureEngine` daripada `public/js/gesture-ai.js`.

**Tech Stack:** Laravel 13 (`PHP 8.3`), PHPUnit, ES Modules (`JavaScript`), HTML5 2D `<canvas>`, Web Audio API, MediaPipe `@mediapipe/tasks-vision@0.10.14`, Node built-in test runner (`node --test`).

**Spec:** `docs/superpowers/specs/2026-11-26-penembak-buih-bintang-design.md`

---

## Global Constraints

- **Wajib Kamera AI & 100% dalam pelayar (PDPA):** Tiada mod tembak klik/papan kekunci tanpa kamera; tiada video/imej kamera murid dihantar ke pelayan.
- **Tiada penalti nyawa / *Game Over* (`UI-RULEBOOK.md`):** Buih yang mencecah rumput bawah melantun naik semula ke atas pentas (`bounce_count++`, `combo = 0`); setiap pusingan lengkap (`10/10` buih) dijamin minimum **1 Bintang**.
- **Tiada buih mustahil ditembak atau *fallback* tangan kosong:** Hanya isyarat dengan sampel `GestureSample` bertipe `'static'` atau `'sequence'` (`>= 8` bingkai) atau dalam `GEOMETRIC_STATIC_LABELS` (`A, B, C, D, I, L, V, W, Y, 1, 2, 3, 5`) dibenarkan masuk kolam permainan; kejatuhan *default* yang meluluskan sebarang 21 titik tangan dilarang.
- **Pematuhan `UI-RULEBOOK.md`:** Guna nama **Sign Cilik** sahaja pada UI baharu, dilarang warna ungu generik (`#6c5ce7`, `#8b5cf6`), dilarang emoji UI baharu pada butang/label (guna `<x-sc-icon>` & SVG piksel), patuhi `CutePixel` + `Nunito`, sasaran sentuh `>= 48px` (`54px` CTA murid), `scrollWidth === clientWidth` pada `390px` & `1440px`, jangan tambah butang ke-3 dalam `.hero-cta-row` di `home.blade.php`, dan patuhi `@media (prefers-reduced-motion: reduce)`.

## Review Focus

1. **Baris `'steps'` tanpa klip `'sequence'` (cth. `ASSALAMUALAIKUM`) atau `'sequence'` pendek (`< 8` bingkai) serta normalisasi jarak ruang (`Terima Kasih` vs `TERIMA_KASIH`):** `GameController` mesti menolak baris `'steps'` dan `'sequence'` `< 8` bingkai supaya tiada buih mustahil ditembak muncul, sambil memadankan `Terima Kasih` kepada `TERIMA_KASIH` apabila klip `'sequence'` `>= 8` bingkai wujud — diuji dalam **Task 1**.
2. **Buih perkataan panjang (`TERIMA KASIH`) menceroboh ke belakang Kamera PiP di desktop (`>= 900px`):** Pengiraan `computeSpawnXRange(canvasWidth, bubbleHalfWidth, isDesktopPip)` mesti menolak `bubbleHalfWidth` daripada had kanan `0.66 * canvasWidth` supaya tepi kanan buih panjang kekal di luar kawasan PiP — diuji dalam **Task 2**.
3. **Kelulusan palsu tangan terbuka untuk isyarat statik berasaskan KNN sahaja (cth. `G, H, P, Q, R, S, T`):** Apabila KNN belum mencapai keyakinan `>= 55%`, `evaluateGeometricHand` mesti memulangkan `{ label: null, confidence: 0 }` dan tidak meluluskan sebarang 21 titik tangan — diuji dalam **Task 2**.
4. **Pertukaran `Tukar Buih Ini` pada lantunan `< 4` atau pelanggaran had 1 buih dinamik aktif:** `swapBubble(bubbleId)` mesti menolak pertukaran jika `bubble.bounces < 4`, memilih isyarat berbeza daripada isyarat asal apabila kolam mempunyai `>= 2` item, dan tidak menukar buih statik kepada dinamik jika sudah wujud 1 buih dinamik aktif di skrin — diuji dalam **Task 2**.
5. **Penghantaran skor tidak lengkap atau akses tanpa pengesahan murid pada `POST /game/play/{stage}/submit`:** Permintaan dengan `popped_count !== total_bubbles`, `stage` di luar `huruf|nombor|campuran`, atau pengguna belum log masuk `auth:student` mesti ditolak (`422` / `404` / redirect `student.login`) tanpa mengubah `students.stars` — diuji dalam **Task 1**.

---

### Task 1: Skema `game_attempts`, Model `GameAttempt` & Pengawal `GameController`

**Files:**
- Create: `database/migrations/2026_11_26_000001_create_game_attempts_table.php`
- Create: `app/Models/GameAttempt.php`
- Modify: `app/Models/Student.php:58-67`
- Create: `app/Http/Controllers/GameController.php`
- Modify: `routes/web.php:54-61`
- Test: `tests/Feature/BubbleGameTest.php`

**Interfaces:**
- Consumes: `App\Models\Sign`, `App\Models\Category`, `App\Models\GestureSample`, `App\Models\Student` (`auth:student` guard).
- Produces:
  - Table `game_attempts`: `id`, `student_id` (FK `students` cascade), `stage` (`string` 20), `score` (`unsignedInteger`), `popped_count` (`unsignedSmallInteger`), `total_bubbles` (`unsignedSmallInteger`, default `10`), `bounce_count` (`unsignedSmallInteger`, default `0`), `swapped_count` (`unsignedSmallInteger`, default `0`), `max_combo` (`unsignedSmallInteger`, default `0`), `stars` (`unsignedTinyInteger`), `timestamps`.
  - `GameAttempt` model (`#[Fillable(['student_id', 'stage', 'score', 'popped_count', 'total_bubbles', 'bounce_count', 'swapped_count', 'max_combo', 'stars'])]`, `student(): BelongsTo`, `stageLabel(): string`).
  - `Student::gameAttempts(): HasMany`.
  - Routes (`auth:student`, prefix `game`, name `game.`):
    - `GET /game` (`game.index`) -> `GameController::index(): View`
    - `GET /game/play/{stage}` (`game.play`) -> `GameController::play(string $stage): View` (`huruf|nombor|campuran`, else `404`)
    - `POST /game/play/{stage}/submit` (`game.submit`) -> `GameController::submit(Request $request, string $stage): JsonResponse`
  - `GameController::buildStagePool(string $stage): Collection` — returns array items `{ id:int, ai_key:string, label:string, word:string, meaning_en:?string, is_static:bool, image:?string, video:?string, instructions:?string }`:
    - `GEOMETRIC_STATIC_LABELS = ['A','B','C','D','I','L','V','W','Y','1','2','3','5']`
    - Normalizer `normKey(string $s): string` = `Str::upper(preg_replace('/\s+/', '_', trim($s)))`
    - Valid DB labels: `static` rows where `is_array($features) && in_array(count($features), [63, 78], true)`, and `sequence` rows where `is_array($features) && count($features) >= 8` (`steps` rows excluded).
    - A `Sign` is eligible if `normKey($sign->label)` or `normKey($sign->word)` is in valid DB labels (matching static/dynamic type) OR (`$sign->is_static && in_array(normKey($sign->label), GEOMETRIC_STATIC_LABELS, true)`), setting `ai_key` to the matched key.
    - Stage filter: `huruf` -> category slug `'huruf'`; `nombor` -> category slug `'nombor'`; `campuran` -> all categories.
  - `GameController::starsFor(int $bounceCount, int $swappedCount): int`:
    - `3` when `$bounceCount <= 2 && $swappedCount === 0`
    - `2` when not 3 and `$bounceCount <= 6 && $swappedCount <= 1`
    - `1` otherwise.

- [ ] **Step 1: Tulis ujian ciri gagal dalam `tests/Feature/BubbleGameTest.php`**

Sertakan kes ujian berikut menggunakan `RefreshDatabase` dan `LearningContentSeeder`:
1. `test_guest_is_redirected_to_student_login_from_game_routes()` — `GET /game`, `GET /game/play/huruf`, `POST /game/play/huruf/submit` melencong ke `route('student.login')`.
2. `test_stage_pool_excludes_steps_and_short_sequences_but_includes_valid_trained_and_geometric_signs()` — cipta `GestureSample` `'steps'` untuk `ASSALAMUALAIKUM`, `'sequence'` `5`-bingkai untuk `MAAF`, `'sequence'` `10`-bingkai (`63` float setiap bingkai) untuk `TERIMA_KASIH`, dan `'static'` (`63` float) untuk `G`; sahkan `buildStagePool('campuran')` mengandungi `TERIMA_KASIH` (`is_static === false`), `G` (`is_static === true`), serta geometri `A` & `5`, tetapi **tidak** mengandungi `ASSALAMUALAIKUM`, `MAAF`, atau `KURA-KURA`.
3. `test_invalid_stage_returns_404()` — `GET /game/play/roket` dan `POST /game/play/roket/submit` memulangkan `404`.
4. `test_submit_awards_3_2_and_1_stars_accurately_and_increments_student_stars()` — uji tiga penghantaran sah (`total_bubbles: 10, popped_count: 10`): `(bounce: 2, swapped: 0) -> 3`, `(bounce: 6, swapped: 1) -> 2`, `(bounce: 7, swapped: 1) -> 1`, `(bounce: 0, swapped: 2) -> 1`; sahkan rekod `game_attempts` wujud dan `$student->fresh()->stars` bertambah `7`.
5. `test_submit_rejects_incomplete_round_without_awarding_stars()` — `popped_count: 8, total_bubbles: 10` memulangkan `422` dan `students.stars` kekal `0`.

- [ ] **Step 2: Jalankan PHPUnit untuk sahkan ujian gagal**

Run: `$php = if (Get-Command php -ErrorAction SilentlyContinue) { "php" } else { (Get-ChildItem "C:\laragon\bin\php\*\php.exe" | Select-Object -First 1).FullName }; Push-Location "gesturespeak-v2"; & $php artisan test tests/Feature/BubbleGameTest.php`  
Expected: FAIL (`Class "App\Http\Controllers\GameController" not found` / route `game.index` tidak wujud).

- [ ] **Step 3: Bina migrasi `game_attempts`, model `GameAttempt`, hubungan `Student::gameAttempts()`, `GameController`, pandangan sementara minimum jika perlu untuk ujian laluan, dan laluan `routes/web.php`**

- Dalam `GameController::index()` dan `play()`, hantar data ke `view('game.index', ...)` dan `view('game.play', ...)` (sediakan fail rintisan minimum `resources/views/game/index.blade.php` & `play.blade.php` yang akan diperkaya sepenuhnya dalam Task 4 supaya `GET` ujian laluan boleh disemak).
- Dalam `GameController::submit()`, sahkan payload JSON dan pulangkan `{ success: true, stars, score, max_combo, total_stars, message }`.

- [ ] **Step 4: Jalankan PHPUnit untuk sahkan kesemua 5 ujian lulus**

Run: `$php = if (Get-Command php -ErrorAction SilentlyContinue) { "php" } else { (Get-ChildItem "C:\laragon\bin\php\*\php.exe" | Select-Object -First 1).FullName }; Push-Location "gesturespeak-v2"; & $php artisan test tests/Feature/BubbleGameTest.php`  
Expected: PASS (5 tests passing).

- [ ] **Step 5: Commit Task 1**

```bash
git add database/migrations/2026_11_26_000001_create_game_attempts_table.php app/Models/GameAttempt.php app/Models/Student.php app/Http/Controllers/GameController.php routes/web.php resources/views/game/ tests/Feature/BubbleGameTest.php
git commit -m "feat(game): add GameAttempt schema, GameController pool filter, and star scoring"
```

---

### Task 2: Enjin Keadaan, Fizik & Padanan Tulen (`public/js/bubble-game-core.js`)

**Files:**
- Create: `public/js/bubble-game-core.js`
- Test: `tests/js/bubble-game-core.test.mjs`

**Interfaces:**
- Produces (named ES exports from `public/js/bubble-game-core.js`):
  - `GEOMETRIC_STATIC_LABELS`: `Set<string>` (`A, B, C, D, I, L, V, W, Y, 1, 2, 3, 5`)
  - `computeBubbleDimensions(word: string): { width: number, height: number, halfWidth: number }`
  - `computeSpawnXRange(canvasWidth: number, bubbleHalfWidth: number, isDesktopPip: boolean): { minX: number, maxX: number }` — desktop PiP (`isDesktopPip === true`): mengapit pusat `X` dalam `[max(0.08 * canvasWidth, bubbleHalfWidth + 12), min(0.66 * canvasWidth, canvasWidth - 280) - bubbleHalfWidth]`; mod mudah alih (`isDesktopPip === false`): `[bubbleHalfWidth + 12, canvasWidth - bubbleHalfWidth - 12]`.
  - `evaluateGeometricHand(lm: Array<{x:number,y:number,z:number}>, candidateKeys?: Set<string>|null, isJMotion?: boolean): { label: string|null, confidence: number }` — menyemak bentuk jari geometri eksplisit hanya bagi label dalam `GEOMETRIC_STATIC_LABELS` (dan menolak `'I'` jika `isJMotion === true`); memulangkan `{ label: null, confidence: 0 }` untuk semua input lain tanpa kejatuhan *default*.
  - `computeRoundStars({ poppedCount, totalBubbles, bounceCount, swappedCount }): number` — sepadan tepat dengan `GameController::starsFor`.
  - `createGameSession(options: { pool: Array<object>, totalBubbles?: number, maxActive?: number, holdDurationMs?: number, baseFallSpeed?: number, rng?: () => number })`:
    - State getters: `getState()` -> `{ activeBubbles, poppedCount, totalBubbles, score, combo, maxCombo, bounceCount, swappedCount, isFinished, autoHintBubbleId }`
    - `spawnUpToMax(canvasWidth: number, isDesktopPip: boolean): Array<object>` — mengekalkan sehingga `maxActive` (`3`) buih selagi `poppedCount + activeBubbles.length < totalBubbles`, memastikan **maksimum 1 buih `!is_static`** berada dalam `activeBubbles` pada bila-bila masa, serta mengelak `ai_key` pendua serentak apabila saiz kolam mencukupi.
    - `stepPhysics(dtSec: number, grassY: number): { bouncedIds: Array<number>, autoHintTriggeredIds: Array<number> }` — menggerakkan `y` mengikut kelajuan (`baseFallSpeed` untuk statik, `0.35 * baseFallSpeed` untuk dinamik, didarab `0.5` apabila `bubble.bounces >= 2`); apabila `y + height / 2 >= grassY`, melantunkan buih semula ke `y = 36`, menambah `bubble.bounces++` & `bounceCount++`, menetapkan `combo = 0`, menanda `autoHintBubbleId` apabila `bubble.bounces === 2`, dan menetapkan `bubble.canSwap = bubble.bounces >= 4`.
    - `applyStaticDetection({ detectedKey: string|null, confidence: number, dtMs: number, minConfidence?: number }): { poppedBubble: object|null, lockedBubbleId: number|null, xpGained: number }` — jika `detectedKey` padan dengan buih statik aktif pada `confidence >= (minConfidence ?? 55)` (pilih `y` terbesar jika ada dua), tambah `holdMs += dtMs` dan reputkan `holdMs` buih lain (`max(0, holdMs - dtMs * 1.5)`); apabila `holdMs >= holdDurationMs` (`750ms`), letupkan buih, kira `xpGained = 10 + 5 * Math.min(combo, 5)` sebelum `combo++`, kemas kini `maxCombo`, `score`, `poppedCount`.
    - `applyDynamicDetection({ detectedKey: string|null, confidence: number, minConfidence?: number }): { poppedBubble: object|null, xpGained: number }` — meletupkan serta-merta buih `!is_static` aktif yang sepadan (`confidence >= (minConfidence ?? 52)`).
    - `swapBubble(bubbleId: number): { swapped: boolean, bubble: object|null }` — gagal (`{ swapped: false, bubble: null }`) jika `bubble.bounces < 4`; jika sah, menukar isyarat buih kepada pilihan lain dalam `pool` (berbeza `ai_key` jika `pool.length > 1`, dan kekal statik jika sudah wujud buih dinamik lain di skrin), menetapkan semula `bubble.bounces = 0`, `bubble.canSwap = false`, `bubble.holdMs = 0`, serta menambah `swappedCount++` tanpa menambah `poppedCount`.

- [ ] **Step 1: Tulis ujian unit gagal dalam `tests/js/bubble-game-core.test.mjs`**

Gunakan `node:test` dan `node:assert/strict` untuk menguji:
1. `computeSpawnXRange` memastikan buih panjang (`"TERIMA KASIH"`) pada kanvas `1280px` desktop PiP tidak melepasi `0.66 * 1280` (`bubble.x + halfWidth <= 1280 * 0.66`), manakala pada lebar mudah alih `390px` (`isDesktopPip = false`) menggunakan julat selamat skrin penuh tanpa `minX > maxX`.
2. `evaluateGeometricHand` mengecam bentuk jari eksplisit (`B`, `L`, `V`, `5`) tetapi memulangkan `{ label: null, confidence: 0 }` apabila calon hanya mengandungi huruf berasaskan KNN seperti `G` atau `Q` (tiada kelulusan palsu tangan kosong).
3. `createGameSession` mengehadkan maksimum `1` buih dinamik serentak walaupun kolam mempunyai banyak isyarat dinamik, dan melengkapkan tepat `10` buih melalui gabungan `applyStaticDetection` (`750ms` pegangan) & `applyDynamicDetection` dengan pengiraan XP kombo tepat (`10, 15, 20...`).
4. Lantunan di `grassY` tidak membuang buih atau menamatkan permainan, menetapkan `combo = 0`, mengaktifkan `autoHintBubbleId` pada lantunan ke-2 (`0.5x` kelajuan), menolak `swapBubble` pada lantunan `< 4`, dan membenarkan `swapBubble` pada lantunan ke-4 kepada `ai_key` berbeza sambil menambah `swappedCount` tanpa menambah `poppedCount`.
5. `computeRoundStars` sepadan tepat dengan peraturan `3` / `2` / `1` bintang.

- [ ] **Step 2: Jalankan ujian Node untuk sahkan ia gagal**

Run: `Push-Location "gesturespeak-v2"; node --test tests/js/bubble-game-core.test.mjs`  
Expected: FAIL (`ERR_MODULE_NOT_FOUND` untuk `public/js/bubble-game-core.js`).

- [ ] **Step 3: Implementasi `public/js/bubble-game-core.js`**

Tulis logik tulen mengikut tandatangan di atas tanpa rujukan `window` atau `document` supaya boleh diimport terus oleh Node dan pelayar.

- [ ] **Step 4: Jalankan ujian Node untuk sahkan semua ujian lulus**

Run: `Push-Location "gesturespeak-v2"; node --test tests/js/*.test.mjs`  
Expected: PASS (semua ujian dalam `bubble-game-core.test.mjs` dan ujian `gesture-ai` sedia ada lulus).

- [ ] **Step 5: Commit Task 2**

```bash
git add public/js/bubble-game-core.js tests/js/bubble-game-core.test.mjs
git commit -m "feat(game): add pure 8-bit bubble physics, safe-zone, and AI matching core"
```

---

### Task 3: Pemapar `<canvas>` 8-Bit, Audio Web API & Pengawal Kamera PiP (`public/js/bubble-game.js`)

**Files:**
- Create: `public/js/bubble-game.js`

**Interfaces:**
- Consumes:
  - Semua eksport daripada `./bubble-game-core.js`
  - Daripada `./gesture-ai.js`: `KnnClassifier`, `PredictionSmoother`, `HandMotionTracker`, `MotionSegmenter`, `DynamicGestureEngine`, `buildFeatureVector`, `buildMultimodalVector`, `extractFaceContext`, `extractPoseContext`, `selectHandsOrder`, `isHandOnlyLabel`, `evaluateFaceSignBoost`
- Produces:
  - `initBubbleGame(config: { stage: string, stageTitle: string, pool: Array<object>, datasetUrl: string, submitUrl: string, lobbyUrl: string, replayUrl: string, csrfToken: string, assets: { kikoHappy: string, kikoCelebrate: string, kikoTrophy: string, starGold: string, starEmpty: string } }): Promise<void>`

- [ ] **Step 1: Bina `public/js/bubble-game.js` dengan pemisahan bersih antara pemapar `<canvas>`, audio 8-bit, dan gelung MediaPipe PiP**

Pastikan pelaksanaan merangkumi:
1. **Audio 8-Bit (*Web Audio API*):** Jana gelombang persegi/segi tiga ringan untuk `playPew()`, `playPop()`, `playBounce()`, dan `playVictory()` tanpa fail audio luaran; hormati togol senyap `localStorage.getItem('sc_game_muted')`.
2. **Pemapar `<canvas>` 8-Bit (`requestAnimationFrame`):**
   - Tema langit patuh `UI-RULEBOOK.md` mengikut `config.stage`: `huruf` (`#bae6fd -> #f0f9ff` siang GBA), `nombor` (`#fde68a -> #e0f2fe` pagi hangat), `campuran` (`#0f2238 -> #16324f` angkasa bintang malam), ditambah awan piksel dan lantai rumput 2-lapis (`#4ade80` / `#22c55e`).
   - Buih berbingkai piksel memaparkan `word` (dan tag kecil `GERAKAN` jika `!is_static`), cincin/bar kunci kuning `#ffe942` apabila `holdMs > 0`, meriam Kiko di bawah rumput yang mengikut sudut sasaran, pancaran bintang piksel (`220ms`) serta partikel konfeti semasa meletup (dikurangkan kepada pudar ringkas jika `prefers-reduced-motion: reduce`).
   - Mengesan `isDesktopPip = window.innerWidth >= 900` pada `resize` supaya `computeSpawnXRange` sentiasa selaras dengan peletakan PiP.
3. **Gelung Kamera AI & PiP (~14 Hz inferens berjadual):**
   - Hanya bermula apabila pengguna menekan `#btn-start-game`; jika `getUserMedia` gagal/ditolak, paparkan panel ralat mesra kanak-kanak pada tindanan mula tanpa memulakan kejatuhan buih.
   - Muat turun `/ai/dataset` ke dalam `KnnClassifier` (`samples`) dan, hanya jika `pool.some(s => !s.is_static)`, aktifkan `HandLandmarker` (`numHands: 2`) + berselang-seli `FaceLandmarker` & `PoseLandmarker` (~5 Hz) + `MotionSegmenter` + `DynamicGestureEngine` (`mode: "open-set"`). Jika semua isyarat dalam kolam adalah statik, muatkan `HandLandmarker` (`numHands: 1`) sahaja.
   - Bagi bingkai statik: utamakan keputusan `knn.predict(...)` jika labelnya wujud dalam sampel KNN, dan gunakan `evaluateGeometricHand(...)` sebagai pelengkap/sandaran untuk label dalam `GEOMETRIC_STATIC_LABELS`; suapkan ke `session.applyStaticDetection(...)`.
   - Bagi klip dinamik selesai daripada `MotionSegmenter`: panggil `dynamicEngine.evaluateClip({ mode: "open-set", ... })` dan suapkan ke `session.applyDynamicDetection(...)`.
   - Lukis video cermin + rangka 21 titik sendi (`#58caf3` garisan, `#ffe942` titik sendi) pada `#pip-canvas`, kemas kini bar tahan & label kesan, sokong butang `#btn-pip-size` (`260px` ↔ `340px`), butang `#btn-pip-hint` (kad panduan gambar/video bagi buih paling rendah + pembukaan automatik pada `autoHintTriggeredIds`), serta butang `#btn-swap-bubble` apabila `bubble.canSwap === true`.
4. **Tamat Pusingan (`10/10`):** Hentikan gelung fizik, hantar `POST config.submitUrl` bersama `{ score, popped_count, total_bubbles, bounce_count, swapped_count, max_combo }`, kemas kini `#nav-star-count` jika wujud, panggil TTS ucapan tahniah BM, dan buka `<dialog id="game-victory-dialog">` menggunakan `.showModal()`.

- [ ] **Step 2: Sahkan sintaks modul ES bebas ralat**

Run: `Push-Location "gesturespeak-v2"; node --check public/js/bubble-game.js; node --test tests/js/*.test.mjs`  
Expected: Tiada output ralat daripada `node --check` dan semua ujian JS lulus.

- [ ] **Step 3: Commit Task 3**

```bash
git add public/js/bubble-game.js
git commit -m "feat(game): build 8-bit canvas renderer, Web Audio SFX, and PiP MediaPipe controller"
```

---

### Task 4: Paparan Blade (`game/index` & `game/play`), Navigasi Murid, Laporan Penjaga & Verifikasi Penuh

**Files:**
- Modify: `resources/views/game/index.blade.php`
- Modify: `resources/views/game/play.blade.php`
- Modify: `resources/views/layouts/app.blade.php:50-65,177-224`
- Modify: `resources/views/partials/kiko-mascot.blade.php:20-29`
- Modify: `resources/views/learn/hub.blade.php:61-74`
- Modify: `resources/views/home.blade.php:153-182`
- Modify: `app/Http/Controllers/GuardianController.php:150-189`
- Modify: `resources/views/guardian/child.blade.php:353-383`
- Modify: `.gitignore`
- Test: `tests/Feature/BubbleGameViewsTest.php`

**Interfaces:**
- Consumes: `route('game.index')`, `route('game.play', $stage)`, `route('game.submit', $stage)`, `Student::gameAttempts()`, `initBubbleGame(...)` dari `public/js/bubble-game.js`.
- Produces:
  - Halaman Lobi `/game` (`resources/views/game/index.blade.php`) & Pentas Susun Atur B `/game/play/{stage}` (`resources/views/game/play.blade.php`) patuh 100% `UI-RULEBOOK.md`.
  - Pautan tab `Permainan` pada navbar murid (`layouts/app.blade.php`), Kiko terapung aktif di `game.index` tetapi dimatikan di `game.play`, footer disembunyikan di `game.play`.
  - Sepanduk arked di `learn/hub.blade.php`, pautan ciri permainan di `home.blade.php` (tanpa menambah butang ke-3 dalam `.hero-cta-row`), dan kad `Sejarah Permainan Arked BIM` (`$gameAttempts`) di `guardian/child.blade.php`.

- [ ] **Step 1: Tulis ujian paparan & integrasi gagal dalam `tests/Feature/BubbleGameViewsTest.php`**

Uji perkara berikut:
1. `test_game_lobby_displays_all_three_stages_best_stars_and_nav_link()` — log masuk sebagai murid, cipta 1 `GameAttempt` (`stage: 'huruf', stars: 3, score: 140`), sahkan `GET /game` memaparkan `Penembak Buih Bintang`, ketiga-tiga pautan `huruf`, `nombor`, `campuran`, skor terbaik `140`, tab `Permainan` aktif di navbar, dan tiada kod warna terlarang `#6c5ce7` / `#8b5cf6` atau perkataan `GestureSpeak` pada HTML yang dipaparkan.
2. `test_game_play_renders_full_stage_pip_camera_controls_and_hides_floating_kiko_widget()` — sahkan `GET /game/play/huruf` memaparkan `<canvas id="bubble-stage-canvas">`, `<canvas id="pip-canvas">`, `#btn-start-game`, `#btn-pip-size`, `#btn-pip-hint`, `<dialog id="game-victory-dialog">`, serta **tidak** memuatkan `#kiko-widget` atau `.site-footer`.
3. `test_guardian_child_report_displays_arcade_game_attempts_cleanly()` — log masuk sebagai ibu bapa yang dipautkan, sahkan `GET /guardian/child/{student}` memaparkan `Sejarah Permainan Arked BIM` bersama nama tahap dan skor murid.
4. `test_home_page_still_passes_hero_cta_constraints()` — `GET /` berstatus `200` dan mengekalkan ujian sedia ada.

- [ ] **Step 2: Jalankan PHPUnit untuk sahkan ujian paparan gagal**

Run: `$php = if (Get-Command php -ErrorAction SilentlyContinue) { "php" } else { (Get-ChildItem "C:\laragon\bin\php\*\php.exe" | Select-Object -First 1).FullName }; Push-Location "gesturespeak-v2"; & $php artisan test tests/Feature/BubbleGameViewsTest.php`  
Expected: FAIL (elemen Lobi/Pentas penuh/navbar `Permainan`/sejarah `guardian.child` belum lengkap).

- [ ] **Step 3: Bina paparan Blade, kemas kini navigasi, laporan penjaga, dan `.gitignore`**

- `resources/views/game/index.blade.php`: Banner hero Pixel v2 dengan `kiko-pixel-celebrate.svg` (`alt=""`), pil bintang `star-gold-pixel.svg`, dan 3 kad tahap simetri dengan butang CTA kuning `--touch-kid` (`54px`) menggunakan fon `CutePixel` untuk tajuk/angka dan `Nunito` untuk penerangan.
- `resources/views/game/play.blade.php`: Susun Atur B penuh — HUD atas (`← Lobi`, tajuk tahap, 10 segmen kemajuan piksel, pil Kombo & `+XP`, butang bunyi), kanvas `#bubble-stage-canvas`, tindanan mula/ralat kamera dengan `kiko-pixel-camera.svg`, tetingkap Kamera PiP terapung di bucu kanan bawah (`@media (max-width: 899px)` bertukar kepada susunan menegak di bawah kanvas supaya tiada limpahan pada `390px`), kad pembayang pop-timbul dengan `#btn-swap-bubble`, dan `<dialog id="game-victory-dialog">` menggunakan `kiko-pixel-trophy.svg` + `star-gold-pixel.svg`.
- Kemas kini `layouts/app.blade.php`, `partials/kiko-mascot.blade.php`, `learn/hub.blade.php`, `home.blade.php`, `GuardianController::showChild()`, `guardian/child.blade.php`, dan tambah `/.superpowers` ke dalam `.gitignore`.

- [ ] **Step 4: Jalankan verifikasi penuh (`view:cache`, seluruh suite PHPUnit, dan seluruh suite Node JS)**

Run: `$php = if (Get-Command php -ErrorAction SilentlyContinue) { "php" } else { (Get-ChildItem "C:\laragon\bin\php\*\php.exe" | Select-Object -First 1).FullName }; Push-Location "gesturespeak-v2"; & $php artisan view:cache; & $php artisan view:clear; & $php artisan test; node --test tests/js/*.test.mjs`  
Expected: `Blade templates cached successfully`, semua ujian PHPUnit (`ExampleTest`, `DynamicGestureSampleTest`, `DynamicViewsSmokeTest`, `BubbleGameTest`, `BubbleGameViewsTest`) PASS, dan semua ujian JS Node PASS.

- [ ] **Step 5: Commit Task 4**

```bash
git add .gitignore app/Http/Controllers/GuardianController.php resources/views/layouts/app.blade.php resources/views/partials/kiko-mascot.blade.php resources/views/learn/hub.blade.php resources/views/home.blade.php resources/views/guardian/child.blade.php resources/views/game/ tests/Feature/BubbleGameViewsTest.php
git commit -m "feat(game): add Star Bubble Popper views, student navbar entry, and guardian history"
```
