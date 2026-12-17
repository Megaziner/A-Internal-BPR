@php
    $settingsUrl = $workspaceUrl.'?'.http_build_query(['tab' => 'pengaturan-kpi', 'team_id' => $team->id, 'month' => $kpiMonth]);
    $actionUrl = fn ($action, $key = null) => $settingsUrl.'&'.http_build_query(array_filter(['mode' => $action, 'key' => $key])).'#kelola-kpi';
    $official = \App\Http\KpiManageController::OFFICIAL;
    $activityById = $types->keyBy('id');
    $componentNames = $metrics->whereNotNull('metric_key')->pluck('label', 'metric_key');
    $sourceLabel = static function ($metric) use ($matchingForms, $official, $componentNames, $activityById) {
        if ($metric->method === 'combined') {
            return ['Gabungan indikator', collect(\App\Domain\KpiPlan::components($metric))->map(fn ($key) => $componentNames[$key] ?? 'Komponen diarsipkan')->implode(' + ')];
        }
        if (isset($official[$metric->method])) {
            return ['Rekap resmi', $official[$metric->method][0]];
        }
        $form = $matchingForms->get($metric->activity_type_id ?? '');
        $field = collect($form?->fields ?? [])->firstWhere('key', $metric->number_key);
        $rule = match ($metric->method) {
            'funding' => 'Dana baru · '.$metric->choice_value,
            'sum' => 'Jumlahkan '.($field['label'] ?? 'kolom angka'),
            default => 'Hitung jumlah laporan',
        };
        $label = $form?->label ?? $activityById->get($metric->activity_type_id ?? '')?->label ?? 'Formulir sumber';
        return [$label, $rule.($metric->method !== 'funding' && $metric->choice_value ? ' · '.$metric->choice_value : '')];
    };
@endphp
@if(in_array($mode, ['add', 'edit'], true))
    @include('panel.kpi.editor')
@elseif(in_array($mode, ['target', 'import', 'remove'], true))
    @include('panel.kpi.manage-detail')
@else
    <section class="box kpi-box" id="kelola-kpi">
        <div class="kpi-heading">
            <div>
                <h2>{{ $mode === 'archive' ? 'Arsip indikator' : 'Indikator dan target' }} · {{ $team->name }}</h2>
                @if($period && substr($period->month, 0, 7) !== $kpiMonth)
                    <p>Indikator mengikuti pengaturan {{ \Carbon\CarbonImmutable::parse($period->month)->locale('id')->translatedFormat('F Y') }}.</p>
                @elseif($mode !== 'archive')
                    <p>Pilih indikator yang tampil di dashboard tim dan KPI Saya.</p>
                @endif
            </div>
            <div class="kpi-actions">
                @if($mode === 'archive')
                    <a class="btn secondary" href="{{ $settingsUrl }}">Kembali ke indikator</a>
                @else
                    @if($metrics->contains('retired', true))
                        <a class="btn secondary" href="{{ $actionUrl('archive') }}">Arsip</a>
                    @endif
                    <a class="btn" href="{{ $actionUrl('add') }}">Tambah indikator</a>
                @endif
            </div>
        </div>
        <div class="kpi-table-scroll" tabindex="0" aria-label="Daftar indikator tim">
            <table class="kpi-table kpi-management">
                <thead><tr><th scope="col">Indikator</th><th scope="col">Sumber realisasi</th><th scope="col">KPI tim</th><th scope="col">Tindakan</th></tr></thead>
                <tbody>
                    @forelse($metrics->where('retired', $mode === 'archive') as $metric)
                        @php([$source, $rule] = $sourceLabel($metric))
                        <tr>
                            <th scope="row">{{ $metric->label }}<small>{{ $metric->unit }}
                                @if($metric->summary_order > 0) · Kartu {{ $metric->summary_order }}@endif
                            </small></th>
                            <td>
                                {{ $source }}<small>{{ $rule }}</small>
                                @if($activityById->get($metric->activity_type_id ?? '')?->archived_at)
                                    <small class="kpi-warning">Formulir diarsipkan</small>
                                @elseif(!$mappingFlags[$metric->id])
                                    <small class="kpi-warning">Perlu pemetaan ulang</small>
                                @endif
                            </td>
                            <td>
                                @if($metric->retired)
                                    <span class="kpi-status is-muted">Arsip</span>
                                @elseif($metric->enabled && $period?->enabled && !$activeIds->contains($metric->id))
                                    <span class="kpi-status is-muted">Periksa komponen</span>
                                @elseif($activeIds->contains($metric->id))
                                    <span class="kpi-status is-active">Aktif</span>
                                @else
                                    <span class="kpi-status is-muted">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                @if($metric->metric_key)
                                    <div class="kpi-actions">
                                        @unless($metric->retired)
                                            <a href="{{ $actionUrl('edit', $metric->metric_key) }}">Ubah</a>
                                            @if($metric->method !== 'combined')<a href="{{ $actionUrl('target', $metric->metric_key) }}">Atur target</a>@endif
                                            @if(isset($official[$metric->method]))<a href="{{ $actionUrl('import', $metric->metric_key) }}">Impor data</a>@endif
                                        @endunless
                                        <form method="post" action="{{ route('kpi.manage.state', $metric->metric_key) }}">
                                            @csrf
                                            <input type="hidden" name="team_id" value="{{ $team->id }}">
                                            <input type="hidden" name="month" value="{{ $kpiMonth }}">
                                            <button type="submit" name="action"
                                                value="{{ $metric->retired ? 'restore' : ($metric->enabled && $period?->enabled ? 'deactivate' : 'activate') }}">
                                                {{ $metric->retired ? 'Pulihkan' : ($metric->enabled && $period?->enabled ? 'Nonaktifkan' : 'Aktifkan') }}
                                            </button>
                                        </form>
                                        @unless($metric->retired)<a class="kpi-delete" href="{{ $actionUrl('remove', $metric->metric_key) }}">Hapus</a>@endunless
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">{{ $mode === 'archive' ? 'Arsip indikator kosong.' : 'Belum ada indikator untuk tim ini.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif
