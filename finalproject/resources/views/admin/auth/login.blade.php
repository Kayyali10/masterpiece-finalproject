
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>تسجيل دخول الإدارة | WildGuard</title>

    @vite('resources/js/admin/auth.js')

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Cairo Variable", sans-serif;
            background-color: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .login-card {
            width: 400px;
            max-width: 92%;
            padding: 35px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
        }

        h1 {
            color: #166534;
            text-align: center;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #64748b;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
        }

        button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 6px;
            background-color: #166534;
            color: white;
            font-family: inherit;
            font-size: 16px;
            cursor: pointer;
        }

        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        #error-message {
            display: none;
            color: #b91c1c;
            background-color: #fee2e2;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
        }
    </style>
</head>

<body>

    <div class="login-card">

        <h1>WildGuard</h1>

        <p class="subtitle">تسجيل دخول الإدارة</p>

        <div id="error-message" role="alert"></div>

        <form id="login-form">

            <div class="form-group">
                <label for="email">البريد الإلكتروني</label>

                <input
                    type="email"
                    dir="ltr"
                    id="email"
                    name="email"
                    placeholder="أدخل بريدك الإلكتروني"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">كلمة المرور</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="أدخل كلمة المرور"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" id="login-button">
                تسجيل الدخول
            </button>

        </form>

    </div>

</body>
</html>
