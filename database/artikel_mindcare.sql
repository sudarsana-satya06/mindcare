-- ============================================================
-- MindCare: 12 artikel kesehatan mental (asli, menggantikan data DEMO)
-- Cara import (database sudah ada):
--   mysql -u root mindcare < database/artikel_mindcare.sql
-- Atau lewat phpMyAdmin: pilih database mindcare > Import.
-- Aman diimpor berulang (memakai ON DUPLICATE KEY UPDATE pada slug).
--
-- Kategori (article_categories):
--   1 Kesehatan Mental Remaja | 2 Stres dan Kecemasan | 3 Pengelolaan Emosi
--   4 Kepercayaan Diri        | 5 Hubungan Sosial     | 6 Perawatan Diri
-- Paragraf dipisah baris kosong. Baris terakhir "Sumber:" ditampilkan
-- otomatis sebagai kotak sumber oleh article-detail.php.
-- ============================================================

SET NAMES utf8mb4;

-- Hapus artikel DEMO bawaan
DELETE FROM articles WHERE slug LIKE 'demo-%';

INSERT INTO articles (category_id, title, slug, summary, content, status, published_at) VALUES

-- 1
(2, 'Mengenal Stres dan Cara Menghadapinya', 'mengenal-stres-dan-cara-menghadapinya',
'Stres adalah reaksi alami tubuh dan pikiran saat menghadapi tekanan. Kenali tandanya dan cara sederhana untuk mengatasinya.',
'Stres adalah reaksi alami tubuh dan pikiran ketika seseorang menghadapi tekanan, masalah, atau situasi yang dianggap sulit. Stres dapat dialami oleh siapa saja, termasuk remaja. Pada masa remaja, tekanan sering kali muncul akibat tugas sekolah yang menumpuk, ujian, masalah pertemanan, konflik keluarga, serta tuntutan untuk mendapatkan prestasi yang baik.

Ketika mengalami stres, seseorang dapat merasakan berbagai perubahan, baik secara fisik maupun emosional. Beberapa tanda stres yang umum terjadi adalah mudah marah, merasa gelisah, sulit berkonsentrasi, sakit kepala, kelelahan, dan gangguan tidur. Stres dalam jumlah tertentu merupakan respons yang wajar dan terkadang dapat mendorong seseorang untuk menyelesaikan tanggung jawabnya. Namun, stres yang berlangsung terlalu lama dapat memengaruhi kesehatan fisik, mental, dan aktivitas sehari-hari.

Untuk mengatasi stres, remaja dapat memulai dengan mengatur waktu belajar dan istirahat secara seimbang. Membuat jadwal kegiatan, mengerjakan tugas secara bertahap, melakukan olahraga ringan, serta meluangkan waktu untuk hobi dapat membantu mengurangi tekanan. Selain itu, berbagi cerita dengan keluarga, sahabat, atau orang yang dipercaya juga dapat membuat perasaan menjadi lebih lega.

Hal yang perlu dipahami adalah setiap orang memiliki cara yang berbeda dalam menghadapi stres. Remaja tidak perlu memaksakan diri untuk menyelesaikan semua masalah sekaligus. Jika stres semakin berat, berlangsung lama, atau mengganggu aktivitas sehari-hari, berkonsultasi dengan konselor maupun tenaga kesehatan mental dapat menjadi langkah yang tepat.

Sumber: Kementerian Kesehatan RI
https://keslan.kemkes.go.id/view_artikel/1722/bagaimana-cara-mengatasi-stres',
'published', NOW()),

