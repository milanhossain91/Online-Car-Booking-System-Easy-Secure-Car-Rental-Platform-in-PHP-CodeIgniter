@component('mail::message')
# New Contact Form Submission

A new contact form submission has been received.

@component('mail::panel')
**Name:** {{ $name }}  
**Email:** {{ $email }}  
**Phone:** {{ $phone }}
@endcomponent

**Message**

{{ $messageText }}

@endcomponent
