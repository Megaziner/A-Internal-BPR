<?php
require __DIR__.'/../app/Domain/Shift.php';
use App\Domain\Shift;
function same(mixed $a,mixed $b,string $label): void{
    if($a!==$b)throw new RuntimeException($label.' gagal: '.json_encode($a));
    echo "OK  ".$label.PHP_EOL;
}
function events(array $list): array{
    return array_map(fn($r)=>['action'=>$r[0],'effective_at'=>'2026-12-09 '.$r[1].':00'],$list);
}
$first=[['break_start','04:00'],['break_end','04:30']];
$second=[['break_start','05:00'],['break_end','05:15']];
same(Shift::calculate([])['available'],['break_start'],'Awal hari dapat mulai istirahat');
same(Shift::calculate(events([$first[0]]))['available'],['break_end'],'Istirahat terbuka hanya dapat diselesaikan');
same(Shift::calculate(events([$first[0]]))['break_seconds'],0,'Durasi terbuka belum dihitung');
same(Shift::calculate(events($first))['break_seconds'],1800,'Durasi satu sesi istirahat');
same(Shift::calculate(events($first))['status'],'Selesai istirahat','Status setelah selesai');
$summary=Shift::calculate(events([...$first,...$second]));
same($summary['break_count'],2,'Dua sesi tercatat');
same($summary['break_seconds'],2700,'Durasi kedua sesi dijumlahkan');
foreach ([
    'selesai tanpa mulai'=>[$first[1]],
    'dua mulai berturut-turut'=>[$first[0],$second[0]],
    'jam selesai mundur'=>[$first[0],['break_end','03:59']],
    'tindakan lama tidak didukung'=>[['clock_in','03:00']],
] as $label=>$list) {
    $failed=false;
    try {Shift::calculate(events($list));} catch (DomainException) {$failed=true;}
    same($failed,true,$label);
}
