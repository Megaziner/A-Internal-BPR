<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use RuntimeException;
use ZipArchive;

final class AtkWorkbook
{
    private const NS='http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public function write(string $destination,array $data,int $year): void
    {
        if (!copy(resource_path('templates/atk-koordinator.xlsx'),$destination)) {
            throw new RuntimeException('Templat ATK tidak dapat dibaca.');
        }
        $zip=new ZipArchive();
        if ($zip->open($destination)!==true) throw new RuntimeException('Berkas ATK tidak dapat ditulis.');
        try {
            $contents=$this->rows($data,$year);
            $filterEnds=[6=>max(1001,count($contents[6])+1),7=>max(14,count($contents[7])+1)];
            foreach ($contents as $number=>$rows) {
                $part="xl/worksheets/sheet{$number}.xml";
                $zip->addFromString($part,$this->writeSheet($zip->getFromName($part),$rows,$number,$filterEnds[$number]??null));
            }
            $part='xl/workbook.xml';
            $zip->addFromString($part,$this->writeWorkbook($zip->getFromName($part),$filterEnds));
        } finally {
            if (!$zip->close()) throw new RuntimeException('Ekspor ATK tidak dapat disimpan.');
        }
    }

    private function value($cached,string $formula): array
    {
        return [$cached,$formula];
    }

    private function date($date): float
    {
        return Date::dateTimeToExcel(CarbonImmutable::parse($date)->startOfDay());
    }

