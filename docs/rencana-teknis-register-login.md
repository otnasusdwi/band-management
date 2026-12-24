# uturn — Rencana Teknis Register & Login

Dokumen ini menerjemahkan `uturn_Kebutuhan_Register_Login.docx` menjadi rencana
implementasi di repo `band-management` (Laravel 13, PostgreSQL). Status:
rencana, belum diimplementasikan.

## 1. Keputusan arsitektur

| Hal | Keputusan | Alasan |
| --- | --- | --- |
| Stack | Laravel 13 + Blade + Tailwind CSS 4 + Vite (sudah ada di skeleton) | Formulir server-rendered cukup untuk register/login/undangan; tidak perlu SPA. Interaksi kecil (tampilkan/sembunyikan sandi, status "Memeriksa…") memakai Alpine.js atau JS vanilla. |
| Auth | Session-based bawaan Laravel (guard `web`), bukan token/API | Aplikasi web satu domain; sesi database sudah dikonfigurasi (`SESSION_DRIVER=database`). |
| Multi-tenancy | Satu database, kolom `management_id` di semua tabel milik manajemen | Paling sederhana dan cukup untuk skala awal; isolasi ditegakkan lewat query scope + policy, bukan database terpisah per tenant. |
| Peran | Enum di tabel keanggotaan, bukan package permission | Tiga peran tetap (manager, personnel, finance); package seperti spatie/laravel-permission baru perlu bila peran bisa dikustomisasi. |
| Email | Queue (`QUEUE_CONNECTION=database` sudah aktif) | Verifikasi, undangan, dan notifikasi persetujuan dikirim asinkron. |
| Starter kit | Tidak memakai Breeze/Jetstream utuh | Alurnya kustom (buat manajemen, undangan + persetujuan). Ambil pola validasi/throttling-nya saja, tulis controller sendiri agar tidak melawan framework starter. |

## 2. Model data

### Tabel baru

**`managements`** — tenant.
`id`, `name`, `status` (`pending_verification` | `active` | `suspended`),
`created_at`, `updated_at`.

**`bands`** — band di bawah manajemen (dibuat minimal sekarang karena undangan
personel memilih band; CRUD lengkap menyusul).
`id`, `management_id` FK cascade, `name`, timestamps.
Index: `management_id`.

**`management_members`** — keanggotaan user di satu manajemen + perannya.
`id`, `management_id` FK, `user_id` FK, `role` (`manager` | `personnel` |
`finance`), `status` (`pending_approval` | `active` | `rejected` |
`deactivated`), `approved_by` FK users nullable, `approved_at` nullable,
timestamps.
Unique: (`management_id`, `user_id`) — satu akun satu keanggotaan per
manajemen. Index: (`management_id`, `status`).

Catatan: satu user secara skema bisa menjadi anggota beberapa manajemen
(mis. finance freelance). Dokumen tidak melarangnya; UI versi pertama
mengasumsikan satu manajemen aktif per sesi (lihat §5).

**`band_members`** — penugasan personel ke band.
`id`, `band_id` FK cascade, `management_member_id` FK cascade,
`position` (string, mis. "Gitaris"), timestamps.
Unique: (`band_id`, `management_member_id`).

**`invitations`** — undangan bergabung.
`id`, `management_id` FK, `email`, `role` (`personnel` | `finance`),
`token_hash` (SHA-256 dari token acak 64 karakter; token mentah hanya ada di
email), `status` (`pending` | `accepted` | `revoked` | `expired`),
`invited_by` FK users, `expires_at` (48 jam), `accepted_at` nullable,
timestamps.
Index: `token_hash` unique, (`management_id`, `email`, `status`).

**`invitation_bands`** — band + posisi yang dijanjikan undangan personel.
`id`, `invitation_id` FK cascade, `band_id` FK, `position`.
Saat undangan diterima dan disetujui, baris ini disalin menjadi
`band_members`.

### Perubahan tabel `users` bawaan

Tambah: `status` (`pending_verification` | `active` | `deactivated`) — atau
turunkan dari `email_verified_at` + kolom `deactivated_at`. Rekomendasi:
`deactivated_at` nullable saja; status aktif dihitung dari
`email_verified_at IS NOT NULL AND deactivated_at IS NULL`, ditambah status
keanggotaan. Email tetap unique global (satu akun per email, sesuai kebutuhan
"sistem menolak akun ganda").

## 3. Alur dan endpoint

Semua route web, grup `guest` untuk publik, `auth` + middleware keanggotaan
aktif untuk internal.

### A. Buat manajemen baru (R01–R04)

- `GET /daftar` — formulir "Buat manajemen baru" + petunjuk undangan.
- `POST /daftar` — validasi: nama manajemen wajib; nama manajer wajib; email
  format valid + unik (trim, lowercase); kata sandi 15–128 karakter,
  `confirmed`. Dalam satu transaksi: buat `managements`
  (`pending_verification`), `users`, `management_members`
  (role manager, status `pending_approval` → aktif setelah verifikasi;
  atau status khusus `pending_verification`). Kirim email verifikasi
  (tautan bertanda tangan Laravel, sekali pakai secara efektif karena
  setelah terverifikasi tautan tidak mengubah apa pun).
