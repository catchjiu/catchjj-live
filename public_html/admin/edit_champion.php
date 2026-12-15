<?php
/**
 * Edit Champion Page
 * Form for creating or editing a champion
 */

require_once '../db_config.php';
require_once 'admin_auth.php';

requireAdminAccess(['admin', 'coach']);

$champion = null;
$champion_id = $_GET['id'] ?? null;

if ($champion_id) {
    $sql  = "SELECT * FROM champions WHERE id = ?";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "i", $champion_id);
    mysqli_stmt_execute($stmt);
    $result   = mysqli_stmt_get_result($stmt);
    $champion = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$champion) {
        header('Location: manage_champions.php?error=' . urlencode('Champion not found'));
        exit;
    }
}

// -------------------------------------------------------
// Resize & compress image using PHP GD (server-side)
// Returns true on success, false on failure.
// Always saves output as JPEG for consistent file sizes.
// -------------------------------------------------------
function processUploadedImage(string $src_path, string $dst_path, int $max_w = 800, int $max_h = 1200): bool {
    if (!function_exists('imagecreatefromjpeg')) {
        return copy($src_path, $dst_path);
    }

    $info = @getimagesize($src_path);
    if (!$info) return false;

    [$orig_w, $orig_h] = $info;
    $mime = $info['mime'];

    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($src_path),
        'image/png'  => @imagecreatefrompng($src_path),
        'image/gif'  => @imagecreatefromgif($src_path),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src_path) : false,
        default      => false,
    };

    if (!$src) return copy($src_path, $dst_path);

    // Scale down only — never upscale
    $scale = min($max_w / $orig_w, $max_h / $orig_h, 1.0);
    $new_w = max(1, (int) round($orig_w * $scale));
    $new_h = max(1, (int) round($orig_h * $scale));

    $dst = imagecreatetruecolor($new_w, $new_h);
    if (!$dst) { imagedestroy($src); return false; }

    // White background (handles PNG transparency gracefully)
    imagefilledrectangle($dst, 0, 0, $new_w, $new_h, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_w, $new_h, $orig_w, $orig_h);

    $ok = imagejpeg($dst, $dst_path, 82);

    imagedestroy($src);
    imagedestroy($dst);
    return $ok;
}