    private function rows(array $data,int $year): array
    {
        $value=fn($cached,$formula)=>$this->value($cached,$formula);
        $guide=$this->guide($year,$data['cutoff']->toDateString());
        $master=$units=$budget=$usage=$purchase=$stock=$perUnit=$monthly=[];
        $amounts=$firstStockRow=$beforeStock=$usageGroups=$purchaseGroups=$stockGroups=[];
        $unitGroups=[];
        $usEnd=max(1001,count($data['usage'])+1);
        $puEnd=max(1001,count($data['purchases'])+1);
        $stEnd=max(1001,count($data['stock'])+1);
        $masterEnd=max(1001,$data['items']->count()+1);

        foreach ($data['usage'] as $index=>$line) {
            ['entry'=>$entry,'item'=>$item,'when'=>$when,'month'=>$month,'quantity'=>$quantity,'price'=>$price,'unit'=>$unit]=$line;
            $i=$index+2;
            $total=$price===null?null:$price*$quantity;
            $usage[$i]=[
                'A'=>$value($i-1,"ROW()-1"),'B'=>$this->date($when),'C'=>$value($this->date($month),"DATE(YEAR(B{$i}),MONTH(B{$i}),1)"),
                'D'=>$item->code,'E'=>$item->name,'F'=>$item->category,'G'=>$unit,'H'=>$quantity,'I'=>$item->unit,
                'J'=>$value($price,"IF(ISNUMBER(N{$i}),N{$i},\"\")"),'K'=>$value($total,"IF(ISNUMBER(J{$i}),H{$i}*J{$i},\"\")"),
                'L'=>$entry->request_note,'M'=>$entry->actor,'N'=>$price,
                'O'=>$value($price===null?'Isi harga':'OK',"IF(ISNUMBER(J{$i}),\"OK\",\"Isi harga\")"),
                'P'=>$value($quantity,"H{$i}"),
                'Q'=>$value(0,"IF(COUNTIFS('Stok Bulanan'!A2:A{$stEnd},C{$i},'Stok Bulanan'!B2:B{$stEnd},D{$i})=1,0,1)"),
            ];
            $amounts[$item->id]=($amounts[$item->id]??0)+$quantity;
            $this->tally($usageGroups,$month,$total);
            $this->tally($unitGroups,$unit,$total);
        }
        foreach ($data['purchases'] as $index=>$line) {
            ['entry'=>$entry,'item'=>$item,'when'=>$when,'month'=>$month,'quantity'=>$quantity,'price'=>$price]=$line;
            $i=$index+2;
            $total=$price===null?null:$price*$quantity;
            $purchase[$i]=[
                'A'=>$this->date($when),'B'=>$item->code,'C'=>$quantity,'D'=>$price,'E'=>$entry->document_no,'F'=>$entry->note,
                'G'=>$value($this->date($month),"DATE(YEAR(A{$i}),MONTH(A{$i}),1)"),'H'=>$item->name,
                'I'=>$value($total,"IF(ISNUMBER(D{$i}),C{$i}*D{$i},\"\")"),
                'J'=>$value($price===null?'Isi harga':'OK',"IF(ISNUMBER(D{$i}),\"OK\",\"Isi harga\")"),'K'=>$value($quantity,"C{$i}"),
            ];
            $this->tally($purchaseGroups,$month,$total);
        }
        $masterPosition=[];
        foreach ($data['items']->values() as $index=>$item) $masterPosition[$item->id]=$index+2;
        foreach ($data['stock'] as $index=>$record) {
            $i=$index+2;
            $item=$record['item'];
            $month=$record['month'];
            $ref=$item->reference_price===null?null:(int)$item->reference_price;
            $previous=$beforeStock[$item->id]??null;
            $masterRow=$masterPosition[$item->id];
            $stockTotal=$record['close']+$record['used'];
            $stockValue=$ref===null?null:$record['close']*$ref;
            $check=$record['missing'] ? 'Isi harga beli' : ($record['close']<0?'Stok minus':($ref===null?'Isi harga acuan':'OK'));
            $stock[$i]=[
                'A'=>$this->date($month),'B'=>$item->code,'C'=>$item->name,
                'D'=>$previous===null?$record['opening']:$value($record['opening'],"H{$previous}"),
                'E'=>$value($record['bought'],"SUMIFS('Input Pembelian'!K2:K{$puEnd},'Input Pembelian'!G2:G{$puEnd},A{$i},'Input Pembelian'!B2:B{$puEnd},B{$i})"),
                'F'=>$value($stockTotal,"SUM(D{$i}:E{$i})"),
                'G'=>$value($record['used'],"SUMIFS('Input Pemakaian'!P2:P{$usEnd},'Input Pemakaian'!C2:C{$usEnd},A{$i},'Input Pemakaian'!D2:D{$usEnd},B{$i})"),
                'H'=>$value($record['close'],"F{$i}-G{$i}"),
                'I'=>$value($ref,"IF(ISNUMBER('Master ATK'!E{$masterRow}),'Master ATK'!E{$masterRow},\"\")"),
                'J'=>$value($record['paid'],"SUMIFS('Input Pembelian'!I2:I{$puEnd},'Input Pembelian'!G2:G{$puEnd},A{$i},'Input Pembelian'!B2:B{$puEnd},B{$i})"),
                'K'=>$value($stockValue,"IF(ISNUMBER(I{$i}),H{$i}*I{$i},\"\")"),
                'L'=>$value($record['bought']>0 && !$record['missing']?$record['paid']/$record['bought']:null,"IF(AND(E{$i}>0,Q{$i}=0),J{$i}/E{$i},\"\")"),
                'M'=>$value($check,"IF(Q{$i}>0,\"Isi harga beli\",IF(H{$i}<0,\"Stok minus\",IF(ISNUMBER(I{$i}),\"OK\",\"Isi harga acuan\")))"),
                'N'=>$previous===null?$record['opening']:null,
                'O'=>$value($record['bought'],"E{$i}"),
                'Q'=>$value($record['missing'],"COUNTIFS('Input Pembelian'!G2:G{$puEnd},A{$i},'Input Pembelian'!B2:B{$puEnd},B{$i},'Input Pembelian'!J2:J{$puEnd},\"Isi harga\")"),
            ];
            $firstStockRow[$item->id]??=$i;
            $beforeStock[$item->id]=$i;
            $this->tally($stockGroups,$month,$stockValue);
        }
        foreach ($data['items'] as $item) {
            $i=$masterPosition[$item->id];
            $last=$beforeStock[$item->id]??null;
            $closing=$data['balances'][$item->id]??0;
            $ref=$item->reference_price===null?null:(int)$item->reference_price;
            $status=$closing>0?'Tersedia':'Habis';
            $master[$i]=[
                'A'=>$item->code,'B'=>$item->name,'C'=>$item->category,'D'=>$item->unit,'E'=>$ref,
                'F'=>$value($amounts[$item->id]??0,"SUMIF('Input Pemakaian'!D2:D{$usEnd},A{$i},'Input Pemakaian'!P2:P{$usEnd})"),
                'G'=>$last===null?$status:$value($status,"IF('Stok Bulanan'!H{$last}>0,\"Tersedia\",\"Habis\")"),
            ];
            if (isset($stock[$last])) {
                $first=$firstStockRow[$item->id];
                $master[$i]+=['I'=>$stock[$first]['A'],'J'=>$stock[$first]['N'],'K'=>$stock[$first]['A']];
            }
        }

        foreach ($data['headcounts'] as $unit=>$headcount) {
            $index=count($units)+2;
            $i=$index<=10?$index:$index+6;
            $units[$index]=['A'=>$unit];
            $group=$unitGroups[$unit]??['amount'=>0,'count'=>0,'missing'=>0];
            $perUnit[$i]=[
                'A'=>$unit,'B'=>(int)$headcount,
                'C'=>$value($group['amount'],"SUMIF('Input Pemakaian'!G2:G{$usEnd},A{$i},'Input Pemakaian'!K2:K{$usEnd})"),
                'D'=>$value($group['count'],"COUNTIF('Input Pemakaian'!G2:G{$usEnd},A{$i})"),
                'E'=>$value($group['count']?$group['amount']/$group['count']:null,"IF(D{$i}>0,C{$i}/D{$i},\"\")"),
                'F'=>$value($headcount?$group['amount']/$headcount:null,"IF(B{$i}>0,C{$i}/B{$i},\"\")"),
                'G'=>$value($group['missing'],"COUNTIFS('Input Pemakaian'!G2:G{$usEnd},A{$i},'Input Pemakaian'!O2:O{$usEnd},\"Isi harga\")"),
            ];
            if ($i>=17) $perUnit[$i]+=['I'=>$unit,'J'=>(int)$headcount];
        }
        $lastUnit=max(17,count($units)+7);
        $headcount=array_sum($data['headcounts']);
        $consumed=array_sum(array_column($usageGroups,'amount'));
        $transactions=count($usage);
        $missingUsage=array_sum(array_column($usageGroups,'missing'));
        $perUnit[11]=[
            'A'=>'TOTAL / RATA-RATA','B'=>$value($headcount,"SUM(B2:B10,B17:B{$lastUnit})"),
            'C'=>$value($consumed,"SUM(C2:C10,C17:C{$lastUnit})"),
            'D'=>$value($transactions,"SUM(D2:D10,D17:D{$lastUnit})"),
            'E'=>$value($transactions?$consumed/$transactions:null,'IF(D11>0,C11/D11,"")'),
            'F'=>$value($headcount?$consumed/$headcount:null,'IF(B11>0,C11/B11,"")'),
            'G'=>$value($missingUsage,"SUM(G2:G10,G17:G{$lastUnit})"),
        ];
        $top=null;
        foreach ($perUnit as $i=>$row) {
            if ($i!==11 && $row['C'][0]>0 && ($top===null || $row['C'][0]>$top['C'][0])) $top=$row;
        }
        if ($top!==null) $perUnit[13]['B']=$top['A'];

        $lastStockRow=null;
        $lastStockValue=null;
        for ($offset=0;$offset<12;$offset++) {
            $i=$offset+2;
            $month=$data['yearStart']->addMonths($offset)->toDateString();
            $approved=$data['budgets']->get($month);
            $plan=$approved ? (int)$approved->amount : null;
            if ($approved) $budget[$i]=['A'=>$this->date($month),'B'=>$value($year,"YEAR(A{$i})"),'C'=>$plan,'D'=>$approved->note];
            $totalUsed=$usageGroups[$month]['amount']??0;
            $paid=$purchaseGroups[$month]['amount']??0;
            $stockValue=$stockGroups[$month]['amount']??null;
            if ($stockValue!==null) { $lastStockRow=$i; $lastStockValue=$stockValue; }
            $monthly[$i]=[
                'A'=>$this->date($month),'B'=>$value($plan,"IF(COUNTIF(Anggaran!A2:A1001,A{$i}),SUMIF(Anggaran!A2:A1001,A{$i},Anggaran!C2:C1001),\"\")"),
                'C'=>$value($paid,"SUMIF('Input Pembelian'!G2:G{$puEnd},A{$i},'Input Pembelian'!I2:I{$puEnd})"),
                'D'=>$value($totalUsed,"SUMIF('Input Pemakaian'!C2:C{$usEnd},A{$i},'Input Pemakaian'!K2:K{$usEnd})"),
                'E'=>$value($plan===null?null:$plan-$paid,"IF(ISNUMBER(B{$i}),B{$i}-C{$i},\"\")"),
                'F'=>$value($plan>0?$paid/$plan:null,"IF(B{$i}>0,C{$i}/B{$i},\"\")"),
                'G'=>$value($stockValue,"IF(COUNTIF('Stok Bulanan'!A2:A{$stEnd},A{$i}),SUMIF('Stok Bulanan'!A2:A{$stEnd},A{$i},'Stok Bulanan'!K2:K{$stEnd}),\"\")"),
                'H'=>$value($usageGroups[$month]['count']??0,"COUNTIF('Input Pemakaian'!C2:C{$usEnd},A{$i})"),
                'I'=>$value($usageGroups[$month]['missing']??0,"COUNTIFS('Input Pemakaian'!C2:C{$usEnd},A{$i},'Input Pemakaian'!O2:O{$usEnd},\"Isi harga\")"),
                'J'=>$value($purchaseGroups[$month]['missing']??0,"COUNTIFS('Input Pembelian'!G2:G{$puEnd},A{$i},'Input Pembelian'!J2:J{$puEnd},\"Isi harga\")"),
                'K'=>$value(0,"SUMIF('Input Pemakaian'!C2:C{$usEnd},A{$i},'Input Pemakaian'!Q2:Q{$usEnd})"),
            ];
        }
        $monthly[2]['L']=$year;
        $plan=$data['budgets']->sum('amount');
        $paid=array_sum(array_column($purchaseGroups,'amount'));
        $monthly[14]=[
            'A'=>'TOTAL / RATA-RATA','B'=>$value($data['budgets']->isEmpty()?null:$plan,'IF(COUNT(B2:B13),SUM(B2:B13),"")'),
            'C'=>$value($paid,'SUM(C2:C13)'),'D'=>$value($consumed,'SUM(D2:D13)'),
            'E'=>$value($data['budgets']->isEmpty()?null:$plan-$paid,'IF(ISNUMBER(B14),B14-C14,"")'),
            'F'=>$value($plan>0?$paid/$plan:null,'IF(B14>0,C14/B14,"")'),
            'G'=>$lastStockRow===null?null:$value($lastStockValue,"IF(ISNUMBER(G{$lastStockRow}),G{$lastStockRow},\"\")"),
            'H'=>$value($transactions,'SUM(H2:H13)'),'I'=>$value($missingUsage,'SUM(I2:I13)'),
            'J'=>$value(array_sum(array_column($purchaseGroups,'missing')),'SUM(J2:J13)'),'K'=>$value(0,'SUM(K2:K13)'),
        ];
        $monthly[16]=['B'=>$value($year,'L2'),'C'=>'Pilih tahun saat mengunduh rekap.'];

        return [1=>$guide,2=>$master,3=>$units,4=>$budget,5=>$usage,6=>$purchase,7=>$stock,8=>$perUnit,9=>$monthly];
    }

