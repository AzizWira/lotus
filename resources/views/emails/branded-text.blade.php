Jajanan Lotus — {!! $category !!}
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
Tim Jajanan Lotus

Email otomatis dari Jajanan Lotus.
Bantuan: {!! url('/team') !!}
Jangan bagikan kata sandi atau tautan keamanan akunmu.