-- 2
(1, 'Mengenal Perubahan Emosi di Masa Remaja', 'mengenal-perubahan-emosi-di-masa-remaja',
'Perubahan suasana hati di masa remaja adalah bagian dari perkembangan yang wajar. Pahami emosimu agar bisa merespons dengan tepat.',
'Masa remaja merupakan masa peralihan dari anak-anak menuju dewasa yang ditandai dengan berbagai perubahan fisik, mental, dan emosional. Pada tahap perkembangan ini, remaja mulai membentuk identitas diri, mengenal lingkungan sosial yang lebih luas, serta belajar menghadapi berbagai tanggung jawab. Perubahan hormon, perkembangan otak, dan pengalaman kehidupan sehari-hari dapat memengaruhi suasana hati.

Remaja terkadang mengalami perubahan emosi dalam waktu yang berdekatan. Misalnya, merasa bahagia ketika berkumpul dengan teman, kemudian merasa sedih karena mengalami kesalahpahaman atau kecewa akibat hasil ujian. Perubahan emosi tersebut merupakan bagian dari perkembangan yang wajar. Namun, penting bagi remaja untuk memahami perasaannya agar mampu memberikan respons yang tepat terhadap berbagai situasi.

Kemampuan mengelola emosi dapat membantu remaja membangun hubungan yang sehat dengan keluarga, teman, dan lingkungan sekitarnya. Ketika merasa marah atau kecewa, remaja sebaiknya memberikan waktu kepada diri sendiri untuk menenangkan pikiran sebelum mengambil keputusan. Menuliskan perasaan dalam buku harian, mendengarkan musik, atau berbicara dengan orang yang dipercaya dapat menjadi cara sederhana untuk memahami emosi.

Selain itu, remaja perlu menyadari bahwa merasakan kesedihan, ketakutan, atau kemarahan bukanlah sesuatu yang salah. Semua emosi memiliki peran dalam membantu seseorang memahami pengalaman hidupnya. Hal yang paling penting adalah belajar mengekspresikan perasaan dengan cara yang sehat tanpa menyakiti diri sendiri maupun orang lain.

Sumber: Halodoc
https://www.halodoc.com/artikel/5-permasalahan-psikologis-yang-kerap-dialami-remaja',
'published', NOW() - INTERVAL 1 DAY),

-- 3
(2, 'Tarik Napas Dalam untuk Menenangkan Diri', 'tarik-napas-dalam-untuk-menenangkan-diri',
'Latihan pernapasan perlahan adalah cara sederhana untuk meredakan cemas, gugup, dan tegang kapan saja tanpa alat khusus.',
'Ketika seseorang merasa cemas, takut, gugup, atau stres, tubuh biasanya memberikan respons tertentu, seperti detak jantung menjadi lebih cepat, otot terasa tegang, dan pernapasan menjadi tidak teratur. Kondisi ini merupakan respons alami tubuh terhadap situasi yang dianggap menegangkan. Salah satu cara sederhana yang dapat dilakukan untuk membantu menenangkan diri adalah latihan pernapasan secara perlahan.

Latihan pernapasan dapat membantu seseorang mengalihkan perhatian dari pikiran yang mengganggu dan memberikan kesempatan bagi tubuh untuk lebih rileks. Teknik ini dapat dilakukan di berbagai tempat, seperti di rumah, sekolah, atau sebelum menghadapi situasi yang menegangkan. Latihan pernapasan juga tidak membutuhkan peralatan khusus sehingga mudah diterapkan dalam kehidupan sehari-hari.

Cara melakukannya adalah dengan duduk dalam posisi yang nyaman, merilekskan bahu, kemudian menarik napas secara perlahan melalui hidung. Setelah itu, embuskan napas dengan lembut melalui mulut. Ulangi beberapa kali dengan ritme yang terasa nyaman tanpa memaksakan diri atau menahan napas terlalu lama. Selama latihan, cobalah memusatkan perhatian pada aliran napas.

Remaja dapat menggunakan teknik ini ketika merasa gugup sebelum presentasi, menghadapi ujian, atau mengalami tekanan emosional. Meskipun latihan pernapasan tidak selalu menyelesaikan penyebab stres, teknik ini dapat membantu seseorang merasa lebih tenang sehingga mampu memikirkan langkah selanjutnya dengan lebih baik.

Sumber: Alodokter
https://www.alodokter.com/box-breathing-teknik-pernapasan-untuk-mengatasi-stres',
'published', NOW() - INTERVAL 2 DAY),

