<section class="box bpr-admin-box bpr-admin-inline bpr-catalog-controls">
    @include('panel.admin.team-filter',['context'=>'formulir'])
    @if($listedTypes->isNotEmpty())
        <form class="controls bpr-admin-top-filter" method="get" action="{{ $workspaceUrl }}">
            <input type="hidden" name="tab" value="formulir">
            <input type="hidden" name="team_id" value="{{ $f['team_id'] }}">
            <label>Jenis kegiatan<select name="type">
                @foreach($listedTypes as $type)<option value="{{ $type->id }}" @selected($type->id===$activeType?->id)>{{ $teams->firstWhere('id',$type->team_id)?->name }} · {{ $type->label }}</option>@endforeach
            </select></label>
            <button type="submit">Buka editor</button>
        </form>
    @endif
</section>
@if($activeType)
    <div class="bpr-admin-split">
        <section class="box bpr-admin-box">
            <header class="bpr-admin-bar">
                <div>
                    <h2>Kolom formulir</h2>
                    <p class="bpr-muted">{{ $activeType->label }} · {{ $teams->firstWhere('id',$activeType->team_id)?->name }}</p>
                </div>
                <div class="bpr-pills">
                    @if($publishedVersion)<span class="bpr-pill good">Terbit · v{{ $publishedVersion }}</span>@endif
                    @if($form?->state==='draft')<span class="bpr-pill warn">Draf · v{{ $form->version }}</span>@endif
                    @unless($form)<span class="bpr-pill">Belum ada versi</span>@endunless
                </div>
            </header>
            <form method="post" action="{{ route('catalog.forms.store') }}" data-form-editor>
                @csrf
                <input type="hidden" name="type_id" value="{{ $activeType->id }}">
                <input type="hidden" name="team_id" value="{{ $f['team_id'] }}">
                <input type="hidden" name="base_hash" value="{{ $baseHash }}">
                <input type="hidden" name="base_version" value="{{ $baseVersion }}">
                <div data-field-list class="bpr-editor-list">
                    @foreach($fields as $index=>$field)
                        @include('panel.admin.editor-field',['index'=>$index,'field'=>$field,'reserved'=>in_array($field['key']??'',['mulai','selesai'],true),'existing'=>true])
                    @endforeach
                </div>
                <template data-new-field>
                    @include('panel.admin.editor-field',['index'=>'new','field'=>[],'reserved'=>false,'existing'=>false])
                </template>
                <p class="bpr-admin-warning" data-editor-error role="alert" hidden></p>
                <div class="bpr-admin-actions bpr-editor-actions">
                    <button class="bpr-admin-outline" type="button" data-editor-action="add">Tambah kolom</button>
                    <button class="bpr-admin-outline" type="submit" name="mode" value="draft">Simpan draf</button>
                    <button type="submit" name="mode" value="publish">Terbitkan versi</button>
                </div>
            </form>
        </section>
        <section class="box bpr-admin-box bpr-editor-preview">
            <header><h2>Pratinjau formulir</h2><p class="bpr-muted">Coba isian sebelum versi diterbitkan.</p></header>
            <div data-form-preview class="bpr-editor-preview-fields"></div>
        </section>
    </div>
@elseif($selectionUnavailable)
    <section class="box">
        <h2>{{ $archivedType ? 'Jenis kegiatan diarsipkan' : 'Formulir tidak tersedia' }}</h2>
        <p>{{ $archivedType ? 'Pulihkan jenis kegiatan dari arsip untuk mengedit formulirnya.' : 'Pilih jenis kegiatan yang aktif pada filter tim ini.' }}</p>
        @if($archivedType)
            <a class="bpr-secondary" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>'jenis','arsip'=>1,'team_id'=>$archivedType->team_id]) }}">Buka arsip</a>
        @endif
    </section>
@else
    <section class="box"><h2>Belum ada jenis kegiatan</h2><p>Buat jenis kegiatan terlebih dahulu untuk tim ini.</p>
        <a class="bpr-secondary" href="{{ $workspaceUrl.'?'.http_build_query(array_filter(['tab'=>'jenis','team_id'=>$f['team_id']])) }}">Buka Jenis Kegiatan</a>
    </section>
@endif