    private function tally(array &$groups,string $key,$amount): void
    {
        $groups[$key]??=['amount'=>0,'count'=>0,'missing'=>0];
        $groups[$key]['amount']+=$amount??0;
        $groups[$key]['count']++;
        $groups[$key]['missing']+=(int)($amount===null);
    }

    private function guide(int $year,string $cutoff): array
    {
        $guide=[2=>['A'=>"Rekap dari Monitoring Petugas BPR Kotabaru · Tahun {$year} · Data sampai {$cutoff} WITA"]];
        $notes=[
            'Master ATK menampilkan katalog aplikasi. Lengkapi kategori dan harga acuan melalui dashboard ATK.',
            'Input Pemakaian memuat satu baris per barang yang keluar saat pengajuan disetujui.',
            'Pengajuan menunggu atau ditolak belum mengubah stok dan tidak masuk pemakaian.',
            'Isi anggaran bulanan di dashboard. Bulan tanpa anggaran ditampilkan kosong.',
            'Input Pembelian berasal dari stok masuk. Stok awal dimasukkan ke saldo awal, bukan nilai pembelian.',
            'Rekap memakai tahun yang dipilih saat mengunduh. Waktu transaksi ditampilkan dalam WITA.',
            'Jumlah pegawai berasal dari akun aktif yang memiliki penugasan tim pada tanggal akhir rekap.',
            'Harga pemakaian memakai harga acuan saat disetujui. Harga pembelian memakai harga yang dicatat saat penerimaan.',
            'Baris tanpa harga tetap dihitung sebagai kuantitas dan ditandai pada kolom pemeriksaan.',
            'Unit transaksi lama diisi apabila penugasan pada tanggal pengajuan dapat ditentukan secara unik.',
            'Angka stok bulanan dihitung dari saldo awal, pembelian, dan pemakaian dalam aplikasi.',
            'Cocokkan stok dengan hasil hitung fisik dan periksa nilai yang belum memiliki harga.',
        ];
        foreach ($notes as $index=>$note) $guide[$index+4]=['A'=>($index+1).'.','B'=>$note];
        return $guide;
    }

