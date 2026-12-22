{{-- blade-formatter-disable --}}
<x-mail::message>
# Hi {{ $customerName }},

{!! $intro !!}

@if ($note)
<x-mail::panel>
**A note from our team:**<br>
{{ $note }}
</x-mail::panel>
@endif

### Items in Order #{{ $order->id }}

<x-mail::table>
| Item | Qty | Price |
| :--- | :---: | ---: |
@foreach ($order->items as $item)
| {{ $item->product_name }} ({{ $item->color_name }}, {{ $item->size }}) | {{ $item->quantity }} | ${{ number_format((float) $item->line_total, 2) }} |
@endforeach
</x-mail::table>

**Order Total:** ${{ number_format((float) $order->total, 2) }}

<x-mail::button :url="$orderUrl">
View Order #{{ $order->id }} Details
</x-mail::button>

---

**Questions about your delivery?**<br>
If there is anything we can assist you with regarding order **#{{ $order->id }}**, please reach out to us anytime at [{{ $supportEmail }}](mailto:{{ $supportEmail }}).

Warm regards,<br>
**The {{ config('app.name') }} Team**
</x-mail::message>
