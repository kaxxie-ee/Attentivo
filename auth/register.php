<?php
// Optional: show errors during development
ini_set('display_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register | ATOMIC</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5" style="max-width: 500px;">
    <div class="card shadow-sm">
        <div class="card-body">

            <h4 class="text-center mb-4">📝 Create Account</h4>

            <form method="POST" action="register_process.php">

                <!-- FULL NAME -->
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text"
                           name="full_name"
                           class="form-control"
                           required>
                </div>

                <!-- EMAIL -->
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email"
                           name="email"
                           class="form-control"
                           required>
                </div>

                <!-- ROLE -->
                <div class="mb-3">
                    <label class="form-label">Register As</label>
                    <select name="role" class="form-select" required>
                        <option value="">-- Select Role --</option>
                        <option value="learner">learner</option>
                        <option value="teacher">teacher</option>
                    </select>
                </div>

                <!-- PASSWORD -->
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control"
                           minlength="6"
                           required>
                </div>

                <!-- CONFIRM PASSWORD -->
                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           class="form-control"
                           minlength="6"
                           required>
                </div>

                <!-- SHOW PASSWORD -->
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="showPassword">
                    <label class="form-check-label" for="showPassword">
                        Show password
                    </label>
                </div>

                <!-- SUBMIT -->
                <button type="submit" class="btn btn-primary w-100">
                    Register
                </button>

            </form>

            <div class="text-center mt-3">
                <small>
                    Already have an account?
                    <a href="login.php">Login here</a>
                </small>
            </div>

        </div>
    </div>
</div>

<!-- PASSWORD VISIBILITY + MATCH CHECK -->
<script>
const password = document.getElementById('password');
const confirmPassword = document.getElementById('confirm_password');
const showPassword = document.getElementById('showPassword');

// Toggle visibility
showPassword.addEventListener('change', () => {
    const type = showPassword.checked ? 'text' : 'password';
    password.type = type;
    confirmPassword.type = type;
});

// Password match validation
confirmPassword.addEventListener('input', () => {
    if (password.value !== confirmPassword.value) {
        confirmPassword.setCustomValidity("Passwords do not match");
    } else {
        confirmPassword.setCustomValidity("");
    }
});
</script>

</body>
</html>