-- 4
(3, 'Menamai Perasaan Itu Penting', 'menamai-perasaan-itu-penting',
'Mengenali dan menamai perasaan adalah langkah awal menjaga kesehatan mental dan membantu orang lain memahami keadaanmu.',
'Setiap manusia memiliki berbagai macam perasaan, seperti bahagia, sedih, marah, kecewa, takut, malu, dan cemas. Namun, tidak semua orang dapat langsung memahami emosi yang sedang dialaminya. Terkadang seseorang hanya merasa tidak nyaman tanpa mengetahui penyebabnya. Oleh karena itu, mengenali dan memberikan nama pada perasaan merupakan salah satu langkah penting dalam menjaga kesehatan mental.

Menamai perasaan berarti mencoba memahami emosi yang muncul dalam diri. Sebagai contoh, ketika mendapatkan nilai ujian yang rendah, seorang remaja mungkin merasa sedih, kecewa, atau takut mengecewakan orang tua. Dengan mengenali emosi tersebut secara lebih jelas, remaja dapat memahami alasan di balik perasaannya dan menentukan cara yang tepat untuk menghadapinya.

Kemampuan mengenali perasaan juga dapat membantu seseorang berkomunikasi dengan lebih baik. Daripada hanya mengatakan bahwa dirinya sedang tidak baik-baik saja, remaja dapat mencoba menjelaskan bahwa dirinya sedang kecewa, khawatir, atau membutuhkan waktu untuk menenangkan diri. Hal ini dapat memudahkan orang lain dalam memahami keadaan dan memberikan dukungan.

Untuk melatih kemampuan ini, remaja dapat membiasakan diri bertanya, "Apa yang sedang aku rasakan hari ini?" atau "Apa yang membuatku merasa seperti ini?" Menuliskan pengalaman dan perasaan dalam buku harian juga dapat membantu mengenali pola emosi. Perlu diingat bahwa tidak ada perasaan yang salah untuk dirasakan. Yang terpenting adalah bagaimana seseorang memahami dan mengelolanya secara sehat.

Sumber: Ayo Sehat – Kementerian Kesehatan RI
https://ayosehat.kemkes.go.id/pentingnya-kesehatan-mental-bagi-remaja',
'published', NOW() - INTERVAL 3 DAY),

-- 5
(4, 'Berhenti Membandingkan Diri dengan Orang Lain', 'berhenti-membandingkan-diri-dengan-orang-lain',
'Membandingkan diri secara berlebihan dapat menurunkan rasa percaya diri. Belajarlah fokus pada perkembangan dirimu sendiri.',
'Membandingkan diri dengan orang lain merupakan kebiasaan yang cukup sering terjadi, terutama pada masa remaja. Lingkungan sekolah, pertemanan, keluarga, dan media sosial terkadang membuat seseorang merasa harus memiliki kemampuan, prestasi, atau kehidupan yang sama seperti orang lain. Tanpa disadari, kebiasaan ini dapat memengaruhi cara seseorang memandang dirinya sendiri.

Membandingkan diri secara berlebihan dapat menimbulkan perasaan tidak percaya diri, iri hati, kecewa, dan merasa kurang berharga. Misalnya, seorang remaja merasa sedih karena temannya mendapatkan nilai lebih tinggi atau memiliki lebih banyak pencapaian. Padahal, setiap individu mempunyai kemampuan, kesempatan, pengalaman, dan proses perkembangan yang berbeda.

Salah satu cara mengurangi kebiasaan tersebut adalah dengan lebih berfokus pada perkembangan diri sendiri. Remaja dapat mulai menghargai pencapaian kecil, mengenali kemampuan yang dimiliki, serta menetapkan tujuan berdasarkan kebutuhan dan minat pribadi. Keberhasilan orang lain dapat dijadikan inspirasi untuk belajar, bukan sebagai ukuran untuk menentukan nilai diri.

Selain itu, penggunaan media sosial juga perlu diperhatikan. Konten yang ditampilkan di media sosial sering kali hanya memperlihatkan sebagian kecil dari kehidupan seseorang. Oleh karena itu, remaja tidak perlu menganggap kehidupan orang lain selalu lebih baik. Belajar menerima diri sendiri dan menghargai proses perkembangan pribadi dapat membantu membangun rasa percaya diri yang lebih sehat.

Sumber: Hello Sehat
https://hellosehat.com/mental/stres/penyebab-membandingkan-diri-dengan-orang-lain/',
'published', NOW() - INTERVAL 4 DAY),

