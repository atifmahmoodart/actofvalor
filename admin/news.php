<?php
require_once __DIR__ . '/auth.php';
requireAdmin();
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

// Ensure news table exists
function ensureNewsTable(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS news (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            summary TEXT NOT NULL,
            slug VARCHAR(300) NOT NULL,
            image_url VARCHAR(500) DEFAULT NULL,
            source_url VARCHAR(500) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_news_slug (slug),
            INDEX idx_created_at_news (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    // Add image_url if missing (safe alter)
    try {
        $pdo->exec("ALTER TABLE news ADD COLUMN image_url VARCHAR(500) DEFAULT NULL AFTER summary");
    } catch (Exception $e) {
        // ignore if already exists
    }
    // Add slug if missing
    try {
        $pdo->exec("ALTER TABLE news ADD COLUMN slug VARCHAR(300) NOT NULL AFTER summary, ADD UNIQUE KEY uq_news_slug (slug)");
    } catch (Exception $e) {
        // ignore if already exists
    }
}

ensureNewsTable($pdo);

$errors = [];
$success = isset($_GET['success']) ? trim($_GET['success']) : '';
$info = isset($_GET['info']) ? trim($_GET['info']) : '';
$logPreview = '';

function slugify(string $text): string {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'news';
}

// Helper to compress images while maintaining quality
// Supports JPEG, PNG, and WEBP, outputs optimized JPEG
function compressImage(string $sourcePath, string $destPath, int $maxWidth = 1920, int $maxHeight = 1920, int $quality = 90): bool {
    $data = @file_get_contents($sourcePath);
    if ($data === false) return false;
    
    $img = @imagecreatefromstring($data);
    if (!$img) return false;
    
    // Get original dimensions
    $originalWidth = imagesx($img);
    $originalHeight = imagesy($img);
    
    // Calculate new dimensions if image is too large
    $ratio = min($maxWidth / $originalWidth, $maxHeight / $originalHeight, 1.0);
    $newWidth = (int)($originalWidth * $ratio);
    $newHeight = (int)($originalHeight * $ratio);
    
    // Resize if needed (maintains aspect ratio)
    if ($ratio < 1.0) {
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        // Preserve transparency for PNG
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        // Use high-quality resampling
        imagecopyresampled($resized, $img, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
        imagedestroy($img);
        $img = $resized;
    }
    
    // Save as JPEG with high quality
    $result = imagejpeg($img, $destPath, $quality);
    imagedestroy($img);
    return $result;
}

// Sanitize HTML content (allow basic formatting tags)
function sanitizeHtml($html) {
    $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><a><h1><h2><h3><h4><h5><h6>';
    return strip_tags($html, $allowed);
}

// Handle clear social media logs
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_social_logs') {
    $logFile = __DIR__ . '/../logs/social-media.log';
    try {
        if (file_exists($logFile)) {
            file_put_contents($logFile, '');
        } else {
            // Ensure directory exists
            $logDir = dirname($logFile);
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            file_put_contents($logFile, '');
        }
        header('Location: news.php?info=' . urlencode('Social media log cleared.'));
        exit;
    } catch (Throwable $e) {
        $errors[] = 'Failed to clear social media log.';
    }
}

// Helper: get tail of a log file (last ~20KB)
function getLogTail(string $filePath, int $maxBytes = 20000): string {
    if (!is_file($filePath) || !is_readable($filePath)) {
        return '';
    }
    $size = filesize($filePath);
    $offset = $size > $maxBytes ? $size - $maxBytes : 0;
    $fh = @fopen($filePath, 'rb');
    if (!$fh) return '';
    if ($offset > 0) {
        fseek($fh, $offset);
    }
    $data = stream_get_contents($fh);
    fclose($fh);
    return $data ?: '';
}

// Prepare log preview
$logFile = __DIR__ . '/../logs/social-media.log';
if (is_readable($logFile)) {
    $logPreview = getLogTail($logFile);
}

// Handle add news
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $title = trim($_POST['title'] ?? '');
    $summary = sanitizeHtml($_POST['summary'] ?? '');
    $source = trim($_POST['source_url'] ?? '');
    $imageUrl = null;

    // Handle image upload (optional)
    if (!empty($_FILES['image']['name'])) {
        $file = $_FILES['image'];
        
        // Check file size (15 MB max)
        $maxSize = 15 * 1024 * 1024; // 15 MB
        if ($file['size'] > $maxSize) {
            $errors[] = 'Image file is too large. Maximum size is 15 MB.';
        } elseif ($file['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = mime_content_type($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Invalid image type. Use JPG, PNG, or WEBP.';
            } else {
                $targetDir = __DIR__ . '/../assets/images/news/';
                if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
                // Normalize to JPG for better compression
                $basename = 'news_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
                $targetPath = $targetDir . $basename;

                $initialPath = $file['tmp_name'];
                
                // Compress with high quality (90) and resize if needed
                // Start with quality 90, max dimensions 1920x1920
                $compressed = compressImage($initialPath, $targetPath, 1920, 1920, 90);
                
                if (!$compressed) {
                    $errors[] = 'Failed to process image.';
                } else {
                    // If still too large, try slightly lower quality
                    $fileSize = filesize($targetPath);
                    if ($fileSize > 5 * 1024 * 1024) { // If over 5MB, reduce quality slightly
                        $compressed = compressImage($initialPath, $targetPath, 1920, 1920, 85);
                    }
                    
                    if ($compressed && file_exists($targetPath)) {
                        $imageUrl = '/assets/images/news/' . $basename;
                    } else {
                        if (file_exists($targetPath)) unlink($targetPath);
                        $errors[] = 'Failed to process image.';
                    }
                }
            }
        } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = 'Image file is too large. Maximum size is 15 MB.';
        } else {
            $errors[] = 'Image upload error.';
        }
    }

    if ($title === '' || $summary === '') {
        $errors[] = 'Title and summary are required.';
    }

    if (empty($errors)) {
        // Check for duplicate by title (case-insensitive)
        $checkStmt = $pdo->prepare("SELECT id, title FROM news WHERE LOWER(TRIM(title)) = LOWER(TRIM(:title)) LIMIT 1");
        $checkStmt->execute([':title' => $title]);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            $errors[] = 'An article with this exact title already exists. Please use a different title or edit the existing article.';
        } else {
            $slugBase = slugify($title);
            $stmt = $pdo->prepare("INSERT INTO news (title, summary, slug, image_url, source_url) VALUES (:t, :s, :g, :i, :u)");
            $stmt->execute([
                ':t' => $title,
                ':s' => $summary,
                ':g' => $slugBase,
                ':i' => $imageUrl,
                ':u' => $source ?: null
            ]);
            $newId = (int)$pdo->lastInsertId();
            // ensure uniqueness with ID suffix
            $finalSlug = $slugBase . '-' . $newId;
            $pdo->prepare("UPDATE news SET slug = :slug WHERE id = :id")->execute([':slug' => $finalSlug, ':id' => $newId]);
            
            // Trigger automatic social media posting
            try {
                require_once __DIR__ . '/../api/social-post.php';
                
                // Build full URL to the article
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'actofvalorllc.com';
                // URL format matches frontend: /news/{slug}
                $articleUrl = "{$protocol}://{$host}/news/" . urlencode($finalSlug);
                
                // Build full image URL if available
                $fullImageUrl = null;
                if (!empty($imageUrl)) {
                    $fullImageUrl = "{$protocol}://{$host}" . $imageUrl;
                }
                
                // Post to social media (non-blocking, errors won't stop the redirect)
                $socialResult = postToSocialMedia([
                    'title' => $title,
                    'summary' => strip_tags($summary), // Strip HTML for social media
                    'url' => $articleUrl,
                    'image_url' => $fullImageUrl
                ]);
                
                // Log result (success or failure is logged in social-post.php)
                // You can optionally add success message to the redirect if needed
            } catch (Exception $e) {
                // Silently continue - don't let social media errors break the news posting
                error_log("Social media posting error: " . $e->getMessage());
            }
            
            header('Location: news.php?success=' . urlencode('News article added.'));
            exit;
        }
    }
}

