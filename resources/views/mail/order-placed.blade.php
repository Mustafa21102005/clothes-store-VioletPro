{{-- blade-formatter-disable --}}
<x-mail::message>
# Thank you for your order, {{ $customerName }}!

We are thrilled to let you know that we have received your order **#{{ $order->id }}** and our team is getting it ready for you. You will receive another email as soon as your items are packed and on their way.

### Order Summary — #{{ $order->id }}

<x-mail::table>
| Item | Qty | Price |
| :--- | :---: | ---: |
@foreach ($order->items as $item)
| {{ $item->product_name }} ({{ $item->color_name }}, {{ $item->size }}) | {{ $item->quantity }} | ${{ number_format((float) $item->line_total, 2) }} |
@endforeach
</x-mail::table>

**Subtotal:** ${{ number_format((float) $order->subtotal, 2) }}<br>
**Shipping:** {{ (float) $order->shipping_total > 0 ? '$' . number_format((float) $order->shipping_total, 2) : 'Free' }}<br>
@if ((float) $order->discount_total > 0)
**Discount{{ $order->coupon_code ? ' (' . $order->coupon_code . ')' : '' }}:** -${{ number_format((float) $order->discount_total, 2) }}<br>
@endif
**Total Paid: ${{ number_format((float) $order->total, 2) }}**

<x-mail::panel>
**Shipping Address**<br>
{{ $order->shipping_name }}<br>
{{ $order->shipping_line }}{{ $order->shipping_district ? ', ' . $order->shipping_district : '' }}<br>
{{ $order->shipping_city }} {{ $order->shipping_postal_code }}<br>
Phone: {{ $order->shipping_phone }}
</x-mail::panel>

**Payment Method:** {{ $order->payment_method === \App\Enums\PaymentMethod::Cod ? 'Cash on Delivery — please have the exact amount ready when your package arrives.' : $order->payment_method->label() . ' (Paid)' }}

<x-mail::button :url="$orderUrl">
Track Order #{{ $order->id }}
</x-mail::button>

---

**Need help with your order?**<br>
If you have any questions about order **#{{ $order->id }}** or need to make a change before it ships, reply directly to this email or contact our support team at [{{ $supportEmail }}](mailto:{{ $supportEmail }}).

Warm regards,<br>
**The {{ config('app.name') }} Team**
</x-mail::message>
