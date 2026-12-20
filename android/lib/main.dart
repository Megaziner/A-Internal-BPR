import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'ui.dart';
import 'package:timezone/data/latest.dart' as tz;
import 'client.dart';
import 'screens.dart';
import 'activities.dart';
import 'atk.dart';
import 'prototype_screen.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();tz.initializeTimeZones();
  await initializeDateFormatting("id");
  const base=String.fromEnvironment('API_BASE_URL');
  final uri=Uri.tryParse(base);
  if(uri==null || uri.scheme!='https' || uri.host.isEmpty || !uri.path.endsWith('/api/v1')){
    runApp(const MaterialApp(home:Scaffold(body:Center(child:Text('Alamat HTTPS API belum dikonfigurasi pada build ini.')))));return;
  }
  final client=Client(base);await client.init();runApp(Monitor(client:client));
}
class Monitor extends StatefulWidget {
  const Monitor({super.key,required this.client});final Client client;
  @override State<Monitor> createState()=>_MonitorState();
}
class _MonitorState extends State<Monitor>{
  late final router=GoRouter(initialLocation:'/hari',refreshListenable:widget.client,
    redirect:(c,s)=>widget.client.user==null?(s.uri.path=='/login'?null:'/login'):(s.uri.path=='/login'?'/hari':null),
    routes:[
      GoRoute(path:'/login',builder:(c,s)=>Login(widget.client)),
      if (defaultTargetPlatform == TargetPlatform.android && !kIsWeb)
        GoRoute(path: '/hari', builder: (_, _) => PrototypeScreen(widget.client))
      else
      ShellRoute(builder:(c,s,child)=>Shell(widget.client,s.uri.path,child),routes:[
        GoRoute(path:'/hari',builder:(c,s)=>Home(widget.client)),
        GoRoute(path:'/kegiatan',builder:(c,s)=>Activities(widget.client)),
        GoRoute(path:'/atk',builder:(c,s)=>AtkScreen(widget.client)),
        GoRoute(path:'/riwayat',builder:(c,s)=>History(widget.client)),
      ]),
    ]);
  @override void dispose(){router.dispose();super.dispose();}
  @override Widget build(BuildContext c)=>ValueListenableBuilder<bool>(
    valueListenable:widget.client.darkMode,
    builder:(context,dark,_)=>MaterialApp.router(title:'BK-Hub',debugShowCheckedModeBanner:false,routerConfig:router,
    locale:const Locale('id'),supportedLocales:const [Locale('id'),Locale('en')],localizationsDelegates:GlobalMaterialLocalizations.delegates,
    themeMode: dark ? ThemeMode.dark : ThemeMode.light,
    darkTheme: ThemeData(useMaterial3:true, brightness:Brightness.dark,
      colorScheme:ColorScheme.fromSeed(seedColor:const Color(0xff91dcca),brightness:Brightness.dark),
      scaffoldBackgroundColor:const Color(0xff131e2a)),
    theme: ThemeData(
      useMaterial3: true,
      colorScheme: ColorScheme.fromSeed(seedColor: bankBlue).copyWith(primary: bankBlue, surface: Colors.white, onSurface: bankInk),
      scaffoldBackgroundColor: bankSurface,
      appBarTheme: const AppBarTheme(
        backgroundColor: bankNavy, foregroundColor: Colors.white, surfaceTintColor: Colors.transparent,
        elevation: 0, scrolledUnderElevation: 0, centerTitle: false,
      ),
      cardTheme: CardThemeData(
        color: Colors.white, elevation: 0, surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(15), side: const BorderSide(color: bankLine)),
      ),
      navigationBarTheme: const NavigationBarThemeData(
        backgroundColor: Colors.white, indicatorColor: Color(0xffdfeeff), elevation: 0, height: 65,
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true, fillColor: Colors.white,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(11)),
        enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(11), borderSide: const BorderSide(color: bankLine)),
      ),
      filledButtonTheme: FilledButtonThemeData(style: FilledButton.styleFrom(
        minimumSize: const Size(0, 46),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
      )),
      outlinedButtonTheme: OutlinedButtonThemeData(style: OutlinedButton.styleFrom(
        foregroundColor: bankBlue, side: const BorderSide(color: bankLine),
        minimumSize: const Size(0, 44),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
      )),
    )));
}

class Shell extends StatelessWidget {
  const Shell(this.client, this.path, this.child, {super.key});
  final Client client;
  final String path;
  final Widget child;

  static const paths = ['/hari', '/kegiatan', '/riwayat', '/atk'];

  @override
  Widget build(BuildContext context) {
    final name = client.user?['name']?.toString() ?? 'Petugas';
    final selected = paths.indexOf(path);
    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 62,
        titleSpacing: 14,
        title: const Row(children: [
          ClipRRect(borderRadius: BorderRadius.all(Radius.circular(9)),
              child: Image(image: AssetImage('assets/petugas_bpr_icon.png'), width: 38, height: 38)),
          SizedBox(width: 10),
          Flexible(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('BK-Hub', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700), maxLines: 1, overflow: TextOverflow.ellipsis),
            Text('Bank Kotabaru', style: TextStyle(fontSize: 11, color: Color(0xffc4d6eb))),
          ])),
        ]),
        actions: [
          PopupMenuButton<String>(
            tooltip: 'Menu akun ' + name,
            onSelected: (choice) async {
              try {
                if (choice == 'theme') {
                  await client.setDarkMode(!client.darkMode.value);
                } else {
                  await client.logout();
                }
              } catch (error) {
                if (context.mounted) alert(context, message(error));
              }
            },
            itemBuilder: (_) => [
              PopupMenuItem(value: 'theme', child: ListTile(
                leading: Icon(client.darkMode.value ? Icons.light_mode_outlined : Icons.dark_mode_outlined),
                title: Text(client.darkMode.value ? 'Mode terang' : 'Mode gelap'),
              )),
              const PopupMenuItem(value: 'logout', child: ListTile(leading: Icon(Icons.logout), title: Text('Keluar akun'))),
            ],
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              child: CircleAvatar(
                radius: 18, backgroundColor: const Color(0xffdceafb),
                child: Text(officerInitials(name), style: const TextStyle(color: bankNavy, fontSize: 12, fontWeight: FontWeight.w700)),
              ),
            ),
          ),
        ],
      ),
      body: SafeArea(top: false, child: child),
      bottomNavigationBar: DecoratedBox(
        decoration: const BoxDecoration(border: Border(top: BorderSide(color: bankLine))),
        child: NavigationBar(
          selectedIndex: selected < 0 ? 0 : selected,
          onDestinationSelected: (index) => context.go(paths[index]),
          destinations: const [
            NavigationDestination(icon: Icon(Icons.home_outlined), selectedIcon: Icon(Icons.home_rounded, color: bankBlue), label: 'Hari Ini'),
            NavigationDestination(icon: Icon(Icons.assignment_outlined), selectedIcon: Icon(Icons.assignment_rounded, color: bankBlue), label: 'Kegiatan'),
            NavigationDestination(icon: Icon(Icons.history_outlined), selectedIcon: Icon(Icons.history, color: bankBlue), label: 'Riwayat'),
            NavigationDestination(icon: Icon(Icons.inventory_2_outlined), selectedIcon: Icon(Icons.inventory_2, color: bankBlue), label: 'ATK'),
          ],
        ),
      ),
    );
  }
}