// Handle edit news
$editingItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM news WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editingItem = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $summary = sanitizeHtml($_POST['summary'] ?? '');
    $source = trim($_POST['source_url'] ?? '');
    $imageUrl = null;
    $keepExistingImage = isset($_POST['keep_image']) && $_POST['keep_image'] === '1';

    // Get existing image if keeping it
    if ($keepExistingImage && $id > 0) {
        $stmt = $pdo->prepare("SELECT image_url FROM news WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        $imageUrl = $existing['image_url'] ?? null;
    }

    // Handle image upload (optional)
    if (!empty($_FILES['image']['name'])) {
        $file = $_FILES['image'];
        
        // Check file size (15 MB max)
        $maxSize = 15 * 1024 * 1024; // 15 MB
        if ($file['size'] > $maxSize) {
            $errors[] = 'Image file is too large. Maximum size is 15 MB.';
        } elseif ($file['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = mime_content_type($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Invalid image type. Use JPG, PNG, or WEBP.';
            } else {
                $targetDir = __DIR__ . '/../assets/images/news/';
                if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
                $basename = 'news_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
                $targetPath = $targetDir . $basename;

                $initialPath = $file['tmp_name'];
                
                // Compress with high quality (90) and resize if needed
                // Start with quality 90, max dimensions 1920x1920
                $compressed = compressImage($initialPath, $targetPath, 1920, 1920, 90);
                
                if (!$compressed) {
                    $errors[] = 'Failed to process image.';
                } else {
                    // If still too large, try slightly lower quality
                    $fileSize = filesize($targetPath);
                    if ($fileSize > 5 * 1024 * 1024) { // If over 5MB, reduce quality slightly
                        $compressed = compressImage($initialPath, $targetPath, 1920, 1920, 85);
                    }
                    
                    if ($compressed && file_exists($targetPath)) {
                        // Delete old image if exists
                        if ($id > 0 && !$keepExistingImage) {
                            $stmt = $pdo->prepare("SELECT image_url FROM news WHERE id = :id LIMIT 1");
                            $stmt->execute([':id' => $id]);
                            $old = $stmt->fetch(PDO::FETCH_ASSOC);
                            if (!empty($old['image_url'])) {
                                $oldPath = __DIR__ . '/..' . $old['image_url'];
                                if (file_exists($oldPath)) unlink($oldPath);
                            }
                        }
                        $imageUrl = '/assets/images/news/' . $basename;
                    } else {
                        if (file_exists($targetPath)) unlink($targetPath);
                        $errors[] = 'Failed to process image.';
                    }
                }
            }
        } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = 'Image file is too large. Maximum size is 15 MB.';
        } else {
            $errors[] = 'Image upload error.';
        }
    }

    if ($title === '' || $summary === '') {
        $errors[] = 'Title and summary are required.';
    }

    if (empty($errors) && $id > 0) {
        if ($imageUrl !== null) {
            $stmt = $pdo->prepare("UPDATE news SET title = :t, summary = :s, image_url = :i, source_url = :u WHERE id = :id");
            $stmt->execute([
                ':t' => $title,
                ':s' => $summary,
                ':i' => $imageUrl,
                ':u' => $source ?: null,
                ':id' => $id
            ]);
        } else {
            $stmt = $pdo->prepare("UPDATE news SET title = :t, summary = :s, source_url = :u WHERE id = :id");
            $stmt->execute([
                ':t' => $title,
                ':s' => $summary,
                ':u' => $source ?: null,
                ':id' => $id
            ]);
        }
        header('Location: news.php?success=' . urlencode('News article updated.'));
        exit;
    }
}

