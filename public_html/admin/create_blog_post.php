<?php
/**
 * Create Blog Post Interface
 * Rich text editor for creating blog posts with images and YouTube videos
 */

require_once '../db_config.php';
require_once 'admin_auth.php';

// Check if the user has admin access (including editor role for blog management)
requireAdminAccess(['admin', 'coach', 'editor']);

// Ensure editors can only access blog-related pages
requireBlogAccessOnly();

// Get all categories for the form
$categories_sql = "SELECT * FROM blog_categories ORDER BY name";
$categories_result = mysqli_query($link, $categories_sql);
$categories = [];
if ($categories_result) {
    while ($row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Blog Post - Admin</title>
    
    <!-- Quill Rich Text Editor -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: white;
            text-decoration: none;
            font-weight: 600;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #333;
            font-size: 32px;
        }
        
        .content {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input[type="text"],
        .form-group input[type="file"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        #editor-container,
        #editor-container-zh {
            height: 400px;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
        }
        
        .ql-editor {
            min-height: 350px;
            font-size: 16px;
        }
        
        .language-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }
        
        .category-selection {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 10px;
            margin: 10px 0;
        }
        
        .category-checkbox {
            display: flex;
            align-items: flex-start;
            padding: 10px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }
        
        .category-checkbox:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .category-checkbox input[type="checkbox"]:checked + .category-name {
            text-decoration: underline;
        }
        
        .category-checkbox input[type="checkbox"]:checked {
            accent-color: #667eea;
        }
        
        .language-section h3 {
            margin: 0 0 15px 0;
            color: #333;
            font-size: 18px;
        }
        
        .btn {
            padding: 14px 40px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            margin-right: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-draft {
            background: #ffc107;
            color: #333;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .image-preview {
            margin-top: 15px;
            display: none;
        }
        
        .image-preview img {
            max-width: 300px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .help-text {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }
        
        .content-size-warning {
            background: #d1ecf1;
            color: #0c5460;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 14px;
        }
        
        .content-flexibility-notice {
            background: #e8f5e8;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #28a745;
        }
        
        .content-flexibility-notice h4 {
            margin: 0 0 10px 0;
            color: #155724;
        }
        
        .content-flexibility-notice ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        
        .content-flexibility-notice li {
            margin: 5px 0;
        }
        
        .youtube-helper {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }
        
        .youtube-helper h4 {
            margin-bottom: 10px;
            color: #333;
        }
        
        .youtube-helper code {
            background: white;
            padding: 3px 8px;
            border-radius: 4px;
            color: #e83e8c;
            font-family: 'Courier New', monospace;
        }
        
        .status-buttons {
            display: flex;
            gap: 10px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="manage_blog.php" class="back-link">← Back to Blog Management</a>
        
        <div class="header">
            <h1>✍️ Create New Blog Post</h1>
        </div>
        
        <div class="content">
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    ❌ Error: <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>
            
            <form id="blog-form" method="POST" action="blog_post_handler_robust.php" enctype="multipart/form-data">
                <div class="language-section">
                    <h3>🇺🇸 English Content</h3>
                    <div class="form-group">
                        <label for="title">Post Title (English)</label>
                        <input type="text" id="title" name="title" placeholder="Enter your blog post title in English">
                        <div class="help-text">English title (required if no Chinese title provided)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="excerpt">Excerpt (Short Summary)</label>
                        <textarea id="excerpt" name="excerpt" rows="3" placeholder="A brief summary of your post in English (optional)"></textarea>
                        <div class="help-text">This will be displayed in the blog listing page</div>
                    </div>
                </div>
                
                <div class="language-section">
                    <h3>🇹🇼 繁體中文內容 (Traditional Chinese Content)</h3>
                    <div class="form-group">
                        <label for="title_zh">Post Title (繁體中文)</label>
                        <input type="text" id="title_zh" name="title_zh" placeholder="输入中文标题">
                        <div class="help-text">Traditional Chinese title (required if no English title provided)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="excerpt_zh">Excerpt (中文) - 简短摘要</label>
                        <textarea id="excerpt_zh" name="excerpt_zh" rows="3" placeholder="中文简短摘要（可选）"></textarea>
                        <div class="help-text">Chinese translation of the excerpt</div>
                    </div>
                    
                    <div class="form-group">
                        <label class="translation-check-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer; background: #fff3cd; padding: 15px; border-radius: 8px; border: 2px solid #ffc107;">
                            <input type="checkbox" id="translation_checked" name="translation_checked" value="1" 
                                   style="width: 20px; height: 20px; cursor: pointer; accent-color: #667eea;">
                            <span style="font-weight: 600; color: #333;">
                                ✓ Translation Checked
                                <span style="display: block; font-weight: 400; font-size: 14px; color: #666; margin-top: 3px;">
                                    Check this box to confirm the translation has been reviewed
                                </span>
                            </span>
                        </label>
                    </div>
                </div>
                
                <div class="content-flexibility-notice">
                    <h4>💡 Content Flexibility</h4>
                    <p>You can create posts with:</p>
                    <ul>
                        <li>✅ English only</li>
                        <li>✅ Chinese only</li>
                        <li>✅ Both languages</li>
                        <li>✅ With or without images</li>
                        <li>✅ Any combination you prefer</li>
                    </ul>
                </div>
                
                <div class="form-group">
                    <label for="featured_image">Featured Image (Optional)</label>
                    <input type="file" id="featured_image" name="featured_image" accept="image/*" onchange="previewImage(this)">
                    <div class="help-text">Recommended size: 1200x630px. Maximum file size: 5MB. <strong>Optional - you can create posts without images.</strong></div>
                    <div class="content-size-warning">
                        ℹ️ <strong>Image Guidelines:</strong> Images are optional. If you upload one, it will be automatically resized if needed.
                    </div>
                    <div class="image-preview" id="image-preview">
                        <img id="preview-img" src="" alt="Preview">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="author_name">Author Name</label>
                    <input type="text" id="author_name" name="author_name" placeholder="Your name">
                </div>
                
                <div class="form-group">
                    <label for="tags">Tags (Optional)</label>
                    <input type="text" id="tags" name="tags" placeholder="Enter tags separated by commas (e.g., BJJ, Training, Kids)">
                    <div class="help-text">Separate multiple tags with commas. These will be displayed below the author information.</div>
                </div>
                
                <div class="form-group">
                    <label for="categories">Categories (Optional)</label>
                    <div class="category-selection">
                        <?php foreach ($categories as $category): ?>
                            <label class="category-checkbox">
                                <input type="checkbox" name="categories[]" value="<?php echo $category['id']; ?>" 
                                       style="margin-right: 8px;">
                                <span class="category-name" style="color: <?php echo $category['color']; ?>; font-weight: 600;">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </span>
                                <small style="color: #666; margin-left: 5px;"><?php echo htmlspecialchars($category['description']); ?></small>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="help-text">Select one or more categories to help organize your content. Users can filter posts by these categories.</div>
                </div>
                
                <div class="language-section">
                    <h3>🇺🇸 English Content</h3>
                    <div class="form-group">
                        <label>Post Content *</label>
                        <div id="editor-container"></div>
                        <input type="hidden" id="content" name="content">
                        
                        <div class="youtube-helper">
                            <h4>💡 How to add YouTube videos:</h4>
                            <p>1. Click the "Video" icon in the toolbar above</p>
                            <p>2. Enter the YouTube video URL (e.g., https://www.youtube.com/watch?v=VIDEO_ID)</p>
                            <p>3. The video will be embedded in your post</p>
                        </div>
                    </div>
                </div>
                
                <div class="language-section">
                    <h3>🇹🇼 繁體中文內容 (Traditional Chinese Content)</h3>
                    <div class="form-group">
                        <label>Post Content (中文) - Optional</label>
                        <div id="editor-container-zh"></div>
                        <input type="hidden" id="content_zh" name="content_zh">
                        
                        <div class="youtube-helper">
                            <h4>💡 如何添加YouTube视频：</h4>
                            <p>1. 点击上方工具栏中的"视频"图标</p>
                            <p>2. 输入YouTube视频URL</p>
                            <p>3. 视频将自动嵌入到您的文章中</p>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="status" value="published" class="btn btn-primary">Publish Post</button>
                    <button type="submit" name="status" value="draft" class="btn btn-draft">Save as Draft</button>
                    <a href="manage_blog.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Initialize Quill editor for English
        var quill = new Quill('#editor-container', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                    [{ 'font': [] }],
                    [{ 'size': ['small', false, 'large', 'huge'] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'color': [] }, { 'background': [] }],
                    [{ 'align': [] }],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['blockquote', 'code-block'],
                    ['link', 'image', 'video'],
                    ['clean']
                ]
            },
            placeholder: 'Write your amazing blog post here...'
        });
        
        // Initialize Quill editor for Chinese
        var quillZh = new Quill('#editor-container-zh', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                    [{ 'font': [] }],
                    [{ 'size': ['small', false, 'large', 'huge'] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'color': [] }, { 'background': [] }],
                    [{ 'align': [] }],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['blockquote', 'code-block'],
                    ['link', 'image', 'video'],
                    ['clean']
                ]
            },
            placeholder: '在这里写您的中文博客文章...'
        });
        
        // Image preview function
        function previewImage(input) {
            const preview = document.getElementById('image-preview');
            const previewImg = document.getElementById('preview-img');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Form submission
        document.getElementById('blog-form').addEventListener('submit', function(e) {
            // Get the content from both Quill editors
            const content = quill.root.innerHTML;
            const contentZh = quillZh.root.innerHTML;
            const title = document.getElementById('title').value.trim();
            const titleZh = document.getElementById('title_zh').value.trim();
            
            document.getElementById('content').value = content;
            document.getElementById('content_zh').value = contentZh;
            
            // Validate that at least one language has content
            const hasEnglishContent = (content && content !== '<p><br></p>') || title;
            const hasChineseContent = (contentZh && contentZh !== '<p><br></p>') || titleZh;
            
            if (!hasEnglishContent && !hasChineseContent) {
                e.preventDefault();
                alert('Please provide content in at least one language (English or Chinese)');
                return false;
            }
            
            // Check total content size (more generous limit)
            const totalContentSize = content.length + contentZh.length;
            if (totalContentSize > 2000000) { // 2MB limit
                e.preventDefault();
                alert('Total content too large. Please reduce the amount of text or images. Maximum: 2MB total content.');
                return false;
            }
            
            // Check file size (more generous limit)
            const fileInput = document.getElementById('featured_image');
            if (fileInput.files.length > 0) {
                const fileSize = fileInput.files[0].size;
                if (fileSize > 5242880) { // 5MB
                    e.preventDefault();
                    alert('Image too large. Maximum file size: 5MB');
                    return false;
                }
            }
            
            // Show loading state
            const submitBtn = document.querySelector('button[type="submit"]');
            submitBtn.textContent = 'Saving...';
            submitBtn.disabled = true;
        });
        
        // Auto-save draft every 2 minutes
        let autoSaveInterval = setInterval(function() {
            const title = document.getElementById('title').value;
            if (title && quill.getText().trim().length > 0) {
                console.log('Auto-saving draft...');
                // You can implement auto-save functionality here
            }
        }, 120000); // 2 minutes
    </script>
</body>
</html>

