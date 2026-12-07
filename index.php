<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db   = "makmal_permohonan";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Sambungan pangkalan data gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$view = $_GET['view'] ?? 'form';

// Mesej selepas submit
$mesej = $_SESSION['mesej'] ?? '';
unset($_SESSION['mesej']);

// Data Session
$dataSession = $_SESSION['permohonan'] ?? null;

// Data Cookies
$dataCookies = null;
if (isset($_COOKIE['permohonan_cookie'])) {
    $decoded = json_decode($_COOKIE['permohonan_cookie'], true);
    if (is_array($decoded) && !empty($decoded)) {
        $dataCookies = $decoded;
    }
}

// Nilai yang akan dimasukkan ke dalam input form
$formData = [];
$infoPemberitahuan = '';
$jenisAlert = 'alert-info';

if ($view === 'session') {
    if ($dataSession) {
        $formData = $dataSession;
        $infoPemberitahuan = "Paparan borang daripada data Session (data hilang selepas tutup browser).";
        $jenisAlert = 'alert-info';
    } else {
        $infoPemberitahuan = "Tiada data Session. Sila hantar permohonan dahulu.";
        $jenisAlert = 'alert-warning';
    }
} elseif ($view === 'cookies') {
    if ($dataCookies) {
        $formData = $dataCookies;
        $infoPemberitahuan = "Paparan borang daripada data Cookies (data hilang selepas tamat tempoh 1 minit).";
        $jenisAlert = 'alert-success';
    } else {
        $infoPemberitahuan = "Tiada data Cookies. Sila hantar permohonan dahulu atau tunggu selepas tamat tempoh.";
        $jenisAlert = 'alert-warning';
    }
} else {
    $formData = $_SESSION['old'] ?? [];
    unset($_SESSION['old']);
}

// Data MySQL
$result = $conn->query("SELECT * FROM permohonan ORDER BY id DESC");

