<div class="atk-request-line" data-atk-row>
    <label>Barang<select name="items[{{ $number }}][item_id]">
        <option value="">Pilih barang</option>
        @foreach($atkItems as $item)
            <option value="{{ $item->id }}" @selected(($selection['item_id']??null)==$item->id)>
                {{ $item->name }} · {{ $item->code }}@if($item->category) · {{ $item->category }}@endif ({{ $item->stock }} {{ $item->unit }})
            </option>
        @endforeach
    </select></label>
    <label>Jumlah<input name="items[{{ $number }}][quantity]" type="number" min="1" max="1000000" value="{{ $selection['quantity']??'' }}"></label>
    <button type="button" data-atk-remove hidden>Hapus</button>
</div>
