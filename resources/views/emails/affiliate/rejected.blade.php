<x-mail::message>
# Application Update

Hi {{ $user->first_name }},

Thank you for your interest in the InsureVerifyAI Affiliate Program. After reviewing your application, we regret to inform you that we are unable to approve it at this time.

**Reason:** {{ $reason }}

If you believe this was made in error or would like to discuss further, please contact our support team.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
