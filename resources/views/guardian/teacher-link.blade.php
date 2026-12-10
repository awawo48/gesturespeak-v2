@extends('layouts.app', ['title' => 'Pautkan Kod Murid & Pertukaran Guru - Portal Guru'])

@section('content')
<div class="sc-parent-page">
    <header class="sc-parent-head">
        <div>
            <h1 class="sc-parent-head__title">Pautkan Kod Murid &amp; Pertukaran Guru</h1>
            <p class="sc-parent-head__sub">
                Murid diagihkan secara automatik dan seimbang. Sebagai alternatif, mohon ambil alih murid tertentu guna Kod Murid (kelulusan pentadbir).
            </p>
        </div>
    </header>

    {{-- 3-Step Flow Banner (Figma Guru 07 · 258:2) --}}
    <section class="sc-guru-steps-banner" aria-label="Langkah pautan murid">
        <div class="sc-guru-step">
            <span class="sc-benefit-num sc-benefit-num--sky">1</span>
            <div>
                <strong>Agihan Automatik</strong>
                <span>Murid baharu terus dipautkan seimbang kepada guru aktif</span>
            </div>
        </div>
        <div class="sc-guru-step">
            <span class="sc-benefit-num sc-benefit-num--sky">2</span>
            <div>
                <strong>Mohon Kod Murid</strong>
                <span>Guru masukkan Kod Murid untuk ambil alih murid tertentu</span>
            </div>
        </div>
        <div class="sc-guru-step">
            <span class="sc-benefit-num sc-benefit-num--sky">3</span>
            <div>
                <strong>Kelulusan Pentadbir</strong>
                <span>Admin luluskan &rarr; pautan manual kekal (tidak dialih semula)</span>
            </div>
        </div>
    </section>

    <div class="sc-parent-grid-create">
        {{-- LEFT: Mohon Pautkan Murid Form --}}
        <section class="sc-parent-card" aria-labelledby="mohon-pautkan-heading">
            <div class="sc-create-card__head">
                <span class="sc-parent-kpi__icon sc-parent-kpi__icon--sky" aria-hidden="true">
                    <i class="fa-solid fa-link"></i>
                </span>
                <div>
                    <h2 id="mohon-pautkan-heading" class="sc-parent-card__title">Mohon Pautkan Murid</h2>
                    <p class="sc-parent-card__sub">Alternatif kepada agihan automatik &middot; Memerlukan kelulusan pentadbir</p>
                </div>
            </div>

            <form action="{{ route('guardian.child.link') }}" method="POST" class="sc-create-form">
                @csrf

                <div>
                    <label for="teacher_student_code" class="sc-field-lbl">Masukkan Kod Murid (8 Aksara)</label>
                    <input
                        id="teacher_student_code"
                        type="text"
                        name="student_code"
                        value="{{ old('student_code') }}"
                        placeholder="ADAM-1234"
                        class="sc-code-input"
                        required
                    >
                    @error('student_code') <p class="sc-field-err">{{ $message }}</p> @enderror
                </div>

                <div class="sc-pdpa-banner" role="note">
                    <i class="fa-solid fa-shield-halved sc-pdpa-banner__icon" aria-hidden="true"></i>
                    <div>Pautan manual yang diluluskan ditanda kekal dan tidak akan dialihkan semasa Agih Semula oleh Admin.</div>
                </div>

                <button type="submit" class="duo-btn-sky duo-btn-block">
                    <i class="fa-solid fa-link" aria-hidden="true"></i>
                    <span>HANTAR PERMOHONAN KE PENTADBIR</span>
                </button>
            </form>

            <div class="sc-kiko-tip-box">
                <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="38" height="36">
                <p><strong>Nota:</strong> Hanya Ibu Bapa boleh mencipta akaun murid baharu. Guru hanya perlu memohon pautan jika mahu mengambil alih murid tertentu.</p>
            </div>
        </section>

        {{-- RIGHT: Pending Transfer Requests + Allocation Summary (Figma Guru 07 · 258:2) --}}
        <div class="sc-parent-col">
            <section class="sc-parent-card" aria-labelledby="permohonan-pertukaran-heading">
                <div class="sc-parent-card__head">
                    <h2 id="permohonan-pertukaran-heading" class="sc-parent-card__title">
                        Permohonan Pertukaran Guru ({{ $pendingTransfers->count() }})
                    </h2>
                    <span class="duo-pill-amber">Menunggu Admin</span>
                </div>

                @forelse($pendingTransfers as $tr)
                    <div class="sc-transfer-row">
                        <x-sc-avatar :student="$tr->student" :size="40" />
                        <div style="flex: 1; min-width: 0;">
                            <strong style="color: #0f2942;">{{ $tr->student?->name ?? 'Murid' }}</strong>
                            <span class="sc-status-tag sc-status-tag--slate">{{ $tr->student?->student_code }}</span>
                            <p class="sc-parent-card__sub">
                                Guru semasa: {{ $tr->fromTeacher?->name ?? 'Tiada' }} &middot; {{ $tr->created_at?->diffForHumans() }}
                            </p>
                        </div>
                        <span class="duo-pill-amber">Menunggu Kelulusan</span>
                    </div>
                @empty
                    <p class="sc-parent-card__sub">Tiada permohonan pertukaran guru yang sedang menunggu kelulusan pentadbir.</p>
                @endforelse
            </section>

            <section class="sc-parent-card" aria-labelledby="agihan-status-heading">
                <h2 id="agihan-status-heading" class="sc-parent-card__title">
                    Status Agihan Murid Anda ({{ $students->count() }} Murid)
                </h2>

                <div class="sc-form-grid-2">
                    <div class="sc-alloc-box sc-alloc-box--sky">
                        <div class="sc-alloc-box__val">{{ $autoAssignedCount }} Murid</div>
                        <strong>Auto-Agihan Seimbang</strong>
                        <p>Diagih automatik oleh sistem supaya beban guru sekata.</p>
                    </div>
                    <div class="sc-alloc-box sc-alloc-box--green">
                        <div class="sc-alloc-box__val">{{ $manualLinkedCount }} Murid</div>
                        <strong>Pautan Manual (Kekal)</strong>
                        <p>Diluluskan Admin melalui Kod Murid &amp; kekal di kelas anda.</p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
