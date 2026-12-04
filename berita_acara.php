<?php
require 'config.php';
require_once 'includes/auth.php';

$metaRows = $pdo->query("SELECT * FROM checklist_meta")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalItems = (int) $pdo->query("SELECT COUNT(*) FROM checklist_items")->fetchColumn();
$approvedItems = (int) $pdo->query("SELECT COUNT(*) FROM checklist_items WHERE status = 'Approved'")->fetchColumn();

if ($totalItems === 0 || $approvedItems !== $totalItems) {
    header('Location: index.php');
    exit;
}

$managerName = 'Fendy Tenda';
$signatureDirectory = __DIR__ . '/tanda-tangan';
$signatureFiles = [];
foreach (glob($signatureDirectory . '/*.{png,jpg,jpeg}', GLOB_BRACE) ?: [] as $signaturePath) {
  $signatureFiles[pathinfo($signaturePath, PATHINFO_FILENAME)] = basename($signaturePath);
}
$signatureNames = array_keys($signatureFiles);
$kesiapanOptions = [
  'SIAP DINORMALKAN',
  'SIAP DINORMALKAN DENGAN CATATAN',
  'TIDAK SIAP DINORMALKAN',
];

function baText($value) {
    return htmlspecialchars(trim((string) $value), ENT_QUOTES, 'UTF-8');
}

// --- Helper: Indonesian day name, month name, and number-to-words (terbilang) ---
// Mirrors how the BA.docx template writes out its date line, e.g.
// "Pada hari Jum'at tanggal Tiga Puluh Satu bulan Juli tahun Dua Ribu Dua Puluh Enam (31/07/2026)"
function indoDayName($timestamp) {
    $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => "Jum'at", 6 => 'Sabtu', 7 => 'Minggu'];
    return $days[(int) date('N', $timestamp)];
}

function indoMonthName($month) {
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    return $months[(int) $month];
}

function terbilang($number) {
    $number = (int) $number;
    if ($number < 0) return 'Minus ' . terbilang(-$number);
    $angka = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh',
        'Sebelas'];
    if ($number < 12) return $angka[$number];
    if ($number < 20) return terbilang($number - 10) . ' Belas';
    if ($number < 100) {
        $sisa = $number % 10;
        return trim(terbilang((int) ($number / 10)) . ' Puluh ' . ($sisa > 0 ? terbilang($sisa) : ''));
    }
    if ($number < 200) return trim('Seratus ' . terbilang($number - 100));
    if ($number < 1000) {
        $sisa = $number % 100;
        return trim(terbilang((int) ($number / 100)) . ' Ratus ' . ($sisa > 0 ? terbilang($sisa) : ''));
    }
    if ($number < 2000) return trim('Seribu ' . terbilang($number - 1000));
    if ($number < 1000000) {
        $sisa = $number % 1000;
        return trim(terbilang((int) ($number / 1000)) . ' Ribu ' . ($sisa > 0 ? terbilang($sisa) : ''));
    }
    $sisa = $number % 1000000;
    return trim(terbilang((int) ($number / 1000000)) . ' Juta ' . ($sisa > 0 ? terbilang($sisa) : ''));
}

function baFormatJam($datetimeLocal) {
    if ($datetimeLocal === '') return '';
    $ts = strtotime($datetimeLocal);
    if ($ts === false) return baText($datetimeLocal);
    return date('H:i', $ts) . ' WITA';
}

$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';
$data = [
    'nomor' => trim($_POST['nomor'] ?? ''),
    'gardu_induk' => trim($_POST['gardu_induk'] ?? ($metaRows['substation'] ?? '')),
    'bay' => trim($_POST['bay'] ?? ''),
    'waktu_mulai' => trim($_POST['waktu_mulai'] ?? ''),
    'waktu_selesai' => trim($_POST['waktu_selesai'] ?? ''),
    'kesiapan' => trim($_POST['kesiapan'] ?? ''),
    'koordinator' => trim($_POST['koordinator'] ?? ''),
    'har_gi' => trim($_POST['har_gi'] ?? ''),
    'k3' => trim($_POST['k3'] ?? ''),
    'anomali' => is_array($_POST['anomali'] ?? null) ? $_POST['anomali'] : [],
];
$errors = [];

