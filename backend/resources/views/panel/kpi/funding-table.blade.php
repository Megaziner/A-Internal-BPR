@php
    $columns = collect(['tabungan'=>['Target','Realisasi','%'], 'deposito'=>['Target','Realisasi','%'],
        'dpk'=>['Realisasi','%'], 'customers'=>['Realisasi']])->filter(fn ($labels, $slot) => $roles->has($slot));
    $dpkId = $roles->get('dpk')['id'] ?? null;
    $top = $dpkId ? collect($ranked)->first(fn ($row) => isset($row['values'][$dpkId]['percent'])) : null;
@endphp
<section class="box kpi-box" id="peringkat-kpi">
    <div class="kpi-heading">
        <div><h2>{{ $top ? 'Peringkat Marketing Funding' : 'Capaian Marketing Funding' }}</h2><p>{{ $top ? 'Urut berdasarkan persentase Total DPK.' : 'Rincian pencapaian marketing.' }}</p></div>
        @if($top)<span class="kpi-status is-active">Top performer · {{ $top['name'] }} · {{ $percent($top['values'][$dpkId]['percent']) }}</span>@endif
    </div>
    <div class="kpi-table-scroll" tabindex="0" aria-label="Peringkat Marketing Funding">
        <table class="kpi-table kpi-numbers kpi-board-matrix">
            <thead>
                <tr>
                    @if($top)<th scope="col" rowspan="2">Peringkat</th>@endif
                    <th scope="col" rowspan="2">Marketing</th>
                    @foreach($columns as $slot=>$labels)
                        <th scope="colgroup" colspan="{{ count($labels) }}">{{ $roles->get($slot)['label'] }}</th>
                    @endforeach
                </tr>
                <tr>@foreach($columns as $labels)@foreach($labels as $label)<th scope="col">{{ $label }}</th>@endforeach @endforeach</tr>
            </thead>
            <tbody>
                @forelse($ranked as $row)
                    <tr>
                    @if($top)<td>{{ isset($row['values'][$dpkId]['percent']) ? $loop->iteration : '—' }}</td>@endif
                    <th scope="row">{{ $row['name'] }}</th>
                    @foreach($columns as $slot=>$labels)
                        @php
                            $indicator = $roles->get($slot);
                            $value = $row['values'][$indicator['id']] ?? [];
                        @endphp
                        @foreach($labels as $label)
                            <td>
                                @if($label === 'Target'){{ $compactNumber($value['target'] ?? null, $indicator['unit']) }}
                                @elseif($label === '%'){{ $percent($value['percent'] ?? null) }}
                                @elseif(isset($value['actual']))<a href="{{ $sourceUrl($indicator['id'], $row['id']) }}" title="{{ $number($value['actual'], $indicator['unit']) }}">{{ $compactNumber($value['actual'], $indicator['unit']) }}</a>
                                @else — @endif
                            </td>
                        @endforeach
                    @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ ($top ? 2 : 1) + $columns->sum(fn ($labels) => count($labels)) }}">Belum ada petugas pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
