@php
    $loanCount = collect($scoreboard['metrics'])->firstWhere('method', 'loan_count');
    $balance = $scoreboard['balance'];
@endphp
<section class="box kpi-box">
    <div>
        <h2>Pencairan per AO</h2>
        <p>{{ $balance['date'] ? 'Posisi baki debet per '.$balance['date'].' WITA' : 'Posisi baki debet untuk bulan ini belum diimpor.' }}</p>
    </div>
    <div class="kpi-table-scroll" tabindex="0" aria-label="Tabel pencairan per AO">
        <table class="kpi-table">
            <thead><tr><th scope="col">AO</th><th scope="col">Target</th><th scope="col">Kredit cair</th><th scope="col">Realisasi</th><th scope="col">Sisa target</th><th scope="col">Capaian</th><th scope="col">Baki debet</th></tr></thead>
            <tbody>
                @forelse($scoreboard['rows'] as $row)
                    @php($score = $row['values'][$credit['id']])
                    <tr>
                        <th scope="row">{{ $row['name'] }}</th>
                        <td>{{ $number($score['target'], 'Rp') }}</td>
                        <td>{{ $loanCount ? $number($row['values'][$loanCount['id']]['actual'], $loanCount['unit']) : '—' }}</td>
                        <td><a href="{{ $sourceUrl($credit['id'], $row['id']) }}" aria-label="Rincian pencairan {{ $row['name'] }}">{{ $number($score['actual'], 'Rp') }}</a></td>
                        <td>{{ $number($score['gap'] === null ? null : max(0, -$score['gap']), 'Rp') }}</td>
                        <td>{{ $percent($score['percent']) }}</td>
                        <td>{{ $number($balance['amounts'][$row['id']] ?? null, 'Rp') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada petugas untuk periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
