# Roadmap Implementasi
## Sistem Informasi Perpustakaan Kejaksaan Tinggi Jawa Barat

**Status dokumen:** acuan implementasi dan kesiapan operasional  
**Tanggal pembaruan:** 19 Agustus 2026  
**Versi scope:** v1 — layanan katalog publik dan administrasi perpustakaan internal

---

## 1. Tujuan Dokumen

Dokumen ini menyatukan status fitur yang sudah tersedia, pekerjaan yang masih harus dilakukan, target kualitas sistem, serta kriteria penerimaan sebelum aplikasi digunakan secara resmi.

Dokumen ini bukan pengganti dokumen kebutuhan dan aturan bisnis. Dokumen terkait tetap menjadi rujukan utama:

- [`PRD.md`](PRD.md) — tujuan, pengguna, scope, dan kebutuhan fungsional.
- [`RULES.md`](RULES.md) — aturan bisnis yang wajib dipatuhi aplikasi.
- [`ARCHITECTURE.md`](ARCHITECTURE.md) — arsitektur, stack, dan pertimbangan deployment.
- [`DATABASE_SCHEMA.md`](DATABASE_SCHEMA.md) — tabel, relasi, dan aturan data.
- [`DESIGN_GUIDELINES.md`](DESIGN_GUIDELINES.md) — prinsip visual, palet, dan komponen UI.
- [`CLAUDE.md`](CLAUDE.md) — konvensi kerja dan batasan implementasi proyek.

Status dalam dokumen ini menggambarkan kondisi codebase saat dokumen diperbarui. Setiap perubahan fitur harus memperbarui status dan acceptance criteria yang relevan.

---

## 2. Konteks, Tujuan, dan Batasan

Aplikasi ditujukan untuk mendigitalkan buku tamu, menyediakan katalog buku read-only bagi pengunjung, serta membantu petugas mencatat koleksi dan sirkulasi buku secara manual.

### 2.1 Tujuan produk

1. Pengunjung dapat mengisi buku tamu digital sebelum melihat katalog.
2. Pengunjung dapat menemukan buku dan mengetahui ketersediaannya sebelum datang ke rak.
3. Petugas dapat mengelola buku, kategori, peminjaman, dan pengembalian.
4. Admin dapat melihat rekap pengunjung dan sirkulasi untuk kebutuhan administrasi.
5. Data pengunjung terlindungi dan tidak tampil pada area publik.

### 2.2 Peran pengguna

| Peran | Akses |
|---|---|
| Tamu/pengunjung | Mengisi kunjungan dan melihat katalog serta detail buku. |
| Admin/petugas | Mengelola buku, kategori, peminjaman, pengembalian, dashboard, dan laporan pengunjung. |
| Superadmin | Seluruh akses admin serta mengelola akun admin lain. |

### 2.3 Batasan scope v1

- Peminjaman dilakukan secara fisik dan dicatat manual oleh petugas.
- Pengunjung tidak memiliki akun dan tidak melakukan checkout/reservasi online.
- Data pengunjung bukan data akun dan tidak digunakan untuk login.
- Teknologi target: Laravel 11, Livewire 3, Tailwind CSS 3, MySQL 8, dan Laravel Breeze/Volt.
- Barcode, RFID, integrasi kepegawaian, notifikasi eksternal, dan multi-cabang bukan kebutuhan v1 kecuali ada persetujuan scope baru.

---

## 3. Status Fitur Saat Ini

### Legenda

- **Selesai** — alur utama tersedia dan sudah terlihat pada codebase.
- **Sebagian** — fungsi dasar tersedia, tetapi masih membutuhkan hardening, kelengkapan, atau verifikasi tambahan.
- **Belum** — belum tersedia sebagai fitur operasional.
- **Di luar scope v1** — tidak perlu dibuat tanpa perubahan kebutuhan.

### 3.1 Modul publik

