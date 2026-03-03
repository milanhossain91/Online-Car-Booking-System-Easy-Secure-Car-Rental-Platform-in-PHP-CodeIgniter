<x-mail::message>
# New Background Check Request

A new background check request has been submitted.

## Request Details

**Reference Number:** {{ $backgroundChecking->reference_number }}

**Package:** {{ $package->title ?? 'N/A' }}

**Amount Paid:** ${{ number_format($backgroundChecking->price_paid, 2) }}

**Payment Status:** {{ ucfirst($backgroundChecking->payment_status) }}

**Submitted:** {{ $backgroundChecking->created_at->format('F j, Y \a\t g:i A') }}

## Customer Information

- **Name:** {{ $backgroundChecking->first_name }} {{ $backgroundChecking->middle_name }} {{ $backgroundChecking->last_name }}
- **Photo ID Name:** {{ $backgroundChecking->photo_id_name }}
- **Email:** {{ $backgroundChecking->email }}
- **Phone:** {{ $backgroundChecking->phone }}
- **Driving Licence Photo:** Uploaded ✓ (View in admin panel)

@if($user)
## Registered User

- **User ID:** #{{ $user->id }}
- **User Name:** {{ $user->name }}
- **User Email:** {{ $user->email }}
@endif

<x-mail::button :url="$adminUrl">
View in Admin Panel
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
