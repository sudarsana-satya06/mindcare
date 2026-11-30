<?php
$pageTitle = 'Tentang MindCare';
require_once __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/header.php';
?>
<!-- Halaman Tentang: isi bagian Tentang & Tujuan dari Beranda + Visi/Misi, Fitur, Kebijakan (satu desain) -->
<section class="about-section about-page anchor" aria-labelledby="tentang-judul">
  <div class="container">

    <div class="about-head">
      <a class="btn btn-outline-primary btn-sm about-back" href="<?= url('index.php#tentang') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Beranda</a>
      <h1 class="about-kicker about-title-lg about-title-center mb-0" id="tentang-judul">Tentang MindCare</h1>
    </div>

    <!-- Pengertian: teks di tengah -->
    <div class="about-block about-center">
      <div class="about-body about-body-center mx-auto text-center">
        <p class="about-lead mb-3"><strong class="hl-blue">MindCare</strong> adalah website layanan <span class="hl-blue fw-semibold">kesehatan mental</span> yang ditujukan untuk <span class="hl-blue fw-semibold">remaja</span>. Website ini bertujuan membantu <span class="hl-blue fw-semibold">remaja</span> memahami dan menjaga <span class="hl-blue fw-semibold">kesehatan mental</span> melalui informasi seputar kesehatan mental remaja serta layanan yang menghubungkan pengguna dengan <span class="hl-blue fw-semibold">konselor-konselor terpercaya</span>.</p>
        <p class="small text-secondary mb-0">MindCare bukan pengganti psikolog, psikiater, atau tenaga kesehatan profesional.</p>
      </div>
    </div>

    <!-- Tujuan: judul & enam tujuan dalam dua kolom -->
    <div class="about-block about-center about-goals" id="tujuan">
      <h2 class="about-kicker about-title-lg text-center">Tujuan MindCare</h2>
      <div class="goal-split">
          <ol class="goal-list list-unstyled mb-0">
            <li class="goal-item"><span class="goal-no">01</span><span class="goal-title">Meningkatkan <span class="hl-blue">kesadaran kesehatan mental</span></span></li>
            <li class="goal-item"><span class="goal-no">02</span><span class="goal-title">Menyediakan <span class="hl-blue">ruang untuk bercerita</span></span></li>
            <li class="goal-item"><span class="goal-no">03</span><span class="goal-title">Membantu mengenali <span class="hl-blue">kondisi emosional</span></span></li>
          </ol>
          <ol class="goal-list list-unstyled mb-0">
            <li class="goal-item"><span class="goal-no">04</span><span class="goal-title">Memberikan <span class="hl-blue">edukasi kesehatan mental</span></span></li>
            <li class="goal-item"><span class="goal-no">05</span><span class="goal-title"><span class="hl-blue">Mengurangi stigma</span> terhadap kesehatan mental</span></li>
            <li class="goal-item"><span class="goal-no">06</span><span class="goal-title">Mempermudah <span class="hl-blue">akses terhadap dukungan</span></span></li>
          </ol>
        </div>
    </div>

  </div>
</section>