| Fitur | Status | Catatan dan bukti implementasi |
|---|---|---|
| Landing page perpustakaan | Selesai | Route publik `/` dan halaman identitas perpustakaan. |
| Form buku tamu | Selesai | `/kunjungan`; field wajib nama, instansi/unit, keperluan; NIP dan nomor HP opsional. |
| Penyimpanan kunjungan | Selesai | Data disimpan ke tabel `visitors`. |
| Jumlah kunjungan hari ini | Selesai | Ditampilkan pada form dan diperbarui dengan Livewire polling. Hanya angka agregat yang terlihat publik. |
| Gate sebelum katalog | Selesai | Middleware `visitor.checked` melindungi `/katalog` dan `/katalog/{book}`. |
| Masa berlaku session kunjungan | Selesai | Session dibersihkan ketika tidak ada, tidak lengkap, atau tanggalnya berbeda dari hari berjalan. |
| Katalog read-only | Selesai | Menampilkan buku dengan pagination. Tidak ada aksi pinjam online. |
| Pencarian katalog | Selesai | Pencarian judul dan penulis. |
| Filter katalog | Selesai | Filter kategori dan status ketersediaan. |
| Detail buku | Selesai | Menampilkan metadata, kategori, stok, status, dan arahan untuk menghubungi petugas. |
| Perlindungan privasi publik | Selesai secara desain | Data pribadi pengunjung tidak ditampilkan di katalog atau landing page; perlu regression test berkelanjutan. |
| Koreksi data kunjungan oleh admin | Belum | Aturan R-05 mengizinkan koreksi oleh admin, tetapi workflow edit/koreksi dan audit perubahannya belum tersedia. |

### 3.2 Modul admin dan autentikasi

| Fitur | Status | Catatan dan bukti implementasi |
|---|---|---|
| Login petugas | Sebagian | Form login Livewire/Volt, rate limiting, dan session regeneration tersedia; query pembatasan role perlu diverifikasi pada database target dan dilindungi regression test sebelum production. |
| Reset/konfirmasi/verifikasi auth | Sebagian | Alur Breeze tersedia dan tampilan auth sudah disesuaikan; perlu regression test menyeluruh pada environment target. |
| Registrasi publik | Selesai dinonaktifkan | Route registrasi publik dihapus agar pengunjung tidak dapat membuat akun admin. |
| Logout | Selesai | Session invalidation dan regenerasi token. |
| Proteksi route admin | Selesai | Middleware `auth` + `admin`; manajemen pengguna ditambah `superadmin`. |
| Dashboard | Selesai | Statistik buku, stok, peminjaman aktif, dan kunjungan hari ini. |
| Manajemen user admin | Selesai dasar | Superadmin dapat menambah/menghapus akun admin melalui `UserManager`; perlu audit log dan authorization action-level untuk hardening. |
| UI responsive dan aksesibel | Sebagian | Layout, focus state, loading state, dan pesan validasi tersedia; perlu uji perangkat nyata dan audit aksesibilitas. |

### 3.3 Koleksi dan kategori

| Fitur | Status | Catatan dan gap |
|---|---|---|
| CRUD buku | Selesai dasar | Form dan pagination tersedia. |
| CRUD kategori | Selesai | Kategori digunakan sebagai relasi wajib buku. |
| Search admin | Selesai | Pencarian judul dan penulis dengan pagination. |
| Validasi stok | Selesai dasar | `stok_tersedia` tidak boleh negatif atau melebihi `stok`; model juga memvalidasi saat saving. |
| Validasi ISBN | Sebagian | Regex dasar tersedia; checksum dan normalisasi ISBN belum diterapkan. |
| Proteksi hapus buku aktif | Selesai dasar | Buku dengan loan aktif ditolak penghapusannya; foreign key juga mencegah penghapusan terkait. Perlu test regresi khusus. |
| Arsip/soft delete buku | Belum | Belum ada status arsip atau pemulihan buku. |
| Upload dan lifecycle cover | Sebagian | Kolom cover tersedia, tetapi workflow upload, validasi file, penghapusan file lama, dan storage production perlu dipastikan. |
| Riwayat perubahan buku | Belum | Belum ada audit/version history. |

### 3.4 Sirkulasi

