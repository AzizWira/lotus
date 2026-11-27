<?php
namespace App\Services;
use App\Models\Batch;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Fill;
class BatchRecapService {
 public function generate():string {
  $book=new Spreadsheet();$book->removeSheetByIndex(0);$used=[];
  foreach(Batch::with(['country','warehouse','orders.customer.customerProfile','orders.items','orders.invoices'=>fn($q)=>$q->where('status','!=','cancelled')])->orderBy('id')->get() as $b){
   $name=mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u','-',$b->code),0,24).'-'.$b->id;
   $s=$book->createSheet();$s->setTitle($name);$s->mergeCells('A1:L1');$s->setCellValue('A1','ENCOER.ID • '.$b->name);$s->mergeCells('A2:L2');$s->setCellValue('A2',$b->country?->name.' | '.$b->warehouse?->name.' | '.OrderStatusService::label($b->status));
   $s->fromArray(['Batch','DN Line / Customer','Items','Harga IDR','Paid','Paid To / Tagihan','Details','Keterangan','Qty','Sisa IDR','Tracking','Status'],null,'A4');$row=5;
   foreach($b->orders as $o){$paid=(int)$o->invoices->sum('paid_amount');$total=(int)$o->invoices->sum(fn($i)=>$i->amount+$i->penalty_amount);$items=$o->items; $values=[$b->code,$o->customer?->name,$items->pluck('item_name')->join(', '),$total,$paid,$o->invoices->pluck('invoice_number')->join(', '),$items->pluck('details')->filter()->join('; '),$o->notes,$items->sum('qty'),max(0,$total-$paid),$b->tracking_number,OrderStatusService::label($o->status)];foreach($values as $i=>$v){$s->setCellValueExplicit([$i+1,$row],$v??'',is_int($v)?DataType::TYPE_NUMERIC:DataType::TYPE_STRING);} $row++;}
   if($row===5){$s->setCellValue('B5','Belum ada pesanan dalam batch ini');$row=6;}
   $s->setCellValue('C'.$row,'TOTAL');foreach(['D','E','I','J'] as $col)$s->setCellValue($col.$row,'=SUM('.$col.'5:'.$col.($row-1).')');
   $s->getStyle('A1:L1')->getFont()->setSize(18)->setBold(true)->getColor()->setARGB('FF624333');$s->getStyle('A4:L4')->getFont()->setBold(true);$s->getStyle('A4:L4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE5D4F0');$s->getStyle('A'.$row.':L'.$row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFEAC5');
   foreach(range('A','L') as $col)$s->getColumnDimension($col)->setWidth(in_array($col,['C','F','G','H'])?36:22);
   $s->getStyle('D5:E'.$row)->getNumberFormat()->setFormatCode('#,##0');$s->getStyle('J5:J'.$row)->getNumberFormat()->setFormatCode('#,##0');$s->getStyle('A4:L'.$row)->getAlignment()->setWrapText(true);$s->freezePane('C5');$s->setAutoFilter('A4:L'.($row-1));$s->getRowDimension(1)->setRowHeight(32);$s->getRowDimension(4)->setRowHeight(30);
  }
  if(!$book->getSheetCount()){$book->createSheet()->setTitle('Belum ada batch')->setCellValue('A1','Buat batch pertama dari dashboard Owner.');}
  $dir=storage_path('app/private/recaps');if(!is_dir($dir))mkdir($dir,0755,true);$path=$dir.'/status-barang.xlsx';$tmp=$dir.'/'.bin2hex(random_bytes(8)).'.xlsx';(new Xlsx($book))->save($tmp);rename($tmp,$path);return $path;
 }
}
