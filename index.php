<?php
session_start();

if (!isset($_SESSION['user_logged_in'])) {
    header("Location: login.php");
    exit;
}

require_once 'koneksi.php';


abstract class CivitasAkademika {
    protected $nama;
    public function __construct($nama) { $this->nama = $nama; }
    public function getNama() { return $this->nama; }
    public function setNama($nama) { $this->nama = $nama; }
    abstract public function getStatus(); 
}

class Mahasiswa extends CivitasAkademika {
    private $nim;
    private $jurusan;

    public function __construct($nim, $nama, $jurusan) {
        parent::__construct($nama);
        $this->nim = $nim;
        $this->jurusan = $jurusan;
    }

    public function getNim() { return $this->nim; }
    public function getJurusan() { return $this->jurusan; }
    public function setJurusan($jurusan) { $this->jurusan = $jurusan; }
    public function getStatus() { return "Aktif"; } 
}


class DataManager {
    private $db;
    private $mahasiswaList = [];

    public function __construct($pdo) { 
        $this->db = $pdo;
        $this->loadData(); 
    }

    private function loadData() {
        $this->mahasiswaList = []; 
        $stmt = $this->db->query("SELECT * FROM mahasiswa");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->mahasiswaList[] = new Mahasiswa($row['nim'], $row['nama'], $row['jurusan']);
        }
    }

    public function getSemuaData() { return $this->mahasiswaList; }

    public function simpanData($nim, $nama, $jurusan, $isEdit = false) {
        if (!preg_match("/^[0-9]{5,15}$/", $nim)) throw new Exception("NIM harus berupa angka (5-15 digit).");
        if (!preg_match("/^[a-zA-Z\s]+$/", $nama)) throw new Exception("Nama hanya boleh berisi huruf dan spasi.");
        if (empty(trim($jurusan))) throw new Exception("Jurusan tidak boleh kosong.");

        if ($isEdit) {
            $stmt = $this->db->prepare("UPDATE mahasiswa SET nama = ?, jurusan = ? WHERE nim = ?");
            $stmt->execute([$nama, $jurusan, $nim]);
        } else {
            $stmtCek = $this->db->prepare("SELECT nim FROM mahasiswa WHERE nim = ?");
            $stmtCek->execute([$nim]);
            if ($stmtCek->rowCount() > 0) throw new Exception("NIM '$nim' sudah terdaftar.");

            $stmt = $this->db->prepare("INSERT INTO mahasiswa (nim, nama, jurusan) VALUES (?, ?, ?)");
            $stmt->execute([$nim, $nama, $jurusan]);
        }
        $this->loadData();
    }

    public function hapusData($nim) {
        $stmt = $this->db->prepare("DELETE FROM mahasiswa WHERE nim = ?");
        $stmt->execute([$nim]);
        $this->loadData();
    }

    public function bubbleSortByName() {
        $n = count($this->mahasiswaList);
        for ($i = 0; $i < $n - 1; $i++) {
            for ($j = 0; $j < $n - $i - 1; $j++) {
                if (strcasecmp($this->mahasiswaList[$j]->getNama(), $this->mahasiswaList[$j + 1]->getNama()) > 0) {
                    $temp = $this->mahasiswaList[$j];
                    $this->mahasiswaList[$j] = $this->mahasiswaList[$j + 1];
                    $this->mahasiswaList[$j + 1] = $temp;
                }
            }
        }
    }

    public function selectionSortByNim() {
        $n = count($this->mahasiswaList);
        for ($i = 0; $i < $n - 1; $i++) {
            $minIndex = $i;
            for ($j = $i + 1; $j < $n; $j++) {
                if ($this->mahasiswaList[$j]->getNim() < $this->mahasiswaList[$minIndex]->getNim()) {
                    $minIndex = $j;
                }
            }
            $temp = $this->mahasiswaList[$i];
            $this->mahasiswaList[$i] = $this->mahasiswaList[$minIndex];
            $this->mahasiswaList[$minIndex] = $temp;
        }
    }

    public function binarySearchByNim($nim) {
        $this->selectionSortByNim(); 
        $low = 0; $high = count($this->mahasiswaList) - 1;

        while ($low <= $high) {
            $mid = floor(($low + $high) / 2);
            $midNim = $this->mahasiswaList[$mid]->getNim();

            if ($midNim === $nim) return $this->mahasiswaList[$mid];
            if ($midNim < $nim) $low = $mid + 1;
            else $high = $mid - 1;
        }
        return null;
    }
}


