# PRODUCT REQUIREMENTS DOCUMENT (PRD)

# Arya Rental -- Car Rental Management System

  Informasi                 Keterangan
  ------------------------- ------------------------------------------------------
  Nama produk               Arya Rental
  Jenis produk              Sistem Informasi Manajemen Rental Mobil Berbasis Web
  Dokumen                   Product Requirements Document (PRD)
  Versi                     1.1
  Status                    Baseline rancangan / siap menjadi acuan pengembangan
  Tanggal                   12 Desember 2026
  Backend                   PHP 8.3 -- Laravel 13
  Database                  MySQL
  Lingkungan pengembangan   Laragon
  Pengguna utama            Pelanggan publik, Admin, Staf, Sopir, Pemilik

------------------------------------------------------------------------

## 1. Ringkasan Produk

Arya Rental adalah aplikasi manajemen rental mobil berbasis web yang
menggabungkan website publik untuk calon pelanggan dan dashboard
internal untuk mengelola operasional bisnis rental.

Website publik memungkinkan pengunjung melihat armada, mencari mobil
berdasarkan tanggal dan jenis layanan, mengajukan pemesanan, serta
memeriksa status pemesanan tanpa membuat akun. Dashboard internal
digunakan oleh Admin, Staf, Sopir, dan Pemilik dengan hak akses yang
berbeda.

Sistem mendukung dua jenis layanan: - **Lepas kunci (self-drive):**
pelanggan menyewa mobil tanpa sopir. - **Dengan sopir (with-driver):**
pelanggan menyewa mobil beserta layanan sopir dari rental.

Pemesanan menggunakan mekanisme persetujuan Admin. Pengajuan dari
pelanggan tidak otomatis menjadi transaksi yang disetujui. Pembayaran
dilakukan secara manual melalui transfer atau tunai, kemudian
diverifikasi oleh pengguna internal yang memiliki izin.

## 2. Latar Belakang dan Permasalahan

Pengelolaan rental mobil membutuhkan pencatatan yang konsisten terhadap
kendaraan, pelanggan, jadwal sewa, pembayaran, sopir, serah terima,
pengembalian, dan biaya operasional. Jika proses tersebut tersebar di
catatan atau aplikasi berbeda, risiko yang dapat muncul antara lain: -
Jadwal kendaraan bertabrakan atau terjadi double booking. - Status
ketersediaan mobil tidak diperbarui dengan benar. - Riwayat pemesanan
dan pembayaran sulit ditelusuri. - Penugasan sopir tidak
terkoordinasi. - Kondisi kendaraan sebelum dan sesudah rental tidak
terdokumentasi. - Pemilik kesulitan memperoleh laporan pendapatan,
pengeluaran, dan performa armada.

Arya Rental dirancang untuk memusatkan proses tersebut dalam satu
aplikasi dengan alur yang terkontrol.

## 3. Tujuan Produk

1.  Menyediakan website publik yang informatif, menarik, responsif, dan
    mudah digunakan.
2.  Memungkinkan pelanggan mengajukan rental tanpa registrasi atau
    login.
3.  Membantu Admin mengelola pemesanan, armada, pelanggan, pembayaran,
    dan pengguna.
4.  Membantu Staf menjalankan proses serah terima, pemeriksaan, dan
    pengembalian kendaraan.
5.  Menyediakan jadwal dan informasi tugas bagi Sopir.
6.  Menyediakan informasi operasional dan laporan bisnis bagi Pemilik.
7.  Mengurangi risiko benturan jadwal dan ketidaksesuaian data.
8.  Menyediakan riwayat aktivitas penting untuk kebutuhan penelusuran.

## 4. Sasaran dan Indikator Keberhasilan

### 4.1 Sasaran

-   Semua pengajuan pemesanan publik tercatat di database.
-   Admin dapat memproses pengajuan dari dashboard.
-   Ketersediaan kendaraan diperiksa berdasarkan periode rental.
-   Pembayaran memiliki status dan riwayat verifikasi.
-   Serah terima dan pengembalian terdokumentasi.
-   Sopir hanya dapat melihat tugas yang ditugaskan kepadanya.
-   Pemilik dapat melihat ringkasan bisnis sesuai periode.

### 4.2 Indikator keberhasilan produk

  -----------------------------------------------------------------------
  Indikator                           Kriteria keberhasilan
  ----------------------------------- -----------------------------------
  Pengajuan pemesanan                 Data pengajuan tersimpan dan
                                      menghasilkan kode booking unik

  Validasi jadwal                     Sistem menolak persetujuan yang
                                      menyebabkan benturan jadwal

  Hak akses                           Pengguna hanya dapat mengakses
                                      fungsi sesuai role/permission

  Pembayaran                          Pembayaran terverifikasi tercatat
                                      dan mengurangi sisa tagihan

  Operasional                         Serah terima dan pengembalian dapat
                                      dicatat

  Penugasan sopir                     Jadwal sopir tidak bertabrakan

  Laporan                             Ringkasan pendapatan dan
                                      pengeluaran sesuai transaksi
                                      tersimpan

  Responsif                           Halaman publik dan dashboard dapat
                                      digunakan pada desktop dan ponsel
  -----------------------------------------------------------------------

Target angka performa dan ketersediaan layanan dapat ditetapkan setelah
aplikasi diuji pada lingkungan hosting.

## 5. Ruang Lingkup Produk

### 5.1 Termasuk dalam ruang lingkup (In Scope)

-   Website publik dan landing page.
-   Katalog dan detail kendaraan.
-   Pencarian kendaraan berdasarkan tanggal dan jenis layanan.
-   Formulir pemesanan tanpa login.
-   Kode booking dan halaman cek status.
-   Persetujuan atau penolakan pemesanan oleh Admin.
-   Manajemen pengguna dan hak akses.
-   Manajemen kategori dan kendaraan.
-   Manajemen pelanggan.
-   Pembayaran manual, unggah bukti, dan verifikasi.
-   Penugasan sopir.
-   Serah terima dan pengembalian kendaraan.
-   Pemeriksaan kondisi kendaraan.
-   Pemeliharaan kendaraan.
-   Pencatatan pengeluaran.
-   Promo, testimoni, kontak, dan pengaturan website.
-   Dashboard dan laporan sesuai role.
-   Export laporan dan invoice PDF.
-   Activity log dan notifikasi internal.

### 5.2 Tidak termasuk dalam versi awal (Out of Scope)

-   Payment gateway otomatis.
-   Aplikasi Android/iOS native.
-   Pelacakan GPS kendaraan secara real-time.
-   Integrasi otomatis dengan penyedia identitas atau verifikasi SIM.
-   Dynamic pricing berbasis AI.
-   Multi-cabang dengan inventaris terpisah.
-   Integrasi akuntansi penuh.
-   Chat real-time di dalam website.
-   Sinkronisasi otomatis dengan marketplace rental.

Fitur di luar ruang lingkup dapat dipertimbangkan sebagai pengembangan
lanjutan.

## 6. Pengguna dan Hak Akses

