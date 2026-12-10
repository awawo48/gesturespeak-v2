@extends('layouts.admin', ['title' => 'Kuota Guru, Agihan & Pertukaran — Sign Cilik'])

@section('content')
@php
    $quotaPct = $maxTeachers > 0 ? min(100, (int) round(($approvedTeachersCount / $maxTeachers) * 100)) : 0;
    $slotsLeft = max(0, $maxTeachers - $approvedTeachersCount);
@endphp

<div class="adm-duo-page">
    <header class="adm-duo-head">
        <div>
            <h1 class="adm-duo-head__title">Kuota Guru, Agihan &amp; Pertukaran</h1>
            <p class="adm-duo-head__sub">Urus had maksimum guru, agihan murid seimbang automatik, dan kelulusan permohonan pertukaran guru.</p>
        </div>
        <span class="adm-duo-pill {{ $pendingTransferRequests->isNotEmpty() ? 'adm-duo-pill--amber' : 'adm-duo-pill--green' }}">
            &#9679; {{ $pendingTransferRequests->count() }} Pertukaran Menunggu
        </span>
    </header>

    {{-- 3 KPI Cards (Figma Admin 06 · 259:2) --}}
    <section class="adm-duo-kpi-3" aria-label="Ringkasan kuota dan agihan">
        <article class="adm-duo-kpi">
            <div>
                <div class="adm-duo-kpi__lbl">Guru Aktif</div>
                <div class="adm-duo-kpi__val">{{ $approvedTeachersCount }} / {{ $maxTeachers }} guru</div>
                <div class="adm-duo-kpi__note {{ $slotsLeft > 0 ? 'is-green' : 'is-red' }}">
                    {{ $slotsLeft > 0 ? $slotsLeft . ' slot guru tersedia' : 'Kuota guru penuh' }}
                </div>
            </div>
            <span class="adm-duo-kpi__icon adm-duo-kpi__icon--amber"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i></span>
        </article>

        <article class="adm-duo-kpi">
            <div>
                <div class="adm-duo-kpi__lbl">Ibu Bapa Berdaftar</div>
                <div class="adm-duo-kpi__val">{{ $totalParentsCount }}</div>
                <div class="adm-duo-kpi__note is-sky">Penjaga utama pencipta akaun murid</div>
            </div>
            <span class="adm-duo-kpi__icon adm-duo-kpi__icon--sky"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
        </article>

        <article class="adm-duo-kpi">
            <div>
                <div class="adm-duo-kpi__lbl">Pelajar Aktif</div>
                <div class="adm-duo-kpi__val">{{ $totalStudentsCount }}</div>
                <div class="adm-duo-kpi__note is-green">Diagih seimbang merentas {{ $approvedTeachersCount }} guru aktif</div>
            </div>
            <span class="adm-duo-kpi__icon adm-duo-kpi__icon--green"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></span>
        </article>
    </section>

    {{-- Had Guru & Agihan Murid Seimbang Card (Figma Admin 06 · 259:2) --}}
    <section class="adm-duo-card" aria-labelledby="quota-control-heading">
        <div class="adm-duo-card__head">
            <div>
                <h2 id="quota-control-heading" class="adm-duo-card__title">Had Guru &amp; Agihan Murid Seimbang</h2>
                <p class="adm-duo-card__sub">Hanya ibu bapa mencipta akaun murid. Setiap murid dipautkan secara automatik dan diseimbangkan merentas semua guru aktif.</p>
            </div>
            <span class="adm-duo-pill adm-duo-pill--green">
                &#9679; {{ $approvedTeachersCount }} / {{ $maxTeachers }} guru aktif ({{ $quotaPct }}%)
            </span>
        </div>

        <div class="adm-duo-bar">
            <div class="adm-duo-bar__fill adm-duo-bar__fill--sky" style="width: {{ max(4, $quotaPct) }}%;"></div>
        </div>

        <div class="adm-quota-split">
            <form action="{{ route('admin.settings.teacher_limit') }}" method="POST" class="adm-quota-box">
                @csrf
                @method('PATCH')
                <label for="max_teachers" class="adm-quota-box__lbl">Had Maksimum Guru dalam Sistem</label>
                <div class="adm-quota-box__row">
                    <input
                        id="max_teachers"
                        type="number"
                        name="max_teachers"
                        min="1"
                        max="500"
                        value="{{ old('max_teachers', $maxTeachers) }}"
                        class="adm-quota-input"
                        required
                    >
                    <button type="submit" class="adm-duo-btn-green">Simpan Had</button>
                </div>
                <p class="adm-duo-card__sub">Boleh ditetapkan antara 1 hingga 500 guru aktif.</p>
            </form>

            <div class="adm-quota-box">
                <div class="adm-duo-card__head">
                    <span class="adm-quota-box__lbl">Agihan Murid Semasa Merentas Guru Aktif</span>
                    <form action="{{ route('admin.teachers.rebalance') }}" method="POST">
                        @csrf
                        <button type="submit" class="adm-duo-btn-sky-soft">
                            <i class="fa-solid fa-rotate" aria-hidden="true"></i> Seimbangkan Murid
                        </button>
                    </form>
                </div>

                <div class="adm-teacher-chips">
                    @forelse($teacherDistribution as $td)
                        <span class="adm-teacher-chip">
                            <span>{{ $td->name }}</span>
                            <strong>{{ $td->students_count }}</strong>
                        </span>
                    @empty
                        <span class="adm-duo-card__sub">Belum ada guru aktif diluluskan.</span>
                    @endforelse
                </div>

                <p class="adm-duo-kpi__note is-green">
                    @if($unassignedStudentsCount > 0)
                        {{ $unassignedStudentsCount }} murid belum berpaut guru &middot; Klik Seimbangkan Murid untuk agih automatik.
                    @else
                        Semua {{ $totalStudentsCount }} murid berpaut dengan guru aktif &middot; Pautan manual (Kod Murid) dikekalkan semasa Seimbangkan Murid.
                    @endif
                </p>
            </div>
        </div>
    </section>

    {{-- Permohonan Pertukaran Guru Table (Figma Admin 06 · 259:2) --}}
    <section class="adm-duo-card" aria-labelledby="transfer-requests-heading">
        <div class="adm-duo-card__head">
            <div>
                <h2 id="transfer-requests-heading" class="adm-duo-card__title">Permohonan Pertukaran Guru ({{ $pendingTransferRequests->count() }})</h2>
                <p class="adm-duo-card__sub">Guru memohon untuk mengambil alih murid melalui Kod Murid. Kelulusan anda akan menggantikan guru semasa murid tersebut.</p>
            </div>
            <span class="adm-duo-pill adm-duo-pill--amber">&#9679; Menunggu Kelulusan</span>
        </div>

        @if($pendingTransferRequests->isEmpty())
            <p class="adm-duo-card__sub" style="padding: 12px 0;">Tiada permohonan pertukaran guru yang menunggu kelulusan buat masa ini.</p>
        @else
            <div class="adm-duo-table-wrap">
                <table class="adm-duo-table">
                    <thead>
                        <tr>
                            <th>MURID &amp; KOD</th>
                            <th>GURU SEMASA</th>
                            <th>GURU PEMOHON</th>
                            <th>TARIKH MOHON</th>
                            <th style="text-align: right;">TINDAKAN ADMIN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingTransferRequests as $tr)
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        @if($tr->student)
                                            <x-sc-avatar :student="$tr->student" :size="36" />
                                        @endif
                                        <div>
                                            <strong>{{ $tr->student?->name ?? 'Murid' }}</strong>
                                            <div class="adm-code-mini">{{ $tr->student?->student_code }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $tr->fromTeacher?->name ?? 'Tiada' }}</td>
                                <td>
                                    <strong>{{ $tr->toTeacher?->name ?? 'Guru' }}</strong>
                                    <div class="adm-duo-card__sub">{{ $tr->toTeacher?->email }}</div>
                                </td>
                                <td>{{ $tr->created_at?->format('d/m/Y · H:i') }}</td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 8px;">
                                        <form action="{{ route('admin.transfer_requests.approve', $tr) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="adm-duo-btn-green" style="min-height: 36px; padding: 4px 14px;">&#10003; Luluskan</button>
                                        </form>
                                        <form action="{{ route('admin.transfer_requests.reject', $tr) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="adm-duo-btn-white" style="min-height: 36px; padding: 4px 14px; color: #b91c1c;">Tolak</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="adm-duo-card__foot">
            <span class="adm-duo-card__sub">Tip Pentadbir: Meluluskan permohonan akan menukar guru murid serta-merta dan melindungi pautan daripada Agih Semula.</span>
            <a href="{{ route('admin.users') }}" class="adm-duo-link">Lihat Semua Pengguna &rarr;</a>
        </div>
    </section>
</div>
@endsection