| Fitur | Status | Catatan dan gap |
|---|---|---|
| Peminjaman manual | Selesai | Hanya admin login; stok dikurangi dalam transaction dan row lock. |
| Validasi stok kosong | Selesai | Transaksi ditolak ketika `stok_tersedia` kurang dari satu. |
| Pengembalian manual | Selesai | Status dan tanggal kembali diisi, stok dikembalikan dalam transaction. |
| Pencegahan pengembalian ganda | Selesai dasar | Loan yang sudah memiliki tanggal kembali dilewati; perlu test konkurensi. |
| Jatuh tempo default | Selesai | Default form tujuh hari dan dapat disesuaikan petugas. |
| Status terlambat | Sebagian | Dihitung melalui `current_status` saat query/render; belum ada scheduler yang menyimpan status secara berkala. |
| Pencarian/filter transaksi | Selesai dasar | Search peminjam dan filter status tersedia. |
| Anggota terdaftar | Belum | Saat ini identitas peminjam disimpan sebagai teks pada loan. |
| Denda | Belum | Belum ada tarif, perhitungan nominal, pembayaran, atau status pelunasan. Kebijakan nominal harus disetujui sebelum implementasi. |
| Perpanjangan | Belum | Belum ada aturan batas, histori, atau aksi perpanjangan. |
| Riwayat sirkulasi per anggota/buku | Belum | Memerlukan model anggota atau query histori yang lebih lengkap. |

### 3.5 Laporan dan administrasi

| Fitur | Status | Catatan dan gap |
|---|---|---|
| Laporan pengunjung | Selesai dasar | Pagination, search, dan filter tanggal. Hanya admin. |
| Laporan peminjaman | Selesai dasar | Daftar, filter status, dan status terlambat terhitung. |
| Export pengunjung | Selesai | CSV streaming dan mengikuti filter aktif. |
| Export peminjaman | Selesai | CSV streaming, chunked, dan mengikuti filter aktif. |
| Export Excel/PDF | Sebagian | Export `.xlsx` tersedia untuk laporan pengunjung dan peminjaman, mengikuti filter aktif; PDF dan template laporan resmi belum dibuat. |
| Rekap periodik | Sebagian | Dashboard memiliki angka ringkas; rekap harian/bulanan dan grafik belum lengkap. |
| Audit log export/perubahan | Belum | Belum ada pencatatan siapa melakukan export atau perubahan data. |
| Backup dan restore | Belum | Belum ada prosedur otomatis dan latihan pemulihan terdokumentasi. |

---

## 4. Prioritas Roadmap

Prioritas menggunakan **P0** (wajib sebelum operasional resmi), **P1** (penting setelah MVP stabil), dan **P2** (opsional berdasarkan kebutuhan).

### Fase 0 — Stabilisasi dan keamanan dasar (P0)

**Tujuan:** memastikan fitur yang sudah ada aman, konsisten, dan dapat diuji.

**Pekerjaan:**

- Tambahkan feature test untuk gate katalog, masa berlaku session, CRUD buku, aturan stok, pengembalian, penghapusan buku aktif, role, privacy, dan export.
- Tambahkan authorization pada setiap aksi Livewire penting, bukan hanya mengandalkan visibilitas menu.
- Rapikan error handling transaksi agar kegagalan database/stok menghasilkan pesan operasional yang jelas.
- Verifikasi `.env`, secret management, HTTPS, secure cookies, `APP_DEBUG=false`, permission storage, dan konfigurasi database production.
- Pastikan data visitor tidak pernah masuk response publik selain agregat yang memang dirancang untuk ditampilkan.

**Kriteria selesai:**

- Test business-critical lulus di database testing.
- Admin biasa tidak dapat menjalankan aksi superadmin melalui request langsung.
- Tidak ada credential production di repository.
- Error transaksi tidak menampilkan stack trace atau data sensitif pada production.

### Fase 1 — Penyelesaian MVP operasional (P0/P1)

**Tujuan:** menutup gap yang langsung memengaruhi pekerjaan petugas.

**Pekerjaan:**