Sistem memiliki empat role internal dan satu kelompok pengguna publik.

### 6.1 Pelanggan / Pengunjung Publik

Tidak memerlukan akun. Dapat: - Melihat informasi dan katalog mobil. -
Mencari mobil berdasarkan tanggal, jenis layanan, kategori, dan harga. -
Melihat detail dan ketentuan kendaraan. - Mengajukan pemesanan. -
Mengunggah bukti pembayaran melalui tautan atau halaman pemesanan yang
aman jika fitur tersebut diaktifkan. - Memeriksa status pemesanan
menggunakan kode booking dan verifikasi nomor WhatsApp.

Pelanggan tidak dapat melihat data pelanggan lain atau mengakses
dashboard internal.

### 6.2 Admin

Memiliki akses pengelolaan utama: - Mengelola kendaraan, kategori, foto,
dan harga. - Mengelola pemesanan dan keputusan persetujuan. - Mengelola
pelanggan. - Memverifikasi pembayaran. - Mengelola sopir dan
penugasan. - Mengelola serah terima, pengembalian, dan pemeriksaan. -
Mengelola pemeliharaan dan pengeluaran. - Mengelola pengguna, promo,
pengaturan, dan laporan. - Melihat activity log.

### 6.3 Staf

Memiliki akses operasional sesuai izin: - Melihat pemesanan yang
relevan. - Melihat data pelanggan yang diperlukan untuk tugas. -
Memproses serah terima dan pengembalian. - Mengisi pemeriksaan
kendaraan. - Mencatat pembayaran jika diberi izin. - Mencatat
pengeluaran jika diberi izin. - Melihat jadwal operasional.

Staf tidak memiliki akses untuk mengelola role, pengaturan sensitif,
atau menyetujui pemesanan kecuali hak tersebut secara eksplisit
diberikan.

### 6.4 Sopir

Memiliki akses terbatas: - Melihat penugasan miliknya. - Melihat
informasi kendaraan, jadwal, lokasi jemput, dan informasi pelanggan yang
diperlukan. - Menerima atau menolak tugas jika kebijakan mengizinkan. -
Memperbarui status perjalanan. - Melihat riwayat tugas miliknya.

Sopir tidak dapat mengakses transaksi keuangan, mengubah harga, atau
melihat seluruh data pelanggan.

### 6.5 Pemilik

Memiliki akses pemantauan: - Melihat ringkasan operasional. - Melihat
pendapatan dan pengeluaran. - Melihat estimasi keuntungan. - Melihat
performa kendaraan dan sopir. - Melihat riwayat transaksi dan laporan. -
Memfilter laporan berdasarkan periode.

Secara default, Pemilik memiliki akses baca. Hak untuk mengubah data
operasional tidak diberikan kecuali ditetapkan secara khusus.

## 7. Kebutuhan Fungsional

Prioritas: - **P0 -- Wajib:** diperlukan agar alur utama sistem
berjalan. - **P1 -- Penting:** diperlukan untuk operasional yang
lengkap. - **P2 -- Pengembangan:** dapat dikerjakan setelah fitur inti
stabil.

### 7.0 Autentikasi dan Hak Akses

| ID | Kebutuhan | Deskripsi | Prioritas |
|----|-----------|-----------|-----------|
| AUTH-01 | Login dan logout | Pengguna internal masuk dengan email dan password; akun nonaktif ditolak | P0 |
| AUTH-02 | Role dan permission | Akses route dan aksi dibatasi sesuai role | P0 |
| AUTH-03 | Kelola pengguna | Admin menambah, mengubah, dan menonaktifkan akun internal | P0 |
| AUTH-04 | Reset password | Pengguna internal mengatur ulang password lewat email | P1 |

Tidak ada registrasi publik untuk akun internal.

### 7.1 Website Publik

  -----------------------------------------------------------------------
  ID                Kebutuhan         Deskripsi         Prioritas
  ----------------- ----------------- ----------------- -----------------
  PUB-01            Landing page      Menampilkan hero, P0
                                      informasi         
                                      layanan,          
                                      keunggulan,       
                                      armada pilihan,   
                                      promo, FAQ,       
                                      kontak, dan       
                                      footer            

  PUB-02            Navigasi          Menyediakan       P0
                                      navigasi ke       
                                      halaman utama     
                                      publik            

  PUB-03            Katalog mobil     Menampilkan       P0
                                      kendaraan aktif   
                                      yang dapat        
                                      ditawarkan untuk  
                                      rental            

  PUB-04            Filter kendaraan  Filter kategori,  P1
                                      harga, kapasitas, 
                                      transmisi, dan    
                                      jenis layanan     
                                      yang didukung     

  PUB-05            Detail mobil      Menampilkan foto, P0
                                      spesifikasi,      
                                      harga, fasilitas, 
                                      deskripsi, dan    
                                      ketentuan         

  PUB-06            Pencarian         Mencari mobil     P0
                    ketersediaan      berdasarkan       
                                      tanggal dan jenis 
                                      layanan           

  PUB-07            Form booking      Menerima data     P0
                                      pelanggan dan     
                                      rincian           
                                      permintaan rental 
                                      tanpa login       

  PUB-08            Kode booking      Menghasilkan kode P0
                                      pemesanan unik    
                                      setelah pengajuan 
                                      tersimpan         

  PUB-09            Konfirmasi        Menampilkan       P0
                    pengajuan         ringkasan bahwa   
                                      pengajuan         
                                      diterima dan      
                                      menunggu          
                                      pemeriksaan       

  PUB-10            Cek pemesanan     Memungkinkan      P1
                                      pelanggan         
                                      memeriksa status  
                                      dengan kode       
                                      booking dan       
                                      verifikasi        
                                      tambahan          

  PUB-11            Kontak            Menampilkan       P1
                                      alamat, telepon,  
                                      dan tautan        
                                      WhatsApp          

  PUB-12            FAQ dan ketentuan Menampilkan       P1
                                      pertanyaan umum   
                                      dan ketentuan     
                                      rental            
  -----------------------------------------------------------------------

### 7.2 Manajemen Kendaraan

  -----------------------------------------------------------------------
  ID                Kebutuhan         Deskripsi         Prioritas
  ----------------- ----------------- ----------------- -----------------
  CAR-01            CRUD kategori     Admin mengelola   P1
                                      kategori          
                                      kendaraan         

  CAR-02            CRUD kendaraan    Admin menambah,   P0
                                      melihat,          
                                      mengubah, dan     
                                      menonaktifkan     
                                      kendaraan         

  CAR-03            Galeri kendaraan  Admin mengelola   P1
                                      beberapa foto     
                                      kendaraan         

  CAR-04            Harga rental      Menyimpan harga   P0
                                      per hari dan      
                                      harga yang        
                                      berlaku pada      
                                      transaksi         

  CAR-05            Status kendaraan  Mengelola status  P0
                                      aktif, perawatan, 
                                      dan status        
                                      operasional       
                                      lainnya           

  CAR-06            Riwayat           Mencatat jadwal,  P1
                    pemeliharaan      jenis servis,     
                                      biaya, dan        
                                      catatan           

  CAR-07            Kalender          Menampilkan       P1
                    kendaraan         jadwal pemesanan  
                                      dan periode       
                                      kendaraan tidak   
                                      tersedia          
  -----------------------------------------------------------------------

