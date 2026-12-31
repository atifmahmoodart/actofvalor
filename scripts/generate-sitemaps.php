<?php
/**
 * Advanced Sitemap Generator for actofvalorllc.com
 * Generates Sitemap Index, Pages, News (Google News), and Categories sitemaps.
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../config/database.php';

$BASE_URL = 'https://actofvalorllc.com';

/**
 * Helper to write XML to file
 */
function saveSitemap($filename, $content) {
    if (file_put_contents($filename, $content) !== false) {
        echo "Successfully generated $filename\n";
    } else {
        echo "Error generating $filename\n";
    }
}

/**
 * Generate Sitemap Index
 */
function generateIndexSitemap($sitemaps) {
    global $BASE_URL;
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    
    foreach ($sitemaps as $sitemap) {
        $xml .= "  <sitemap>\n";
        $xml .= "    <loc>$BASE_URL/sitemaps/$sitemap</loc>\n";
        $xml .= "    <lastmod>" . date('Y-m-d') . "</lastmod>\n";
        $xml .= "  </sitemap>\n";
    }
    
    $xml .= '</sitemapindex>';
    return $xml;
}

/**
 * Generate Pages Sitemap
 */
function generatePagesSitemap() {
    global $BASE_URL;
    $pages = [
        '/' => ['priority' => '1.0', 'changefreq' => 'daily'],
        '/about-us/' => ['priority' => '0.8', 'changefreq' => 'monthly'],
        '/our-mission/' => ['priority' => '0.8', 'changefreq' => 'monthly'],
        '/news/' => ['priority' => '0.9', 'changefreq' => 'daily'],
        '/contact-us/' => ['priority' => '0.8', 'changefreq' => 'monthly'],
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    foreach ($pages as $path => $meta) {
        $url = $BASE_URL . $path;
        $xml .= "  <url>\n";
        $xml .= "    <loc>$url</loc>\n";
        $xml .= "    <changefreq>{$meta['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$meta['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }

    $xml .= '</urlset>';
    return $xml;
}

/**
 * Generate News Sitemap (Google News compatible)
 */
function generateNewsSitemap($pdo) {
    global $BASE_URL;
    
    // Google News sitemaps should only include content from the last 2 days
    $stmt = $pdo->prepare("SELECT title, slug, created_at FROM news WHERE created_at >= DATE_SUB(NOW(), INTERVAL 2 DAY) ORDER BY created_at DESC");
    $stmt->execute();
    $news = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" ' . "\n";
    $xml .= '        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";

    foreach ($news as $item) {
        $url = "$BASE_URL/news/" . $item['slug'];
        $pubDate = date('c', strtotime($item['created_at']));
        $title = htmlspecialchars($item['title'], ENT_XML1, 'UTF-8');
        
        $xml .= "  <url>\n";
        $xml .= "    <loc>$url</loc>\n";
        $xml .= "    <news:news>\n";
        $xml .= "      <news:publication>\n";
        $xml .= "        <news:name>Act of Valor LLC</news:name>\n";
        $xml .= "        <news:language>en</news:language>\n";
        $xml .= "      </news:publication>\n";
        $xml .= "      <news:publication_date>$pubDate</news:publication_date>\n";
        $xml .= "      <news:title>$title</news:title>\n";
        $xml .= "    </news:news>\n";
        $xml .= "  </url>\n";
    }

    $xml .= '</urlset>';
    return $xml;
}

/**
 * Generate Categories Sitemap
 */
function generateCategoriesSitemap() {
    global $BASE_URL;
    $categories = [
        '/category/services/water-damage-restoration/',
        '/category/services/fire-remediation/',
        '/category/services/mold-remediation/',
        '/category/services/sewer-remediation/',
        '/category/services/trauma-crime-scene-cleanup/',
        '/category/services/damage-restoration/',
        '/category/services/water-remediation/',
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    foreach ($categories as $path) {
        $url = $BASE_URL . $path;
        $xml .= "  <url>\n";
        $xml .= "    <loc>$url</loc>\n";
        $xml .= "    <changefreq>weekly</changefreq>\n";
        $xml .= "    <priority>0.7</priority>\n";
        $xml .= "  </url>\n";
    }

    $xml .= '</urlset>';
    return $xml;
}

// Execution
try {
    $pdo = getDBConnection();
    
    // Directory mapping
    $sitemapsDir = __DIR__ . '/../sitemaps';
    $rootDir = __DIR__ . '/..';

    // Generate specific sitemaps
    saveSitemap("$sitemapsDir/sitemap-pages.xml", generatePagesSitemap());
    saveSitemap("$sitemapsDir/sitemap-news.xml", generateNewsSitemap($pdo));
    saveSitemap("$sitemapsDir/sitemap-categories.xml", generateCategoriesSitemap());

    // Generate Index
    $sitemapFiles = ['sitemap-pages.xml', 'sitemap-news.xml', 'sitemap-categories.xml'];
    saveSitemap("$rootDir/sitemap.xml", generateIndexSitemap($sitemapFiles));

    echo "\nSitemap generation complete.\n";

} catch (Exception $e) {
    echo "Fatal error: " . $e->getMessage() . "\n";
    exit(1);
}