- Tambahkan scheduler/command overdue jika status perlu disimpan permanen; pertahankan accessor sebagai fallback bila sesuai desain.
- Sempurnakan validasi ISBN dan aturan perubahan stok ketika buku memiliki loan aktif.
- Tambahkan filter rentang tanggal dan rekap laporan yang disetujui instansi.
- Pertimbangkan template CSV yang aman dari formula injection dan format laporan yang dibutuhkan petugas.
- Tambahkan mekanisme arsip buku bila buku tidak boleh dihapus secara fisik.

**Kriteria selesai:**

- Status terlambat konsisten setelah scheduler dan ketika halaman dibuka.
- Perubahan stok tidak dapat membuat stok tersedia melebihi total atau menjadi negatif.
- Laporan dapat difilter sesuai periode dan hasil export identik dengan filter layar.
- Buku aktif tidak hilang dari histori transaksi.

### Fase 2 — Penguatan sirkulasi (P1)

**Tujuan:** membuat pencatatan peminjam dan kebijakan keterlambatan lebih terstruktur.

**Pekerjaan:**

- Tambahkan tabel/model anggota dengan kebijakan yang disepakati.
- Integrasikan anggota secara opsional terlebih dahulu agar histori loan lama tidak rusak, atau lakukan migrasi penuh setelah mapping disetujui.
- Tambahkan denda setelah tarif, masa tenggang, pembulatan, dan status pembayaran disahkan.
- Tambahkan perpanjangan dengan batas dan aturan konflik yang jelas.
- Tambahkan riwayat transaksi per anggota, buku, periode, dan petugas.

**Kriteria selesai:**

- Loan baru dapat ditelusuri ke anggota bila fitur anggota diaktifkan.
- Denda dapat dihitung ulang secara deterministik dan memiliki jejak pembayaran.
- Perpanjangan tidak mengizinkan tanggal tidak valid atau perpanjangan tanpa batas.
- Histori transaksi lama tetap terbaca.

### Fase 3 — Kesiapan production dan operasi (P0 sebelum go-live)

**Tujuan:** memastikan sistem dapat dipantau, dipulihkan, dan dipelihara.

**Pekerjaan:**

- Tetapkan target uptime, jadwal backup, retention, dan RTO/RPO bersama pemilik sistem.
- Buat backup otomatis terenkripsi dan lakukan restore drill berkala.
- Tambahkan audit log untuk login penting, perubahan koleksi, sirkulasi, user admin, dan export data.
- Pantau health endpoint `/up`, exception, latency, database, storage, queue/mail bila digunakan, dan scheduler.
- Siapkan log rotation, alerting, prosedur rollback, dan runbook operasional.
- Tambahkan CI untuk lint, test, build asset, migration smoke test, dan pemeriksaan dependency.

**Kriteria selesai:**

- Restore backup berhasil di environment terisolasi dan waktunya tercatat.
- Tim dapat mengetahui kegagalan aplikasi tanpa menunggu laporan pengguna.
- Deployment dan rollback dapat dijalankan ulang berdasarkan runbook.
- Tidak ada data visitor pada log yang tidak diperlukan.

### Fase 4 — Pengembangan opsional (P2)

Dikerjakan hanya jika ada kebutuhan, anggaran, dan persetujuan scope baru:

- Export Excel/PDF dengan format resmi.
- Import buku dari template Excel.
- Barcode/RFID untuk skala koleksi atau transaksi yang lebih besar.
- Notifikasi email/SMS/WhatsApp.
- Koleksi digital/e-book.
- Integrasi sistem kepegawaian atau SSO.
- Multi-cabang dan multi-lokasi.

---

## 5. Non-Functional Requirements

Status **belum tercapai** berarti belum ada bukti production yang memadai, bukan berarti desain awal tidak mempertimbangkannya.