### 7.3 Pemesanan

  -----------------------------------------------------------------------
  ID                Kebutuhan         Deskripsi         Prioritas
  ----------------- ----------------- ----------------- -----------------
  BOOK-01           Pengajuan publik  Menyimpan         P0
                                      permintaan        
                                      pemesanan dari    
                                      formulir publik   

  BOOK-02           Validasi formulir Memvalidasi data  P0
                                      wajib, tanggal,   
                                      dan jenis layanan 

  BOOK-03           Status pending    Pengajuan baru    P0
                                      berstatus         
                                      menunggu          
                                      konfirmasi        

  BOOK-04           Persetujuan Admin Admin dapat       P0
                                      menyetujui        
                                      pengajuan setelah 
                                      pemeriksaan       

  BOOK-05           Penolakan Admin   Admin dapat       P0
                                      menolak pengajuan 
                                      dengan alasan     

  BOOK-06           Pembatalan        Pembatalan        P1
                                      dicatat sesuai    
                                      kebijakan dan     
                                      status transaksi  

  BOOK-07           Riwayat status    Sistem mencatat   P1
                                      perubahan status, 
                                      pengguna, waktu,  
                                      dan keterangan    

  BOOK-08           Cek benturan      Sistem memeriksa  P0
                    jadwal            periode rental    
                                      sebelum           
                                      persetujuan       

  BOOK-09           Harga transaksi   Sistem menyimpan  P0
                                      snapshot harga    
                                      dan rincian biaya 
                                      pada saat booking 

  BOOK-10           Jenis layanan     Sistem membedakan P0
                                      lepas kunci dan   
                                      dengan sopir      
  -----------------------------------------------------------------------

### 7.4 Pelanggan dan Dokumen

  -----------------------------------------------------------------------
  ID                Kebutuhan         Deskripsi         Prioritas
  ----------------- ----------------- ----------------- -----------------
  CUST-01           Data pelanggan    Menyimpan nama,   P0
                                      nomor telepon,    
                                      email, dan alamat 

  CUST-02           Riwayat pelanggan Menampilkan       P1
                                      pemesanan         
                                      pelanggan         
                                      berdasarkan       
                                      identitas kontak  

  DOC-01            Dokumen           Menyimpan dokumen P1
                    persyaratan       yang diperlukan   
                                      sesuai kebijakan  
                                      rental            

  DOC-02            Akses dokumen     Dokumen hanya     P0
                    terbatas          dapat diakses     
                                      role berwenang    
  -----------------------------------------------------------------------

### 7.5 Pembayaran

  -----------------------------------------------------------------------
  ID                Kebutuhan         Deskripsi         Prioritas
  ----------------- ----------------- ----------------- -----------------
  PAY-01            Pembayaran manual Mendukung         P0
                                      transfer bank dan 
                                      tunai             

  PAY-02            Unggah bukti      Pelanggan atau    P0
                                      staf dapat        
                                      mengunggah bukti  
                                      sesuai alur yang  
                                      ditentukan        

  PAY-03            Verifikasi        Admin atau staf   P0
                                      berwenang         
                                      menyetujui atau   
                                      menolak bukti     
                                      pembayaran        

  PAY-04            DP dan pelunasan  Mendukung         P1
                                      pembayaran        
                                      bertahap          

  PAY-05            Sisa tagihan      Menghitung sisa   P0
                                      tagihan dari      
                                      pembayaran        
                                      terverifikasi     

  PAY-06            Riwayat           Menampilkan       P1
                    pembayaran        seluruh           
                                      pembayaran dan    
                                      statusnya         

  PAY-07            Invoice           Menghasilkan      P1
                                      invoice atau      
                                      kuitansi PDF      
  -----------------------------------------------------------------------

### 7.6 Sopir

  -----------------------------------------------------------------------
  ID                Kebutuhan         Deskripsi         Prioritas
  ----------------- ----------------- ----------------- -----------------
  DRV-01            Data sopir        Admin mengelola   P1
                                      profil dan status 
                                      sopir             

  DRV-02            Penugasan         Admin menugaskan  P0
                                      sopir pada        
                                      booking dengan    
                                      sopir             

  DRV-03            Cek jadwal sopir  Sistem mencegah   P0
                                      penugasan pada    
                                      jadwal yang       
                                      bertabrakan       

  DRV-04            Dashboard sopir   Sopir melihat     P1
                                      tugas yang        
                                      ditugaskan        
                                      kepadanya         

  DRV-05            Status perjalanan Sopir memperbarui P1
                                      status tugas      
                                      sesuai alur       

  DRV-06            Riwayat tugas     Sopir melihat     P2
                                      riwayat penugasan 
                                      miliknya          
  -----------------------------------------------------------------------

### 7.7 Serah Terima, Pengembalian, dan Pemeriksaan

  -----------------------------------------------------------------------
  ID                Kebutuhan         Deskripsi         Prioritas
  ----------------- ----------------- ----------------- -----------------
  OPS-01            Serah terima      Staf mencatat     P0
                                      tanggal,          
                                      odometer, bahan   
                                      bakar, kondisi,   
                                      dan foto          

  OPS-02            Pemeriksaan awal  Mencatat kondisi  P1
                                      kendaraan sebelum 
                                      digunakan         

  OPS-03            Pengembalian      Staf mencatat     P0
                                      waktu kembali,    
                                      odometer, bahan   
                                      bakar, dan        
                                      kondisi           

  OPS-04            Pemeriksaan akhir Mencatat kondisi  P1
                                      kendaraan setelah 
                                      rental            

  OPS-05            Biaya tambahan    Mencatat denda    P1
                                      keterlambatan,    
                                      kerusakan, dan    
                                      biaya lain        

  OPS-06            Penyelesaian      Menyelesaikan     P0
                    rental            transaksi setelah 
                                      kewajiban         
                                      operasional       
                                      dipenuhi          

  OPS-07            Status kendaraan  Kendaraan yang    P0
                                      perlu perbaikan   
                                      tidak tersedia    
                                      untuk booking     
  -----------------------------------------------------------------------

