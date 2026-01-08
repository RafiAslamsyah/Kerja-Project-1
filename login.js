document.getElementById('login-form').addEventListener('submit', function(event) {
    event.preventDefault(); // Prevent the form from submitting

    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;
    const genres = Array.from(document.querySelectorAll('.genre-checkbox:checked')).map(checkbox => checkbox.value);

    // Simple validation
    if (username === '' || password === '') {
        document.getElementById('login-error').textContent = 'Nama pengguna dan kata sandi tidak boleh kosong.';
        return;
    }

    if (genres.length === 0) {
        document.getElementById('login-error').textContent = 'Silakan pilih setidaknya satu genre musik.';
        return;
    }

    // Simulate a successful login
    alert(`Selamat datang, ${username}! Genre favorit Anda: ${genres.join(', ')}`);
    // Here you can redirect to the main application page or perform other actions
});
