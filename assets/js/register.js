// Password visibility toggle
const togglePassword = document.getElementById('togglePassword');
const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
const passwordInput = document.getElementById('password');
const confirmPasswordInput = document.getElementById('confirmPassword');

function setupPasswordToggle(toggleBtn, inputField) {
  toggleBtn.addEventListener('click', function () {
    const type = inputField.getAttribute('type') === 'password' ? 'text' : 'password';
    inputField.setAttribute('type', type);

    const icon = this.querySelector('i');
    icon.classList.toggle('fa-eye');
    icon.classList.toggle('fa-eye-slash');
  });
}

setupPasswordToggle(togglePassword, passwordInput);
setupPasswordToggle(toggleConfirmPassword, confirmPasswordInput);

// Genre selection
const genreButtons = document.querySelectorAll('.genre-btn');
const favoriteGenreInput = document.getElementById('favoriteGenre');
let selectedGenre = null;

genreButtons.forEach(btn => {
  btn.addEventListener('click', () => {
    if (selectedGenre === btn.dataset.genre) {
      // Deselect if clicking the same genre
      selectedGenre = null;
      favoriteGenreInput.value = '';
      btn.classList.remove('active');
    } else {
      // Select new genre
      selectedGenre = btn.dataset.genre;
      favoriteGenreInput.value = selectedGenre;

      // Remove active class from all buttons
      genreButtons.forEach(b => b.classList.remove('active'));

      // Add active class to clicked button
      btn.classList.add('active');
    }
  });
});

// Form validation
document.getElementById('registerForm').addEventListener('submit', function (event) {
  const username = document.getElementById('username').value.trim();
  const email = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value;
  const confirmPassword = document.getElementById('confirmPassword').value;
  const genre = favoriteGenreInput.value;
  const terms = document.getElementById('terms').checked;
  const errorElement = document.getElementById('register-error');

  // Clear previous errors
  errorElement.textContent = '';

  // Validation
  if (username.length < 3) {
    event.preventDefault();
    errorElement.textContent = 'Nama pengguna minimal 3 karakter.';
    return;
  }

  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailRegex.test(email)) {
    event.preventDefault();
    errorElement.textContent = 'Format email tidak valid.';
    return;
  }

  if (password.length < 6) {
    event.preventDefault();
    errorElement.textContent = 'Kata sandi minimal 6 karakter.';
    return;
  }

  if (password !== confirmPassword) {
    event.preventDefault();
    errorElement.textContent = 'Konfirmasi kata sandi tidak cocok.';
    return;
  }

  if (!genre) {
    event.preventDefault();
    errorElement.textContent = 'Silakan pilih genre musik favorit Anda.';
    return;
  }

  if (!terms) {
    event.preventDefault();
    errorElement.textContent = 'Anda harus menyetujui syarat dan ketentuan.';
    return;
  }
});

// Social register handlers (placeholder for actual OAuth implementation)
document.querySelectorAll('.social-btn').forEach(btn => {
  btn.addEventListener('click', function () {
    const provider = this.classList.contains('google-btn') ? 'Google' : 'Facebook';

    // Show loading state
    this.style.opacity = '0.7';
    this.style.pointerEvents = 'none';

    // Placeholder - In production, redirect to OAuth provider
    setTimeout(() => {
      alert(`Daftar dengan ${provider} akan segera tersedia!`);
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