if ($submitted) {
    foreach (['nomor', 'gardu_induk', 'bay', 'waktu_mulai', 'waktu_selesai', 'koordinator', 'har_gi', 'k3'] as $field) {
        if ($data[$field] === '') $errors[] = 'Semua data wajib diisi kecuali tidak ada pilihan.';
    }
    if (!in_array($data['kesiapan'], $kesiapanOptions, true)) {
        $errors[] = 'Pilih status kesiapan dinormalkan yang tersedia.';
    }
    foreach (['koordinator', 'har_gi', 'k3'] as $field) {
      if (!in_array($data[$field], $signatureNames, true)) {
        $errors[] = 'Pilih nama penanggung jawab dari daftar yang tersedia.';
      }
    }
}

// Tanggal kegiatan diambil dari Waktu Mulai; tanggal tanda tangan dari Waktu Selesai (jatuh ke Waktu Mulai bila kosong)
$tsMulai = $data['waktu_mulai'] !== '' ? strtotime($data['waktu_mulai']) : false;
$tsSelesai = $data['waktu_selesai'] !== '' ? strtotime($data['waktu_selesai']) : false;
if ($tsSelesai === false) $tsSelesai = $tsMulai;

if ($tsMulai !== false) {
    $baHari = indoDayName($tsMulai);
    $baTanggalKata = terbilang((int) date('j', $tsMulai));
    $baBulanKata = indoMonthName((int) date('n', $tsMulai));
    $baTahunKata = terbilang((int) date('Y', $tsMulai));
    $baTanggalAngka = date('d/m/Y', $tsMulai);
} else {
    $baHari = $baTanggalKata = $baBulanKata = $baTahunKata = $baTanggalAngka = '';
}
$baTempatTanggalTtd = 'Manado, ' . ($tsSelesai !== false
    ? date('j', $tsSelesai) . ' ' . indoMonthName((int) date('n', $tsSelesai)) . ' ' . date('Y', $tsSelesai)
    : '');

$anomaliRows = array_pad(array_slice($data['anomali'], 0, 2), 2, ['peralatan' => '', 'anomali' => '', 'keterangan' => '']);

$pageTitle = 'Berita Acara';
include 'includes/header.php';
?>

