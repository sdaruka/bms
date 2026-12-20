<!DOCTYPE html>
<html>
<head>
    <title>Subscription Renewal Reminder</title>
</head>
<body>
    <h2>Hello {{ $companyName }},</h2>
    <p>This is a reminder that your subscription plan <strong>{{ $planName }}</strong> will expire on <strong>{{ $expiryDate }}</strong>.</p>
    
    <p>Please renew your subscription to avoid any interruption in services.</p>
    
    <p>
        <a href="{{ route('subscription.upgrade') }}" style="background-color: #4CAF50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">
            Renew Now
        </a>
    </p>
    
    <p>Thank you for choosing BTMS!</p>
</body>
</html>
