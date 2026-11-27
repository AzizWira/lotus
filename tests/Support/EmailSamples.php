<?php

namespace Tests\Support;

use App\Models\{Batch, Invoice, Order, OrderDeletionRequest, Payment, User};
use App\Notifications\{InvoiceCreatedNotification, InvoiceDeadlineNotification, OrderDeletedNotification, OrderDeletionApprovalRequestedNotification, OrderStatusChangedNotification, PasswordResetCompletedNotification, PaymentStatusNotification, PaymentSubmittedCustomerNotification, PaymentSubmittedNotification, ResetPasswordNotification, UnclaimedOwnerNotification, VerifyEmailNotification};

class EmailSamples
{
    public static function user(): User
    {
        return (new User)->forceFill(['id'=>901, 'name'=>'Naya', 'email'=>'preview@example.test']);
    }

    public static function notifications(): array
    {
        $batch=(new Batch)->forceFill(['id'=>902,'code'=>'KR-ENCOER-024']);
        $order=(new Order)->forceFill(['id'=>903,'order_number'=>'ORD-ENCOER-024','status'=>'arrived_indo','arrived_gbu_at'=>now()->subMonths(3)]);
        $order->setRelation('batch',$batch);
        $invoice=(new Invoice)->forceFill(['id'=>904,'invoice_number'=>'INV-ENCOER-024','amount'=>150000,'paid_amount'=>50000,'penalty_amount'=>0,'deadline_at'=>now()->addDays(3),'type'=>'dp','status'=>'partial']);
        $approved=(new Payment)->forceFill(['id'=>905,'payment_number'=>'PAY-ENCOER-024','amount'=>100000,'status'=>'approved']);
        $rejected=clone $approved;$rejected->status='rejected';$rejected->rejection_reason='Nominal transfer belum sesuai. Silakan periksa kembali bukti pembayaranmu.';
        $request=(new OrderDeletionRequest)->forceFill(['id'=>906,'reason'=>'Pesanan dibatalkan atas permintaan customer.','snapshot'=>['order_number'=>$order->order_number]]);

        return [
            'verifikasi-email'=>new VerifyEmailNotification,
            'reset-password'=>new ResetPasswordNotification('sample-preview-token'),
            'password-diubah'=>new PasswordResetCompletedNotification,
            'tagihan-baru'=>new InvoiceCreatedNotification($invoice),
            'pengingat-tagihan'=>new InvoiceDeadlineNotification($invoice),
            'bukti-diterima'=>new PaymentSubmittedCustomerNotification($approved),
            'verifikasi-owner'=>new PaymentSubmittedNotification($approved),
            'pembayaran-disetujui'=>new PaymentStatusNotification($approved),
            'pembayaran-ditolak'=>new PaymentStatusNotification($rejected),
            'perjalanan-barang'=>new OrderStatusChangedNotification($order,'otw_indo'),
            'barang-tiba'=>new OrderStatusChangedNotification($order,'arrived_indo'),
            'persetujuan-penghapusan'=>new OrderDeletionApprovalRequestedNotification($request),
            'order-dihapus'=>new OrderDeletedNotification(['order_number'=>$order->order_number],'Pesanan dibatalkan atas permintaan customer.'),
            'unclaimed-owner'=>new UnclaimedOwnerNotification($order),
        ];
    }
}
