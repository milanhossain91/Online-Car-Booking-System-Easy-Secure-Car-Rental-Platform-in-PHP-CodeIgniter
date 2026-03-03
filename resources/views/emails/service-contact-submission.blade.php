@component('mail::message')
# New Service Contact Form Submission

A new service contact form submission has been received.

@if(!empty($submissionId))
**Submission ID:** #{{ $submissionId }}
@endif

@component('mail::panel')
@foreach($fields as $field)
@if($field['type'] === 'image' && !empty($field['value']))
**{{ $field['label'] }}:** [Image Uploaded]
@else
**{{ $field['label'] }}:** {{ $field['value'] }}
@endif
@endforeach
@endcomponent

@if(!empty($uploadedFiles))
## Uploaded Files

@component('mail::panel')
@foreach($uploadedFiles as $fieldKey => $filePath)
**{{ ucwords(str_replace('_', ' ', $fieldKey)) }}:** {{ asset('storage/' . $filePath) }}
@endforeach
@endcomponent
@endif

---

This submission was received via the Service Contact Form.

@endcomponent