<?php
// nextwave_fms/modules/logo_maintenance.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/logo_helpers.php';

$pdo = function_exists('db') ? db() : ($pdo ?? null);

// Adjust to match your session user key
$currentUser = $_SESSION['username'] ?? $_SESSION['user']['username'] ?? 'admin';
$uploadDir   = __DIR__ . '/../assets/uploads/branding/';
$publicDir   = 'assets/uploads/branding/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_branding') {
        $companyName = trim($_POST['company_name'] ?? 'NEXTWAVE TECH-CONN CORPORATION');
        $logoWidth   = max(60, min(360, (int)($_POST['company_logo_width'] ?? 160)));

        fms_set_setting($pdo, 'company_name', $companyName, $currentUser);
        fms_set_setting($pdo, 'company_logo_width', (string)$logoWidth, $currentUser);
        $msg = 'Branding settings updated successfully.';
    }

    if ($action === 'upload_logo') {
        if (!isset($_FILES['logo_file']) || $_FILES['logo_file']['error'] !== UPLOAD_ERR_OK) {
            $msg = 'Please select a valid image file to upload.';
            $msgType = 'danger';
        } else {
            $file = $_FILES['logo_file'];
            $maxSize = 3 * 1024 * 1024; // 3 MB
            $allowedMimes = [
                'image/png'     => 'png',
                'image/jpeg'    => 'jpg',
                'image/webp'    => 'webp',
                'image/svg+xml' => 'svg',
            ];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if ($file['size'] > $maxSize) {
                $msg = 'Logo file must be 3 MB or smaller.';
                $msgType = 'danger';
            } elseif (!isset($allowedMimes[$mime])) {
                $msg = 'Invalid file type. Allowed: PNG, JPG, WEBP, SVG.';
                $msgType = 'danger';
            } else {
                $ext = $allowedMimes[$mime];
                $filename = 'company_logo_' . date('Ymd_His') . '.' . $ext;
                $targetPath = $uploadDir . $filename;

                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $oldLogo = fms_get_setting($pdo, 'company_logo', '');
                    if ($oldLogo !== '') {
                        $oldPath = __DIR__ . '/../' . ltrim($oldLogo, '/');
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }

                    fms_set_setting($pdo, 'company_logo', $publicDir . $filename, $currentUser);
                    $msg = 'Company logo uploaded and applied across the system.';
                } else {
                    $msg = 'Failed to save uploaded logo. Check folder permissions.';
                    $msgType = 'danger';
                }
            }
        }
    }

    if ($action === 'remove_logo') {
        $oldLogo = fms_get_setting($pdo, 'company_logo', '');
        if ($oldLogo !== '') {
            $oldPath = __DIR__ . '/../' . ltrim($oldLogo, '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
        fms_set_setting($pdo, 'company_logo', '', $currentUser);
        $msg = 'Company logo removed. System reverted to text branding.';
    }
}

$companyName = fms_get_setting($pdo, 'company_name', 'NEXTWAVE TECH-CONN CORPORATION');
$logoWidth   = (int)fms_get_setting($pdo, 'company_logo_width', '160');
$logoPath    = fms_get_setting($pdo, 'company_logo', '');
$logoExists  = ($logoPath !== '' && file_exists(__DIR__ . '/../' . ltrim($logoPath, '/')));
?>

<div class="module-card" style="background:#fff;border:1px solid #dbe4f0;border-radius:12px;padding:24px;max-width:860px;margin:20px auto;font-family:Segoe UI,Arial,sans-serif;">
    <div style="border-bottom:2px solid #0b4da2;padding-bottom:12px;margin-bottom:20px;">
        <h2 style="margin:0;color:#0b4da2;font-size:22px;">Logo &amp; Branding Maintenance</h2>
        <p style="margin:4px 0 0;color:#5a6b82;font-size:13px;">Manage the official logo displayed on the login page, sidebar, vouchers, and financial reports.</p>
    </div>

    <?php if ($msg !== ''): ?>
        <div style="padding:12px 16px;border-radius:8px;margin-bottom:18px;font-size:14px;
            background:<?= $msgType === 'success' ? '#e8f4fd' : '#fdecea' ?>;
            color:<?= $msgType === 'success' ? '#0b4da2' : '#b71c1c' ?>;
            border:1px solid <?= $msgType === 'success' ? '#b8d7f4' : '#f5c2c0' ?>;">
            <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1.2fr;gap:24px;align-items:start;">
        <!-- Current Logo Preview -->
        <div style="background:#f5f8fc;border:1px dashed #b0c4de;border-radius:10px;padding:20px;text-align:center;">
            <div style="font-size:12px;font-weight:600;color:#5a6b82;text-transform:uppercase;margin-bottom:14px;">Current Logo Preview</div>
            <?php if ($logoExists): ?>
                <img src="<?= htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>?v=<?= time() ?>"
                     alt="Company Logo"
                     style="max-width:<?= $logoWidth ?>px;max-height:140px;object-fit:contain;margin-bottom:14px;">
                <form method="post" onsubmit="return confirm('Remove the current company logo?');">
                    <input type="hidden" name="action" value="remove_logo">
                    <button type="submit" style="background:#fff;color:#b71c1c;border:1px solid #d9534f;padding:7px 14px;border-radius:6px;cursor:pointer;font-size:13px;">
                        Remove Logo
                    </button>
                </form>
            <?php else: ?>
                <div style="padding:28px 10px;color:#7a8ca3;font-size:14px;">No custom logo uploaded yet.</div>
            <?php endif; ?>
        </div>

        <!-- Upload & Branding Forms -->
        <div>
            <form method="post" enctype="multipart/form-data" style="margin-bottom:22px;">
                <input type="hidden" name="action" value="upload_logo">
                <label style="display:block;font-weight:600;color:#1e293b;margin-bottom:6px;font-size:14px;">Upload New Logo</label>
                <input type="file" name="logo_file" accept=".png,.jpg,.jpeg,.webp,.svg" required
                       style="display:block;width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:6px;margin-bottom:8px;font-size:13px;">
                <div style="font-size:12px;color:#64748b;margin-bottom:12px;">Accepted: PNG, JPG, WEBP, SVG (max 3 MB). Transparent PNG recommended.</div>
                <button type="submit" style="background:#0b4da2;color:#fff;border:none;padding:9px 18px;border-radius:6px;cursor:pointer;font-weight:600;font-size:13px;">
                    Upload &amp; Apply Logo
                </button>
            </form>

            <form method="post" style="border-top:1px solid #e2e8f0;padding-top:16px;">
                <input type="hidden" name="action" value="save_branding">
                <div style="margin-bottom:12px;">
                    <label style="display:block;font-weight:600;color:#1e293b;margin-bottom:5px;font-size:13px;">Company Display Name</label>
                    <input type="text" name="company_name" value="<?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?>"
                           style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;box-sizing:border-box;">
                </div>
                <div style="margin-bottom:14px;">
                    <label style="display:block;font-weight:600;color:#1e293b;margin-bottom:5px;font-size:13px;">Logo Display Width (px)</label>
                    <input type="number" name="company_logo_width" min="60" max="360" value="<?= $logoWidth ?>"
                           style="width:120px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                </div>
                <button type="submit" style="background:#1e3a8a;color:#fff;border:none;padding:8px 16px;border-radius:6px;cursor:pointer;font-weight:600;font-size:13px;">
                    Save Branding Settings
                </button>
            </form>
        </div>
    </div>
</div>
