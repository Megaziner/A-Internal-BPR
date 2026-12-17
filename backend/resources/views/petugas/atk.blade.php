@extends('petugas.layout')
@section('title', 'ATK')
@section('content')
<section class="portal-card">
    <h1>Pengajuan ATK</h1>
    @if($items->isNotEmpty())
        <form class="portal-form" data-send data-atk method="post" action="{{ route('petugas.atk.submit') }}"
            data-key="{{ \Illuminate\Support\Str::uuid() }}" data-success="Pengajuan ATK sudah dikirim."
            data-done="{{ route('petugas.atk') }}">
            @csrf
            <div class="portal-form" data-atk-items>
                <div class="portal-atk-line" data-atk-line>
                    <label>Barang
                        <select name="items[0][item_id]" required>
                            <option value="">Pilih barang</option>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}">{{ $item->name }} · {{ $item->code }} · {{ $item->stock }} {{ $item->unit }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Jumlah<input name="items[0][quantity]" type="number" inputmode="numeric" min="1" max="1000000" value="1" required></label>
                    <button class="portal-button portal-secondary" type="button" data-atk-remove hidden>Hapus</button>
                </div>
            </div>
            <button class="portal-button portal-secondary" type="button" data-atk-add>Tambah barang</button>
            <label>Catatan<textarea name="note" maxlength="500" rows="2"></textarea></label>
            <p class="portal-notice" data-form-message role="status" hidden></p>
            <button class="portal-button" type="submit">Ajukan ATK</button>
        </form>
    @else
        <p class="portal-muted">Katalog ATK belum tersedia.</p>
    @endif
</section>
<section class="portal-card">
    <h2>Riwayat pengajuan</h2>
    <form class="portal-form portal-date-form" action="{{ route('petugas.atk') }}" method="get">
        <label>Status
            <select name="status">
                <option value="">Semua status</option>
                @foreach(['Menunggu', 'Disetujui', 'Ditolak'] as $value)
                    <option @selected($status === $value)>{{ $value }}</option>
                @endforeach
            </select>
        </label>
        <button class="portal-button portal-secondary" type="submit">Tampilkan</button>
    </form>
    <div class="portal-list">
        @forelse($results['data'] as $entry)
            <article class="portal-list-item">
                <div class="portal-row">
                    <strong>{{ \Carbon\CarbonImmutable::parse($entry['created_at'])->tz('Asia/Makassar')->format('d/m/Y H:i') }} WITA</strong>
                    <span class="portal-chip">{{ $entry['status'] }}</span>
                </div>
                @foreach($entry['items'] as $line)
                    <p>{{ $line->name }} · {{ $line->quantity }} {{ $line->unit }}</p>
                @endforeach
                @if($entry['decision_note'])<p>{{ $entry['decision_note'] }}</p>@endif
            </article>
        @empty
            <p class="portal-muted">Belum ada pengajuan sesuai pilihan.</p>
        @endforelse
    </div>
    @include('petugas.pages', ['meta' => $results['meta']])
</section>
@endsection
