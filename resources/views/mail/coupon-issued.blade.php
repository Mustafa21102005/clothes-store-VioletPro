{{-- blade-formatter-disable --}}
<x-mail::message>
# Hi {{ $name }},

{{ $intro }}

<x-mail::panel>
**Your Promo Code:** `{{ $coupon->code }}`<br>
**Offer:** {{ $coupon->percent }}% off your next order
</x-mail::panel>

### Coupon Details & Terms
@if ($coupon->max_discount)
- **Maximum Discount:** Up to ${{ number_format((float) $coupon->max_discount, 2) }} off
@endif
@if ((float) $coupon->min_subtotal > 0)
- **Minimum Order Value:** ${{ number_format((float) $coupon->min_subtotal, 2) }}
@endif
@if ($coupon->expires_at)
- **Expiration Date:** Valid through {{ $coupon->expires_at->format('F j, Y') }}
@endif
- **How to Redeem:** Simply enter **{{ $coupon->code }}** in the promo code box at checkout.

@if ($featuredProducts->isNotEmpty())
### Fresh Picks to Use Your Code On

<x-mail::table>
| Product | Category | Price |
| :--- | :--- | ---: |
@foreach ($featuredProducts as $product)
| {{ $product->name }} | {{ $product->category?->name ?? 'Collection' }} | ${{ number_format((float) $product->base_price, 2) }} |
@endforeach
</x-mail::table>
@endif

<x-mail::button :url="route('products.index')">
Browse the Collection
</x-mail::button>

---

**Need assistance applying your code?**<br>
If you have any questions about your reward or need help finding the right item, contact us anytime at [{{ $supportEmail }}](mailto:{{ $supportEmail }}).

Warm regards,<br>
**The {{ config('app.name') }} Team**
</x-mail::message>