// Handle delete news
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        // Delete associated image
        $stmt = $pdo->prepare("SELECT image_url FROM news WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($item['image_url'])) {
            $imagePath = __DIR__ . '/..' . $item['image_url'];
            if (file_exists($imagePath)) unlink($imagePath);
        }
        $stmt = $pdo->prepare("DELETE FROM news WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        header('Location: news.php?success=' . urlencode('News article removed.'));
        exit;
    }
}

// Helper function for pagination URLs
function buildPaginationUrl($pageNum, $queryParams) {
    $params = array_merge(['page' => $pageNum], $queryParams);
    return '?' . http_build_query($params);
}

// Pagination parameters
$itemsPerPage = 12;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $itemsPerPage;

// Get total count
$countStmt = $pdo->query("SELECT COUNT(*) as total FROM news");
$totalCount = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalCount / $itemsPerPage);

// Fetch paginated news list
$stmt = $pdo->prepare("SELECT * FROM news ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$newsItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage News | Act of Valor</title>
  <link rel="icon" type="image/png" href="/assets/images/logo.png">
  <style>
    :root {
      --bg: #050910;
      --panel: rgba(12, 18, 32, 0.85);
      --panel-soft: rgba(15, 24, 41, 0.85);
      --border: rgba(0, 255, 170, 0.28);
      --text: #e8f5ff;
      --muted: #7ea0b8;
      --accent: #00ffaa;
      --accent-strong: #2fffd0;
      --danger: #ff6b6b;
      --shadow: 0 15px 40px rgba(0, 0, 0, 0.35);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      min-height: 100vh;
      background: radial-gradient(circle at 20% 20%, rgba(0,255,170,0.08), transparent 32%),
                  radial-gradient(circle at 80% 10%, rgba(0,130,255,0.12), transparent 30%),
                  linear-gradient(135deg, #050910 0%, #0a1220 50%, #050910 100%);
      color: var(--text);
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      position: relative;
      overflow-x: hidden;
    }

    body::before {
      content: '';
      position: fixed;
      inset: 0;
      background-image:
        linear-gradient(rgba(0, 255, 170, 0.05) 1px, transparent 1px),
        linear-gradient(90deg, rgba(0, 255, 170, 0.05) 1px, transparent 1px);
      background-size: 48px 48px;
      pointer-events: none;
      opacity: 0.35;
      z-index: 0;
    }

    .page {
      position: relative;
      z-index: 1;
      max-width: 1100px;
      margin: 0 auto;
      padding: 32px 20px 48px;
    }

    .header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }

    .title {
      display: flex;
      gap: 12px;
      align-items: center;
    }

    .title img {
      width: 44px;
      height: 44px;
      padding: 6px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: rgba(0,255,170,0.08);
    }

    .title h1 {
      font-size: 24px;
      color: var(--accent-strong);
      text-shadow: 0 0 12px rgba(0, 255, 170, 0.5);
    }

    .title small { color: var(--muted); }

    .actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }

    .btn {
      padding: 10px 14px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: rgba(0, 255, 170, 0.08);
      color: var(--accent);
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;
      transition: all 0.2s ease;
      cursor: pointer;
      box-shadow: 0 0 12px rgba(0, 255, 170, 0.18);
    }

    .btn:hover { box-shadow: 0 0 20px rgba(0, 255, 170, 0.35); transform: translateY(-1px); }
    .btn-danger { background: rgba(255, 71, 87, 0.12); color: var(--danger); border-color: rgba(255, 71, 87, 0.35); }

    .card {
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 18px;
      box-shadow: var(--shadow);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      margin-bottom: 18px;
    }

    .card h2 {
      font-size: 18px;
      color: var(--accent-strong);
      margin-bottom: 12px;
    }

    form {
      display: grid;
      gap: 12px;
    }

    label { font-size: 13px; color: var(--muted); }

    input[type="text"], textarea {
      width: 100%;
      padding: 10px 12px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--panel-soft);
      color: var(--text);
      font-size: 14px;
    }

    textarea { min-height: 120px; resize: vertical; }

    .message {
      padding: 12px;
      border-radius: 10px;
      border: 1px solid var(--border);
      margin-bottom: 12px;
    }

    .message.success { background: rgba(0,255,170,0.12); color: var(--accent); }
    .message.error { background: rgba(255,71,87,0.12); color: var(--danger); }

    .list {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 10px;
    }

    .news-item {
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 10px 12px;
      background: var(--panel-soft);
      box-shadow: 0 6px 14px rgba(0,0,0,0.25);
      display: grid;
      gap: 6px;
    }

    .news-top {
      display: flex;
      justify-content: space-between;
      gap: 8px;
      align-items: center;
    }

    .news-title { color: var(--text); font-weight: 600; font-size: 14px; }
    .news-meta { color: var(--muted); font-size: 11px; }
    .news-summary {
      color: var(--text);
      font-size: 13px;
      line-height: 1.4;
    }
    .news-actions { display: flex; gap: 8px; align-items: center; }
    
    /* Admin Pagination Styles */
    .admin-pagination {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      margin-top: 24px;
      padding-top: 24px;
      border-top: 1px solid var(--border);
      flex-wrap: wrap;
    }
    
    .admin-pagination .pagination-btn {
      padding: 8px 16px;
      background: var(--panel);
      border: 1px solid var(--border);
      color: var(--text);
      text-decoration: none;
      border-radius: 6px;
      font-size: 14px;
      transition: all 0.2s;
      cursor: pointer;
    }
    
    .admin-pagination .pagination-btn:hover:not(.disabled) {
      background: var(--panel-soft);
      border-color: var(--accent);
      color: var(--accent);
    }
    
    .admin-pagination .pagination-btn.disabled {
      opacity: 0.4;
      cursor: not-allowed;
      pointer-events: none;
    }
    
    .admin-pagination .pagination-numbers {
      display: flex;
      align-items: center;
      gap: 4px;
    }
    
    .admin-pagination .pagination-number {
      min-width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0 8px;
      background: var(--panel);
      border: 1px solid var(--border);
      color: var(--text);
      text-decoration: none;
      border-radius: 6px;
      font-size: 14px;
      transition: all 0.2s;
    }
    
    .admin-pagination .pagination-number:hover {
      background: var(--panel-soft);
      border-color: var(--accent);
      color: var(--accent);
    }
    
    .admin-pagination .pagination-number.active {
      background: var(--accent);
      border-color: var(--accent);
      color: var(--bg);
      font-weight: 600;
      cursor: default;
      pointer-events: none;
    }
    
    .admin-pagination .pagination-ellipsis {
      padding: 0 8px;
      color: var(--text);
      opacity: 0.6;
    }
    
    /* Button loader styles */
    #submit-news-btn {
      position: relative;
      min-width: 140px;
    }
    
    #submit-news-btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      pointer-events: none;
    }
    
    .btn-text {
      display: inline-block;
    }
    
    .btn-loader {
      display: none;
      align-items: center;
      gap: 8px;
    }
    
    .btn-loader.active {
      display: flex;
    }
    
    .btn-loader span {
      display: inline-block;
    }
    
    .btn-loader::after {
      content: '';
      display: inline-block;
      width: 14px;
      height: 14px;
      border: 2px solid currentColor;
      border-top-color: transparent;
      border-radius: 50%;
      animation: spin 0.6s linear infinite;
      vertical-align: middle;
      margin-left: 6px;
    }
    
    @keyframes spin {
      to { transform: rotate(360deg); }
    }
    
    /* Quill Editor Styles */
    #summary-editor {
      background: var(--panel-soft);
      border: 1px solid var(--border);
      border-radius: 10px;
      min-height: 200px;
      margin-bottom: 20px;
      position: relative;
      z-index: 1;
      overflow: visible;
    }
    
    .ql-container {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      font-size: 14px;
      color: var(--text);
      border-bottom-left-radius: 10px;
      border-bottom-right-radius: 10px;
      position: relative;
      z-index: 1;
    }
    
    .ql-editor {
      min-height: 200px;
      color: var(--text);
    }
    
    .ql-editor.ql-blank::before {
      display: none;
    }
    
    .ql-toolbar {
      border-top-left-radius: 10px;
      border-top-right-radius: 10px;
      border-bottom: 1px solid var(--border);
      background: var(--panel);
      position: relative;
      z-index: 1;
    }
    
    .ql-toolbar.ql-snow {
      border: none;
      border-bottom: 1px solid var(--border);
    }
    
    .ql-container.ql-snow {
      border: none;
    }
    
    /* Ensure file input is clickable and above editor */
    input[type="file"] {
      position: relative;
      z-index: 100;
      cursor: pointer;
      pointer-events: auto;
    }
    
    .form-group {
      position: relative;
      z-index: 1;
    }
    
    /* Ensure image upload section is above editor */
    form > div:has(input[type="file"]) {
      position: relative;
      z-index: 100;
      pointer-events: auto;
    }
    
    .ql-stroke {
      stroke: var(--muted);
    }
    
    .ql-fill {
      fill: var(--muted);
    }
    
    .ql-picker-label {
      color: var(--muted);
    }
    
    .ql-toolbar .ql-stroke.ql-thin,
    .ql-toolbar button:hover .ql-stroke,
    .ql-toolbar button.ql-active .ql-stroke {
      stroke: var(--accent);
    }
    
    .ql-toolbar button:hover .ql-fill,
    .ql-toolbar button.ql-active .ql-fill {
      fill: var(--accent);
    }
    
    .ql-toolbar button:hover,
    .ql-toolbar button.ql-active {
      color: var(--accent);
    }
  </style>
  <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
  <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
