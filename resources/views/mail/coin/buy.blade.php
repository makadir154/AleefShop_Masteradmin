<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thank You for Your Purchase!</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            color: #333;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .header {
            background-color: #4CAF50;
            color: #ffffff;
            text-align: center;
            padding: 20px;
            font-size: 24px;
        }
        .content {
            padding: 20px;
            text-align: center;
        }
        .content h2 {
            color: #4CAF50;
        }
        .points-box {
            margin: 20px 0;
            padding: 20px;
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 18px;
            color: #333;
        }
        .footer {
            text-align: center;
            background-color: #f4f4f4;
            padding: 20px;
            font-size: 14px;
            color: #777;
        }
        .footer a {
            color: #4CAF50;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            Thank You for Your Purchase!
        </div>
        <div class="content">
            <h2>Hi {{ $name }},</h2>
            <p>We appreciate your purchase! Your loyalty means the world to us. 🎉</p>
            <div class="points-box">
                <p><strong>{{ $points }}</strong> loyalty points have been successfully added to your account.</p>
            </div>
            <p>Keep earning and redeeming your points for exclusive rewards. Check your account to see your updated balance and explore the exciting opportunities waiting for you!</p>
            
        </div>
        <div class="footer">
            <p>Thank you for being part of our community!</p>
            <p>© 2025 AleefMart All Rights Reserved.</p>
        </div>
    </div>
</body>
</html>