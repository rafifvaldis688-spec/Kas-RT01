<?php
declare(strict_types=1);
header('Cache-Control: no-store');

$dbHost = 'localhost';
$dbName = 'laporan_kas_rt';
$dbUser = 'root';
$dbPass = '';
$error = '';
$transactions = [];
$income = 0;
$expense = 0;

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $transactions = $pdo->query('SELECT tanggal, jenis, jumlah, keterangan FROM transaksi ORDER BY tanggal DESC, id DESC')->fetchAll();
    foreach ($transactions as $transaction) {
        if ($transaction['jenis'] === 'income') $income += (int)$transaction['jumlah'];
        else $expense += (int)$transaction['jumlah'];
    }
} catch (Throwable $exception) {
    $error = 'Laporan belum dapat dimuat. Pastikan database tersedia.';
}

function rupiah(int $amount): string
{
    return 'Rp' . number_format($amount, 0, ',', '.');
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#176b57">
<title>LAPORAN KAS RT 01 — Tautan Warga</title>
<style>
:root{--green:#d9232b;--ink:#eadcc2;--muted:#a69a88;--line:#39332c;--bg:#0b0b0c;--red:#f04448;--surface:#171615;--tablehead:#211f1c}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:14px system-ui,-apple-system,"Segoe UI",sans-serif}.app{max-width:1100px;margin:0 auto;padding:30px 20px 45px}.header{display:flex;align-items:center;gap:15px;margin-bottom:22px}.header-logo{width:72px;height:72px;object-fit:cover;border-radius:50%;background:#111}.header h1{margin:0 0 5px;font-size:25px}.header p{margin:0;color:var(--muted)}.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px}.card,.panel{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:0 8px 25px #1b3d300d}.card{padding:18px}.label{color:var(--muted);font-weight:600}.value{font-size:23px;font-weight:750;margin-top:10px}.panel{overflow:hidden}.panel h2{font-size:17px;margin:0;padding:19px 20px}.scroll{overflow-x:auto}table{border-collapse:collapse;width:100%;min-width:600px}th,td{text-align:left;padding:13px 18px;border-top:1px solid var(--line)}th{background:var(--tablehead);color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.5px}td:last-child{font-weight:700;white-space:nowrap}.in{color:#ead6b2}.out{color:var(--red)}.empty,.error{padding:30px 20px;color:var(--muted);text-align:center}.footer{text-align:center;color:#839088;font-size:12px;margin-top:17px}@media(max-width:650px){.app{padding:20px 13px}.header-logo{width:60px;height:60px}.cards{grid-template-columns:1fr;gap:9px}.card{padding:14px}.value{margin-top:5px;font-size:21px}}
</style>
</head>
<body>
<main class="app">
  <header class="header"><img class="header-logo" src="logo-rt01.png" alt="Logo LAPORAN KAS RT 01"><div><h1>LAPORAN KAS RT 01</h1><p>Catetan duit warga sing apa anane</p></div></header>
  <?php if ($error): ?>
    <section class="panel error"><?= h($error) ?></section>
  <?php else: ?>
    <section class="cards" aria-label="Ringkasan kas">
      <article class="card"><div class="label">Total Pemasukan</div><div class="value"><?= rupiah($income) ?></div></article>
      <article class="card"><div class="label">Total Pengeluaran</div><div class="value"><?= rupiah($expense) ?></div></article>
      <article class="card"><div class="label">Saldo Kas Saat Ini</div><div class="value"><?= rupiah($income - $expense) ?></div></article>
    </section>
    <section class="panel">
      <h2>Riwayat Transaksi</h2>
      <?php if (!$transactions): ?>
        <div class="empty">Belum ada transaksi.</div>
      <?php else: ?>
        <div class="scroll"><table>
          <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Jumlah</th></tr></thead>
          <tbody><?php foreach ($transactions as $transaction): $isIncome = $transaction['jenis'] === 'income'; ?>
            <tr>
              <td><?= h(date('d M Y', strtotime($transaction['tanggal']))) ?></td>
              <td class="<?= $isIncome ? 'in' : 'out' ?>"><?= $isIncome ? 'Pemasukan' : 'Pengeluaran' ?></td>
              <td><?= h($transaction['keterangan']) ?></td>
              <td class="<?= $isIncome ? 'in' : 'out' ?>"><?= $isIncome ? '+' : '−' ?> <?= rupiah((int)$transaction['jumlah']) ?></td>
            </tr>
          <?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
  <footer class="footer">Laporan kas RT · Tampilan baca saja</footer>
</main>
</body>
</html>
