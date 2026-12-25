<?php
namespace App\Http\Controllers;
use App\Models\PushSubscription;
use Illuminate\Http\Request;
class NotificationController extends Controller {
 public function index(Request $r){return view('community.notifications',['notifications'=>$r->user()->notifications()->latest()->paginate(20),'pushKey'=>config('webpush.private_key') ? config('webpush.public_key') : null]);}
 public function read(Request $r){$r->user()->unreadNotifications->markAsRead();return back()->with('success','Semua notifikasi ditandai dibaca.');}
 public function testPush(Request $request)
 {
     if (!config('webpush.public_key') || !config('webpush.private_key')) {
         return response()->json(['message'=>'Notifikasi belum dikonfigurasi oleh pengelola.'],422);
     }
     if (!PushSubscription::where('user_id',$request->user()->id)->exists()) {
         return response()->json(['message'=>'Aktifkan notifikasi pada perangkatmu terlebih dahulu.'],422);
     }
     \App\Jobs\SendWebPush::dispatch($request->user()->id,[
         'title'=>'Kabar dari Jajanan Lotus',
         'message'=>'Notifikasi percobaan untuk akunmu. Jika pesan ini muncul, perangkatmu sudah menerima push dari Jajanan Lotus.',
     ]);
     return response()->json(['message'=>'Notifikasi percobaan masuk antrean pengiriman ke perangkat akunmu. Periksa pusat notifikasi HP; pastikan queue worker berjalan.']);
 }
 public function subscriptionStatus(Request $request)
 {
     $data = $request->validate(['endpoint' => 'required|url:https|max:2000']);
     $active = PushSubscription::where('user_id', $request->user()->id)
         ->where('endpoint_hash', hash('sha256', $data['endpoint']))->exists();
     return response()->json(['active' => $active]);
 }
 public function subscribe(Request $r){$d=$r->validate(['endpoint'=>'required|url:https|max:2000','keys.p256dh'=>'required|string|max:200','keys.auth'=>'required|string|max:200']);$host=parse_url($d['endpoint'],PHP_URL_HOST);abort_unless($host&&($host==='fcm.googleapis.com'||$host==='updates.push.services.mozilla.com'||str_ends_with($host,'.push.apple.com')||str_ends_with($host,'.notify.windows.com')),422,'Penyedia push belum didukung.');PushSubscription::updateOrCreate(['endpoint_hash'=>hash('sha256',$d['endpoint'])],['user_id'=>$r->user()->id,'subscription'=>$d]);return response()->json(['ok'=>true]);}
 public function unsubscribe(Request $r){$d=$r->validate(['endpoint'=>'required|string|max:2000']);PushSubscription::where('user_id',$r->user()->id)->where('endpoint_hash',hash('sha256',$d['endpoint']))->delete();return response()->json(['ok'=>true]);}
}
