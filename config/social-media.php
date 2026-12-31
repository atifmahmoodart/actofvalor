<?php
/**
 * Social Media Configuration
 * 
 * This file contains all API credentials and configuration for social media posting.
 * 
 * IMPORTANT: Keep this file secure and never commit it to version control with real credentials.
 * 
 * Setup Instructions:
 * 
 * 1. FACEBOOK:
 *    - Go to https://developers.facebook.com/
 *    - Create a new app
 *    - Get a Page Access Token (long-lived)
 *    - Get your Page ID
 *    - Add both to the variables below
 * 
 * 2. INSTAGRAM (via Facebook Graph API):
 *    - Requires a Facebook app with Instagram Basic Display/Content Publishing
 *    - Requires an Instagram Business/Creator account connected to a Facebook Page
 *    - Obtain Instagram Graph API token and Instagram Business Account ID
 * 
 * 3. LINKEDIN:
 *    - Go to https://www.linkedin.com/developers/
 *    - Create a new app
 *    - Request Marketing Developer Platform access
 *    - Get OAuth 2.0 access token
 *    - Get your Organization (person) URN
 *    - Add credentials below
 * 
 * 4. NEXTDOOR / 5. YELP:
 *    - Public posting APIs are limited; placeholders are provided.
 *    - Populate tokens/webhooks if you have programmatic posting access.
 * 
 * To disable a platform, set its ENABLED constant to false.
 */

// ============================================================================
// FACEBOOK CONFIGURATION
// ============================================================================
define('FACEBOOK_ENABLED', false); // Set to true to enable Facebook posting
define('FACEBOOK_PAGE_ACCESS_TOKEN', 'YOUR_FACEBOOK_PAGE_ACCESS_TOKEN_HERE');
define('FACEBOOK_PAGE_ID', 'YOUR_FACEBOOK_PAGE_ID_HERE');
define('FACEBOOK_API_VERSION', 'v18.0'); // Update as needed

// ============================================================================
// LINKEDIN CONFIGURATION
// ============================================================================
define('LINKEDIN_ENABLED', false); // Set to true to enable LinkedIn posting
define('LINKEDIN_ACCESS_TOKEN', 'YOUR_LINKEDIN_ACCESS_TOKEN_HERE');
define('LINKEDIN_ORGANIZATION_URN', 'YOUR_LINKEDIN_ORG_URN_HERE'); // Format: urn:li:organization:12345678
define('LINKEDIN_API_VERSION', 'v2'); // API version (usually v2)

// ============================================================================
// INSTAGRAM CONFIGURATION (via Facebook Graph API)
// ============================================================================
define('INSTAGRAM_ENABLED', false); // Set to true to enable Instagram posting
define('INSTAGRAM_ACCESS_TOKEN', 'YOUR_INSTAGRAM_ACCESS_TOKEN_HERE'); // Instagram Graph access token
define('INSTAGRAM_BUSINESS_ACCOUNT_ID', 'YOUR_INSTAGRAM_BUSINESS_ACCOUNT_ID_HERE'); // numeric ID

// ============================================================================
// NEXTDOOR CONFIGURATION (placeholder)
// ============================================================================
define('NEXTDOOR_ENABLED', false); // Set to true to attempt Nextdoor posting
define('NEXTDOOR_API_TOKEN', 'YOUR_NEXTDOOR_API_TOKEN_OR_WEBHOOK_HERE');

// ============================================================================
// YELP CONFIGURATION (placeholder)
// ============================================================================
define('YELP_ENABLED', false); // Set to true to attempt Yelp posting
define('YELP_API_TOKEN', 'YOUR_YELP_API_TOKEN_OR_WEBHOOK_HERE');

// ============================================================================
// GENERAL SETTINGS
// ============================================================================
define('SOCIAL_MEDIA_BASE_URL', 'https://actofvalorllc.com'); // Your website base URL
define('SOCIAL_MEDIA_ENABLE_LOGGING', true); // Enable error logging
define('SOCIAL_MEDIA_LOG_FILE', __DIR__ . '/../logs/social-media.log'); // Log file path

// Maximum character limits per platform (for truncation)
define('FACEBOOK_MAX_CHARS', 5000);
define('LINKEDIN_MAX_CHARS', 3000);
define('INSTAGRAM_MAX_CHARS', 2200); // Instagram caption limit (approx)

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================

/**
 * Check if social media posting is enabled for any platform
 */
function isSocialMediaEnabled(): bool {
    return FACEBOOK_ENABLED || LINKEDIN_ENABLED || INSTAGRAM_ENABLED || NEXTDOOR_ENABLED || YELP_ENABLED;
}

/**
 * Log a message to the social media log file
 */
function logSocialMedia(string $message, string $level = 'INFO'): void {
    if (!SOCIAL_MEDIA_ENABLE_LOGGING) {
        return;
    }
    
    $logDir = dirname(SOCIAL_MEDIA_LOG_FILE);
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    
    @file_put_contents(SOCIAL_MEDIA_LOG_FILE, $logMessage, FILE_APPEND | LOCK_EX);
}
