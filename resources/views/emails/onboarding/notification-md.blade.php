@component('mail::message')
# New Company Onboarding Submission

A new company has submitted the onboarding form. Details are below:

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

## Business Information
**Company Name:** {{ $formData['company_name'] ?? '—' }}  
**Business Address:** {{ $formData['business_address'] ?? '—' }}  
**Website:** {{ $formData['website'] ?? 'N/A' }}

## Services & Volume
**Type of Cars:** {{ $carTypes }}  
**Verification Services Interested In:** {{ $formData['service_interest'] ?? '—' }}  
**Expected Monthly Verification Volume:** {{ $formData['verification_volume'] ?? '—' }}

## Final Details
**Comments / Additional Notes:**  
{{ $formData['comments'] ?? 'N/A' }}

**Criminal Conviction Disclosure:** {{ $formData['conviction_disclosure'] ?? '—' }}  
@isset($formData['conviction_disclosure'])
  @if(($formData['conviction_disclosure'] ?? '') === 'yes')
  **Explanation:**  
  {{ $formData['conviction_explanation'] ?? '—' }}
  @endif
@endisset

@endcomponent
