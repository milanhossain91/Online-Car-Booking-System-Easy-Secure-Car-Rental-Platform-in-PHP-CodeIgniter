<x-mail::message>
# Congratulations, {{ $user->first_name }}!

Your affiliate application has been approved! You can now start earning commissions by referring customers to InsureVerifyAI.

**Your Affiliate Code:** {{ $affiliate->affiliate_code }}

**Your Referral Link:**
{{ $referralUrl }}

## What's Next?

1. **Share your referral link** - Post it on social media, in emails, or on your website
2. **Track your progress** - Monitor clicks, conversions, and earnings in your dashboard
3. **Get paid** - Request payouts once you reach the minimum threshold

<x-mail::button :url="$dashboardUrl">
Go to Your Dashboard
</x-mail::button>

If you have any questions, feel free to reach out to our support team.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
