
<?php
require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/includes/functions.php';

$pageTitle = 'Login | JDDJR Connect';
$googleCsrfToken = csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?></title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>


<script src="assets/js/google-signin.js"></script>

<script
    src="https://accounts.google.com/gsi/client"
    async
    defer
    onload="initializeGoogleSignIn()">
</script>


<body class="auth-page">

<main class="auth-container">

    <!-- LOGIN HEADER -->
    <div class="auth-header">

        <div class="auth-logo">
            <span>↪</span>
        </div>

        <h1>Welcome back</h1>

        <p>Log in to your account</p>

    </div>


    <!-- LOGIN CARD -->
    <div class="auth-card">

        <!-- SUCCESS MESSAGE -->
        <?php if (isset($_GET['registered'])): ?>

            <div class="auth-alert success">
                Your account was created successfully.
                You can now log in.
            </div>

        <?php endif; ?>


        <!-- ERROR MESSAGE -->
        <?php if (isset($_GET['error'])): ?>

            <div class="auth-alert error">
                Invalid email or password, or your account is inactive.
                Please try again.
            </div>

        <?php endif; ?>


        <!-- GOOGLE LOGIN PLACEHOLDER -->
        <!-- We can connect Google OAuth later -->

        <div
    id="google-signin"
    data-client-id="5161693694-otb0pgfrps526u4vt6dkkandipcpl694.apps.googleusercontent.com"
    data-csrf-token="<?= e($googleCsrfToken) ?>"
></div>

<div
    id="google-error"
    class="auth-alert error"
    style="display:none;"
></div>


        <!-- DIVIDER -->
        <div class="auth-divider">
            OR
        </div>


        <!-- LOGIN FORM -->
        <form action="../app/auth/login_process.php"
              method="POST"
              class="auth-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <!-- EMAIL -->
            <div class="form-group">

                <label for="email">Email</label>

                <div class="input-wrapper">

                    <span class="input-icon">✉</span>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="150"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                    >

                </div>

            </div>


            <!-- PASSWORD -->
            <div class="form-group">

                <div class="password-heading">

                    <label for="password">Password</label>

                    <a href="forgot-password.php">
                        Forgot password?
                    </a>

                </div>

                <div class="input-wrapper">

                    <span class="input-icon">♙</span>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                </div>

            </div>


            <!-- LOGIN BUTTON -->
            <button type="submit" class="auth-submit">
                Log in
            </button>

        </form>

    </div>


    <!-- REGISTER LINK -->
    <div class="auth-footer">

        Don't have an account?

        <a href="register.php">
            Create one
        </a>

    </div>

</main>

</body>
</html>
