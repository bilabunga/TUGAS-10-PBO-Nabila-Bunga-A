
<?php
session_start();

abstract class KoleksiPerpustakaan {
    protected string $judul;
    protected int $tahunTerbit;

    public function __construct($judul, $tahunTerbit) {
        $this->judul = $judul;
        $this->tahunTerbit = $tahunTerbit;
    }

    public function getJudul(): string {
        return $this->judul;
    }

    public function getTahun(): int {
        return $this->tahunTerbit;
    }

    abstract public function tampilkanInformasi(): void;
}

interface DapatDipinjam {
    public function pinjam(): void;
    public function kembalikan(): void;
}

trait MencatatAktivitas {
    public function catatAktivitas($aktivitas) {
        if (!isset($_SESSION['riwayat']) || !is_array($_SESSION['riwayat'])) {
            $_SESSION['riwayat'] = [];
        }

        $_SESSION['riwayat'][] = [
            'aktivitas' => $aktivitas,
            'waktu' => date('d-m-Y H:i')
        ];
    }
}

class Buku extends KoleksiPerpustakaan implements DapatDipinjam {
    use MencatatAktivitas;

    protected string $penulis;
    protected bool $sedangDipinjam;

    public static int $jumlahDibuat = 0;

    public function __construct($judul, $tahunTerbit, $penulis, $status = false) {
        parent::__construct($judul, $tahunTerbit);

        $this->penulis = $penulis;
        $this->sedangDipinjam = $status;

        self::$jumlahDibuat++;
    }

    public static function getJumlahDibuat(): int {
        return self::$jumlahDibuat;
    }

    public static function judulValid(string $judul): bool {
        return trim($judul) !== '';
    }

    public function getPenulis(): string {
        return $this->penulis;
    }

    public function getStatus(): bool {
        return $this->sedangDipinjam;
    }

    public function setData($judul, $tahun, $penulis): bool {
        if (
            !self::judulValid($judul) ||
            trim($penulis) === '' ||
            $tahun <= 0
        ) {
            return false;
        }

        $this->judul = $judul;
        $this->tahunTerbit = $tahun;
        $this->penulis = $penulis;

        return true;
    }

    public function pinjam(): void {
        if (!$this->sedangDipinjam) {
            $this->sedangDipinjam = true;
            $this->catatAktivitas("Buku {$this->judul} dipinjam.");
        }
    }

    public function kembalikan(): void {
        if ($this->sedangDipinjam) {
            $this->sedangDipinjam = false;
            $this->catatAktivitas("Buku {$this->judul} dikembalikan.");
        }
    }

    public function tampilkanInformasi(): void {
        echo $this->judul;
    }
}

class Majalah extends KoleksiPerpustakaan {
    use MencatatAktivitas;

    protected string $penerbit;

    public function __construct($judul, $tahunTerbit, $penerbit) {
        parent::__construct($judul, $tahunTerbit);
        $this->penerbit = $penerbit;
    }

    public function getPenerbit(): string {
        return $this->penerbit;
    }

    public function tampilkanInformasi(): void {
        echo $this->judul;
    }
}

// INISIALISASI SESSION

if (!isset($_SESSION['users']) || !is_array($_SESSION['users'])) {
    $_SESSION['users'] = [];
}

if (!isset($_SESSION['buku']) || !is_array($_SESSION['buku'])) {
    $_SESSION['buku'] = [
        1 => [
            'judul' => 'Laskar Pelangi',
            'tahun' => 2005,
            'penulis' => 'Andrea Hirata',
            'status' => false
        ],
        2 => [
            'judul' => 'Bumi',
            'tahun' => 2014,
            'penulis' => 'Tere Liye',
            'status' => false
        ],
        3 => [
            'judul' => 'Negeri 5 Menara',
            'tahun' => 2009,
            'penulis' => 'Ahmad Fuadi',
            'status' => false
        ]
    ];
}

if (!isset($_SESSION['riwayat']) || !is_array($_SESSION['riwayat'])) {
    $_SESSION['riwayat'] = [];
}

if (!isset($_SESSION['peminjaman']) || !is_array($_SESSION['peminjaman'])) {
    $_SESSION['peminjaman'] = [];
}

// MEMBUAT OBJEK BUKU DARI DATA SESSION

$buku = [];

foreach ($_SESSION['buku'] as $id => $data) {
    $buku[$id] = new Buku(
        $data['judul'],
        $data['tahun'],
        $data['penulis'],
        $data['status']
    );
}

