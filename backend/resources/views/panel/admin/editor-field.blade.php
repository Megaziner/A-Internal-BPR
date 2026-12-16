<details class="bpr-editor-field" data-editor-field>
    <summary>
        <span class="bpr-editor-index" data-field-index></span>
        <span><strong data-field-title>{{ $field['label']??'Kolom baru' }}</strong><small data-field-meta></small></span>
    </summary>
    <div class="bpr-editor-field-body">
        <div class="bpr-admin-fieldset">
            <label>Label kolom<input name="fields[{{ $index }}][label]" data-field-label value="{{ $field['label']??'' }}" required maxlength="90"></label>
            <label>Tipe isian<select name="fields[{{ $index }}][type]" data-field-type @disabled($reserved)>
                @foreach(['text'=>'Teks','number'=>'Angka','choice'=>'Pilihan','time'=>'Waktu','evidence'=>'Foto atau PDF'] as $typeKey=>$typeLabel)
                    <option value="{{ $typeKey }}" @selected(($field['type']??'text')===$typeKey)>{{ $typeLabel }}</option>
                @endforeach
            </select></label>
            <label>Kunci data<input name="fields[{{ $index }}][key]" data-field-key value="{{ $field['key']??'' }}" pattern="[a-z][a-z0-9_]{0,39}" maxlength="40" @readonly($existing && !empty($field['key']))></label>
            @if($reserved)
                <input type="hidden" name="fields[{{ $index }}][type]" value="time">
                <input type="hidden" name="fields[{{ $index }}][required]" value="1" data-field-required>
                <p class="bpr-muted">Waktu ini wajib diisi pada setiap laporan.</p>
            @else
                <label class="bpr-checkline"><input type="checkbox" name="fields[{{ $index }}][required]" value="1" data-field-required @checked(!empty($field['required']))> Wajib diisi</label>
                <label class="bpr-span" data-option-wrap>Opsi jawaban<textarea name="fields[{{ $index }}][options_lines]" data-field-options placeholder="Satu pilihan per baris">{{ $field['options_lines'] ?? implode("\n",(array)($field['options']??[])) }}</textarea></label>
                <label>Tampilkan kolom ini<select data-field-when name="fields[{{ $index }}][when]" data-current="{{ $field['when']??'' }}"><option value="">Selalu tampil</option></select></label>
                <label data-condition-wrap>Jika jawabannya<select data-field-value name="fields[{{ $index }}][value]" data-current="{{ $field['value']??'' }}"></select></label>
            @endif
        </div>
        <div class="bpr-admin-actions">
            <button class="bpr-admin-outline" type="button" data-editor-action="up">Naik</button>
            <button class="bpr-admin-outline" type="button" data-editor-action="down">Turun</button>
            @unless($reserved)<button class="bpr-admin-outline" type="button" data-editor-action="remove">Hapus kolom</button>@endunless
        </div>
    </div>
</details>