<style>
.ba-page { max-width: 900px; margin: 0 auto; }
.ba-form { background: var(--panel); border: 1px solid var(--border); border-radius: 10px; padding: 22px; }
.ba-form h1 { margin: 0 0 6px; font-size: 22px; }
.ba-form > p { margin: 0 0 22px; color: var(--text-dim); font-size: 13px; }
.ba-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.ba-form-grid .field-full { grid-column: 1 / -1; }
.ba-anomali-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin: 6px 0 4px; }
.ba-anomali-grid .field-full { grid-column: 1 / -1; }
.ba-fixed { color: var(--text-dim); font-size: 13px; padding: 9px 11px; background: var(--panel-2); border: 1px solid var(--border); border-radius: 7px; }
.ba-document { background: #fff; color: #17232a; padding: 0 0 58px; margin-top: 24px; border: 1px solid #cbd6da; box-shadow: 0 12px 30px rgba(0,0,0,.12); font-family: Calibri, 'Segoe UI', Arial, sans-serif; }
.ba-kop { width: 100%; display: block; }
.ba-body { padding: 0 70px; }
.ba-document h1 { text-align: center; font-size: 15px; margin: 26px 0 4px; text-decoration: underline; font-weight: 700; letter-spacing: .2px; }
.ba-document .ba-number { text-align: center; margin: 0 0 28px; font-size: 13px; }
.ba-document p { font-size: 13.5px; line-height: 1.7; text-align: justify; margin: 0 0 12px; }
.ba-fields { margin: 16px 0 22px; font-size: 13.5px; line-height: 2; }
.ba-fields .row { display: flex; }
.ba-fields .label { width: 150px; flex-shrink: 0; }
.ba-document p.ba-statement { text-align: center; font-weight: 700; margin: 0 0 18px; }
.ba-kesiapan { text-align: center; font-size: 13.5px; line-height: 2.1; margin: 0 0 22px; }
.ba-kesiapan .opt { }
.ba-kesiapan .opt .box { display: inline-block; width: 22px; }
.ba-anomaly { border: 1px solid #17232a; width: 100%; border-collapse: collapse; margin: 0 0 18px; font-size: 13.5px; }
.ba-anomaly td, .ba-anomaly th { border: 1px solid #17232a; padding: 6px 8px; }
.ba-anomaly td:first-child, .ba-anomaly th:first-child { width: 8%; text-align: center; }
.ba-document p.ba-signdate { text-align: right; font-size: 12px; margin: 22px 0 30px; }
.ba-signatures { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-top: 10px; text-align: center; font-size: 12.5px; page-break-inside: avoid; break-inside: avoid; }
.signature-space { display: block; height: 76px; }
.signature-image { display: block; width: 130px; height: 76px; object-fit: contain; margin: 0 auto; }
.ba-manager { text-align: center; margin-top: 46px; font-size: 12.5px; page-break-inside: avoid; break-inside: avoid; }
.ba-lampiran { page-break-before: always; text-align: center; font-weight: 700; font-size: 15px; margin: 40px 0 0; }
.ba-print-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }
@media print {
  .topbar, .storage-note, .ba-form, .ba-print-actions { display: none !important; }
  body { background: #fff; }
  .container { padding: 0; }
  .ba-document { border: 0; box-shadow: none; margin: 0; }
  .ba-document h1 { margin-top: 0; }
}
@media(max-width:640px) {
  .ba-form-grid, .ba-signatures, .ba-anomali-grid { grid-template-columns: 1fr; }
  .ba-body { padding: 32px 22px; }
  .ba-fields .label { width: 120px; }
}
</style>

<div class="ba-page">
<?php if (!$submitted || $errors): ?>
  <div class="ba-form">
    <h1>Lengkapi Berita Acara</h1>
    <p>Form ini tersedia karena seluruh checklist sudah berstatus Approved.</p>
    <?php if ($errors): ?>
      <div class="flash flash-bad"><span>●</span><?= baText($errors[0]) ?></div>
    <?php endif; ?>
    <form method="post">
      <div class="ba-form-grid">
        <div class="field">
          <label>Nomor</label>
          <input type="text" name="nomor" value="<?= baText($data['nomor']) ?>" placeholder="621/VII/HARGI/ULTGSWG/2026" required>
        </div>
        <div class="field">
          <label>Gardu Induk</label>
          <input type="text" name="gardu_induk" value="<?= baText($data['gardu_induk']) ?>" required>
        </div>
        <div class="field">
          <label>Bay</label>
          <input type="text" name="bay" value="<?= baText($data['bay']) ?>" required>
        </div>
        <div class="field">
          <label>Kesiapan Dinormalkan</label>
          <select name="kesiapan" required>
            <option value="">Pilih status</option>
            <?php foreach ($kesiapanOptions as $option): ?>
              <option value="<?= baText($option) ?>" <?= $data['kesiapan'] === $option ? 'selected' : '' ?>><?= baText($option) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Waktu Mulai</label>
          <input type="datetime-local" name="waktu_mulai" value="<?= baText($data['waktu_mulai']) ?>" required>
        </div>
        <div class="field">
          <label>Waktu Selesai</label>
          <input type="datetime-local" name="waktu_selesai" value="<?= baText($data['waktu_selesai']) ?>" required>
        </div>
        <div class="field">
          <label>Team Leader / Koordinator Jargi</label>
          <select name="koordinator" required>
            <option value="">Pilih nama</option>
            <?php foreach ($signatureNames as $name): ?>
              <option value="<?= baText($name) ?>" <?= $data['koordinator'] === $name ? 'selected' : '' ?>><?= baText($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Team Leader Har GI</label>
          <select name="har_gi" required>
            <option value="">Pilih nama</option>
            <?php foreach ($signatureNames as $name): ?>
              <option value="<?= baText($name) ?>" <?= $data['har_gi'] === $name ? 'selected' : '' ?>><?= baText($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field field-full">
          <label>Pengawas K3</label>
          <select name="k3" required>
            <option value="">Pilih nama</option>
            <?php foreach ($signatureNames as $name): ?>
              <option value="<?= baText($name) ?>" <?= $data['k3'] === $name ? 'selected' : '' ?>><?= baText($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field field-full">
          <label>Manager</label>
          <div class="ba-fixed"><?= baText($managerName) ?></div>
        </div>
      </div>
      <p style="margin:18px 0 4px; font-size:13px; color:var(--text-dim);">Temuan Anomali Peralatan (opsional, maks. 2 baris)</p>
      <?php foreach ([0, 1] as $i): ?>
        <div class="ba-anomali-grid">
          <div class="field"><input type="text" name="anomali[<?= $i ?>][peralatan]" placeholder="Peralatan" value="<?= baText($anomaliRows[$i]['peralatan'] ?? '') ?>"></div>
          <div class="field"><input type="text" name="anomali[<?= $i ?>][anomali]" placeholder="Anomali" value="<?= baText($anomaliRows[$i]['anomali'] ?? '') ?>"></div>
          <div class="field"><input type="text" name="anomali[<?= $i ?>][keterangan]" placeholder="Keterangan" value="<?= baText($anomaliRows[$i]['keterangan'] ?? '') ?>"></div>
        </div>
      <?php endforeach; ?>
      <div class="form-actions">
        <a href="index.php" class="btn btn-ghost">Kembali</a>
        <button type="submit" class="btn btn-accent">Buat Berita Acara</button>
      </div>
    </form>
  </div>
<?php else: ?>
  <article class="ba-document">
    <img class="ba-kop" src="template/kop-surat.jpeg" alt="Kop Surat PLN">
    <div class="ba-body">
    <h1>BERITA ACARA PENYELESAIAN PEKERJAAN PEMELIHARAAN GARDU INDUK</h1>
    <p class="ba-number">Nomor : <?= baText($data['nomor']) ?></p>
    <p>
      Pada hari <strong><?= baText($baHari) ?></strong> tanggal <strong><?= baText($baTanggalKata) ?></strong>
      bulan <strong><?= baText($baBulanKata) ?></strong> tahun <strong><?= baText($baTahunKata) ?></strong>
      (<?= baText($baTanggalAngka) ?>) telah dilakukan kegiatan
      <strong><?= baText($metaRows['job'] ?? '') ?></strong> pada :
    </p>
    <div class="ba-fields">
      <div class="row"><div class="label">Gardu Induk</div><div>: <?= baText($data['gardu_induk']) ?></div></div>
      <div class="row"><div class="label">Bay</div><div>: <?= baText($data['bay']) ?></div></div>
      <div class="row"><div class="label">Waktu Mulai</div><div>: <?= baText(baFormatJam($data['waktu_mulai'])) ?></div></div>
      <div class="row"><div class="label">Waktu Selesai</div><div>: <?= baText(baFormatJam($data['waktu_selesai'])) ?></div></div>
    </div>
    <p class="ba-statement">DENGAN INI MENYATAKAN BAHWA : PEKERJAAN TELAH SELESAI DILAKSANAKAN GROUNDING SUDAH DILEPAS PERSONIL DAN PERALATAN SUDAH AMAN <?= baText($data['bay']) ?></p>
    <div class="ba-kesiapan">
      <?php foreach ($kesiapanOptions as $option): ?>
        <div class="opt"><span class="box"><?= $data['kesiapan'] === $option ? '☑' : '☐' ?></span><?= baText($option) ?></div>
      <?php endforeach; ?>
    </div>
    <p><strong>Adapun Temuan Anomali Peralatan Sebagai Berikut :</strong></p>
    <table class="ba-anomaly">
      <tr><th>No.</th><th>Peralatan</th><th>Anomali</th><th>Keterangan</th></tr>
      <?php foreach ($anomaliRows as $i => $row): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= baText($row['peralatan'] ?? '') ?></td>
          <td><?= baText($row['anomali'] ?? '') ?></td>
          <td><?= baText($row['keterangan'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p>Foto eviden terlampir</p>
    <p>
      Demikian berita acara ini dibuat dengan benar dan penuh tanggung jawab. Apabila terjadi kesalahan, akan diperbaiki sebagaimana mestinya.
    </p>
    <p class="ba-signdate"><?= baText($baTempatTanggalTtd) ?></p>
    <div class="ba-signatures">
      <?php foreach ([
          'Team Leader/Koordinator Jargi' => 'koordinator',
          'Team Leader Har GI' => 'har_gi',
          'Pengawas K3' => 'k3',
      ] as $role => $field): ?>
        <div>
          <?= baText($role) ?>
          <?php if (isset($signatureFiles[$data[$field]])): ?>
            <img class="signature-image" src="tanda-tangan/<?= rawurlencode($signatureFiles[$data[$field]]) ?>" alt="Tanda tangan <?= baText($data[$field]) ?>">
          <?php else: ?>
            <div class="signature-space"></div>
          <?php endif; ?>
          <strong>(<?= baText($data[$field]) ?>)</strong>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="ba-manager">
      Mengetahui,<br><strong>Manager ULTG Sawangan</strong><br>
      <?php if (isset($signatureFiles[$managerName])): ?>
        <img class="signature-image" src="tanda-tangan/<?= rawurlencode($signatureFiles[$managerName]) ?>" alt="Tanda tangan <?= baText($managerName) ?>">
      <?php else: ?>
        <div class="signature-space"></div>
      <?php endif; ?>
      <strong>(<?= baText($managerName) ?>)</strong>
    </div>
    <h2 class="ba-lampiran">LAMPIRAN</h2>
    </div>
  </article>
  <div class="ba-print-actions">
    <a href="berita_acara.php" class="btn btn-ghost">Kembali ke Form</a>
    <button type="button" class="btn btn-accent" onclick="window.print()">Cetak Berita Acara</button>
  </div>
<?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>