<?php $indexCssVersion = @filemtime(__DIR__ . '/Assets/css/index.css') ?: time(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Garage Barbershop</title>
    <link rel="stylesheet" href="Assets/css/index.css?v=<?php echo $indexCssVersion; ?>">
</head>
<body>
    <main class="hero">
        <header class="top-nav">
            <ul class="nav-list">
                <li><a class="active" href="index.php">Home</a></li>
                <li><a href="">About us</a></li>
                <li><a href="register.php">Create Account</a></li>
                <li><a href="login.php">Customer Panel</a></li>
                <li><a href="dashboard.php">Employee Panel</a></li>
                
            </ul>
        </header>

        <section class="hero-content">
            <p class="brand-mark">&#9986; Barbershop</p>
            <h1>Garage Barbershop</h1>
            <p class="subtitle">Barbershop Scheduling Styled To The Point</p>
            <div class="divider"></div>
            <a class="cta" href="login.php">Book Appointment</a>
        </section>
    </main>

</body>
</html>
