import 'dart:io';

/// Materialize Flutter SDK wrapper files. Native sources and Gradle configuration
/// are versioned in this project; this script never rewrites those sources.
Future<void> main() async {
  if (!File('pubspec.yaml').existsSync() || !File('android/app/build.gradle.kts').existsSync()) {
    stderr.writeln('Jalankan dari folder android yang berisi pubspec.yaml.');
    exitCode = 2;
    return;
  }
  const wrapperFiles = ['gradlew', 'gradlew.bat', 'gradle/wrapper/gradle-wrapper.jar'];
  if (wrapperFiles.every((f) => File('android/' + f).existsSync())) return;
  final temp = await Directory.systemTemp.createTemp('bpr_flutter_');
  try {
    final host = Directory(temp.path + '/monitoring_petugas');
    final proc = await Process.start(
      Platform.isWindows ? 'flutter.bat' : 'flutter',
      ['create', '--platforms=android', '--org', 'id.kotabaru', '--project-name',
       'monitoring_petugas', '--no-pub', host.path],
      runInShell: Platform.isWindows, mode: ProcessStartMode.inheritStdio,
    );
    if (await proc.exitCode != 0) throw StateError('Flutter create gagal.');
    final sdkDir = File(Platform.resolvedExecutable).parent.parent.parent.parent.parent;
    for (final rel in wrapperFiles) {
      final dest = File('android/' + rel);
      if (dest.existsSync()) continue;
      var src = File(host.path + '/android/' + rel);
      if (!src.existsSync()) src = File(sdkDir.path + '/bin/cache/artifacts/gradle_wrapper/' + rel);
      if (!src.existsSync()) throw StateError('Wrapper belum tersedia. Jalankan flutter precache --android.');
      await dest.parent.create(recursive: true);
      await src.copy(dest.path);
    }
    if (!Platform.isWindows) await Process.run('chmod', ['+x', 'android/gradlew']);
    final meta = File(host.path + '/.metadata');
    if (meta.existsSync() && !File('.metadata').existsSync()) await meta.copy('.metadata');
  } finally {
    await temp.delete(recursive: true);
  }
}
