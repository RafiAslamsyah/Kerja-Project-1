// Password visibility toggle
const togglePassword = document.getElementById('togglePassword');
const passwordInput = document.getElementById('password');

togglePassword.addEventListener('click', function () {
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);

    // Toggle icon
    const icon = this.querySelector('i');
    icon.classList.toggle('fa-eye');
    icon.classList.toggle('fa-eye-slash');
});

// Form validation
document.getElementById('login-form').addEventListener('submit', function (event) {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;
    const errorElement = document.getElementById('login-error');

    // Clear previous errors
    errorElement.textContent = '';

    // Validation
    if (username === '') {
        event.preventDefault();
        errorElement.textContent = 'Nama pengguna tidak boleh kosong.';
        return;
    }

    if (password === '') {
        event.preventDefault();
        errorElement.textContent = 'Kata sandi tidak boleh kosong.';
        return;
    }

    if (password.length < 6) {
        event.preventDefault();
        errorElement.textContent = 'Kata sandi minimal 6 karakter.';
        return;
    }
});

// Social login handlers (placeholder for actual OAuth implementation)
document.querySelectorAll('.social-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const provider = this.classList.contains('google-btn') ? 'Google' : 'Facebook';

        // Show loading state
        this.style.opacity = '0.7';
        this.style.pointerEvents = 'none';

        // Placeholder - In production, redirect to OAuth provider
        setTimeout(() => {
            alert(`Login dengan ${provider} akan segera tersedia!`);
            this.style.opacity = '1';
            this.style.pointerEvents = 'auto';
        }, 500);
    });
});

// Add input focus effects
document.querySelectorAll('.input-group input').forEach(input => {
    input.addEventListener('focus', function () {
        this.parentElement.classList.add('focused');
    });

    input.addEventListener('blur', function () {
        this.parentElement.classList.remove('focused');
    });
});
