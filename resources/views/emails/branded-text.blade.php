ENCOER.ID — {!! $category !!}
{!! $headline !!}

Halo {!! $recipientName !!},

@foreach($lines as $line)
{!! $line !!}

@endforeach
@foreach($details as $label=>$value)
{!! $label !!}: {!! $value !!}
@endforeach

@if($actionText && $actionUrl)
{!! $actionText !!}: {!! $actionUrl !!}
@endif

@if($footnote)
{!! $footnote !!}
@endif

Dari wishlist, jadi milikmu.
Tim ENCOER.ID

Email otomatis dari ENCOER.ID.
Bantuan: {!! url('/team') !!}
Jangan bagikan kata sandi atau tautan keamanan akunmu.