// DATA MAJALAH

$majalah = [
    new Majalah("Bobo", 2024, "Gramedia"),
    new Majalah("National Geographic", 2023, "National Geographic")
];

// FUNGSI BANTU

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function pindah($halaman = '') {
    header("Location: index.php" . $halaman);
    exit;
}

function sudahLogin(): bool {
    return isset($_SESSION['login']) &&
           is_array($_SESSION['login']) &&
           isset($_SESSION['login']['role']);
}

function isAdmin(): bool {
    return sudahLogin() && $_SESSION['login']['role'] === 'admin';
}

function isUser(): bool {
    return sudahLogin() && $_SESSION['login']['role'] === 'user';
}

// REGISTRASI

if (isset($_POST['register'])) {
    $nama = trim($_POST['nama'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (
        $nama === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 6
    ) {
        $_SESSION['pesan'] = "Isi data dengan benar. Password minimal 6 karakter.";
        pindah('?page=register');
    }

    if (isset($_SESSION['users'][$email])) {
        $_SESSION['pesan'] = "Email sudah terdaftar. Silakan login.";
        pindah('?page=register');
    }

    $_SESSION['users'][$email] = [
        'nama' => $nama,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'user'
    ];

    $_SESSION['pesan'] = "Registrasi berhasil! Silakan login.";
    pindah('?page=login');
}

// LOGIN

if (isset($_POST['login'])) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === 'admin' && $password === 'admin123') {
        $_SESSION['login'] = [
            'nama' => 'Administrator',
            'email' => 'admin',
            'role' => 'admin'
        ];

        pindah();
    }

    if (
        isset($_SESSION['users'][$email]) &&
        password_verify($password, $_SESSION['users'][$email]['password'])
    ) {
        $_SESSION['login'] = $_SESSION['users'][$email];
        pindah();
    }

    $_SESSION['pesan'] = "Email atau password salah.";
    pindah('?page=login');
}

// LOGOUT

if (isset($_GET['logout'])) {
    unset($_SESSION['login']);
    pindah('?page=login');
}

// TAMBAH BUKU

if (isset($_POST['tambah_buku']) && isAdmin()) {
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $tahun = (int)($_POST['tahun'] ?? 0);

    if (Buku::judulValid($judul) && $penulis !== '' && $tahun > 0) {
        $id = empty($_SESSION['buku'])
            ? 1
            : max(array_keys($_SESSION['buku'])) + 1;

        $_SESSION['buku'][$id] = [
            'judul' => $judul,
            'tahun' => $tahun,
            'penulis' => $penulis,
            'status' => false
        ];

        $_SESSION['riwayat'][] = [
            'aktivitas' => "Admin menambahkan buku: $judul",
            'waktu' => date('d-m-Y H:i')
        ];

        $_SESSION['pesan'] = "Buku berhasil ditambahkan.";
    } else {
        $_SESSION['pesan'] = "Data buku belum lengkap atau tidak valid.";
    }

    pindah();
}

// EDIT BUKU

if (isset($_POST['edit_buku']) && isAdmin()) {
    $id = (int)($_POST['id'] ?? 0);
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $tahun = (int)($_POST['tahun'] ?? 0);

    if (isset($_SESSION['buku'][$id])) {
        if (
            Buku::judulValid($judul) &&
            $penulis !== '' &&
            $tahun > 0
        ) {
            $_SESSION['buku'][$id]['judul'] = $judul;
            $_SESSION['buku'][$id]['penulis'] = $penulis;
            $_SESSION['buku'][$id]['tahun'] = $tahun;

            $_SESSION['riwayat'][] = [
                'aktivitas' => "Admin mengubah data buku: $judul",
                'waktu' => date('d-m-Y H:i')
            ];

            $_SESSION['pesan'] = "Data buku berhasil diubah.";
        } else {
            $_SESSION['pesan'] = "Data buku belum lengkap atau tidak valid.";
        }
    }

    pindah();
}

// HAPUS BUKU

if (isset($_GET['hapus']) && isAdmin()) {
    $id = (int)$_GET['hapus'];

    if (isset($_SESSION['buku'][$id])) {
        $judul = $_SESSION['buku'][$id]['judul'];

        if ($_SESSION['buku'][$id]['status']) {
            $_SESSION['pesan'] = "Buku sedang dipinjam, tidak bisa dihapus.";
        } else {
            unset($_SESSION['buku'][$id]);
            unset($_SESSION['peminjaman'][$id]);

            $_SESSION['riwayat'][] = [
                'aktivitas' => "Admin menghapus buku: $judul",
                'waktu' => date('d-m-Y H:i')
            ];

            $_SESSION['pesan'] = "Buku berhasil dihapus.";
        }
    }

    pindah();
}

