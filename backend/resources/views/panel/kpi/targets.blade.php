@php
    $kind = $targetData['kind'];
    $person = $targetData['person'];
    $preview = $targetData['preview'];
    $fixed = $targetData['fixed'];
    $direct = $preview['direct'] ?? null;
    $start = $targetData['start'];
    $targetYear = $targetData['year'];
    $step = \App\Domain\TeamKpi::integerTarget($focus) ? '1' : '0.01';
    $base = ['tab'=>'pengaturan-kpi', 'team_id'=>$team->id, 'month'=>$kpiMonth, 'mode'=>'target', 'key'=>$focus->metric_key];
    $format = fn ($value) => $value === null ? '—'
        : ($focus->unit === 'Rp' ? 'Rp' : '').number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
    $labelMonth = fn ($m) => \Carbon\CarbonImmutable::parse($m.'-01')->locale('id')->translatedFormat('F');
@endphp
<div class="kpi-target-layout">
    <div class="kpi-target-panel">
        <h3>Cara menetapkan target</h3>
        <form class="kpi-filters kpi-inline-filters" method="get" action="{{ $workspaceUrl }}#kelola-kpi">
            @foreach($base as $name=>$value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
            <label>Jenis target
                <select name="target_kind">
                    <option value="month" @selected($kind === 'month')>Bulanan</option>
                    <option value="fixed" @selected($kind === 'fixed')>Tetap setiap bulan</option>
                    <option value="annual" @selected($kind === 'annual')>Tahunan</option>
                </select>
            </label>
            <label>Petugas untuk pratinjau
                <select name="target_user">
                    @foreach($targetData['people'] as $candidate)
                        <option value="{{ $candidate->id }}" @selected($person?->id === $candidate->id)>{{ $candidate->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn secondary" type="submit">Buka</button>
        </form>

        @if(!$person)
            <p>Belum ada petugas yang ditugaskan pada periode ini.</p>
        @elseif($kind === 'month')
            <p>Isi target khusus atau pengecualian bulan ini. Kosongkan untuk memakai aturan terjadwal yang berlaku.</p>
            <form method="post" action="{{ route('kpi.manage.targets', $focus->metric_key) }}">
                @csrf
                <input type="hidden" name="team_id" value="{{ $team->id }}">
                <input type="hidden" name="month" value="{{ $kpiMonth }}">
                <div class="kpi-fields">
                    @foreach($members as $member)
                        @php($effective = $targetData['amounts'][$member->id][$focus->id] ?? null)
                        <label>{{ $member->name }} ({{ $focus->unit }})
                            <input type="number" name="targets[{{ $member->id }}]" min="0" max="999999999999999" step="{{ $step }}"
                                value="{{ old('targets.'.$member->id, $targetData['exact'][$member->id][$focus->id] ?? null) }}">
                            @if(isset($effective['amount']))
                                <small>Target berlaku {{ $format($effective['amount']) }} · {{ $effective['source'] }}</small>
                            @endif
                        </label>
                    @endforeach
                </div>
                <button class="btn" type="submit">Simpan target bulanan</button>
            </form>
        @else
            <form method="post" action="{{ route('kpi.manage.schedule', $focus->metric_key) }}" data-kpi-target-plan>
                @csrf
                <input type="hidden" name="team_id" value="{{ $team->id }}">
                <input type="hidden" name="month" value="{{ $kpiMonth }}">
                <input type="hidden" name="target_kind" value="{{ $kind }}">
                <input type="hidden" name="target_user" value="{{ $person->id }}">
                <div class="kpi-fields">
                    <label>{{ $kind === 'fixed' ? 'Target per bulan' : 'Target tahun '.$targetYear }} ({{ $focus->unit }})
                        <input type="number" name="amount" min="0" max="999999999999999" step="{{ $step }}" required
                            value="{{ old('amount', $kind === 'fixed' ? $fixed?->amount : $direct?->amount) }}">
                    </label>
                    @if($kind === 'fixed')
                        <label>Berlaku mulai<input name="starts_on" type="month" value="{{ old('starts_on', $start) }}" required></label>
                        <label>Berlaku hingga<input name="ends_on" type="month" value="{{ old('ends_on', $fixed?->ends_on ? substr($fixed->ends_on, 0, 7) : null) }}">
                            <small>Kosongkan agar berlaku sampai ada aturan baru.</small>
                        </label>
                    @elseif($focus->method !== 'balance')
                        <label>Pembagian target
                            <select name="allocation_mode" data-kpi-allocate>
                                @foreach(['none'=>'Target tahunan saja','even'=>'Bagi merata','custom'=>'Isi alokasi per bulan'] as $value=>$label)
                                    <option value="{{ $value }}" @selected(old('allocation_mode', $direct?->allocation_mode ?? 'none') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                </div>
                @if($kind === 'annual' && $focus->method !== 'balance')
                    <div class="kpi-fields" data-kpi-month-inputs>
                        @for($i=1;$i<=12;$i++)
                            <label>{{ $labelMonth(sprintf('%04d-%02d', $targetYear, $i)) }}
                                <input type="number" name="allocation[{{ $i }}]" min="0" max="999999999999999" step="{{ $step }}"
                                    value="{{ old('allocation.'.$i, $targetData['allocation'][$i] ?? null) }}">
                            </label>
                        @endfor
                    </div>
                    <p>Alokasi bulanan mengikuti total target setahun.</p>
                @elseif($kind === 'fixed')
                    <p>Untuk perubahan seterusnya, pilih bulan mulai aturan baru. Untuk satu bulan saja, gunakan target Bulanan.</p>
                @endif
                <div class="kpi-actions">
                    <button class="btn" type="submit" name="action" value="save">Simpan target {{ $kind === 'fixed' ? 'tetap' : 'tahunan' }}</button>
                    @if($kind === 'annual' && $direct)
                        <button class="btn secondary" type="submit" name="action" value="remove" formnovalidate>Hapus target tahunan</button>
                    @endif
                </div>
            </form>
            @if($kind === 'fixed' && $targetData['recurring']->isNotEmpty())
                <h3>Aturan target tetap</h3>
                <ul class="kpi-plan-history">
                    @foreach($targetData['recurring'] as $record)
                        <li>
                            {{ substr($record->starts_on, 0, 7) }} · {{ $format($record->amount) }} @if($record->ends_on)· s.d. {{ substr($record->ends_on, 0, 7) }}@endif
                            <a href="{{ $workspaceUrl.'?'.http_build_query($base+['target_kind'=>'fixed', 'target_user'=>$person->id, 'edit_start'=>substr($record->starts_on,0,7)]).'#kelola-kpi' }}">Ubah</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>

    @if($preview)
        <div class="kpi-target-panel">
            <h3>Pratinjau target {{ $targetYear }}</h3>
            <p>{{ $person->name }} · {{ $focus->label }}</p>
            <table class="kpi-table kpi-preview">
                <thead><tr><th scope="col">Bulan</th><th scope="col">Berlaku dari</th><th scope="col">Target</th></tr></thead>
                <tbody>
                    @foreach($preview['months'] as $month=>$value)
                        <tr><th scope="row">{{ $labelMonth($month) }}</th><td>{{ $value['source'] ?? '—' }}</td><td>{{ $format($value['amount'] ?? null) }}</td></tr>
                    @endforeach
                    <tr class="kpi-preview-total"><th scope="row" colspan="2">{{ $focus->method === 'balance' ? 'Target posisi tahun' : 'Target setahun' }}</th>
                        <td>{{ $format($preview['total']) }}</td></tr>
                </tbody>
            </table>
            @if($direct && !$direct->allocation)
                <p>Target tahunan tanpa pembagian. Target khusus yang sudah diisi dapat dilihat pada bulan terkait.</p>
            @endif
        </div>
    @endif
</div>
