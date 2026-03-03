@component('mail::message')
# New Invoice Issued

A new invoice has been issued.

@component('mail::panel')
**Number:** {{ $invoice->number }}  
**User:** {{ $invoice->user->email }} (ID {{ $invoice->user->id }})  
**Amount:** ${{ number_format(($invoice->total_cents ?? 0)/100, 2) }}  
**Period:** {{ optional($invoice->period_start)->toDateString() }} to {{ optional($invoice->period_end)->toDateString() }}
@endcomponent

**Items**

@component('mail::table')
| Description | Amount |
| :-- | --: |
@foreach(($invoice->items ?? []) as $item)
| {{ $item->description }} | ${{ number_format(($item->amount_cents ?? 0)/100, 2) }} |
@endforeach
@endcomponent

Thanks,  
{{ config('app.name') }}
@endcomponent
