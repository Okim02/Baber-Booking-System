<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book Appointment</title>
    <link rel="stylesheet" href="Assets/css/style.css">
</head>
<body>
    <main class="hero-layout">
        <nav class="top-nav">
            <a class="top-link" href="index.php">Home</a>
            <a class="top-link" href="login.php">Customer Panel</a>
            <a class="top-link" href="register.php">Create Account</a>
            <a class="top-link" href="dashboard.php">Dashboard</a>
            <a class="top-link active" href="book.php">Book Appointment</a>
        </nav>

        <section class="hero-center">
            <p class="hero-mark">Barbershop</p>
            <h1 class="brand-title">Book Appointment</h1>
            <p class="page-subtitle" id="authStatus">Checking login session...</p>
            <div class="hero-line"></div>
        </section>

        <section class="panel-wrap">
            <section class="content-card">
                <div class="panel-header">
                    <h3 class="section-title">Appointment Form</h3>
                    <div class="toolbar">
                        <button type="button" id="logoutBtn" style="display:none;">Logout</button>
                    </div>
                </div>

                <form id="bookingForm" class="grid-form">
                    <div>
                        <label for="service_id">Service</label>
                        <select id="service_id" name="service_id" required>
                            <option value="">Loading services...</option>
                        </select>
                    </div>

                    <div class="grid-two">
                        <div>
                            <label for="appointment_date">Appointment Date</label>
                            <input type="date" id="appointment_date" name="appointment_date" required>
                        </div>
                        <div>
                            <label for="appointment_time">Appointment Time</label>
                            <input type="time" id="appointment_time" name="appointment_time" required>
                        </div>
                    </div>

                    <label for="duration_minutes">Haircut Duration (Minutes)</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" min="5" max="480" value="30" required>

                    <div class="actions-row">
                        <button type="submit" id="bookBtn">Book Now</button>
                        <button type="button" id="cancelBtn">Cancel</button>
                    </div>
                </form>
            </section>
        </section>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="Assets/js/app.js"></script>
    <script src="Assets/js/book.js"></script>
</body>
</html>

