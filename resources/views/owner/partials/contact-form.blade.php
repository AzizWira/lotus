@php
    $formKey = (string) ($contact->id ?? 'new');
    $submitted = (string) old('_contact_form') === $formKey;
    $value = fn($field,$fallback='') => $submitted ? old($field,$fallback) : ($contact->$field ?? $fallback);
@endphp
<form class="form-stack" method="post" action="{{ route('owner.contacts',$contact->exists ? $contact : null) }}">
    @csrf<input type="hidden" name="_contact_form" value="{{ $formKey }}">
    <label>Nama<input class="input" name="name" value="{{ $value('name') }}" required maxlength="100"></label>
    <label>Spesialisasi<input class="input" name="specialty" value="{{ $value('specialty') }}" required maxlength="100"></label>
    <label>Perkenalan<textarea class="input" name="bio" maxlength="500">{{ $value('bio') }}</textarea></label>
    <label>Tautan kontak<input class="input" name="contact_url" type="url" value="{{ $value('contact_url') }}" placeholder="https://wa.me/62..."></label>
    <label><input type="checkbox" name="active" value="1" @checked($submitted ? old('active',false) : ($contact->exists ? $contact->active : true))> Tampilkan publik</label>
    <button type="submit" class="btn {{ $contact->exists ? 'btn-soft' : 'btn-primary' }}">{{ $contact->exists ? 'Simpan kontak' : 'Tambah kontak' }}</button>
</form>
