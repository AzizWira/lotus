<?php

namespace App\Services;

use App\Models\Batch;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BatchRecapService
{
    public function generate(): string
    {
        $book = new Spreadsheet();
        $book->removeSheetByIndex(0);
        $seenInvoices = [];
        $batches = Batch::with(['country', 'warehouse', 'orders.customer.customerProfile', 'orders.items', 'orders.invoices', 'orders.groupedInvoices'])->orderBy('id')->get();
        foreach ($batches as $batch) {
            $sheet = $book->createSheet();
            $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', '-', $batch->code), 0, 24).'-'.$batch->id);
            $sheet->mergeCells('A1:Q1')->setCellValueExplicit('A1', 'Jajanan Lotus | '.$batch->name, DataType::TYPE_STRING);
            $sheet->mergeCells('A2:Q2')->setCellValueExplicit('A2', $batch->country?->name.' | '.$batch->warehouse?->name.' | '.OrderStatusService::label($batch->status), DataType::TYPE_STRING);
            $sheet->setCellValue('A3', 'Nominal tagihan gabungan dihitung sekali. Nomor tagihannya tetap terlihat pada setiap barang terkait.');
            $sheet->mergeCells('A3:Q3');
            $sheet->fromArray(['Batch','DN Line / Customer','Items','Harga IDR','Paid','Paid To / Tagihan','Details','Keterangan','Qty','Sisa IDR','Tracking','Status','Benefit + Batch','Batal/refund','Catatan refund','Kontak terbaru','Alamat terbaru'], null, 'A4');
            $row = 5;
            foreach ($batch->orders->sortBy('id') as $order) {
                $invoices = $order->invoices->merge($order->groupedInvoices)->where('status', '!=', 'cancelled');
                $counted = $invoices->reject(fn ($invoice) => isset($seenInvoices[$invoice->id]));
                foreach ($counted as $invoice) {
                    $seenInvoices[$invoice->id] = true;
                }
                $profile = $order->customer?->customerProfile;
                $items = $order->items;
                $values = [
                    $batch->code, $order->customer?->name, $items->pluck('item_name')->join(', '),
                    (int) $counted->sum(fn ($i) => $i->amount + $i->penalty_amount), (int) $counted->sum('paid_amount'),
                    $invoices->pluck('invoice_number')->join(', '), $items->pluck('details')->filter()->join('; '),
                    $order->notes, (int) $items->sum('qty'), (int) $counted->sum(fn ($i) => $i->outstanding()),
                    $batch->tracking_number,
                    $order->fulfillment_choice === 'hold' && !$order->shopee_checked_out_at && !in_array($order->status, ['cancelled', 'refund'], true)
                        ? 'Timbun' : OrderStatusService::label($order->status),
                    $items->pluck('benefit')->filter()->join('; '),
                    $items->filter(fn ($i) => $i->cancelled_qty || $i->refunded_qty)->map(fn ($i) => $i->item_name.': batal '.$i->cancelled_qty.', refund '.$i->refunded_qty)->join('; '),
                    $items->pluck('refund_note')->filter()->join("\n"),
                    collect([$profile?->whatsapp, $profile?->line_id, $profile?->x_account])->filter()->join(' | '),
                    $profile?->address,
                ];
                foreach ($values as $index => $value) {
                    $sheet->setCellValueExplicit([$index + 1, $row], $value ?? '', is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
                $row++;
            }
            if ($row === 5) {
                $sheet->setCellValue('B5', 'Belum ada pesanan dalam batch ini');
                $row++;
            }
            $sheet->setCellValue('C'.$row, 'TOTAL');
            foreach (['D','E','I','J'] as $col) {
                $sheet->setCellValue($col.$row, '=SUM('.$col.'5:'.$col.($row - 1).')');
            }
            $sheet->getStyle('A1:Q1')->getFont()->setSize(18)->setBold(true)->getColor()->setARGB('FF624333');
            $sheet->getStyle('A4:Q4')->getFont()->setBold(true);
            $sheet->getStyle('A4:Q4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE5D4F0');
            $sheet->getStyle('A'.$row.':Q'.$row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFEAC5');
            foreach (range('A', 'Q') as $column) {
                $sheet->getColumnDimension($column)->setWidth(in_array($column, ['C','F','G','H','M','N','O','P','Q'], true) ? 36 : 22);
            }
            $sheet->getStyle('D5:E'.$row)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('J5:J'.$row)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('A4:Q'.$row)->getAlignment()->setWrapText(true);
            $sheet->freezePane('C5')->setAutoFilter('A4:Q'.($row - 1));
            $sheet->getRowDimension(1)->setRowHeight(32);
            $sheet->getRowDimension(4)->setRowHeight(30);
        }
        if (!$book->getSheetCount()) {
            $book->createSheet()->setTitle('Belum ada batch')->setCellValue('A1', 'Buat batch pertama dari dashboard Owner.');
        }
        $dir = storage_path('app/private/recaps');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $path = $dir.'/status-barang.xlsx';
        $tmp = $dir.'/'.bin2hex(random_bytes(8)).'.xlsx';
        try {
            (new Xlsx($book))->save($tmp);
            if (!rename($tmp, $path)) {
                throw new \RuntimeException('Gagal menyimpan rekap batch.');
            }
        } finally {
            $book->disconnectWorksheets();
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
        return $path;
    }
}
