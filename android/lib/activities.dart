import 'dart:io';
import 'package:flutter/material.dart';
import 'package:dio/dio.dart';
import 'package:image_picker/image_picker.dart';
import 'package:file_picker/file_picker.dart';
import 'client.dart';
import 'ui.dart';
import 'field_camera.dart';

class Activities extends StatefulWidget{
  const Activities(this.api,{super.key});final Client api;
  @override State<Activities> createState()=>_ActivitiesState();
}
class _ActivitiesState extends State<Activities>{
  List<Data> forms=[],drafts=[];String? err;bool loaded=false;
  @override void initState(){super.initState();load();}
  Future<void> load()async{
    List<Data> catalogs=[];String? note;
    try{await _EditorState.recover(widget.api);}catch(e){note=message(e);}
    final local=await widget.api.db!.drafts();
    final cache=(await widget.api.db!.read('catalog') as List? ?? []).map((e)=>Data.from(e)).toList();
    if(mounted)setState((){forms=cache;drafts=local;loaded=true;});
    try{catalogs=await widget.api.catalog();}catch(e){catalogs=cache;note='Katalog tersimpan · '+message(e);}
    if(mounted)setState((){forms=catalogs;err=note;});
  }
  Future<void> edit(Data d)async{await Navigator.push(context,MaterialPageRoute(builder:(c)=>Editor(widget.api,d)));if(mounted)await load();}
  @override Widget build(BuildContext c)=>SheetList('Kegiatan',[
    if(err!=null)Notice(err!),if(!loaded)const LinearProgressIndicator(),
    Text('Draf perangkat',style:Theme.of(c).textTheme.titleLarge),if(drafts.isEmpty)const Text('Belum ada draf.'),
    for(final d in drafts)Card(child:ListTile(leading:const BankIcon(Icons.edit_note),title:Text(d['form']['label']),subtitle:Text(d['work_date']+(d['pending']!=null?' · Konfirmasi tertunda':' · Draf')),onTap:()=>edit(d))),
    Text('Catat kegiatan',style:Theme.of(c).textTheme.titleLarge),for(final f in forms)Card(child:ListTile(leading:const BankIcon(Icons.assignment_outlined),title:Text(f['label']),subtitle:Text('Formulir v'+f['version'].toString()),trailing:const Icon(Icons.add),onTap:()=>edit({'form':f,'payload':<String,dynamic>{},'client_draft_id':widget.api.uuid.v4(),'work_date':dayWita()}))),
    if(loaded && forms.isEmpty)const Text('Hubungkan ke server untuk memuat formulir tim pertama kali.'),
  ],refresh:load);
}
class Editor extends StatefulWidget{
  const Editor(this.api,this.draft,{super.key});final Client api;final Data draft;
  @override State<Editor> createState()=>_EditorState();
}
class _EditorState extends State<Editor>{
  Data get d=>widget.draft;Map get payload=>d['payload'];bool busy=false;String? err;
  bool get locked=>busy || d['pending']!=null;
  bool visible(Map field) {
    final values=<String,dynamic>{};
    for(final candidate in d['form']['fields']){
      final parent=candidate['when'];
      final shown=parent==null || parent=='' || values[parent]==candidate['value'];
      if(candidate['key']==field['key'])return shown;
      if(shown)values[candidate['key']]=payload[candidate['key']];
    }
    return false;
  }
  Future<void> chooseFile(String kind)async{
    setState(()=>busy=true);final vault=widget.api.db!;
    try{
      await widget.api.saveDraft(d);if(!mounted)return;
      if(kind=='camera'){
        final photo=await Navigator.push<FieldPhoto>(context,MaterialPageRoute(builder:(_)=>FieldCamera(api:widget.api,label:d['form']['label'] as String)));
        if(photo==null)return;
        final id=await vault.keepBytes(photo.bytes);
        final old=d['file'] as String?;
        d['file']=id;d['filename']='foto-kegiatan.jpg';d['capture']=photo.capture;
        await widget.api.saveDraft(d);await vault.discardFile(old);return;
      }
      String? path;String? name;
      if(kind=='pdf'){final r=await FilePicker.platform.pickFiles(type:FileType.custom,allowedExtensions:['pdf']);path=r?.files.single.path;name=r?.files.single.name;}
      else{
        await vault.put('picker_draft',d['client_draft_id']);
        final x=await ImagePicker().pickImage(source:ImageSource.gallery,maxWidth:1800,imageQuality:85);path=x?.path;name=x?.name;
      }
      if(path!=null){
        final id=await vault.keep(File(path));final old=d['file'] as String?;
        d['file']=id;d['filename']=name??'bukti.jpg';d['capture']={'source':kind=='pdf'?'pdf':'gallery'};await widget.api.saveDraft(d);await vault.discardFile(old);
      }
      await vault.remove('picker_draft');
    }catch(e){if(mounted)setState(()=>err=message(e));}finally{if(mounted)setState(()=>busy=false);}
  }
  static Future<void> recover(Client api)async{
    final db=api.db!;final id=await db.read('picker_draft');if(id==null)return;
    if (!Platform.isAndroid) {
      await db.remove('picker_draft');
      return;
    }
    final lost=await ImagePicker().retrieveLostData();
    final files=lost.files;
    if(files!=null && files.isNotEmpty){
      final d=await db.read('draft:'+id);if(d!=null){
        final old=d['file'] as String?;d['file']=await db.keep(File(files.first.path));d['filename']=files.first.name;d['capture']={'source':'gallery'};
        await api.saveDraft(Data.from(d));await db.discardFile(old);
      }
    }
    await db.remove('picker_draft');
  }
  Future<void> save()async{
    setState(()=>busy=true);try{await widget.api.saveDraft(d);if(mounted){alert(context,'Draf tersimpan di perangkat.');Navigator.pop(context);}}
    catch(e){if(mounted)setState(()=>err=message(e));}finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> submit()async{
    setState(()=>busy=true);try{
      if(d['pending']==null){
        for(final f in d['form']['fields']){
          if(!visible(f) || f['required']!=true)continue;
          final v=f['type']=='evidence'?d['file']:payload[f['key']];
          if(v==null || v.toString().trim().isEmpty)throw FormatException('Lengkapi '+f['label']+'.');
        }
      }
      await widget.api.sendDraft(d);
      if(mounted){alert(context,'Laporan kegiatan tercatat.');Navigator.pop(context);}
    }on DioException catch(e){
      if(e.response?.data is Map && e.response?.data['code']=='FORM_VERSION_STALE'){
        try{await widget.api.migrateForm(d);err='Versi formulir diperbarui. Periksa isian sebelum mengirim ulang.';}catch(inner){err=message(inner);}
      }else{err=message(e);}
    }catch(e){err=message(e);}finally{if(mounted)setState(()=>busy=false);}
  }
  @override Widget build(BuildContext c)=>Scaffold(appBar:AppBar(title:Text(d['form']['label'])),body:SheetList('Laporan kegiatan',[
    if(err!=null)Notice(err!),if(d['pending']!=null)const Notice('Menunggu konfirmasi pengiriman. Coba lagi untuk memeriksa transaksi yang sama.'),
    OutlinedButton(onPressed:locked || d['report_id']!=null?null:()async{final v=await pickDay(c,d['work_date']);if(v!=null)setState(()=>d['work_date']=v);},child:Text(d['work_date']+' · WITA')),
    for(final f in d['form']['fields'])if(visible(f))field(Data.from(f)),
    if((d['retained'] as Map?)?.isNotEmpty==true)ExpansionTile(title:const Text('Isian tersimpan dari versi lama'),children:[for(final e in (d['retained'] as Map).entries)ListTile(title:Text(e.key.toString()),subtitle:Text(e.value.toString()))]),
    if(d['file']!=null && !(d['form']['fields'] as List).any((f)=>f['type']=='evidence' && visible(f)))ListTile(title:const Text('Bukti dari formulir sebelumnya'),subtitle:Text(d['filename']),trailing:TextButton(onPressed:locked?null:()async{final old=d.remove('file');d.remove('filename');d.remove('capture');await widget.api.saveDraft(d);await widget.api.db!.discardFile(old);if(mounted)setState((){});},child:const Text('Lepaskan'))),
    FilledButton(style:bankAccentButton,onPressed:busy?null:submit,child:Text(d['pending']!=null?'Coba lagi':'Kirim laporan')),
    OutlinedButton(onPressed:locked?null:save,child:const Text('Simpan draf')),
  ]));
  Widget field(Data f){
    final k=f['key'] as String,label=f['label']+(f['required']==true?' *':'');
    switch(f['type']){
      case 'time':return OutlinedButton(onPressed:locked?null:()async{final v=await pickTime(context);if(v!=null)setState(()=>payload[k]=v);},child:Text(label+' · '+(payload[k]??'Pilih jam')));
      case 'choice':return DropdownButtonFormField<String>(key:ValueKey(d['form']['id']+k),isExpanded:true,initialValue:payload[k],decoration:InputDecoration(labelText:label),items:(f['options'] as List).map((s)=>DropdownMenuItem<String>(value:s,child:Text(s))).toList(),onChanged:locked?null:(s)=>setState(()=>payload[k]=s));
      case 'evidence':
        return BankCard(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(label, style: const TextStyle(fontWeight: FontWeight.w700)),
          Text(d['filename'] ?? 'Foto atau PDF · maksimal 5 MB', style: const TextStyle(color: bankMuted)),
          if (d['capture'] case final Map meta) _evidenceInfo(meta),
          const SizedBox(height: 9),
          Wrap(spacing: 6, runSpacing: 5, children: [
            FilledButton.icon(onPressed: locked ? null : () => chooseFile('camera'),
              icon: const Icon(Icons.camera_alt_outlined), label: const Text('Kamera')),
            OutlinedButton.icon(onPressed: locked ? null : () => chooseFile('gallery'),
              icon: const Icon(Icons.photo_outlined), label: const Text('Galeri')),
            OutlinedButton.icon(onPressed: locked ? null : () => chooseFile('pdf'),
              icon: const Icon(Icons.picture_as_pdf_outlined), label: const Text('PDF')),
          ]),
        ]));
      default:return TextFormField(key:ValueKey(d['form']['id']+k),enabled:!locked,initialValue:payload[k]?.toString(),keyboardType:f['type']=='number'?const TextInputType.numberWithOptions(decimal:true):TextInputType.text,decoration:InputDecoration(labelText:label),onChanged:(v)=>payload[k]=v);
    }
  }
}
Widget _evidenceInfo(Map meta){
  final raw=meta['captured_at']?.toString();
  final stamp=raw==null?null:DateTime.tryParse(raw);
  final hasGps=meta['lat'] is num && meta['lon'] is num && meta['accuracy'] is num;
  final where=hasGps?(meta['lat'] as num).toStringAsFixed(5)+', '+(meta['lon'] as num).toStringAsFixed(5)+' · ±'+(meta['accuracy'] as num).toStringAsFixed(0)+' m':'Lokasi tidak tersedia';
  final detail=switch(meta['source']){
    'camera'=>[if(stamp!=null)captureLabel(stamp),where,if(!hasGps||(meta['accuracy'] as num)>100)'Perlu reviu lokasi'].join(' · '),
    'gallery'=>'Diambil dari galeri', 'pdf'=>'Dokumen PDF', _=>'Bukti kegiatan',
  };
  return Padding(padding:const EdgeInsets.only(top:6),child:Text(detail));
}