// PEMINJAMAN DAN PENGEMBALIAN

if (isset($_POST['aksi']) && isUser()) {
    $id = (int)($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'];

    if (isset($_SESSION['buku'][$id])) {
        if ($aksi === 'pinjam') {
            if (!$_SESSION['buku'][$id]['status']) {
                $objek = new Buku(
                    $_SESSION['buku'][$id]['judul'],
                    $_SESSION['buku'][$id]['tahun'],
                    $_SESSION['buku'][$id]['penulis']
                );

                $objek->pinjam();

                $_SESSION['buku'][$id]['status'] = true;

                $_SESSION['peminjaman'][$id] = [
                    'email' => $_SESSION['login']['email'],
                    'nama' => $_SESSION['login']['nama']
                ];

                $_SESSION['pesan'] = "Buku berhasil dipinjam.";
            } else {
                $_SESSION['pesan'] = "Buku sedang dipinjam.";
            }
        }

        elseif ($aksi === 'kembalikan') {
            if (
                isset($_SESSION['peminjaman'][$id]) &&
                $_SESSION['peminjaman'][$id]['email'] === $_SESSION['login']['email']
            ) {
                $objek = new Buku(
                    $_SESSION['buku'][$id]['judul'],
                    $_SESSION['buku'][$id]['tahun'],
                    $_SESSION['buku'][$id]['penulis'],
                    true
                );

                $objek->kembalikan();

                $_SESSION['buku'][$id]['status'] = false;
                unset($_SESSION['peminjaman'][$id]);

                $_SESSION['pesan'] = "Buku berhasil dikembalikan.";
            } else {
                $_SESSION['pesan'] = "Buku tersebut bukan pinjaman kamu.";
            }
        }
    }

    pindah();
}

// HALAMAN

$page = $_GET['page'] ?? (sudahLogin() ? 'dashboard' : 'login');

if (!in_array($page, ['login', 'register', 'dashboard'])) {
    $page = 'login';
}

if (!sudahLogin() && $page === 'dashboard') {
    pindah('?page=login');
}

if (sudahLogin() && in_array($page, ['login', 'register'])) {
    pindah('?page=dashboard');
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Perpustakaan Kita</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', sans-serif;
}

body {
    background: #f7f4ef;
    color: #44372f;
}

.login-page {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.login-box {
    background: white;
    padding: 40px;
    width: 380px;
    max-width: 100%;
    border-radius: 18px;
    box-shadow: 0 5px 25px #00000012;
}

.logo {
    color: #8a624b;
    font-size: 25px;
    font-weight: bold;
    margin-bottom: 8px;
}

.subtitle {
    color: #998b80;
    font-size: 13px;
    margin-bottom: 28px;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #e5dcd3;
    border-radius: 8px;
    margin: 8px 0 17px;
    outline: none;
}

input:focus {
    border-color: #9b745b;
}

button, .btn {
    display: inline-block;
    background: #8a624b;
    color: white;
    border: none;
    padding: 11px 16px;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
}

button:hover, .btn:hover {
    background: #6e4d3b;
}

.login-btn {
    width: 100%;
    margin-top: 8px;
}

.error, .pesan {
    background: #fbe8e5;
    color: #a94442;
    padding: 10px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 15px;
}

.pesan {
    background: #eee5d9;
    color: #604936;
}

.demo {
    background: #f7f4ef;
    padding: 12px;
    margin-top: 20px;
    border-radius: 8px;
    font-size: 12px;
    line-height: 1.8;
}

.link {
    color: #8a624b;
    text-decoration: none;
}

.layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 235px;
    flex-shrink: 0;
    background: #5e4638;
    color: white;
    padding: 28px 20px;
}

.sidebar h2 {
    font-size: 21px;
    margin-bottom: 40px;
}

.sidebar p {
    color: #d9c9bd;
    font-size: 12px;
    margin-bottom: 25px;
}

.sidebar a {
    display: block;
    color: #eee3da;
    text-decoration: none;
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 8px;
    font-size: 14px;
}

.sidebar a:hover {
    background: #80624f;
}

.main {
    flex: 1;
    padding: 35px;
    min-width: 0;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

.topbar h1 {
    font-size: 25px;
}

.topbar p {
    color: #98897d;
    font-size: 13px;
    margin-top: 5px;
}

.logout {
    background: #b47d68;
}

.cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 23px;
    border-radius: 13px;
    box-shadow: 0 3px 15px #00000008;
}

.card p {
    font-size: 13px;
    color: #95877c;
}

.card h2 {
    margin-top: 12px;
    font-size: 27px;
    color: #79563f;
}

.section {
    background: white;
    padding: 24px;
    border-radius: 13px;
    margin-bottom: 25px;
}

.section h2 {
    font-size: 19px;
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

th {
    background: #f5f0eb;
    color: #745b49;
    text-align: left;
}

th, td {
    padding: 15px 12px;
    border-bottom: 1px solid #eee8e2;
}

.status {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
}

.available {
    background: #e4f2e7;
    color: #44794d;
}

.borrowed {
    background: #fbe8e1;
    color: #ae5d43;
}

.small-btn {
    padding: 7px 11px;
    font-size: 11px;
}

.return-btn, .edit-btn {
    background: #738b76;
}

.delete-btn {
    background: #b65e55;
}

.history {
    font-size: 13px;
    line-height: 2;
    border-bottom: 1px solid #eee;
    padding: 8px 0;
}

.empty {
    color: #998b80;
    font-size: 13px;
}

@media(max-width: 800px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
    }

    .sidebar h2 {
        margin-bottom: 15px;
    }

    .main {
        padding: 20px;
    }

    .cards, .form-grid {
        grid-template-columns: 1fr;
    }

    .section {
        overflow-x: auto;
    }

    table {
        min-width: 600px;
    }
}
</style>
</head>

<body>

<?php if ($page === 'login'): ?>

<div class="login-page">
    <div class="login-box">

        <div class="logo">Perpustakaan Kita</div>
        <div class="subtitle">Sistem Informasi Perpustakaan</div>

        <?php if (isset($_SESSION['pesan'])): ?>
            <div class="pesan"><?= e($_SESSION['pesan']) ?></div>
            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>

        <form method="POST">
            <label>Email atau Username</label>
            <input type="text" name="email" placeholder="Masukkan email" required>

            <label>Password</label>
            <input type="password" name="password" placeholder="Masukkan password" required>

            <button type="submit" name="login" class="login-btn">Login</button>
        </form>

        <p style="margin-top:18px; font-size:13px;">
            Belum punya akun?
            <a class="link" href="index.php?page=register">Registrasi di sini</a>
        </p>

        <div class="demo">
            <b>Akun Admin</b><br>
            Username: admin<br>
            Password: admin123
        </div>

    </div>
</div>

<?php elseif ($page === 'register'): ?>

<div class="login-page">
    <div class="login-box">

        <div class="logo">Registrasi Akun</div>
        <div class="subtitle">Buat akun untuk menggunakan perpustakaan.</div>

        <?php if (isset($_SESSION['pesan'])): ?>
            <div class="pesan"><?= e($_SESSION['pesan']) ?></div>
            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>

        <form method="POST">
            <label>Nama Lengkap</label>
            <input type="text" name="nama" placeholder="Masukkan nama" required>

            <label>Email</label>
            <input type="email" name="email" placeholder="Masukkan email" required>

            <label>Password</label>
            <input type="password" name="password" minlength="6"
                placeholder="Minimal 6 karakter" required>

            <button type="submit" name="register" class="login-btn">Daftar</button>
        </form>

        <p style="margin-top:18px; font-size:13px;">
            Sudah punya akun?
            <a class="link" href="index.php?page=login">Login di sini</a>
        </p>

    </div>
</div>

<?php else: ?>

<div class="layout">

    <aside class="sidebar">
        <h2>Perpustakaan.</h2>

        <p>MENU <?= strtoupper(e($_SESSION['login']['role'])) ?></p>

        <a href="index.php">Dashboard</a>
        <a href="#buku">Data Buku</a>
        <a href="#majalah">Data Majalah</a>

        <?php if (isAdmin()): ?>
            <a href="#riwayat">Riwayat Aktivitas</a>
            <a href="#pengujian">Pengujian PBO</a>
        <?php endif; ?>

        <a href="index.php?logout=1">Logout</a>
    </aside>

    <main class="main">

        <div class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Selamat datang, <?= e($_SESSION['login']['nama']) ?>!</p>
            </div>

            <a href="index.php?logout=1" class="btn logout">Logout</a>
        </div>

        <?php if (isset($_SESSION['pesan'])): ?>
            <div class="pesan"><?= e($_SESSION['pesan']) ?></div>
            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>

        <!-- KARTU INFORMASI -->

        <div class="cards">

            <div class="card">
                <p>Total Buku</p>
                <h2><?= count($buku) ?></h2>
            </div>

            <div class="card">
                <p>Buku Tersedia</p>
                <h2>
                    <?= count(array_filter($buku, fn($b) => !$b->getStatus())) ?>
                </h2>
            </div>

            <div class="card">
                <p>Buku Dipinjam</p>
                <h2>
                    <?= count(array_filter($buku, fn($b) => $b->getStatus())) ?>
                </h2>
            </div>

        </div>

        <!-- TAMBAH BUKU KHUSUS ADMIN -->

        <?php if (isAdmin()): ?>

        <div class="section">
            <h2>Tambah Buku</h2>

            <form method="POST">
                <div class="form-grid">
                    <div>
                        <label>Judul Buku</label>
                        <input type="text" name="judul" required>
                    </div>

                    <div>
                        <label>Penulis</label>
                        <input type="text" name="penulis" required>
                    </div>

                    <div>
                        <label>Tahun Terbit</label>
                        <input type="number" name="tahun" min="1" required>
                    </div>
                </div>

                <button type="submit" name="tambah_buku">Tambah Buku</button>
            </form>
        </div>

        <?php endif; ?>

        <!-- DATA BUKU -->

        <div class="section" id="buku">
            <h2>Daftar Buku</h2>

            <table>
                <tr>
                    <th>No</th>
                    <th>Judul Buku</th>
                    <th>Penulis</th>
                    <th>Tahun</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>

                <?php $no = 1; foreach ($buku as $id => $item): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= e($item->getJudul()) ?></td>
                    <td><?= e($item->getPenulis()) ?></td>
                    <td><?= e($item->getTahun()) ?></td>

                    <td>
                        <?php if ($item->getStatus()): ?>
                            <span class="status borrowed">Dipinjam</span>
                        <?php else: ?>
                            <span class="status available">Tersedia</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if (isAdmin()): ?>

                            <a class="btn small-btn edit-btn"
                               href="index.php?edit=<?= $id ?>#form-edit">
                                Edit
                            </a>

                            <a class="btn small-btn delete-btn"
                               href="index.php?hapus=<?= $id ?>"
                               onclick="return confirm('Yakin ingin menghapus buku ini?')">
                                Hapus
                            </a>

                        <?php elseif (isUser()): ?>

                            <form method="POST">
                                <input type="hidden" name="id" value="<?= $id ?>">

                                <?php if (!$item->getStatus()): ?>
                                    <button type="submit" name="aksi" value="pinjam"
                                        class="small-btn">
                                        Pinjam
                                    </button>

                                <?php elseif (
                                    isset($_SESSION['peminjaman'][$id]) &&
                                    $_SESSION['peminjaman'][$id]['email'] === $_SESSION['login']['email']
                                ): ?>
                                    <button type="submit" name="aksi" value="kembalikan"
                                        class="small-btn return-btn">
                                        Kembalikan
                                    </button>

                                <?php else: ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </form>

                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($buku)): ?>
                    <tr>
                        <td colspan="6">Belum ada data buku.</td>
                    </tr>
                <?php endif; ?>

            </table>
        </div>

        <!-- FORM EDIT -->

        <?php if (
            isAdmin() &&
            isset($_GET['edit']) &&
            isset($_SESSION['buku'][(int)$_GET['edit']])
        ): ?>

            <?php
            $idEdit = (int)$_GET['edit'];
            $dataEdit = $_SESSION['buku'][$idEdit];
            ?>

            <div class="section" id="form-edit">
                <h2>Edit Buku</h2>

                <form method="POST">
                    <input type="hidden" name="id" value="<?= $idEdit ?>">

                    <label>Judul Buku</label>
                    <input type="text" name="judul"
                        value="<?= e($dataEdit['judul']) ?>" required>

                    <label>Penulis</label>
                    <input type="text" name="penulis"
                        value="<?= e($dataEdit['penulis']) ?>" required>

                    <label>Tahun Terbit</label>
                    <input type="number" name="tahun"
                        value="<?= e($dataEdit['tahun']) ?>" min="1" required>

                    <button type="submit" name="edit_buku">Simpan Perubahan</button>
                    <a href="index.php" class="btn">Batal</a>
                </form>
            </div>

        <?php endif; ?>

        <!-- DATA MAJALAH -->

        <div class="section" id="majalah">
            <h2>Daftar Majalah</h2>

            <table>
                <tr>
                    <th>No</th>
                    <th>Judul Majalah</th>
                    <th>Penerbit</th>
                    <th>Tahun Terbit</th>
                </tr>

                <?php foreach ($majalah as $i => $item): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($item->getJudul()) ?></td>
                    <td><?= e($item->getPenerbit()) ?></td>
                    <td><?= e($item->getTahun()) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- RIWAYAT ADMIN DAN PENGUJIAN PBO -->

        <?php if (isAdmin()): ?>

        <div class="section" id="riwayat">
            <h2>Riwayat Aktivitas</h2>

            <?php if (!empty($_SESSION['riwayat'])): ?>

                <?php foreach (array_reverse($_SESSION['riwayat']) as $r): ?>
                    <div class="history">
                        <?= e($r['aktivitas']) ?>
                        <br>
                        <small><?= e($r['waktu']) ?></small>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <p class="empty">Belum ada aktivitas.</p>
            <?php endif; ?>

        </div>

        <!-- PENGUJIAN PBO BERDASARKAN DATA BUKU APLIKASI -->

        <div class="section" id="pengujian">
            <h2>Pengujian PBO Berdasarkan Data Buku</h2>

            <?php
            // Mengambil maksimal dua buku dari data aplikasi.
            $dataPengujian = array_slice($_SESSION['buku'], 0, 2, true);

            // Mengambil satu objek buku untuk pengujian.
            $bukuUji = reset($buku);

            // Menghitung objek buku yang dibuat dari daftar buku.
            $jumlahObjek = count($buku);
            ?>

            <table>
                <tr>
                    <th>Skenario</th>
                    <th>Tindakan</th>
                    <th>Hasil yang Diharapkan</th>
                    <th>Hasil Aktual</th>
                </tr>

                <tr>
                    <td>Validasi judul buku</td>
                    <td>
                        Menguji judul:
                        <?= $bukuUji ? e($bukuUji->getJudul()) : '-' ?>
                    </td>
                    <td>true jika judul tidak kosong</td>
                    <td>
                        <?= $bukuUji && Buku::judulValid($bukuUji->getJudul())
                            ? 'true' : 'false' ?>
                    </td>
                </tr>

                <tr>
                    <td>Validasi judul kosong</td>
                    <td>Menguji judul kosong menggunakan method judulValid().</td>
                    <td>false</td>
                    <td>
                        <?= Buku::judulValid(" ") ? 'true' : 'false' ?>
                    </td>
                </tr>

                <tr>
                    <td>Pengujian jumlah objek</td>
                    <td>Menghitung objek Buku dari daftar buku aplikasi.</td>
                    <td>Sesuai jumlah data buku.</td>
                    <td><?= $jumlahObjek ?> objek Buku</td>
                </tr>

                <tr>
                    <td>Static property</td>
                    <td>Membaca nilai Buku::$jumlahDibuat.</td>
                    <td>Menampilkan jumlah objek Buku yang dibuat.</td>
                    <td><?= Buku::$jumlahDibuat ?> objek</td>
                </tr>

                <tr>
                    <td>Pengujian status buku</td>
                    <td>Memeriksa status buku yang terdaftar di aplikasi.</td>
                    <td>Sesuai status peminjaman buku.</td>
                    <td>
                        <?php if (!empty($dataPengujian)): ?>
                            <?php foreach ($dataPengujian as $id => $data): ?>
                                <?= e($data['judul']) ?>:
                                <?= $data['status'] ? 'Dipinjam' : 'Tersedia' ?>
                                <br>
                            <?php endforeach; ?>
                        <?php else: ?>
                            Belum ada data buku.
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <td>Pengujian inheritance</td>
                    <td>Mengambil judul dan tahun melalui class Buku.</td>
                    <td>Data dapat diakses dari class induk.</td>
                    <td>
                        <?php if ($bukuUji): ?>
                            <?= e($bukuUji->getJudul()) ?> -
                            <?= e($bukuUji->getTahun()) ?>
                        <?php else: ?>
                            Belum ada data buku.
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>

        <?php endif; ?>

    </main>
</div>

<?php endif; ?>

</body>
</html>