@component('mail::message')
{!! $emailBody !!}

Thanks,  
{{ config('app.name') }}
@endcomponent
