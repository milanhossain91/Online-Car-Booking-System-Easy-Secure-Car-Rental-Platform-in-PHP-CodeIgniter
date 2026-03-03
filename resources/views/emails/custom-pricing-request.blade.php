<x-mail::message>
# New Custom Pricing Request

A new custom pricing request has been submitted. Here are the details:

- **Plan:** {{ $request->plan_name ?? 'N/A' }} @if($request->plan_slug) ({{ $request->plan_slug }}) @endif
- **Name:** {{ $request->name }}
- **Email:** {{ $request->email }}
- **Company:** {{ $request->company_name ?? 'N/A' }}
- **IP Address:** {{ $request->ip_address ?? 'N/A' }}

## Requirements

{{ $request->requirements }}

## Browser Info

{{ $request->user_agent ?? 'N/A' }}

<x-mail::button :url="route('admin.custom-pricing-requests.show', $request->id)">
View Request
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
