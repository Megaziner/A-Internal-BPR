@if($account?->hasRole('petugas') && config('monitoring.face.required'))
<section class="box"><h2>Pendaftaran wajah petugas</h2>
    <p class="report-note">{{ \Illuminate\Support\Facades\DB::table('attendance_face_profiles')->where('user_id',$account->id)->exists()?'Wajah sudah terdaftar.':'Belum terdaftar.' }} Gunakan foto dari sesi pendaftaran yang identitasnya telah diperiksa admin.</p>
    <form method="post" enctype="multipart/form-data" action="{{ url('operasi/wajah/'.$account->id) }}" class="controls">@csrf
        <label>Foto portrait<input type="file" name="face" accept="image/jpeg,image/png" required></label>
        <button>Daftarkan wajah</button>
    </form>
    <form method="post" action="{{ url('operasi/wajah/'.$account->id.'/hapus') }}" class="mt-3">@csrf<button type="submit">Hapus pendaftaran wajah</button></form>
</section>
@endif
