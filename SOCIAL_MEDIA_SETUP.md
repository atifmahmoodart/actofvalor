# Social Media Auto-Posting Setup Guide

This guide explains how to set up automatic social media posting when news articles are published.

## Overview

The system automatically posts to Facebook, Instagram (via Instagram Graph), LinkedIn, and includes placeholders for Nextdoor and Yelp whenever you publish a news article through the admin panel. Posting happens immediately after the article is saved to the database.

## Files Structure

- `config/social-media.php` - Contains all API credentials and configuration
- `api/social-post.php` - Handles the posting logic for all platforms
- `admin/news.php` - Integrated to trigger social posting automatically

## Setup Instructions

### 1. Facebook Setup

1. **Go to Facebook Developers**: https://developers.facebook.com/
2. **Create a new app**:
   - Click "My Apps" → "Create App"
   - Choose "Business" type
   - Fill in app details

3. **Get Page Access Token**:
   - Go to "Tools" → "Graph API Explorer"
   - Select your app from the dropdown
   - Click "Generate Access Token"
   - Select your Facebook Page
   - Grant permissions: `pages_manage_posts`, `pages_read_engagement`
   - Copy the generated token (this is a short-lived token)

4. **Get Long-Lived Token** (recommended):
   - Use the Graph API Explorer or make a request:
   ```
   GET https://graph.facebook.com/v18.0/oauth/access_token?
     grant_type=fb_exchange_token&
     client_id={your-app-id}&
     client_secret={your-app-secret}&
     fb_exchange_token={short-lived-token}
   ```
   - This returns a long-lived token (60 days)

5. **Get Your Page ID**:
   - Go to your Facebook Page
   - Click "About" → "Page ID" (or use Graph API Explorer)

6. **Update `config/social-media.php`**:
   ```php
   define('FACEBOOK_ENABLED', true);
   define('FACEBOOK_PAGE_ACCESS_TOKEN', 'your-long-lived-token-here');
   define('FACEBOOK_PAGE_ID', 'your-page-id-here');
   ```

### 2. Instagram Setup (via Instagram Graph API)

> Requires an Instagram Business/Creator account connected to a Facebook Page and a Facebook app with the proper permissions.

1. Ensure your Instagram account is a Business/Creator account and connected to a Facebook Page.
2. In Facebook Developers, add Instagram Basic Display / Content Publishing permissions to your app.
3. Obtain an Instagram Graph access token.
4. Get your Instagram Business Account ID.
5. Update `config/social-media.php`:
   ```php
   define('INSTAGRAM_ENABLED', true);
   define('INSTAGRAM_ACCESS_TOKEN', 'your-instagram-graph-token');
   define('INSTAGRAM_BUSINESS_ACCOUNT_ID', 'your-business-account-id');
   ```
6. Note: Instagram posting here is a placeholder—you must implement media upload + publishing using the Instagram Graph API.

### 3. LinkedIn Setup

1. **Go to LinkedIn Developers**: https://www.linkedin.com/developers/
2. **Create a new app**:
   - Click "Create app"
   - Fill in app details
   - Add your website URL in "Authorized redirect URLs"

3. **Request Marketing Developer Platform Access**:
   - Go to "Products" tab
   - Request access to "Marketing Developer Platform"
   - Wait for approval (can take a few days)

4. **Get OAuth 2.0 Token**:
   - Go to "Auth" tab
   - Use OAuth 2.0 flow to get an access token
   - Required scopes: `w_member_social`, `w_organization_social`
   - You can use a tool like Postman or make direct API calls

5. **Get Organization URN**:
   - Use the LinkedIn API to get your organization URN:
   ```
   GET https://api.linkedin.com/v2/organizationalEntityAcls?q=roleAssignee
   Authorization: Bearer {your-access-token}
   ```
   - Look for the URN in format: `urn:li:organization:12345678`

6. **Update `config/social-media.php`**:
   ```php
   define('LINKEDIN_ENABLED', true);
   define('LINKEDIN_ACCESS_TOKEN', 'your-oauth-token-here');
   define('LINKEDIN_ORGANIZATION_URN', 'urn:li:organization:12345678');
   ```

