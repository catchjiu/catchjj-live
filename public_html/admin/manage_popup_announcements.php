<?php
require_once "../db_config.php";
require_once "../includes/popup_announcement_helpers.php";
session_start();

if (!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true || !in_array($_SESSION["role"], ['admin', 'coach'])) {
    header("location: " . app_path('/admin/admin_login.php'));
    exit;
}

ensurePopupAnnouncementTables($link);
$popups = getAllPopupAnnouncements($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Popup Announcements — Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .ql-editor { min-height: 180px; }
        .ql-container { background: #fff; border-radius: 0 0 0.5rem 0.5rem; }
        .ql-toolbar { border-radius: 0.5rem 0.5rem 0 0; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

<nav class="bg-white shadow-md">
    <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-purple-600">Member Dashboard</p>
            <h1 class="text-xl font-bold text-gray-900">Popup Announcements</h1>
        </div>
        <div class="flex items-center gap-3">
            <a href="admin_dashboard.php" class="text-gray-600 hover:text-gray-900 font-medium text-sm">Dashboard</a>
            <button id="addPopupBtn" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg text-sm">+ New Popup</button>
        </div>
    </div>
</nav>

<div class="max-w-7xl mx-auto px-6 py-8">
    <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6 text-sm text-blue-900">
        <p class="font-semibold mb-1">How it works</p>
        <ul class="list-disc pl-5 space-y-1 text-blue-800">
            <li>Popups appear on the member dashboard after login (or every visit if you choose).</li>
            <li><strong>Not interested</strong> permanently hides that popup for the member.</li>
            <li><strong>Remind me later</strong> hides until their next login (or next dashboard visit).</li>
            <li>Use the rich text editor for English and Chinese content separately (text, lists, bold, images).</li>
            <li>Higher priority popups show first when multiple match the same member.</li>
        </ul>
    </div>

    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Audience</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Frequency</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Schedule</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Priority</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
            <?php if (empty($popups)): ?>
                <tr><td colspan="7" class="px-6 py-10 text-center text-gray-500">No popups yet. Click <strong>New Popup</strong> to create one.</td></tr>
            <?php else: foreach ($popups as $p): ?>
                <tr>
                    <td class="px-6 py-4">
                        <div class="font-semibold text-gray-900"><?php echo htmlspecialchars($p['name']); ?></div>
                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($p['title_en'] ?: $p['title_zh'] ?: '—'); ?></div>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-700"><?php echo htmlspecialchars(popupAudienceLabel($p['target_audience'])); ?></td>
                    <td class="px-6 py-4 text-sm text-gray-700"><?php echo htmlspecialchars(popupFrequencyLabel($p['show_frequency'])); ?></td>
                    <td class="px-6 py-4 text-xs text-gray-600">
                        <?php
                        $start = $p['starts_at'] ? date('M j, Y', strtotime($p['starts_at'])) : 'Any time';
                        $end = $p['ends_at'] ? date('M j, Y', strtotime($p['ends_at'])) : 'No end';
                        echo htmlspecialchars($start . ' → ' . $end);
                        ?>
                    </td>
                    <td class="px-6 py-4 text-sm font-mono"><?php echo (int)$p['priority']; ?></td>
                    <td class="px-6 py-4">
                        <button type="button" class="toggle-active text-xs font-bold px-2.5 py-1 rounded-full <?php echo $p['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'; ?>" data-id="<?php echo (int)$p['id']; ?>" data-active="<?php echo (int)$p['is_active']; ?>">
                            <?php echo $p['is_active'] ? 'Active' : 'Inactive'; ?>
                        </button>
                    </td>
                    <td class="px-6 py-4 text-sm space-x-2 whitespace-nowrap">
                        <button type="button" class="edit-popup text-blue-600 hover:text-blue-800 font-semibold" data-id="<?php echo (int)$p['id']; ?>">Edit</button>
                        <a href="../referral-popup.php?preview=<?php echo (int)$p['id']; ?>" target="_blank" class="text-purple-600 hover:text-purple-800 font-semibold">Preview</a>
                        <button type="button" class="delete-popup text-red-600 hover:text-red-800 font-semibold" data-id="<?php echo (int)$p['id']; ?>">Delete</button>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Modal -->
<div id="popupModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-gray-900/60" id="popupModalOverlay"></div>
    <div class="relative min-h-screen flex items-start justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl my-8">
            <div class="flex items-center justify-between px-6 py-4 border-b">
                <h2 id="popupModalTitle" class="text-xl font-bold text-gray-900">New Popup</h2>
                <button type="button" id="closePopupModal" class="text-gray-400 hover:text-gray-700 text-2xl leading-none">&times;</button>
            </div>
            <form id="popupForm" class="p-6 space-y-5 max-h-[80vh] overflow-y-auto">
                <input type="hidden" name="id" id="popupId" value="">

                <div class="grid md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Internal name *</label>
                        <input type="text" name="name" id="popupName" required class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="e.g. Referral July 2026">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Target audience</label>
                        <select name="target_audience" id="popupAudience" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <option value="all_members">All members</option>
                            <option value="expiry_7d">Membership expiring within 7 days</option>
                            <option value="expiry_3d">Membership expiring within 3 days</option>
                            <option value="low_class_credits">Class pass running low (below 2 credits)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Show frequency</label>
                        <select name="show_frequency" id="popupFrequency" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <option value="once_per_login">Once per login (default)</option>
                            <option value="every_visit">Every dashboard visit</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Priority</label>
                        <input type="number" name="priority" id="popupPriority" value="0" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <p class="text-xs text-gray-500 mt-1">Higher number shows first.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Active</label>
                        <label class="inline-flex items-center gap-2 mt-2"><input type="checkbox" name="is_active" id="popupActive" value="1" checked> <span class="text-sm">Show to matching members</span></label>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Start date (optional)</label>
                        <input type="datetime-local" name="starts_at" id="popupStarts" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">End date (optional)</label>
                        <input type="datetime-local" name="ends_at" id="popupEnds" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Badge (English)</label>
                        <input type="text" name="badge_en" id="badgeEn" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="Limited Time">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Badge (中文)</label>
                        <input type="text" name="badge_zh" id="badgeZh" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="限時優惠">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Title (English)</label>
                        <input type="text" name="title_en" id="titleEn" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Title (中文)</label>
                        <input type="text" name="title_zh" id="titleZh" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Icon (emoji)</label>
                        <input type="text" name="icon" id="popupIcon" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="&#128101;">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Header image URL</label>
                        <input type="text" name="image_url" id="popupImageUrl" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="uploads/popup_images/... or https://...">
                        <input type="file" id="popupImageFile" accept="image/*" class="mt-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Content (English)</label>
                    <div id="editorEn"></div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Content (中文)</label>
                    <div id="editorZh"></div>
                </div>

                <div class="grid md:grid-cols-2 gap-4 border-t pt-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Secondary button (English)</label>
                        <input type="text" name="btn_secondary_en" id="btnSecEn" value="Not interested" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Secondary button (中文)</label>
                        <input type="text" name="btn_secondary_zh" id="btnSecZh" value="不感興趣" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Primary button (English)</label>
                        <input type="text" name="btn_primary_en" id="btnPriEn" value="Remind me later" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Primary button (中文)</label>
                        <input type="text" name="btn_primary_zh" id="btnPriZh" value="稍後提醒我" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Primary button link (optional)</label>
                        <input type="text" name="btn_primary_url" id="btnPriUrl" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="/refer-a-friend.php">
                        <p class="text-xs text-gray-500 mt-1">If set, the primary button opens this page instead of closing the popup. Leave blank for remind-me-later behavior.</p>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t">
                    <button type="button" id="cancelPopupBtn" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold">Save Popup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
<script>
const handlerUrl = 'popup_announcement_handler.php';
const modal = document.getElementById('popupModal');
const form = document.getElementById('popupForm');

const quillEn = new Quill('#editorEn', {
    theme: 'snow',
    modules: {
        toolbar: {
            container: [
                [{ header: [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'link'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['image'],
                ['clean']
            ],
            handlers: {
                image: function() { selectLocalImage(quillEn); }
            }
        }
    }
});

const quillZh = new Quill('#editorZh', {
    theme: 'snow',
    modules: {
        toolbar: {
            container: [
                [{ header: [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'link'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['image'],
                ['clean']
            ],
            handlers: {
                image: function() { selectLocalImage(quillZh); }
            }
        }
    }
});

function selectLocalImage(quill) {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.click();
    input.onchange = () => {
        const file = input.files[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('action', 'upload_image');
        fd.append('image', file);
        fetch(handlerUrl, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (!data.success) { alert(data.message || 'Upload failed'); return; }
                const range = quill.getSelection(true);
                quill.insertEmbed(range.index, 'image', data.url);
            });
    };
}

document.getElementById('popupImageFile').addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('action', 'upload_image');
    fd.append('image', file);
    fetch(handlerUrl, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { alert(data.message || 'Upload failed'); return; }
            document.getElementById('popupImageUrl').value = data.url;
        });
});

function openModal(mode, popup) {
    modal.classList.remove('hidden');
    document.getElementById('popupModalTitle').textContent = mode === 'edit' ? 'Edit Popup' : 'New Popup';
    form.reset();
    quillEn.setContents([]);
    quillZh.setContents([]);
    document.getElementById('popupId').value = popup?.id || '';
    document.getElementById('popupActive').checked = popup ? popup.is_active === '1' : true;

    if (popup) {
        document.getElementById('popupName').value = popup.name || '';
        document.getElementById('popupAudience').value = popup.target_audience || 'all_members';
        document.getElementById('popupFrequency').value = popup.show_frequency || 'once_per_login';
        document.getElementById('popupPriority').value = popup.priority || 0;
        document.getElementById('popupStarts').value = popup.starts_at ? popup.starts_at.replace(' ', 'T').slice(0, 16) : '';
        document.getElementById('popupEnds').value = popup.ends_at ? popup.ends_at.replace(' ', 'T').slice(0, 16) : '';
        document.getElementById('badgeEn').value = popup.badge_en || '';
        document.getElementById('badgeZh').value = popup.badge_zh || '';
        document.getElementById('titleEn').value = popup.title_en || '';
        document.getElementById('titleZh').value = popup.title_zh || '';
        document.getElementById('popupIcon').value = popup.icon || '';
        document.getElementById('popupImageUrl').value = popup.image_url || '';
        document.getElementById('btnSecEn').value = popup.btn_secondary_en || 'Not interested';
        document.getElementById('btnSecZh').value = popup.btn_secondary_zh || '不感興趣';
        document.getElementById('btnPriEn').value = popup.btn_primary_en || 'Remind me later';
        document.getElementById('btnPriZh').value = popup.btn_primary_zh || '稍後提醒我';
        document.getElementById('btnPriUrl').value = popup.btn_primary_url || '';
        if (popup.content_en) quillEn.root.innerHTML = popup.content_en;
        if (popup.content_zh) quillZh.root.innerHTML = popup.content_zh;
    }
}

function closeModal() { modal.classList.add('hidden'); }

document.getElementById('addPopupBtn').addEventListener('click', () => openModal('create'));
document.getElementById('closePopupModal').addEventListener('click', closeModal);
document.getElementById('cancelPopupBtn').addEventListener('click', closeModal);
document.getElementById('popupModalOverlay').addEventListener('click', closeModal);

document.querySelectorAll('.edit-popup').forEach(btn => {
    btn.addEventListener('click', () => {
        const fd = new FormData();
        fd.append('action', 'get');
        fd.append('id', btn.dataset.id);
        fetch(handlerUrl, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (!data.success) { alert(data.message); return; }
                openModal('edit', data.popup);
            });
    });
});

document.querySelectorAll('.delete-popup').forEach(btn => {
    btn.addEventListener('click', () => {
        if (!confirm('Delete this popup?')) return;
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', btn.dataset.id);
        fetch(handlerUrl, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                alert(data.message || (data.success ? 'Deleted' : 'Failed'));
                if (data.success) location.reload();
            });
    });
});

document.querySelectorAll('.toggle-active').forEach(btn => {
    btn.addEventListener('click', () => {
        const newActive = btn.dataset.active === '1' ? 0 : 1;
        const fd = new FormData();
        fd.append('action', 'toggle_active');
        fd.append('id', btn.dataset.id);
        fd.append('is_active', String(newActive));
        fetch(handlerUrl, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => { if (data.success) location.reload(); else alert('Could not update status'); });
    });
});

form.addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(form);
    fd.append('action', fd.get('id') ? 'update' : 'create');
    fd.append('content_en', quillEn.root.innerHTML);
    fd.append('content_zh', quillZh.root.innerHTML);
    fd.set('is_active', document.getElementById('popupActive').checked ? '1' : '0');

    fetch(handlerUrl, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            alert(data.message || (data.success ? 'Saved' : 'Failed'));
            if (data.success) location.reload();
        })
        .catch(() => alert('Network error'));
});
</script>
</body>
</html>