class ReportView extends StatelessWidget{
  const ReportView(this.api,this.report,{super.key});final Client api;final Data report;
  Future<void> revise(BuildContext c)async{
    try{
      final existing=await api.db!.read('draft:'+report['client_draft_id']);Data draft;
      if(existing!=null){draft=Data.from(existing);}else{
        final v=report['revisions'].first;final form={'id':v['form_id'],'fields':v['fields'],'type_id':report['type_id'],'label':report['label']};
        draft={'form':form,'payload':Data.from(v['payload']),'report_id':report['id'],'version':report['version'],'work_date':report['work_date'],'client_draft_id':report['client_draft_id']};
        if(v['file_id']!=null){
          final bytes=(await api.http.get<List<int>>('/files/'+v['file_id']+'/download',options:Options(responseType:ResponseType.bytes))).data!;
          draft['file']=await api.db!.keepBytes(bytes);
          if(v['capture']!=null)draft['capture']=v['capture'];
          draft['filename']=v['mime']=='application/pdf'?'bukti.pdf':(v['mime']=='image/png'?'bukti.png':'bukti.jpg');
        }
        await api.saveDraft(draft);
      }
      if(c.mounted)await Navigator.push(c,MaterialPageRoute(builder:(ctx)=>Editor(api,draft)));
      if(c.mounted)Navigator.pop(c);
    }catch(e){if(c.mounted)alert(c,message(e));}
  }
  @override Widget build(BuildContext c)=>Scaffold(appBar:AppBar(title:Text(report['label'])),body:SheetList(report['status'],[
    Text(report['work_date']+' · WITA'),for(final v in report['revisions'])Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
      Text('Versi '+v['version'].toString()+' · '+(v['decision']??'Tercatat')),if(v['note']!=null)Text('Catatan kepala tim: '+v['note']),
      for(final f in v['fields'])if(v['payload'][f['key']]!=null)Text(f['label']+' · '+v['payload'][f['key']].toString()),if(v['file_id']!=null)const Text('Bukti kegiatan terlampir'),if(v['capture'] case final Map meta) _evidenceInfo(meta)
    ]))),if(report['status']=='Perlu revisi')FilledButton(onPressed:()=>revise(c),child:const Text('Perbaiki dan kirim ulang'))
  ]));
}
