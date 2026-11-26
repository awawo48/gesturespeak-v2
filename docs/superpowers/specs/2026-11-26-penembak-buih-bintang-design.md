# Reka Bentuk Permainan Arked 8-Bit Kamera AI — Penembak Buih Bintang (Sign Cilik Pixel v2)

**Tarikh:** 2026-11-26  
**Skop:** Ciri permainan baharu wajib Kamera AI (`/game`, `/game/play/{stage}`, `GameController`, `game_attempts`, `public/js/bubble-game.js`) dalam Laravel `gesturespeak-v2`  
**Saiz Kerja:** Sebuah projek berfokus (*Focused Project* — laluan & pengawal baharu, 1 jadual pangkalan data ringan, 2 halaman Blade, 1 enjin permainan `<canvas>` 2D berasaskan modul ES yang disambung pada `gesture-ai.js`, kemas kini navigasi murid, serta ujian automatik PHPUnit & JS).

---

## 1. Tujuan & Rasional (Intent & Why)

Halaman utama Sign Cilik ([home.blade.php](file:///f:/gesture%20speak/gesturespeak-v2/resources/views/home.blade.php#L11-L13)) membawa janji utama: **"Belajar Bahasa Isyarat Malaysia sambil bermain"**. Sebelum ini, aplikasi hanya menyediakan aliran pengajaran (`Belajar`) dan soal-jawab (`Kuiz`). Walaupun kuiz mempunyai elemen bintang, ia masih terasa seperti ujian sekolah berbanding permainan video sebenar.

**Penembak Buih Bintang (*8-Bit Star Bubble Popper*)** dibina khusus untuk membuktikan janji *"sambil bermain"* tersebut secara nyata: sebuah permainan arked 8-bit piksel penuh di mana murid **wajib menggunakan Kamera AI** dan membuat isyarat Bahasa Isyarat Malaysia (BIM) sebenar di hadapan kamera untuk mengawal meriam bintang Kiko dan meletupkan buih-buih yang terapung turun dari langit.

---

## 2. Matlamat, Bukan Matlamat & Anti-Matlamat

### Matlamat (Goals)
- Membina permainan arked 8-bit **Penembak Buih Bintang** yang dikawal 100% menerusi pengecaman isyarat tangan/wajah BIM masa nyata dalam pelayar ([public/js/gesture-ai.js](file:///f:/gesture%20speak/gesturespeak-v2/public/js/gesture-ai.js)).
- Menggunakan **Susun Atur B (Pentas Penuh + Kamera Terapung PiP)**: pentas langit 8-bit memenuhi ruang utama skrin manakala tetingkap Kamera AI berada secara kompak di bucu kanan bawah.
- Menyediakan pintu masuk kelas pertama menerusi tab **`Permainan`** pada bar navigasi murid ([layouts/app.blade.php](file:///f:/gesture%20speak/gesturespeak-v2/resources/views/layouts/app.blade.php)) dan sepanduk jemputan di Pusat Pembelajaran Murid ([learn/hub.blade.php](file:///f:/gesture%20speak/gesturespeak-v2/resources/views/learn/hub.blade.php)).
- Menyediakan **3 tahap permainan** di Lobi Permainan (`/game`):
  1. **Tahap 1: Huruf Pantas (`huruf`)** — Isyarat abjad BIM terlatih.
  2. **Tahap 2: Nombor Bintang (`nombor`)** — Isyarat nombor BIM terlatih.
  3. **Tahap 3: Campuran BIM (`campuran`)** — Gabungan huruf, nombor, dan perkataan/ucapan harian BIM yang mempunyai sampel AI terlatih.
- Memberi ganjaran positif berupa **Kombo**, **`+XP` sesi**, dan **1–3 Bintang** yang ditambah terus ke `students.stars` serta direkodkan dalam jadual `game_attempts` untuk keterlihatan di Portal Ibu Bapa & Guru.

### Bukan Matlamat (Non-Goals)
- Tidak mengubah, membuang, atau menggantikan aliran `Belajar` (`/learn/*`) mahupun `Kuiz` (`/quiz/*`).
- Tidak menyediakan mod permainan klik/papan kekunci tanpa kamera untuk menembak buih — permainan ini **wajib Kamera AI** bagi membuktikan konsep kawalan isyarat langsung. (Jika kamera tiada atau akses ditolak, skrin kebenaran kamera mesra kanak-kanak bersama Kiko `camera`/`locked` dipaparkan dengan pautan kembali ke Lobi/`Belajar`).
- Tidak menghantar sebarang video atau gambar kamera murid ke pelayan (100% pemprosesan berlaku di dalam pelayar selaras dengan pematuhan PDPA).

### Anti-Matlamat (Anti-Goals)
- **Tiada Sistem Nyawa / Hati (`♥`) atau *Game Over* yang menghukum:** Selaras dengan peraturan murid 5–12 tahun & PPKI dalam [UI-RULEBOOK.md](file:///f:/gesture%20speak/gesturespeak-v2/docs/UI-RULEBOOK.md), buih yang mencecah rumput bawah **tidak menamatkan permainan** — ia melantun naik semula ke atas pentas secara perlahan (hanya kombo semasa kembali kepada `0`).
- **Tiada Buih "Mustahil Ditembak" atau "Tangan Kosong Lulus":** Permainan dilarang memilih isyarat daripada pangkalan data `signs` yang belum mempunyai sampel `GestureSample` terlatih atau peraturan geometri eksplisit, dan dilarang menggunakan kejatuhan *default* yang menerima sebarang tangan terbuka untuk isyarat yang tidak dikenali.
- **Tiada Pelanggaran Peraturan Visual Sign Cilik:** Dilarang warna ungu generik (`#6c5ce7`, `#8b5cf6`), dilarang emoji UI pada butang/label baharu (wajib guna `<x-sc-icon>` dan SVG piksel), serta wajib mematuhi tipografi `CutePixel` + `Nunito` dan `@media (prefers-reduced-motion: reduce)`.

---

## 3. Kekangan Sistem & Penemuan Sedia Ada (Constraints)

1. **Ketersediaan Sampel AI Sebenar (`gesture_samples`) & Pemuatan Model MediaPipe *(Keputusan Pembina)*:**
   - Semakan pangkalan data semasa menunjukkan sampel `static` wujud untuk 20 huruf (`A, B, C, D, E, F, G, H, I, K, L, M, N, O, P, Q, R, S, T`) dan 9 nombor (`1–9`), manakala sampel jujukan `sequence` (`>= 8` bingkai) wujud untuk isyarat dinamik (`J, Z, 10, SAYA, TERIMA_KASIH`). Baris `sample_type = 'steps'` tunggal tanpa klip `sequence` (seperti `ASSALAMUALAIKUM` buat masa ini) **dikecualikan** daripada kolam permainan kerana `/ai/dataset` & `SequenceClassifier` hanya memuatkan `static` dan `sequence` penuh. Selain itu, pengelas geometri eksplisit menyokong bentuk jari jelas (`A, B, C, D, I, L, V, W, Y, 1, 2, 3, 5`).
   - Oleh itu, `GameController` menapis senarai `Sign` secara dinamik dengan memadankan `Sign` kepada label `GestureSample` aktif yang bertipe `static` atau `sequence` sahaja (menyamakan ruang dengan garis bawah, cth. `Terima Kasih` -> `TERIMA_KASIH`) serta senarai putih geometri eksplisit. Sebaik sahaja Admin merakam klip `static` atau `sequence` baharu di `/admin/ai-studio`, isyarat tersebut akan muncul dalam permainan secara automatik tanpa ubah kod.
   - **Pemuatan MediaPipe Pintar Mengikut Kolam Tahap *(Keputusan Pembina)*:** Jika kolam tahap hanya mengandungi isyarat statik, `bubble-game.js` hanya memuatkan `HandLandmarker` (1 tangan) untuk prestasi paling ringan. Jika kolam tahap mengandungi isyarat dinamik `sequence` (`J, Z, 10, SAYA, TERIMA_KASIH`), `bubble-game.js` mengaktifkan `HandLandmarker` (2 tangan) bersama `FaceLandmarker` & `PoseLandmarker` secara berselang-seli (*interleaved* ~5 Hz menggunakan `DynamicGestureEngine` sedia ada daripada `gesture-ai.js`) supaya vektor jujukan 146-dimensi dikesan tepat tanpa menjejaskan kelancaran `<canvas>` 60 FPS.
2. **Masa Pengecaman Isyarat BIM:**
   - Isyarat statik memerlukan pegangan stabil ~0.7–0.8 saat, manakala isyarat dinamik DTW 2 tangan memerlukan ~1.5–2.5 saat gerakan + berhenti sekejap. Kelajuan jatuh buih mesti santai dan mesra kanak-kanak (bukan arked refleks pantas).
3. **Peraturan Halaman Utama & Ujian Sedia Ada:**
   - [UI-RULEBOOK.md](file:///f:/gesture%20speak/gesturespeak-v2/docs/UI-RULEBOOK.md) Seksyen 6.2 menetapkan maksimum 2 butang CTA dalam `.hero-cta-row` di [home.blade.php](file:///f:/gesture%20speak/gesturespeak-v2/resources/views/home.blade.php), dan [ExampleTest.php](file:///f:/gesture%20speak/gesturespeak-v2/tests/Feature/ExampleTest.php) menguji halaman utama. Jangan tambah butang ke-3 dalam `.hero-cta-row`; promosikan permainan melalui kad ciri/modul pada halaman utama, tab navbar murid, dan sepanduk di [learn/hub.blade.php](file:///f:/gesture%20speak/gesturespeak-v2/resources/views/learn/hub.blade.php).
4. **Jadual Skor:**
   - Jadual `quiz_attempts` sedia ada mewajibkan `category_id` bukan sifar, manakala **Tahap 3 (`campuran`)** merentas pelbagai kategori. Maka jadual khusus `game_attempts` digunakan supaya data kuiz dan permainan kekal bersih.

---

## 4. Pendekatan Teknikal Yang Dipertimbangkan (Approaches)

| Pendekatan | Ringkasan | Pertimbangan (Trade-offs) | Keputusan |
| :--- | :--- | :--- | :---: |
| **1 — HTML5 2D `<canvas>` + Modul ES `bubble-game.js` + `GameController`** | Pentas langit, buih, meriam Kiko, pancaran bintang & partikel dilukis dalam satu gelung `requestAnimationFrame` 2D `<canvas>`; HUD, pembayang & Kamera PiP kekal HTML/CSS; audio 8-bit melalui *Web Audio API*; skor disimpan dalam `game_attempts`. | Perlu menulis logik lukisan kanvas & partikel sendiri, tetapi **sifar pustaka luar baharu**, tiada perebutan konteks WebGL dengan MediaPipe GPU, animasi 60 FPS paling lancar, dan serasi terus dengan struktur `public/js/` sedia ada. | **Dipilih** |
| **2 — DOM / CSS + Alpine.js Sepenuhnya** | Semua buih, awan, dan pancaran dilukis sebagai elemen `<div>` HTML yang digerakkan dengan CSS `transform`. | Mudah digayakan dengan CSS biasa, tetapi sukar melukis pancaran laser menyambung meriam ke buih pada sebarang sudut dan berisiko tersangkut (*DOM jank*) serentak dengan imbasan MediaPipe. | Ditolak |
| **3 — Enjin Pihak Ketiga (*Phaser 3 / PixiJS*)** | Memasang pustaka permainan 2D penuh melalui `npm` dan kompilasi Vite. | Ada fizik siap guna, tetapi menambah saiz muat turun ~1 MB+, berisiko berebut GPU WebGL dengan MediaPipe pada komputer spesifikasi rendah, dan merumitkan aliran binaan. | Ditolak |

---

## 5. Spesifikasi Reka Bentuk Terperinci (Keputusan Bersama & Cadangan Pembina)

### A. Laluan, Pengawal & Skema Pangkalan Data
- **Laluan (`routes/web.php` di bawah `middleware('auth:student')`):**
  - `GET /game` (`game.index`) -> `GameController@index`: Lobi Permainan 8-Bit.
  - `GET /game/play/{stage}` (`game.play`, `stage` terhad kepada `huruf|nombor|campuran`) -> `GameController@play`: Skrin pentas penuh permainan.
  - `POST /game/play/{stage}/submit` (`game.submit`) -> `GameController@submit`: Pengesahan & penyimpanan keputusan pusingan.
- **Migrasi Jadual `game_attempts` & Model `GameAttempt`:**
  - Lajur: `id`, `student_id` (`foreignId` -> `students`, `cascadeOnDelete`), `stage` (`string`, 20: `huruf`, `nombor`, `campuran`), `score` (`unsignedInteger` — jumlah XP sesi), `popped_count` (`unsignedSmallInteger`), `total_bubbles` (`unsignedSmallInteger`, lalai `10`), `bounce_count` (`unsignedSmallInteger`, lalai `0`), `swapped_count` (`unsignedSmallInteger`, lalai `0`), `max_combo` (`unsignedSmallInteger`, lalai `0`), `stars` (`unsignedTinyInteger`, `0–3`), `timestamps`.
  - Hubungan `Student::gameAttempts()` ditambah pada [Student.php](file:///f:/gesture%20speak/gesturespeak-v2/app/Models/Student.php). Apabila `submit` berjaya (`popped_count === total_bubbles`) dan `stars > 0`, `$student->increment('stars', $stars)` dipanggil (sama seperti mekanisme `QuizController`), dan hanya aktiviti pusingan lengkap disimpan.

### B. Navigasi, Lobi Permainan (`/game`) & Keterlihatan Portal Dewasa
- **Bar Navigasi Murid ([layouts/app.blade.php](file:///f:/gesture%20speak/gesturespeak-v2/resources/views/layouts/app.blade.php)):**
  - Tambah pautan **`Permainan`** (`route('game.index')`, aktif pada `game.*`, menggunakan `<x-sc-icon name="kamera-ai" :size="22" />`) di antara `Belajar` dan `Kuiz`.
- **Pusat Pembelajaran Murid ([learn/hub.blade.php](file:///f:/gesture%20speak/gesturespeak-v2/resources/views/learn/hub.blade.php)):**
  - Tambah kad sepanduk ceria bertema Pixel v2 untuk **Penembak Buih Bintang (Arked Kamera AI)** bersebelahan/di atas sepanduk Kuiz.
- **Lobi Permainan (`resources/views/game/index.blade.php`):**
  - Memaparkan tajuk `CutePixel`, maskot Kiko `happy`/`celebrate`, jumlah `Bintang` murid, penerangan ringkas *"Tunjukkan isyarat BIM di hadapan kamera untuk tembak buih bintang!"*, dan **3 Kad Tahap**:
    1. **Tahap 1: Huruf Pantas (`huruf`)** — Lencana bilangan huruf AI aktif, rekod `0–3` bintang terbaik & skor tertinggi murid.
    2. **Tahap 2: Nombor Bintang (`nombor`)** — Lencana bilangan nombor AI aktif, rekod bintang & skor tertinggi.
    3. **Tahap 3: Campuran BIM (`campuran`)** — Gabungan huruf, nombor & ucapan/perkataan dinamik AI aktif, rekod bintang & skor tertinggi.
  - *(Kes tepi pangkalan data kosong semasa ujian segar):* Jika jadual `gesture_samples` belum diimport langsung dalam persekitaran pembangunan baharu, senarai putih aturan geometri statik (`A, B, C, D, I, L, V, W, Y` untuk `huruf`; `1, 2, 3, 5` untuk `nombor`) memastikan ketiga-tiga tahap tetap mempunyai isyarat sah yang boleh dimainkan serta-merta tanpa ralat kosong.
- **Portal Ibu Bapa & Guru ([guardian/child.blade.php](file:///f:/gesture%20speak/gesturespeak-v2/resources/views/guardian/child.blade.php)):**
  - Paparkan ringkasan aktiviti `Permainan Arked BIM` terkini daripada `gameAttempts` bersama aktiviti pembelajaran/kuiz (mengikut gaya tenang Mod Dewasa tanpa maskot Kiko atau emoji UI).

### C. Susun Atur Skrin Bermain (`/game/play/{stage}` — Susun Atur B)
- **Rangka Fokus Permainan:**
  - Menyembunyikan footer halaman dan menggunakan **Bar HUD Permainan Atas** (`min-height: 68px`, warna `--primary` `#16324f`):
    - Kiri: Butang `← Lobi` (`min-height: 48px`) + tajuk tahap dalam fon `CutePixel`.
    - Tengah: Bar kemajuan segmen piksel (`Buih X / 10`).
    - Kanan: Pil `Kombo` (`0x`..`10x`), pil `★ +XP`, dan butang togol audio 8-bit (`Bunyi: Hidup/Senyap`).
- **Pentas Penuh `<canvas>` 8-Bit:**
  - Memenuhi lebar penuh kontena permainan (`height: calc(100dvh - 140px)`, minimum `500px` di desktop).
  - **Zon Selamat Buih (Anti-Tindanan PiP):** Pada paparan desktop (`>= 900px`), koordinat mendatar (`X`) kemunculan semua buih dihadkan kepada **8% hingga 66% lebar kanvas** supaya tiada buih jatuh di belakang tetingkap Kamera PiP di penjuru kanan bawah.
  - **Responsif Mudah Alih (`< 900px` / ujian `390px`):** Tetingkap Kamera PiP beralih secara automatik daripada posisi terapung (`position: absolute`) kepada dek bawah bersepadu di bawah kanvas (`height` kanvas ~`340px` + dek kamera di bawah), membolehkan buih menggunakan lebar penuh kanvas tanpa limpahan mendatar (`scrollWidth === clientWidth`).
- **Tetingkap Kamera Terapung PiP (Bucu Kanan Bawah di Desktop):**
  - Saiz lalai kompak `260px × 195px` dengan bingkai `--primary-dark` (`#0f2238`) dan 4 sudut pemidang tilik seragam `--secondary-light` (`#58caf3`).
  - Memaparkan video cermin webcam + lukisan rangka 21 sendi tangan MediaPipe, label isyarat yang sedang dikesan berserta peratusan keyakinan, dan bar kemajuan tahan pegun (`Tahan...`).
  - **Kawalan Mikro pada PiP:**
    1. Butang **`Besarkan / Kecilkan`** (`260px` ↔ `340px`) supaya murid boleh melihat jari sendiri dengan lebih besar apabila perlu.
    2. Butang **`? Pembayang`** yang membuka kad pop-timbul kecil tepat di atas PiP memaparkan ilustrasi/video panduan (`sign.image` atau `sign.video`) serta teks panduan ringkas bagi buih terendah di skrin.

### D. Mekanik Permainan, Pengecaman Kamera AI & Keadilan PPKI
1. **Permulaan Kamera Wajib:**
   - Sebaik halaman dibuka, tetingkap mula pantas memaparkan Kiko `camera` dan butang utama CTA kuning (`--touch-kid: 54px`) **`Buka Kamera & Mula Main`**. Permainan hanya bermula selepas strim kamera aktif dan model MediaPipe selesai dimuatkan. Jika kamera gagal/ditolak, paparkan mesej bantuan jelas beserta pautan kembali ke Lobi.
2. **Pusingan 10 Buih & Kawalan Rentak:**
   - Satu pusingan mengandungi **10 buih sasaran** yang dipilih secara rawak (dengan ulangan jika kolam kategori mempunyai `< 10` isyarat aktif).
   - Maksimum **3 buih serentak** berada di langit pada satu-satu masa (untuk Tahap 3 `campuran`, maksimum **1 buih dinamik** dibenarkan berada di skrin pada satu masa supaya murid tidak keliru membuat gerakan).
3. **Sasar Bebas (*Any-Bubble Lock*):**
   - Murid **tidak dipaksa** menembak mengikut turutan tegar; mereka bebas membuat isyarat bagi **mana-mana buih yang sedang kelihatan di langit**:
     - **Buih Statik:** Enjin menguji padanan KNN (`gesture-ai.js`) dan aturan geometri eksplisit terhadap set label buih aktif di skrin. Jika satu buih aktif dipadankan (`confidence >= 55%`) dan tangan dipegang stabil selama **~0.75 saat**, buih tersebut dikunci kuning emas (`#ffe942`) lalu meriam Kiko di rumput bawah berpusing ke arah koordinat `(X, Y)` buih itu dan melepaskan pancaran bintang piksel *"PEW!"*.
     - **Buih Dinamik (dalam `campuran` atau `J`/`Z`/`10`):** Enjin penjejak jujukan gerakan (`SequenceDtwClassifier` / `MotionTracker` daripada `gesture-ai.js`) menyemak gerakan 1–2 tangan murid; sebaik gerakan lengkap disahkan padan dengan buih dinamik aktif, Kiko terus menembak buih tersebut.
4. **Lantunan Tanpa Penalti & Bantuan Anti-Tersekat:**
   - Apabila buih mencecah garisan rumput bawah, ia melantun semula ke bahagian atas pentas dengan animasi kenyal lembut; kiraan `bounce_count` bertambah `+1` dan `combo` semasa diset semula kepada `0`.
   - **Pembayang Automatik:** Jika mana-mana buih sudah melantun **2 kali**, kad pembayang panduan jari bagi buih itu dibuka secara automatik di atas PiP dan kelajuan jatuh buih tersebut diperlahankan separuh (`0.5x`).
   - **Penyelamat Terkandas (`Tukar Buih` — *Keputusan Pembina*):** Jika sesuatu buih sudah melantun **4 kali** (contohnya kerana pencahayaan bilik menyukarkan pengesanan huruf tertentu), butang mesra **`Tukar Buih Ini`** muncul pada kad pembayang. Menekan butang ini **menukar (*morph*) huruf/perkataan buih tersebut kepada isyarat lain daripada kolam tahap** (bukan melangkau tanpa buat isyarat), menetapkan semula kiraan lantunan khusus buih itu kepada `0`, dan menambah `swapped_count + 1` supaya murid tetap menembak penuh 10/10 buih menggunakan Kamera AI tanpa tersekat selamanya.
5. **Pengiraan Skor, XP & Bintang (Tamat 10/10 Buih — *Keputusan Pembina*):**
   - Setiap buih ditembak memberi `10 XP` asas + `5 XP × min(combo, 5)` bonus kombo, serta memainkan sebutan suara Bahasa Melayu perkataan/huruf tersebut (`speakWord` / `/tts`) supaya ingatan bunyi dan isyarat berlaku serentak.
   - Penentuan bintang pusingan (sentiasa positif, minimum 1 bintang apabila `popped_count === total_bubbles`):
     - **3 Bintang:** Selesai 10 buih dengan `bounce_count <= 2` **dan** `swapped_count === 0`.
     - **2 Bintang:** Selesai 10 buih (bukan 3 bintang) dengan `bounce_count <= 6` **dan** `swapped_count <= 1`.
     - **1 Bintang:** Selesai 10 buih bagi semua keadaan selebihnya (jaminan setiap murid membawa pulang sekurang-kurangnya 1 Bintang!).
   - Dialog kemenangan (`<dialog>` natif berfokus penuh) memaparkan Kiko `trophy`, bintang piksel emas (`star-gold-pixel.svg`), jumlah XP, kombo tertinggi, butang **`Main Lagi`**, dan **`Pilih Tahap Lain`**.

---

## 6. Diserahkan Kepada Pembina (Left to the Builder)

- Talaan halus kelajuan piksel per saat bagi setiap tahap, saiz gelembung mengikut panjang teks perkataan, dan jumlah partikel konfeti piksel (dengan mematuhi `@media (prefers-reduced-motion: reduce)` — gerakan minimum & tiada gegaran skrin jika diaktifkan).
- Sintesis nada bunyi arked 8-bit ringan menggunakan *Web Audio API* (*laser pew*, *pop*, *soft bounce*, *victory jingle*) dengan pilihan senyap (`mute`) disimpan dalam `localStorage`.
- Variasi latar langit mengikut tahap yang kekal patuh palet [UI-RULEBOOK.md](file:///f:/gesture%20speak/gesturespeak-v2/docs/UI-RULEBOOK.md) (cth. Langit Siang GBA `#F0F9FF` untuk `Huruf`, Langit Pagi Hangat `#FEF3C7`/`#E0F2FE` untuk `Nombor`, dan Langit Angkasa Malam `--primary-dark` `#0F2238` untuk `Campuran`).
- Penulisan ujian ciri Laravel (`tests/Feature/BubbleGameTest.php`) dan ujian unit JS (`tests/js/bubble-game-pool.test.mjs`) untuk mengesahkan penapisan kolam isyarat, akses `auth:student`, pengiraan bintang, dan responsif UI.
