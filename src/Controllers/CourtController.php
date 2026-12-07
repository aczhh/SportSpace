<?php

// =============================================
// COURT CONTROLLER
// Tanggung jawab: Anggota 2
// Mengelola halaman home, daftar lapangan,
// detail lapangan, serta CRUD lapangan di admin
// =============================================

class CourtController
{
    private PDO   $pdo;
    private Court $modelLapangan;

    public function __construct(PDO $pdo)
    {
        $this->pdo           = $pdo;
        $this->modelLapangan = new Court($pdo);
    }

    // -----------------------------------------
    // TAMPIL HOME
    // GET /
    // -----------------------------------------
    public function tampilHome(): void
    {
        $courts      = $this->modelLapangan->getLatest(4);
        $sportCounts = $this->modelLapangan->countBySport();

        require __DIR__ . '/../../views/customer/home.php';
    }

    // -----------------------------------------
    // TAMPIL DAFTAR LAPANGAN
    // GET /courts
    // Mendukung filter: ?sport=Futsal&q=Arena
    // -----------------------------------------
    public function tampilDaftarLapangan(): void
    {
        $filterSport = trim($_GET['sport'] ?? '');
        $filterNama  = trim($_GET['q']     ?? '');

        $courts      = $this->modelLapangan->ambilDenganFilter($filterSport, $filterNama);
        $sportCounts = $this->modelLapangan->countBySport();

        require __DIR__ . '/../../views/customer/courts.php';
    }

    // -----------------------------------------
    // TAMPIL DETAIL LAPANGAN
    // GET /courts/detail?id=
    // -----------------------------------------
    public function tampilDetailLapangan(): void
    {
        $id       = (int) ($_GET['id'] ?? 0);
        $lapangan = $this->modelLapangan->ambilById($id);

        if (!$lapangan) {
            header('Location: /courts');
            exit;
        }

        require __DIR__ . '/../../views/customer/detail.php';
    }
}