- `GET /verifikasi-email/{id}/{hash}` — aktifkan manajemen + keanggotaan
  manajer, arahkan ke login dengan pesan sukses, lalu tawarkan "Tambah Band"
  setelah login pertama.
- Kirim ulang verifikasi: `POST /verifikasi-email/kirim-ulang` dengan
  throttling, respons generik.

Anti pendaftaran ganda saat koneksi putus: email unik menjadi kunci
idempotensi — pengiriman ulang dengan email sama yang belum terverifikasi
menawarkan kirim ulang tautan, bukan membuat akun kedua. Data formulir
selain kata sandi dipertahankan (`old()`), kata sandi tidak pernah
dikembalikan ke halaman.

### B. Undangan (U01–U04)

- `POST /undangan` (manajer) — email, peran; untuk personel wajib ≥1 band
  milik manajemennya + posisi per band. Tolak bila email sudah anggota aktif
  manajemen ini. Buat token, simpan hash, kedaluwarsa 48 jam, kirim email.
  Mengirim ulang ke email+peran yang sama mencabut undangan pending lama.
- `GET /undangan/{token}` — validasi token (hash cocok, pending, belum
  kedaluwarsa); tampilkan nama manajemen, email tujuan, peran, band terkait.
  Token tidak valid/kedaluwarsa/terpakai → halaman penolakan generik.
- `POST /undangan/{token}` — nama lengkap + kata sandi 15–128 + konfirmasi.
  Buat user (email dari undangan, tidak bisa diubah; `email_verified_at`
  langsung terisi karena membuktikan kepemilikan email lewat tautan),
  keanggotaan `pending_approval`, undangan menjadi `accepted`.
  Tampilkan "Menunggu persetujuan manajer". Belum bisa login ke dasbor.
- `GET /permintaan-bergabung` (manajer) — daftar `pending_approval` di
  manajemennya saja.
- `POST /permintaan-bergabung/{member}/setujui` — aktifkan keanggotaan,
  salin `invitation_bands` → `band_members`, email notifikasi ke pemohon.
- `POST /permintaan-bergabung/{member}/tolak` — status `rejected`, email
  notifikasi. Akun user tetap ada tetapi tanpa keanggotaan aktif tidak bisa
  masuk; manajer dapat mengundang ulang email yang sama nanti.

### C. Login, logout, lupa kata sandi

- `GET /masuk`, `POST /masuk` — email di-trim; validasi format dengan pesan
  "Masukkan alamat email yang valid."; tombol tampil/sembunyi sandi;
  status "Memeriksa…" + cegah submit ganda di sisi klien.
- Kegagalan apa pun (sandi salah, email tidak ada, akun belum terverifikasi,
  menunggu persetujuan, ditolak, dinonaktifkan) → satu pesan generik:
  "Tidak dapat masuk. Periksa email dan kata sandi atau hubungi manajer."
  Email dipertahankan, sandi dikosongkan.
- Throttling: `RateLimiter` per email+IP (mis. 5 percobaan/menit, kunci
  bertingkat), mengikuti pola Breeze.
- Setelah login: regenerasi session ID; arahkan per peran (§5).
- `POST /keluar` — invalidate sesi + regenerasi token CSRF.
- Lupa kata sandi: pakai broker bawaan Laravel; respons selalu sama untuk
  semua email; tautan hanya terkirim ke akun aktif; token sekali pakai,
  kedaluwarsa 60 menit (konfigurasi `config/auth.php`).

### D. Penonaktifan akun

- Manajer menonaktifkan anggota → keanggotaan `deactivated` dan seluruh sesi
  user dihapus dari tabel `sessions`. Middleware memeriksa status
  keanggotaan pada setiap permintaan internal, sehingga sesi yang tersisa
  pun langsung ditolak.

## 4. Isolasi antar-manajemen (kritis)

Tiga lapis, semuanya di server:

1. **Konteks manajemen aktif** — setelah login, manajemen aktif ditentukan
   dari keanggotaan aktif user dan disimpan di sesi. Semua query data
   manajemen wajib melewati scope `forManagement($id)`.
2. **Route model binding ter-scope** — binding kustom memastikan model dari
   manajemen lain menghasilkan 404 (bukan 403, agar tidak membocorkan
   keberadaan data), termasuk tautan langsung.
3. **Policy per peran** — mis. hanya manajer mengelola undangan/persetujuan;
   personel hanya melihat penugasan dan honor sendiri; finance mengelola
   transaksi tanpa mengubah peran. Akses lintas peran ditolak tanpa
   menampilkan data.

Tidak ada `management_id` yang diterima dari input pengguna; selalu diturunkan
dari sesi.

## 5. Tujuan setelah login

