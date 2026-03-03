<x-mail::message>
# New Conversion! 🎉

Hi {{ $user->first_name }},

You just earned a commission from a new referral!

**Conversion Details:**

- **Order Amount:** ${{ number_format($conversion->order_amount, 2) }}
- **Your Commission:** ${{ number_format($conversion->commission_amount, 2) }}
- **Status:** {{ ucfirst($conversion->status) }}

@if($conversion->status === 'pending')
This conversion is pending review and will be credited to your account once approved.
@else
This commission has been added to your available balance.
@endif

<x-mail::button :url="$dashboardUrl">
View Your Dashboard
</x-mail::button>

Keep up the great work!

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
