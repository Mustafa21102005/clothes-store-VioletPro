{{-- blade-formatter-disable --}}
<x-mail::message>
# Hi {{ $name }},

We noticed you left a few great pieces in your shopping bag. Whether you got distracted or were still deciding, we've saved your selections so you can pick up right where you left off.

### Your Saved Items

<x-mail::table>
| Item | Qty | Price |
| :--- | :---: | ---: |
@foreach ($lines as $line)
| {{ $line['name'] }} ({{ $line['color'] }}, {{ $line['size'] }}) | {{ $line['quantity'] }} | ${{ number_format($line['line_total'], 2) }} |
@endforeach
</x-mail::table>

**Estimated Subtotal: ${{ number_format($subtotal, 2) }}**

Because our pieces are produced in limited quantities, we can't guarantee availability for long—complete your order whenever you're ready to make them yours.

<x-mail::button :url="$cartUrl">
Return to My Cart
</x-mail::button>

---

**Have a question about sizing, fabric, or shipping?**<br>
We're always happy to help! Reach out to our team at [{{ $supportEmail }}](mailto:{{ $supportEmail }}) before you check out.

Warm regards,<br>
**The {{ config('app.name') }} Team**

<x-slot:subcopy>
Prefer not to receive cart reminders? You can [unsubscribe here]({{ $unsubscribeUrl }}) at any time.
</x-slot:subcopy>
</x-mail::message>
