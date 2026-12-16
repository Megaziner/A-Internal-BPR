import 'dart:convert';
import 'dart:io';
import 'dart:math';
import 'package:cryptography/cryptography.dart';
import 'package:drift/drift.dart';
import 'package:drift/native.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:path_provider/path_provider.dart';
import 'package:uuid/uuid.dart';

part 'store.g.dart';

class LocalItems extends Table {
  TextColumn get itemKey => text()();
  TextColumn get body => text()();
  @override Set<Column> get primaryKey => {itemKey};
}

@DriftDatabase(tables: [LocalItems])
class Vault extends _$Vault {
  Vault(super.executor, this.files, this.attachmentKey);
  final Directory files;
  final SecretKey attachmentKey;
  @override int get schemaVersion => 2;

  @override
  MigrationStrategy get migration => MigrationStrategy(
    onUpgrade: (migrator, from, to) async {
      if (from < 2) {
        await transaction(() async {
          await (delete(localItems)..where((row) => row.itemKey.like('actual:%'))).go();
          final home = await read('home');
          if (home is Map<String, dynamic> && home.containsKey('performance')) {
            home.remove('performance');
            await put('home', home);
          }
        });
      }
    },
  );

  static Future<Vault> open(String namespace) async {
    const safe = FlutterSecureStorage();
    final dir = await getApplicationSupportDirectory();
    final files = Directory(dir.path + '/' + namespace);
    await files.create(recursive:true);
    Future<List<int>> key(String label) async {
      final keyName = namespace + '_' + label;
      var value = await safe.read(key:keyName);
      if (value == null) {
        final rng = Random.secure();
        value = base64UrlEncode(List<int>.generate(32, (_) => rng.nextInt(256)));
        await safe.write(key:keyName,value:value);
      }
      return base64Url.decode(value);
    }
    final secret = base64UrlEncode(await key('database'));
    final attachment = SecretKey(await key('files'));
    final db = NativeDatabase(File(files.path+'/drafts.sqlite'), setup:(raw) {
      if (raw.select('PRAGMA cipher').isEmpty) throw StateError('SQLite terenkripsi diperlukan.');
      raw.execute("PRAGMA key = '$secret'");
    });
    return Vault(db,files,attachment);
  }
  Future<dynamic> read(String key) async {
    final row=await (select(localItems)..where((v)=>v.itemKey.equals(key))).getSingleOrNull();
    return row==null?null:jsonDecode(row.body);
  }
  Future<void> put(String key,Object? value) async {
    await into(localItems).insertOnConflictUpdate(LocalItemsCompanion.insert(itemKey:key,body:jsonEncode(value)));
  }
  Future<void> remove(String key) async {await (delete(localItems)..where((v)=>v.itemKey.equals(key))).go();}
  Future<List<Map<String,dynamic>>> drafts() async {
    final rows=await (select(localItems)..where((v)=>v.itemKey.like('draft:%'))).get();
    return rows.map((r)=>Map<String,dynamic>.from(jsonDecode(r.body))).toList();
  }
  Future<String> keep(File source) async {
    if(await source.length()>5242880)throw const FormatException('Ukuran bukti melebihi 5 MB.');
    return keepBytes(await source.readAsBytes());
  }
  Future<String> keepBytes(List<int> bytesIn) async {
    if(bytesIn.length>5242880)throw const FormatException('Ukuran bukti melebihi 5 MB.');
    final cipher=AesGcm.with256bits();
    final box=await cipher.encrypt(bytesIn,secretKey:attachmentKey);
    final name=const Uuid().v4();
    final bytes=box.concatenation();
    final tmp=File(files.path+'/'+name+'.tmp'); await tmp.writeAsBytes(bytes,flush:true);
    await tmp.rename(files.path+'/'+name+'.bin'); return name;
  }
  Future<List<int>> bytes(String name) async {
    final data=await File(files.path+'/'+name+'.bin').readAsBytes();
    final box=SecretBox.fromConcatenation(data,nonceLength:12,macLength:16);
    return AesGcm.with256bits().decrypt(box,secretKey:attachmentKey);
  }
  Future<void> discardFile(String? name) async {
    if(name==null)return;
    final file=File(files.path+'/'+name+'.bin');if(await file.exists())await file.delete();
  }
}