| Aspek | Kondisi saat ini | Target dan bukti verifikasi |
|---|---|---|
| **Performance** | Pagination, eager loading, index judul/penulis, dan export chunking sudah ada. Belum ada benchmark atau query profiling formal. | Katalog memenuhi target PRD (<2 detik pada dataset sekitar 2.000 buku) di environment target; ukur p95 latency, query count, dan waktu export dengan dataset uji. Evaluasi full-text search/cache bila data meningkat. |
| **Reliability** | Transaction dan `lockForUpdate()` menjaga konsistensi stok; validasi model/form tersedia. | Tidak ada stok negatif/over-count pada uji konkurensi; error transaksi rollback; test regresi bisnis lulus; error production memiliki fallback yang aman. |
| **Availability** | Endpoint health Laravel tersedia, tetapi belum ada uptime monitoring, failover, atau prosedur restore. | Tetapkan SLA internal, backup/restore, monitoring `/up`, alert, dan runbook. Verifikasi restore drill serta downtime terukur. |
| **Maintainability** | Struktur Guest/Admin, dokumentasi, Livewire, dan token UI sudah dipisah. Beberapa view sangat padat dan ada layout duplikat. | Patuhi konvensi proyek, pecah query/service yang tumbuh, rapikan view, review migration/dependency, dan dokumentasikan perubahan. Ukur melalui code review dan CI. |
| **Security** | Auth role, CSRF, hashing, rate limiting, session regeneration, validation, dan privacy gate sudah ada. | HTTPS, `APP_DEBUG=false`, secure cookies, security headers, authorization action-level, audit log, secret scanning, dependency updates, CSV injection defense, dan security test sebelum go-live. |
| **Usability** | Bahasa Indonesia, responsive layout, search/filter, pagination, loading state, focus state, dan feedback validasi tersedia. | Uji minimal pada mobile/tablet/desktop dengan petugas dan pengunjung; task utama dapat diselesaikan tanpa instruksi teknis; keyboard dan screen reader smoke test. |
| **Flexibility** | Laravel monolith dan model terpisah mudah dikembangkan; role sudah tersedia. Kebijakan tujuh hari dan pilihan tertentu masih hardcode. | Pindahkan kebijakan yang sering berubah ke konfigurasi/tabel pengaturan setelah kebutuhan stabil; migration backward-compatible dan feature flag bila perlu. |
| **Portability** | Target Laravel/PHP/MySQL dan konfigurasi `.env` jelas; dapat dijalankan pada Apache/Nginx + PHP-FPM. | Sediakan `.env.example`, dokumentasikan versi runtime, storage/mail/session, dan jalankan deployment smoke test pada environment staging yang menyerupai production. |
| **Testability** | Test auth dan scaffold tersedia, tetapi test fitur bisnis masih kurang luas. | Coverage feature-critical untuk gate, role, stok/transaction, privacy, export, dan error path; CI menjalankan test, lint, build, dan migration test. Coverage angka ditetapkan setelah baseline. |
| **Interoperability** | CSV dapat dibuka di spreadsheet umum. Belum ada API/integrasi eksternal. | CSV memakai schema/encoding terdokumentasi; API/import hanya dibuat bila ada consumer dan kontrak data yang disetujui. Tidak membuat integrasi yang belum dibutuhkan. |
| **Fault tolerance** | Row lock dan transaction menangani konflik stok; belum ada retry/fallback untuk database, mail, storage, atau queue. | Uji kegagalan komponen yang relevan; rollback aman; retry idempotent untuk job eksternal; pesan pengguna tidak membocorkan detail internal. |
| **Observability** | Log Laravel dan dashboard bisnis tersedia; health route tersedia. Belum ada structured log, metrics, tracing, atau alerting. | Correlation/request ID bila diperlukan, error tracking, p95 latency, DB/storage health, scheduler status, audit log, dan alert dengan owner serta runbook. |
| **Cost-effectiveness** | Monolith Livewire mengurangi kebutuhan API server/infrastruktur tambahan; CSV dan pagination hemat resource. | Ukur biaya hosting, backup, monitoring, dan maintenance terhadap volume pengguna; pilih fitur seperti barcode/API hanya jika manfaat operasional melebihi biaya. |

---

## 6. Acceptance Criteria Fungsional

### Tamu dan privasi

- [ ] Pengunjung dapat membuka landing page dan form kunjungan.
- [ ] Field wajib divalidasi; data valid tersimpan satu kali per submit.
- [ ] Jumlah kunjungan ditampilkan sebagai agregat tanpa data pribadi.
- [ ] `/katalog` dan detail buku mengarahkan session yang belum valid ke `/kunjungan`.
- [ ] Session berbeda hari dibersihkan dan tidak dapat membuka katalog.
- [ ] Katalog tidak menyediakan checkout atau peminjaman online.
- [ ] Tidak ada nama, NIP, atau nomor HP pengunjung pada response publik.

