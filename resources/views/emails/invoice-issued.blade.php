@component('mail::message')
# Your Invoice Is Ready

Hi {{ $invoice->user->first_name ?? $invoice->user->name }}, your invoice has been issued.

@component('mail::panel')
**Invoice #:** {{ $invoice->number }}  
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

Thank you for your business!  
{{ config('app.name') }}
@endcomponent
