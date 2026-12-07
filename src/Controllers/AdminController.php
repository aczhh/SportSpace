<?php

// =============================================
// ADMIN CONTROLLER
// Tanggung jawab: Anggota 3 (booking & dashboard)
//                 Anggota 2 (CRUD lapangan)
// =============================================

class AdminController
{
    private PDO     $pdo;
    private Booking $modelBooking;
    private Court   $modelLapangan;

    public function __construct(PDO $pdo)
    {
        $this->pdo           = $pdo;
        $this->modelBooking  = new Booking($pdo);
        $this->modelLapangan = new Court($pdo);
    }

    // -----------------------------------------
    // GET /admin
    // Dashboard admin – Anggota 3
    // -----------------------------------------
    public function tampilDashboard(): void
    {
        $this->wajibAdmin();

        $jumlahLapangan   = $this->modelLapangan->hitungTotal();
        $jumlahBooking    = $this->modelBooking->hitungTotal();
        $bookingPerStatus = $this->modelBooking->hitungPerStatus();
        $lapanganTerbaru  = $this->modelLapangan->ambilSemua();
        $bookingTerbaru   = $this->modelBooking->ambilTerbaru(8);

        require __DIR__ . '/../../views/admin/dashboard.php';
    }

    // -----------------------------------------
    // GET /admin/bookings
    // Kelola booking – Anggota 3
    // -----------------------------------------
    public function tampilKelolaBooking(): void
    {
        $this->wajibAdmin();

        $daftarBooking = $this->modelBooking->ambilSemua();

        $sukses = $_SESSION['sukses_admin'] ?? null;
        unset($_SESSION['sukses_admin']);

        require __DIR__ . '/../../views/admin/bookings.php';
    }

    // -----------------------------------------
    // POST /admin/bookings/update-status
    // Update status booking – Anggota 3
    // -----------------------------------------
    public function updateStatusBooking(): void
    {
        $this->wajibAdmin();

        $booking_id  = (int)  ($_POST['booking_id'] ?? 0);
        $status      = trim($_POST['status']        ?? '');
        $statusValid = ['pending', 'confirmed', 'cancelled'];

        if ($booking_id > 0 && in_array($status, $statusValid)) {
            $this->modelBooking->updateStatus($booking_id, $status);
            $_SESSION['sukses_admin'] = 'Status booking #' . $booking_id . ' berhasil diubah ke "' . $status . '".';
        }

        header('Location: /admin/bookings');
        exit;
    }

    // -----------------------------------------
    // GET /admin/courts
    // Tampil daftar lapangan – Anggota 2
    // -----------------------------------------
    public function tampilKelolaLapangan(): void
    {
        $this->wajibAdmin();

        $daftarLapangan = $this->modelLapangan->ambilSemua();

        $sukses = $_SESSION['sukses_admin'] ?? null;
        $error  = $_SESSION['error_admin']  ?? null;
        unset($_SESSION['sukses_admin'], $_SESSION['error_admin']);

        require __DIR__ . '/../../views/admin/courts.php';
    }

    // -----------------------------------------
    // POST /admin/courts/store
    // Simpan lapangan baru – Anggota 2
    // -----------------------------------------
    public function simpanLapangan(): void
    {
        $this->wajibAdmin();

        // Ambil dan bersihkan input dari form
        $name           = trim($_POST['name']          ?? '');
        $sport_type     = trim($_POST['sport_type']    ?? '');
        $description    = trim($_POST['description']   ?? '');
        $facilities     = trim($_POST['facilities']    ?? '');
        $price_per_hour = trim($_POST['price_per_hour']?? '');

        // Validasi input wajib
        $error = $this->validasiInputLapangan($name, $sport_type, $price_per_hour);
        if ($error) {
            $_SESSION['error_admin']   = $error;
            $_SESSION['form_lapangan'] = $_POST;
            header('Location: /admin/courts');
            exit;
        }

        // Handle upload gambar
        $namaFile = $this->prosesUploadGambar();
        if (is_string($namaFile) && str_starts_with($namaFile, 'ERROR:')) {
            $_SESSION['error_admin'] = substr($namaFile, 6);
            header('Location: /admin/courts');
            exit;
        }
        $image = $namaFile ?: 'court.jpg';

        $berhasil = $this->modelLapangan->buat([
            'name'          => $name,
            'sport_type'    => $sport_type,
            'description'   => $description,
            'facilities'    => $facilities,
            'price_per_hour'=> (float) $price_per_hour,
            'image'         => $image,
        ]);

        if ($berhasil) {
            $_SESSION['sukses_admin'] = 'Lapangan "' . $name . '" berhasil ditambahkan.';
        } else {
            $_SESSION['error_admin'] = 'Gagal menyimpan lapangan. Coba lagi.';
        }

        header('Location: /admin/courts');
        exit;
    }