$senaraiMakmal = [
    "Makmal Komputer 1",
    "Makmal Komputer 2",
    "Makmal Rangkaian",
    "Makmal Multimedia",
    "Makmal Elektronik",
];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Borang Permohonan Penggunaan Makmal</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container my-4">

    <!-- Navigation Buttons -->
    <div class="d-flex justify-content-end gap-1 mb-3">
        <a href="index.php?view=session" class="btn btn-primary">
            Session
        </a>

        <a href="index.php?view=cookies" class="btn btn-warning text-dark">
            Cookies
        </a>

        <a href="index.php?view=mysql" class="btn btn-success">
            MySQL
        </a>
    </div>

    <!-- Tajuk -->
    <div class="card shadow-sm">

        <div class="card-header bg-primary text-white text-center p-4">
            <h2 class="h3 mb-1">BORANG PERMOHONAN PENGGUNAAN MAKMAL</h2>
            <p class="mb-0">
                Sistem Pengurusan Tempahan &amp; Penggunaan Makmal
            </p>
        </div>

        <div class="card-body p-4">

            <?php if ($mesej != '') { ?>
                <div class="alert alert-info" role="alert">
                    <?= e($mesej) ?>
                </div>
            <?php } ?>

            <!-- BORANG (UNTUK FORM, SESSION & COOKIES) -->
            <?php if ($view == 'form' || $view == 'session' || $view == 'cookies') { ?>

                <?php if ($infoPemberitahuan != '') { ?>
                    <div class="alert <?= e($jenisAlert) ?>" role="alert">
                        <?= e($infoPemberitahuan) ?>
                    </div>
                <?php } ?>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0">Maklumat Pemohon &amp; Penggunaan Makmal</h5>
                    <?php if ($view == 'session' || $view == 'cookies') { ?>
                        <a href="index.php" class="btn btn-outline-primary btn-sm">
                            Borang Kosong
                        </a>
                    <?php } ?>
                </div>

                <p class="small text-secondary mb-3">
                    <span class="text-danger">*</span> Wajib diisi.
                </p>

                <form action="process.php" method="POST"
                      onsubmit="return validateForm()" novalidate>

                    <div class="mb-3">
                        <label for="nama" class="form-label fw-bold">
                            Nama Penuh <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="nama" id="nama"
                               class="form-control"
                               placeholder="Masukkan nama penuh"
                               value="<?= e($formData['nama'] ?? '') ?>">
                        <div class="invalid-feedback" id="error_nama"></div>
                    </div>

                    <div class="mb-3">
                        <label for="no_matrik" class="form-label fw-bold">
                            No. Matrik / No. Pendaftaran <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="no_matrik" id="no_matrik"
                               class="form-control"
                               placeholder="Masukkan no. matrik atau pendaftaran"
                               value="<?= e($formData['no_matrik'] ?? '') ?>">
                        <div class="invalid-feedback" id="error_no_matrik"></div>
                    </div>

                    <div class="mb-3">
                        <label for="program" class="form-label fw-bold">
                            Program / Jabatan <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="program" id="program"
                               class="form-control"
                               placeholder="Masukkan program atau jabatan"
                               value="<?= e($formData['program'] ?? '') ?>">
                        <div class="invalid-feedback" id="error_program"></div>
                    </div>

                    <div class="mb-3">
                        <label for="semester" class="form-label fw-bold">
                            Semester <span class="text-danger">*</span>
                        </label>
                        <select name="semester" id="semester" class="form-select">
                            <option value="">-- Pilih Semester --</option>
                            <?php for ($i = 1; $i <= 6; $i++) { ?>
                                <option value="<?= $i ?>" <?= ((string)($formData['semester'] ?? '') === (string)$i) ? 'selected' : '' ?>>
                                    Semester <?= $i ?>
                                </option>
                            <?php } ?>
                        </select>
                        <div class="invalid-feedback" id="error_semester"></div>
                    </div>

                    <div class="mb-3">
                        <label for="telefon" class="form-label fw-bold">
                            No. Telefon <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="telefon" id="telefon"
                               class="form-control"
                               placeholder="Contoh: 0123456789"
                               value="<?= e($formData['telefon'] ?? '') ?>">
                        <div class="invalid-feedback" id="error_telefon"></div>
                    </div>

                    <div class="mb-3">
                        <label for="makmal" class="form-label fw-bold">
                            Nama / Kod Makmal <span class="text-danger">*</span>
                        </label>
                        <select name="makmal" id="makmal" class="form-select">
                            <option value="">-- Pilih Makmal --</option>
                            <?php foreach ($senaraiMakmal as $m) { ?>
                                <option value="<?= e($m) ?>" <?= (($formData['makmal'] ?? '') === $m) ? 'selected' : '' ?>>
                                    <?= e($m) ?>
                                </option>
                            <?php } ?>
                        </select>
                        <div class="invalid-feedback" id="error_makmal"></div>
                    </div>

                    <div class="mb-3">
                        <label for="tarikh_guna" class="form-label fw-bold">
                            Tarikh Penggunaan <span class="text-danger">*</span>
                        </label>
                        <input type="date" name="tarikh_guna" id="tarikh_guna"
                               class="form-control"
                               value="<?= e($formData['tarikh_guna'] ?? '') ?>">
                        <div class="invalid-feedback" id="error_tarikh_guna"></div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="masa_mula" class="form-label fw-bold">
                                Masa Mula <span class="text-danger">*</span>
                            </label>
                            <input type="time" name="masa_mula" id="masa_mula"
                                   class="form-control"
                                   value="<?= e($formData['masa_mula'] ?? '') ?>">
                            <div class="invalid-feedback" id="error_masa_mula"></div>
                        </div>

                        <div class="col-md-6">
                            <label for="masa_tamat" class="form-label fw-bold">
                                Masa Tamat <span class="text-danger">*</span>
                            </label>
                            <input type="time" name="masa_tamat" id="masa_tamat"
                                   class="form-control"
                                   value="<?= e($formData['masa_tamat'] ?? '') ?>">
                            <div class="invalid-feedback" id="error_masa_tamat"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="tujuan" class="form-label fw-bold">
                            Tujuan Penggunaan Makmal <span class="text-danger">*</span>
                        </label>
                        <textarea name="tujuan" id="tujuan"
                                  class="form-control" rows="4"
                                  placeholder="Nyatakan tujuan penggunaan makmal"><?= e($formData['tujuan'] ?? '') ?></textarea>
                        <div class="invalid-feedback" id="error_tujuan"></div>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            Hantar Permohonan
                        </button>

                        <button type="reset" class="btn btn-secondary">
                            Reset Borang
                        </button>
                    </div>

                </form>

            <?php } ?>

            <!-- PAPARAN MYSQL -->
            <?php if ($view == 'mysql') { ?>

                <h4 class="text-primary mb-3">
                    Rekod Permohonan Penggunaan Makmal (MySQL)
                </h4>

                <div class="alert alert-info" role="alert">
                    Semua rekod permohonan yang disimpan secara kekal dalam database.
                </div>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped align-middle">

                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>No. Matrik</th>
                                <th>Program</th>
                                <th>Semester</th>
                                <th>Telefon</th>
                                <th>Makmal</th>
                                <th>Tarikh Guna</th>
                                <th>Masa Mula</th>
                                <th>Masa Tamat</th>
                                <th>Tujuan</th>
                                <th>Tarikh Mohon</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($result && $result->num_rows > 0) { ?>

                                <?php while ($row = $result->fetch_assoc()) { ?>
                                    <?php $tarikhMohon = $row['tarikh_permohonan'] ?? $row['created_at'] ?? ''; ?>
                                    <tr>
                                        <td><?= e($row['id']) ?></td>
                                        <td><?= e($row['nama']) ?></td>
                                        <td><?= e($row['no_matrik']) ?></td>
                                        <td><?= e($row['program']) ?></td>
                                        <td><?= e($row['semester']) ?></td>
                                        <td><?= e($row['telefon']) ?></td>
                                        <td><?= e($row['makmal']) ?></td>
                                        <td><?= e($row['tarikh_guna']) ?></td>
                                        <td><?= e($row['masa_mula']) ?></td>
                                        <td><?= e($row['masa_tamat']) ?></td>
                                        <td><?= e($row['tujuan']) ?></td>
                                        <td><?= e($tarikhMohon) ?></td>
                                    </tr>
                                <?php } ?>

                            <?php } else { ?>

                                <tr>
                                    <td colspan="12" class="text-center">
                                        Tiada rekod permohonan.
                                    </td>
                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

                <a href="index.php" class="btn btn-primary">
                    Kembali ke Borang
                </a>

            <?php } ?>

        </div>

        <div class="card-footer text-center text-secondary">
            Sistem Permohonan Penggunaan Makmal
        </div>

    </div>

</div>

<!-- JavaScript Validation -->
<script>
function validateForm() {
    let valid = true;

    let fields = [
        "nama",
        "no_matrik",
        "program",
        "semester",
        "telefon",
        "makmal",
        "tarikh_guna",
        "masa_mula",
        "masa_tamat",
        "tujuan"
    ];

    fields.forEach(function(field) {
        let input = document.getElementById(field);
        let error = document.getElementById("error_" + field);

        error.innerHTML = "";
        input.classList.remove("is-invalid");

        if (input.value.trim() === "") {
            input.classList.add("is-invalid");
            error.innerHTML = "Ruangan ini wajib diisi!";
            valid = false;
        }
    });

    let masaMula = document.getElementById("masa_mula");
    let masaTamat = document.getElementById("masa_tamat");
    let errorTamat = document.getElementById("error_masa_tamat");

    if (
        masaMula.value !== "" &&
        masaTamat.value !== "" &&
        masaTamat.value <= masaMula.value
    ) {
        masaTamat.classList.add("is-invalid");
        errorTamat.innerHTML = "Masa Tamat mestilah selepas Masa Mula.";
        valid = false;
    }

    return valid;
}

document.querySelectorAll('form').forEach(function(form) {
    form.addEventListener('reset', function() {
        setTimeout(function() {
            document.querySelectorAll('.is-invalid').forEach(function(input) {
                input.classList.remove('is-invalid');
            });

            document.querySelectorAll('.invalid-feedback').forEach(function(error) {
                error.innerHTML = "";
            });
        }, 0);
    });
});
</script>

</body>
</html>
<?php
$conn->close();
?>