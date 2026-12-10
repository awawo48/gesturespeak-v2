@if(isset($inactiveStudents) && $inactiveStudents->isNotEmpty())
    @php
        $leadInactive = $inactiveStudents->first();
    @endphp
    @push('sidebar-alert')
        <div class="sc-sidebar-alert" role="alert" aria-label="Amaran anak tidak aktif melebihi 7 hari">
            <div class="sc-sidebar-alert__head">
                <span><i class="fa-solid fa-bell" aria-hidden="true"></i> Amaran &gt; 7 Hari</span>
                <span class="sc-sidebar-alert__badge">{{ $inactiveStudents->count() }}</span>
            </div>
            <p class="sc-sidebar-alert__copy">
                {{ $leadInactive->name }} tidak aktif selama {{ $leadInactive->inactive_days }} hari di Sign Cilik. Ajak {{ $leadInactive->name }} berisyarat 5 minit hari ini!
            </p>
            <a href="{{ route('guardian.reports', ['child' => $leadInactive->id]) }}" class="sc-sidebar-alert__cta">
                Ingatkan {{ $leadInactive->name }}
            </a>
        </div>
    @endpush
@endif
