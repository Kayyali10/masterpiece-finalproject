
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | WildGuard</title>

    @vite('resources/js/admin/dashboard.js')
</head>

<body style="font-family: Arial, sans-serif; text-align: center; padding: 50px;">

    <p id="loading-message">
        Verifying authentication...
    </p>

    <main id="dashboard-content" hidden>

        <h1 style="color: #166534;">
            WildGuard Admin Dashboard
        </h1>

        <h2 id="welcome-message"></h2>

        <p>
            You have successfully logged in to WildGuard.
        </p>

        <p style="color: green;">
            Dashboard API connection successful.
        </p>

        <button
            id="logout-button"
            style="padding: 10px 25px; cursor: pointer;"
        >
            Logout
        </button>

    </main>

</body>
</html>
