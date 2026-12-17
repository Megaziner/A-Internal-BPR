@php
    $title = match (mb_strtolower(trim($team?->name ?? ''))) {
        'pdm' => 'Papan Pencapaian DPK',
        'kredit' => 'Papan Pencapaian Kredit',
        default => $team ? 'Pencapaian '.$team->name : 'Pencapaian KPI',
    };
    $period = $annualView ? 'Tahun '.$year : \Carbon\CarbonImmutable::parse($kpiMonth.'-01')->locale('id')->translatedFormat('F Y');
@endphp
<header class="page-title kpi-board-title">
    <div>
        <h1>{{ $title }}</h1>
        @if($team)
            <p>{{ $team->name }} · {{ $period }} · {{ $person ? $members->firstWhere('id', $person)->name : 'Semua petugas' }}</p>
        @endif
    </div>
    @if($team)<span class="kpi-roster-label">{{ count($scoreboard['rows']) }} petugas · WITA</span>@endif
</header>
