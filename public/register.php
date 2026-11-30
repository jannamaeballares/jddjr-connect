
<?php
require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/includes/functions.php';

$pageTitle = 'Create Account | JDDJR Connect';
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


<body class="auth-page register-page">

<main class="auth-container">

    <!-- REGISTRATION HEADER -->
    <div class="auth-header">

        <div class="auth-logo">
            <span>♙</span>
        </div>

        <h1>Create your account</h1>

        <p>Sign up to get started</p>

    </div>


    <!-- REGISTRATION CARD -->
    <div class="auth-card">

        <!-- GOOGLE REGISTRATION PLACEHOLDER -->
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


        <!-- REGISTRATION FORM -->
        <form action="../app/auth/register_process.php"
              method="POST"
              class="auth-form">

            <!-- CSRF TOKEN -->
            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrf_token()) ?>">


            <!-- FULL NAME -->
            <div class="form-group">

                <label for="name">
                    Full Name <span class="required">*</span>
                </label>

                <div class="input-wrapper">

                    <span class="input-icon">♙</span>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="150"
                        placeholder="Juan dela Cruz"
                        autocomplete="name"
                        required
                    >

                </div>

            </div>


            <!-- EMAIL -->
            <div class="form-group">

                <label for="email">
                    Email <span class="required">*</span>
                </label>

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

                <label for="password">
                    Password <span class="required">*</span>
                </label>

                <div class="input-wrapper">

                    <span class="input-icon">♙</span>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="10"
                        placeholder="Enter password"
                        autocomplete="new-password"
                        required
                    >

                </div>

            </div>


            <!-- CONFIRM PASSWORD -->
            <div class="form-group">

                <label for="confirm_password">
                    Confirm Password <span class="required">*</span>
                </label>

                <div class="input-wrapper">

                    <span class="input-icon">♙</span>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="10"
                        placeholder="Confirm password"
                        autocomplete="new-password"
                        required
                    >

                </div>

            </div>


            <!-- PRIVACY POLICY -->
            <label class="privacy-check">

                <input
                    type="checkbox"
                    name="privacy_agreement"
                    value="1"
                    required
                >

                <span>
                    I have read and agree to the
                    <a href="privacy-policy.php">
                        Data Privacy Policy
                    </a>
                    of JDDJR Connect.
                    <span class="required">*</span>
                </span>

            </label>


            <!-- CREATE ACCOUNT BUTTON -->
            <button type="submit" class="auth-submit">
                Create account
            </button>

        </form>

    </div>


    <!-- LOGIN LINK -->
    <div class="auth-footer">

        Already have an account?

        <a href="login.php">
            Log in
        </a>

    </div>

</main>
<script src="assets/js/google-signin.js"></script>

<script
    src="https://accounts.google.com/gsi/client"
    async
    defer
    onload="initializeGoogleSignIn()">
</script>

</body>
</html>
</body>
</html>
