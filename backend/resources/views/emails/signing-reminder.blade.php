<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Signing Reminder</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #F59E0B;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px 8px 0 0;
        }
        .content {
            background-color: #f9fafb;
            padding: 30px;
            border: 1px solid #e5e7eb;
        }
        .button {
            display: inline-block;
            padding: 12px 24px;
            background-color: #F59E0B;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Reminder: Please Sign Document</h1>
    </div>
    <div class="content">
        <p>Hello {{ $signerName }},</p>

        <p>This is a friendly reminder that you have a document waiting for your signature:</p>

        <p><strong>{{ $documentTitle }}</strong></p>

        <p>From: {{ $senderName }}</p>

        <p>To sign this document, please click the button below:</p>

        <center>
            <a href="{{ $signingUrl }}" class="button">Sign Now</a>
        </center>

        <p>Or copy and paste this URL into your browser:</p>
        <p style="word-break: break-all;">{{ $signingUrl }}</p>

        <p><small>This signing link will expire on {{ $expiresAt->format('F j, Y') }}.</small></p>
    </div>
    <div class="footer">
        <p>This is an automated message from SignNow. Please do not reply to this email.</p>
    </div>
</body>
</html>
