@component('mail::message')
# Thanks for reaching out!

Hi {{ ($formData['first_name'] ?? '') . ' ' . ($formData['last_name'] ?? '') }},

Thanks for submitting your onboarding request to {{ config('app.name') }}. We received your information and our team will review it shortly. We'll get back to you at {{ $formData['email'] ?? 'your email' }}.

@php
    $carTypes = isset($formData['car_types'])
        ? (is_array($formData['car_types']) ? implode(', ', $formData['car_types']) : $formData['car_types'])
        : '—';
@endphp

@component('mail::panel')
**Company:** {{ $formData['company_name'] ?? '—' }}  
**Primary Contact:** {{ ($formData['first_name'] ?? '—') . ' ' . ($formData['last_name'] ?? '') }}  
**Email:** {{ $formData['email'] ?? '—' }}  
**Phone:** {{ $formData['phone_number'] ?? '—' }}
@endcomponent

## What happens next?
- Our team will review your details and follow up with any questions.
- If everything looks good, we’ll reach out to schedule onboarding and share next steps.

If you have any questions in the meantime, just reply to this email.

Thanks again,

— The {{ config('app.name') }} Team

@endcomponent
