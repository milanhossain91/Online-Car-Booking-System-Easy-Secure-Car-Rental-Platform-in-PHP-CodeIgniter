<x-mail::message>
# Verification {{ ucfirst($verification->status) }}

@if($verification->status === 'success')
Great news! Your {{ strtolower($verification->type_name) }} has been successfully verified.
@elseif($verification->status === 'fail')
We were unable to verify your {{ strtolower($verification->type_name) }}.
@else
Your {{ strtolower($verification->type_name) }} is currently being {{ $verification->status }}.
@endif

## Verification Details

**Type:** {{ $verification->type_name }}  
**Submitted:** {{ $verification->submitted_at->format('M d, Y h:i A') }}  
**Status:** {{ ucfirst($verification->status) }}  
@if($verification->processed_at)
**Processed:** {{ $verification->processed_at->format('M d, Y h:i A') }}
@endif

@if($verification->admin_message)
## Message from Admin

{{ $verification->admin_message }}
@endif

@if($verification->status === 'success' && $verification->verification_data)
## Verification Results

@if(isset($verification->verification_data['policy']))
### Policy Information
@foreach($verification->verification_data['policy'] as $key => $value)
- **{{ ucwords(str_replace('_', ' ', $key)) }}:** {{ is_array($value) ? json_encode($value) : $value }}
@endforeach
@endif

@if(isset($verification->verification_data['checks']))
### Verification Checks
@foreach($verification->verification_data['checks'] as $check)
- {{ $check['label'] ?? 'Check' }}: {{ $check['status'] ?? 'N/A' }}
@endforeach
@endif
@endif

<x-mail::button :url="route('app.library')">
View Your Verification History
</x-mail::button>

@if($verification->status === 'fail')
You can submit a new verification request from your dashboard.
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