</head>
<body>
  <div class="page">
    <div class="header">
      <div class="title">
        <img src="/assets/images/logo.png" alt="Logo">
        <div>
          <h1>Manage Crime News</h1>
          <small>USA crime-related articles for the public site</small>
        </div>
      </div>
      <div class="actions">
        <a href="dashboard.php" class="btn">← Dashboard</a>
        <a href="../" class="btn">View site</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
      </div>
    </div>

    <?php if (!empty($success)): ?>
      <div class="message success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if (!empty($info)): ?>
      <div class="message success"><?php echo htmlspecialchars($info); ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
      <div class="message error"><?php echo htmlspecialchars(implode(' ', $errors)); ?></div>
    <?php endif; ?>

    <div class="card">
      <h2><?php echo $editingItem ? 'Edit news article' : 'Add news article'; ?></h2>
      <?php if ($editingItem): ?>
        <div style="margin-bottom: 12px;">
          <a href="news.php" class="btn" style="display: inline-block;">← Cancel editing</a>
        </div>
      <?php endif; ?>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="<?php echo $editingItem ? 'edit' : 'add'; ?>">
        <?php if ($editingItem): ?>
          <input type="hidden" name="id" value="<?php echo (int)$editingItem['id']; ?>">
        <?php endif; ?>
        <div>
          <label for="title">Headline</label>
          <input type="text" id="title" name="title" required placeholder="Example: Major fraud ring dismantled in NYC" value="<?php echo $editingItem ? htmlspecialchars($editingItem['title']) : ''; ?>">
        </div>
        <div style="margin-bottom: 24px; position: relative; z-index: 1;">
          <label for="summary" style="display: block; margin-bottom: 6px;">Summary (crime-related, USA)</label>
          <div id="summary-editor" style="margin-top: 6px;"><?php echo $editingItem ? ($editingItem['summary']) : ''; ?></div>
          <textarea id="summary" name="summary" required style="display: none;"><?php echo $editingItem ? htmlspecialchars($editingItem['summary']) : ''; ?></textarea>
        </div>
        <div style="margin-top: 24px; position: relative; z-index: 100; pointer-events: auto;">
          <label for="image" style="display: block; margin-bottom: 6px;">Image (optional, JPG/PNG/WEBP, max 15MB - will be compressed while maintaining quality)</label>
          <?php if ($editingItem && !empty($editingItem['image_url'])): ?>
            <div style="margin-bottom: 8px;">
              <img src="<?php echo htmlspecialchars($editingItem['image_url']); ?>" alt="Current image" style="max-width: 200px; max-height: 120px; border-radius: 8px; border: 1px solid var(--border);">
              <div style="margin-top: 6px;">
                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                  <input type="checkbox" name="keep_image" value="1" checked style="width: auto;">
                  <span style="font-size: 12px;">Keep existing image</span>
                </label>
              </div>
            </div>
          <?php endif; ?>
          <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-max-size="15728640">
        </div>
        <div>
          <label for="source_url">Source URL (optional)</label>
          <input type="text" id="source_url" name="source_url" placeholder="https://example.com/article" value="<?php echo $editingItem ? htmlspecialchars($editingItem['source_url'] ?? '') : ''; ?>">
        </div>
        <div>
          <button type="submit" class="btn btn-primary" id="submit-news-btn">
            <span class="btn-text"><?php echo $editingItem ? 'Update article' : 'Publish article'; ?></span>
            <span class="btn-loader" style="display: none;"><span>Publishing</span></span>
          </button>
        </div>
      </form>
    </div>

    <div class="card">
      <h2>Maintenance</h2>
      <form method="POST" onsubmit="return confirm('Clear social media log?');">
        <input type="hidden" name="action" value="clear_social_logs">
        <button type="submit" class="btn">Clear social media log</button>
      </form>
    </div>

    <div class="card">
      <h2>Social media log</h2>
      <?php if ($logPreview === ''): ?>
        <div class="message">No log entries yet.</div>
      <?php else: ?>
        <pre style="max-height:320px; overflow:auto; background:rgba(0,0,0,0.35); color:#e8f5ff; padding:12px; border-radius:8px; border:1px solid var(--border); font-size:12px;"><?php echo htmlspecialchars($logPreview); ?></pre>
      <?php endif; ?>
      <p style="margin-top:8px; color: var(--muted); font-size:12px;">Showing last ~20KB. File: /logs/social-media.log</p>
    </div>

    <div class="card">
      <h2>Recent articles</h2>
      <?php if (empty($newsItems)): ?>
        <div class="message">No news yet. Add the first crime-related article.</div>
      <?php else: ?>
        <div class="list">
          <?php foreach ($newsItems as $item): ?>
            <div class="news-item">
              <div class="news-top">
                <div>
                  <div class="news-title"><?php echo htmlspecialchars($item['title']); ?></div>
                  <div class="news-meta">
                    <?php
                      $date = new DateTime($item['created_at']);
                      echo $date->format('M d, Y • H:i');
                      if (!empty($item['source_url'])) {
                        echo ' • <a href="' . htmlspecialchars($item['source_url']) . '" target="_blank" style="color: var(--accent); text-decoration: none;">Source</a>';
                      }
                    ?>
                  </div>
                </div>
                <div class="news-actions">
                  <a href="news.php?edit=<?php echo (int)$item['id']; ?>" class="btn" style="padding:8px 10px; text-decoration: none;">Edit</a>
                  <form method="POST" onsubmit="return confirm('Delete this article?');" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">
                    <button type="submit" class="btn btn-danger" style="padding:8px 10px;">Delete</button>
                  </form>
                </div>
              </div>
              <?php if (!empty($item['image_url'])): ?>
                <div>
                  <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="News image" style="width:100%; max-height:120px; object-fit:cover; border-radius:8px; margin:4px 0; border:1px solid var(--border);">
                </div>
              <?php endif; ?>
              <div class="news-summary">
                <?php
                  $fullSummary = $item['summary'] ?? '';
                  // Strip HTML tags for preview, then truncate
                  $plainText = strip_tags($fullSummary);
                  $trimmed = mb_substr($plainText, 0, 140);
                  if (mb_strlen($plainText) > 140) {
                    $trimmed .= '…';
                  }
                  echo htmlspecialchars($trimmed);
                ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        
        <?php if ($totalPages > 1): ?>
          <?php
            // Build base query string preserving edit and success params
            $queryParams = [];
            if (isset($_GET['edit'])) $queryParams['edit'] = (int)$_GET['edit'];
            if (isset($_GET['success'])) $queryParams['success'] = $_GET['success'];
          ?>
          <div class="admin-pagination">
            <?php if ($page > 1): ?>
              <a href="<?php echo buildPaginationUrl($page - 1, $queryParams); ?>" class="pagination-btn pagination-prev">← Previous</a>
            <?php else: ?>
              <span class="pagination-btn pagination-prev disabled">← Previous</span>
            <?php endif; ?>
            
            <div class="pagination-numbers">
              <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                
                if ($startPage > 1): ?>
                  <a href="<?php echo buildPaginationUrl(1, $queryParams); ?>" class="pagination-number">1</a>
                  <?php if ($startPage > 2): ?>
                    <span class="pagination-ellipsis">...</span>
                  <?php endif; ?>
                <?php endif;
                
                for ($i = $startPage; $i <= $endPage; $i++): ?>
                  <?php if ($i == $page): ?>
                    <span class="pagination-number active"><?php echo $i; ?></span>
                  <?php else: ?>
                    <a href="<?php echo buildPaginationUrl($i, $queryParams); ?>" class="pagination-number"><?php echo $i; ?></a>
                  <?php endif; ?>
                <?php endfor;
                
                if ($endPage < $totalPages): ?>
                  <?php if ($endPage < $totalPages - 1): ?>
                    <span class="pagination-ellipsis">...</span>
                  <?php endif; ?>
                  <a href="<?php echo buildPaginationUrl($totalPages, $queryParams); ?>" class="pagination-number"><?php echo $totalPages; ?></a>
                <?php endif; ?>
            </div>
            
            <?php if ($page < $totalPages): ?>
              <a href="<?php echo buildPaginationUrl($page + 1, $queryParams); ?>" class="pagination-btn pagination-next">Next →</a>
            <?php else: ?>
              <span class="pagination-btn pagination-next disabled">Next →</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <script>
    // Handle form submission with loader
    (function() {
      const form = document.querySelector('form[method="POST"][enctype="multipart/form-data"]');
      const submitBtn = document.getElementById('submit-news-btn');
      
      if (form && submitBtn) {
        form.addEventListener('submit', function(e) {
          const btnText = submitBtn.querySelector('.btn-text');
          const btnLoader = submitBtn.querySelector('.btn-loader');
          
          if (btnText && btnLoader) {
            // Disable button and show loader
            submitBtn.disabled = true;
            btnText.style.display = 'none';
            btnLoader.classList.add('active');
            btnLoader.style.display = 'flex';
            submitBtn.style.cursor = 'wait';
          }
        });
      }
    })();
    
    // Initialize Quill editor only once
    (function() {
      var editorElement = document.getElementById('summary-editor');
      if (!editorElement) return;
      
      // Check if Quill is already initialized (has ql-container class or ql-editor child)
      if (editorElement.classList.contains('ql-container') || editorElement.querySelector('.ql-container')) {
        return; // Already initialized, don't initialize again
      }
      
      // Store reference to prevent duplicate initialization
      if (window.quillEditor) {
        return; // Editor already exists
      }
      
      var quill = new Quill('#summary-editor', {
        theme: 'snow',
        modules: {
          toolbar: [
            [{ 'header': [1, 2, 3, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ 'list': 'ordered'}, { 'list': 'bullet' }],
            [{ 'align': [] }],
            ['link'],
            ['clean']
          ]
        },
        placeholder: ''
      });
      
      // Store reference globally to prevent duplicates
      window.quillEditor = quill;
      
      // Update hidden textarea when editor content changes
      quill.on('text-change', function() {
        var textarea = document.getElementById('summary');
        if (textarea) {
          textarea.value = quill.root.innerHTML;
        }
      });
      
      // Initialize textarea value on page load
      var textarea = document.getElementById('summary');
      if (textarea) {
        textarea.value = quill.root.innerHTML;
      }
      
      // Update editor before form submission
      var form = document.querySelector('form[method="POST"]');
      if (form) {
        form.addEventListener('submit', function() {
          var textarea = document.getElementById('summary');
          if (textarea && quill) {
            textarea.value = quill.root.innerHTML;
          }
        });
      }
    })();
  </script>
</body>
</html>
