<?php
require 'config.php';
require_once 'includes/auth.php';

$pageTitle = 'Checklist Komisioning UPT';
$activeNav = 'home';
$flash = null;

$stmt = $pdo->query("SELECT * FROM checklist_meta");
$metaRows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

function pill($type, $value) {
    $map = [
        'include-Yes'      => ['pill-yes', 'Yes'],
        'include-No'       => ['pill-no', 'No'],
        'upload-Uploaded'  => ['pill-uploaded', 'Uploaded'],
        'upload-Not Yet'   => ['pill-notyet', 'Not Yet'],
        'status-Approved'  => ['pill-approved', 'Approved'],
        'status-Pending'   => ['pill-pending', 'Pending'],
    ];
    $key = $type . '-' . $value;
    if (isset($map[$key])) {
        [$cls, $label] = $map[$key];
        return "<span class=\"pill {$cls}\"><span class=\"dot\"></span>{$label}</span>";
    }
    $label = $value !== '' ? htmlspecialchars($value) : '-';
    return "<span class=\"pill pill-blank\"><span class=\"dot\"></span>{$label}</span>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action  = $_POST['action'];
    
    if ($action === 'ajax_edit_meta' && isset($_POST['key'], $_POST['value'])) {
        $key = $_POST['key'];
        $value = trim($_POST['value']);
        
        $allowedMeta = ['upt', 'ultg', 'job', 'date', 'substation', 'executor', 'supervisor'];
        if (in_array($key, $allowedMeta)) {
            $stmt = $pdo->prepare("INSERT INTO checklist_meta (meta_key, meta_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE meta_value = ?");
            $stmt->execute([$key, $value, $value]);
            
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'value' => $value, 'html' => nl2br(htmlspecialchars($value))]);
            exit;
        }
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid meta key']);
        exit;
    }

    if ($action === 'ajax_edit' && isset($_POST['id'], $_POST['field'], $_POST['value'])) {
        $id = (int) $_POST['id'];
        $field = $_POST['field'];
        $value = trim($_POST['value']);
        
        $allowedFields = ['item', 'include_flag', 'pic', 'upload_status', 'status', 'note'];
        if (in_array($field, $allowedFields)) {
            if ($field === 'include_flag') $value = ($value === 'No') ? 'No' : 'Yes';
            if ($field === 'upload_status') $value = ($value === 'Uploaded') ? 'Uploaded' : 'Not Yet';
            
            $stmt = $pdo->prepare("UPDATE checklist_items SET `$field` = ? WHERE id = ?");
            $stmt->execute([$value, $id]);
            
            $html = '';
            if ($field === 'include_flag') $html = pill('include', $value);
            elseif ($field === 'upload_status') $html = pill('upload', $value);
            elseif ($field === 'status') $html = ($value !== '') ? pill('status', $value) : '<span class="pill pill-blank"><span class="dot"></span>-</span>';
            else $html = htmlspecialchars($value) ?: '-';

            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'html' => $html, 'value' => $value]);
            exit;
        }
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid field']);
        exit;
    }
    if ($action === 'edit' && isset($_POST['id'])) {
      $section = trim($_POST['section'] ?? '');
      $item    = trim($_POST['item'] ?? '');
      $include = ($_POST['include_flag'] ?? 'Yes') === 'No' ? 'No' : 'Yes';
      $pic     = trim($_POST['pic'] ?? '');
      $upload  = ($_POST['upload_status'] ?? 'Not Yet') === 'Uploaded' ? 'Uploaded' : 'Not Yet';
      $status  = trim($_POST['status'] ?? '');
      $note    = trim($_POST['note'] ?? '');

      if ($item === '') {
        $flash = ['bad', 'Nama item wajib diisi.'];
      } else {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare(
            "UPDATE checklist_items
             SET section = ?, item = ?, include_flag = ?, pic = ?, upload_status = ?, status = ?, note = ?
             WHERE id = ?"
        );
        $stmt->execute([$section, $item, $include, $pic, $upload, $status, $note, $id]);
        header('Location: index.php?msg=updated');
        exit;
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM checklist_items WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: index.php?msg=deleted');
    exit;
}

$msgMap = [
    'updated' => ['good', 'Item berhasil diperbarui.'],
    'deleted' => ['good', 'Item berhasil dihapus.'],
];
if (isset($_GET['msg']) && isset($msgMap[$_GET['msg']])) {
    $flash = $msgMap[$_GET['msg']];
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM checklist_items WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch();
}

$stmt = $pdo->query("SELECT * FROM checklist_items ORDER BY section ASC, sort_order ASC, id ASC");
$rows = $stmt->fetchAll();

$grouped = [];
foreach ($rows as $r) {
    $grouped[$r['section']][] = $r;
}

$totalItems = count($rows);
$approvedItems = 0;
$pendingItems = 0;
$uploadedItems = 0;
$notUploadedItems = 0;
$totalPhotos = 0;
$uploadedPhotos = 0;
$totalDocuments = 0;
$uploadedDocuments = 0;
$totalNormalization = 0;
$uploadedNormalization = 0;
foreach ($rows as $r) {
    if (($r['status'] ?? '') === 'Approved') {
        $approvedItems++;
    } else {
        $pendingItems++;
    }
  if (($r['upload_status'] ?? '') === 'Uploaded') {
    $uploadedItems++;
  } else {
    $notUploadedItems++;
  }
  $sectionName = strtoupper(trim((string) ($r['section'] ?? '')));
  if ($sectionName === 'PHOTOS') {
    $totalPhotos++;
    if (($r['upload_status'] ?? '') === 'Uploaded') $uploadedPhotos++;
  } elseif ($sectionName === 'DOCUMENT') {
    $totalDocuments++;
    if (($r['upload_status'] ?? '') === 'Uploaded') $uploadedDocuments++;
  } elseif ($sectionName === 'PROSES PENORMALAN') {
    $totalNormalization++;
    if (($r['upload_status'] ?? '') === 'Uploaded') $uploadedNormalization++;
  }
}
$progressPercent = $totalItems > 0 ? round(($approvedItems / $totalItems) * 100) : 0;
$progressFloat = $totalItems > 0 ? ($approvedItems / $totalItems) * 100 : 0;
$uploadPercent = $totalItems > 0 ? round(($uploadedItems / $totalItems) * 100) : 0;
$allApproved = $totalItems > 0 && $approvedItems === $totalItems;
$sections = array_values(array_unique(array_column($rows, 'section')));

include 'includes/header.php';
?>

<style>
.report-header-card {
  display: flex;
  gap: 16px;
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 16px;
  margin-bottom: 26px;
  font-family: var(--sans);
  font-size: 13px;
}
.report-info {
  flex: 2;
  display: flex;
  flex-direction: column;
  justify-content: center;
}
.info-row {
  display: flex;
  margin-bottom: 4px;
  align-items: center;
}
.info-row .label {
  width: 90px;
  background: rgba(255, 176, 32, 0.15);
  color: var(--accent);
  padding: 3px 8px;
  border-radius: 4px;
  font-weight: 600;
}
.info-row .colon {
  margin: 0 8px;
  color: var(--text-dim);
}
.info-row .value {
  color: var(--text);
  flex: 1;
}
.editable-meta {
  cursor: pointer;
  transition: background-color 0.2s;
  min-height: 20px;
}
.editable-meta:hover {
  background-color: rgba(255, 255, 255, 0.05);
  outline: 1px dashed #ccc;
  border-radius: 4px;
}
.editable-meta input, .editable-meta textarea {
  width: 100%;
  padding: 4px;
  background: var(--panel-2);
  border: 1px solid var(--accent-dim);
  color: var(--text);
  border-radius: 4px;
  font-family: inherit;
  font-size: inherit;
  box-sizing: border-box;
}
.info-divider {
  height: 1px;
  background: var(--border-soft);
  margin: 8px 0;
}

.report-people-completeness {
  display: flex;
  flex: 1.8;
  gap: 16px;
}
.report-box {
  flex: 1;
  border: 1px solid var(--border);
  border-radius: 8px;
  overflow: hidden;
  text-align: center;
  display: flex;
  flex-direction: column;
}
.report-box-header {
  display: flex;
  background: var(--panel-2);
  border-bottom: 1px solid var(--border);
}
.report-box-header > div {
  flex: 1;
  padding: 6px;
  font-size: 11px;
  font-weight: 600;
  color: var(--text-dim);
  border-right: 1px solid var(--border);
}
.report-box-header > div:last-child {
  border-right: none;
}
.report-box-body {
  display: flex;
  flex: 1;
  background: var(--panel-3);
}
.report-box-body > div {
  flex: 1;
  padding: 12px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  border-right: 1px solid var(--border);
  font-size: 12px;
}
.report-box-body > div:last-child {
  border-right: none;
}
.completeness-value {
  font-size: 32px;
  font-weight: bold;
  color: #4a90e2;
}

@media(max-width: 800px){
  .report-header-card {
    flex-direction: column;
  }
  .report-people-completeness {
    flex-direction: column;
  }
}
</style>

<div class="report-header-card">
  <div class="report-info">
    <div class="info-row"><div class="label">UPT</div><div class="colon">:</div><div class="value editable-meta" data-key="upt" data-value="<?= htmlspecialchars($metaRows['upt'], ENT_QUOTES) ?>"><?= htmlspecialchars($metaRows['upt']) ?></div></div>
    <div class="info-row"><div class="label">ULTG</div><div class="colon">:</div><div class="value editable-meta" data-key="ultg" data-value="<?= htmlspecialchars($metaRows['ultg'], ENT_QUOTES) ?>"><?= htmlspecialchars($metaRows['ultg']) ?></div></div>
    <div class="info-divider"></div>
    <div class="info-row"><div class="label">JOB</div><div class="colon">:</div><div class="value editable-meta" data-key="job" data-value="<?= htmlspecialchars($metaRows['job'], ENT_QUOTES) ?>"><?= htmlspecialchars($metaRows['job']) ?></div></div>
    <div class="info-row"><div class="label">DATE</div><div class="colon">:</div><div class="value editable-meta" data-key="date" data-value="<?= htmlspecialchars($metaRows['date'], ENT_QUOTES) ?>"><?= htmlspecialchars($metaRows['date']) ?></div></div>
    <div class="info-row"><div class="label">SUBSTATION</div><div class="colon">:</div><div class="value editable-meta" data-key="substation" data-value="<?= htmlspecialchars($metaRows['substation'], ENT_QUOTES) ?>"><?= htmlspecialchars($metaRows['substation']) ?></div></div>
  </div>

  <div class="report-people-completeness">
    <div class="report-box" style="flex: 1.5;">
      <div class="report-box-header">
        <div>EXECUTOR</div>
        <div>SUPERVISOR</div>
      </div>
      <div class="report-box-body">
        <div class="editable-meta" data-key="executor" data-value="<?= htmlspecialchars($metaRows['executor'], ENT_QUOTES) ?>"><?= nl2br(htmlspecialchars($metaRows['executor'])) ?></div>
        <div class="editable-meta" data-key="supervisor" data-value="<?= htmlspecialchars($metaRows['supervisor'], ENT_QUOTES) ?>"><?= nl2br(htmlspecialchars($metaRows['supervisor'])) ?></div>
      </div>
    </div>
    
    <div class="report-box" style="flex: 1;">
      <div class="report-box-header">
        <div>COMPLETENESS</div>
      </div>
      <div class="report-box-body">
        <div class="completeness-value"><?= number_format($progressFloat, 2, ',', '.') ?>%</div>
      </div>
    </div>
  </div>
</div>

<div class="admin-toolbar">
  <div>
    <h2>Kelola Checklist</h2>
    <p>Ubah item checklist dari satu tampilan.</p>
  </div>
  <div class="admin-toolbar-actions">
    <a href="export.php" class="btn btn-ghost">Export Excel</a>
    <?php if ($allApproved): ?>
      <a href="berita_acara.php" class="btn btn-accent">Buat Berita Acara</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($flash): ?>
  <div class="flash flash-<?= $flash[0] ?>"><span>●</span> <?= htmlspecialchars($flash[1]) ?></div>
<?php endif; ?>

<?php if ($editing): ?>
<details class="form-panel" open>
  <summary>Edit Item #<?= $editing['id'] ?></summary>
  <div class="form-body">
    <form method="post" action="index.php">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" value="<?= $editing['id'] ?>">

      <div class="field">
        <label>Kategori / Section</label>
        <input type="text" name="section" list="sectionList" placeholder="Contoh: DOCUMENT, PHOTOS"
               value="<?= htmlspecialchars($editing['section'] ?? '') ?>" required>
        <datalist id="sectionList">
          <option value="PROSES PENORMALAN">
          <?php foreach ($sections as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>">
          <?php endforeach; ?>
        </datalist>
      </div>

      <div class="field">
        <label>Nama Item</label>
        <textarea name="item" placeholder="Contoh: Pengecekan Dokumen DP3, JSA, WP" required><?= htmlspecialchars($editing['item'] ?? '') ?></textarea>
      </div>

      <div class="field-row">
        <div class="field">
          <label>Include?</label>
          <select name="include_flag">
            <option value="Yes" <?= (($editing['include_flag'] ?? 'Yes') === 'Yes') ? 'selected' : '' ?>>Yes</option>
            <option value="No" <?= (($editing['include_flag'] ?? '') === 'No') ? 'selected' : '' ?>>No</option>
          </select>
        </div>
        <div class="field">
          <label>PIC</label>
          <input type="text" name="pic" placeholder="PK3 / PM / PP" value="<?= htmlspecialchars($editing['pic'] ?? '') ?>">
        </div>
      </div>

      <div class="field-row">
        <div class="field">
          <label>Upload?</label>
          <select name="upload_status">
            <option value="Uploaded" <?= (($editing['upload_status'] ?? '') === 'Uploaded') ? 'selected' : '' ?>>Uploaded</option>
            <option value="Not Yet" <?= (($editing['upload_status'] ?? 'Not Yet') === 'Not Yet') ? 'selected' : '' ?>>Not Yet</option>
          </select>
        </div>
        <div class="field">
          <label>Status (UPT)</label>
          <select name="status">
            <option value="Approved" <?= (($editing['status'] ?? '') === 'Approved') ? 'selected' : '' ?>>Approved</option>
            <option value="Pending" <?= (($editing['status'] ?? '') === 'Pending') ? 'selected' : '' ?>>Pending</option>
            <option value="" <?= (($editing['status'] ?? '') === '') ? 'selected' : '' ?>>-</option>
          </select>
        </div>
      </div>

      <div class="field">
        <label>Note</label>
        <textarea name="note" placeholder="Catatan tambahan (opsional)"><?= htmlspecialchars($editing['note'] ?? '') ?></textarea>
      </div>

      <div class="form-actions">
        <?php if ($editing): ?>
          <a href="index.php" class="btn btn-ghost">Batal</a>
        <?php endif; ?>
        <button type="submit" class="btn btn-accent">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</details>
<?php endif; ?>

<div class="progress-summary progress-summary-grid" data-upload-total="<?= $totalItems ?>">
  <div class="progress-summary-card">
    <div class="progress-header">
      <div>
        <span class="progress-label">Progress Approval</span>
        <strong><?= $approvedItems ?>/<?= $totalItems ?> sudah Approved</strong>
      </div>
      <span class="progress-percent"><?= $progressPercent ?>%</span>
    </div>
    <div class="progress-track">
      <span class="progress-bar" style="width: <?= $progressPercent ?>%;"></span>
    </div>
    <div class="progress-meta">
      <span class="meta-badge meta-approved">
        <b><?= $approvedItems ?></b> Sudah Approved
      </span>
      <span class="meta-badge meta-pending">
        <b><?= $pendingItems ?></b> Belum Approved
      </span>
    </div>
  </div>

  <div class="progress-summary-card upload-progress-section">
    <div class="progress-header upload-progress-header">
      <div>
        <span class="progress-label">Progress Upload</span>
        <strong><span data-upload-count><?= $uploadedItems ?></span>/<?= $totalItems ?> item sudah di-upload</strong>
      </div>
      <span class="progress-percent upload-progress-percent" data-upload-percent><?= $uploadPercent ?>%</span>
    </div>
    <div class="progress-track">
      <span class="progress-bar upload-progress-bar" data-upload-bar style="width: <?= $uploadPercent ?>%;"></span>
    </div>
    <div class="progress-meta">
      <span class="meta-badge meta-uploaded">
        <b data-uploaded-photos><?= $uploadedPhotos ?></b>/<?= $totalPhotos ?> Foto sudah di-upload
      </span>
      <span class="meta-badge meta-uploaded">
        <b data-uploaded-documents><?= $uploadedDocuments ?></b>/<?= $totalDocuments ?> Dokumen sudah di-upload
      </span>
      <span class="meta-badge meta-uploaded">
        <b data-uploaded-normalization><?= $uploadedNormalization ?></b>/<?= $totalNormalization ?> Proses penormalan sudah di-upload
      </span>
    </div>
  </div>
</div>

<?php if (empty($grouped)): ?>
  <div class="empty">
    <b>Belum ada item</b>
    <span>Pakai form di atas untuk mulai membuat checklist.</span>
  </div>
<?php else: ?>
  <?php foreach ($grouped as $section => $items): ?>
    <div class="section-block" data-section="<?= htmlspecialchars(strtoupper(trim($section)), ENT_QUOTES) ?>">
      <div class="section-head">
        <span class="section-tag"><?= htmlspecialchars($section) ?></span>
        <div class="section-line"></div>
        <span class="section-count"><?= count($items) ?> ITEM<?= count($items) > 1 ? 'S' : '' ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th class="col-num">No</th>
              <th class="col-item">Item</th>
              <th>Include?</th>
              <th class="col-pic">PIC</th>
              <th>Upload?</th>
              <th>Status (UPT)</th>
              <th>Note</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $i => $r): ?>
              <tr>
                <td class="col-num"><?= $i + 1 ?></td>
                <td class="col-item editable-cell" data-id="<?= $r['id'] ?>" data-field="item" data-value="<?= htmlspecialchars($r['item'], ENT_QUOTES) ?>"><?= htmlspecialchars($r['item']) ?></td>
                <td class="editable-cell" data-id="<?= $r['id'] ?>" data-field="include_flag" data-value="<?= htmlspecialchars($r['include_flag'], ENT_QUOTES) ?>"><?= pill('include', $r['include_flag']) ?></td>
                <td class="col-pic editable-cell" data-id="<?= $r['id'] ?>" data-field="pic" data-value="<?= htmlspecialchars($r['pic'], ENT_QUOTES) ?>"><?= htmlspecialchars($r['pic']) ?: '-' ?></td>
                <td class="editable-cell" data-id="<?= $r['id'] ?>" data-field="upload_status" data-value="<?= htmlspecialchars($r['upload_status'], ENT_QUOTES) ?>"><?= pill('upload', $r['upload_status']) ?></td>
                <td class="editable-cell" data-id="<?= $r['id'] ?>" data-field="status" data-value="<?= htmlspecialchars($r['status'], ENT_QUOTES) ?>"><?= $r['status'] !== '' ? pill('status', $r['status']) : '<span class="pill pill-blank"><span class="dot"></span>-</span>' ?></td>
                <td class="note-cell editable-cell" data-id="<?= $r['id'] ?>" data-field="note" data-value="<?= htmlspecialchars($r['note'], ENT_QUOTES) ?>"><?= htmlspecialchars($r['note']) ?: '-' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const cells = document.querySelectorAll('.editable-cell');
    
    cells.forEach(cell => {
        cell.addEventListener('click', function() {
            if (this.querySelector('input') || this.querySelector('select') || this.querySelector('textarea')) return;
            
            const field = this.dataset.field;
            const value = this.dataset.value || '';
            const id = this.dataset.id;
            const originalHtml = this.innerHTML;
            
            let inputElement;
            
            if (field === 'include_flag') {
                inputElement = document.createElement('select');
                inputElement.innerHTML = `<option value="Yes">Yes</option><option value="No">No</option>`;
                inputElement.value = value || 'Yes';
            } else if (field === 'upload_status') {
                inputElement = document.createElement('select');
                inputElement.innerHTML = `<option value="Uploaded">Uploaded</option><option value="Not Yet">Not Yet</option>`;
                inputElement.value = value || 'Not Yet';
            } else if (field === 'status') {
                inputElement = document.createElement('select');
                inputElement.innerHTML = `<option value="Approved">Approved</option><option value="Pending">Pending</option><option value="">-</option>`;
                inputElement.value = value;
            } else if (field === 'item' || field === 'note') {
                inputElement = document.createElement('textarea');
                inputElement.value = value;
                inputElement.rows = 2;
                inputElement.style.width = '100%';
            } else {
                inputElement = document.createElement('input');
                inputElement.type = 'text';
                inputElement.value = value;
                inputElement.style.width = '100%';
            }
            
            this.innerHTML = '';
            this.appendChild(inputElement);
            inputElement.focus();
            
            let isSaving = false;
            
            const saveValue = async () => {
                if (isSaving) return;
                isSaving = true;
                
                const newValue = inputElement.value;
                if (newValue === value) {
                    this.innerHTML = originalHtml;
                    return;
                }
                
                const formData = new URLSearchParams();
                formData.append('action', 'ajax_edit');
                formData.append('id', id);
                formData.append('field', field);
                formData.append('value', newValue);
                
                try {
                    const response = await fetch('index.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();
                    
                    if (result.status === 'success') {
                        this.innerHTML = result.html;
                        this.dataset.value = result.value;
                        
                        if (field === 'status') {
                            location.reload();
                        } else if (field === 'upload_status') {
                          const progressSummary = document.querySelector('[data-upload-total]');
                          const totalUploadItems = Number(progressSummary.dataset.uploadTotal || 0);
                          const uploadCount = document.querySelectorAll('[data-field="upload_status"][data-value="Uploaded"]').length;
                          const uploadSectionCount = sectionName => {
                            const section = document.querySelector(`.section-block[data-section="${sectionName}"]`);
                            return section ? section.querySelectorAll('[data-field="upload_status"][data-value="Uploaded"]').length : 0;
                          };
                          const uploadCountPhotos = uploadSectionCount('PHOTOS');
                          const uploadCountDocuments = uploadSectionCount('DOCUMENT');
                          const uploadCountNormalization = uploadSectionCount('PROSES PENORMALAN');
                          const notUploadedCount = totalUploadItems - uploadCount;
                          const uploadPercent = totalUploadItems > 0 ? Math.round((uploadCount / totalUploadItems) * 100) : 0;

                          document.querySelectorAll('[data-upload-count]').forEach(element => {
                            element.textContent = uploadCount;
                          });
                          document.querySelector('[data-uploaded-photos]').textContent = uploadCountPhotos;
                          document.querySelector('[data-uploaded-documents]').textContent = uploadCountDocuments;
                          document.querySelector('[data-uploaded-normalization]').textContent = uploadCountNormalization;
                          document.querySelector('[data-upload-percent]').textContent = `${uploadPercent}%`;
                          document.querySelector('[data-upload-bar]').style.width = `${uploadPercent}%`;
                        }
                    } else {
                        alert(result.message || 'Error updating cell');
                        this.innerHTML = originalHtml;
                    }
                } catch (e) {
                    alert('Network error');
                    this.innerHTML = originalHtml;
                }
            };
            
            inputElement.addEventListener('blur', saveValue);
            if (inputElement.tagName === 'SELECT') {
                inputElement.addEventListener('change', () => {
                    inputElement.blur();
                });
            } else if (inputElement.tagName === 'INPUT') {
                inputElement.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') inputElement.blur();
                });
            }
        });
    });
    
    // Meta Editing Logic
    const metas = document.querySelectorAll('.editable-meta');
    metas.forEach(meta => {
        meta.addEventListener('click', function() {
            if (this.querySelector('input') || this.querySelector('textarea')) return;
            
            const key = this.dataset.key;
            const value = this.dataset.value || '';
            const originalHtml = this.innerHTML;
            
            let inputElement;
            if (key === 'executor' || key === 'supervisor') {
                inputElement = document.createElement('textarea');
                inputElement.value = value;
                inputElement.rows = 4;
            } else {
                inputElement = document.createElement('input');
                inputElement.type = 'text';
                inputElement.value = value;
            }
            
            this.innerHTML = '';
            this.appendChild(inputElement);
            inputElement.focus();
            
            let isSaving = false;
            const saveMetaValue = async () => {
                if (isSaving) return;
                isSaving = true;
                
                const newValue = inputElement.value;
                if (newValue === value) {
                    this.innerHTML = originalHtml;
                    return;
                }
                
                const formData = new URLSearchParams();
                formData.append('action', 'ajax_edit_meta');
                formData.append('key', key);
                formData.append('value', newValue);
                
                try {
                    const response = await fetch('index.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();
                    
                    if (result.status === 'success') {
                        this.innerHTML = result.html;
                        this.dataset.value = result.value;
                    } else {
                        alert(result.message || 'Error updating meta');
                        this.innerHTML = originalHtml;
                    }
                } catch (e) {
                    alert('Network error');
                    this.innerHTML = originalHtml;
                }
            };
            
            inputElement.addEventListener('blur', saveMetaValue);
            if (inputElement.tagName === 'INPUT') {
                inputElement.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') inputElement.blur();
                });
            }
        });
    });
});
</script>

<style>
.editable-cell {
    cursor: pointer;
    transition: background-color 0.2s;
}
.editable-cell:hover {
    background-color: rgba(0,0,0,0.05);
    outline: 1px dashed #ccc;
}
.editable-cell input, .editable-cell select, .editable-cell textarea {
    padding: 4px;
    border: 1px solid #ccc;
    border-radius: 4px;
    font-family: inherit;
    font-size: inherit;
    box-sizing: border-box;
    width: 100%;
}
</style>

<?php include 'includes/footer.php'; ?>