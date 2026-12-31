<?php
/**
 * Test Script for Social Media Posting
 * 
 * This script allows you to test the social media posting functionality
 * without publishing a real news article.
 * 
 * Usage:
 *   1. Configure your credentials in config/social-media.php
 *   2. Enable at least one platform (set *_ENABLED to true)
 *   3. Access this file via browser: http://yoursite.com/api/test-social-post.php
 *   4. Check the logs/social-media.log file for results
 */

require_once __DIR__ . '/../config/social-media.php';
require_once __DIR__ . '/social-post.php';

// Only allow this in development - remove or secure for production
// For security, you might want to add authentication or IP restrictions

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Media Post Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
        }
        .status {
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
        .platform {
            margin: 10px 0;
            padding: 10px;
            background: #f8f9fa;
            border-left: 4px solid #007bff;
        }
        .platform.success {
            border-left-color: #28a745;
        }
        .platform.error {
            border-left-color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Social Media Posting Test</h1>
        
        <?php
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $testTitle = $_POST['title'] ?? 'Test News Article';
            $testSummary = $_POST['summary'] ?? 'This is a test news article summary for social media posting.';
            $testUrl = $_POST['url'] ?? 'https://actofvalorllc.com/news/test-article';
            $testImage = $_POST['image_url'] ?? '';
            
            echo '<div class="status info">';
            echo '<h3>Posting to Social Media...</h3>';
            echo '</div>';
            
            // Prepare test data
            $testData = [
                'title' => $testTitle,
                'summary' => $testSummary,
                'url' => $testUrl,
                'image_url' => $testImage ?: null
            ];
            
            // Post to social media
            $result = postToSocialMedia($testData);
            
            // Display results
            echo '<div class="status ' . ($result['success'] ? 'success' : 'error') . '">';
            echo '<h3>Results:</h3>';
            echo '<p><strong>Overall Status:</strong> ' . ($result['success'] ? 'Success' : 'Failed') . '</p>';
            echo '</div>';
            
            // Show platform-specific results
            if (!empty($result['platforms'])) {
                echo '<h3>Platform Results:</h3>';
                foreach ($result['platforms'] as $platform => $platformResult) {
                    $class = $platformResult['success'] ? 'success' : 'error';
                    echo '<div class="platform ' . $class . '">';
                    echo '<strong>' . ucfirst($platform) . ':</strong> ';
                    if ($platformResult['success']) {
                        echo 'Success';
                        if (isset($platformResult['post_id'])) {
                            echo ' (Post ID: ' . htmlspecialchars($platformResult['post_id']) . ')';
                        }
                        if (isset($platformResult['tweet_id'])) {
                            echo ' (Tweet ID: ' . htmlspecialchars($platformResult['tweet_id']) . ')';
                        }
                    } else {
                        echo 'Failed: ' . htmlspecialchars($platformResult['error']);
                    }
                    echo '</div>';
                }
            }
            
            // Show errors if any
            if (!empty($result['errors'])) {
                echo '<div class="status error">';
                echo '<h3>Errors:</h3>';
                echo '<ul>';
                foreach ($result['errors'] as $error) {
                    echo '<li>' . htmlspecialchars($error) . '</li>';
                }
                echo '</ul>';
                echo '</div>';
            }
            
            // Show raw result
            echo '<h3>Raw Result:</h3>';
            echo '<pre>' . htmlspecialchars(json_encode($result, JSON_PRETTY_PRINT)) . '</pre>';
            
            echo '<hr>';
            echo '<p><a href="test-social-post.php">Test Again</a></p>';
            
        } else {
            // Show configuration status
            echo '<div class="status info">';
            echo '<h3>Configuration Status:</h3>';
            echo '<ul>';
            echo '<li>Facebook: ' . (FACEBOOK_ENABLED ? '<strong style="color:green;">Enabled</strong>' : '<span style="color:red;">Disabled</span>') . '</li>';
            echo '<li>Instagram: ' . (INSTAGRAM_ENABLED ? '<strong style="color:green;">Enabled</strong>' : '<span style="color:red;">Disabled</span>') . '</li>';
            echo '<li>LinkedIn: ' . (LINKEDIN_ENABLED ? '<strong style="color:green;">Enabled</strong>' : '<span style="color:red;">Disabled</span>') . '</li>';
            echo '<li>Nextdoor: ' . (NEXTDOOR_ENABLED ? '<strong style="color:green;">Enabled</strong>' : '<span style="color:red;">Disabled</span>') . '</li>';
            echo '<li>Yelp: ' . (YELP_ENABLED ? '<strong style="color:green;">Enabled</strong>' : '<span style="color:red;">Disabled</span>') . '</li>';
            echo '</ul>';
            echo '</div>';
            
            if (!isSocialMediaEnabled()) {
                echo '<div class="status error">';
                echo '<p><strong>Warning:</strong> No social media platforms are enabled. Please configure at least one platform in config/social-media.php</p>';
                echo '</div>';
            }
            
            // Show test form
            ?>
            <form method="POST">
                <h3>Test Post Data</h3>
                <p>
                    <label>Title:</label><br>
                    <input type="text" name="title" value="Test News Article" style="width:100%; padding:8px;" required>
                </p>
                <p>
                    <label>Summary:</label><br>
                    <textarea name="summary" rows="4" style="width:100%; padding:8px;">This is a test news article summary for social media posting. This allows you to verify that the posting functionality works correctly.</textarea>
                </p>
                <p>
                    <label>Article URL:</label><br>
                    <input type="url" name="url" value="https://actofvalorllc.com/news/test-article" style="width:100%; padding:8px;">
                </p>
                <p>
                    <label>Image URL (optional):</label><br>
                    <input type="url" name="image_url" value="" style="width:100%; padding:8px;" placeholder="https://example.com/image.jpg">
                </p>
                <p>
                    <button type="submit" style="padding:10px 20px; background:#007bff; color:white; border:none; border-radius:5px; cursor:pointer;">
                        Send Test Post
                    </button>
                </p>
            </form>
            
            <?php if (file_exists(SOCIAL_MEDIA_LOG_FILE)): ?>
                <hr>
                <h3>Recent Log Entries:</h3>
                <pre style="max-height:300px; overflow-y:auto;"><?php
                    $logContent = @file_get_contents(SOCIAL_MEDIA_LOG_FILE);
                    if ($logContent) {
                        $lines = explode("\n", $logContent);
                        $recentLines = array_slice($lines, -20); // Last 20 lines
                        echo htmlspecialchars(implode("\n", $recentLines));
                    } else {
                        echo 'No log entries yet.';
                    }
                ?></pre>
            <?php endif; ?>
        <?php } ?>
    </div>
</body>
</html>
