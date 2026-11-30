/**
 * PiySchool JSON Multi-Language Dictionary Engine (ID / EN / ZH / FR / ES / RU)
 * Automatically translates DOM text nodes, placeholders, titles, and SPA views
 * using the Laravel lang/{locale}.json dictionary.
 */
(function () {
    'use strict';

    var SKIP_TAGS = {
        SCRIPT: true,
        STYLE: true,
        CODE: true,
        PRE: true,
        NOSCRIPT: true,
        TEXTAREA: true,
        SVG: true,
        PATH: true
    };

    var dynamicPatternsEn = [
        [/^Menampilkan\s+(\d+)\s+(?:sampai|hingga|-)\s+(\d+)\s+dari\s+([\d.,]+)(?:\s+(data|hasil|entri))?$/i, 'Showing $1 to $2 of $3 entries'],
        [/^Ke Halaman\s+(\d+)$/i, 'Go to Page $1'],
        [/^Terdiri dari\s+([\d.,]+)\s+unit barang terinventarisasi$/i, 'Consisting of $1 inventoried asset units'],
        [/^Masa aktif paket\s+(.+?)\s+tinggal\s+(\d+)\s+hari lagi$/i, 'Your $1 plan has $2 days remaining'],
        [/^Masa aktif paket\s+(.+?)\s+tersisa\s+(\d+)\s+hari(?:\s+lagi)?$/i, 'Your $1 plan has $2 days remaining'],
        [/^([\d.,]+)\s+Siswa Terdaftar$/i, '$1 Enrolled Students'],
        [/^([\d.,]+)\s+Siswa$/i, '$1 Students'],
        [/^([\d.,]+)\s+Pendidik$/i, '$1 Educators'],
        [/^([\d.,]+)\s+Orang$/i, '$1 People'],
        [/^([\d.,]+)\s+Pengguna$/i, '$1 Users'],
        [/^([\d.,]+)\s+Kelas$/i, '$1 Classrooms'],
        [/^([\d.,]+)\s+Mata pelajaran$/i, '$1 Subjects'],
        [/^([\d.,]+)\s+Mapel$/i, '$1 Subjects'],
        [/^([\d.,]+)\s+Kursus$/i, '$1 Courses'],
        [/^([\d.,]+)\s+Tugas$/i, '$1 Assignments'],
        [/^([\d.,]+)\s+Ujian$/i, '$1 Exams'],
        [/^([\d.,]+)\s+Berkas$/i, '$1 Records'],
        [/^([\d.,]+)\s+Jurusan$/i, '$1 Departments'],
        [/^\/\s*([\d.,]+)\s+Pendaftar$/i, '/ $1 Applicants'],
        [/^Tingkat Konversi:\s*([\d.,]+)%$/i, 'Conversion Rate: $1%'],
        [/^Kode:\s*(.+)$/i, 'Code: $1'],
        [/^Subdomain:\s*(.+)$/i, 'Subdomain: $1'],
        [/^([\d.,]+)%\s+siap operasional$/i, '$1% operationally ready'],
        [/^([\d.,]+)\s+unit rusak berat$/i, '$1 units heavily damaged'],
        [/^Biaya\s+Rp\s+([\d.,]+)$/i, 'Cost Rp $1'],
        [/^Beralih Cabang\s*\((.+)\)$/i, 'Switch Branch ($1)'],
        [/^Rp\s+([\d.,]+)\s*\/\s*bln$/i, 'Rp $1 / mo'],
        [/^Durasi Langganan:\s*(\d+)\s+Bulan$/i, 'Subscription Duration: $1 Months'],
        [/^Bayar Sekarang\s*•\s*(.+)$/i, 'Pay Now • $1'],
        [/^Masuk untuk Membayar\s*•\s*(.+)$/i, 'Sign In to Pay • $1'],
        [/^Terima kasih, pembayaran sebesar\s+(.+?)\s+\(termasuk PPN 5%\)\s+telah kami terima\.\s*Akun sekolah Anda sedang diaktifkan otomatis\.?$/i, 'Thank you, payment of $1 (including 5% VAT) has been received. Your school account is being activated automatically.'],
        [/^Denda Absensi\s*\((\d+)\s+Hari Mangkir\)$/i, 'Attendance Penalty ($1 Unexcused Days)'],
        [/^Rekapitulasi\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, 'Summary of $1 ($2)'],
        [/^Dataset\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, 'Dataset $1 ($2)'],
        [/^(.+?)\s+wajib diisi!$/i, '$1 is required!'],
        [/^(.+?)\s+wajib diisi dengan benar\.?$/i, '$1 must be completed accurately.'],
        [/^(.+?)\s+minimal\s+(\d+)\s+karakter!$/i, '$1 must be at least $2 characters!'],
        [/^(.+?)\s+harus berupa angka!$/i, '$1 must be a valid number!'],
        [/^(.+?)\s+minimal bernilai\s+([\d.,-]+)!$/i, '$1 must be at least $2!'],
        [/^(.+?)\s+maksimal bernilai\s+([\d.,-]+)!$/i, '$1 must be at most $2!'],
        [/^Mungkin maksud Anda:\s*(.+)\?$/i, 'Did you mean: $1?'],
        [/^Ukuran berkas\s+\(([^)]+)\)\s+melebihi batas maksimal\s+([\d.,]+)\s+MB!$/i, 'File size ($1) exceeds the maximum limit of $2 MB!'],
        [/^Ukuran berkas terlalu besar\.\s*Maksimal yang diperbolehkan\s+([\d.,]+)\s+MB!$/i, 'File size is too large. Maximum allowed is $1 MB!'],
        [/^Terdapat\s+(\d+)\s+kolom isian wajib yang belum valid\.\s*Harap periksa kembali\.?$/i, 'There are $1 required fields with invalid input. Please review them.'],
        [/^(\d+)\s+Bulan$/i, '$1 Months'],
        [/^(\d+)\s+Hari(?:\s+Lagi)?$/i, '$1 Days Left'],
        [/^(\d+)\s+hari yang lalu$/i, '$1 days ago'],
        [/^Expired\s*\((\d+)\s+hari lalu\)$/i, 'Expired ($1 days ago)'],
        [/^Semua\s*\((\d+)\)$/i, 'All ($1)'],
        [/^Semua Sekolah\s*\((\d+)\)$/i, 'All Schools ($1)'],
        [/^Terblokir\s*\((\d+)\s*kali\)$/i, 'Blocked ($1x)'],
        [/^(\d+)\s+kali$/i, '$1 times'],
        [/^Terkirim ke Email\s*\(([^)]+)\)$/i, 'Sent to Email ($1)'],
        [/^Daftar Pengumpulan Kelas\s*\(([^)]+)\)$/i, 'Class Submissions List ($1)'],
        [/^Daftar Bab Materi\s*\(([^)]+)\)$/i, 'Chapter Material List ($1)'],
        [/^Siswa Terdaftar\s*\(([^)]+)\)$/i, 'Enrolled Students ($1)'],
        [/^Order ID:\s*(.+)$/i, 'Order ID: $1'],
        [/^Habis:\s*(.+)$/i, 'Expires: $1'],
        [/^Cadangan database baru berhasil dibuat!\s*\((.+?)\)$/i, 'New database backup created successfully! ($1)'],
        [/^Backup database sekolah berhasil dibuat!\s*\((.+?)\)$/i, 'School database backup created successfully! ($1)'],
        [/^Tugas pembuatan\s+(.+?)\s+berhasil diproses\.$/i, 'Export job for $1 has been processed successfully.'],
        [/^Sertifikat resmi\s+(\S+)\s+berhasil digenerate(.*)$/i, 'Official certificate $1 generated successfully$2'],
        [/^Testimoni\s+(.+?)\s+berhasil\s+(.+?)\.$/i, 'Testimonial from $1 has been updated ($2).'],
        [/^Testimoni dari\s+(.+?)\s+telah berhasil dihapus\.$/i, 'Testimonial from $1 has been deleted.'],
        [/^Yayasan\s+(.+?)\s+berhasil didaftarkan\.\s*Anda dapat menambahkan cabang sekolah lainnya di sini\.$/i, 'Foundation $1 registered successfully. You can add additional school branches here.'],
        [/^Informasi Yayasan\s+(.+?)\s+berhasil diperbarui\.$/i, 'Foundation information for $1 updated successfully.'],
        [/^Yayasan\s+(.+?)\s+berhasil dihapus\.\s*Seluruh sekolah cabangnya telah dikembalikan menjadi sekolah mandiri\.$/i, 'Foundation $1 deleted successfully. All branch schools have been restored to independent schools.'],
        [/^Batas maksimal cabang sekolah\s*\((\d+)\s+cabang\)\s+untuk Yayasan ini telah tercapai\.\s*Harap naikkan kuota cabang terlebih dahulu\.$/i, 'Maximum school branch limit ($1 branches) for this Foundation has been reached. Please increase the branch quota first.'],
        [/^Berhasil menerbitkan\s+(\d+)\s+tagihan SPP untuk kelas tersebut dan mengirimkan notifikasi WhatsApp\.$/i, 'Successfully issued $1 tuition bills for the class and sent WhatsApp notifications.'],
        [/^Berhasil beralih ke cabang:\s*(.+?)\.\s*Seluruh data modul kini tersinkronisasi untuk cabang ini\.$/i, 'Successfully switched to branch: $1. All module data is now synchronized for this branch.'],
        [/^Akses ditolak\.\s*Mata pelajaran ini khusus untuk\s+(.+?)\.\s*Anda terdaftar di\s+(.+?)\.$/i, 'Access denied. This subject is exclusively for $1. You are enrolled in $2.'],
        [/^Pengembalian buku berhasil dicatat\.(.*)$/i, 'Book return recorded successfully.$1'],
        [/^Perhatian:\s*Kuota slot kelas pilihan\s*\((.+?)\)\s*sudah PENUH\s*\((\d+)\s+siswa\)\.\s*Siswa otomatis dialihkan\s*(?:\(kelempar\)\s*)?ke kelas\s+(.+?)\.$/i, 'Attention: Preferred class slot quota ($1) is FULL ($2 students). Student was automatically assigned to class $3.'],
        [/^Aset\s+(.+?)\s+\(([^)]+)\)\s+berhasil dimutasikan ke ruangan baru\.$/i, 'Asset $1 ($2) has been transferred to the new room successfully.']
    ];

    var dynamicPatternsZh = [
        [/^Menampilkan\s+(\d+)\s+(?:sampai|hingga|-)\s+(\d+)\s+dari\s+([\d.,]+)(?:\s+(data|hasil|entri))?$/i, '显示第 $1 至 $2 项，共 $3 项'],
        [/^Ke Halaman\s+(\d+)$/i, '前往第 $1 页'],
        [/^Terdiri dari\s+([\d.,]+)\s+unit barang terinventarisasi$/i, '包含 $1 件清点资产'],
        [/^Masa aktif paket\s+(.+?)\s+tinggal\s+(\d+)\s+hari lagi$/i, '您的 $1 套餐剩余 $2 天'],
        [/^Masa aktif paket\s+(.+?)\s+tersisa\s+(\d+)\s+hari(?:\s+lagi)?$/i, '您的 $1 套餐剩余 $2 天'],
        [/^([\d.,]+)\s+Siswa Terdaftar$/i, '$1 名已注册学生'],
        [/^([\d.,]+)\s+Siswa$/i, '$1 名学生'],
        [/^([\d.,]+)\s+Pendidik$/i, '$1 名教师'],
        [/^([\d.,]+)\s+Orang$/i, '$1 人'],
        [/^([\d.,]+)\s+Pengguna$/i, '$1 名用户'],
        [/^([\d.,]+)\s+Kelas$/i, '$1 间教室'],
        [/^([\d.,]+)\s+Mata pelajaran$/i, '$1 门科目'],
        [/^([\d.,]+)\s+Mapel$/i, '$1 门科目'],
        [/^([\d.,]+)\s+Kursus$/i, '$1 门课程'],
        [/^([\d.,]+)\s+Tugas$/i, '$1 项作业'],
        [/^([\d.,]+)\s+Ujian$/i, '$1 场考试'],
        [/^([\d.,]+)\s+Berkas$/i, '$1 份档案'],
        [/^([\d.,]+)\s+Jurusan$/i, '$1 个专业'],
        [/^\/\s*([\d.,]+)\s+Pendaftar$/i, '/ $1 名申请者'],
        [/^Tingkat Konversi:\s*([\d.,]+)%$/i, '转化率：$1%'],
        [/^Kode:\s*(.+)$/i, '代码：$1'],
        [/^Subdomain:\s*(.+)$/i, '子域名：$1'],
        [/^([\d.,]+)%\s+siap operasional$/i, '$1% 可正常运行'],
        [/^([\d.,]+)\s+unit rusak berat$/i, '$1 件严重损坏'],
        [/^Biaya\s+Rp\s+([\d.,]+)$/i, '费用 Rp $1'],
        [/^Beralih Cabang\s*\((.+)\)$/i, '切换分校 ($1)'],
        [/^Rp\s+([\d.,]+)\s*\/\s*bln$/i, 'Rp $1 / 月'],
        [/^Durasi Langganan:\s*(\d+)\s+Bulan$/i, '订阅时长：$1 个月'],
        [/^Bayar Sekarang\s*•\s*(.+)$/i, '立即支付 • $1'],
        [/^Masuk untuk Membayar\s*•\s*(.+)$/i, '登录并支付 • $1'],
        [/^Terima kasih, pembayaran sebesar\s+(.+?)\s+\(termasuk PPN 5%\)\s+telah kami terima\.\s*Akun sekolah Anda sedang diaktifkan otomatis\.?$/i, '感谢您，已收到支付款项 $1（含5%增值税）。您的学校账户正在自动激活。'],
        [/^Denda Absensi\s*\((\d+)\s+Hari Mangkir\)$/i, '考勤缺勤扣款（旷课 $1 天）'],
        [/^Rekapitulasi\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, '$1 汇总报表 ($2)'],
        [/^Dataset\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, '$1 数据集 ($2)'],
        [/^(.+?)\s+wajib diisi!$/i, '必须填写 $1！'],
        [/^(.+?)\s+wajib diisi dengan benar\.?$/i, '请准确填写 $1。'],
        [/^(.+?)\s+minimal\s+(\d+)\s+karakter!$/i, '$1 最少需 $2 个字符！'],
        [/^(.+?)\s+harus berupa angka!$/i, '$1 必须为有效数字！'],
        [/^(.+?)\s+minimal bernilai\s+([\d.,-]+)!$/i, '$1 最小值必须为 $2！'],
        [/^(.+?)\s+maksimal bernilai\s+([\d.,-]+)!$/i, '$1 最大值必须为 $2！'],
        [/^Mungkin maksud Anda:\s*(.+)\?$/i, '您是否是指：$1？'],
        [/^Ukuran berkas\s+\(([^)]+)\)\s+melebihi batas maksimal\s+([\d.,]+)\s+MB!$/i, '文件大小 ($1) 超过最大限制 $2 MB！'],
        [/^Ukuran berkas terlalu besar\.\s*Maksimal yang diperbolehkan\s+([\d.,]+)\s+MB!$/i, '文件过大。最大允许大小为 $1 MB！'],
        [/^Terdapat\s+(\d+)\s+kolom isian wajib yang belum valid\.\s*Harap periksa kembali\.?$/i, '有 $1 个必填项内容无效，请检查后重试。'],
        [/^(\d+)\s+Bulan$/i, '$1 个月'],
        [/^(\d+)\s+Hari(?:\s+Lagi)?$/i, '剩余 $1 天'],
        [/^(\d+)\s+hari yang lalu$/i, '$1 天前'],
        [/^Expired\s*\((\d+)\s+hari lalu\)$/i, '已过期（$1 天前）'],
        [/^Semua\s*\((\d+)\)$/i, '全部 ($1)'],
        [/^Semua Sekolah\s*\((\d+)\)$/i, '所有学校 ($1)'],
        [/^Terblokir\s*\((\d+)\s*kali\)$/i, '已封禁 ($1次)'],
        [/^(\d+)\s+kali$/i, '$1 次'],
        [/^Terkirim ke Email\s*\(([^)]+)\)$/i, '已发送至邮箱 ($1)'],
        [/^Daftar Pengumpulan Kelas\s*\(([^)]+)\)$/i, '班级作业提交列表 ($1)'],
        [/^Daftar Bab Materi\s*\(([^)]+)\)$/i, '章节课件列表 ($1)'],
        [/^Siswa Terdaftar\s*\(([^)]+)\)$/i, '已注册学生 ($1)'],
        [/^Order ID:\s*(.+)$/i, '订单编号：$1'],
        [/^Habis:\s*(.+)$/i, '到期时间：$1'],
        [/^Cadangan database baru berhasil dibuat!\s*\((.+?)\)$/i, '新数据库备份创建成功！($1)'],
        [/^Backup database sekolah berhasil dibuat!\s*\((.+?)\)$/i, '学校数据库备份创建成功！($1)'],
        [/^Tugas pembuatan\s+(.+?)\s+berhasil diproses\.$/i, '$1 导出任务已成功处理。'],
        [/^Sertifikat resmi\s+(\S+)\s+berhasil digenerate(.*)$/i, '官方证书 $1 生成成功$2'],
        [/^Testimoni\s+(.+?)\s+berhasil\s+(.+?)\.$/i, '来自 $1 的评价已更新 ($2)。'],
        [/^Testimoni dari\s+(.+?)\s+telah berhasil dihapus\.$/i, '来自 $1 的评价已被删除。'],
        [/^Yayasan\s+(.+?)\s+berhasil didaftarkan\.\s*Anda dapat menambahkan cabang sekolah lainnya di sini\.$/i, '教育集团/基金会 $1 注册成功。您可以在此处添加其他分校。'],
        [/^Informasi Yayasan\s+(.+?)\s+berhasil diperbarui\.$/i, '集团/基金会 $1 信息已更新。'],
        [/^Yayasan\s+(.+?)\s+berhasil dihapus\.\s*Seluruh sekolah cabangnya telah dikembalikan menjadi sekolah mandiri\.$/i, '集团/基金会 $1 已删除。所有分校已恢复为独立学校。'],
        [/^Batas maksimal cabang sekolah\s*\((\d+)\s+cabang\)\s+untuk Yayasan ini telah tercapai\.\s*Harap naikkan kuota cabang terlebih dahulu\.$/i, '该集团分校数量上限（$1 所分校）已满。请先提升分校配额。'],
        [/^Berhasil menerbitkan\s+(\d+)\s+tagihan SPP untuk kelas tersebut dan mengirimkan notifikasi WhatsApp\.$/i, '成功为该班级开具 $1 笔学费账单，并通过 WhatsApp 发送通知。'],
        [/^Berhasil beralih ke cabang:\s*(.+?)\.\s*Seluruh data modul kini tersinkronisasi untuk cabang ini\.$/i, '成功切换至分校：$1。当前模块数据已同步为该分校数据。'],
        [/^Akses ditolak\.\s*Mata pelajaran ini khusus untuk\s+(.+?)\.\s*Anda terdaftar di\s+(.+?)\.$/i, '访问被拒绝。本科目专属于 $1。您注册在 $2。'],
        [/^Pengembalian buku berhasil dicatat\.(.*)$/i, '图书归还记录成功。$1'],
        [/^Perhatian:\s*Kuota slot kelas pilihan\s*\((.+?)\)\s*sudah PENUH\s*\((\d+)\s+siswa\)\.\s*Siswa otomatis dialihkan\s*(?:\(kelempar\)\s*)?ke kelas\s+(.+?)\.$/i, '注意：所选班级 ($1) 配额已满（$2 名学生）。学生已自动转入班级 $3。'],
        [/^Aset\s+(.+?)\s+\(([^)]+)\)\s+berhasil dimutasikan ke ruangan baru\.$/i, '资产 $1 ($2) 已成功调拨至新房间。']
    ];

    var dynamicPatternsFr = [
        [/^Menampilkan\s+(\d+)\s+(?:sampai|hingga|-)\s+(\d+)\s+dari\s+([\d.,]+)(?:\s+(data|hasil|entri))?$/i, 'Affichage de $1 à $2 sur $3 entrées'],
        [/^Ke Halaman\s+(\d+)$/i, 'Aller à la page $1'],
        [/^Terdiri dari\s+([\d.,]+)\s+unit barang terinventarisasi$/i, 'Composé de $1 unités d\'actifs inventoriés'],
        [/^Masa aktif paket\s+(.+?)\s+tinggal\s+(\d+)\s+hari lagi$/i, 'Il reste $2 jours sur votre forfait $1'],
        [/^Masa aktif paket\s+(.+?)\s+tersisa\s+(\d+)\s+hari(?:\s+lagi)?$/i, 'Il reste $2 jours sur votre forfait $1'],
        [/^([\d.,]+)\s+Siswa Terdaftar$/i, '$1 élèves inscrits'],
        [/^([\d.,]+)\s+Siswa$/i, '$1 élèves'],
        [/^([\d.,]+)\s+Pendidik$/i, '$1 enseignants'],
        [/^([\d.,]+)\s+Orang$/i, '$1 personnes'],
        [/^([\d.,]+)\s+Pengguna$/i, '$1 utilisateurs'],
        [/^([\d.,]+)\s+Kelas$/i, '$1 classes'],
        [/^([\d.,]+)\s+Mata pelajaran$/i, '$1 matières'],
        [/^([\d.,]+)\s+Mapel$/i, '$1 matières'],
        [/^([\d.,]+)\s+Kursus$/i, '$1 cours'],
        [/^([\d.,]+)\s+Tugas$/i, '$1 devoirs'],
        [/^([\d.,]+)\s+Ujian$/i, '$1 examens'],
        [/^([\d.,]+)\s+Berkas$/i, '$1 dossiers'],
        [/^([\d.,]+)\s+Jurusan$/i, '$1 filières'],
        [/^\/\s*([\d.,]+)\s+Pendaftar$/i, '/ $1 candidats'],
        [/^Tingkat Konversi:\s*([\d.,]+)%$/i, 'Taux de conversion : $1%'],
        [/^Kode:\s*(.+)$/i, 'Code : $1'],
        [/^Subdomain:\s*(.+)$/i, 'Sous-domaine : $1'],
        [/^([\d.,]+)%\s+siap operasional$/i, '$1% opérationnel'],
        [/^([\d.,]+)\s+unit rusak berat$/i, '$1 unités gravement endommagées'],
        [/^Biaya\s+Rp\s+([\d.,]+)$/i, 'Coût Rp $1'],
        [/^Beralih Cabang\s*\((.+)\)$/i, 'Changer d\'établissement ($1)'],
        [/^Rp\s+([\d.,]+)\s*\/\s*bln$/i, 'Rp $1 / mois'],
        [/^Durasi Langganan:\s*(\d+)\s+Bulan$/i, 'Durée de l\'abonnement : $1 mois'],
        [/^Bayar Sekarang\s*•\s*(.+)$/i, 'Payer maintenant • $1'],
        [/^Masuk untuk Membayar\s*•\s*(.+)$/i, 'Connectez-vous pour payer • $1'],
        [/^Terima kasih, pembayaran sebesar\s+(.+?)\s+\(termasuk PPN 5%\)\s+telah kami terima\.\s*Akun sekolah Anda sedang diaktifkan otomatis\.?$/i, 'Merci, le paiement de $1 (TVA 5% incluse) a bien été reçu. Votre compte scolaire est en cours d\'activation automatique.'],
        [/^Denda Absensi\s*\((\d+)\s+Hari Mangkir\)$/i, 'Pénalité d\'absence ($1 jours non justifiés)'],
        [/^Rekapitulasi\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, 'Récapitulatif de $1 ($2)'],
        [/^Dataset\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, 'Jeu de données $1 ($2)'],
        [/^(.+?)\s+wajib diisi!$/i, '$1 est obligatoire !'],
        [/^(.+?)\s+wajib diisi dengan benar\.?$/i, '$1 doit être rempli correctement.'],
        [/^(.+?)\s+minimal\s+(\d+)\s+karakter!$/i, '$1 doit contenir au moins $2 caractères !'],
        [/^(.+?)\s+harus berupa angka!$/i, '$1 doit être un nombre valide !'],
        [/^(.+?)\s+minimal bernilai\s+([\d.,-]+)!$/i, '$1 doit être au moins égal à $2 !'],
        [/^(.+?)\s+maksimal bernilai\s+([\d.,-]+)!$/i, '$1 ne doit pas dépasser $2 !'],
        [/^Mungkin maksud Anda:\s*(.+)\?$/i, 'Vouliez-vous dire : $1 ?'],
        [/^Ukuran berkas\s+\(([^)]+)\)\s+melebihi batas maksimal\s+([\d.,]+)\s+MB!$/i, 'La taille du fichier ($1) dépasse la limite maximale de $2 Mo !'],
        [/^Ukuran berkas terlalu besar\.\s*Maksimal yang diperbolehkan\s+([\d.,]+)\s+MB!$/i, 'Le fichier est trop volumineux. Maximum autorisé : $1 Mo !'],
        [/^Terdapat\s+(\d+)\s+kolom isian wajib yang belum valid\.\s*Harap periksa kembali\.?$/i, 'Il y a $1 champs obligatoires invalides. Veuillez vérifier.'],
        [/^(\d+)\s+Bulan$/i, '$1 mois'],
        [/^(\d+)\s+Hari(?:\s+Lagi)?$/i, '$1 jours restants'],
        [/^(\d+)\s+hari yang lalu$/i, 'il y a $1 jours'],
        [/^Expired\s*\((\d+)\s+hari lalu\)$/i, 'Expiré (il y a $1 jours)'],
        [/^Semua\s*\((\d+)\)$/i, 'Tous ($1)'],
        [/^Semua Sekolah\s*\((\d+)\)$/i, 'Toutes les écoles ($1)'],
        [/^Terblokir\s*\((\d+)\s*kali\)$/i, 'Bloqué ($1 fois)'],
        [/^(\d+)\s+kali$/i, '$1 fois'],
        [/^Terkirim ke Email\s*\(([^)]+)\)$/i, 'Envoyé par e-mail ($1)'],
        [/^Daftar Pengumpulan Kelas\s*\(([^)]+)\)$/i, 'Liste des rendus de classe ($1)'],
        [/^Daftar Bab Materi\s*\(([^)]+)\)$/i, 'Liste des chapitres ($1)'],
        [/^Siswa Terdaftar\s*\(([^)]+)\)$/i, 'Élèves inscrits ($1)'],
        [/^Order ID:\s*(.+)$/i, 'N° de commande : $1'],
        [/^Habis:\s*(.+)$/i, 'Expire le : $1'],
        [/^Cadangan database baru berhasil dibuat!\s*\((.+?)\)$/i, 'Nouvelle sauvegarde créée avec succès ! ($1)'],
        [/^Backup database sekolah berhasil dibuat!\s*\((.+?)\)$/i, 'Sauvegarde de l\'école créée avec succès ! ($1)'],
        [/^Tugas pembuatan\s+(.+?)\s+berhasil diproses\.$/i, 'La tâche d\'exportation pour $1 a été traitée avec succès.'],
        [/^Sertifikat resmi\s+(\S+)\s+berhasil digenerate(.*)$/i, 'Certificat officiel $1 généré avec succès$2'],
        [/^Testimoni\s+(.+?)\s+berhasil\s+(.+?)\.$/i, 'Le témoignage de $1 a été mis à jour ($2).'],
        [/^Testimoni dari\s+(.+?)\s+telah berhasil dihapus\.$/i, 'Le témoignage de $1 a été supprimé.'],
        [/^Yayasan\s+(.+?)\s+berhasil didaftarkan\.\s*Anda dapat menambahkan cabang sekolah lainnya di sini\.$/i, 'Fondation $1 enregistrée avec succès. Vous pouvez ajouter d\'autres écoles ici.'],
        [/^Informasi Yayasan\s+(.+?)\s+berhasil diperbarui\.$/i, 'Informations de la fondation $1 mises à jour avec succès.'],
        [/^Yayasan\s+(.+?)\s+berhasil dihapus\.\s*Seluruh sekolah cabangnya telah dikembalikan menjadi sekolah mandiri\.$/i, 'Fondation $1 supprimée avec succès. Toutes ses écoles sont redevenues indépendantes.'],
        [/^Batas maksimal cabang sekolah\s*\((\d+)\s+cabang\)\s+untuk Yayasan ini telah tercapai\.\s*Harap naikkan kuota cabang terlebih dahulu\.$/i, 'La limite maximale de $1 écoles pour cette fondation est atteinte. Veuillez d\'abord augmenter le quota.'],
        [/^Berhasil menerbitkan\s+(\d+)\s+tagihan SPP untuk kelas tersebut dan mengirimkan notifikasi WhatsApp\.$/i, '$1 factures de scolarité émises avec succès et notifications WhatsApp envoyées.'],
        [/^Berhasil beralih ke cabang:\s*(.+?)\.\s*Seluruh data modul kini tersinkronisasi untuk cabang ini\.$/i, 'Passage réussi à l\'établissement : $1. Toutes les données sont synchronisées.'],
        [/^Akses ditolak\.\s*Mata pelajaran ini khusus untuk\s+(.+?)\.\s*Anda terdaftar di\s+(.+?)\.$/i, 'Accès refusé. Cette matière est réservée à $1. Vous êtes inscrit en $2.'],
        [/^Pengembalian buku berhasil dicatat\.(.*)$/i, 'Retour de livre enregistré avec succès.$1'],
        [/^Perhatian:\s*Kuota slot kelas pilihan\s*\((.+?)\)\s*sudah PENUH\s*\((\d+)\s+siswa\)\.\s*Siswa otomatis dialihkan\s*(?:\(kelempar\)\s*)?ke kelas\s+(.+?)\.$/i, 'Attention : La classe ($1) est COMPLÈTE ($2 élèves). L\'élève a été automatiquement affecté à la classe $3.'],
        [/^Aset\s+(.+?)\s+\(([^)]+)\)\s+berhasil dimutasikan ke ruangan baru\.$/i, 'L\'actif $1 ($2) a été transféré dans la nouvelle salle avec succès.']
    ];

    var dynamicPatternsEs = [
        [/^Menampilkan\s+(\d+)\s+(?:sampai|hingga|-)\s+(\d+)\s+dari\s+([\d.,]+)(?:\s+(data|hasil|entri))?$/i, 'Mostrando $1 a $2 de $3 entradas'],
        [/^Ke Halaman\s+(\d+)$/i, 'Ir a la página $1'],
        [/^Terdiri dari\s+([\d.,]+)\s+unit barang terinventarisasi$/i, 'Consta de $1 unidades de activos inventariados'],
        [/^Masa aktif paket\s+(.+?)\s+tinggal\s+(\d+)\s+hari lagi$/i, 'A su plan $1 le quedan $2 días'],
        [/^Masa aktif paket\s+(.+?)\s+tersisa\s+(\d+)\s+hari(?:\s+lagi)?$/i, 'A su plan $1 le quedan $2 días'],
        [/^([\d.,]+)\s+Siswa Terdaftar$/i, '$1 estudiantes inscritos'],
        [/^([\d.,]+)\s+Siswa$/i, '$1 estudiantes'],
        [/^([\d.,]+)\s+Pendidik$/i, '$1 docentes'],
        [/^([\d.,]+)\s+Orang$/i, '$1 personas'],
        [/^([\d.,]+)\s+Pengguna$/i, '$1 usuarios'],
        [/^([\d.,]+)\s+Kelas$/i, '$1 aulas'],
        [/^([\d.,]+)\s+Mata pelajaran$/i, '$1 asignaturas'],
        [/^([\d.,]+)\s+Mapel$/i, '$1 asignaturas'],
        [/^([\d.,]+)\s+Kursus$/i, '$1 cursos'],
        [/^([\d.,]+)\s+Tugas$/i, '$1 tareas'],
        [/^([\d.,]+)\s+Ujian$/i, '$1 exámenes'],
        [/^([\d.,]+)\s+Berkas$/i, '$1 expedientes'],
        [/^([\d.,]+)\s+Jurusan$/i, '$1 especialidades'],
        [/^\/\s*([\d.,]+)\s+Pendaftar$/i, '/ $1 solicitantes'],
        [/^Tingkat Konversi:\s*([\d.,]+)%$/i, 'Tasa de conversión: $1%'],
        [/^Kode:\s*(.+)$/i, 'Código: $1'],
        [/^Subdomain:\s*(.+)$/i, 'Subdominio: $1'],
        [/^([\d.,]+)%\s+siap operasional$/i, '$1% operativo'],
        [/^([\d.,]+)\s+unit rusak berat$/i, '$1 unidades con daños graves'],
        [/^Biaya\s+Rp\s+([\d.,]+)$/i, 'Costo Rp $1'],
        [/^Beralih Cabang\s*\((.+)\)$/i, 'Cambiar de sede ($1)'],
        [/^Rp\s+([\d.,]+)\s*\/\s*bln$/i, 'Rp $1 / mes'],
        [/^Durasi Langganan:\s*(\d+)\s+Bulan$/i, 'Duración de suscripción: $1 meses'],
        [/^Bayar Sekarang\s*•\s*(.+)$/i, 'Pagar ahora • $1'],
        [/^Masuk untuk Membayar\s*•\s*(.+)$/i, 'Inicie sesión para pagar • $1'],
        [/^Terima kasih, pembayaran sebesar\s+(.+?)\s+\(termasuk PPN 5%\)\s+telah kami terima\.\s*Akun sekolah Anda sedang diaktifkan otomatis\.?$/i, 'Gracias, hemos recibido su pago de $1 (incluye 5% de IVA). Su cuenta escolar se está activando automáticamente.'],
        [/^Denda Absensi\s*\((\d+)\s+Hari Mangkir\)$/i, 'Penalización por inasistencia ($1 días injustificados)'],
        [/^Rekapitulasi\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, 'Resumen de $1 ($2)'],
        [/^Dataset\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, 'Conjunto de datos $1 ($2)'],
        [/^(.+?)\s+wajib diisi!$/i, '¡$1 es obligatorio!'],
        [/^(.+?)\s+wajib diisi dengan benar\.?$/i, '$1 debe completarse correctamente.'],
        [/^(.+?)\s+minimal\s+(\d+)\s+karakter!$/i, '¡$1 debe tener al menos $2 caracteres!'],
        [/^(.+?)\s+harus berupa angka!$/i, '¡$1 debe ser un número válido!'],
        [/^(.+?)\s+minimal bernilai\s+([\d.,-]+)!$/i, '¡$1 debe ser al menos $2!'],
        [/^(.+?)\s+maksimal bernilai\s+([\d.,-]+)!$/i, '¡$1 debe ser como máximo $2!'],
        [/^Mungkin maksud Anda:\s*(.+)\?$/i, '¿Quiso decir: $1?'],
        [/^Ukuran berkas\s+\(([^)]+)\)\s+melebihi batas maksimal\s+([\d.,]+)\s+MB!$/i, '¡El tamaño del archivo ($1) supera el límite máximo de $2 MB!'],
        [/^Ukuran berkas terlalu besar\.\s*Maksimal yang diperbolehkan\s+([\d.,]+)\s+MB!$/i, 'El archivo es demasiado grande. ¡El máximo permitido es $1 MB!'],
        [/^Terdapat\s+(\d+)\s+kolom isian wajib yang belum valid\.\s*Harap periksa kembali\.?$/i, 'Hay $1 campos obligatorios no válidos. Por favor revíselos.'],
        [/^(\d+)\s+Bulan$/i, '$1 meses'],
        [/^(\d+)\s+Hari(?:\s+Lagi)?$/i, '$1 días restantes'],
        [/^(\d+)\s+hari yang lalu$/i, 'hace $1 días'],
        [/^Expired\s*\((\d+)\s+hari lalu\)$/i, 'Expirado (hace $1 días)'],
        [/^Semua\s*\((\d+)\)$/i, 'Todos ($1)'],
        [/^Semua Sekolah\s*\((\d+)\)$/i, 'Todas las escuelas ($1)'],
        [/^Terblokir\s*\((\d+)\s*kali\)$/i, 'Bloqueado ($1 veces)'],
        [/^(\d+)\s+kali$/i, '$1 veces'],
        [/^Terkirim ke Email\s*\(([^)]+)\)$/i, 'Enviado por correo ($1)'],
        [/^Daftar Pengumpulan Kelas\s*\(([^)]+)\)$/i, 'Lista de entregas de clase ($1)'],
        [/^Daftar Bab Materi\s*\(([^)]+)\)$/i, 'Lista de capítulos ($1)'],
        [/^Siswa Terdaftar\s*\(([^)]+)\)$/i, 'Estudiantes inscritos ($1)'],
        [/^Order ID:\s*(.+)$/i, 'ID de pedido: $1'],
        [/^Habis:\s*(.+)$/i, 'Vence: $1'],
        [/^Cadangan database baru berhasil dibuat!\s*\((.+?)\)$/i, '¡Nueva copia de seguridad creada con éxito! ($1)'],
        [/^Backup database sekolah berhasil dibuat!\s*\((.+?)\)$/i, '¡Copia de seguridad escolar creada con éxito! ($1)'],
        [/^Tugas pembuatan\s+(.+?)\s+berhasil diproses\.$/i, 'La tarea de exportación de $1 se procesó correctamente.'],
        [/^Sertifikat resmi\s+(\S+)\s+berhasil digenerate(.*)$/i, 'Certificado oficial $1 generado con éxito$2'],
        [/^Testimoni\s+(.+?)\s+berhasil\s+(.+?)\.$/i, 'El testimonio de $1 fue actualizado ($2).'],
        [/^Testimoni dari\s+(.+?)\s+telah berhasil dihapus\.$/i, 'El testimonio de $1 fue eliminado.'],
        [/^Yayasan\s+(.+?)\s+berhasil didaftarkan\.\s*Anda dapat menambahkan cabang sekolah lainnya di sini\.$/i, 'Fundación $1 registrada con éxito. Puede agregar más sedes aquí.'],
        [/^Informasi Yayasan\s+(.+?)\s+berhasil diperbarui\.$/i, 'Información de la fundación $1 actualizada con éxito.'],
        [/^Yayasan\s+(.+?)\s+berhasil dihapus\.\s*Seluruh sekolah cabangnya telah dikembalikan menjadi sekolah mandiri\.$/i, 'Fundación $1 eliminada con éxito. Todas sus sedes volvieron a ser escuelas independientes.'],
        [/^Batas maksimal cabang sekolah\s*\((\d+)\s+cabang\)\s+untuk Yayasan ini telah tercapai\.\s*Harap naikkan kuota cabang terlebih dahulu\.$/i, 'Se alcanzó el límite máximo de $1 sedes para esta fundación. Aumente la cuota primero.'],
        [/^Berhasil menerbitkan\s+(\d+)\s+tagihan SPP untuk kelas tersebut dan mengirimkan notifikasi WhatsApp\.$/i, 'Se emitieron $1 facturas de matrícula con éxito y se enviaron notificaciones por WhatsApp.'],
        [/^Berhasil beralih ke cabang:\s*(.+?)\.\s*Seluruh data modul kini tersinkronisasi untuk cabang ini\.$/i, 'Cambio exitoso a la sede: $1. Todos los datos del módulo están sincronizados.'],
        [/^Akses ditolak\.\s*Mata pelajaran ini khusus untuk\s+(.+?)\.\s*Anda terdaftar di\s+(.+?)\.$/i, 'Acceso denegado. Esta asignatura es exclusiva para $1. Usted está inscrito en $2.'],
        [/^Pengembalian buku berhasil dicatat\.(.*)$/i, 'Devolución de libro registrada con éxito.$1'],
        [/^Perhatian:\s*Kuota slot kelas pilihan\s*\((.+?)\)\s*sudah PENUH\s*\((\d+)\s+siswa\)\.\s*Siswa otomatis dialihkan\s*(?:\(kelempar\)\s*)?ke kelas\s+(.+?)\.$/i, 'Atención: El cupo de la clase ($1) está LLENO ($2 estudiantes). El estudiante fue asignado automáticamente a la clase $3.'],
        [/^Aset\s+(.+?)\s+\(([^)]+)\)\s+berhasil dimutasikan ke ruangan baru\.$/i, 'El activo $1 ($2) fue transferido a la nueva sala con éxito.']
    ];

    var dynamicPatternsRu = [
        [/^Menampilkan\s+(\d+)\s+(?:sampai|hingga|-)\s+(\d+)\s+dari\s+([\d.,]+)(?:\s+(data|hasil|entri))?$/i, 'Показано с $1 по $2 из $3 записей'],
        [/^Ke Halaman\s+(\d+)$/i, 'Перейти на страницу $1'],
        [/^Terdiri dari\s+([\d.,]+)\s+unit barang terinventarisasi$/i, 'Состоит из $1 ед. инвентаризованного имущества'],
        [/^Masa aktif paket\s+(.+?)\s+tinggal\s+(\d+)\s+hari lagi$/i, 'До окончания тарифа $1 осталось $2 дн.'],
        [/^Masa aktif paket\s+(.+?)\s+tersisa\s+(\d+)\s+hari(?:\s+lagi)?$/i, 'До окончания тарифа $1 осталось $2 дн.'],
        [/^([\d.,]+)\s+Siswa Terdaftar$/i, '$1 зачисленных учеников'],
        [/^([\d.,]+)\s+Siswa$/i, '$1 учеников'],
        [/^([\d.,]+)\s+Pendidik$/i, '$1 преподавателей'],
        [/^([\d.,]+)\s+Orang$/i, '$1 чел.'],
        [/^([\d.,]+)\s+Pengguna$/i, '$1 пользователей'],
        [/^([\d.,]+)\s+Kelas$/i, '$1 классов'],
        [/^([\d.,]+)\s+Mata pelajaran$/i, '$1 предметов'],
        [/^([\d.,]+)\s+Mapel$/i, '$1 предметов'],
        [/^([\d.,]+)\s+Kursus$/i, '$1 курсов'],
        [/^([\d.,]+)\s+Tugas$/i, '$1 заданий'],
        [/^([\d.,]+)\s+Ujian$/i, '$1 экзаменов'],
        [/^([\d.,]+)\s+Berkas$/i, '$1 документов'],
        [/^([\d.,]+)\s+Jurusan$/i, '$1 направлений'],
        [/^\/\s*([\d.,]+)\s+Pendaftar$/i, '/ $1 абитуриентов'],
        [/^Tingkat Konversi:\s*([\d.,]+)%$/i, 'Конверсия: $1%'],
        [/^Kode:\s*(.+)$/i, 'Код: $1'],
        [/^Subdomain:\s*(.+)$/i, 'Поддомен: $1'],
        [/^([\d.,]+)%\s+siap operasional$/i, '$1% готово к работе'],
        [/^([\d.,]+)\s+unit rusak berat$/i, '$1 ед. сильно повреждено'],
        [/^Biaya\s+Rp\s+([\d.,]+)$/i, 'Стоимость Rp $1'],
        [/^Beralih Cabang\s*\((.+)\)$/i, 'Сменить филиал ($1)'],
        [/^Rp\s+([\d.,]+)\s*\/\s*bln$/i, 'Rp $1 / мес.'],
        [/^Durasi Langganan:\s*(\d+)\s+Bulan$/i, 'Срок подписки: $1 мес.'],
        [/^Bayar Sekarang\s*•\s*(.+)$/i, 'Оплатить сейчас • $1'],
        [/^Masuk untuk Membayar\s*•\s*(.+)$/i, 'Войдите для оплаты • $1'],
        [/^Terima kasih, pembayaran sebesar\s+(.+?)\s+\(termasuk PPN 5%\)\s+telah kami terima\.\s*Akun sekolah Anda sedang diaktifkan otomatis\.?$/i, 'Спасибо, оплата $1 (включая НДС 5%) получена. Учетная запись вашей школы активируется автоматически.'],
        [/^Denda Absensi\s*\((\d+)\s+Hari Mangkir\)$/i, 'Штраф за прогулы ($1 дн. без уважительной причины)'],
        [/^Rekapitulasi\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, 'Сводка по $1 ($2)'],
        [/^Dataset\s+(.+?)\s*\((PDF|CSV|SQL)\)$/i, 'Набор данных $1 ($2)'],
        [/^(.+?)\s+wajib diisi!$/i, 'Поле «$1» обязательно для заполнения!'],
        [/^(.+?)\s+wajib diisi dengan benar\.?$/i, 'Поле «$1» должно быть заполнено корректно.'],
        [/^(.+?)\s+minimal\s+(\d+)\s+karakter!$/i, 'Поле «$1» должно содержать не менее $2 символов!'],
        [/^(.+?)\s+harus berupa angka!$/i, 'Поле «$1» должно быть числом!'],
        [/^(.+?)\s+minimal bernilai\s+([\d.,-]+)!$/i, 'Значение поля «$1» должно быть не меньше $2!'],
        [/^(.+?)\s+maksimal bernilai\s+([\d.,-]+)!$/i, 'Значение поля «$1» должно быть не больше $2!'],
        [/^Mungkin maksud Anda:\s*(.+)\?$/i, 'Возможно, вы имели в виду: $1?'],
        [/^Ukuran berkas\s+\(([^)]+)\)\s+melebihi batas maksimal\s+([\d.,]+)\s+MB!$/i, 'Размер файла ($1) превышает максимальный лимит $2 МБ!'],
        [/^Ukuran berkas terlalu besar\.\s*Maksimal yang diperbolehkan\s+([\d.,]+)\s+MB!$/i, 'Файл слишком большой. Максимально допустимый размер — $1 МБ!'],
        [/^Terdapat\s+(\d+)\s+kolom isian wajib yang belum valid\.\s*Harap periksa kembali\.?$/i, 'Найдено $1 некорректно заполненных обязательных полей. Проверьте данные.'],
        [/^(\d+)\s+Bulan$/i, '$1 мес.'],
        [/^(\d+)\s+Hari(?:\s+Lagi)?$/i, 'Осталось $1 дн.'],
        [/^(\d+)\s+hari yang lalu$/i, '$1 дн. назад'],
        [/^Expired\s*\((\d+)\s+hari lalu\)$/i, 'Истек ($1 дн. назад)'],
        [/^Semua\s*\((\d+)\)$/i, 'Все ($1)'],
        [/^Semua Sekolah\s*\((\d+)\)$/i, 'Все школы ($1)'],
        [/^Terblokir\s*\((\d+)\s*kali\)$/i, 'Заблокировано ($1 раз)'],
        [/^(\d+)\s+kali$/i, '$1 раз'],
        [/^Terkirim ke Email\s*\(([^)]+)\)$/i, 'Отправлено на Email ($1)'],
        [/^Daftar Pengumpulan Kelas\s*\(([^)]+)\)$/i, 'Список сданных работ класса ($1)'],
        [/^Daftar Bab Materi\s*\(([^)]+)\)$/i, 'Список разделов материалов ($1)'],
        [/^Siswa Terdaftar\s*\(([^)]+)\)$/i, 'Зачисленные ученики ($1)'],
        [/^Order ID:\s*(.+)$/i, 'ID заказа: $1'],
        [/^Habis:\s*(.+)$/i, 'Истекает: $1'],
        [/^Cadangan database baru berhasil dibuat!\s*\((.+?)\)$/i, 'Новая резервная копия базы данных успешно создана! ($1)'],
        [/^Backup database sekolah berhasil dibuat!\s*\((.+?)\)$/i, 'Резервная копия базы школы успешно создана! ($1)'],
        [/^Tugas pembuatan\s+(.+?)\s+berhasil diproses\.$/i, 'Задача экспорта для $1 успешно обработана.'],
        [/^Sertifikat resmi\s+(\S+)\s+berhasil digenerate(.*)$/i, 'Официальный сертификат $1 успешно создан$2'],
        [/^Testimoni\s+(.+?)\s+berhasil\s+(.+?)\.$/i, 'Отзыв от $1 успешно обновлен ($2).'],
        [/^Testimoni dari\s+(.+?)\s+telah berhasil dihapus\.$/i, 'Отзыв от $1 успешно удален.'],
        [/^Yayasan\s+(.+?)\s+berhasil didaftarkan\.\s*Anda dapat menambahkan cabang sekolah lainnya di sini\.$/i, 'Фонд $1 успешно зарегистрирован. Вы можете добавить филиалы школ здесь.'],
        [/^Informasi Yayasan\s+(.+?)\s+berhasil diperbarui\.$/i, 'Информация о фонде $1 успешно обновлена.'],
        [/^Yayasan\s+(.+?)\s+berhasil dihapus\.\s*Seluruh sekolah cabangnya telah dikembalikan menjadi sekolah mandiri\.$/i, 'Фонд $1 успешно удален. Все филиалы стали самостоятельными школами.'],
        [/^Batas maksimal cabang sekolah\s*\((\d+)\s+cabang\)\s+untuk Yayasan ini telah tercapai\.\s*Harap naikkan kuota cabang terlebih dahulu\.$/i, 'Достигнут лимит филиалов ($1) для этого фонда. Сначала увеличьте квоту.'],
        [/^Berhasil menerbitkan\s+(\d+)\s+tagihan SPP untuk kelas tersebut dan mengirimkan notifikasi WhatsApp\.$/i, 'Успешно выставлено $1 счетов за обучение и отправлены уведомления в WhatsApp.'],
        [/^Berhasil beralih ke cabang:\s*(.+?)\.\s*Seluruh data modul kini tersinkronisasi untuk cabang ini\.$/i, 'Выполнен переход к филиалу: $1. Все данные модулей синхронизированы.'],
        [/^Akses ditolak\.\s*Mata pelajaran ini khusus untuk\s+(.+?)\.\s*Anda terdaftar di\s+(.+?)\.$/i, 'Доступ запрещен. Этот предмет предназначен для $1. Вы записаны в $2.'],
        [/^Pengembalian buku berhasil dicatat\.(.*)$/i, 'Возврат книги успешно зарегистрирован.$1'],
        [/^Perhatian:\s*Kuota slot kelas pilihan\s*\((.+?)\)\s*sudah PENUH\s*\((\d+)\s+siswa\)\.\s*Siswa otomatis dialihkan\s*(?:\(kelempar\)\s*)?ke kelas\s+(.+?)\.$/i, 'Внимание: Класс ($1) заполнен ($2 учеников). Ученик автоматически переведен в класс $3.'],
        [/^Aset\s+(.+?)\s+\(([^)]+)\)\s+berhasil dimutasikan ke ruangan baru\.$/i, 'Актив $1 ($2) успешно перемещен в новое помещение.']
    ];

    function getLocale() {
        return (window.__ERP_LOCALE__ || document.documentElement.getAttribute('lang') || 'id').toLowerCase();
    }

    function getDict() {
        return window.__ERP_DICT__ || {};
    }

    var cachedLowerDict = null;

    function getLowerDict(dict) {
        if (cachedLowerDict) return cachedLowerDict;
        cachedLowerDict = {};
        if (!dict) return cachedLowerDict;
        var keys = Object.keys(dict);
        for (var i = 0; i < keys.length; i++) {
            var lower = keys[i].toLowerCase();
            if (!Object.prototype.hasOwnProperty.call(cachedLowerDict, lower)) {
                cachedLowerDict[lower] = dict[keys[i]];
            }
        }
        return cachedLowerDict;
    }

    function translateString(raw, dict) {
        if (!raw || typeof raw !== 'string') return null;
        var trimmed = raw.replace(/\s+/g, ' ').trim();
        if (!trimmed || trimmed.length < 2) return null;

        var leading = raw.match(/^\s*/)[0] || '';
        var trailing = raw.match(/\s*$/)[0] || '';

        if (Object.prototype.hasOwnProperty.call(dict, trimmed)) {
            return leading + dict[trimmed] + trailing;
        }

        var lowerMap = getLowerDict(dict);
        var lowerKey = trimmed.toLowerCase();
        if (Object.prototype.hasOwnProperty.call(lowerMap, lowerKey)) {
            var translated = lowerMap[lowerKey];
            if (trimmed === trimmed.toUpperCase() && /[A-Z]/.test(trimmed)) {
                translated = translated.toUpperCase();
            }
            return leading + translated + trailing;
        }

        var loc = getLocale();
        var patterns = (loc === 'zh') ? dynamicPatternsZh
            : (loc === 'fr') ? dynamicPatternsFr
                : (loc === 'es') ? dynamicPatternsEs
                    : (loc === 'ru') ? dynamicPatternsRu
                        : dynamicPatternsEn;
        for (var i = 0; i < patterns.length; i++) {
            var rule = patterns[i];
            if (rule[0].test(trimmed)) {
                return leading + trimmed.replace(rule[0], rule[1]) + trailing;
            }
        }

        return null;
    }

    function translateElementAttributes(el, dict) {
        if (!el || el.nodeType !== 1) return;
        var attrs = ['placeholder', 'title', 'aria-label', 'alt', 'label', 'data-export-title', 'data-label', 'data-tooltip'];
        for (var i = 0; i < attrs.length; i++) {
            var attr = attrs[i];
            if (el.hasAttribute(attr)) {
                var val = el.getAttribute(attr);
                var translated = translateString(val, dict);
                if (translated && translated !== val) {
                    el.setAttribute(attr, translated.trim());
                }
            }
        }
        if (el.tagName === 'INPUT' && (el.type === 'submit' || el.type === 'button' || el.type === 'reset') && el.value) {
            var btnTranslated = translateString(el.value, dict);
            if (btnTranslated && btnTranslated !== el.value) {
                el.value = btnTranslated.trim();
            }
        }
    }

    function translateSubtree(root) {
        if (getLocale() === 'id') return;
        var dict = getDict();
        if (!dict || Object.keys(dict).length === 0) return;

        root = root || document.body;
        if (!root) return;

        // Translate title tag if translating whole document
        if (root === document.body && document.title) {
            var tTitle = translateString(document.title, dict);
            if (tTitle) document.title = tTitle.trim();
        }

        var walker = document.createTreeWalker(
            root,
            NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT,
            {
                acceptNode: function (node) {
                    if (node.nodeType === 1) {
                        if (SKIP_TAGS[node.tagName] || node.hasAttribute('data-no-i18n') || node.isContentEditable) {
                            return NodeFilter.FILTER_REJECT;
                        }
                        return NodeFilter.FILTER_ACCEPT;
                    }
                    if (node.nodeType === 3) {
                        var parent = node.parentNode;
                        if (!parent || SKIP_TAGS[parent.tagName] || parent.isContentEditable || (parent.closest && parent.closest('[data-no-i18n]'))) {
                            return NodeFilter.FILTER_REJECT;
                        }
                        return NodeFilter.FILTER_ACCEPT;
                    }
                    return NodeFilter.FILTER_SKIP;
                }
            },
            false
        );

        var current;
        while ((current = walker.nextNode())) {
            if (current.nodeType === 1) {
                translateElementAttributes(current, dict);
            } else if (current.nodeType === 3) {
                var nextVal = translateString(current.nodeValue, dict);
                if (nextVal && nextVal !== current.nodeValue) {
                    current.nodeValue = nextVal;
                }
            }
        }
    }

    window.erpTranslateText = function (raw) {
        if (!raw || typeof raw !== 'string') return raw;
        if (getLocale() === 'id') return raw;
        var dict = getDict();
        if (!dict || Object.keys(dict).length === 0) return raw;
        var translated = translateString(raw, dict);
        return translated !== null ? translated : raw;
    };

    window.erpTranslatePage = translateSubtree;

    function bootI18n() {
        if (getLocale() === 'id') return;
        translateSubtree(document.body);

        window.addEventListener('erp-spa-navigated', function () {
            translateSubtree(document.body);
        });

        var observerRoot = document.body || document.documentElement;
        if (observerRoot && typeof MutationObserver !== 'undefined') {
            var debounceTimer = null;
            var observer = new MutationObserver(function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    translateSubtree(document.body);
                }, 35);
            });
            observer.observe(observerRoot, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootI18n);
    } else {
        bootI18n();
    }
})();