-- 6
(5, 'Cara Bercerita kepada Teman yang Dipercaya', 'cara-bercerita-kepada-teman-yang-dipercaya',
'Berbagi cerita dapat meringankan beban pikiran. Ketahui cara memulai percakapan dan memilih teman yang tepat untuk didengarkan.',
'Menghadapi masalah sendirian terkadang dapat membuat seseorang merasa semakin terbebani. Pada masa remaja, berbagai persoalan seperti tekanan sekolah, konflik keluarga, masalah pertemanan, atau rasa tidak percaya diri dapat memengaruhi kondisi emosional. Salah satu cara yang dapat membantu meringankan beban pikiran adalah berbagi cerita dengan seseorang yang dipercaya.

Bercerita kepada teman dapat memberikan kesempatan untuk mengungkapkan perasaan yang selama ini dipendam. Ketika seseorang merasa didengarkan dan dipahami, ia dapat memperoleh dukungan emosional serta melihat permasalahan dari sudut pandang yang berbeda. Namun, penting untuk memilih teman yang mampu mendengarkan dengan baik, menghargai perasaan, dan menjaga privasi.

Memulai percakapan tidak harus menggunakan kalimat yang rumit. Remaja dapat mengatakan, "Aku sedang punya masalah, boleh aku cerita?" atau "Aku lagi merasa sedih dan butuh teman untuk mendengarkan." Ketika bercerita, tidak perlu menjelaskan seluruh masalah sekaligus. Sampaikan hal-hal yang dirasa nyaman untuk dibagikan dan jelaskan apakah hanya membutuhkan pendengar atau juga menginginkan saran.

Selain belajar bercerita, remaja juga perlu memahami cara menjadi pendengar yang baik bagi orang lain. Mendengarkan tanpa menghakimi, tidak meremehkan perasaan, serta memberikan dukungan sederhana merupakan bentuk kepedulian yang berarti. Apabila masalah yang dihadapi cukup berat, bantuan dari orang tua, guru BK, konselor, atau tenaga profesional tetap penting untuk dipertimbangkan.

Sumber: Unit Pelayanan Kesehatan Kementerian Kesehatan RI
https://upk.kemkes.go.id/new/menjaga-kesehatan-remaja-di-tengah-perubahan-fisik-tekanan-sosial-dan-gaya-hidup',
'published', NOW() - INTERVAL 5 DAY),

