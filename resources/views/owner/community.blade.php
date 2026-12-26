@extends('layouts.dashboard')
@section('title','Kontak, testimoni & akses — Jajanan Lotus')
@section('dashboard')
<div class="page-head"><div><div class="overline">COMMUNITY & TEAM</div><h1>Orang di balik happy mail.</h1><p class="muted">Kelola kontak publik, testimoni pembeli, dan hak akses operasional.</p></div></div>
<form class="filters" method="get" action="{{ route('owner.community') }}">
    <input class="input" name="q" value="{{ request('q') }}" placeholder="Cari nama atau spesialisasi kontak" aria-label="Cari kontak">
    <label><input type="checkbox" name="archived" value="1" @checked($archived)> Tampilkan arsip</label>
    <button type="submit" class="btn btn-soft">Terapkan</button>
    <a class="btn btn-neutral" href="{{ route('owner.community') }}">Reset</a>
</form>
<h2>Kontak admin</h2>
<p class="small muted">Hapus kontak untuk menghilangkannya dari daftar dan halaman publik. Kontak yang dihapus dapat dipulihkan melalui arsip.</p>
<div class="grid grid-2">
    @forelse($contacts as $contact)
        <article class="card form-stack" data-contact-card="{{ $contact->id }}">
            @if($contact->trashed())
                <h3>{{ $contact->name }}</h3><span class="badge">Dihapus</span>
                <p class="small muted">{{ $contact->specialty }} · Dihapus {{ $contact->deleted_at->translatedFormat('d M Y H:i') }}</p>
                <form method="post" action="{{ route('owner.contacts.restore',$contact) }}" data-confirm="Pulihkan kontak {{ $contact->name }}? Kontak aktif akan tampil kembali di halaman Tim admin.">
                    @csrf<button type="submit" class="btn btn-soft">Pulihkan kontak</button>
                </form>
            @else
                @include('owner.partials.contact-form',['contact'=>$contact])
                <form method="post" action="{{ route('owner.contacts.destroy',$contact) }}" data-confirm-title="Hapus kontak" data-confirm="Hapus kontak {{ $contact->name }}? Kontak akan hilang dari halaman Tim admin dan dapat dipulihkan melalui arsip.">
                    @csrf @method('delete')<button type="submit" class="btn btn-danger">Hapus kontak</button>
                </form>
            @endif
        </article>
    @empty
        <div class="card empty">Tidak ada kontak yang cocok.</div>
    @endforelse
    <article class="card form-stack"><h3>Tambah teman titip</h3>@include('owner.partials.contact-form',['contact'=>new \App\Models\AdminContact])</article>
</div>
{{ $contacts->links() }}
<h2 style="margin-top:35px">Hak akses staff</h2>
<div class="grid grid-2">
    @forelse($staff as $member)
        <form class="card form-stack" method="post" action="{{ route('owner.permissions',$member) }}">
            @csrf<strong>{{ $member->name }}</strong><span class="small muted">{{ $member->email }}</span>
            <label><input type="checkbox" name="permissions[]" value="batches" @checked($member->hasStaffPermission('batches'))> Melihat batch & memperbarui status batch</label>
            <label><input type="checkbox" name="permissions[]" value="tracking" @checked($member->hasStaffPermission('tracking'))> Mengelola tracking dan pengiriman</label>
            <p class="small muted">Keuangan, data customer, produk, dan pengaturan hanya dapat dikelola Owner.</p>
            <button type="submit" class="btn btn-soft">Simpan hak akses</button>
        </form>
    @empty
        <div class="card empty">Tambahkan akun staff dari menu Admin.</div>
    @endforelse
</div>
<h2 style="margin-top:35px">Moderasi testimoni</h2>
<div class="grid grid-2">
    @forelse($reviews as $review)
        <article class="card">
            @if($review->photo_path)<img class="testimony-photo" src="{{ asset('storage/'.$review->photo_path) }}" alt="Foto testimoni">@endif
            <strong>{{ $review->user->name }}</strong><p>{{ $review->body }}</p>
            <span class="badge">{{ $review->trashed() ? 'Dihapus' : ($review->approved ? 'Terpublikasi' : 'Menunggu review') }}</span>
            <div class="actions" style="margin-top:15px">
                @if($review->trashed())
                    <form method="post" action="{{ route('owner.testimonials.restore',$review) }}">@csrf<button type="submit" class="btn btn-soft">Pulihkan testimoni</button></form>
                    <form method="post" action="{{ route('owner.testimonials.purge', $review) }}" data-confirm="Hapus testimoni dan fotonya secara permanen? Keduanya tidak dapat dipulihkan.">
                        @csrf @method('delete')
                        <button type="submit" class="btn btn-danger">Hapus permanen</button>
                    </form>
                @else
                    <form method="post" action="{{ route('owner.testimonials',$review) }}">@csrf<input type="hidden" name="approved" value="{{ $review->approved ? 0 : 1 }}"><button type="submit" class="btn btn-soft">{{ $review->approved ? 'Tarik publikasi' : 'Setujui & publikasikan' }}</button></form>
                    <form method="post" action="{{ route('owner.testimonials.destroy',$review) }}" data-confirm-title="Hapus testimoni" data-confirm="Hapus testimoni ini? Testimoni akan hilang dari halaman publik dan dapat dipulihkan melalui arsip.">@csrf @method('delete')<button type="submit" class="btn btn-danger">Hapus testimoni</button></form>
                @endif
            </div>
        </article>
    @empty
        <div class="card empty">Belum ada testimoni yang perlu ditinjau.</div>
    @endforelse
</div>
{{ $reviews->links() }}
@endsection