<!-- Bagian berlatar kuning: Visi & Misi (kartu tetap putih) -->
<section class="about-section about-section-yellow anchor" aria-label="Visi dan Misi">
  <div class="container">

    <!-- Visi (kartu, kiri) + Misi (daftar bernomor, kanan) -->
    <div class="row g-4 align-items-stretch justify-content-center about-block about-vm" id="visi-misi">
      <div class="col-md-6">
        <div class="about-card about-card-white vm-card h-100">
          <i class="bi bi-eye vm-mark" aria-hidden="true"></i>
          <div class="vm-head"><span class="vm-ic vm-ic-blue" aria-hidden="true"><i class="bi bi-eye-fill"></i></span><h2 class="about-kicker mb-0">Visi</h2></div>
          <p class="about-vision mb-0">Menjadi ruang yang aman dan ramah bagi setiap orang untuk <span class="hl-blue">mengenali perasaan</span> dan merawat kesehatan mentalnya.</p>
        </div>
      </div>
      <div class="col-md-6">
        <div class="about-card about-card-white vm-card h-100">
          <i class="bi bi-flag vm-mark" aria-hidden="true"></i>
          <div class="vm-head"><span class="vm-ic vm-ic-yellow" aria-hidden="true"><i class="bi bi-rocket-takeoff-fill"></i></span><h2 class="about-kicker mb-0">Misi</h2></div>
          <ol class="goal-list list-unstyled mb-0">
          <li class="goal-item"><span class="goal-no">01</span><span class="goal-title">Menyediakan <span class="hl-blue">informasi yang edukatif</span> dan tidak menghakimi.</span></li>
          <li class="goal-item"><span class="goal-no">02</span><span class="goal-title">Memudahkan pencatatan <span class="hl-blue">suasana hati dan jurnal pribadi</span>.</span></li>
          <li class="goal-item"><span class="goal-no">03</span><span class="goal-title">Mempermudah <span class="hl-blue">akses informasi kontak profesional</span>.</span></li>
          <li class="goal-item"><span class="goal-no">04</span><span class="goal-title">Menjaga <span class="hl-blue">privasi data</span> pengguna.</span></li>
        </ol>
        </div>
      </div>
    </div>

  </div>
</section>