-- 7
(6, 'Rutinitas Tidur yang Sehat', 'rutinitas-tidur-yang-sehat',
'Tidur yang cukup menjaga suasana hati, konsentrasi, dan daya ingat. Kenali kebutuhan tidur remaja dan cara membangun rutinitasnya.',
'Tidur merupakan salah satu kebutuhan dasar yang memiliki peran penting dalam menjaga kesehatan fisik dan mental. Pada masa remaja, tubuh dan otak masih mengalami perkembangan sehingga membutuhkan waktu istirahat yang cukup. Tidur yang berkualitas dapat membantu meningkatkan konsentrasi, memperkuat daya ingat, menjaga suasana hati, dan mendukung aktivitas belajar.

Kurang tidur dapat menyebabkan berbagai gangguan dalam kehidupan sehari-hari, seperti tubuh mudah lelah, sulit berkonsentrasi, mudah tersinggung, serta menurunnya semangat belajar. Jika berlangsung terus-menerus, kurang tidur juga dapat memengaruhi kemampuan seseorang dalam mengelola emosi dan menghadapi tekanan. Remaja berusia 13–17 tahun umumnya dianjurkan tidur sekitar 8–10 jam setiap malam.

Untuk membangun rutinitas tidur yang sehat, remaja dapat mulai dengan menentukan waktu tidur dan bangun yang teratur, termasuk pada akhir pekan. Mengurangi penggunaan ponsel sebelum tidur juga penting karena aktivitas digital dapat membuat seseorang terus terjaga. Selain itu, menciptakan suasana kamar yang nyaman, mengurangi kebisingan, dan menghindari minuman berkafein pada sore atau malam hari dapat membantu meningkatkan kualitas tidur.

Tidur yang cukup bukan hanya membuat tubuh terasa segar, tetapi juga membantu pikiran menjadi lebih tenang dan siap menghadapi aktivitas. Oleh karena itu, remaja perlu memahami bahwa waktu istirahat sama pentingnya dengan waktu belajar, bermain, dan melakukan kegiatan lainnya.

Sumber: Kementerian Kesehatan RI
https://keslan.kemkes.go.id/view_artikel/4017/menjaga-kesehatan-mental-remaja',
'published', NOW() - INTERVAL 6 DAY),

-- 8
(2, 'Cara Mengatasi Overthinking pada Remaja', 'cara-mengatasi-overthinking-pada-remaja',
'Overthinking membuat pikiran lelah karena terus berputar pada kekhawatiran yang sama. Temukan cara sederhana untuk meredakannya.',
'Overthinking merupakan istilah yang sering digunakan untuk menggambarkan kebiasaan memikirkan suatu hal secara berlebihan dan berulang-ulang. Pada masa remaja, kebiasaan ini dapat muncul ketika seseorang terlalu memikirkan nilai sekolah, hubungan pertemanan, masa depan, penilaian orang lain, atau kesalahan yang pernah dilakukan.

Memikirkan suatu masalah sebenarnya merupakan hal yang wajar karena dapat membantu seseorang menemukan solusi. Namun, ketika pikiran terus berputar pada kekhawatiran yang sama tanpa menghasilkan keputusan, kondisi tersebut dapat menimbulkan kelelahan mental. Remaja yang mengalami overthinking mungkin merasa sulit tidur, kehilangan konsentrasi, mudah cemas, atau kesulitan menikmati aktivitas sehari-hari.

Salah satu cara mengurangi overthinking adalah dengan menuliskan hal-hal yang sedang dipikirkan. Melalui tulisan, seseorang dapat memahami masalah secara lebih jelas dan membedakan antara sesuatu yang dapat dikendalikan dengan sesuatu yang berada di luar kendalinya. Selain itu, melakukan aktivitas positif seperti membaca, berolahraga ringan, atau menjalankan hobi dapat membantu mengalihkan perhatian dari kekhawatiran yang berulang.

Remaja juga perlu belajar menerima bahwa tidak semua masalah harus diselesaikan dalam satu waktu. Tidak semua kemungkinan buruk yang dipikirkan akan benar-benar terjadi. Jika kekhawatiran terasa semakin berat atau mengganggu aktivitas, berbicara dengan orang yang dipercaya maupun konselor dapat membantu menemukan cara menghadapinya.

Sumber: Universitas Gadjah Mada (UGM)
https://ugm.ac.id/id/berita/22688-psikolog-ugm-jelaskan-cara-atasi-overthinking/',
'published', NOW() - INTERVAL 7 DAY),

