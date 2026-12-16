import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:monitoring_petugas/store.dart';
import 'package:uuid/uuid.dart';
void main(){
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();
  testWidgets('Draf dan lampiran tetap dapat dibuka sesudah basis lokal ditutup', (tester) async{
    final ns='uat_'+const Uuid().v4();var vault=await Vault.open(ns);
    final sample=File(vault.files.path+'/dummy');await sample.writeAsBytes([4,8,9]);
    final file=await vault.keep(sample);await sample.delete();
    await vault.put('draft:contoh',{'status':'Draf','file':file});await vault.close();
    vault=await Vault.open(ns);expect((await vault.drafts()).single['file'],file);expect(await vault.bytes(file),[4,8,9]);
    final folder=vault.files;await vault.close();await folder.delete(recursive:true);
  });
}
