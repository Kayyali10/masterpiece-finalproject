
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>تسجيل الدخول | WildGuard</title>
</head>
<body>
    <p id="callback-message">جاري إكمال تسجيل الدخول...</p>

    <script>
        try {
            sessionStorage.setItem('user_token', {{ \Illuminate\Support\Js::from($token) }});
            sessionStorage.setItem('user_data', JSON.stringify({{ \Illuminate\Support\Js::from($user) }}));
            window.location.replace({{ \Illuminate\Support\Js::from(route('user.home')) }});
        } catch {
            document.getElementById('callback-message').textContent =
                'تعذر حفظ بيانات تسجيل الدخول في المتصفح.';
        }
    </script>
</body>
</html>
