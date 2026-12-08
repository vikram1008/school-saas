@php
    $sch = $sch ?? $schoolSettings ?? \App\Models\SchoolSettings::current();
@endphp
<div class="doc-header">
    @if($sch?->logo)
        <div class="doc-logo-box">
            <img src="{{ $sch->logo_url }}"
                 alt="{{ $sch->school_name }}"
                 onerror="this.closest('.doc-logo-box').style.display='none'">
        </div>
    @endif

    <div class="doc-school-info">
        <h1 class="doc-school-name">
            {{ $sch?->school_name ?: config('app.name') }}
        </h1>
        @if($sch?->school_name_hi)
            <p class="doc-school-name-hi">{{ $sch->school_name_hi }}</p>
        @endif
        @if($sch?->tagline)
            <p class="doc-school-tagline">{{ $sch->tagline }}</p>
        @endif
        @if($sch?->full_address || $sch?->phone || $sch?->email)
            <p class="doc-school-contact">
                @if($sch?->full_address)
                    {{ $sch->full_address }}
                @endif
                @if($sch?->phone)
                    @if($sch?->full_address) &nbsp;·&nbsp; @endif
                    {{ $sch->phone }}
                @endif
                @if($sch?->email)
                    @if($sch?->full_address || $sch?->phone) &nbsp;·&nbsp; @endif
                    {{ $sch->email }}
                @endif
            </p>
        @endif
    </div>

    <div class="doc-badge-box">
        <div class="doc-badge-top">
            <span class="doc-badge-label">{{ $badgeLabel }}</span>
            @if(!empty($badgePillText))
                <span class="doc-pill {{ $badgePillClass ?? 'doc-pill-success' }}">
                    {{ $badgePillText }}
                </span>
            @endif
        </div>
        @if(!empty($badgeMain))
            <p class="doc-badge-main {{ !empty($badgeMainMono) ? 'font-mono tabular-nums' : '' }}">
                {{ $badgeMain }}
            </p>
        @endif
        @if(!empty($badgeSub))
            <p class="doc-badge-sub">{{ $badgeSub }}</p>
        @endif
    </div>
</div>
