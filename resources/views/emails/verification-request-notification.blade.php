<x-mail::message>
# New Manual Verification Request

A new manual verification request has been submitted and requires your review.

## Request Details

**User:** {{ $verification->user->name }} ({{ $verification->user->email }})  
**Type:** {{ $verification->type_name }}  
**Submitted:** {{ $verification->submitted_at->format('M d, Y h:i A') }}  
**Status:** {{ ucfirst($verification->status) }}

## Documents

@if($verification->file_path)
**Front/Main Document:**  
[Download Document]({{ Storage::url($verification->file_path) }})
@endif

@if($verification->file_path_back)
**Back Document:**  
[Download Back Document]({{ Storage::url($verification->file_path_back) }})
@endif

<x-mail::button :url="route('admin.verifications.show', $verification->id)">
Review Verification Request
</x-mail::button>

Please review and process this verification request at your earliest convenience.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
