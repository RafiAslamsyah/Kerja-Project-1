// Ambil semua tombol genre dan input hidden
const genreButtons = document.querySelectorAll('.genre-btn');
const favoriteGenreInput = document.getElementById('favoriteGenre');

let selectedGenre = null;

// Hapus pilihan semua genre
function clearActiveGenres() {
  genreButtons.forEach(btn => btn.classList.remove('active'));
}

// Event klik untuk pilih genre
genreButtons.forEach(btn => {
  btn.addEventListener('click', () => {
    if (selectedGenre === btn.dataset.genre) {
      // Batalkan pilihan jika klik genre yang sama
      selectedGenre = null;
      favoriteGenreInput.value = "";
      btn.classList.remove('active');
    } else {
      // Pilih genre baru
      selectedGenre = btn.dataset.genre;
      favoriteGenreInput.value = selectedGenre;
      clearActiveGenres();
      btn.classList.add('active');
    }
  });
});

// Validasi form saat submit
function validateForm(event) {
  const username = document.getElementById('username').value.trim();
  const email = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value.trim();
  const genre = favoriteGenreInput.value;

  if (!username) {
    alert("Nama Pengguna harus diisi!");
    event.preventDefault();
    return false;
  }
  if (!email) {
    alert("Email harus diisi!");
    event.preventDefault();
    return false;
  }
  // Email validasi sederhana
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailRegex.test(email)) {
    alert("Format email tidak valid!");
    event.preventDefault();
    return false;
  }
  if (!password) {
    alert("Kata Sandi harus diisi!");
    event.preventDefault();
    return false;
  }
  if (password.length < 6) {
    alert("Kata Sandi harus minimal 6 karakter!");
    event.preventDefault();
    return false;
  }
  if (!genre) {
    alert("Silakan pilih genre musik favorit Anda!");
    event.preventDefault();
    return false;
  }

  // Untuk demo, tampilkan pesan dan cegah submit reload
  alert(`Registrasi berhasil!\nNama: ${username}\nEmail: ${email}\nGenre Favorit: ${genre}`);
  event.preventDefault();
  return false;
}