$manager = new DataManager($pdo);
$pesan = '';
$tipePesan = '';
$dataTampil = $manager->getSemuaData();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_data'])) {
        $nim = $_POST['nim'];
        $nama = $_POST['nama'];
        $jurusan = $_POST['jurusan'];
        $isEdit = isset($_POST['is_edit']) && $_POST['is_edit'] == '1';

        $manager->simpanData($nim, $nama, $jurusan, $isEdit);
        $pesan = $isEdit ? "Data berhasil diupdate!" : "Data berhasil ditambahkan!";
        $tipePesan = "success";
        $dataTampil = $manager->getSemuaData(); 
    }

    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        
        if ($action === 'delete' && isset($_GET['nim'])) {
            $manager->hapusData($_GET['nim']);
            $pesan = "Data berhasil dihapus!";
            $tipePesan = "success";
            $dataTampil = $manager->getSemuaData();
        } 
        elseif ($action === 'sort_nama') {
            $manager->bubbleSortByName();
            $pesan = "Data diurutkan berdasarkan Nama (Bubble Sort).";
            $tipePesan = "info";
            $dataTampil = $manager->getSemuaData(); 
        } 
        elseif ($action === 'sort_nim') {
            $manager->selectionSortByNim();
            $pesan = "Data diurutkan berdasarkan NIM (Selection Sort).";
            $tipePesan = "info";
            $dataTampil = $manager->getSemuaData(); 
        }
        elseif ($action === 'search' && isset($_GET['keyword'])) {
            $keyword = $_GET['keyword'];
            $hasil = $manager->binarySearchByNim($keyword);
            if ($hasil) {
                $dataTampil = [$hasil];
                $pesan = "Data ditemukan via Binary Search!";
                $tipePesan = "success";
            } else {
                $dataTampil = [];
                $pesan = "Data dengan NIM $keyword tidak ditemukan.";
                $tipePesan = "error";
            }
        }
    }
} catch (Exception $e) {
    $pesan = $e->getMessage();
    $tipePesan = "error";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Mahasiswa</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="card header">
        <h1><i class="fa-solid fa-graduation-cap"></i> Portal Academic</h1>
        <div class="user-profile">
            <span><i class="fa-regular fa-circle-user" style="font-size: 20px; color: var(--gray);"></i> <strong><?= htmlspecialchars($_SESSION['user_logged_in']) ?></strong></span>
            <a href="logout.php" class="btn btn-danger"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </div>

    <?php if ($pesan): ?>
        <div class="alert <?= $tipePesan ?>">
            <?php if($tipePesan == 'success') echo '<i class="fa-solid fa-circle-check"></i>'; ?>
            <?php if($tipePesan == 'error') echo '<i class="fa-solid fa-circle-exclamation"></i>'; ?>
            <?php if($tipePesan == 'info') echo '<i class="fa-solid fa-circle-info"></i>'; ?>
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h2 style="margin-top:0; margin-bottom: 20px; font-size: 18px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
            <i class="fa-solid fa-pen-to-square" style="color: var(--primary);"></i> Form Data Mahasiswa
        </h2>
        <form method="POST" action="index.php">
            <input type="hidden" name="form_data" value="1">
            <div class="form-row">
                <div class="form-group">
                    <label>Nomor Induk Mahasiswa (NIM)</label>
                    <input type="text" name="nim" id="formNim" placeholder="Masukkan 5-15 angka" required>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" id="formNama" placeholder="Contoh: Budi Santoso" required>
                </div>
                <div class="form-group">
                    <label>Program Studi</label>
                    <input type="text" name="jurusan" id="formJurusan" placeholder="Contoh: Teknik Informatika" required>
                </div>
            </div>
            <input type="hidden" name="is_edit" id="formIsEdit" value="0">
            <div style="margin-top: 15px; display: flex; gap: 10px;">
                <button type="submit" id="btnSubmit"><i class="fa-solid fa-floppy-disk"></i> Simpan Data</button>
                <button type="button" class="btn btn-light" onclick="resetForm()"><i class="fa-solid fa-rotate-left"></i> Batal / Reset</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="toolbar">
            <div style="display: flex; gap: 8px; align-items: center;">
                <span style="font-size: 14px; font-weight: 500; color: var(--gray); margin-right: 5px;"><i class="fa-solid fa-filter"></i> Sortir:</span>
                <a href="?action=sort_nama" class="btn btn-light"><i class="fa-solid fa-arrow-down-a-z"></i> Nama</a>
                <a href="?action=sort_nim" class="btn btn-light"><i class="fa-solid fa-arrow-down-1-9"></i> NIM</a>
                <a href="index.php" class="btn btn-light" style="background: #e2e8f0;"><i class="fa-solid fa-arrows-rotate"></i> Reset</a>
            </div>
            <div class="search-box">
                <form method="GET" action="index.php" style="display:flex; gap: 8px; width: 100%;">
                    <input type="hidden" name="action" value="search">
                    <input type="text" name="keyword" placeholder="Cari NIM spesifik..." style="width: 220px;" required>
                    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                </form>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Program Studi</th>
                        <th>Status</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dataTampil)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding: 40px 0; color: var(--gray);">
                                <i class="fa-regular fa-folder-open" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                                Belum ada data mahasiswa yang tersimpan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dataTampil as $mhs): ?>
                            <tr>
                                <td style="font-weight: 500;"><?= htmlspecialchars($mhs->getNim()) ?></td>
                                <td><?= htmlspecialchars($mhs->getNama()) ?></td>
                                <td><?= htmlspecialchars($mhs->getJurusan()) ?></td>
                                <td><span class="badge"><i class="fa-solid fa-check"></i> <?= htmlspecialchars($mhs->getStatus()) ?></span></td>
                                <td style="text-align: center;">
                                    <div class="action-btns" style="justify-content: center;">
                                        <button type="button" class="btn btn-warning" 
                                            onclick="editData('<?= $mhs->getNim() ?>', '<?= htmlspecialchars($mhs->getNama(), ENT_QUOTES) ?>', '<?= htmlspecialchars($mhs->getJurusan(), ENT_QUOTES) ?>')">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <a href="?action=delete&nim=<?= $mhs->getNim() ?>" class="btn btn-danger" onclick="return confirm('Yakin ingin menghapus data dengan NIM <?= $mhs->getNim() ?>?')">
                                            <i class="fa-solid fa-trash"></i> Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function editData(nim, nama, jurusan) {
        document.getElementById('formNim').value = nim;
        document.getElementById('formNim').readOnly = true; 
        document.getElementById('formNim').style.backgroundColor = "#f3f4f6"; 
        document.getElementById('formNama').value = nama;
        document.getElementById('formJurusan').value = jurusan;
        document.getElementById('formIsEdit').value = "1";
        document.getElementById('btnSubmit').innerHTML = '<i class="fa-solid fa-check-double"></i> Update Data';
        window.scrollTo({ top: 0, behavior: 'smooth' }); 
    }

    function resetForm() {
        document.getElementById('formNim').value = "";
        document.getElementById('formNim').readOnly = false;
        document.getElementById('formNim').style.backgroundColor = "#fff";
        document.getElementById('formNama').value = "";
        document.getElementById('formJurusan').value = "";
        document.getElementById('formIsEdit').value = "0";
        document.getElementById('btnSubmit').innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Simpan Data';
    }
</script>

</body>
</html>