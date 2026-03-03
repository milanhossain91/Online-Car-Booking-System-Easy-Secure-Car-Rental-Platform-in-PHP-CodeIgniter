<x-mail::message>
# Background Check Request Received

Dear {{ $backgroundChecking->first_name }},

Thank you for submitting your background check request. We have received your submission and will begin processing it shortly.

## Request Details

**Reference Number:** {{ $backgroundChecking->reference_number }}

**Package:** {{ $package->title ?? 'N/A' }}

**Amount Paid:** ${{ number_format($backgroundChecking->price_paid, 2) }}

**Submitted:** {{ $backgroundChecking->created_at->format('F j, Y \a\t g:i A') }}

## Your Information

- **Name:** {{ $backgroundChecking->first_name }} {{ $backgroundChecking->middle_name }} {{ $backgroundChecking->last_name }}
- **Photo ID Name:** {{ $backgroundChecking->photo_id_name }}
- **Email:** {{ $backgroundChecking->email }}
- **Phone:** {{ $backgroundChecking->phone }}
- **Driving Licence Photo:** Uploaded ✓

## What's Next?

1. Our team will review your submission
2. We will process your background check request
3. You will receive email updates as your request progresses
4. Once completed, you will receive the final status notification

You can track the status of your background check in your dashboard at any time.

<x-mail::button :url="config('app.url') . '/application'">
View in Dashboard
</x-mail::button>

If you have any questions, please don't hesitate to contact us.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