### 7.8 Pengeluaran, Laporan, dan Pengaturan

  -----------------------------------------------------------------------
  ID                Kebutuhan         Deskripsi         Prioritas
  ----------------- ----------------- ----------------- -----------------
  FIN-01            Pengeluaran       Mencatat biaya    P1
                                      operasional dan   
                                      kategori biaya    

  FIN-02            Laporan           Menampilkan       P0
                    pendapatan        pembayaran        
                                      terverifikasi     
                                      berdasarkan       
                                      periode           

  FIN-03            Laporan           Menampilkan       P1
                    pengeluaran       pengeluaran       
                                      berdasarkan       
                                      periode dan       
                                      kategori          

  FIN-04            Estimasi          Menghitung        P1
                    keuntungan        pendapatan        
                                      dikurangi         
                                      pengeluaran       
                                      sesuai definisi   
                                      laporan           

  REP-01            Performa armada   Menampilkan       P1
                                      frekuensi rental  
                                      dan pendapatan    
                                      per kendaraan     

  REP-02            Performa sopir    Menampilkan       P2
                                      jumlah dan status 
                                      penugasan         

  REP-03            Export laporan    Mengunduh laporan P1
                                      PDF atau Excel    

  WEB-01            Promo             Admin mengelola   P2
                                      promo dan periode 
                                      berlaku           

  WEB-02            Testimoni         Admin mengelola   P2
                                      testimoni yang    
                                      ditampilkan       

  WEB-03            Pengaturan        Admin mengatur    P1
                                      identitas,        
                                      kontak, rekening, 
                                      dan konten        
                                      website           

  SYS-01            Notifikasi        Menampilkan       P1
                                      pemberitahuan     
                                      internal          

  SYS-02            Activity log      Mencatat          P1
                                      aktivitas penting 
                                      pengguna          
  -----------------------------------------------------------------------

## 8. Alur Bisnis Utama

### 8.1 Alur pemesanan pelanggan

1.  Pelanggan membuka website Arya Rental.
2.  Pelanggan memilih tanggal mulai, tanggal selesai, dan jenis layanan.
3.  Sistem menampilkan kendaraan yang memenuhi kriteria pencarian.
4.  Pelanggan membuka detail kendaraan.
5.  Pelanggan mengisi formulir pemesanan. Untuk lepas kunci, pelanggan
    mengunggah KTP dan SIM pada formulir ini. Admin memeriksanya sebelum
    menyetujui.
6.  Sistem memvalidasi data dan menyimpan pengajuan.
7.  Sistem menghasilkan kode booking unik.
8.  Status pengajuan menjadi `pending`.
9.  Admin memeriksa jadwal, kendaraan, dan persyaratan.
10. Admin menyetujui atau menolak pengajuan.
11. Pelanggan dihubungi melalui WhatsApp atau kanal kontak yang
    tersedia.

### 8.2 Alur pembayaran

1.  Setelah instruksi pembayaran diberikan, pelanggan membayar melalui
    transfer atau tunai sesuai ketentuan.
2.  Bukti transfer diunggah atau pembayaran tunai dicatat oleh staf.
3.  Pembayaran masuk dengan status menunggu verifikasi jika membutuhkan
    pemeriksaan.
4.  Admin atau staf berwenang memeriksa pembayaran.
5.  Jika valid, status pembayaran menjadi `verified`.
6.  Jika tidak valid, status menjadi `rejected` dan alasan dicatat.
7.  Sistem memperbarui jumlah pembayaran terverifikasi dan sisa tagihan.

### 8.3 Alur rental dan pengembalian

1.  Staf mempersiapkan kendaraan.
2.  Staf mengisi data serah terima dan pemeriksaan awal.
3.  Rental dimulai setelah persyaratan operasional terpenuhi.
4.  Untuk layanan dengan sopir, sopir menjalankan tugas sesuai
    penugasan.
5.  Saat kendaraan kembali, staf mengisi data pengembalian.
6.  Staf melakukan pemeriksaan akhir.
7.  Sistem menghitung atau mencatat biaya tambahan.
8.  Kekurangan pembayaran diselesaikan sesuai kebijakan.
9.  Booking diselesaikan dan status kendaraan diperbarui berdasarkan
    kondisinya.

## 9. Aturan Bisnis

### 9.1 Aturan tanggal dan ketersediaan kendaraan

Sistem harus: - Memastikan tanggal selesai lebih besar daripada tanggal
mulai. - Memastikan tanggal rental tidak berada di masa lalu ketika
pengajuan dibuat. - Memeriksa benturan jadwal sebelum Admin menyetujui
booking. - Memperhitungkan booking yang sudah disetujui dan rental yang
sedang berlangsung. - Memperhitungkan periode pemeliharaan atau
kendaraan tidak layak jalan. - Menggunakan transaksi database dan
penguncian yang sesuai saat persetujuan untuk mencegah dua booking
menyetujui kendaraan yang sama secara bersamaan.

Kondisi benturan interval:
`existing_start < requested_end AND existing_end > requested_start`

Waktu rental disimpan sebagai tanggal dan jam (`start_at`, `end_at`)
dengan zona waktu `Asia/Jakarta`. Satu hari sewa dihitung per 24 jam dan
sisanya dibulatkan ke atas.

Penguncian dilakukan pada baris mobil (`cars`) dengan `lockForUpdate`
sebelum cek benturan, di dalam satu transaksi. Untuk sopir, yang dikunci
adalah baris sopirnya.

Mobil yang sudah diserahterimakan tetapi belum dikembalikan tetap
dianggap tidak tersedia, walaupun `end_at` sudah lewat.

Booking `approved` yang tidak dibayar sampai `payment_due_at` berubah
menjadi `expired` melalui scheduled command dan tidak lagi menahan
jadwal.

Pengajuan `pending` tidak otomatis dianggap sebagai rental yang
disetujui. Jika bisnis ingin menahan kendaraan sementara, sistem perlu
memiliki mekanisme hold dengan batas waktu kedaluwarsa yang jelas.

### 9.2 Aturan jenis layanan

-   `self_drive`: tidak memerlukan penugasan sopir.
-   `with_driver`: membutuhkan penugasan sopir sebelum perjalanan.
-   Sopir tidak boleh memiliki dua tugas yang waktunya bertabrakan.
-   Dokumen persyaratan lepas kunci mengikuti kebijakan perusahaan dan
    hanya dapat diakses petugas berwenang.

### 9.3 Aturan harga dan pembayaran

-   Harga per hari dan rincian biaya disalin ke booking saat pengajuan
    atau saat harga disepakati.
-   Perubahan harga kendaraan tidak mengubah booking yang sudah dibuat.
-   Total pembayaran hanya menghitung pembayaran berstatus `verified`.
-   `total_price` = (`total_days` x `price_per_day`) +
    `driver_fee_total` - `discount_amount`.
-   Sisa tagihan = `total_price` + biaya tambahan - pembayaran
    terverifikasi + pengembalian dana (`refund`) terverifikasi.
-   Sisa tagihan tidak boleh negatif tanpa proses pencatatan kelebihan
    pembayaran.
-   DP, pelunasan, biaya tambahan, dan diskon harus tercatat terpisah
    atau memiliki rincian yang dapat ditelusuri.
-   Pendapatan dan keuntungan harus didefinisikan secara konsisten.
    Laporan pendapatan kas sebaiknya menggunakan pembayaran
    terverifikasi, sedangkan nilai booking dapat ditampilkan sebagai
    nilai kontrak.

### 9.4 Aturan pengembalian

-   Odometer kembali tidak boleh lebih kecil dari odometer serah terima.
-   Keterlambatan dihitung berdasarkan waktu dan toleransi yang
    ditetapkan dalam kebijakan rental.