-- 9
(4, 'Pentingnya Mencintai dan Menghargai Diri Sendiri', 'pentingnya-mencintai-dan-menghargai-diri-sendiri',
'Self-love berarti menerima dan memperlakukan diri dengan baik. Mulailah dari langkah sederhana yang bisa kamu lakukan sehari-hari.',
'Mencintai diri sendiri atau self-love merupakan sikap menerima, menghargai, dan memperlakukan diri dengan baik. Mencintai diri sendiri bukan berarti merasa lebih hebat daripada orang lain, melainkan memahami bahwa setiap manusia memiliki kelebihan, kekurangan, dan nilai yang patut dihargai. Sikap ini penting untuk membangun hubungan yang sehat dengan diri sendiri.

Pada masa remaja, rasa percaya diri sering kali dipengaruhi oleh lingkungan sekitar, seperti komentar teman, tuntutan keluarga, prestasi akademik, dan media sosial. Tidak jarang seseorang merasa kurang mampu atau meragukan dirinya karena terlalu memikirkan penilaian orang lain. Jika terus berlangsung, hal tersebut dapat memengaruhi kesehatan mental dan cara seseorang menghadapi tantangan.

Mencintai diri sendiri dapat dimulai melalui tindakan sederhana, seperti menghargai usaha yang telah dilakukan, menerima kesalahan sebagai bagian dari proses belajar, menjaga kesehatan tubuh, serta memberikan waktu untuk beristirahat. Remaja juga dapat belajar berbicara kepada diri sendiri dengan lebih positif dan tidak terus-menerus menyalahkan diri ketika mengalami kegagalan.

Selain itu, menghargai diri sendiri berarti memahami batas kemampuan dan berani mengatakan tidak terhadap hal-hal yang membuat diri merasa tidak nyaman. Dengan membangun sikap self-love yang sehat, remaja dapat mengembangkan rasa percaya diri, lebih menghargai orang lain, dan menghadapi berbagai tantangan kehidupan dengan lebih baik.

Sumber: Universitas Airlangga
https://news.unair.ac.id/2021/07/30/infografik-berikut-tips-atasi-insecure/',
'published', NOW() - INTERVAL 8 DAY),

-- 10
(5, 'Mengenal Bullying dan Dampaknya terhadap Kesehatan Mental Remaja', 'mengenal-bullying-dan-dampaknya-terhadap-kesehatan-mental-remaja',
'Perundungan dapat terjadi di sekolah maupun media sosial dan memengaruhi kesehatan mental. Ketahui bentuk, dampak, dan cara menghadapinya.',
'Bullying atau perundungan merupakan perilaku menyakiti, merendahkan, atau mengintimidasi orang lain yang dilakukan secara berulang dan melibatkan ketimpangan kekuatan. Perundungan dapat terjadi di berbagai lingkungan, seperti sekolah, pertemanan, maupun media sosial. Bentuknya tidak selalu berupa tindakan fisik, tetapi juga dapat berupa ejekan, penghinaan, ancaman, pengucilan, atau penyebaran informasi yang mempermalukan seseorang.

Perundungan dapat memberikan dampak terhadap kesehatan mental remaja. Seseorang yang mengalaminya mungkin merasa takut, sedih, kehilangan rasa percaya diri, atau tidak nyaman berada di lingkungan tertentu. Dalam beberapa kasus, perundungan juga dapat menyebabkan kesulitan berkonsentrasi, menurunnya semangat belajar, serta keengganan untuk berinteraksi dengan orang lain.

Untuk menghadapi perundungan, remaja perlu memahami bahwa setiap orang berhak mendapatkan perlakuan yang aman dan penuh penghargaan. Jika mengalami bullying, penting untuk mencari dukungan dari orang tua, guru, guru BK, atau orang dewasa yang dipercaya. Apabila perundungan terjadi melalui media sosial, remaja dapat menggunakan fitur blokir dan pelaporan serta menyimpan bukti untuk ditunjukkan kepada pihak yang dapat membantu.

Mencegah perundungan juga membutuhkan kepedulian seluruh lingkungan. Remaja dapat berperan dengan tidak ikut mengejek, tidak menyebarkan konten yang merendahkan orang lain, serta memberikan dukungan kepada teman yang mengalami perundungan. Dengan membangun lingkungan yang saling menghormati, sekolah dan komunitas dapat menjadi tempat yang lebih aman bagi perkembangan mental remaja.

Sumber: UNICEF Indonesia
https://www.unicef.org/indonesia/id',
'published', NOW() - INTERVAL 9 DAY),