### Koleksi dan kategori

- [ ] Admin dapat membuat, membaca, mengubah, dan menghapus data sesuai aturan.
- [ ] Buku selalu memiliki kategori valid.
- [ ] `stok_tersedia` tidak negatif dan tidak melebihi `stok`.
- [ ] Buku stok nol tetap tampil sebagai tidak tersedia.
- [ ] Buku dengan peminjaman aktif tidak dapat dihapus.
- [ ] Search, pagination, dan filter tetap berfungsi setelah perubahan data.

### Sirkulasi

- [ ] Hanya admin/superadmin login yang dapat mencatat loan.
- [ ] Loan stok nol ditolak tanpa perubahan parsial.
- [ ] Peminjaman mengurangi stok tepat satu dan pengembalian menambah tepat satu.
- [ ] Pengembalian kedua tidak menambah stok lagi.
- [ ] Jatuh tempo tidak lebih awal dari tanggal pinjam.
- [ ] Status terlambat tampil sesuai tanggal jatuh tempo dan tanggal kembali.
- [ ] Setiap transaksi menyimpan petugas yang mencatat.

### Admin, laporan, dan export

- [ ] Admin biasa tidak dapat mengakses manajemen user.
- [ ] Superadmin dapat mengelola user sesuai kebijakan.
- [ ] Data visitor hanya dapat diakses admin.
- [ ] Export hanya dapat dilakukan admin dan mengikuti filter aktif.
- [x] Export XLSX pengunjung dan peminjaman tersedia; CSV tetap dipertahankan sebagai format kompatibilitas.
- [x] File export memiliki header, encoding, kolom, dan urutan data yang terdokumentasi.
- [ ] Error dan status loading dapat dipahami petugas.

---

## 7. Test Plan

| Jenis test | Cakupan minimum |
|---|---|
| Unit/model | Status loan, aturan stok, ISBN, tanggal jatuh tempo, role helper. |
| Feature/integration | Visitor form, session gate, katalog, CRUD buku/kategori, loan/return, dashboard, laporan, export. |
| Authorization/security | Guest vs admin vs superadmin, direct request ke action, CSRF, rate limit, privacy response, route protection. |
| Concurrency | Dua peminjaman terhadap stok terakhir; pengembalian ganda; rollback ketika transaksi gagal. |
| Regression auth | Login role valid, password salah, reset password, confirm password, logout, registrasi publik tetap 404. |
| Accessibility/usability | Keyboard focus, label-input, error announcement, responsive viewport, loading state, bahasa UI. |
| Performance | Dataset 2.000+ buku, pagination, search/filter, katalog p95, export dataset besar. |
| Deployment smoke | Fresh migration, seed development, storage, cache, scheduler, health endpoint, production config. |

Semua test business-critical harus berjalan di CI sebelum merge. Test yang membutuhkan kebijakan belum diputuskan (misalnya tarif denda) ditambahkan setelah keputusan bisnis terdokumentasi.

---

## 8. Checklist Deployment dan Operasi

### Konfigurasi dan keamanan

- [ ] `.env` production dibuat dari secret manager atau prosedur aman; tidak di-commit.
- [ ] `APP_ENV=production` dan `APP_DEBUG=false`.
- [ ] `APP_KEY` unik dan tersimpan aman.
- [ ] HTTPS aktif dengan sertifikat valid dan redirect HTTP sesuai kebijakan.
- [ ] Cookie production secure, HTTP-only, dan SameSite sesuai kebutuhan.
- [ ] Database user memakai least privilege.
- [ ] Security headers dan kebijakan CSP ditinjau.
- [ ] Dependency PHP/Node dipindai dan diperbarui terjadwal.

### Deploy aplikasi

