<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Affiliate Request Approved</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
        }
        .email-header {
            background-color: #28a745;
            color: #ffffff;
            text-align: center;
            padding: 20px;
        }
        .email-header h1 {
            margin: 0;
            font-size: 24px;
        }
        .email-body {
            padding: 20px;
        }
        .email-body h2 {
            color: #333;
            font-size: 20px;
            margin-bottom: 10px;
        }
        .email-body p {
            color: #555;
            line-height: 1.6;
            margin: 10px 0;
        }
        .email-body a {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #28a745;
            color: #ffffff;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
        }
        .email-footer {
            text-align: center;
            padding: 10px;
            background-color: #f9f9f9;
            color: #999;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header Section -->
        <div class="email-header">
            <h1>Congratulations!</h1>
        </div>

        <!-- Body Section -->
        <div class="email-body">
            <h2>Dear {{$name}},</h2>
            <p>We are excited to inform you that your affiliate request has been approved!</p>
            <p>You can now start Shopping for Upgrading  your User Account, Get  Aleef Mart  E-commerce Marketing training & promoting our services and earn commissions through your affiliate account. Visit your dashboard to get started and access your affiliate links.</p>
            <a href="{{env('FRONT_URL')}}/profile?page=affiliate-program" target="_blank">Go to Affiliate Dashboard</a>
        </div>

        <!-- Footer Section -->
        <div class="email-footer">
            <p>Thank you for partnering with us. We look forward to a successful collaboration.</p>
            <p>© 2025 AleefMart. All Rights Reserved.</p>
        </div>
    </div>
</body>
</html>