<!-- Bagian berlatar putih: Penting + Fitur, Kebijakan & Ketentuan -->
<section class="about-section about-section-white anchor" aria-label="Fitur, kebijakan, dan ketentuan">
  <div class="container">

    <!-- Catatan penting (kartu, kiri) + Fitur (daftar bernomor, kanan) -->
    <div class="row g-4 g-lg-5 align-items-stretch about-block" id="fitur">
      <div class="col-md-5">
        <div class="about-card about-card-yellow about-hover vm-card h-100">
          <i class="bi bi-shield-exclamation vm-mark" aria-hidden="true"></i>
          <div class="vm-head"><span class="vm-ic vm-ic-white" aria-hidden="true"><i class="bi bi-shield-exclamation"></i></span><h2 class="about-kicker mb-0">Penting</h2></div>
          <p class="about-vision mb-0">MindCare adalah platform edukasi dan refleksi diri. MindCare <span class="hl-blue">bukan</span> pengganti diagnosis atau penanganan oleh tenaga profesional.</p>
        </div>
      </div>
      <div class="col-md-7">
        <h2 class="about-kicker">Fitur</h2>
        <ol class="goal-list list-unstyled mb-0">
          <li class="goal-item"><span class="goal-no">01</span><span class="goal-title"><span class="hl-blue">Artikel</span> — bacaan seputar kesehatan mental.</span></li>
          <li class="goal-item"><span class="goal-no">02</span><span class="goal-title"><span class="hl-blue">Cek Kondisi</span> — alat refleksi, bukan diagnosis.</span></li>
          <li class="goal-item"><span class="goal-no">03</span><span class="goal-title"><span class="hl-blue">Mood Tracker</span> — catat dan lihat pola suasana hati.</span></li>
          <li class="goal-item"><span class="goal-no">04</span><span class="goal-title"><span class="hl-blue">Jurnal Harian</span> — catatan pribadi yang hanya bisa dibaca pemiliknya.</span></li>
          <li class="goal-item"><span class="goal-no">05</span><span class="goal-title"><span class="hl-blue">Informasi Konselor &amp; Chat</span> — profil, kontak, dan ruang chat langsung dengan konselor.</span></li>
        </ol>
      </div>
    </div>

    <!-- Kebijakan Privasi & Syarat Penggunaan -->
    <div class="about-block about-legal" id="kebijakan">
      <h2 class="about-kicker about-title-lg text-center">Kebijakan &amp; Ketentuan</h2>
      <div class="about-acc" id="legal">
        <div class="about-acc-item">
          <h3 class="about-acc-head"><button class="about-acc-btn" type="button" data-bs-toggle="collapse" data-bs-target="#priv" aria-expanded="false" aria-controls="priv"><span>Kebijakan Privasi</span><i class="bi bi-chevron-down" aria-hidden="true"></i></button></h3>
          <div id="priv" class="collapse" data-bs-parent="#legal"><div class="about-acc-body">
            <p class="about-draft">Draf — tinjau dan sesuaikan dengan UU Perlindungan Data Pribadi (UU No. 27 Tahun 2022) sebelum publikasi.</p>
            <ul class="about-bullets">
              <li>Data yang kami simpan: nama, email, username, password (dalam bentuk hash), serta catatan mood dan jurnal yang kamu buat.</li>
              <li>Jurnal dan catatan mood bersifat pribadi. Admin tidak membaca isinya; admin hanya melihat statistik agregat.</li>
              <li>Hasil Cek Kondisi hanya disimpan jika kamu menyetujuinya.</li>
              <li>Chat dengan konselor hanya dapat dibaca olehmu dan konselor yang kamu hubungi. Admin tidak membaca isi chat, dan konselor hanya melihat username-mu.</li>
              <li>Gambar yang dikirim lewat chat disimpan di folder tertutup dan hanya dapat dibuka oleh dua pihak dalam percakapan; data lokasi (EXIF) pada gambar dihapus otomatis.</li>
              <li>Notifikasi email bersifat pilihan (nonaktif secara bawaan) dan tidak memuat isi pesan.</li>
              <li>Kamu dapat menghapus percakapan kapan saja; pesan dan gambar ikut hilang dari sisi konselor.</li>
              <li>Kamu dapat melihat, mengubah, dan menghapus datamu, termasuk menghapus akun.</li>
              <li>Kami tidak menjual atau membagikan datamu kepada pihak ketiga.</li>
            </ul></div></div>
        </div>
        <div class="about-acc-item">
          <h3 class="about-acc-head"><button class="about-acc-btn" type="button" data-bs-toggle="collapse" data-bs-target="#terms" aria-expanded="false" aria-controls="terms"><span>Syarat Penggunaan</span><i class="bi bi-chevron-down" aria-hidden="true"></i></button></h3>
          <div id="terms" class="collapse" data-bs-parent="#legal"><div class="about-acc-body">
            <p class="about-draft">Draf — tinjau sebelum publikasi.</p>
            <ul class="about-bullets">
              <li>Layanan ini bersifat informasi dan edukasi, bukan layanan medis atau psikologis.</li>
              <li>Dalam keadaan darurat, hubungi layanan darurat setempat.</li>
              <li>Chat bukan layanan darurat dan bukan pengganti penanganan profesional. Gunakan chat dengan sopan dan jangan membagikan data pribadi yang tidak perlu.</li>
              <li>Pengguna bertanggung jawab menjaga kerahasiaan akunnya.</li>
              <li>Akun yang menyalahgunakan layanan dapat dinonaktifkan.</li>
            </ul></div></div>
        </div>
      </div>
      <p class="about-contact">Pertanyaan? <a href="<?= url('contact.php') ?>">Hubungi admin</a> di <?= e(setting('admin_email')) ?>.</p>
    </div>

  </div>
</section>
<script>
// Tautan footer (#priv / #terms) tetap membuka bagian yang dituju meski akordeon default tertutup
document.addEventListener('DOMContentLoaded',function(){
  var id=location.hash.slice(1);
  if(id!=='priv'&&id!=='terms')return;
  var el=document.getElementById(id);
  if(!el||!window.bootstrap)return;
  bootstrap.Collapse.getOrCreateInstance(el,{toggle:false}).show();
  setTimeout(function(){el.scrollIntoView({block:'center'});},120);
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
