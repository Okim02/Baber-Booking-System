<?php
$authCssVersion = @filemtime(__DIR__ . '/Assets/css/auth.css') ?: time();
$appJsVersion = @filemtime(__DIR__ . '/Assets/js/app.js') ?: time();
$loginJsVersion = @filemtime(__DIR__ . '/Assets/js/login.js') ?: time();
$registerJsVersion = @filemtime(__DIR__ . '/Assets/js/register.js') ?: time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Panel</title>
    <link rel="stylesheet" href="Assets/css/auth.css?v=<?php echo $authCssVersion; ?>">
</head>
<body>
    <main class="hero">
        <header class="top-nav">
            <ul class="nav-list">
                <li><a href="index.php">Home</a></li>
                <li><a href="">About us</a></li>
                <li><a href="register.php">Create Account</a></li>
                <li><a class="active" href="login.php">Customer Panel</a></li>
                <li><a href="dashboard.php">Employee Panel</a></li>
            </ul>
        </header>

        <section class="hero-content">
            <p class="brand-mark">&#9986; Barbershop</p>
            <h1>Garage Barbershop</h1>
            <p class="subtitle">Customer Panel Access</p>
            <div class="divider"></div>

            <section class="auth-card">
                <h2>Sign in</h2>
                <form id="loginForm" class="grid-form">
                    <label for="login_email">Email</label>
                    <input type="email" name="email" id="login_email" placeholder="you@example.com" required>

                    <label for="login_password">Password</label>
                    <input type="password" name="password" id="login_password" placeholder="Your password" required>

                    <div class="actions-row">
                        <button type="submit" id="loginBtn">Login</button>
                        <button type="button" id="openRegisterBtn" class="btn-secondary">Create Account</button>
                    </div>
                </form>
            </section>
        </section>
    </main>

    <section class="modal-wrap" id="registerModal" aria-hidden="true">
        <div class="modal-card">
            <button type="button" class="modal-close" id="closeRegisterModal" aria-label="Close modal">x</button>
            <h2>Create account</h2>
            <form id="registerForm" class="grid-form">
                <label for="name">Full Name</label>
                <input type="text" name="name" id="name" placeholder="Juan Dela Cruz" required>
                <small id="name_error" class="inline-error"></small>

                <label for="email">Email</label>
                <input type="email" name="email" id="email" placeholder="you@example.com" required>
                <small id="email_error" class="inline-error"></small>

                <label for="password">Password</label>
                <input type="password" name="password" id="password" placeholder="At least 6 characters" required>
                <small id="password_error" class="inline-error"></small>

                <label for="user_type">User Type</label>
                <select name="user_type" id="user_type" required>
                    <option value="clients" selected>Client</option>
                    <option value="admin">Admin</option>
                </select>

                <div class="actions-row">
                    <button type="submit" id="registerBtn">Register</button>
                </div>
            </form>
        </div>
    </section>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="Assets/js/app.js?v=<?php echo $appJsVersion; ?>"></script>
    <script src="Assets/js/login.js?v=<?php echo $loginJsVersion; ?>"></script>
    <script src="Assets/js/register.js?v=<?php echo $registerJsVersion; ?>"></script>
</body>
</html>
