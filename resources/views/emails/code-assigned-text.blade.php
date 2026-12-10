{!! $topText !!}

@foreach($codes as $code)
{{ $code }}
@endforeach
@if($shopUrl)

Naar de webshop: {!! $shopUrl !!}
@endif

{!! $bottomText !!}
