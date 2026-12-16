@if($v->file_id)
    @if(in_array($v->mime,['image/jpeg','image/png'],true))
        <img src="{{ url('operasi/bukti/'.$v->file_id.'/lihat') }}" loading="lazy" class="mt-3 max-h-80 max-w-full rounded-lg object-contain" alt="Foto bukti kegiatan">
    @endif
    @include('panel.evidence-metadata',['capture'=>$v->capture,'submitted'=>$v->submitted_at])
    <a href="{{ url('operasi/bukti/'.$v->file_id) }}">Unduh bukti revisi {{ $v->version }}</a>
@endif