### 4. Nextdoor (Placeholder)

Nextdoor does not expose a broadly available public posting API. If you have partner API access or a webhook:

1. Obtain your API token/webhook endpoint from Nextdoor/your integration partner.
2. Update `config/social-media.php`:
   ```php
   define('NEXTDOOR_ENABLED', true);
   define('NEXTDOOR_API_TOKEN', 'your-nextdoor-token-or-webhook');
   ```
3. Implement your Nextdoor posting logic in `api/social-post.php` inside `postToNextdoor()`.

### 5. Yelp (Placeholder)

Yelp’s public APIs are primarily for data lookup. Posting usually requires partner access.

1. Obtain your Yelp posting token/webhook (if available to you).
2. Update `config/social-media.php`:
   ```php
   define('YELP_ENABLED', true);
   define('YELP_API_TOKEN', 'your-yelp-token-or-webhook');
   ```
3. Implement your Yelp posting logic in `api/social-post.php` inside `postToYelp()`.

## Configuration

Edit `config/social-media.php` to:

1. **Enable/Disable platforms**: Set `FACEBOOK_ENABLED`, `INSTAGRAM_ENABLED`, `LINKEDIN_ENABLED`, `NEXTDOOR_ENABLED`, `YELP_ENABLED` as needed
2. **Add your credentials**: Replace all `YOUR_*_HERE` placeholders with actual values
3. **Set base URL**: Update `SOCIAL_MEDIA_BASE_URL` if different from default
4. **Configure logging**: Set `SOCIAL_MEDIA_ENABLE_LOGGING` to `true` (recommended)

## How It Works

1. **Admin publishes news**: When you add a news article in `admin/news.php`
2. **Automatic trigger**: After saving to database, the system calls `postToSocialMedia()`
3. **Platform posting**: Each enabled platform receives the post with:
   - Article title
   - Article summary (stripped of HTML)
   - Article URL
   - Article image (if available)
   - Instagram/Nextdoor/Yelp are placeholders until you add real API/webhook logic
4. **Error handling**: If posting fails, errors are logged but don't prevent the news article from being saved

## Testing

1. **Enable one platform at a time** for testing
2. **Check logs**: View `logs/social-media.log` for detailed error messages
3. **Test with a sample post**: Create a test news article and verify it appears on social media

## Logging

All social media posting activity is logged to `logs/social-media.log` (if logging is enabled).

To view logs:
```bash
tail -f logs/social-media.log
```

Log entries include:
- Timestamp
- Log level (INFO, ERROR)
- Platform
- Success/failure messages
- Error details

## Troubleshooting

### Facebook Errors

- **"Invalid access token"**: Token may have expired. Get a new long-lived token.
- **"Page not found"**: Verify your Page ID is correct.
- **"Insufficient permissions"**: Make sure your token has `pages_manage_posts` permission.

### LinkedIn Errors

- **"Unauthorized"**: Token may have expired. Get a new OAuth token.
- **"Organization URN invalid"**: Verify your URN format: `urn:li:organization:12345678`
- **"Insufficient permissions"**: Make sure you have Marketing Developer Platform access.

## Security Notes

⚠️ **IMPORTANT**: 

- Never commit `config/social-media.php` with real credentials to version control
- Keep your API tokens secure and rotate them regularly
- Use long-lived tokens where possible to reduce manual token updates
- Monitor logs for any suspicious activity

### Instagram Notes
- Instagram Graph posting requires media creation + publishing endpoints; this code includes placeholders. Implement before enabling in production.

### Nextdoor / Yelp Notes
- Public posting APIs are limited. The code includes placeholders; provide your own webhook/API integrations if available.

## Support

For platform-specific API issues, refer to:
- Facebook API Docs: https://developers.facebook.com/docs/
- Instagram Graph API: https://developers.facebook.com/docs/instagram-api
- LinkedIn API Docs: https://docs.microsoft.com/en-us/linkedin/
