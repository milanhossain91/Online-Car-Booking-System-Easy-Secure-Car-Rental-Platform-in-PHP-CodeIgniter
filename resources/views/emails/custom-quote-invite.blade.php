@component('mail::message')
# Your Custom Plan Invite

We created a custom plan tailored for your needs. Use the link below to complete your signup. This link can be used once and may expire.

@component('mail::panel')
**Plan:** {{ $plan->name }}  
**Price:** @if(!is_null($plan->price)) ${{ number_format((float)$plan->price, 2) }} / month @else Custom @endif  
**Includes:** {{ $plan->verifications_included ?? 0 }} verifications / month
@endcomponent

@if(!empty($plan->description))
{{ $plan->description }}
@endif

@component('mail::button', ['url' => $url])
Complete Your Signup
@endcomponent

@if(!empty($expires_at))
This link expires on {{ optional($expires_at)->toDayDateTimeString() }}.
@endif

If you did not request this, you can ignore this email.

Thanks,  
{{ config('app.name') }}
@endcomponent
