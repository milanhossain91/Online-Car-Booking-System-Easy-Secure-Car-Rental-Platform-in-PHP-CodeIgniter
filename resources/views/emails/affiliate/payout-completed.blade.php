<x-mail::message>
# Payout Completed

Hi {{ $user->first_name }},

Great news! Your payout request has been processed successfully.

**Payout Details:**

- **Payout Number:** {{ $payout->payout_number }}
- **Amount:** ${{ number_format($payout->net_amount, 2) }}
- **Method:** {{ ucfirst(str_replace('_', ' ', $payout->payout_method)) }}
- **Completed:** {{ $payout->completed_at->format('M d, Y') }}

@if($payout->transaction_reference)
**Transaction Reference:** {{ $payout->transaction_reference }}
@endif

The funds should appear in your account according to your payment method's standard processing time.

Thanks for being a valued affiliate partner!

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
