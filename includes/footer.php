</main>
<?= fade_script() ?>
<?php if (empty($hideFooter)): ?>
<div class="footer-wrap">
<footer class="footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <a class="brand text-decoration-none mb-2" href="<?= url('index.php') ?>"><img src="<?= url('assets/images/logo.png') ?>" alt="MindCare" height="38" style="height:38px;width:auto" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>MindCare</span></a>
        <p class="mt-2 mb-0">Platform edukasi dan refleksi kesehatan mental untuk membantu kamu mengenali emosi dan merawat dirimu. Bukan pengganti layanan profesional.</p>
      </div>
      <div class="col-6 col-lg-2"><h6>Navigasi</h6><ul>
        <li><a href="<?= url('index.php') ?>">Beranda</a></li><li><a href="<?= url('index.php#tentang') ?>">Tentang</a></li>
        <li><a href="<?= url('index.php#artikel-terbaru') ?>">Artikel</a></li><li><a href="<?= url('index.php#konselor') ?>">Konselor</a></li>
        <li><a href="<?= url('index.php#fitur-utama') ?>">Cek Kondisi</a></li><li><a href="<?= url('dashboard.php') ?>">Dashboard</a></li></ul></div>
      <div class="col-6 col-lg-2"><h6>Layanan</h6><ul>
        <li><a href="<?= url('mood-tracker.php') ?>">Mood Tracker</a></li><li><a href="<?= url('journal.php') ?>">Jurnal Harian</a></li><li><a href="<?= url('counselors.php') ?>">Informasi Konselor</a></li></ul></div>
      <div class="col-lg-4"><h6>Kontak</h6><ul>
        <li><i class="bi bi-envelope me-1"></i><?= e(setting('admin_email', '-')) ?></li>
        <?php if (setting('admin_phone')): ?><li><i class="bi bi-telephone me-1"></i><?= e(setting('admin_phone')) ?></li><?php endif; ?>
        <li><a href="<?= url('contact.php') ?>">Kirim pesan ke admin</a></li>
        <li><a href="<?= url('about.php#priv') ?>">Kebijakan Privasi</a></li><li><a href="<?= url('about.php#terms') ?>">Syarat Penggunaan</a></li></ul></div>
    </div>
    <div class="footer-bottom text-center small">&copy; <?= date('Y') ?> MindCare. Seluruh hak cipta dilindungi.</div>
  </div>
</footer>
</div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Menu akun: di desktop dipindah sementara ke <body> (efek blur kaca) dan diposisikan manual di bawah avatar,
// karena Bootstrap mematikan Popper untuk dropdown di dalam navbar.
(function(){var dd=document.querySelector('.nav-user-dd');if(!dd)return;
var btn=dd.querySelector('[data-bs-toggle="dropdown"]'),menu=dd.querySelector('.dropdown-menu'),mq=matchMedia('(min-width:992px)');
function place(){var r=btn.getBoundingClientRect(),s=menu.style;s.position='fixed';s.top=(r.bottom+10)+'px';s.right=(document.documentElement.clientWidth-r.right)+'px';s.left='auto';s.bottom='auto';s.margin='0';s.transform='none';}
function onResize(){if(menu.classList.contains('show')){if(mq.matches)place();else bootstrap.Dropdown.getOrCreateInstance(btn).hide();}}
dd.addEventListener('show.bs.dropdown',function(){if(mq.matches){document.body.appendChild(menu);place();window.addEventListener('resize',onResize);}});
dd.addEventListener('hidden.bs.dropdown',function(){window.removeEventListener('resize',onResize);if(menu.parentNode!==dd)dd.appendChild(menu);menu.removeAttribute('style');});})();
document.querySelectorAll('[data-toggle-pw]').forEach(b=>b.addEventListener('click',()=>{
  const i=document.querySelector(b.dataset.togglePw); i.type=i.type==='password'?'text':'password';
}));
try{ if(location.hash){ const el=document.querySelector(location.hash+'.collapse'); if(el) bootstrap.Collapse.getOrCreateInstance(el).show(); } }catch(e){}
</script>
</body></html>
