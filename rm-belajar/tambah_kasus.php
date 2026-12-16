<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("
        INSERT INTO kasus_koding (judul_kasus, ringkasan_klinis, kode_icd10_benar, deskripsi_icd10, kode_icd9_benar, deskripsi_icd9, catatan_koder)
        VALUES (:judul, :ringkasan, :icd10, :desk10, :icd9, :desk9, :catatan)
    ");
    $stmt->execute([
        ':judul' => trim($_POST['judul_kasus']),
        ':ringkasan' => trim($_POST['ringkasan_klinis']),
        ':icd10' => strtoupper(trim($_POST['kode_icd10_benar'])),
        ':desk10' => trim($_POST['deskripsi_icd10']),
        ':icd9' => strtoupper(trim($_POST['kode_icd9_benar'])),
        ':desk9' => trim($_POST['deskripsi_icd9']),
        ':catatan' => trim($_POST['catatan_koder'])
    ]);
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Kasus Klinis</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 p-6">
    <div class="max-w-xl mx-auto bg-white p-6 rounded-xl border shadow-sm space-y-4">
        <div class="flex justify-between items-center">
            <h1 class="font-bold text-lg text-teal-800">Tambah Skenario Kasus Klinis</h1>
            <a href="index.php" class="text-sm text-slate-500 hover:underline">&larr; Kembali</a>
        </div>
        <form method="POST" class="space-y-3 text-sm">
            <input type="text" name="judul_kasus" placeholder="Judul Kasus (Misal: Kasus 03 - Hipertensi Esensial)" required class="w-full border rounded-lg p-2.5">
            <textarea name="ringkasan_klinis" rows="3" placeholder="Ringkasan Klinis / Resume Medis..." required class="w-full border rounded-lg p-2.5"></textarea>
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="kode_icd10_benar" placeholder="Kode ICD-10 (I10)" required class="border rounded-lg p-2.5 uppercase">
                <input type="text" name="deskripsi_icd10" placeholder="Deskripsi ICD-10" required class="border rounded-lg p-2.5">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="kode_icd9_benar" placeholder="Kode ICD-9-CM (89.05)" required class="border rounded-lg p-2.5 uppercase">
                <input type="text" name="deskripsi_icd9" placeholder="Deskripsi ICD-9-CM" required class="border rounded-lg p-2.5">
            </div>
            <textarea name="catatan_koder" rows="2" placeholder="Catatan Pembahasan Koder (Opsional)" class="w-full border rounded-lg p-2.5"></textarea>
            <button type="submit" class="w-full bg-teal-700 text-white py-2.5 rounded-lg font-semibold hover:bg-teal-800">Simpan Kasus Baru</button>
        </form>
    </div>
</body>
</html>