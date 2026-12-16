    <section class="surface pad atk-box">
        <header class="atk-header"><div><h2>Buat pengajuan</h2><p class="bpr-muted">Pilih barang dan jumlah yang dibutuhkan.</p></div></header>
        @if($atkItems->isNotEmpty())
            <form method="post" action="{{ url('operasi/atk/pengajuan') }}" data-atk-form class="atk-form">
                @csrf
                <input type="hidden" name="client_key" value="{{ $requestKey }}">
                <div data-atk-rows>
                    @foreach($requestRows as $index=>$line)
                        @include('panel.atk.line',['number'=>$index,'selection'=>$line])
                    @endforeach
                </div>
                <template data-atk-line>@include('panel.atk.line',['number'=>'new','selection'=>[]])</template>
                <label>Catatan kebutuhan<textarea name="note" rows="2" maxlength="500" placeholder="Opsional">{{ old('note') }}</textarea></label>
                <div class="atk-actions">
                    <button type="button" data-atk-add hidden>Tambah barang</button>
                    <button type="submit">Kirim pengajuan</button>
                </div>
            </form>
        @else
            <p>Belum ada barang yang dapat diajukan.</p>
        @endif
    </section>

<section class="surface pad atk-box">
    <header class="atk-header">
        <div><h2>Pengajuan saya</h2><p class="bpr-muted">{{ $atkRequests->total() }} pengajuan pada filter ini.</p></div>
        <form method="get" action="{{ $workspaceUrl }}" class="controls">
            <input type="hidden" name="tab" value="atk">
            <label>Status<select name="atk_status">
                <option value="" @selected($atkStatus==='')>Semua status</option>
                @foreach($statuses as $status)<option value="{{ $status }}" @selected($atkStatus===$status)>{{ $status }}</option>@endforeach
            </select></label>
            <button type="submit">Filter</button>
        </form>
    </header>
    <div class="atk-requests">
        @forelse($atkRequests as $entry)
            <article class="atk-request request-row">
                <header class="atk-header">
                    <div><strong>Pengajuan ATK</strong>
                        <p class="bpr-muted">{{ \Carbon\CarbonImmutable::parse($entry['created_at'],'UTC')->tz('Asia/Makassar')->format('d/m/Y H:i') }} WITA</p>
                    </div>
                    <span @class(['bpr-pill','good'=>$entry['status']==='Disetujui','warn'=>$entry['status']==='Menunggu','return'=>$entry['status']==='Ditolak'])>{{ $entry['status'] }}</span>
                </header>
                <ul class="atk-lines">
                    @foreach($entry['items'] as $line)
                        <li><span>{{ $line->name }}</span><strong>{{ number_format($line->quantity,0,',','.') }} {{ $line->unit }}</strong></li>
                    @endforeach
                </ul>
                @if(filled($entry['note']))<p><strong>Catatan pemohon</strong> {{ $entry['note'] }}</p>@endif
                @if($entry['reviewer'])
                    <p class="bpr-muted">Diputuskan oleh {{ $entry['reviewer'] }} · {{ \Carbon\CarbonImmutable::parse($entry['decided_at'],'UTC')->tz('Asia/Makassar')->format('d/m/Y H:i') }} WITA</p>
                @endif
                @if(filled($entry['decision_note']))<p><strong>Catatan keputusan</strong> {{ $entry['decision_note'] }}</p>@endif
            </article>
        @empty
            <p class="bpr-muted">Belum ada pengajuan untuk filter ini.</p>
        @endforelse
    </div>
    {{ $atkRequests->links() }}
</section>