    private function writeSheet(string $xml,array $updates,int $sheet,?int $filterEnd): string
    {
        $doc=new DOMDocument();
        if (!$doc->loadXML($xml,LIBXML_NONET)) throw new RuntimeException('Templat lembar ATK tidak valid.');
        if ($filterEnd!==null) $doc->getElementsByTagNameNS(self::NS,'autoFilter')->item(0)?->setAttribute('ref','$A$1:$K$'.$filterEnd);
        $grid=$doc->getElementsByTagNameNS(self::NS,'sheetData')->item(0);
        $rows=[];
        foreach ($grid->childNodes as $child) if ($child instanceof DOMElement) $rows[(int)$child->getAttribute('r')]=$child;
        $max=$rows ? max(array_keys($rows)) : 0;
        $style=$rows[$sheet===8?17:2]??null;
        $columnStyles=[];
        if ($style) foreach ($style->childNodes as $cell) if ($cell instanceof DOMElement) {
            $columnStyles[rtrim($cell->getAttribute('r'),'0123456789')]=$cell->getAttribute('s');
        }
        ksort($updates);
        foreach ($updates as $index=>$values) {
            $row=$rows[$index]??$doc->createElementNS(self::NS,'row');
            if (!isset($rows[$index])) {
                $row->setAttribute('r',(string)$index);
                $next=null;
                if ($index<$max) for ($j=$index+1;$j<=$max;$j++) if (isset($rows[$j])) { $next=$rows[$j]; break; }
                $grid->insertBefore($row,$next);
                $rows[$index]=$row;
            }
            $cells=[];
            foreach ($row->childNodes as $cell) if ($cell instanceof DOMElement) $cells[rtrim($cell->getAttribute('r'),'0123456789')]=$cell;
            foreach ($values as $column=>$value) {
                if ($value===null) continue;
                $cell=$cells[$column]??$doc->createElementNS(self::NS,'c');
                if (!isset($cells[$column])) {
                    $cell->setAttribute('r',$column.$index);
                    if (!empty($columnStyles[$column])) $cell->setAttribute('s',$columnStyles[$column]);
                    $row->appendChild($cell);
                    $cells[$column]=$cell;
                }
                $this->setCell($doc,$cell,$value);
            }
            uksort($cells,fn($a,$b)=>strlen($a)<=>strlen($b)?:strcmp($a,$b));
            foreach ($cells as $cell) $row->appendChild($cell);
        }
        return $doc->saveXML();
    }