-   Kerusakan atau kondisi tidak layak harus dicatat.
-   Kendaraan yang membutuhkan perbaikan tidak boleh ditawarkan sebagai
    tersedia.
-   Booking tidak diselesaikan sebelum proses pengembalian dan kewajiban
    yang diwajibkan selesai.

### 9.5 Aturan kode booking dan privasi

-   Kode booking harus unik dan tidak mudah ditebak.
-   Halaman cek booking tidak boleh menampilkan informasi pribadi secara
    berlebihan.
-   Pemeriksaan status perlu menggunakan kombinasi kode booking dan
    verifikasi nomor kontak atau token akses.
-   Dokumen identitas dan bukti pembayaran harus disimpan di lokasi
    privat, bukan direktori publik.
-   Akses file harus melalui pemeriksaan autentikasi dan otorisasi.

## 10. Status Data

### 10.1 Status booking

  Status        Makna
  ------------- -----------------------------
  `pending`     Menunggu pemeriksaan Admin
  `approved`    Disetujui
  `rejected`    Ditolak
  `cancelled`   Dibatalkan sesuai kebijakan
  `completed`   Proses rental selesai
  `expired`     Lewat batas pembayaran

Status operasional rental seperti belum mulai atau sedang berlangsung
sebaiknya disimpan sebagai status terpisah atau diturunkan dari data
serah terima dan pengembalian. Jangan mencampur status persetujuan
booking dengan status perjalanan.

### 10.2 Status pembayaran

  Status       Makna
  ------------ ---------------------------------------
  `pending`    Menunggu verifikasi atau penyelesaian
  `verified`   Pembayaran telah diverifikasi
  `rejected`   Pembayaran ditolak

Jenis pembayaran: - `down_payment` - `remaining` - `full_payment` - `refund`

Metode pembayaran: - `bank_transfer` - `cash`

### 10.3 Status kendaraan

Status kendaraan yang disimpan: - `active` - `maintenance` - `inactive`

Ketersediaan berdasarkan jadwal sewa sebaiknya dihitung dari booking
yang disetujui dan data operasional, bukan hanya mengandalkan kolom
status kendaraan. Jika implementasi membutuhkan status tampilan `rented`
atau `available`, nilainya harus disinkronkan secara konsisten.

### 10.4 Status penugasan sopir

-   `assigned`
-   `accepted`
-   `rejected` (ditolak sopir; Admin menugaskan sopir lain)
-   `on_trip`
-   `completed`
-   `cancelled`

## 11. Rancangan Database

Database utama: `db_arya_rental`.

### 11.1 Daftar tabel

| No. | Tabel | Fungsi |
|----:|-------|--------|
| 1 | `users` | Akun internal |
| 2 | `driver_profiles` | Data sopir |
| 3 | `activity_logs` | Catatan aktivitas |
| 4 | `categories` | Kategori kendaraan |
| 5 | `cars` | Data kendaraan |
| 6 | `car_images` | Galeri foto kendaraan |
| 7 | `car_maintenance` | Riwayat pemeliharaan |
| 8 | `customers` | Data pelanggan |
| 9 | `bookings` | Pengajuan dan transaksi rental |
| 10 | `booking_status_histories` | Riwayat status booking |
| 11 | `booking_documents` | Dokumen persyaratan |
| 12 | `payments` | Pembayaran dan refund |
| 13 | `rental_handover` | Serah terima kendaraan |
| 14 | `rental_returns` | Pengembalian kendaraan |
| 15 | `vehicle_inspections` | Pemeriksaan kendaraan |
| 16 | `driver_assignments` | Penugasan sopir |
| 17 | `expenses` | Pengeluaran |
| 18 | `promos` | Promo |
| 19 | `testimonials` | Testimoni |
| 20 | `faqs` | Pertanyaan umum |
| 21 | `settings` | Pengaturan website dan ketentuan rental |
| 22 | `notifications` | Notifikasi internal |
| 23 | `contacts` | Pesan pengunjung |
| 24 | `password_reset_tokens` | Token reset password |

Role dan permission memakai tabel bawaan Spatie Laravel Permission
(`roles`, `permissions`, dan tabel pivotnya), sehingga tidak dibuat
manual.

### 11.2 Entitas dan kolom penting

#### `users`

-   `id`
-   `name`
-   `email`
-   `phone`
-   `password`
-   `address`
-   `photo`
-   `is_active`
-   timestamps

#### `driver_profiles`

-   `id`
-   `user_id` unique
-   `license_number`
-   `license_expires_at`
-   `daily_fee`
-   `status` (`active`, `inactive`)
-   timestamps

#### `categories`

-   `id`
-   `name`
-   `slug`
-   `description`
-   timestamps

#### `cars`

-   `id`
-   `category_id`
-   `name`
-   `slug` unique
-   `brand`
-   `model`
-   `license_plate`
-   `year`
-   `transmission`
-   `fuel_type`
-   `passenger_capacity`
-   `price_per_day`
-   `description`
-   `features` (JSON, fasilitas)
-   `terms` nullable (ketentuan khusus)
-   `status`
-   timestamps

#### `car_images`

-   `id`
-   `car_id`
-   `image_path`
-   `is_primary`
-   `sort_order`
-   timestamps

#### `car_maintenance`

-   `id`
-   `car_id`
-   `maintenance_type`
-   `description`
-   `start_at`
-   `end_at` nullable
-   `cost`
-   `status`
-   `created_by`
-   timestamps

#### `customers`

-   `id`
-   `name`
-   `phone`
-   `email` nullable
-   `address`
-   timestamps

#### `bookings`

-   `id`
-   `booking_code`
-   `customer_id`
-   `car_id`
-   `access_token` unique (tautan aman pelanggan)
-   `rental_type`
-   `start_at`
-   `end_at`
-   `pickup_location`
-   `return_location`
-   `total_days`
-   `price_per_day`
-   `driver_fee_per_day` default 0
-   `driver_fee_total` default 0
-   `discount_amount`
-   `total_price`
-   `booking_status`
-   `notes`
-   `approved_by` nullable
-   `approved_at` nullable
-   `payment_due_at` nullable
-   timestamps

#### `booking_status_histories`

-   `id`
-   `booking_id`
-   `changed_by` nullable
-   `old_status`
-   `new_status`
-   `description`
-   `created_at`

#### `booking_documents`

-   `id`
-   `booking_id`
-   `document_type`
-   `file_path`
-   `verification_status`
-   `verified_by` nullable
-   `verified_at` nullable
-   timestamps

#### `payments`

-   `id`
-   `booking_id`
-   `payment_code`
-   `payment_type`
-   `amount`
-   `payment_method`
-   `payment_date`
-   `proof_image` nullable
-   `payment_status`
-   `verified_by` nullable
-   `verified_at` nullable
-   `notes`
-   timestamps

#### `rental_handover`

-   `id`
-   `booking_id`
-   `staff_id`
-   `handover_date`
-   `fuel_level`
-   `odometer`
-   `condition_notes`
-   `handover_photo`
-   `customer_signature` nullable
-   `notes`
-   timestamps

