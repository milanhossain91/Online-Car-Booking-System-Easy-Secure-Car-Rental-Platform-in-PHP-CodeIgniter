<x-mail::message>
# Background Check Status Update

Dear {{ $backgroundChecking->first_name }},

The status of your background check request has been updated.

## Status Change

<x-mail::panel>
**Reference Number:** {{ $backgroundChecking->reference_number }}

**Previous Status:** {{ $oldStatusLabel }}

**New Status:** {{ $newStatusLabel }}
</x-mail::panel>

@if($note)
## Message from Our Team

{{ $note }}
@endif

## Request Details

- **Package:** {{ $backgroundChecking->package->title ?? 'N/A' }}
- **Submitted:** {{ $backgroundChecking->created_at->format('F j, Y') }}
- **Amount Paid:** ${{ number_format($backgroundChecking->price_paid, 2) }}

@if($backgroundChecking->status === 'completed')
## Congratulations!

Your background check has been completed successfully. You can view the full details in your dashboard.
@elseif($backgroundChecking->status === 'rejected')
## Next Steps

If you have any questions about this decision or would like to discuss further, please contact our support team.
@elseif($backgroundChecking->status === 'in_progress')
## In Progress

Our team is actively working on your background check. We will notify you once it has been completed.
@endif

<x-mail::button :url="config('app.url') . '/application/background-checks'">
View in Dashboard
</x-mail::button>

If you have any questions, please don't hesitate to contact us.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
