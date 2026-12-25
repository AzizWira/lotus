<?php
namespace App\Jobs;
use App\Models\PushSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Minishlink\WebPush\{WebPush,Subscription};
class SendWebPush implements ShouldQueue {
 use Queueable;
 public int $tries=3;
 public function __construct(public int $userId,public array $data){}
 public function handle():void {
  if(!config('webpush.public_key')||!config('webpush.private_key'))return;
  $push=new WebPush(['VAPID'=>['subject'=>config('webpush.subject'),'publicKey'=>config('webpush.public_key'),'privateKey'=>config('webpush.private_key')]]);
  foreach(PushSubscription::where('user_id',$this->userId)->get() as $s){$push->queueNotification(Subscription::create($s->subscription),json_encode(['title'=>$this->data['title']??'Kabar baru dari Jajanan Lotus','body'=>$this->data['message']??$this->data['label']??'Ada pembaruan pesanan atau pembayaran. Buka aplikasi untuk melihat detailnya.','url'=>isset($this->data['invoice_id']) ? route('customer.invoices.show', $this->data['invoice_id'], false) : '/notifications','tag'=>'encoer-'.(isset($this->data['invoice_id']) ? 'invoice-'.$this->data['invoice_id'].'-'.($this->data['reminder_key']??'update') : ($this->data['order_id']??'update'))]));}
  foreach($push->flush() as $report){if($report->isSubscriptionExpired()){PushSubscription::where('endpoint_hash',hash('sha256',$report->getEndpoint()))->delete();}elseif(!$report->isSuccess()){throw new \RuntimeException('Pengiriman web push gagal; akan dicoba kembali.');}}
 }
}