#### `rental_returns`

-   `id`
-   `booking_id`
-   `staff_id`
-   `return_date`
-   `fuel_level`
-   `odometer`
-   `late_minutes`
-   `late_fee`
-   `damage_fee`
-   `additional_fee`
-   `total_additional_fee`
-   `condition_notes`
-   `return_photo`
-   timestamps

#### `vehicle_inspections`

-   `id`
-   `booking_id`
-   `car_id`
-   `inspection_type`
-   `inspected_by`
-   `inspection_date`
-   `condition_status`
-   `notes`
-   `photo`
-   timestamps

#### `driver_assignments`

-   `id`
-   `booking_id`
-   `driver_id`
-   `assigned_by`
-   `assigned_at`
-   `task_status`
-   `notes`
-   timestamps

#### `expenses`

-   `id`
-   `car_id` nullable
-   `category`
-   `description`
-   `amount`
-   `expense_date`
-   `proof_file` nullable
-   `created_by`
-   timestamps

#### Tabel pendukung

`promos`, `testimonials`, `settings`, `notifications`, `contacts`, dan
`password_reset_tokens` disusun sesuai kebutuhan fitur dan konvensi
Laravel.

### 11.3 Relasi utama

-   `users` one-to-one `driver_profiles` untuk akun sopir.
-   `categories` one-to-many `cars`.
-   `cars` one-to-many `car_images`.
-   `cars` one-to-many `car_maintenance`.
-   `customers` one-to-many `bookings`.
-   `cars` one-to-many `bookings`.
-   `bookings` one-to-many `payments`.
-   `bookings` one-to-many `booking_status_histories`.
-   `bookings` one-to-many `booking_documents`.
-   `bookings` one-to-one `rental_handover` (maksimal satu serah
    terima).
-   `bookings` one-to-one `rental_returns` (maksimal satu pengembalian).
-   `bookings` one-to-many `vehicle_inspections`.
-   `bookings` one-to-many `driver_assignments` (riwayat penugasan;
    hanya satu yang aktif).
-   `users` berelasi dengan aktivitas persetujuan, verifikasi,
    pemeriksaan, dan penugasan.

Relasi satu-ke-satu perlu didukung unique constraint pada foreign key
terkait.

### 11.4 ERD konseptual

``` mermaid
erDiagram
    USERS ||--o| DRIVER_PROFILES : has
    CATEGORIES ||--o{ CARS : categorizes
    CARS ||--o{ CAR_IMAGES : has
    CARS ||--o{ CAR_MAINTENANCE : undergoes
    CUSTOMERS ||--o{ BOOKINGS : makes
    CARS ||--o{ BOOKINGS : booked
    USERS o|--o{ BOOKINGS : approves
    BOOKINGS ||--o{ BOOKING_STATUS_HISTORIES : tracks
    BOOKINGS ||--o{ BOOKING_DOCUMENTS : requires
    BOOKINGS ||--o{ PAYMENTS : receives
    BOOKINGS ||--o| RENTAL_HANDOVER : starts
    BOOKINGS ||--o| RENTAL_RETURNS : ends
    BOOKINGS ||--o{ VEHICLE_INSPECTIONS : inspected
    BOOKINGS ||--o{ DRIVER_ASSIGNMENTS : assigns
    USERS ||--o{ DRIVER_ASSIGNMENTS : drives
    CARS o|--o{ EXPENSES : incurs
    USERS ||--o{ ACTIVITY_LOGS : performs
```

## 12. Kebutuhan Nonfungsional

### 12.1 Keamanan

-   Password menggunakan hashing bawaan Laravel.
-   Semua dashboard wajib melalui autentikasi.
-   Otorisasi diterapkan pada route, controller, dan operasi data yang
    relevan.
-   Validasi server-side diterapkan untuk seluruh input.
-   Form publik dilindungi dari spam dan penyalahgunaan.
-   Upload file membatasi ekstensi, MIME type, dan ukuran.
-   File sensitif disimpan secara privat.
-   Gunakan CSRF protection bawaan Laravel.
-   Hindari mass assignment yang tidak terkontrol.
-   Activity log mencatat perubahan penting.
-   Gunakan HTTPS pada lingkungan produksi.
-   Jangan menampilkan detail error atau kredensial database kepada
    publik.

### 12.2 Kinerja

-   Gunakan pagination pada tabel data.
-   Optimalkan query dan gunakan eager loading untuk mencegah N+1 query.
-   Kompres dan optimalkan gambar.
-   Gunakan cache untuk data publik yang jarang berubah jika diperlukan.
-   Hindari animasi berat yang menghambat penggunaan di perangkat
    mobile.
-   Dashboard menampilkan data berdasarkan periode dan kebutuhan, bukan
    memuat seluruh transaksi sekaligus.

### 12.3 Usability dan aksesibilitas

-   Antarmuka responsif untuk desktop, tablet, dan ponsel.
-   Navigasi dashboard konsisten.
-   Form memiliki label dan pesan validasi yang jelas.
-   Status menggunakan teks, bukan warna saja.
-   Tombol aksi penting memiliki konfirmasi.
-   Tampilan sopir dioptimalkan untuk penggunaan mobile.

### 12.4 Keandalan dan integritas data

-   Gunakan foreign key dan constraint database.
-   Proses persetujuan booking dan pembayaran menggunakan database
    transaction.
-   Hindari penghapusan permanen pada data transaksi yang sudah
    berjalan; gunakan pembatalan atau soft delete sesuai kebutuhan.
-   Sediakan backup database berkala.
-   Catat perubahan status dan aktor yang melakukan perubahan.

### 12.5 Kompatibilitas

-   Browser modern seperti Chrome, Edge, Firefox, dan Safari.
-   Lingkungan lokal Windows menggunakan Laragon.
-   Lingkungan produksi menggunakan server yang mendukung versi PHP dan
    ekstensi Laravel yang diperlukan.

## 13. Rancangan UI/UX

### 13.1 Identitas visual

Arah desain Arya Rental adalah premium automotive: - Warna utama: navy
gelap. - Warna dasar: putih dan abu-abu muda. - Warna aksen: biru atau
oranye. - Tipografi: Inter atau Plus Jakarta Sans. - Ikon: Lucide
Icons. - Komponen: kartu kendaraan, formulir pencarian, tabel, badge
status, modal, dan grafik.

### 13.2 Landing page

Urutan bagian yang disarankan: 1. Navbar sticky. 2. Hero section dengan
foto kendaraan utama. 3. Form pencarian mobil. 4. Armada unggulan. 5.
Keunggulan Arya Rental. 6. Pilihan layanan lepas kunci dan dengan sopir.
7. Cara pemesanan. 8. Promo. 9. Testimoni. 10. FAQ. 11. Kontak dan
footer.

Animasi: - Scroll reveal. - Parallax terbatas pada hero. - Hover
interaction pada kartu kendaraan. - Counter statistik. - Transisi
navigasi dan micro-interaction.

