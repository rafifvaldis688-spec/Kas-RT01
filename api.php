<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require __DIR__ . '/config.php';
session_start();

// Sesuaikan jika kredensial MySQL lokal Anda berbeda.
$dbHost = 'localhost';
$dbName = 'laporan_kas_rt';
$dbUser = 'root';
$dbPass = '';

function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readInput(): array
{
    $input = json_decode(file_get_contents('php://input'), true);
    return is_array($input) ? $input : [];
}

function validateTransaction(array $data): array
{
    $date = $data['date'] ?? '';
    $type = $data['type'] ?? '';
    $amount = filter_var($data['amount'] ?? null, FILTER_VALIDATE_INT);
    $description = trim((string)($data['description'] ?? ''));
    $dateObject = DateTime::createFromFormat('!Y-m-d', (string)$date);

    if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
        respond(422, ['error' => 'Tanggal tidak valid.']);
    }
    if (!in_array($type, ['income', 'expense'], true)) {
        respond(422, ['error' => 'Jenis transaksi tidak valid.']);
    }
    if ($amount === false || $amount < 1) {
        respond(422, ['error' => 'Jumlah harus berupa bilangan bulat positif.']);
    }
    if ($description === '' || mb_strlen($description) > 180) {
        respond(422, ['error' => 'Keterangan wajib diisi dan maksimal 180 karakter.']);
    }

    return ['date' => $date, 'type' => $type, 'amount' => $amount, 'description' => $description];
}

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (Throwable $error) {
    respond(500, ['error' => 'Tidak dapat terhubung ke database. Pastikan MySQL aktif dan db.sql sudah diimpor.']);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';
if ($method === 'POST' && $action === 'login') {
    if (ADMIN_PASSWORD === '') respond(503, ['error' => 'Kata sandi admin belum dikonfigurasi.']);
    $password = (string)(readInput()['password'] ?? '');
    if (!hash_equals(ADMIN_PASSWORD, $password)) respond(401, ['error' => 'Kata sandi admin salah.']);
    session_regenerate_id(true);
    $_SESSION['is_admin'] = true;
    respond(200, ['success' => true]);
}

try {
    if ($method === 'GET') {
        $rows = $pdo->query('SELECT id, tanggal AS date, jenis AS type, jumlah AS amount, keterangan AS description FROM transaksi ORDER BY tanggal DESC, id DESC')->fetchAll();
        foreach ($rows as &$row) {
            $row['id'] = (string)$row['id'];
            $row['amount'] = (int)$row['amount'];
        }
        respond(200, ['transactions' => $rows]);
    }

    if ($method === 'POST' || $method === 'PUT') {
        if (empty($_SESSION['is_admin'])) respond(401, ['error' => 'Masuk sebagai admin untuk mengubah transaksi.']);
        $record = validateTransaction(readInput());
        if ($method === 'POST') {
            $statement = $pdo->prepare('INSERT INTO transaksi (tanggal, jenis, jumlah, keterangan) VALUES (:date, :type, :amount, :description)');
            $statement->execute($record);
            $record['id'] = (string)$pdo->lastInsertId();
            respond(201, ['transaction' => $record]);
        }

        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) respond(400, ['error' => 'ID transaksi tidak valid.']);
        $statement = $pdo->prepare('UPDATE transaksi SET tanggal=:date, jenis=:type, jumlah=:amount, keterangan=:description WHERE id=:id');
        $statement->execute($record + ['id' => $id]);
        if (!$statement->rowCount()) {
            $check = $pdo->prepare('SELECT 1 FROM transaksi WHERE id=?');
            $check->execute([$id]);
            if (!$check->fetchColumn()) respond(404, ['error' => 'Transaksi tidak ditemukan.']);
        }
        respond(200, ['transaction' => $record + ['id' => (string)$id]]);
    }

    if ($method === 'DELETE') {
        if (empty($_SESSION['is_admin'])) respond(401, ['error' => 'Masuk sebagai admin untuk mengubah transaksi.']);
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) respond(400, ['error' => 'ID transaksi tidak valid.']);
        $statement = $pdo->prepare('DELETE FROM transaksi WHERE id=?');
        $statement->execute([$id]);
        if (!$statement->rowCount()) respond(404, ['error' => 'Transaksi tidak ditemukan.']);
        respond(200, ['success' => true]);
    }

    header('Allow: GET, POST, PUT, DELETE');
    respond(405, ['error' => 'Metode request tidak didukung.']);
} catch (Throwable $error) {
    respond(500, ['error' => 'Terjadi kesalahan saat mengakses transaksi.']);
}
