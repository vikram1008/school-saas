@php
    $sch = $sch ?? $schoolSettings ?? \App\Models\SchoolSettings::current();
    $footerItems = [];
    if ($sch?->board_affiliation) {
        $boardText = $sch->board_affiliation;
        if ($sch->affiliation_number) {
            $boardText .= ' · Affiliation No: ' . $sch->affiliation_number;
        }
        $footerItems[] = $boardText;
    } elseif ($sch?->affiliation_number) {
        $footerItems[] = 'Affiliation No: ' . $sch->affiliation_number;
    }
    if ($sch?->school_code) {
        $footerItems[] = 'School Code: ' . $sch->school_code;
    }
    if ($sch?->udise_code) {
        $footerItems[] = 'UDISE: ' . $sch->udise_code;
    }
    if ($sch?->website) {
        $footerItems[] = $sch->website;
    }
@endphp
@if(!empty($footerItems))
    <div class="doc-footer-strip">
        {{ implode('  ·  ', $footerItems) }}
    </div>
@endif
