<?php
require_once 'config.php';

$feedback = null;
$stmtKasus = $pdo->query("SELECT * FROM kasus_koding ORDER BY id ASC");
$daftarKasus = $stmtKasus->fetchAll();

$selectedId = isset($_REQUEST['kasus_id']) ? (int)$_REQUEST['kasus_id'] : ($daftarKasus[0]['id'] ?? 1);
$kasusAktif = null;
foreach ($daftarKasus as $k) {
    if ((int)$k['id'] === $selectedId) {
        $kasusAktif = $k;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_koding'])) {
    $nama = trim($_POST['nama_mahasiswa'] ?? '');
    $inputIcd10 = strtoupper(trim($_POST['input_icd10'] ?? ''));
    $inputIcd9 = strtoupper(trim($_POST['input_icd9'] ?? ''));

    if ($nama === '' || $inputIcd10 === '' || $inputIcd9 === '') {
        $feedback = ['type' => 'error', 'message' => 'Lengkapi nama, kode ICD-10, dan ICD-9-CM.'];
    } elseif ($kasusAktif) {
        $benar10 = ($inputIcd10 === strtoupper($kasusAktif['kode_icd10_benar']));
        $benar9 = ($inputIcd9 === strtoupper($kasusAktif['kode_icd9_benar']));
        $status = ($benar10 && $benar9) ? 'Benar' : 'Perlu Revisi';

        $insert = $pdo->prepare("
            INSERT INTO riwayat_latihan (kasus_id, nama_mahasiswa, input_icd10, input_icd9, status_hasil)
            VALUES (:kasus_id, :nama, :icd10, :icd9, :status)
        ");
        $insert->execute([
            ':kasus_id' => $kasusAktif['id'],
            ':nama' => $nama,
            ':icd10' => $inputIcd10,
            ':icd9' => $inputIcd9,
            ':status' => $status
        ]);

        $feedback = [
            'type' => $status === 'Benar' ? 'success' : 'warning',
            'status' => $status,
            'benar10' => $benar10,
            'benar9' => $benar9,
            'kunci10' => $kasusAktif['kode_icd10_benar'] . ' - ' . $kasusAktif['deskripsi_icd10'],
            'kunci9' => $kasusAktif['kode_icd9_benar'] . ' - ' . $kasusAktif['deskripsi_icd9'],
            'catatan' => $kasusAktif['catatan_koder']
        ];
    }
}

$riwayat = $pdo->query("
    SELECT r.*, k.judul_kasus FROM riwayat_latihan r
    JOIN kasus_koding k ON r.kasus_id = k.id
    ORDER BY r.id DESC LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lab Koding Rekam Medis</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800">
    <header class="bg-teal-800 text-white p-4 shadow">
        <div class="max-w-5xl mx-auto flex justify-between items-center">
            <h1 class="font-bold text-lg">Lab Pembelajaran Rekam Medis</h1>
            <a href="tambah_kasus.php" class="bg-white text-teal-900 px-3 py-1.5 rounded-lg text-sm font-semibold">+ Tambah Kasus</a>
        </div>
    </header>

    <main class="max-w-5xl mx-auto p-4 space-y-6">
        <div class="flex flex-wrap gap-2">
            <?php foreach ($daftarKasus as $k): ?>
                <a href="?kasus_id=<?= $k['id'] ?>" class="px-3 py-2 rounded-lg text-sm border <?= $k['id'] == $kasusAktif['id'] ? 'bg-teal-700 text-white' : 'bg-white' ?>">
                    <?= htmlspecialchars($k['judul_kasus']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($feedback): ?>
            <div class="p-4 rounded-xl border <?= $feedback['type'] === 'success' ? 'bg-emerald-50 border-emerald-300' : 'bg-amber-50 border-amber-300' ?>">
                <p class="font-bold">Status: <?= htmlspecialchars($feedback['status'] ?? $feedback['message']) ?></p>
                <?php if (isset($feedback['kunci10'])): ?>
                    <p class="text-sm">Kunci ICD-10: <strong><?= htmlspecialchars($feedback['kunci10']) ?></strong></p>
                    <p class="text-sm">Kunci ICD-9-CM: <strong><?= htmlspecialchars($feedback['kunci9']) ?></strong></p>
                    <p class="text-xs mt-1 text-slate-600">Catatan: <?= htmlspecialchars($feedback['catatan']) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="grid md:grid-cols-2 gap-6">
            <div class="bg-white p-5 rounded-xl border shadow-sm">
                <h2 class="font-bold text-teal-800 mb-2"><?= htmlspecialchars($kasusAktif['judul_kasus']) ?></h2>
                <p class="text-sm leading-relaxed text-slate-600"><?= htmlspecialchars($kasusAktif['ringkasan_klinis']) ?></p>
            </div>

            <form method="POST" class="bg-white p-5 rounded-xl border shadow-sm space-y-3">
                <input type="hidden" name="kasus_id" value="<?= $kasusAktif['id'] ?>">
                <input type="text" name="nama_mahasiswa" placeholder="Nama / NIM Mahasiswa" required class="w-full border rounded-lg p-2 text-sm">
                <input type="text" name="input_icd10" placeholder="Kode ICD-10 (Contoh: K35.8)" required class="w-full border rounded-lg p-2 text-sm uppercase">
                <input type="text" name="input_icd9" placeholder="Kode ICD-9-CM (Contoh: 47.09)" required class="w-full border rounded-lg p-2 text-sm uppercase">
                <button type="submit" name="submit_koding" class="w-full bg-teal-700 text-white py-2 rounded-lg font-semibold text-sm hover:bg-teal-800">Periksa Jawaban</button>
            </form>
        </div>

        <div class="bg-white p-5 rounded-xl border shadow-sm overflow-x-auto">
            <h3 class="font-bold text-sm mb-3">Riwayat Latihan Terbaru</h3>
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-100 text-xs uppercase">
                    <tr><th class="p-2">Mahasiswa</th><th class="p-2">Kasus</th><th class="p-2">ICD-10</th><th class="p-2">ICD-9</th><th class="p-2">Hasil</th></tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td class="p-2"><?= htmlspecialchars($r['nama_mahasiswa']) ?></td>
                            <td class="p-2"><?= htmlspecialchars($r['judul_kasus']) ?></td>
                            <td class="p-2 font-mono"><?= htmlspecialchars($r['input_icd10']) ?></td>
                            <td class="p-2 font-mono"><?= htmlspecialchars($r['input_icd9']) ?></td>
                            <td class="p-2 font-semibold <?= $r['status_hasil'] === 'Benar' ? 'text-emerald-600' : 'text-amber-600' ?>"><?= $r['status_hasil'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>