<?php
require 'config.php';
require_once 'includes/auth.php';

$metaRows = $pdo->query("SELECT * FROM checklist_meta")->fetchAll(PDO::FETCH_KEY_PAIR);
$rows = $pdo->query("SELECT * FROM checklist_items ORDER BY section ASC, sort_order ASC, id ASC")->fetchAll();

$grouped = [];
foreach ($rows as $row) {
    $grouped[strtoupper(trim($row['section']))][] = $row;
}

$totalItems = count($rows);
$approvedItems = 0;
foreach ($rows as $row) {
    if (($row['status'] ?? '') === 'Approved') $approvedItems++;
}
$completeness = $totalItems > 0 ? round(($approvedItems / $totalItems) * 100, 2) : 0;
$sections = ['DOCUMENT', 'PHOTOS', 'PROSES PENORMALAN'];
foreach (array_keys($grouped) as $section) {
    if (!in_array($section, $sections, true)) $sections[] = $section;
}

function excelText($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function excelMultilineText($value) {
  return nl2br(excelText($value));
}

$filename = 'Checklist-Komisioning-' . date('Y-m-d') . '.xls';
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: Calibri, Arial, sans-serif; color: #17232a; }
  table { border-collapse: collapse; width: 100%; table-layout: fixed; }
  td, th { border: 1px solid #9aa8ad; padding: 5px 7px; font-size: 11pt; vertical-align: middle; }
  .no-border { border: 0; }
  .label { background: #fff2a8; font-weight: bold; width: 105px; }
  .value { text-align: left; }
  .person-head, .section-head { background: #d9e0e3; font-weight: bold; text-align: center; }
  .person-body { height: 65px; text-align: center; white-space: pre-line; }
  .completeness { color: #3973b8; font-size: 24pt; font-weight: bold; text-align: center; }
  .title { background: #fff200; font-weight: bold; }
  .job-title { background: #fff4bf; font-weight: bold; }
  .section-title { color: #fff; font-weight: bold; text-align: center; font-size: 13pt; }
  .document { background: #28558c; }
  .photos { background: #d80000; }
  .normalization { background: #f1c28d; color: #17232a; }
  .table-head { background: #a9c6df; font-weight: bold; text-align: center; }
  .status-uploaded, .status-approved, .include-yes { background: #b7e1cd; }
  .status-not-yet, .include-no { background: #f4cccc; }
  .center { text-align: center; }
  .item { text-align: left; }
</style>
</head>
<body>
<table>
  <tr>
    <td class="no-border" colspan="2"></td>
    <td class="no-border" colspan="2"></td>
    <td class="person-head">EXECUTOR</td>
    <td class="person-head">SUPERVISOR</td>
    <td class="person-head">COMPLETENESS</td>
  </tr>
  <tr>
    <td class="label">UPT</td><td class="value" colspan="3"><?= excelText($metaRows['upt'] ?? '') ?></td>
    <td class="person-body" rowspan="3"><?= excelText($metaRows['executor'] ?? '') ?></td>
    <td class="person-body" rowspan="3"><?= excelMultilineText($metaRows['supervisor'] ?? '') ?></td>
    <td class="completeness" rowspan="3"><?= number_format($completeness, 2, ',', '.') ?>%</td>
  </tr>
  <tr><td class="label">ULTG</td><td class="value" colspan="3"><?= excelText($metaRows['ultg'] ?? '') ?></td></tr>
  <tr><td class="label">JOB</td><td class="value" colspan="3"><?= excelText($metaRows['job'] ?? '') ?></td></tr>
  <tr><td class="label">DATE</td><td class="value" colspan="3"><?= excelText($metaRows['date'] ?? '') ?></td><td class="no-border" colspan="3"></td></tr>
  <tr><td class="label">SUBSTATION</td><td class="value" colspan="3"><?= excelText($metaRows['substation'] ?? '') ?></td><td class="no-border" colspan="3"></td></tr>
  <tr><td class="no-border" colspan="7"></td></tr>
  <tr><td class="title" colspan="3">Upload Laporan Pendukung QC</td><td class="job-title" colspan="4"><?= excelText($metaRows['job'] ?? '') ?></td></tr>
</table>
<br>
<?php foreach ($sections as $section): ?>
  <?php if (empty($grouped[$section])) continue; ?>
  <?php $sectionClass = $section === 'DOCUMENT' ? 'document' : ($section === 'PHOTOS' ? 'photos' : 'normalization'); ?>
  <table>
    <tr><td class="section-title <?= $sectionClass ?>" colspan="7"><?= excelText($section) ?></td></tr>
    <tr class="table-head">
      <th style="width: 45px;">Num</th>
      <th style="width: 42%;">Item</th>
      <th style="width: 90px;">Included?</th>
      <th style="width: 90px;">PIC</th>
      <th style="width: 105px;">Upload?</th>
      <th style="width: 110px;">Status (UPT)</th>
      <th>Note</th>
    </tr>
    <?php foreach ($grouped[$section] as $index => $row): ?>
      <?php $isUploaded = ($row['upload_status'] ?? '') === 'Uploaded'; ?>
      <?php $isApproved = ($row['status'] ?? '') === 'Approved'; ?>
      <tr>
        <td class="center"><?= $index + 1 ?></td>
        <td class="item"><?= excelText($row['item']) ?></td>
        <td class="center <?= $row['include_flag'] === 'Yes' ? 'include-yes' : 'include-no' ?>"><?= excelText($row['include_flag']) ?></td>
        <td class="center"><?= excelText($row['pic']) ?></td>
        <td class="center <?= $isUploaded ? 'status-uploaded' : 'status-not-yet' ?>"><?= excelText($row['upload_status']) ?></td>
        <td class="center <?= $isApproved ? 'status-approved' : '' ?>"><?= excelText($row['status']) ?></td>
        <td class="item"><?= excelText($row['note']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
  <br>
<?php endforeach; ?>
</body>
</html>
