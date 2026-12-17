@php
    $quantity = $roles->get('loan_count');
    $balance = $roles->get('balance');
    $date = $balance ? ($annualView ? ($scoreboard['balance_dates'][$balance['id']] ?? null) : ($scoreboard['balance']['date'] ?? null)) : null;
    $creditRows = $ranked;
    $creditRows[] = ['name'=>'Total tim', 'id'=>null, 'values'=>$scoreboard['totals']];
@endphp
<section class="box kpi-box" id="realisasi-ao">
    <div class="kpi-heading"><div><h2>Realisasi per AO</h2>
        <p>{{ $date ? 'Posisi baki debet '.$date.' WITA' : 'Pilih realisasi untuk melihat data sumber.' }}</p></div></div>
    <div class="kpi-table-scroll" tabindex="0" aria-label="Realisasi per AO">
        <table class="kpi-table kpi-numbers">
            <thead><tr><th scope="col">AO</th><th scope="col">Target</th><th scope="col">Realisasi pencairan</th>
                <th scope="col">Capaian</th><th scope="col">Sisa target</th>
                @if($quantity)<th scope="col">Kredit cair</th>@endif
                @if($balance)<th scope="col">Baki debet</th>@endif
            </tr></thead>
            <tbody>
                @foreach($creditRows as $row)
                    @php($value = $row['values'][$credit['id']] ?? [])
                    <tr @class(['kpi-preview-total' => $row['id'] === null])>
                        <th scope="row">{{ $row['name'] }}</th>
                        <td>{{ $number($value['target'] ?? null, $credit['unit']) }}</td>
                        <td>@if(isset($value['actual']))<a href="{{ $sourceUrl($credit['id'], $row['id']) }}">{{ $number($value['actual'], $credit['unit']) }}</a>@else — @endif</td>
                        <td>{{ $percent($value['percent'] ?? null) }}</td>
                        <td>{{ $number(isset($value['gap']) ? max(0,-$value['gap']) : null, $credit['unit']) }}</td>
                        @foreach(array_filter([$quantity, $balance]) as $other)
                            <td>@if(isset($row['values'][$other['id']]['actual']))
                                <a href="{{ $sourceUrl($other['id'], $row['id']) }}">{{ $number($row['values'][$other['id']]['actual'], $other['unit']) }}</a>
                            @else — @endif</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