// Handle AJAX image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['portrait_image'])) {
    header('Content-Type: application/json');

    $upload_dir = '../uploads/champions/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file    = $_FILES['portrait_image'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, GIF, WebP.']);
        exit;
    }

    if ($file['size'] > 8 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum 8 MB.']);
        exit;
    }

    // Always output as .jpg after GD compression
    $filename  = 'champion_' . time() . '_' . uniqid() . '.jpg';
    $temp_path = $upload_dir . 'tmp_' . $filename;
    $dest_path = $upload_dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $temp_path)) {
        if (!processUploadedImage($temp_path, $dest_path)) {
            rename($temp_path, $dest_path); // fallback: use original
        } else {
            @unlink($temp_path);
        }
        echo json_encode(['success' => true, 'url' => 'uploads/champions/' . $filename]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error saving uploaded file.']);
    }
    exit;
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $champion ? 'Edit' : 'Add'; ?> Champion - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container { max-width: 900px; margin: 0 auto; }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            transition: all 0.3s;
        }
        .back-link:hover { background: rgba(255,255,255,0.3); }

        .form-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .form-header { margin-bottom: 30px; }
        .form-header h1 { font-size: 32px; color: #333; font-weight: 700; margin-bottom: 10px; }

        .form-group { margin-bottom: 25px; }
        .form-group label {
            display: block; font-weight: 600; color: #333;
            margin-bottom: 8px; font-size: 14px;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group textarea,
        .form-group select {
            width: 100%; padding: 12px 15px;
            border: 2px solid #e8e8e8; border-radius: 8px;
            font-size: 16px; transition: all 0.3s;
        }
        .form-group input[type="text"]:focus,
        .form-group input[type="number"]:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none; border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        .form-group textarea { min-height: 120px; resize: vertical; }
        .form-group small { display: block; color: #666; margin-top: 5px; font-size: 13px; }

        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .checkbox-group input[type="checkbox"] { width: 20px; height: 20px; cursor: pointer; }

        /* --- Portrait upload area --- */
        .image-upload-section { margin-bottom: 25px; }

        .file-drop-area {
            border: 2px dashed #667eea;
            border-radius: 8px;
            padding: 24px 16px;
            text-align: center;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.25s;
            user-select: none;
        }
        .file-drop-area:hover,
        .file-drop-area.dragover { background: #eef0ff; border-color: #4a5fd4; }
        .file-drop-area input[type="file"] { display: none; }
        .file-drop-area .drop-icon { font-size: 38px; margin-bottom: 8px; }
        .file-drop-area p { color: #555; font-size: 14px; margin: 3px 0; }
        .file-drop-area .choose-btn {
            display: inline-block; margin-top: 10px; padding: 7px 20px;
            background: #667eea; color: white; border-radius: 6px; font-size: 13px; font-weight: 600;
        }

        /* 2:3 portrait preview */
        .image-preview {
            width: 100%; max-width: 180px;
            aspect-ratio: 2 / 3;
            background: #f0f0f0;
            border: 2px dashed #ddd;
            border-radius: 8px;
            margin-top: 14px;
            overflow: hidden;
        }
        .image-preview img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .image-preview-placeholder {
            width: 100%; height: 100%;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            color: #bbb;
        }
        .image-preview-placeholder .ph-icon { font-size: 36px; }
        .image-preview-placeholder span { font-size: 12px; margin-top: 6px; }

        .upload-status {
            display: none; align-items: center; gap: 8px;
            margin-top: 10px; font-size: 13px; color: #667eea;
        }
        .upload-status.visible { display: flex; }
        .upload-spinner {
            width: 15px; height: 15px;
            border: 2px solid #c5caee; border-top-color: #667eea;
            border-radius: 50%; animation: spin 0.7s linear infinite; flex-shrink: 0;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* --- Buttons --- */
        .btn {
            padding: 14px 28px; border: none; border-radius: 8px; font-size: 16px;
            font-weight: 600; cursor: pointer; text-decoration: none;
            display: inline-block; transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102,126,234,0.4); }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }

        .form-actions { display: flex; gap: 15px; margin-top: 30px; }

        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: 600; }
        .alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }

        /* =====================================================
           CROP MODAL
           Portrait mask: bright 2:3 window, dark outside
        ===================================================== */
        #cropModal {
            display: none;
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.93);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .crop-inner {
            background: #16213e;
            border-radius: 14px;
            padding: 22px 24px 24px;
            width: calc(100% - 32px);
            max-width: 760px;
            max-height: calc(100vh - 32px);
            display: flex;
            flex-direction: column;
            gap: 14px;
            overflow: hidden;
        }

        .crop-header { color: #fff; }
        .crop-header h3 { font-size: 17px; font-weight: 700; margin-bottom: 3px; }
        .crop-header p  { font-size: 12px; color: #8892b0; }

        .crop-canvas-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            background: #0d1117;
            border-radius: 8px;
            overflow: hidden;
            flex: 1;
            min-height: 0;
        }

        #cropCanvas {
            display: block;
            max-width: 100%;
            max-height: 100%;
            cursor: grab;
            touch-action: none;
        }
        #cropCanvas:active { cursor: grabbing; }

        .crop-controls {
            display: flex; align-items: center; gap: 10px;
            color: #8892b0; font-size: 12px;
        }
        .crop-controls input[type="range"] {
            flex: 1; accent-color: #667eea;
            height: 4px; cursor: pointer;
        }
        .crop-size-label { min-width: 36px; text-align: right; }

        .crop-footer { display: flex; gap: 10px; }
        .crop-footer .btn { padding: 10px 20px; font-size: 14px; }
    </style>
</head>
<body>

<!-- ===================== CROP MODAL ===================== -->
<div id="cropModal" role="dialog" aria-modal="true" aria-label="Crop portrait image">
    <div class="crop-inner">
        <div class="crop-header">
            <h3>✂️ Crop Portrait — 2:3 ratio</h3>
            <p>Drag the <strong style="color:#fff">bright window</strong> to reposition · Resize with the slider · Image is auto-compressed on upload</p>
        </div>
        <div class="crop-canvas-wrap">
            <canvas id="cropCanvas"></canvas>
        </div>
        <div class="crop-controls">
            <span>Crop size</span>
            <input type="range" id="cropSizeSlider" min="15" max="100" value="100">
            <span class="crop-size-label" id="cropSizeLabel">100%</span>
        </div>
        <div class="crop-footer">
            <button type="button" class="btn btn-primary" onclick="applyCrop()">✓ Apply &amp; Upload</button>
            <button type="button" class="btn btn-secondary" onclick="closeCropModal()">Cancel</button>
        </div>
    </div>
</div>

<div class="container">
    <a href="manage_champions.php" class="back-link">← Back to Champions</a>

    <div class="form-container">
        <div class="form-header">
            <h1><?php echo $champion ? 'Edit Champion' : 'Add New Champion'; ?></h1>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>

        <form id="championForm" method="POST" action="champions_handler.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <?php if ($champion): ?>
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($champion['id']); ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="name">Name *</label>
                <input type="text" id="name" name="name"
                       value="<?php echo htmlspecialchars($champion['name'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label for="belt_level">Belt Level *</label>
                <input type="text" id="belt_level" name="belt_level"
                       value="<?php echo htmlspecialchars($champion['belt_level'] ?? ''); ?>"
                       placeholder="e.g., Black Belt, Brown Belt, Purple Belt" required>
                <small>Enter the champion's current belt level</small>
            </div>

            <div class="form-group">
                <label for="champion_type">Champion Type *</label>
                <select id="champion_type" name="champion_type" required>
                    <option value="adult" <?php echo ($champion && $champion['champion_type'] === 'adult') || !$champion ? 'selected' : ''; ?>>Adult</option>
                    <option value="child" <?php echo ($champion && $champion['champion_type'] === 'child') ? 'selected' : ''; ?>>Child</option>
                </select>
                <small>Select whether this champion is an adult or child</small>
            </div>

                <!-- Medal counts -->
                <div class="form-group">
                    <label>Medal Count</label>
                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
                        <div>
                            <label for="medals_gold" style="display:flex;align-items:center;gap:6px;font-size:13px;color:#b8860b;font-weight:700;margin-bottom:6px;">
                                🥇 Gold
                            </label>
                            <input type="number" id="medals_gold" name="medals_gold" min="0"
                                   value="<?php echo (int)($champion['medals_gold'] ?? 0); ?>"
                                   style="text-align:center;border-color:#d4af37;">
                        </div>
                        <div>
                            <label for="medals_silver" style="display:flex;align-items:center;gap:6px;font-size:13px;color:#6b7280;font-weight:700;margin-bottom:6px;">
                                🥈 Silver
                            </label>
                            <input type="number" id="medals_silver" name="medals_silver" min="0"
                                   value="<?php echo (int)($champion['medals_silver'] ?? 0); ?>"
                                   style="text-align:center;border-color:#9ca3af;">
                        </div>
                        <div>
                            <label for="medals_bronze" style="display:flex;align-items:center;gap:6px;font-size:13px;color:#92400e;font-weight:700;margin-bottom:6px;">
                                🥉 Bronze
                            </label>
                            <input type="number" id="medals_bronze" name="medals_bronze" min="0"
                                   value="<?php echo (int)($champion['medals_bronze'] ?? 0); ?>"
                                   style="text-align:center;border-color:#c97c44;">
                        </div>
                    </div>
                    <small>Enter the total number of competition medals for each tier.</small>
                </div>

            <div class="form-group">
                <label for="display_order">Display Order</label>
                <input type="number" id="display_order" name="display_order"
                       value="<?php echo htmlspecialchars($champion['display_order'] ?? 0); ?>" min="0">
                <small>Lower numbers appear first. Use this to control the order champions appear on the page.</small>
            </div>

            <!-- Portrait image upload -->
            <div class="form-group image-upload-section">
                <label>Portrait Image <span style="font-weight:400;color:#888;">(2:3 portrait · auto-cropped &amp; compressed)</span></label>

                <div class="file-drop-area" id="dropArea"
                     onclick="document.getElementById('fileInput').click()">
                    <input type="file" id="fileInput" accept="image/*"
                           onchange="openCropModal(this.files[0])">
                    <div class="drop-icon">📷</div>
                    <p><strong>Click to choose</strong> or drag &amp; drop an image</p>
                    <p style="color:#999;font-size:12px;">JPG · PNG · WebP · GIF &nbsp;|&nbsp; Max 8 MB</p>
                    <span class="choose-btn">Choose File</span>
                </div>

                <div class="upload-status" id="uploadStatus">
                    <div class="upload-spinner"></div>
                    <span>Uploading &amp; compressing…</span>
                </div>

                <!-- 2:3 portrait thumbnail preview -->
                <div class="image-preview" id="imagePreview">
                    <?php if ($champion && !empty($champion['portrait_image'])): ?>
                        <img src="../<?php echo htmlspecialchars($champion['portrait_image']); ?>"
                             alt="Champion portrait">
                    <?php else: ?>
                        <div class="image-preview-placeholder">
                            <span class="ph-icon">🏆</span>
                            <span>No image</span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Carries the saved URL path into the form submission -->
                <input type="hidden" id="portrait_image_path" name="portrait_image"
                       value="<?php echo htmlspecialchars($champion['portrait_image'] ?? ''); ?>">
                <small>Auto-resized to max 800 × 1200 px and saved as JPEG (82 % quality).</small>
            </div>

            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="is_active" name="is_active"
                           <?php echo ($champion && $champion['is_active']) || !$champion ? 'checked' : ''; ?>>
                    <label for="is_active">Active (show on public page)</label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Champion</button>
                <a href="manage_champions.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
// =======================================================
// 2:3 Portrait crop mask
// Width : Height = 2 : 3  →  ratio = 0.6667
// =======================================================
const PORTRAIT_RATIO = 2 / 3;

const cropper = {
    img: null,
    canvas: null,
    ctx: null,
    cw: 0, ch: 0,
    displayScale: 1,
    box: { x: 0, y: 0, w: 0, h: 0 },
    drag: { active: false, sx: 0, sy: 0, bx: 0, by: 0 },
    eventsReady: false,
};

// ---- Drag & Drop on the drop area ----
const dropArea = document.getElementById('dropArea');
dropArea.addEventListener('dragover', e => { e.preventDefault(); dropArea.classList.add('dragover'); });
dropArea.addEventListener('dragleave', () => dropArea.classList.remove('dragover'));
dropArea.addEventListener('drop', e => {
    e.preventDefault();
    dropArea.classList.remove('dragover');
    const f = e.dataTransfer.files[0];
    if (f && f.type.startsWith('image/')) openCropModal(f);
});

// ---- Open crop modal ----
function openCropModal(file) {
    if (!file) return;

    const reader = new FileReader();
    reader.onload = e => {
        const img = new Image();
        img.onload = () => {
            cropper.img = img;
            initCanvas();
            document.getElementById('cropModal').style.display = 'flex';
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);

    // Reset so the same file can be re-chosen
    document.getElementById('fileInput').value = '';
}

function closeCropModal() {
    document.getElementById('cropModal').style.display = 'none';
}

// Backdrop click closes modal
document.getElementById('cropModal').addEventListener('click', function(e) {
    if (e.target === this) closeCropModal();
});

// ---- Initialise canvas ----
function initCanvas() {
    const img    = cropper.img;
    const canvas = document.getElementById('cropCanvas');

    const maxW = Math.min(window.innerWidth  - 80, 680);
    const maxH = Math.min(window.innerHeight - 260, 520);

    const scaleW = maxW / img.width;
    const scaleH = maxH / img.height;
    cropper.displayScale = Math.min(scaleW, scaleH, 1); // never upscale

    cropper.cw = Math.round(img.width  * cropper.displayScale);
    cropper.ch = Math.round(img.height * cropper.displayScale);

    canvas.width  = cropper.cw;
    canvas.height = cropper.ch;

    cropper.canvas = canvas;
    cropper.ctx    = canvas.getContext('2d');

    // Reset size slider
    const slider = document.getElementById('cropSizeSlider');
    slider.value = 100;
    document.getElementById('cropSizeLabel').textContent = '100%';

    resetBox(100);
    draw();
    attachEvents();
}

// Compute the crop box for a given size percentage, centred on the canvas
function resetBox(pct) {
    const pf  = pct / 100;
    let bh    = cropper.ch * pf;
    let bw    = bh * PORTRAIT_RATIO;

    if (bw > cropper.cw) {         // constrained by width
        bw = cropper.cw;
        bh = bw / PORTRAIT_RATIO;
    }

    cropper.box = {
        x: (cropper.cw - bw) / 2,
        y: (cropper.ch - bh) / 2,
        w: bw,
        h: bh,
    };
}

// ---- Draw the crop mask ----
function draw() {
    const { ctx, img, cw, ch, box: b } = cropper;

    // 1. Full image (will be darkened by overlay)
    ctx.drawImage(img, 0, 0, cw, ch);

    // 2. Dark overlay everywhere
    ctx.fillStyle = 'rgba(0,0,0,0.58)';
    ctx.fillRect(0, 0, cw, ch);

    // 3. Reveal original brightness inside crop box via clip
    ctx.save();
    ctx.beginPath();
    ctx.rect(b.x, b.y, b.w, b.h);
    ctx.clip();
    ctx.drawImage(img, 0, 0, cw, ch);
    ctx.restore();

    // 4. Crop border
    ctx.strokeStyle = 'rgba(255,255,255,0.9)';
    ctx.lineWidth   = 2;
    ctx.strokeRect(b.x, b.y, b.w, b.h);

    // 5. Rule-of-thirds guides
    ctx.strokeStyle = 'rgba(255,255,255,0.22)';
    ctx.lineWidth   = 1;
    for (let i = 1; i <= 2; i++) {
        const vx = b.x + b.w * i / 3;
        ctx.beginPath(); ctx.moveTo(vx, b.y); ctx.lineTo(vx, b.y + b.h); ctx.stroke();
        const hy = b.y + b.h * i / 3;
        ctx.beginPath(); ctx.moveTo(b.x, hy); ctx.lineTo(b.x + b.w, hy); ctx.stroke();
    }

    // 6. Corner handles
    const hs = 9;
    ctx.fillStyle = '#ffffff';
    [[b.x, b.y], [b.x + b.w, b.y], [b.x, b.y + b.h], [b.x + b.w, b.y + b.h]].forEach(([hx, hy]) => {
        ctx.fillRect(hx - hs / 2, hy - hs / 2, hs, hs);
    });
}

// ---- Pointer events (mouse + touch) ----
function attachEvents() {
    if (cropper.eventsReady) return;
    cropper.eventsReady = true;

    const canvas = document.getElementById('cropCanvas');

    canvas.addEventListener('mousedown', startDrag);
    document.addEventListener('mousemove', doDrag);
    document.addEventListener('mouseup',   endDrag);

    canvas.addEventListener('touchstart', e => { e.preventDefault(); startDrag(e.touches[0]); }, { passive: false });
    document.addEventListener('touchmove', e => {
        if (cropper.drag.active) { e.preventDefault(); doDrag(e.touches[0]); }
    }, { passive: false });
    document.addEventListener('touchend', endDrag);
}

function canvasXY(e) {
    const r = cropper.canvas.getBoundingClientRect();
    // Account for CSS-scaled canvas
    return {
        x: (e.clientX - r.left) * (cropper.cw / r.width),
        y: (e.clientY - r.top)  * (cropper.ch / r.height),
    };
}

function inBox(px, py) {
    const b = cropper.box;
    return px >= b.x && px <= b.x + b.w && py >= b.y && py <= b.y + b.h;
}

function startDrag(e) {
    const { x, y } = canvasXY(e);
    if (!inBox(x, y)) return;
    cropper.drag = { active: true, sx: x, sy: y, bx: cropper.box.x, by: cropper.box.y };
}

function doDrag(e) {
    if (!cropper.canvas) return;
    const { x, y } = canvasXY(e);

    if (!cropper.drag.active) {
        cropper.canvas.style.cursor = inBox(x, y) ? 'grab' : 'default';
        return;
    }

    const b  = cropper.box;
    const dx = x - cropper.drag.sx;
    const dy = y - cropper.drag.sy;
    b.x = Math.max(0, Math.min(cropper.cw - b.w, cropper.drag.bx + dx));
    b.y = Math.max(0, Math.min(cropper.ch - b.h, cropper.drag.by + dy));
    draw();
}

function endDrag() {
    cropper.drag.active = false;
    if (cropper.canvas) cropper.canvas.style.cursor = 'grab';
}

// ---- Crop-size slider ----
document.getElementById('cropSizeSlider').addEventListener('input', function () {
    const pct = parseInt(this.value);
    document.getElementById('cropSizeLabel').textContent = pct + '%';

    // Remember centre so the box stays centred on the same subject
    const cx = cropper.box.x + cropper.box.w / 2;
    const cy = cropper.box.y + cropper.box.h / 2;

    resetBox(pct);

    cropper.box.x = Math.max(0, Math.min(cropper.cw - cropper.box.w, cx - cropper.box.w / 2));
    cropper.box.y = Math.max(0, Math.min(cropper.ch - cropper.box.h, cy - cropper.box.h / 2));

    draw();
});

// ---- Apply crop → encode → upload ----
function applyCrop() {
    const { img, box: b, displayScale: s } = cropper;

    // Map canvas crop box back to original image coordinates
    const srcX = b.x / s;
    const srcY = b.y / s;
    const srcW = b.w / s;
    const srcH = b.h / s;

    // Cap output at 800 px wide (server GD also enforces 800×1200 max)
    const outW = Math.min(Math.round(srcW), 800);
    const outH = Math.round(outW / PORTRAIT_RATIO);

    const out = document.createElement('canvas');
    out.width  = outW;
    out.height = outH;
    out.getContext('2d').drawImage(img, srcX, srcY, srcW, srcH, 0, 0, outW, outH);

    // Encode as JPEG at 87% — server re-compresses at 82%
    out.toBlob(blob => {
        closeCropModal();
        uploadBlob(blob);
    }, 'image/jpeg', 0.87);
}

// ---- Upload blob to server ----
function uploadBlob(blob) {
    const status = document.getElementById('uploadStatus');
    status.classList.add('visible');

    const fd = new FormData();
    fd.append('portrait_image', blob, 'portrait_' + Date.now() + '.jpg');

    fetch('edit_champion.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            status.classList.remove('visible');
            if (data.success) {
                document.getElementById('portrait_image_path').value = data.url;
                document.getElementById('imagePreview').innerHTML =
                    '<img src="../' + data.url + '?t=' + Date.now() + '" alt="Champion portrait">';
            } else {
                alert('Upload failed: ' + data.message);
            }
        })
        .catch(err => {
            status.classList.remove('visible');
            alert('Upload error: ' + err);
        });
}
</script>
</body>
</html>
