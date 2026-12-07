<?php

// =============================================
// BOOKING CONTROLLER
// Tanggung jawab: Anggota 3
// =============================================

class BookingController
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
    // TAMPIL FORM BOOKING
    // GET /booking?court_id=1
    // -----------------------------------------
    public function tampilFormBooking(): void
    {
        $this->wajibLogin();

        $court_id = (int) ($_GET['court_id'] ?? 0);
        $lapangan = $this->modelLapangan->ambilById($court_id);

        if (!$lapangan) {
            header('Location: /courts');
            exit;
        }

        $pesan_error = $_SESSION['error_booking'] ?? null;
        unset($_SESSION['error_booking']);

        require __DIR__ . '/../../views/customer/booking.php';
    }

    // -----------------------------------------
    // SIMPAN BOOKING
    // POST /booking/store
    // -----------------------------------------
    public function simpanBooking(): void
    {
        $this->wajibLogin();

        $user_id   = (int)   $_SESSION['user']['id'];
        $court_id  = (int)  ($_POST['court_id']    ?? 0);
        $tanggal   = trim($_POST['booking_date']   ?? '');
        $jam_mulai = trim($_POST['start_time']     ?? '');
        $durasi    = (int)  ($_POST['duration']    ?? 0);

        // Validasi input
        $error = $this->validasiInput($court_id, $tanggal, $jam_mulai, $durasi);
        if ($error) {
            $_SESSION['error_booking'] = $error;
            header("Location: /booking?court_id={$court_id}");
            exit;
        }

        $lapangan = $this->modelLapangan->ambilById($court_id);
        if (!$lapangan) {
            $_SESSION['error_booking'] = 'Lapangan tidak ditemukan.';
            header('Location: /courts');
            exit;
        }

        // Hitung total harga: harga per jam × durasi
        $total_harga = $lapangan['price_per_hour'] * $durasi;

        // Cek bentrok jadwal
        $bentrok = $this->modelBooking->adaBentrok($court_id, $tanggal, $jam_mulai, $durasi);
        if ($bentrok) {
            $_SESSION['error_booking'] = 'Jadwal sudah dipesan. Silakan pilih waktu lain.';
            header("Location: /booking?court_id={$court_id}");
            exit;
        }

        $berhasil = $this->modelBooking->buat([
            'user_id'      => $user_id,
            'court_id'     => $court_id,
            'booking_date' => $tanggal,
            'start_time'   => $jam_mulai,
            'duration'     => $durasi,
            'total_price'  => $total_harga,
        ]);

        if (!$berhasil) {
            $_SESSION['error_booking'] = 'Terjadi kesalahan, coba lagi.';
            header("Location: /booking?court_id={$court_id}");
            exit;
        }

        $_SESSION['sukses_booking'] = 'Booking berhasil! Pesananmu sudah tersimpan.';
        header('Location: /my-bookings');
        exit;
    }

    // -----------------------------------------
    // TAMPIL RIWAYAT BOOKING CUSTOMER
    // GET /my-bookings
    // -----------------------------------------
    public function tampilRiwayatBooking(): void
    {
        $this->wajibLogin();

        $daftarBooking = $this->modelBooking->ambilMilikCustomer((int)$_SESSION['user']['id']);

        $sukses = $_SESSION['sukses_booking'] ?? null;
        unset($_SESSION['sukses_booking']);

        require __DIR__ . '/../../views/customer/my-bookings.php';
    }

    // -----------------------------------------
    // HELPER: validasi input form booking
    // -----------------------------------------
    private function validasiInput(int $court_id, string $tanggal, string $jam_mulai, int $durasi): ?string
    {
        if ($court_id <= 0)          return 'Lapangan tidak valid.';
        if (empty($tanggal))         return 'Tanggal main wajib diisi.';
        if ($tanggal < date('Y-m-d')) return 'Tanggal tidak boleh di masa lalu.';
        if (empty($jam_mulai))       return 'Jam mulai wajib diisi.';
        if ($durasi < 1 || $durasi > 8) return 'Durasi harus 1–8 jam.';
        return null;
    }

    // -----------------------------------------
    // HELPER: wajib login
    // -----------------------------------------
    private function wajibLogin(): void
    {
        if (!isset($_SESSION['user'])) {
            header('Location: /login');
            exit;
        }
    }
}