- [ ] Versi PHP, extension, MySQL, Node, dan npm terdokumentasi.
- [ ] Migration dijalankan setelah backup dan pada maintenance plan yang sesuai.
- [ ] `php artisan storage:link` dan permission storage benar.
- [ ] Asset production dibangun (`npm run build`).
- [ ] `php artisan config:cache`, `route:cache`, dan `view:cache` dijalankan sesuai prosedur.
- [ ] Queue/mail dikonfigurasi hanya bila fitur tersebut digunakan.
- [ ] Scheduler `schedule:run` dikonfigurasi bila overdue/backup memakai scheduler.
- [ ] Health endpoint `/up` dapat dipantau dari monitoring.
- [ ] Rollback release terdokumentasi dan pernah diuji di staging.

### Backup dan pemulihan

- [ ] Backup database terjadwal dan terenkripsi.
- [ ] Backup file cover/storage dilakukan jika cover digunakan.
- [ ] Retention dan lokasi backup ditetapkan.
- [ ] Restore drill dilakukan pada environment terisolasi.
- [ ] RPO/RTO disepakati dengan pemilik sistem.

### Monitoring dan respons insiden

- [ ] Error application dan failed job dipantau.
- [ ] Latency, status HTTP 5xx, database, disk, storage, dan uptime dipantau.
- [ ] Scheduler, queue, dan mail failure memiliki alert jika digunakan.
- [ ] Log rotation aktif dan log tidak memuat password atau data pribadi yang tidak perlu.
- [ ] Owner, severity, jalur eskalasi, dan runbook insiden tersedia.
- [ ] Audit log perubahan sensitif tersedia sebelum akses production diperluas.

### Privacy dan retensi

- [ ] Data visitor hanya terlihat pada admin berwenang.
- [ ] Export visitor memerlukan autentikasi dan otorisasi.
- [ ] Retensi data visitor ditentukan sesuai kebutuhan administrasi dan kebijakan instansi.
- [ ] Akses database dan backup dibatasi.
- [ ] Penghapusan/koreksi data mengikuti prosedur dan meninggalkan jejak audit bila diwajibkan.

---

## 9. Keputusan yang Masih Dibutuhkan

Sebelum fitur lanjutan diimplementasikan, pemilik sistem perlu menetapkan:

1. Apakah anggota harus wajib atau opsional pada peminjaman baru?
2. Berapa tarif denda per hari, masa tenggang, pembulatan, dan siapa yang mencatat pembayaran?
3. Berapa kali peminjaman dapat diperpanjang dan dalam kondisi apa?
4. Apakah status terlambat perlu disimpan permanen atau cukup dihitung saat dibaca?
5. Format laporan resmi yang dibutuhkan: CSV saja, Excel, PDF, atau template dengan kop instansi?
6. Berapa lama data visitor dan loan disimpan?
7. Target uptime, jadwal maintenance, RPO, dan RTO untuk deployment resmi?
8. Apakah perlu audit log formal dan siapa yang boleh melihatnya?
9. Apakah barcode/RFID benar-benar mengurangi waktu kerja dibanding pencarian judul?

Keputusan tersebut harus dicatat sebelum migration atau perubahan besar dibuat agar implementasi tidak mengunci kebijakan yang belum disepakati.

---

## 10. Definisi Siap Digunakan

Aplikasi dapat dipertimbangkan untuk penggunaan internal terbatas jika seluruh kondisi P0 berikut terpenuhi:

- [ ] Acceptance criteria fungsional utama lulus.
- [ ] Test auth, role, gate, privacy, stok, dan transaksi lulus.
- [ ] Tidak ada credential atau data sensitif di repository.
- [ ] Production memakai HTTPS, `APP_DEBUG=false`, secure cookie, dan least-privilege database.
- [ ] Backup dan restore sudah diuji.
- [ ] Health check, error log, monitoring minimum, dan owner insiden tersedia.
- [ ] Petugas menerima panduan penggunaan dan prosedur koreksi data.
- [ ] Pemilik sistem menyetujui kebijakan data, retensi, denda/perpanjangan jika fitur tersebut diaktifkan.

Status **MVP selesai** tidak sama dengan **production-ready**. Setiap fase harus ditutup dengan bukti test, keputusan bisnis, dan checklist operasional yang sesuai.
