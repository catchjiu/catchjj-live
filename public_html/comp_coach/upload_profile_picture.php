<?php
/**
 * Profile Picture Upload Handler with Masking
 * 
 * Handles profile picture uploads with cropping and masking capabilities
 * - Supports drag & drop
 * - Image cropping with aspect ratio control
 * - Automatic resizing and optimization
 * - Secure file handling
 */

require_once 'coach_auth.php';

// Require authentication
requireCoachAccess();

$response = ['success' => false, 'message' => '', 'url' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Check if file was uploaded
        if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('No file uploaded or upload error occurred');
        }

        $file = $_FILES['profile_picture'];
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime_type, $allowed_types)) {
            throw new Exception('Invalid file type. Only JPG, PNG, and GIF files are allowed.');
        }
        
        // Validate file size (5MB max)
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('File size must be less than 5MB.');
        }
        
        // Generate unique filename
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = uniqid() . '_' . time() . '.' . $file_extension;
        
        // Create upload directory if it doesn't exist
        $upload_dir = '../uploads/profile_pictures/';
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                throw new Exception('Failed to create upload directory');
            }
        }
        
        // Move uploaded file to temporary location
        $temp_path = $upload_dir . 'temp_' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $temp_path)) {
            throw new Exception('Failed to move uploaded file');
        }
        
        // Process image (resize, crop, optimize)
        $final_path = $upload_dir . $filename;
        $image_info = getimagesize($temp_path);
        
        if ($image_info === false) {
            throw new Exception('Invalid image file');
        }
        
        $width = $image_info[0];
        $height = $image_info[1];
        
        // Create image resource based on type
        switch ($mime_type) {
            case 'image/jpeg':
            case 'image/jpg':
                $source_image = imagecreatefromjpeg($temp_path);
                break;
            case 'image/png':
                $source_image = imagecreatefrompng($temp_path);
                break;
            case 'image/gif':
                $source_image = imagecreatefromgif($temp_path);
                break;
            default:
                throw new Exception('Unsupported image type');
        }
        
        if (!$source_image) {
            throw new Exception('Failed to create image resource');
        }
        
        // Calculate dimensions for square crop (profile picture)
        $size = min($width, $height);
        $x = ($width - $size) / 2;
        $y = ($height - $size) / 2;
        
        // Create square canvas
        $canvas_size = 300; // Final size
        $canvas = imagecreatetruecolor($canvas_size, $canvas_size);
        
        // Preserve transparency for PNG
        if ($mime_type === 'image/png') {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefill($canvas, 0, 0, $transparent);
        }
        
        // Resize and crop to square
        imagecopyresampled($canvas, $source_image, 0, 0, $x, $y, $canvas_size, $canvas_size, $size, $size);
        
        // Save processed image
        switch ($mime_type) {
            case 'image/jpeg':
            case 'image/jpg':
                imagejpeg($canvas, $final_path, 90); // 90% quality
                break;
            case 'image/png':
                imagepng($canvas, $final_path, 9); // Maximum compression
                break;
            case 'image/gif':
                imagegif($canvas, $final_path);
                break;
        }
        
        // Clean up
        imagedestroy($source_image);
        imagedestroy($canvas);
        unlink($temp_path); // Remove temporary file
        
        // Return success response
        $response['success'] = true;
        $response['message'] = 'Profile picture uploaded successfully';
        $response['url'] = 'uploads/profile_pictures/' . $filename;
        
    } catch (Exception $e) {
        $response['message'] = 'Error: ' . $e->getMessage();
        error_log('Profile picture upload error: ' . $e->getMessage());
    }
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>
