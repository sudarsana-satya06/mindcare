<meta name="color-scheme" content="light dark">
<script>
/* Terapkan tema SEBELUM halaman dirender (mencegah kilatan). Prioritas: pilihan tersimpan > preferensi sistem > terang */
(function(){var t=null;try{t=localStorage.getItem('mindcare-theme')}catch(e){}
if(t!=='dark'&&t!=='light'){t=(window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';}
var r=document.documentElement;r.setAttribute('data-theme',t);r.setAttribute('data-bs-theme',t);})();
</script>
