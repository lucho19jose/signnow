<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Completed</title>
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
            background-color: #10B981;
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
            background-color: #10B981;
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
        <h1>✓ Document Completed</h1>
    </div>
    <div class="content">
        <p>Great news!</p>

        <p>All signers have completed signing the following document:</p>

        <p><strong>{{ $documentTitle }}</strong></p>

        <p>Completed on: {{ $completedAt->format('F j, Y \a\t g:i A') }}</p>

        <p>You can now download the signed document:</p>

        <center>
            <a href="{{ $downloadUrl }}" class="button">Download Document</a>
        </center>
    </div>
    <div class="footer">
        <p>This is an automated message from SignNow. Please do not reply to this email.</p>
    </div>
</body>
</html>