| Peran | Route awal | Catatan |
| --- | --- | --- |
| Manajer | `/dasbor` ringkasan jadwal, pesanan, akun | Halaman ringkasan boleh placeholder bertahap; yang penting routing + aksesnya benar. |
| Personel | `/jadwal-saya` | Jadwal dari semua band yang diikuti (satu akun, banyak band). |
| Finance | `/keuangan` | Tagihan jatuh tempo dan pembayaran. |

Bila user kelak anggota beberapa manajemen: tampilkan pemilih manajemen
setelah login. Versi pertama: ambil keanggotaan aktif pertama; catat sebagai
keputusan terbuka (§8).

## 6. Tampilan

- Layout auth dua kolom di ≥1024px (kiri identitas uturn, kanan formulir),
  satu kolom di ponsel dengan nama uturn di atas formulir.
- Token warna Tailwind: latar `#161718`, panel `#222327`, teks `#F7F7F7`,
  aksen `#FF8533` dengan teks gelap pada tombol utama.
- Label di atas isian, error di bawah isian terkait (`aria-describedby`),
  penanda fokus keyboard yang terlihat, status akun dijelaskan dengan teks
  (bukan hanya warna).
- Komponen Blade bersama: `x-auth-layout`, `x-text-input`, `x-input-error`,
  `x-primary-button` agar halaman daftar/masuk/undangan/lupa sandi konsisten.

## 7. Keamanan

- Kata sandi: hash Argon2id/bcrypt bawaan Laravel; aturan 15–128 karakter
  termasuk spasi, tanpa kewajiban campuran karakter (selaras NIST SP 800-63B);
  cek terhadap daftar sandi bocor memakai rule `Password::uncompromised()`
  (opsional, butuh akses jaringan saat validasi).
- Token undangan & verifikasi: acak kriptografis, disimpan sebagai hash,
  sekali pakai, ada kedaluwarsa.
- Pesan generik untuk login gagal dan lupa kata sandi (anti enumerasi akun).
- CSRF di semua formulir, cookie sesi `httpOnly` + `SameSite=Lax`, HTTPS di
  produksi (`SESSION_SECURE_COOKIE=true`).
- Audit log minimal: siapa mengundang, menyetujui, menolak, menonaktifkan
  (tabel `activity_log` sederhana atau log terstruktur; putuskan di §8).

## 8. Keputusan terbuka (perlu jawaban Septi)

1. **Email pengirim**: layanan apa (SMTP biasa, Resend, SES, Mailgun)?
   Untuk pengembangan lokal cukup `MAIL_MAILER=log`.
2. **Satu user, banyak manajemen**: diizinkan sejak awal atau dibatasi satu?
   Skema di atas mengizinkan; UI pemilih menyusul.
3. **Posisi personel**: teks bebas atau daftar tetap (vokalis, gitaris, …)?
4. **Manajer tambahan**: bisakah manajer mengundang manajer lain, atau hanya
   personel/finance sesuai dokumen?
5. **Nama aplikasi**: `APP_NAME=uturn` sekalian diganti di `.env.example`?

## 9. Urutan pengerjaan

1. Migration + model + relasi + factory/seeder demo (1 manajemen, 2 band,
   3 peran) — fondasi dan data uji.
2. Register manajemen + verifikasi email + halaman auth (layout, warna).
3. Login/logout/lupa kata sandi + throttling + redirect per peran +
   halaman awal placeholder per peran.
4. Undangan: buat/kirim, terima, persetujuan/tolakan, kirim ulang,
   notifikasi email.
5. Middleware keanggotaan aktif, scope isolasi, policy peran,
   penonaktifan akun + pencabutan sesi.
6. Feature test sesuai skenario dokumen (§10), lalu push per tahap ke
   branch fitur dan Pull Request — atau langsung `main` bila Septi memilih.

## 10. Rencana pengujian (feature test, PostgreSQL `band_management_test`)

- Register valid → manajemen + manajer pending; setelah verifikasi → aktif
  dan bisa login; email ganda ditolak; sandi <15 karakter ditolak.
- Undangan: token valid menampilkan konteks yang benar; token kedaluwarsa/
  dicabut/terpakai ditolak; kirim ulang menggugurkan token lama.
- Persetujuan: sebelum disetujui tidak bisa masuk dasbor; setelah disetujui
  bisa; setelah ditolak tidak bisa; email notifikasi terkirim (fake mail).
- Login gagal: sandi salah, email tidak dikenal, akun nonaktif — pesan
  identik; throttling bekerja setelah percobaan berulang.
- Lintas band: personel di Band A+B melihat jadwal keduanya dengan satu
  akun; membuka route finance ditolak tanpa data.
- Isolasi manajemen: manajer A mengakses undangan/profil/band manajemen B
  lewat URL langsung → 404; tidak bisa menyetujui permintaan B.
- Akhir sesi: setelah logout halaman internal meminta login; akun yang
  dinonaktifkan manajer langsung kehilangan sesi aktifnya.
- Lupa kata sandi: respons sama untuk email terdaftar/tidak; token hanya
  berlaku sekali dan hanya untuk akun aktif.
