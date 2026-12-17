@php
    $products = collect($scoreboard['metrics'])->where('method', 'funding')->keyBy('label');
    $customers = collect($scoreboard['metrics'])->firstWhere('method', 'customers');
    $officers = collect($scoreboard['rows'])->keyBy('id');
@endphp
<div class="kpi-table-scroll" tabindex="0" aria-label="Tabel peringkat Funding">
    <table class="kpi-table">
        <thead>
            <tr>
                <th scope="col">Marketing</th>
                <th scope="col">Tabungan</th>
                <th scope="col">Deposito</th>
                <th scope="col">Total DPK</th>
                <th scope="col">Capaian</th>
                @if($customers)<th scope="col">Nasabah baru</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach($scoreboard['ranking'] as $entry)
                @php($values = $officers[$entry['id']]['values'])
                <tr>
                    <th scope="row">{{ $loop->iteration }}. {{ $entry['name'] }}</th>
                    @foreach(['Tabungan', 'Deposito'] as $label)
                        @php($value = $values[$products[$label]['id']])
                        <td>{{ $number($value['actual'], 'Rp') }} <small>{{ $percent($value['percent']) }}</small></td>
                    @endforeach
                    <td><a href="{{ $sourceUrl('dpk', $entry['id']) }}">{{ $number($entry['actual'], 'Rp') }}</a></td>
                    <td>{{ $percent($entry['percent']) }}</td>
                    @if($customers)<td>{{ $number($values[$customers['id']]['actual'], 'nasabah') }}</td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="kpi-fields">
    @foreach(['Tabungan', 'Deposito'] as $label)
        @php
            $id = $products[$label]['id'];
            $scale = max(1, ...collect($scoreboard['ranking'])->flatMap(fn ($person) => [
                $officers[$person['id']]['values'][$id]['target'] ?? 0, $officers[$person['id']]['values'][$id]['actual'],
            ])->all());
        @endphp
        <div class="kpi-card">
            <h3>{{ $label }} · Target dan realisasi</h3>
            @foreach($scoreboard['ranking'] as $entry)
                @php($value = $officers[$entry['id']]['values'][$id])
                <div class="kpi-chart-row">
                    <strong>{{ $entry['name'] }}</strong>
                    <small>Target {{ $number($value['target'], 'Rp') }} · Realisasi {{ $number($value['actual'], 'Rp') }}</small>
                    <div class="kpi-bars" aria-hidden="true">
                        <span><i style="width:{{ 100 * ($value['target'] ?? 0) / $scale }}%"></i></span>
                        <span><i style="width:{{ 100 * $value['actual'] / $scale }}%"></i></span>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
