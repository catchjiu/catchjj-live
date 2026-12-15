<?php
// Create uploads directory structure
$upload_dirs = [
    'uploads',
    'uploads/products'
];

foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        if (mkdir($dir, 0777, true)) {
            echo "Created directory: $dir<br>";
        } else {
            echo "Failed to create directory: $dir<br>";
        }
    } else {
        echo "Directory already exists: $dir<br>";
    }
}

// Create .htaccess for uploads directory
$htaccess_content = "Options -Indexes\n";
$htaccess_content .= "AddType image/jpeg .jpg .jpeg\n";
$htaccess_content .= "AddType image/png .png\n";
$htaccess_content .= "AddType image/gif .gif\n";
$htaccess_content .= "AddType image/webp .webp\n";

file_put_contents('uploads/.htaccess', $htaccess_content);
echo "Created .htaccess file for uploads directory<br>";

echo "<br><strong>Upload directories created successfully!</strong>";
?>