    // -----------------------------------------
    // POST /admin/courts/update
    // Update data lapangan – Anggota 2
    // -----------------------------------------
    public function updateLapangan(): void
    {
        $this->wajibAdmin();

        $id             = (int)  ($_POST['id']           ?? 0);
        $name           = trim($_POST['name']             ?? '');
        $sport_type     = trim($_POST['sport_type']       ?? '');
        $description    = trim($_POST['description']      ?? '');
        $facilities     = trim($_POST['facilities']       ?? '');
        $price_per_hour = trim($_POST['price_per_hour']   ?? '');
        $imageExisting  = trim($_POST['image_existing']   ?? 'court.jpg');

        // Validasi: id harus ada
        if ($id <= 0) {
            $_SESSION['error_admin'] = 'Lapangan tidak ditemukan.';
            header('Location: /admin/courts');
            exit;
        }

        // Validasi input wajib
        $error = $this->validasiInputLapangan($name, $sport_type, $price_per_hour);
        if ($error) {
            $_SESSION['error_admin'] = $error;
            header('Location: /admin/courts');
            exit;
        }

        // Handle upload gambar (jika ada file baru diunggah)
        $namaFile = $this->prosesUploadGambar();
        if (is_string($namaFile) && str_starts_with($namaFile, 'ERROR:')) {
            $_SESSION['error_admin'] = substr($namaFile, 6);
            header('Location: /admin/courts');
            exit;
        }
        // Jika tidak ada file baru, pakai gambar lama
        $image = $namaFile ?: ($imageExisting ?: 'court.jpg');

        $berhasil = $this->modelLapangan->update($id, [
            'name'          => $name,
            'sport_type'    => $sport_type,
            'description'   => $description,
            'facilities'    => $facilities,
            'price_per_hour'=> (float) $price_per_hour,
            'image'         => $image,
        ]);

        if ($berhasil) {
            $_SESSION['sukses_admin'] = 'Lapangan "' . $name . '" berhasil diperbarui.';
        } else {
            $_SESSION['error_admin'] = 'Gagal memperbarui lapangan. Coba lagi.';
        }

        header('Location: /admin/courts');
        exit;
    }

    // -----------------------------------------
    // POST /admin/courts/delete
    // Hapus lapangan – Anggota 2
    // -----------------------------------------
    public function hapusLapangan(): void
    {
        $this->wajibAdmin();

        $id = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            $_SESSION['error_admin'] = 'Lapangan tidak ditemukan.';
            header('Location: /admin/courts');
            exit;
        }

        $this->modelLapangan->hapus($id);

        $_SESSION['sukses_admin'] = 'Lapangan berhasil dihapus.';
        header('Location: /admin/courts');
        exit;
    }

    // -----------------------------------------
    // HELPER: validasi input form lapangan
    // -----------------------------------------
    private function validasiInputLapangan(string $name, string $sport_type, string $price_per_hour): ?string
    {
        if (empty($name))                    return 'Nama lapangan wajib diisi.';
        if (empty($sport_type))              return 'Jenis olahraga wajib dipilih.';
        if (!is_numeric($price_per_hour))    return 'Harga per jam harus berupa angka.';
        if ((float)$price_per_hour <= 0)     return 'Harga per jam harus lebih dari 0.';
        return null;
    }

   
    private function prosesUploadGambar(): ?string
    {
        // Tidak ada file yang diunggah
        if (empty($_FILES['image']['name'])) {
            return null;
        }

        $file     = $_FILES['image'];
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed  = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ekstensi, $allowed)) {
            return 'ERROR:Format gambar tidak valid. Gunakan jpg, jpeg, png, atau webp.';
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            return 'ERROR:Ukuran gambar maksimal 2MB.';
        }

        // Buat nama file unik
        $namaFile  = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ekstensi;
        $targetDir = __DIR__ . '/../../public/images/';
        $targetPath= $targetDir . $namaFile;

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return 'ERROR:Gagal mengupload gambar. Coba lagi.';
        }

        return $namaFile;
    }

    // -----------------------------------------
    // HELPER: hanya admin yang bisa akses
    // -----------------------------------------
    private function wajibAdmin(): void
    {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            header('Location: /admin/login');
            exit;
        }
    }
}
