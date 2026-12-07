<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Tetapan lalai XAMPP (localhost, root, tanpa kata laluan)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "makmal_permohonan";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Sambungan pangkalan data gagal: " . $conn->connect_error);
}

// Pastikan aksara Unicode / Bahasa Melayu disimpan dengan betul
$conn->set_charset("utf8mb4");

// Ambil dan bersihkan input daripada borang
$nama        = trim($_POST['nama'] ?? '');
$no_matrik   = trim($_POST['no_matrik'] ?? '');
$program     = trim($_POST['program'] ?? '');
$semester    = trim($_POST['semester'] ?? '');
$telefon     = trim($_POST['telefon'] ?? '');
$makmal      = trim($_POST['makmal'] ?? '');
$tarikh_guna = trim($_POST['tarikh_guna'] ?? '');
$masa_mula   = trim($_POST['masa_mula'] ?? '');
$masa_tamat  = trim($_POST['masa_tamat'] ?? '');
$tujuan      = trim($_POST['tujuan'] ?? '');

$errors = [];

if ($nama === '')        $errors[] = "Nama Penuh wajib diisi.";
if ($no_matrik === '')   $errors[] = "No. Matrik / No. Pendaftaran wajib diisi.";
if ($program === '')     $errors[] = "Program / Jabatan wajib diisi.";
if ($semester === '')    $errors[] = "Semester wajib dipilih.";
if ($telefon === '')     $errors[] = "No. Telefon wajib diisi.";
if ($makmal === '')      $errors[] = "Nama / Kod Makmal wajib dipilih.";
if ($tarikh_guna === '') $errors[] = "Tarikh Penggunaan wajib diisi.";
if ($masa_mula === '')   $errors[] = "Masa Mula wajib diisi.";
if ($masa_tamat === '')  $errors[] = "Masa Tamat wajib diisi.";
if ($tujuan === '')      $errors[] = "Tujuan Penggunaan Makmal wajib diisi.";

if ($masa_mula !== '' && $masa_tamat !== '' && $masa_tamat <= $masa_mula) {
    $errors[] = "Masa Tamat mestilah selepas Masa Mula.";
}

$semesterInt = (int)$semester;

$rekodPermohonan = [
    'nama'        => $nama,
    'no_matrik'   => $no_matrik,
    'program'     => $program,
    'semester'    => $semesterInt,
    'telefon'     => $telefon,
    'makmal'      => $makmal,
    'tarikh_guna' => $tarikh_guna,
    'masa_mula'   => $masa_mula,
    'masa_tamat'  => $masa_tamat,
    'tujuan'      => $tujuan,
];

if (!empty($errors)) {
    $_SESSION['old'] = $rekodPermohonan;
    $_SESSION['mesej'] = implode(" ", $errors);
    header('Location: index.php');
    exit;
}

// 1. Session (data hilang selepas tutup browser)
$_SESSION['permohonan'] = $rekodPermohonan;

// 2. Cookies (tamat tempoh selepas 1 minit / 60 saat)
setcookie(
    'permohonan_cookie',
    json_encode($rekodPermohonan, JSON_UNESCAPED_UNICODE),
    [
        'expires'  => time() + 60,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]
);

// 3. MySQL (data kekal)
$stmt = $conn->prepare(
    "INSERT INTO permohonan
     (nama, no_matrik, program, semester, telefon, makmal, tarikh_guna, masa_mula, masa_tamat, tujuan)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    die("Ralat menyediakan pernyataan SQL: " . $conn->error);
}

$stmt->bind_param(
    "sssissssss",
    $nama,
    $no_matrik,
    $program,
    $semesterInt,
    $telefon,
    $makmal,
    $tarikh_guna,
    $masa_mula,
    $masa_tamat,
    $tujuan
);

if ($stmt->execute()) {
    $_SESSION['old'] = $rekodPermohonan;
    $_SESSION['mesej'] = "Permohonan berjaya dihantar dan disimpan ke Session, Cookies (1 minit) & MySQL.";
} else {
    $_SESSION['old'] = $rekodPermohonan;
    $_SESSION['mesej'] = "Ralat menyimpan ke MySQL: " . $stmt->error;
}

$stmt->close();
$conn->close();

header('Location: index.php');
exit;