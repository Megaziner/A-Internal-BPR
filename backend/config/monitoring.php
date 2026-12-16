<?php
return ['zone'=>'Asia/Makassar',
    'face'=>['required'=>env('MONITORING_FACE_REQUIRED',false),'url'=>env('MONITORING_FACE_URL','http://127.0.0.1:8765'),'secret'=>env('MONITORING_FACE_SECRET')],'token_days'=>(int)env('MOBILE_TOKEN_DAYS',14),'max_breaks'=>(int)env('MAX_BREAKS_PER_DAY',0),
    'pilot_password'=>env('PILOT_PASSWORD')];
