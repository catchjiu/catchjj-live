<?php
// THE FIX: Include the database config FIRST.
require_once "../db_config.php";

// Now that the settings are loaded, start the session.
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin']);

$user_id = $_SESSION['id'];

// --- Fetch all coaches for the dropdown ---
$coaches = [];
$coaches_sql = "SELECT id, first_name, last_name FROM users WHERE role IN ('coach', 'admin') ORDER BY first_name, last_name";
if ($stmt_coaches = mysqli_prepare($link, $coaches_sql)) {
    mysqli_stmt_execute($stmt_coaches);
    $result_coaches = mysqli_stmt_get_result($stmt_coaches);
    while ($row = mysqli_fetch_assoc($result_coaches)) {
        $coaches[] = $row;
    }
    mysqli_stmt_close($stmt_coaches);
}

// --- Fetch existing technique posts ---
$techniques = [];
$techniques_sql = "SELECT t.*, CONCAT(u.first_name, ' ', u.last_name) as coach_name 
                   FROM technique_of_the_week t 
                   LEFT JOIN users u ON t.coach_id = u.id 
                   ORDER BY t.created_at DESC";
if ($stmt_techniques = mysqli_prepare($link, $techniques_sql)) {
    mysqli_stmt_execute($stmt_techniques);
    $result_techniques = mysqli_stmt_get_result($stmt_techniques);
    while ($row = mysqli_fetch_assoc($result_techniques)) {
        $techniques[] = $row;
    }
    mysqli_stmt_close($stmt_techniques);
}

mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Technique - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        .ql-editor { min-height: 200px; }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <span class="font-bold text-xl text-gray-800" data-en="Admin Dashboard - Manage Technique" data-zh="管理技术教程">Admin Dashboard - Manage Technique</span>
            <div class="flex items-center space-x-6">
                <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition font-medium text-sm">中文</button>
                <a href="admin_dashboard.php" class="text-gray-700 hover:text-blue-600 font-medium">← <span data-en="Back to Dashboard" data-zh="返回仪表盘">Back to Dashboard</span></a>
                <a href="../logout.php" class="bg-red-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-red-700 transition" data-en="Logout" data-zh="退出登录">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Page Content -->
    <div class="container mx-auto px-6 py-12">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-4xl font-black text-gray-800" data-en="Manage Technique Posts" data-zh="管理技术教程">Manage Technique Posts</h1>
            <button id="add-technique-btn" class="bg-blue-600 text-white font-bold py-3 px-6 rounded-lg hover:bg-blue-700 transition">
                <span data-en="+ Add New Technique" data-zh="+ 添加新技术">+ Add New Technique</span>
            </button>
        </div>

        <!-- Technique Posts Table -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Title</th>
                            <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Coach</th>
                            <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Language</th>
                            <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Tags</th>
                            <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Date Posted</th>
                            <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($techniques)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No technique posts found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($techniques as $post): ?>
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($post['title']); ?></div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($post['coach_name'] ?? 'Unknown'); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $post['language_tag'] === 'English' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'; ?>">
                                            <?php echo htmlspecialchars($post['language_tag']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        <?php 
                                        $post_tags = explode(',', $post['tags']);
                                        foreach ($post_tags as $tag): 
                                            if (!empty($tag)): ?>
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800 mr-1"><?php echo htmlspecialchars($tag); ?></span>
                                            <?php endif; 
                                        endforeach; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500"><?php echo date('F j, Y', strtotime($post['created_at'])); ?></td>
                                    <td class="px-6 py-4 text-sm font-medium">
                                        <button class="edit-technique-btn text-indigo-600 hover:text-indigo-900 mr-3" 
                                                data-id="<?php echo $post['id']; ?>"
                                                data-title="<?php echo htmlspecialchars($post['title']); ?>"
                                                data-youtube_url="<?php echo htmlspecialchars($post['youtube_url']); ?>"
                                                data-description_html="<?php echo htmlspecialchars($post['description']); ?>"
                                                data-tags="<?php echo htmlspecialchars($post['tags']); ?>"
                                                data-language_tag="<?php echo htmlspecialchars($post['language_tag']); ?>"
                                                data-coach_id="<?php echo $post['coach_id']; ?>">
                                            Edit
                                        </button>
                                        <button class="delete-technique-btn text-red-600 hover:text-red-900" data-id="<?php echo $post['id']; ?>">
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add/Edit Technique Modal -->
    <div id="technique-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-4xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center pb-3 border-b">
                <h3 id="modal-title" class="text-2xl font-bold">Add New Technique</h3>
                <button id="close-modal-btn" class="text-gray-700 text-3xl leading-none hover:text-black">&times;</button>
            </div>
            
            <form id="technique-form" class="mt-6 space-y-6" action="technique_handler.php" method="POST">
                <input type="hidden" id="action" name="action" value="create">
                <input type="hidden" id="post_id" name="post_id" value="">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700">Title</label>
                        <input type="text" name="title" id="title" class="mt-1 block w-full p-2 border border-gray-300 rounded-md" required>
                    </div>
                    <div>
                        <label for="coach_id" class="block text-sm font-medium text-gray-700">Post as Coach</label>
                        <select name="coach_id" id="coach_id" class="mt-1 block w-full p-2 border border-gray-300 rounded-md" required>
                            <option value="">Select a coach...</option>
                            <?php foreach ($coaches as $coach): ?>
                                <option value="<?php echo $coach['id']; ?>">
                                    <?php echo htmlspecialchars($coach['first_name'] . ' ' . $coach['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label for="youtube_url" class="block text-sm font-medium text-gray-700">YouTube URL</label>
                    <input type="url" name="youtube_url" id="youtube_url" class="mt-1 block w-full p-2 border border-gray-300 rounded-md" required>
                </div>
                
                <div>
                    <label for="language_tag" class="block text-sm font-medium text-gray-700">Language</label>
                    <select name="language_tag" id="language_tag" class="mt-1 block w-full p-2 border border-gray-300 rounded-md" required>
                        <option value="English">English</option>
                        <option value="中文">中文</option>
                    </select>
                </div>
                
                <div>
                    <button type="button" id="tags-toggle" class="flex items-center justify-between w-full p-3 text-left bg-gray-50 border border-gray-300 rounded-md hover:bg-gray-100 transition">
                        <span class="text-sm font-medium text-gray-700">Select Tags</span>
                        <svg id="tags-arrow" class="w-5 h-5 text-gray-500 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div id="tags-container" class="hidden mt-2 p-3 bg-gray-50 border border-gray-300 rounded-md">
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="guard" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Guard</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="sweep" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Sweep</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="half guard" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Half Guard</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="mount" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Mount</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="back" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Back</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="guard passing" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Guard Passing</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="half guard passing" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Half Guard Passing</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="submission" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Submission</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="judo" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Judo</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="wrestling" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Wrestling</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="side control" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Side Control</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="tags[]" value="kesi gatame" class="mr-2 rounded">
                                <span class="text-sm text-gray-700">Kesi Gatame</span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                    <div id="editor" class="mt-1 border border-gray-300 rounded-md"></div>
                    <input type="hidden" id="description" name="description">
                </div>
                
                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" id="cancel-btn" class="bg-gray-300 text-gray-700 font-bold py-2 px-6 rounded-lg hover:bg-gray-400 transition">
                        Cancel
                    </button>
                    <button type="submit" id="save-btn" class="bg-blue-600 text-white font-bold py-2 px-6 rounded-lg hover:bg-blue-700 transition">
                        Save Technique
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const addTechniqueBtn = document.getElementById('add-technique-btn');
            const techniqueModal = document.getElementById('technique-modal');
            const closeModalBtn = document.getElementById('close-modal-btn');
            const cancelBtn = document.getElementById('cancel-btn');
            const techniqueForm = document.getElementById('technique-form');
            const modalTitle = document.getElementById('modal-title');
            const editTechniqueBtns = document.querySelectorAll('.edit-technique-btn');
            const deleteTechniqueBtns = document.querySelectorAll('.delete-technique-btn');
            const tagsToggle = document.getElementById('tags-toggle');
            const tagsContainer = document.getElementById('tags-container');
            const tagsArrow = document.getElementById('tags-arrow');
            const saveBtn = document.getElementById('save-btn');

            // Initialize Quill editor
            const quill = new Quill('#editor', {
                theme: 'snow',
                modules: {
                    toolbar: [
                        [{ 'header': [1, 2, false] }],
                        ['bold', 'italic', 'underline'],
                        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                        ['link']
                    ]
                }
            });

            function openModal() {
                techniqueModal.classList.remove('hidden');
                document.body.classList.add('modal-active');
            }

            function closeModal() {
                techniqueModal.classList.add('hidden');
                document.body.classList.remove('modal-active');
                techniqueForm.reset();
                quill.setContents([]);
                
                // Reset all tag checkboxes
                document.querySelectorAll('input[name="tags[]"]').forEach(checkbox => {
                    checkbox.checked = false;
                });
            }

            addTechniqueBtn.addEventListener('click', () => {
                modalTitle.textContent = 'Add New Technique';
                document.getElementById('action').value = 'create';
                document.getElementById('post_id').value = '';
                openModal();
            });

            closeModalBtn.addEventListener('click', closeModal);
            cancelBtn.addEventListener('click', closeModal);

            // Tags toggle functionality
            tagsToggle.addEventListener('click', () => {
                const isHidden = tagsContainer.classList.contains('hidden');
                tagsContainer.classList.toggle('hidden', !isHidden);
                tagsArrow.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
            });



            editTechniqueBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    modalTitle.textContent = 'Edit Technique';
                    document.getElementById('action').value = 'update';
                    document.getElementById('post_id').value = btn.dataset.id;
                    document.getElementById('title').value = btn.dataset.title;
                    document.getElementById('youtube_url').value = btn.dataset.youtube_url;
                    document.getElementById('coach_id').value = btn.dataset.coach_id;
                    document.getElementById('language_tag').value = btn.dataset.language_tag;
                    
                    // Handle tags checkboxes
                    const tags = btn.dataset.tags.split(',').map(tag => tag.trim());
                    document.querySelectorAll('input[name="tags[]"]').forEach(checkbox => {
                        checkbox.checked = tags.includes(checkbox.value);
                    });
                    
                    quill.root.innerHTML = btn.dataset.description_html;
                    openModal();
                });
            });

            deleteTechniqueBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    if (confirm('Are you sure you want to delete this technique post?')) {
                        const postId = btn.dataset.id;
                        const formData = new FormData();
                        formData.append('action', 'delete');
                        formData.append('post_id', postId);

                        fetch('technique_handler.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                window.location.reload();
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred while deleting the technique post.');
                        });
                    }
                });
            });

            techniqueForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                console.log('Form submitted');
                
                document.getElementById('description').value = quill.root.innerHTML;
                console.log('Description set:', document.getElementById('description').value);
                
                // Collect checked tags
                const checkedTags = [];
                document.querySelectorAll('input[name="tags[]"]:checked').forEach(checkbox => {
                    checkedTags.push(checkbox.value);
                });
                console.log('Checked tags:', checkedTags);
                
                const formData = new FormData(techniqueForm);
                
                // Keep tags as an array - don't convert to string
                formData.delete('tags[]');
                checkedTags.forEach(tag => {
                    formData.append('tags[]', tag);
                });
                
                console.log('Form data prepared, sending to technique_handler.php');
                
                try {
                    console.log('Sending form data to technique_handler.php...');
                    const response = await fetch('technique_handler.php', {
                        method: 'POST',
                        body: formData
                    });
                    console.log('Response received:', response);
                    console.log('Response status:', response.status);
                    console.log('Response headers:', response.headers);
                    
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    
                    const responseText = await response.text();
                    console.log('Raw response text:', responseText);
                    
                    let result;
                    try {
                        result = JSON.parse(responseText);
                        console.log('Parsed result:', result);
                    } catch (parseError) {
                        console.error('JSON parse error:', parseError);
                        console.error('Raw response that failed to parse:', responseText);
                        throw new Error('Invalid JSON response from server');
                    }

                    if (result.success) {
                        alert('Technique saved successfully!');
                        window.location.reload();
                    } else {
                        alert('Error: ' + result.message);
                    }
                } catch (error) {
                    console.error('Error during form submission:', error);
                    alert('An error occurred while saving the technique: ' + error.message);
                }
            });
        });
    </script>
<script src="admin_i18n.js"></script>
</body>
</html>
