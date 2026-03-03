<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Company Onboarding Submission</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol';
            color: #3d4852;
            line-height: 1.5;
        }
        .container {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #e8e5ef;
            border-radius: 2px;
        }
        h1 {
            font-size: 24px;
            font-weight: bold;
            margin-top: 0;
        }
        h2 {
            font-size: 18px;
            font-weight: bold;
            margin-top: 30px;
            border-bottom: 1px solid #e8e5ef;
            padding-bottom: 10px;
        }
        .field-label {
            font-weight: bold;
            color: #2d3748;
        }
        .field-value {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>New Company Onboarding Submission</h1>
        <p>A new company has submitted the onboarding form. Details are below:</p>

        <h2>Business Information</h2>
        <p><span class="field-label">Company Name:</span> <span class="field-value">{{ $formData['company_name'] }}</span></p>
        <p><span class="field-label">Business Address:</span> <span class="field-value">{{ $formData['business_address'] }}</span></p>
        <p><span class="field-label">Website:</span> <span class="field-value">{{ $formData['website'] ?? 'N/A' }}</span></p>

        <h2>Primary Contact</h2>
        <p><span class="field-label">First Name:</span> <span class="field-value">{{ $formData['first_name'] }}</span></p>
        <p><span class="field-label">Last Name:</span> <span class="field-value">{{ $formData['last_name'] }}</span></p>
        <p><span class="field-label">Email Address:</span> <span class="field-value">{{ $formData['email'] }}</span></p>
        <p><span class="field-label">Phone Number:</span> <span class="field-value">{{ $formData['phone_number'] }}</span></p>

        <h2>Services & Volume</h2>
        <p><span class="field-label">Type of Cars:</span> <span class="field-value">{{ is_array($formData['car_types']) ? implode(', ', $formData['car_types']) : $formData['car_types'] }}</span></p>
        <p><span class="field-label">Verification Services Interested In:</span> <span class="field-value">{{ $formData['service_interest'] }}</span></p>
        <p><span class="field-label">Expected Monthly Verification Volume:</span> <span class="field-value">{{ $formData['verification_volume'] }}</span></p>

        <h2>Final Details</h2>
        <p><span class="field-label">Comments / Additional Notes:</span></p>
        <div class="field-value">{{ $formData['comments'] ?? 'N/A' }}</div>

        <p><span class="field-label">Criminal Conviction Disclosure:</span> <span class="field-value">{{ $formData['conviction_disclosure'] }}</span></p>
        @if($formData['conviction_disclosure'] === 'yes')
            <p><span class="field-label">Explanation:</span></p>
            <div class="field-value">{{ $formData['conviction_explanation'] }}</div>
        @endif

    </div>
</body>
</html>
