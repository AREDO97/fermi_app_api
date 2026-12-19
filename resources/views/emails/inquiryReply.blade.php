
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Welcome to Crop Pay</title>
</head>
<body style="margin: 0; padding: 30px; background-color: #f4f7f2; font-family: Arial, sans-serif; color: #263326;">

    <div style="max-width: 560px; margin: auto; background: #ffffff; border-radius: 10px; padding: 30px;">

        <p>Hello {{ $firstName }},</p>

<p>{{ $replyMessage }}</p>

<p>Regards,<br>{{ config('app.name') }}</p>

    </div>

</body>
</html>