-- 11
(2, 'Mengatasi Rasa Cemas terhadap Masa Depan', 'mengatasi-rasa-cemas-terhadap-masa-depan',
'Cemas memikirkan masa depan itu wajar. Pelajari cara menghadapinya dengan tujuan kecil yang realistis dan menerima ketidakpastian.',
'Masa remaja merupakan periode ketika seseorang mulai memikirkan berbagai hal mengenai masa depannya, seperti pilihan pendidikan, pekerjaan, cita-cita, dan kehidupan setelah lulus sekolah. Memikirkan masa depan merupakan bagian yang wajar dari proses perkembangan. Namun, bagi sebagian remaja, ketidakpastian tersebut dapat menimbulkan perasaan cemas dan takut mengambil keputusan.

Kecemasan terhadap masa depan dapat muncul karena berbagai faktor, seperti tuntutan untuk berhasil, tekanan dari lingkungan, ketakutan mengalami kegagalan, atau kebingungan menentukan pilihan. Remaja mungkin merasa harus segera mengetahui tujuan hidupnya dan khawatir tertinggal dari teman-temannya. Padahal, setiap orang memiliki proses dan waktu yang berbeda dalam menemukan minat serta menentukan arah kehidupannya.

Salah satu cara menghadapi kecemasan ini adalah dengan menetapkan tujuan kecil yang realistis. Daripada terus memikirkan seluruh kemungkinan yang belum terjadi, remaja dapat mulai berfokus pada langkah yang bisa dilakukan saat ini, seperti mengenali minat, meningkatkan keterampilan, mencari informasi pendidikan, atau berdiskusi dengan guru dan keluarga.

Remaja juga perlu memahami bahwa perubahan rencana merupakan hal yang wajar. Tidak semua keputusan harus dibuat secara terburu-buru, dan kegagalan tidak selalu berarti berakhirnya kesempatan. Dengan memberikan ruang untuk belajar, mencoba hal baru, dan menerima ketidakpastian, remaja dapat menghadapi masa depan dengan lebih tenang dan percaya diri.

Sumber: World Health Organization (WHO) – Mental Health of Adolescents
https://www.who.int/news-room/fact-sheets/detail/adolescent-mental-health',
'published', NOW() - INTERVAL 10 DAY),