Animasi harus tetap memperhatikan performa, aksesibilitas, dan
preferensi `prefers-reduced-motion`.

### 13.3 Dashboard

Dashboard internal menggunakan: - Sidebar navigasi. - Topbar berisi
profil dan notifikasi. - Kartu ringkasan. - Grafik dan tabel. - Filter
tanggal. - Badge status. - Form modal atau halaman khusus untuk CRUD.

Dashboard sopir menggunakan layout lebih sederhana dan mobile-first.

## 14. Arsitektur Teknologi dan Struktur Aplikasi

### 14.1 Stack teknologi

  Lapisan               Teknologi
  --------------------- ----------------------------------------
  Backend               PHP 8.3+ dan Laravel 13
  Database              MySQL
  Local development     Laragon (MySQL 8.4)
  Template              Laravel Blade
  CSS                   Tailwind CSS
  JavaScript            JavaScript dan Alpine.js
  Animasi               GSAP dan/atau AOS
  Grafik                Chart.js
  Autentikasi           Laravel Fortify + view Blade
  Role dan permission   Spatie Laravel Permission
  PDF                   Laravel DomPDF atau library kompatibel
  Export Excel          Laravel Excel
  Version control       Git dan GitHub

Versi PHP, Laravel, dan package harus diverifikasi kompatibilitasnya
sebelum instalasi. Dependensi dikunci menggunakan `composer.lock` dan
lockfile frontend.

### 14.2 Struktur direktori yang disarankan

``` text
arya-rental/
├── app/
│   ├── Enums/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Public/
│   │   │   ├── Admin/
│   │   │   ├── Staff/
│   │   │   ├── Driver/
│   │   │   └── Owner/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Policies/
│   ├── Services/
│   └── Notifications/
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── resources/
│   ├── views/
│   │   ├── public/
│   │   ├── admin/
│   │   ├── staff/
│   │   ├── driver/
│   │   ├── owner/
│   │   ├── components/
│   │   └── layouts/
│   ├── css/
│   └── js/
├── routes/
│   ├── web.php
│   └── console.php
├── public/
├── storage/
└── tests/
```

### 14.3 Pemisahan tanggung jawab

-   **Controller:** menerima request dan mengembalikan response.
-   **Form Request:** validasi input.
-   **Model:** relasi dan interaksi database.
-   **Service:** logika bisnis seperti ketersediaan, persetujuan
    booking, pembayaran, dan pengembalian.
-   **Policy/Middleware:** otorisasi.
-   **Notification:** pemberitahuan.
-   **Enum:** daftar status yang konsisten.

## 15. Rancangan URL

### Publik

  URL                Fungsi
  ------------------ ----------------------------
  `/`                Beranda
  `/armada`          Katalog mobil
  `/armada/{slug}`   Detail mobil
  `/layanan`         Layanan rental
  `/tentang-kami`    Profil
  `/kontak`          Kontak
  `/pemesanan`       Form booking
  `/cek-pemesanan`   Pemeriksaan status booking

### Internal

  Prefix        Role
  ------------- ---------
  `/admin/*`    Admin
  `/staff/*`    Staf
  `/driver/*`   Sopir
  `/owner/*`    Pemilik

Seluruh route internal harus menggunakan middleware autentikasi dan
pemeriksaan permission. URL bukan mekanisme keamanan; otorisasi tetap
harus diterapkan pada setiap aksi dan data.

## 16. Rencana Implementasi

Pengembangan dilakukan secara bertahap agar setiap modul dapat diuji
sebelum modul berikutnya dibuat.

  -----------------------------------------------------------------------
  Tahap                   Pekerjaan               Output
  ----------------------- ----------------------- -----------------------
  1\. Setup               Instalasi Laravel,      Project berjalan
                          konfigurasi Laragon,    
                          database, Git           

  2\. Fondasi database    Migration, model,       Database siap
                          relasi, seeder,         
                          constraint              

  3\. Autentikasi         Login, logout, role,    Akses internal
                          permission, middleware  

  4\. Landing page        Layout, navbar, hero,   Website publik
                          animasi, footer         

  5\. Armada              CRUD kategori, mobil,   Manajemen kendaraan
                          galeri, harga           

  6\. Booking             Pencarian, formulir,    Alur pemesanan
                          kode booking, approval  

  7\. Pembayaran          Upload bukti,           Modul pembayaran
                          verifikasi, DP,         
                          pelunasan               

  8\. Operasional         Serah terima, inspeksi, Proses rental
                          pengembalian, biaya     

  9\. Sopir dan staf      Penugasan, jadwal,      Operasional multi-role
                          dashboard role          

  10\. Pemilik            Dashboard analitik dan  Monitoring bisnis
                          laporan                 

  11\. Penyempurnaan      Export, notifikasi,     Fitur pendukung
                          promo, audit log        

  12\. Pengujian          Functional, security,   Kandidat rilis
                          responsive, concurrency 
  -----------------------------------------------------------------------

### 16.1 Rekomendasi urutan pengerjaan detail

1.  Pastikan project Laravel dapat berjalan di Laragon.
2.  Buat migration dan seeder secara berurutan mengikuti foreign key.
3.  Buat model beserta relasi Eloquent.
4.  Implementasikan autentikasi dan role.
5.  Buat layout publik dan dashboard.
6.  Selesaikan CRUD kendaraan.
7.  Selesaikan proses booking dari publik sampai approval.
8.  Uji benturan jadwal sebelum melanjutkan.
9.  Implementasikan pembayaran manual.
10. Implementasikan serah terima dan pengembalian.
11. Implementasikan sopir dan staf.
12. Implementasikan laporan pemilik.
13. Lakukan pengujian menyeluruh.

### 16.2 Tahap rilis

1.  **Inti:** login dan role, data mobil, booking publik, persetujuan,
    cek benturan.
2.  **Operasional:** pembayaran, sopir, serah terima, pengembalian.
3.  **Pelengkap:** laporan, PDF/Excel, promo, testimoni, notifikasi,
    animasi.

## 17. Strategi Pengujian dan Acceptance Criteria

### 17.1 Pengujian fungsional

  -----------------------------------------------------------------------
  ID                      Skenario                Hasil yang diharapkan
  ----------------------- ----------------------- -----------------------
  TC-01                   Pengunjung membuka      Halaman tampil dengan
                          landing page            benar

  TC-02                   Pengunjung mencari      Hasil sesuai filter
                          mobil                   

  TC-03                   Pengunjung mengirim     Booking tersimpan dan
                          booking tanpa login     kode unik muncul

  TC-04                   Pengunjung mengirim     Sistem menolak dan
                          tanggal tidak valid     menampilkan pesan

  TC-05                   Admin menyetujui        Status berubah menjadi
                          booking yang tersedia   approved

  TC-06                   Admin menyetujui        Sistem menolak
                          booking yang bentrok    persetujuan

  TC-07                   Admin menolak booking   Status rejected dan
                                                  alasan tercatat

  TC-08                   Pelanggan mengunggah    Bukti tersimpan secara
                          bukti pembayaran        privat

  TC-09                   Admin memverifikasi     Pembayaran masuk
                          pembayaran              perhitungan tagihan

  TC-10                   Sopir membuka tugas     Akses ditolak
                          milik sopir lain        

  TC-11                   Staf memproses          Data pengembalian
                          pengembalian            tersimpan

  TC-12                   Mobil dinyatakan perlu  Mobil tidak tersedia
                          perbaikan               untuk booking

  TC-13                   Pemilik membuka laporan Data sesuai transaksi
                          periode                 dalam periode

  TC-14                   Sopir membuka URL admin Akses ditolak
  -----------------------------------------------------------------------

