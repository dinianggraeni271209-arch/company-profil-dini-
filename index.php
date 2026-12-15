<?php
// ============================================
// Koneksi database (sesuaikan jika perlu)
// Default XAMPP: user "root", password kosong
// ============================================
$host = 'localhost';
$db   = 'company_profile';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Koneksi database gagal. Pastikan MySQL menyala dan database.sql sudah diimport.');
}

// Fungsi singkat untuk mencegah XSS
function e($teks) {
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

// ============================================
// Proses form kontak
// ============================================
$notif = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $isi   = trim($_POST['isi'] ?? '');

    if ($nama === '' || $email === '' || $isi === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email belum benar. Contoh: nama@email.com';
    } else {
        $stmt = $pdo->prepare('INSERT INTO pesan (nama, email, isi) VALUES (?, ?, ?)');
        $stmt->execute([$nama, $email, $isi]);
        $notif = 'Pesan terkirim. Kami akan membalas lewat email Anda.';
    }
}

// ============================================
// Ambil data dari database
// ============================================
$profil  = $pdo->query('SELECT * FROM profil LIMIT 1')->fetch();
$layanan = $pdo->query('SELECT * FROM layanan ORDER BY urutan')->fetchAll();
$tim     = $pdo->query('SELECT * FROM tim ORDER BY urutan')->fetchAll();
$misi    = array_filter(array_map('trim', explode('. ', $profil['misi'])));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($profil['nama_perusahaan']) ?> | Company Profile</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --kertas: #F6F8F7;
    --hutan: #12372F;
    --daun: #1F5A4C;
    --amber: #E8A33D;
    --teks: #1B2421;
    --redup: #5C6B66;
    --garis: #D9E1DE;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html { scroll-behavior: smooth; }
  body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: var(--teks); background: var(--kertas); line-height: 1.7; }
  a { color: inherit; }
  .wadah { width: min(1080px, 92%); margin: 0 auto; }
  :focus-visible { outline: 3px solid var(--amber); outline-offset: 3px; }

  /* Navigasi */
  header { position: sticky; top: 0; background: var(--kertas); border-bottom: 1px solid var(--garis); z-index: 10; }
  nav { display: flex; justify-content: space-between; align-items: center; padding: 14px 0; gap: 16px; flex-wrap: wrap; }
  .logo { font-weight: 800; text-decoration: none; color: var(--hutan); }
  nav ul { display: flex; gap: 22px; list-style: none; }
  nav ul a { text-decoration: none; font-weight: 500; color: var(--redup); }
  nav ul a:hover { color: var(--hutan); }

  /* Hero */
  .hero { background: var(--hutan); color: #fff; padding: 110px 0 100px; }
  .hero h1 { font-size: clamp(2.4rem, 6vw, 4.6rem); line-height: 1.05; font-weight: 800; max-width: 14ch; letter-spacing: -0.02em; }
  .hero p { margin-top: 24px; font-size: 1.15rem; max-width: 46ch; color: #C9DAD4; }
  .tombol { display: inline-block; margin-top: 36px; padding: 14px 28px; background: var(--amber); color: var(--hutan); font-weight: 700; text-decoration: none; border-radius: 6px; border: 0; font: inherit; font-weight: 700; cursor: pointer; }
  .tombol:hover { background: #F2B55A; }
  .sejak { margin-top: 56px; color: #9DB8AF; font-size: .95rem; }

  /* Seksi umum */
  section { padding: 88px 0; }
  h2 { font-size: clamp(1.6rem, 3.2vw, 2.3rem); color: var(--hutan); line-height: 1.2; margin-bottom: 28px; }
  .dua-kolom { display: grid; grid-template-columns: 1fr 1fr; gap: 56px; }
  .redup { color: var(--redup); max-width: 60ch; }

  /* Tentang: visi misi */
  .visi-misi { border-left: 4px solid var(--amber); padding-left: 24px; }
  .visi-misi h3 { color: var(--daun); margin-bottom: 6px; }
  .visi-misi p, .visi-misi li { color: var(--redup); }
  .visi-misi ul { padding-left: 18px; margin-bottom: 24px; }

  /* Layanan */
  #layanan { background: #fff; border-block: 1px solid var(--garis); }
  .daftar-layanan { display: grid; grid-template-columns: repeat(2, 1fr); gap: 0 56px; }
  .layanan-item { padding: 24px 0; border-top: 1px solid var(--garis); }
  .layanan-item h3 { color: var(--hutan); margin-bottom: 6px; }
  .layanan-item p { color: var(--redup); }

  /* Tim */
  .daftar-tim { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px; }
  .anggota .foto { aspect-ratio: 1; background: var(--daun); color: #fff; display: grid; place-items: center; font-size: 2.6rem; font-weight: 800; border-radius: 6px; margin-bottom: 12px; }
  .anggota:nth-child(even) .foto { background: var(--hutan); }
  .anggota strong { display: block; }
  .anggota span { color: var(--redup); font-size: .95rem; }

  /* Kontak */
  #kontak { background: var(--hutan); color: #fff; }
  #kontak h2 { color: #fff; }
  .info-kontak p { color: #C9DAD4; margin-bottom: 14px; }
  .info-kontak strong { color: #fff; display: block; }
  form label { display: block; font-weight: 500; margin: 0 0 6px; }
  form input, form textarea { width: 100%; padding: 12px 14px; border: 1px solid #3C6B5E; border-radius: 6px; background: #0E2D26; color: #fff; font: inherit; margin-bottom: 18px; }
  form textarea { min-height: 130px; resize: vertical; }
  .notif, .galat { padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; }
  .notif { background: #D8F0E4; color: #0E3B2A; }
  .galat { background: #FBE3DC; color: #7A2412; }

  footer { padding: 24px 0; text-align: center; color: var(--redup); font-size: .9rem; }

  @media (max-width: 760px) {
    .dua-kolom, .daftar-layanan { grid-template-columns: 1fr; gap: 32px; }
    .hero { padding: 72px 0; }
    section { padding: 64px 0; }
  }
  @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
</style>
</head>
<body>

<header>
  <div class="wadah">
    <nav aria-label="Menu utama">
      <a class="logo" href="#"><?= e($profil['nama_perusahaan']) ?></a>
      <ul>
        <li><a href="#tentang">Tentang</a></li>
        <li><a href="#layanan">Layanan</a></li>
        <li><a href="#tim">Tim</a></li>
        <li><a href="#kontak">Kontak</a></li>
      </ul>
    </nav>
  </div>
</header>

<main>
  <div class="hero">
    <div class="wadah">
      <h1><?= e($profil['nama_perusahaan']) ?></h1>
      <p><?= e($profil['tagline']) ?></p>
      <a class="tombol" href="#kontak">Hubungi kami</a>
      <p class="sejak">Melayani klien sejak <?= e($profil['tahun_berdiri']) ?></p>
    </div>
  </div>

  <section id="tentang">
    <div class="wadah dua-kolom">
      <div>
        <h2>Tentang perusahaan</h2>
        <p class="redup"><?= e($profil['tentang']) ?></p>
      </div>
      <div class="visi-misi">
        <h3>Visi</h3>
        <p style="margin-bottom:24px"><?= e($profil['visi']) ?></p>
        <h3>Misi</h3>
        <ul>
          <?php foreach ($misi as $m): ?>
            <li><?= e(rtrim($m, '.')) ?>.</li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </section>

  <section id="layanan">
    <div class="wadah">
      <h2>Layanan kami</h2>
      <div class="daftar-layanan">
        <?php foreach ($layanan as $l): ?>
          <div class="layanan-item">
            <h3><?= e($l['nama']) ?></h3>
            <p><?= e($l['deskripsi']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="tim">
    <div class="wadah">
      <h2>Tim kami</h2>
      <div class="daftar-tim">
        <?php foreach ($tim as $t): ?>
          <div class="anggota">
            <div class="foto" aria-hidden="true"><?= e(mb_substr($t['nama'], 0, 1)) ?></div>
            <strong><?= e($t['nama']) ?></strong>
            <span><?= e($t['jabatan']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="kontak">
    <div class="wadah dua-kolom">
      <div class="info-kontak">
        <h2>Hubungi kami</h2>
        <p><strong>Alamat</strong><?= e($profil['cimaung']) ?></p>
        <p><strong>Email</strong><?= e($profil['dinianggraeni271209@gmail.com']) ?></p>
        <p><strong>Telepon</strong><?= e($profil['083857159831']) ?></p>
      </div>
      <form method="post" action="#kontak">
        <?php if ($notif): ?><div class="notif" role="status"><?= e($notif) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="galat" role="alert"><?= e($error) ?></div><?php endif; ?>
        <label for="nama">Nama</label>
        <input type="text" id="nama" name="nama" required>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>
        <label for="isi">Pesan</label>
        <textarea id="isi" name="isi" required></textarea>
        <button class="tombol" type="submit" style="margin-top:0">Kirim pesan</button>
      </form>
    </div>
  </section>
</main>

<footer>
  &copy; <?= date('Y') ?> <?= e($profil['perusahaan_dini']) ?>. Hak cipta dilindungi.
</footer>

</body>
</html>