-- 12
(1, 'Pentingnya Menjaga Kesehatan Mental di Era Digital', 'pentingnya-menjaga-kesehatan-mental-di-era-digital',
'Teknologi membawa banyak manfaat sekaligus tantangan bagi kesehatan mental. Pelajari cara menggunakan media digital secara seimbang.',
'Perkembangan teknologi digital memberikan banyak manfaat bagi kehidupan remaja. Melalui internet dan media sosial, remaja dapat memperoleh informasi, berkomunikasi dengan teman, mengembangkan kreativitas, serta menemukan berbagai kesempatan untuk belajar. Namun, penggunaan teknologi yang tidak seimbang juga dapat menimbulkan tantangan terhadap kesehatan mental.

Salah satu tantangan yang sering dihadapi adalah tekanan sosial di media digital. Remaja dapat merasa harus selalu mengikuti tren, mendapatkan banyak tanda suka, atau menunjukkan kehidupan yang terlihat menyenangkan. Selain itu, paparan komentar negatif, informasi yang berlebihan, dan kebiasaan menggunakan media sosial hingga larut malam dapat memengaruhi suasana hati, kualitas tidur, dan konsentrasi.

Untuk menjaga kesehatan mental di era digital, remaja perlu membangun kebiasaan menggunakan teknologi secara bijak. Misalnya, menentukan waktu istirahat dari layar, memilih konten yang memberikan manfaat, menghindari akun yang memicu perasaan negatif, serta menjaga privasi dan keamanan informasi pribadi. Menghabiskan waktu bersama keluarga, bertemu teman secara langsung, dan menjalankan hobi di luar internet juga dapat membantu menciptakan keseimbangan.

Penting untuk diingat bahwa media sosial hanya menampilkan sebagian dari kehidupan seseorang. Jumlah pengikut, komentar, atau tanda suka tidak menentukan nilai diri seseorang. Dengan menggunakan teknologi secara sehat dan bertanggung jawab, remaja dapat menikmati manfaat dunia digital tanpa mengabaikan kesehatan mental serta hubungan sosial di kehidupan nyata.

Sumber: American Psychological Association (APA) – Health Advisory on Social Media Use in Adolescence
https://www.apa.org/topics/social-media-internet/health-advisory-adolescent-social-media-use',
'published', NOW() - INTERVAL 11 DAY)

ON DUPLICATE KEY UPDATE
  category_id  = VALUES(category_id),
  title        = VALUES(title),
  summary      = VALUES(summary),
  content      = VALUES(content),
  status       = VALUES(status),
  published_at = VALUES(published_at);

-- ------------------------------------------------------------
-- Gambar sampul (file ada di uploads/articles/, nama file = slug)
-- ------------------------------------------------------------
UPDATE articles SET cover_image = 'mengenal-stres-dan-cara-menghadapinya.webp' WHERE slug = 'mengenal-stres-dan-cara-menghadapinya';
UPDATE articles SET cover_image = 'mengenal-perubahan-emosi-di-masa-remaja.webp' WHERE slug = 'mengenal-perubahan-emosi-di-masa-remaja';
UPDATE articles SET cover_image = 'tarik-napas-dalam-untuk-menenangkan-diri.webp' WHERE slug = 'tarik-napas-dalam-untuk-menenangkan-diri';
UPDATE articles SET cover_image = 'menamai-perasaan-itu-penting.webp' WHERE slug = 'menamai-perasaan-itu-penting';
UPDATE articles SET cover_image = 'berhenti-membandingkan-diri-dengan-orang-lain.webp' WHERE slug = 'berhenti-membandingkan-diri-dengan-orang-lain';
UPDATE articles SET cover_image = 'cara-bercerita-kepada-teman-yang-dipercaya.webp' WHERE slug = 'cara-bercerita-kepada-teman-yang-dipercaya';
UPDATE articles SET cover_image = 'rutinitas-tidur-yang-sehat.webp' WHERE slug = 'rutinitas-tidur-yang-sehat';
UPDATE articles SET cover_image = 'cara-mengatasi-overthinking-pada-remaja.webp' WHERE slug = 'cara-mengatasi-overthinking-pada-remaja';
UPDATE articles SET cover_image = 'pentingnya-mencintai-dan-menghargai-diri-sendiri.webp' WHERE slug = 'pentingnya-mencintai-dan-menghargai-diri-sendiri';
UPDATE articles SET cover_image = 'mengenal-bullying-dan-dampaknya-terhadap-kesehatan-mental-remaja.webp' WHERE slug = 'mengenal-bullying-dan-dampaknya-terhadap-kesehatan-mental-remaja';
UPDATE articles SET cover_image = 'mengatasi-rasa-cemas-terhadap-masa-depan.webp' WHERE slug = 'mengatasi-rasa-cemas-terhadap-masa-depan';
UPDATE articles SET cover_image = 'pentingnya-menjaga-kesehatan-mental-di-era-digital.webp' WHERE slug = 'pentingnya-menjaga-kesehatan-mental-di-era-digital';
