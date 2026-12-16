<?php
namespace App\Domain;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
final class Forms {
    public static function checkSchema(array $fields): array {
        Validator::make(['fields'=>$fields],['fields'=>'required|array|min:1|max:45','fields.*.key'=>['required','regex:/^[a-z][a-z0-9_]{0,39}$/','distinct'],
            'fields.*.label'=>'required|string|max:90','fields.*.type'=>['required',Rule::in(['text','number','choice','time','evidence'])],
            'fields.*.required'=>'required|boolean'])->validate();
        $seen=[];$evidence=0;
        foreach($fields as &$f) {
            $f=array_intersect_key($f,array_flip(['key','label','type','required','options','when','value']));
            if($f['type']==='choice'){
                Validator::make($f,['options'=>'required|array|min:1|max:60','options.*'=>'required|string|max:100|distinct'])->validate();
            }
            if(!empty($f['when']) && (!isset($seen[$f['when']]) || $seen[$f['when']]['type']!=='choice' || !in_array($f['value']??null,$seen[$f['when']]['options'],true)))
                throw ValidationException::withMessages(['fields'=>'Syarat tampil harus merujuk pilihan terdahulu dan opsi yang tersedia.']);
            $evidence+=(int)($f['type']==='evidence'); $seen[$f['key']]=$f;
        }
        foreach(['mulai','selesai'] as $key) {
            if (($seen[$key]['type']??'')!=='time' || !$seen[$key]['required'] || !empty($seen[$key]['when'])) throw ValidationException::withMessages(['fields'=>'Kolom waktu wajib mulai dan selesai harus tersedia.']);
        }
        if ($evidence>1) throw ValidationException::withMessages(['fields'=>'Pilot mendukung satu bukti per laporan.']);
        return array_values($fields);
    }
    public static function clean(array $fields,array $payload,$file): array {
        $rules=[];$visible=[];$fileRule='prohibited';
        foreach($fields as $f){
            if(!empty($f['when']) && ($visible[$f['when']]??null)!==($f['value']??null))continue;
            $key=$f['key']; $required=$f['required']?'required':'nullable';
            if($f['type']==='evidence'){ $fileRule=$required.'|file|mimes:jpeg,jpg,png,pdf|max:5120';continue;}
            $type=match($f['type']){'number'=>'numeric','time'=>'date_format:H:i','choice'=>Rule::in($f['options']),default=>'string'};
            $rules[$key]=[$required,$type]; if($f['type']==='text')$rules[$key][]='max:1500';
            $visible[$key]=$payload[$key]??null;
        }
        $clean=Validator::make($visible,$rules)->validate();
        if($clean['selesai']<$clean['mulai'])throw ValidationException::withMessages(['selesai'=>'Waktu selesai mendahului waktu mulai.']);
        Validator::make(['evidence'=>$file],['evidence'=>$fileRule])->validate();
        return $clean;
    }
    public static function publicForm(object $type,object $form): array {
        return ['type_id'=>$type->id,'label'=>$type->label,'id'=>$form->id,'version'=>$form->version,'fields'=>json_decode($form->fields,true),'max_bytes'=>5242880];
    }
}
