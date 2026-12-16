import 'package:flutter/material.dart';
import 'client.dart';

const bankNavy = Color(0xff102845);
const bankBlue = Color(0xff165bba);
const bankSurface = Color(0xffedf2f7);
const bankGold = Color(0xfff5cb61);
const bankInk = Color(0xff142a45);
const bankMuted = Color(0xff516780);
const bankLine = Color(0xffdce5f0);

final bankAccentButton = FilledButton.styleFrom(
  backgroundColor: bankGold,
  foregroundColor: bankInk,
  disabledBackgroundColor: const Color(0xffd6dce4),
  disabledForegroundColor: const Color(0xff526072),
);

String officerInitials(String name) {
  final words = name.trim().split(RegExp(r'\s+')).where((word) => word.isNotEmpty);
  return words.take(2).map((word) => String.fromCharCode(word.runes.first)).join().toUpperCase();
}

class BankCard extends StatelessWidget {
  const BankCard({super.key, required this.child, this.padding = const EdgeInsets.all(15)});
  final Widget child;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) => Card(
    margin: EdgeInsets.zero,
    child: Padding(padding: padding, child: child),
  );
}

class BankPill extends StatelessWidget {
  const BankPill(this.label, {super.key, this.color = const Color(0xffe7f0fd), this.ink = const Color(0xff234d7a)});
  final String label;
  final Color color;
  final Color ink;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
    decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(20)),
    child: Text(label, style: TextStyle(color: ink, fontWeight: FontWeight.w600, fontSize: 11)),
  );
}

class BankIcon extends StatelessWidget {
  const BankIcon(this.icon, {super.key});
  final IconData icon;

  @override
  Widget build(BuildContext context) => Container(
    width: 34,
    height: 34,
    alignment: Alignment.center,
    decoration: BoxDecoration(color: const Color(0xffeaf2fd), borderRadius: BorderRadius.circular(10)),
    child: Icon(icon, size: 19, color: bankBlue),
  );
}

class BankMark extends StatelessWidget {
  const BankMark({super.key,this.size=44});
  final double size;
  @override Widget build(BuildContext context)=>Container(
    width:size,height:size,padding:EdgeInsets.all(size*.10),
    decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(size*.21)),
    child:Image.asset('assets/bank_kotabaru.png',fit:BoxFit.contain,semanticLabel:'Logo Bank Kotabaru'),
  );
}
void alert(BuildContext c,String text)=>ScaffoldMessenger.of(c).showSnackBar(SnackBar(content:Text(text)));
class SheetList extends StatelessWidget{
  const SheetList(this.title,this.children,{super.key,this.refresh});final String title;final List<Widget> children;final Future<void> Function()? refresh;
  @override Widget build(BuildContext c){
    final list=ListView(padding:const EdgeInsets.all(16),physics:const AlwaysScrollableScrollPhysics(),children:[
      Text(title,style:Theme.of(c).textTheme.headlineSmall?.copyWith(fontWeight:FontWeight.w700)),const SizedBox(height:14),...children.map((w)=>Padding(padding:const EdgeInsets.only(bottom:10),child:w))]);
    return refresh==null?list:RefreshIndicator(onRefresh:refresh!,child:list);
  }
}
class Notice extends StatelessWidget{
  const Notice(this.text,{super.key});final String text;
  @override Widget build(BuildContext c)=>Card(color:const Color(0xffffefc3),child:Padding(padding:const EdgeInsets.all(12),child:Text(text)));
}
Future<String?> pickTime(BuildContext c)async{
  final v=await showTimePicker(context:c,initialTime:TimeOfDay.now(),builder:(context,child)=>MediaQuery(data:MediaQuery.of(context).copyWith(alwaysUse24HourFormat:true),child:child!));
  return v==null?null:v.hour.toString().padLeft(2,'0')+':'+v.minute.toString().padLeft(2,'0');
}
Future<String?> pickDay(BuildContext c,String day)async{
  final max=DateTime.parse(dayWita());final d=await showDatePicker(context:c,initialDate:DateTime.parse(day),firstDate:DateTime(2020),lastDate:max);
  return d?.toIso8601String().substring(0,10);
}
