<?php
use Illuminate\Contracts\Console\Kernel;
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$kernel=$app->make(Kernel::class);$kernel->bootstrap();
$packages=[
    ['*create_permission_tables*',['--provider'=>Spatie\Permission\PermissionServiceProvider::class]],
    ['*create_activity_log_table*',['--provider'=>Spatie\Activitylog\ActivitylogServiceProvider::class,'--tag'=>'activitylog-migrations']],
    ['*create_personal_access_tokens_table*',['--tag'=>'sanctum-migrations']],
];
foreach($packages as [$pattern,$flags]){
    if(glob(database_path('migrations/'.$pattern)))continue;
    $code=$kernel->call('vendor:publish',$flags);echo $kernel->output();
    if($code!==0 || !glob(database_path('migrations/'.$pattern))){
        fwrite(STDERR,"Migrasi paket belum ditemukan: ".$pattern.PHP_EOL);exit(1);
    }
}
