@php
    $title=match($drawer){'new'=>'Tambah barang ATK','restock'=>'Tambah stok','item'=>'Atur barang ATK','request'=>'Rincian pengajuan','export'=>'Rekap ATK'};
    $today=now('Asia/Makassar');
@endphp
<dialog class="drawer" aria-labelledby="atk-drawer-heading" data-atk-drawer open>
    <header class="drawer-head">
        <h2 id="atk-drawer-heading" tabindex="-1">{{ $title }}</h2>
        <a class="drawer-close" href="{{ $closeUrl }}" data-atk-close aria-label="Tutup panel"><span class="ico glyph-x" aria-hidden="true"></span></a>
    </header>
    @if($drawer==='export')
        <div class="drawer-body report-drawer">
            @if($errors->any())<div class="form-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
            <form method="get" action="{{ url('operasi/atk/rekap') }}">
                <div class="fields">
                    <div class="field"><label for="atk-year">Tahun rekap</label><input id="atk-year" name="year" type="number" min="2020" max="{{ $today->year }}" value="{{ $today->year }}" required></div>
                    <p class="caption">Workbook berisi 9 lembar. Pemakaian dicatat saat disetujui, pembelian saat stok masuk, dan saldo dihitung per bulan WITA.</p>
                    <div><button class="btn" type="submit">Unduh Excel</button></div>
                </div>
            </form>
            <form method="post" action="{{ url('operasi/atk/anggaran') }}">
                @csrf
                <div class="fields">
                    <h3>Anggaran bulanan</h3>
                    <div class="field"><label for="budget-month">Bulan anggaran</label><input id="budget-month" name="month" type="month" value="{{ old('month',$today->format('Y-m')) }}" required></div>
                    <div class="field"><label for="budget-amount">Plafon anggaran (Rp)</label><input id="budget-amount" name="amount" type="number" min="0" max="1000000000000" step="1" value="{{ old('amount') }}" required></div>
                    <div class="field"><label for="budget-note">Keterangan <span class="caption">(opsional)</span></label><input id="budget-note" name="note" maxlength="250" value="{{ old('note') }}"></div>
                    <div><button class="btn secondary" type="submit">Simpan anggaran</button></div>
                </div>
            </form>
        </div>
    @elseif($drawer==='request')
        <form method="post" action="{{ url('operasi/atk/pengajuan/'.$record['id'].'/keputusan') }}">
            @csrf
            <div class="drawer-body">
                <div class="selected-item"><span class="tile green"><span class="ico glyph-clipboard-list" aria-hidden="true"></span></span>
                    <div><strong>#{{ substr($record['id'],-8) }}</strong><p class="caption">{{ $wita($record['created_at'])->format('d/m/Y · H:i') }} WITA</p></div>
                </div>
                <dl class="detail">
                    <div><dt>Status</dt><dd><span class="pill {{ $tone($record['status']) }}">{{ $record['status'] }}</span></dd></div>
                    <div><dt>Petugas</dt><dd>{{ $record['requester'] }}</dd></div>
                    @if($record['unit_name'])<div><dt>Unit</dt><dd>{{ $record['unit_name'] }}</dd></div>@endif
                    @foreach($record['items'] as $line)
                        <div><dt>{{ $line->name }} <div class="caption">{{ $line->code }}@if($record['status']==='Menunggu') · Stok {{ $num($line->stock) }} {{ $line->unit }}@endif</div></dt>
                            <dd>{{ $num($line->quantity) }} {{ $line->unit }}</dd></div>
                    @endforeach
                    @if($record['note'])<div><dt>Catatan pemohon</dt><dd>{{ $record['note'] }}</dd></div>@endif
                    @if($record['reviewer'])<div><dt>Diputuskan oleh</dt><dd>{{ $record['reviewer'] }}</dd></div>@endif
                    @if($record['decision_note'])<div><dt>Catatan keputusan</dt><dd>{{ $record['decision_note'] }}</dd></div>@endif
                </dl>
                @if($record['status']==='Menunggu')
                    <div class="field note"><label for="atk-decision">Catatan keputusan <span class="caption">(wajib jika ditolak)</span></label><textarea id="atk-decision" name="decision_note" maxlength="500">{{ old('decision_note') }}</textarea></div>
                    <p class="caption note">Persetujuan langsung mengurangi stok untuk semua barang dalam pengajuan.</p>
                @endif
                @if($errors->any())<div class="form-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
            </div>
            <footer class="drawer-foot">
                <a class="btn secondary" href="{{ $closeUrl }}">Tutup</a>
                @if($record['status']==='Menunggu')
                    <button type="submit" name="decision" value="reject" class="btn danger">Tolak</button>
                    <button type="submit" name="decision" value="approve" class="btn"><span class="ico glyph-check" aria-hidden="true"></span>Setujui</button>
                @endif
            </footer>
        </form>
    @else
        <form method="post" action="{{ url(match($drawer){'new'=>'operasi/atk/barang','restock'=>'operasi/atk/barang/'.$record->id.'/stok','item'=>'operasi/atk/barang/'.$record->id.'/katalog'}) }}">
            @csrf
            <div class="drawer-body">
                @if($record)
                    <div class="selected-item"><span class="tile green"><span class="ico glyph-package" aria-hidden="true"></span></span>
                        <div><strong>{{ $record->name }}</strong><p class="caption">{{ $record->code }}</p></div>
                    </div>
                @endif
                @if($drawer==='restock')
                    <input type="hidden" name="operation_key" value="{{ old('operation_key',(string)\Illuminate\Support\Str::uuid()) }}">
                    <dl class="balance" data-atk-balance="{{ $record->stock }}" data-atk-unit="{{ $record->unit }}">
                        <div><dt>Stok saat ini</dt><dd>{{ $num($record->stock) }} {{ $record->unit }}</dd></div>
                        <div><dt>Stok masuk</dt><dd data-atk-added>+0 {{ $record->unit }}</dd></div>
                        <div><dt>Setelah disimpan</dt><dd data-atk-result>{{ $num($record->stock) }} {{ $record->unit }}</dd></div>
                    </dl>
                    <div class="fields">
                        <div class="field"><label for="stock-quantity">Jumlah stok masuk ({{ $record->unit }})</label><input id="stock-quantity" data-atk-quantity name="quantity" type="number" required min="1" max="1000000000" value="{{ old('quantity') }}"></div>
                        <div class="field"><label for="stock-price">Harga beli per satuan (Rp) <span class="caption">(opsional)</span></label><input id="stock-price" name="unit_price" type="number" min="1" max="1000000000" value="{{ old('unit_price') }}"></div>
                        <div class="field"><label for="stock-document">No. nota <span class="caption">(opsional)</span></label><input id="stock-document" name="document_no" maxlength="80" value="{{ old('document_no') }}"></div>
                        <div class="field"><label for="stock-note">Keterangan <span class="caption">(opsional)</span></label><textarea id="stock-note" name="note" maxlength="250" placeholder="Contoh: penerimaan dari pemasok">{{ old('note') }}</textarea></div>
                    </div>
                @else
                    <div class="fields">
                        @if($drawer==='new')
                            <div class="field"><label for="new-code">Kode barang</label><input id="new-code" name="code" maxlength="32" pattern="[a-zA-Z0-9_.\-]+" value="{{ old('code') }}" required></div>
                            <div class="field"><label for="new-name">Nama barang</label><input id="new-name" name="name" maxlength="100" value="{{ old('name') }}" required></div>
                            <div class="field"><label for="new-unit">Satuan</label><input id="new-unit" name="unit" maxlength="24" value="{{ old('unit') }}" placeholder="Pcs atau rim" required></div>
                            <div class="field"><label for="initial-stock">Stok awal</label><input id="initial-stock" name="stock" type="number" min="0" max="1000000000" value="{{ old('stock',0) }}"></div>
                        @endif
                        <div class="field"><label for="item-category">Kategori <span class="caption">(opsional)</span></label><input id="item-category" name="category" maxlength="80" value="{{ old('category',$record->category??null) }}"></div>
                        <div class="field"><label for="item-price">Harga acuan per satuan (Rp) <span class="caption">(opsional)</span></label><input id="item-price" name="reference_price" type="number" min="1" max="1000000000" value="{{ old('reference_price',$record->reference_price??null) }}"></div>
                    </div>
                @endif
                @if($errors->any())<div class="form-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
            </div>
            <footer class="drawer-foot">
                <a class="btn secondary" href="{{ $closeUrl }}">Batal</a>
                <button class="btn" type="submit"><span class="ico glyph-check" aria-hidden="true"></span>{{ $drawer==='restock'?'Simpan stok':'Simpan barang' }}</button>
            </footer>
        </form>
    @endif
</dialog>