### 17.2 Pengujian keamanan

-   Akses langsung ke URL dashboard tanpa login.
-   Akses lintas role.
-   Manipulasi ID booking.
-   Upload file dengan tipe tidak diizinkan.
-   Percobaan melihat dokumen pelanggan lain.
-   CSRF pada formulir.
-   Validasi input dan mass assignment.
-   Percobaan menyetujui booking yang sudah diproses pengguna lain.

### 17.3 Acceptance criteria rilis awal

Rilis awal dapat diterima jika: - Semua fitur P0 berjalan. - Tidak ada
celah akses lintas role yang diketahui pada pengujian. - Booking dan
pembayaran tercatat konsisten. - Benturan jadwal dicegah pada proses
persetujuan. - Landing page dan dashboard dapat digunakan pada desktop
dan ponsel. - Proses serah terima dan pengembalian dapat diselesaikan. -
Backup database dan prosedur pemulihan tersedia.

## 18. Risiko dan Mitigasi

  -----------------------------------------------------------------------
  Risiko                  Dampak                  Mitigasi
  ----------------------- ----------------------- -----------------------
  Double booking          Dua pelanggan mendapat  Validasi jadwal dan
                          jadwal mobil yang sama  transaksi database saat
                                                  approval

  Bukti pembayaran palsu  Kerugian finansial      Verifikasi manual dan
                                                  pencatatan petugas

  Kebocoran dokumen       Penyalahgunaan data     Private storage dan
                          pelanggan               otorisasi file

  Jadwal sopir            Operasional terganggu   Validasi ketersediaan
  bertabrakan                                     sopir

  Data status tidak       Laporan keliru          Centralized service dan
  konsisten                                       transaksi database

  Kesalahan input staf    Data operasional tidak  Validasi, konfirmasi,
                          akurat                  dan activity log

  Website lambat          Pengalaman pengguna     Optimasi gambar, query,
                          menurun                 dan animasi

  Kehilangan data         Operasional terganggu   Backup berkala dan uji
                                                  pemulihan
  -----------------------------------------------------------------------

## 19. Pengembangan Lanjutan

Setelah versi awal stabil, fitur berikut dapat dipertimbangkan: -
Payment gateway. - Integrasi WhatsApp API untuk notifikasi otomatis. -
Peta lokasi penjemputan. - GPS tracking armada. - Multi-cabang. -
Aplikasi mobile sopir. - Pengingat servis otomatis. - Program loyalitas
pelanggan. - Dashboard analitik lebih mendalam. - Integrasi akuntansi.

Fitur lanjutan tidak boleh menghambat penyelesaian alur inti rental.

## 20. Asumsi dan Keputusan yang Masih Perlu Ditetapkan

Rancangan ini menggunakan beberapa asumsi yang perlu dikonfirmasi oleh
pemilik bisnis sebelum produksi:

1.  Jam operasional dan zona waktu.
2.  Aturan minimal dan maksimal durasi rental.
3.  Toleransi keterlambatan pengembalian.
4.  Besaran DP dan batas waktu pelunasan.
5.  Kebijakan pembatalan dan pengembalian dana.
6.  Daftar rekening pembayaran.
7.  Persyaratan dokumen lepas kunci.
8.  Kebijakan biaya sopir dan biaya perjalanan.
9.  Aturan pengambilan dan pengembalian di lokasi berbeda.
10. Format invoice dan identitas usaha.
11. Masa penahanan sementara kendaraan ketika booking masih pending,
    jika diperlukan.
12. Kebijakan penyimpanan dan penghapusan data pelanggan.

Versi 1.1 memakai asumsi sementara: zona waktu `Asia/Jakarta` dan
hitungan sewa per 24 jam. Batas pembayaran (`payment_due_at`) disimpan di
`settings` agar bisa diubah.

Nilai dan kebijakan tersebut tidak ditetapkan secara sepihak dalam PRD
ini karena harus mengikuti keputusan bisnis Arya Rental.

## 21. Definisi Selesai (Definition of Done)

Produk dinyatakan memenuhi rancangan jika: - \[ \] Website publik
selesai dan responsif. - \[ \] Landing page memiliki animasi yang
optimal. - \[ \] Katalog dan detail mobil terhubung ke database. - \[ \]
Pelanggan dapat mengajukan booking tanpa login. - \[ \] Kode booking
unik dihasilkan. - \[ \] Admin dapat menyetujui dan menolak booking. -
\[ \] Sistem mencegah benturan jadwal mobil dan sopir. - \[ \]
Pembayaran manual dapat dicatat dan diverifikasi. - \[ \] Admin dapat
mengelola kendaraan dan pelanggan. - \[ \] Staf dapat memproses serah
terima dan pengembalian. - \[ \] Sopir dapat melihat dan memperbarui
tugas miliknya. - \[ \] Pemilik dapat melihat laporan. - \[ \] Hak akses
setiap role berjalan sesuai ketentuan. - \[ \] Dokumen dan bukti
pembayaran terlindungi. - \[ \] Pengujian fungsional dan keamanan dasar
lulus. - \[ \] Backup dan pemulihan database telah diuji.

------------------------------------------------------------------------

## Penutup

PRD ini menjadi acuan kebutuhan produk Arya Rental untuk proses desain,
perancangan database, implementasi Laravel, pengujian, dan pengembangan
berikutnya. Perubahan kebutuhan setelah implementasi dimulai perlu
dicatat sebagai revisi agar fitur, database, dan alur bisnis tetap
konsisten.

**Nama proyek:** Arya Rental\
**Dokumen:** Product Requirements Document\
**Versi:** 1.1

## Riwayat Perubahan

**1.1 (12 Desember 2026)**

-   Laravel 13, Laragon, dan Fortify menggantikan Laravel 12, XAMPP, dan
    Breeze.
-   Menambah kebutuhan autentikasi (AUTH-01 sampai AUTH-04).
-   Menghapus tabel `roles` manual; menambah `driver_profiles` dan `faqs`.
-   Waktu rental memakai `start_at` dan `end_at`.
-   Menambah status `expired`, status tugas `rejected`, dan jenis
    pembayaran `refund`.
-   Menambah biaya sopir, `slug` mobil, dan token akses booking.
-   Memperjelas penguncian jadwal, keterlambatan, dan unggah dokumen.
-   Tahap 6: pemesanan lepas kunci wajib mengunggah KTP dan SIM, dan
    tidak bisa disetujui tanpa keduanya.
