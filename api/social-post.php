<?php
/**
 * Social Media Posting System
 * 
 * This file handles automatic posting to Facebook, Instagram, LinkedIn, Nextdoor, and Yelp
 * when news articles are published.
 * 
 * Usage:
 *   require_once __DIR__ . '/../config/social-media.php';
 *   require_once __DIR__ . '/social-post.php';
 *   
 *   $result = postToSocialMedia([
 *       'title' => 'News Title',
 *       'summary' => 'News summary text...',
 *       'url' => 'https://yoursite.com/news/article-slug',
 *       'image_url' => 'https://yoursite.com/assets/images/news/image.jpg' // Optional
 *   ]);
 */

require_once __DIR__ . '/../config/social-media.php';

/**
 * Post news article to all enabled social media platforms
 * 
 * @param array $newsData Array containing:
 *   - title (string): News article title
 *   - summary (string): News article summary/content
 *   - url (string): Full URL to the news article
 *   - image_url (string, optional): Full URL to the article image
 * 
 * @return array Results array with 'success' boolean and platform-specific results
 */
function postToSocialMedia(array $newsData): array {
    $results = [
        'success' => false,
        'platforms' => [],
        'errors' => []
    ];
    
    // Validate required fields
    if (empty($newsData['title']) || empty($newsData['url'])) {
        $error = 'Missing required fields: title and url are required';
        logSocialMedia($error, 'ERROR');
        $results['errors'][] = $error;
        return $results;
    }
    
    // Build base URL if not provided
    if (!filter_var($newsData['url'], FILTER_VALIDATE_URL)) {
        $newsData['url'] = SOCIAL_MEDIA_BASE_URL . $newsData['url'];
    }
    
    // Ensure image URL is absolute
    if (!empty($newsData['image_url']) && !filter_var($newsData['image_url'], FILTER_VALIDATE_URL)) {
        $newsData['image_url'] = SOCIAL_MEDIA_BASE_URL . $newsData['image_url'];
    }
    
    // Post to Facebook
    if (FACEBOOK_ENABLED) {
        $fbResult = postToFacebook($newsData);
        $results['platforms']['facebook'] = $fbResult;
        if ($fbResult['success']) {
            $results['success'] = true;
        } else {
            $results['errors'][] = 'Facebook: ' . $fbResult['error'];
        }
    }
    
    // Post to Instagram (Graph API placeholder)
    if (INSTAGRAM_ENABLED) {
        $igResult = postToInstagram($newsData);
        $results['platforms']['instagram'] = $igResult;
        if ($igResult['success']) {
            $results['success'] = true;
        } else {
            $results['errors'][] = 'Instagram: ' . $igResult['error'];
        }
    }
    
    // Post to LinkedIn
    if (LINKEDIN_ENABLED) {
        $linkedinResult = postToLinkedIn($newsData);
        $results['platforms']['linkedin'] = $linkedinResult;
        if ($linkedinResult['success']) {
            $results['success'] = true;
        } else {
            $results['errors'][] = 'LinkedIn: ' . $linkedinResult['error'];
        }
    }
    
    // Post to Nextdoor (placeholder)
    if (NEXTDOOR_ENABLED) {
        $ndResult = postToNextdoor($newsData);
        $results['platforms']['nextdoor'] = $ndResult;
        if ($ndResult['success']) {
            $results['success'] = true;
        } else {
            $results['errors'][] = 'Nextdoor: ' . $ndResult['error'];
        }
    }
    
    // Post to Yelp (placeholder)
    if (YELP_ENABLED) {
        $yelpResult = postToYelp($newsData);
        $results['platforms']['yelp'] = $yelpResult;
        if ($yelpResult['success']) {
            $results['success'] = true;
        } else {
            $results['errors'][] = 'Yelp: ' . $yelpResult['error'];
        }
    }
    
    // Log summary
    if ($results['success']) {
        logSocialMedia("Successfully posted to social media: {$newsData['title']}", 'INFO');
    } else {
        logSocialMedia("Failed to post to social media: {$newsData['title']} - " . implode(', ', $results['errors']), 'ERROR');
    }
    
    return $results;
}

/**
 * Post to Facebook Page
 */
function postToFacebook(array $newsData): array {
    $result = ['success' => false, 'error' => '', 'post_id' => null];
    
    try {
        // Validate credentials
        if (empty(FACEBOOK_PAGE_ACCESS_TOKEN) || empty(FACEBOOK_PAGE_ID)) {
            throw new Exception('Facebook credentials not configured');
        }
        
        // Prepare message
        $message = $newsData['title'] . "\n\n";
        $summary = strip_tags($newsData['summary']);
        $maxLength = FACEBOOK_MAX_CHARS - mb_strlen($message) - 50; // Reserve space for URL
        if (mb_strlen($summary) > $maxLength) {
            $summary = mb_substr($summary, 0, $maxLength) . '...';
        }
        $message .= $summary . "\n\n" . $newsData['url'];
        
        // Prepare API endpoint
        $endpoint = "https://graph.facebook.com/" . FACEBOOK_API_VERSION . "/" . FACEBOOK_PAGE_ID . "/feed";
        
        // Prepare POST data
        $postData = [
            'message' => $message,
            'access_token' => FACEBOOK_PAGE_ACCESS_TOKEN
        ];
        
        // Add image if available
        if (!empty($newsData['image_url'])) {
            $postData['link'] = $newsData['url'];
            // Facebook will fetch the image from the URL
        }
        
        // Make API request
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $endpoint,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postData),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception("cURL error: {$curlError}");
        }
        
        $responseData = json_decode($response, true);
        
        if ($httpCode === 200 && isset($responseData['id'])) {
            $result['success'] = true;
            $result['post_id'] = $responseData['id'];
            logSocialMedia("Facebook post successful: {$responseData['id']}", 'INFO');
        } else {
            $errorMsg = $responseData['error']['message'] ?? 'Unknown error';
            $errorCode = $responseData['error']['code'] ?? $httpCode;
            throw new Exception("Facebook API error ({$errorCode}): {$errorMsg}");
        }
        
    } catch (Exception $e) {
        $result['error'] = $e->getMessage();
        logSocialMedia("Facebook post failed: " . $e->getMessage(), 'ERROR');
    }
    
    return $result;
}

