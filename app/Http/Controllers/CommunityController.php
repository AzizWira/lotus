<?php
namespace App\Http\Controllers;
use App\Models\{AdminContact,Testimonial,Order};
use App\Services\ImageStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\Rule;
class CommunityController extends Controller {
 public function team(){return view('community.team',['contacts'=>AdminContact::where('active',true)->orderBy('name')->get()]);}
 public function testimonials(){return view('community.testimonials',['testimonials'=>Testimonial::with('user')->where('approved',true)->latest()->paginate(12),'completed'=>auth()->check()?Order::where('customer_id',auth()->id())->where('status','completed')->whereDoesntHave('testimonial')->get():collect(),'myReviews'=>auth()->check()?Testimonial::with('order')->where('user_id',auth()->id())->latest()->get():collect()]);}
 public function submit(Request $request, ImageStorageService $images)
 {
     $data = $request->validate([
         'order_id' => ['required', Rule::exists('orders', 'id')->where(fn($q) => $q->where('customer_id', $request->user()->id)->where('status', 'completed')->whereNull('deleted_at'))],
         'body' => 'required|string|min:15|max:1500',
         'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
     ]);
     abort_if(Testimonial::where('order_id', $data['order_id'])->where('user_id', $request->user()->id)->exists(), 422, 'Pesanan ini sudah memiliki testimoni.');
     $review = Testimonial::withTrashed()->firstOrNew(['user_id' => $request->user()->id, 'order_id' => $data['order_id']]);
     $oldPhoto = $review->photo_path;
     $photo = $request->hasFile('photo') ? $images->storeWebp($request->file('photo'), 'testimonials', 'photo') : null;
     $this->saveReview($review, $data['body'], $photo, $oldPhoto);
     return back()->with('success', 'Terima kasih! Testimoni menunggu persetujuan Owner.');
 }
 public function updateReview(Request $request, Testimonial $testimonial, ImageStorageService $images)
 {
     abort_unless($testimonial->user_id === $request->user()->id, 403);
     $data = $request->validate(['body' => 'required|string|min:15|max:1500', 'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096', 'remove_photo' => 'nullable|boolean']);
     $oldPhoto = $testimonial->photo_path;
     $photo = $request->hasFile('photo') ? $images->storeWebp($request->file('photo'), 'testimonials', 'photo') : ($request->boolean('remove_photo') ? null : $oldPhoto);
     $this->saveReview($testimonial, $data['body'], $photo, $oldPhoto);
     return back()->with('success', 'Testimoni diperbarui dan menunggu persetujuan ulang Owner.');
 }
 private function saveReview(Testimonial $review, string $body, ?string $photo, ?string $oldPhoto): void
 {
     try {
         $review->fill(['body' => $body, 'photo_path' => $photo, 'approved' => false, 'deleted_at' => null])->save();
     } catch (\Throwable $exception) {
         if ($photo && $photo !== $oldPhoto) Storage::disk('public')->delete($photo);
         throw $exception;
     }

     if ($oldPhoto && $oldPhoto !== $photo) Storage::disk('public')->delete($oldPhoto);
 }
 public function destroyOwnReview(Request $request, Testimonial $testimonial)
 {
     abort_unless($testimonial->user_id === $request->user()->id, 403);
     $testimonial->delete();
     return back()->with('success', 'Testimonimu dihapus dari halaman publik.');
 }
 public function manage(Request $request){$data=$request->validate(['q'=>'nullable|string|max:100','archived'=>'nullable|boolean']);$query=trim($data['q']??'');$archived=$request->boolean('archived');return view('owner.community',['contacts'=>AdminContact::when($archived,fn($q)=>$q->withTrashed())->when($query!=='',fn($q)=>$q->where(fn($q)=>$q->where('name','like','%'.$query.'%')->orWhere('specialty','like','%'.$query.'%')))->orderBy('name')->paginate(10,['*'],'contacts_page')->withQueryString(),'reviews'=>Testimonial::with('user')->when($archived,fn($q)=>$q->withTrashed())->latest()->paginate(10,['*'],'reviews_page')->withQueryString(),'staff'=>\App\Models\User::where('admin_enabled',true)->get(),'archived'=>$archived]);}
 public function contact(Request $r,?AdminContact $contact=null){$d=$r->validate(['name'=>'required|string|max:100','specialty'=>'required|string|max:100','bio'=>'nullable|string|max:500','contact_url'=>'nullable|url:http,https|max:500','active'=>'nullable|boolean']);$d['active']=$r->boolean('active');$contact?->exists?$contact->update($d):AdminContact::create($d);return back()->with('success','Kontak admin disimpan.');}
 public function destroyContact(AdminContact $contact){$contact->delete();return back()->with('success','Kontak dihapus. Buka Tampilkan arsip untuk memulihkannya.');}
 public function restoreContact(AdminContact $contact){abort_unless($contact->trashed(),404);$contact->restore();return back()->with('success','Kontak dipulihkan.');}
 public function destroyReview(Testimonial $testimonial){$testimonial->delete();return back()->with('success','Testimoni dihapus. Buka Tampilkan arsip untuk memulihkannya.');}
 public function purgeReview(Testimonial $testimonial)
 {
     DB::transaction(function () use ($testimonial) {
         $archived = Testimonial::onlyTrashed()->lockForUpdate()->findOrFail($testimonial->id);
         $path = $archived->photo_path;
         $archived->forceDelete();
         if ($path) DB::afterCommit(fn () => Storage::disk('public')->delete($path));
     });

     return back()->with('success', 'Testimoni dihapus permanen.');
 }
 public function restoreReview(Testimonial $testimonial){abort_unless($testimonial->trashed(),404);$testimonial->approved=false;$testimonial->restore();return back()->with('success','Testimoni dipulihkan sebagai menunggu review. Setujui untuk mempublikasikannya kembali.');}
 public function moderate(Request $r,Testimonial $testimonial){$d=$r->validate(['approved'=>'required|boolean']);$testimonial->update($d);return back()->with('success','Publikasi testimoni diperbarui.');}
 public function permissions(Request $r,\App\Models\User $staff){abort_unless($staff->admin_enabled&&!$staff->isOwner(),404);$d=$r->validate(['permissions'=>'nullable|array','permissions.*'=>['string',Rule::in(['batches','tracking'])]]);$staff->update(['staff_permissions'=>$d['permissions']??[]]);return back()->with('success','Hak akses staff disimpan.');}
}