    private function writeWorkbook(string $xml,array $filterEnds): string
    {
        $doc=new DOMDocument();
        if (!$doc->loadXML($xml,LIBXML_NONET)) throw new RuntimeException('Templat workbook ATK tidak valid.');
        foreach ($doc->getElementsByTagNameNS(self::NS,'definedName') as $name) {
            $sheet=(int)$name->getAttribute('localSheetId')+1;
            if ($name->getAttribute('name')!=='_xlnm._FilterDatabase' || !isset($filterEnds[$sheet])) continue;
            $worksheet=explode('!',$name->textContent,2)[0];
            $name->textContent=$worksheet.'!$A$1:$K$'.$filterEnds[$sheet];
        }
        return $doc->saveXML();
    }

    private function setCell(DOMDocument $doc,DOMElement $cell,$value): void
    {
        while ($cell->firstChild) $cell->removeChild($cell->firstChild);
        $cell->removeAttribute('t');
        if (is_array($value)) {
            [$cached,$formula]=$value;
            $this->textNode($doc,$cell,'f',$formula);
            if ($cached===null || is_string($cached)) $cell->setAttribute('t','str');
            $this->textNode($doc,$cell,'v',$cached??'');
        } elseif (is_int($value)||is_float($value)) {
            $this->textNode($doc,$cell,'v',$value);
        } else {
            $cell->setAttribute('t','inlineStr');
            $node=$doc->createElementNS(self::NS,'is');
            $cell->appendChild($node);
            $this->textNode($doc,$node,'t',$value)->setAttributeNS('http://www.w3.org/XML/1998/namespace','xml:space','preserve');
        }
    }

    private function textNode(DOMDocument $doc,DOMElement $node,string $name,$value): DOMElement
    {
        $new=$doc->createElementNS(self::NS,$name);
        $new->appendChild($doc->createTextNode(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',(string)$value)));
        $node->appendChild($new);
        return $new;
    }
}