/**
 * Post to Instagram (placeholder via Instagram Graph API)
 * Note: Requires Instagram Business/Creator account linked to a Facebook Page and proper permissions.
 */
function postToInstagram(array $newsData): array {
    $result = ['success' => false, 'error' => '', 'post_id' => null];
    
    try {
        if (empty(INSTAGRAM_ACCESS_TOKEN) || empty(INSTAGRAM_BUSINESS_ACCOUNT_ID)) {
            throw new Exception('Instagram credentials not configured');
        }
        
        // Placeholder: Implement Instagram Content Publishing here.
        // Typically: create media -> publish media via Instagram Graph API.
        throw new Exception('Instagram posting not implemented in this codebase. Please integrate Instagram Graph API media creation/publishing with your tokens.');
    } catch (Exception $e) {
        $result['error'] = $e->getMessage();
        logSocialMedia("Instagram post failed: " . $e->getMessage(), 'ERROR');
    }
    
    return $result;
}

/**
 * Post to LinkedIn
 */
function postToLinkedIn(array $newsData): array {
    $result = ['success' => false, 'error' => '', 'post_id' => null];
    
    try {
        // Validate credentials
        if (empty(LINKEDIN_ACCESS_TOKEN) || empty(LINKEDIN_ORGANIZATION_URN)) {
            throw new Exception('LinkedIn credentials not configured');
        }
        
        // Prepare content
        $summary = strip_tags($newsData['summary']);
        $maxLength = LINKEDIN_MAX_CHARS - mb_strlen($newsData['title']) - 50;
        if (mb_strlen($summary) > $maxLength) {
            $summary = mb_substr($summary, 0, $maxLength) . '...';
        }
        
        // Build post content
        $text = $newsData['title'] . "\n\n" . $summary . "\n\n" . $newsData['url'];
        
        // Prepare API payload
        $payload = [
            'author' => LINKEDIN_ORGANIZATION_URN,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => [
                    'shareCommentary' => [
                        'text' => $text
                    ],
                    'shareMediaCategory' => 'ARTICLE'
                ]
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC'
            ]
        ];
        
        // Add article link if available
        if (!empty($newsData['url'])) {
            $payload['specificContent']['com.linkedin.ugc.ShareContent']['media'] = [[
                'status' => 'READY',
                'description' => [
                    'text' => $summary
                ],
                'originalUrl' => $newsData['url'],
                'title' => [
                    'text' => $newsData['title']
                ]
            ]];
        }
        
        // API endpoint
        $endpoint = "https://api.linkedin.com/" . LINKEDIN_API_VERSION . "/ugcPosts";
        
        // Make API request
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $endpoint,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . LINKEDIN_ACCESS_TOKEN,
                'Content-Type: application/json',
                'X-Restli-Protocol-Version: 2.0.0'
            ],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception("cURL error: {$curlError}");
        }
        
        if ($httpCode === 201) {
            // LinkedIn returns the post ID in the Location header
            $result['success'] = true;
            logSocialMedia("LinkedIn post successful", 'INFO');
        } else {
            $responseData = json_decode($response, true);
            $errorMsg = $responseData['message'] ?? 'Unknown error';
            throw new Exception("LinkedIn API error ({$httpCode}): {$errorMsg}");
        }
        
    } catch (Exception $e) {
        $result['error'] = $e->getMessage();
        logSocialMedia("LinkedIn post failed: " . $e->getMessage(), 'ERROR');
    }
    
    return $result;
}

/**
 * Post to Nextdoor (placeholder)
 * Note: Nextdoor does not expose a public posting API broadly. Use your webhook/API if available.
 */
function postToNextdoor(array $newsData): array {
    $result = ['success' => false, 'error' => 'Nextdoor posting not implemented. Provide API/webhook details to enable.', 'post_id' => null];
    logSocialMedia("Nextdoor post skipped: no implementation", 'INFO');
    return $result;
}

/**
 * Post to Yelp (placeholder)
 * Note: Yelp public APIs are primarily for data lookup; posting requires partner access.
 */
function postToYelp(array $newsData): array {
    $result = ['success' => false, 'error' => 'Yelp posting not implemented. Provide API/webhook details to enable.', 'post_id' => null];
    logSocialMedia("Yelp post skipped: no implementation", 'INFO');
    return $result;
}
