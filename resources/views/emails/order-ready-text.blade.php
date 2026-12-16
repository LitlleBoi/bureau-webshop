{!! $topText !!}

Bestelling-ID: {!! $claims->first()->orderId() !!}

Je bestelling:
@foreach($claims as $c)
- {!! $c->product_name !!} ({!! $c->color !!}@if($c->size), maat {!! $c->size !!}@endif)
@endforeach

Ophaallocatie: {!! $location !!}
@if($hours)
Openingstijden: {!! $hours !!}
@endif
@if($note)

{!! $note !!}
@endif

{!! $bottomText !!}
