<details class="report corrections" @if(request()->filled('cor_page')) open @endif>
    <summary>Koreksi istirahat ({{ $corrections->total() }})</summary>
    @foreach($corrections as $correction)
        <article class="correction-row">
            <h3>{{ $staff->firstWhere('id', $correction->user_id)?->name }} · {{ $correction->work_date }}</h3>
            <p>{{ $correction->action === 'break_start' ? 'Mulai istirahat' : 'Selesai istirahat' }} ·
               {{ \App\Domain\AttendanceMatrix::time($correction->previous_at) ?? 'Tambahan' }} →
               {{ \App\Domain\AttendanceMatrix::time($correction->proposed_at) }} WITA · {{ $correction->status }}</p>
            <p>{{ $correction->reason }} {{ $correction->note }}</p>
            @if($lead && $correction->status === 'Dikirim')
                <form method="post" action="{{ url('operasi/koreksi/'.$correction->id) }}">
                    @csrf
                    <label>Catatan<input class="control" name="note" maxlength="1000"></label>
                    <button class="button primary" name="decision" value="approve">Setujui</button>
                    <button class="button" name="decision" value="return">Tolak</button>
                </form>
            @endif
        </article>
    @endforeach
    @if($corrections->hasPages())<div class="pagination">{{ $corrections->links() }}</div>@endif
</details>
