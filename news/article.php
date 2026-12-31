<?php
require_once __DIR__ . '/../config/database.php';

function ensureNewsSchema(PDO $pdo): void {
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
    try {
        $pdo->exec("ALTER TABLE news ADD COLUMN slug VARCHAR(300) NOT NULL AFTER summary, ADD UNIQUE KEY uq_news_slug (slug)");
    } catch (Exception $e) {
        // ignore if exists
    }
    try {
        $pdo->exec("ALTER TABLE news ADD COLUMN image_url VARCHAR(500) DEFAULT NULL AFTER summary");
    } catch (Exception $e) {
        // ignore if exists
    }
}

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

$pdo = getDBConnection();
ensureNewsSchema($pdo);
$stmt = $pdo->prepare("SELECT id, title, summary, image_url, source_url, created_at FROM news WHERE slug = :slug LIMIT 1");
$stmt->execute([':slug' => $slug]);
$article = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$article) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
  <title><?php echo $article ? htmlspecialchars($article['title']) . ' – Act of Valor News' : 'News not found'; ?></title>
  <meta name="description" content="<?php echo $article ? htmlspecialchars(mb_substr(strip_tags($article['summary']), 0, 160)) : 'Crime-related news article'; ?>">
  <link rel="icon" type="image/png" href="../assets/images/logo.png">
  
  <?php if ($article): ?>
    <?php
      $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
      $canonicalUrl = $baseUrl . '/news/' . htmlspecialchars($article['slug']);
    ?>
    <link rel="canonical" href="<?php echo $canonicalUrl; ?>">
    
    <!-- NewsArticle Schema -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "NewsArticle",
      "headline": "<?php echo htmlspecialchars($article['title']); ?>",
      "image": [
        "<?php echo !empty($article['image_url']) ? htmlspecialchars($article['image_url']) : 'https://actofvalorllc.com/assets/images/logo.png'; ?>"
      ],
      "datePublished": "<?php echo date('c', strtotime($article['created_at'])); ?>",
      "dateModified": "<?php echo date('c', strtotime($article['updated_at'] ?? $article['created_at'])); ?>",
      "author": [{
          "@type": "Organization",
          "name": "Act of Valor LLC",
          "url": "https://actofvalorllc.com"
        }],
      "publisher": {
        "@type": "Organization",
        "name": "Act of Valor LLC",
        "logo": {
          "@type": "ImageObject",
          "url": "https://actofvalorllc.com/assets/images/logo.png"
        }
      }
    }
    </script>
    
    <!-- Breadcrumb Schema -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [{
        "@type": "ListItem",
        "position": 1,
        "name": "Home",
        "item": "https://actofvalorllc.com"
      },{
        "@type": "ListItem",
        "position": 2,
        "name": "News",
        "item": "https://actofvalorllc.com/news/"
      },{
        "@type": "ListItem",
        "position": 3,
        "name": "<?php echo htmlspecialchars($article['title']); ?>",
        "item": "<?php echo $canonicalUrl; ?>"
      }]
    }
    </script>
  <?php endif; ?>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../styles.css">
  <script src="../js/header.js" defer></script>
  <script src="../js/footer.js" defer></script>
  <script src="../js/weather-alerts.js" defer></script>
</head>
<body>
  <main>
    <section class="section" style="padding-top: 140px;">
      <div class="container">
        <?php if (!$article): ?>
          <h1>News article not found</h1>
          <p>The requested news article could not be found.</p>
          <p><a class="link" href="/news/">Back to all news</a></p>
        <?php else: ?>
          <p class="eyebrow">USA Crime News</p>
          <h1><?php echo htmlspecialchars($article['title']); ?></h1>
          <p class="news-meta" style="margin-top:8px;">
            <?php
              $date = new DateTime($article['created_at']);
              echo $date->format('M d, Y • H:i');
            ?>
          </p>
          <?php if (!empty($article['image_url'])): ?>
            <div style="margin:16px 0;">
              <img src="<?php echo htmlspecialchars($article['image_url']); ?>" alt="News image" style="width:100%; max-height:420px; object-fit:cover; border-radius:14px; border:1px solid rgba(11,29,59,0.1);">
            </div>
          <?php endif; ?>
          <div class="news-content" style="font-size:16px; line-height:1.7; color:#2f3a4f; margin-top:12px;">
            <?php echo $article['summary']; ?>
          </div>
          <?php if (!empty($article['source_url'])): ?>
            <p class="news-meta" style="margin-top:16px;"><a class="news-source" href="#" data-source-url="<?php echo htmlspecialchars($article['source_url']); ?>" target="_blank" rel="noopener">Read full article</a></p>
          <?php endif; ?>
          <?php
            $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
            $articleUrl = $baseUrl . '/news/' . htmlspecialchars($article['slug']);
            $shareTitle = htmlspecialchars($article['title']);
            $shareText = htmlspecialchars(mb_substr($article['summary'], 0, 100));
          ?>
          <div class="news-share" style="margin-top: 24px;">
            <span class="news-share-label">Share:</span>
            <div class="news-share-buttons">
              <button type="button" class="news-share-btn news-share-whatsapp" data-platform="whatsapp" data-url="<?php echo $articleUrl; ?>" data-title="<?php echo $shareTitle; ?>" data-text="<?php echo $shareText; ?>" aria-label="Share on WhatsApp" title="Share on WhatsApp">
                <span class="news-share-icon">💬</span>
              </button>
              <button type="button" class="news-share-btn news-share-facebook" data-platform="facebook" data-url="<?php echo $articleUrl; ?>" data-title="<?php echo $shareTitle; ?>" aria-label="Share on Facebook" title="Share on Facebook">
                <span class="news-share-icon">f</span>
              </button>
              <button type="button" class="news-share-btn news-share-twitter" data-platform="twitter" data-url="<?php echo $articleUrl; ?>" data-title="<?php echo $shareTitle; ?>" aria-label="Share on Twitter" title="Share on Twitter">
                <span class="news-share-icon">🐦</span>
              </button>
              <button type="button" class="news-share-btn news-share-linkedin" data-platform="linkedin" data-url="<?php echo $articleUrl; ?>" data-title="<?php echo $shareTitle; ?>" aria-label="Share on LinkedIn" title="Share on LinkedIn">
                <span class="news-share-icon">in</span>
              </button>
              <button type="button" class="news-share-btn news-share-copy" data-platform="copy" data-url="<?php echo $articleUrl; ?>" aria-label="Copy link" title="Copy link">
                <span class="news-share-icon">🔗</span>
              </button>
            </div>
          </div>
          <div class="news-related-services" style="margin-top: 40px; padding: 24px; background: rgba(11,29,59,0.03); border-radius: 14px; border: 1px solid rgba(11,29,59,0.08);">
            <h3 style="margin-bottom: 16px; font-size: 20px;">Need Emergency Restoration?</h3>
            <p style="margin-bottom: 20px; font-size: 15px;">We provide 24/7 professional restoration services for water, fire, mold, and trauma-related emergencies in Smyrna, GA and surrounding areas.</p>
            <div style="display: flex; flex-wrap: wrap; gap: 12px;">
              <a href="/category/services/water-damage-restoration/" class="pill subtle" style="text-decoration: none;">Water Damage</a>
              <a href="/category/services/mold-remediation/" class="pill subtle" style="text-decoration: none;">Mold Removal</a>
              <a href="/category/services/fire-remediation/" class="pill subtle" style="text-decoration: none;">Fire Cleanup</a>
              <a href="/category/services/trauma-crime-scene-cleanup/" class="pill subtle" style="text-decoration: none;">Trauma Cleanup</a>
            </div>
            <div style="margin-top: 24px;">
              <a href="/contact-us/" class="btn btn-primary" style="display: inline-block;">Get Free Estimate</a>
            </div>
          </div>

          <p style="margin-top:32px;"><a class="link" href="/news/">← Back to all news</a></p>
        <?php endif; ?>
      </div>
    </section>
  </main>
  <script>
    // Share functionality
    function getShareUrl(platform, url, title, text) {
      const encodedUrl = encodeURIComponent(url);
      const encodedTitle = encodeURIComponent(title);
      const shareText = text ? encodeURIComponent(text.substring(0, 100)) : encodedTitle;
      
      switch(platform) {
        case 'whatsapp':
          return `https://wa.me/?text=${encodedTitle}%20${encodedUrl}`;
        case 'facebook':
          return `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`;
        case 'twitter':
          return `https://twitter.com/intent/tweet?url=${encodedUrl}&text=${encodedTitle}`;
        case 'linkedin':
          return `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;
        case 'copy':
          return url;
        default:
          return url;
      }
    }

    function shareToPlatform(platform, url, title, text) {
      const shareUrl = getShareUrl(platform, url, title, text);
      
      if (platform === 'copy') {
        navigator.clipboard.writeText(shareUrl).then(() => {
          const message = document.createElement('div');
          message.className = 'share-copy-message';
          message.textContent = 'Link copied to clipboard!';
          document.body.appendChild(message);
          setTimeout(() => {
            message.classList.add('show');
          }, 10);
          setTimeout(() => {
            message.classList.remove('show');
            setTimeout(() => message.remove(), 300);
          }, 2000);
        }).catch(() => {
          alert('Failed to copy link. Please try again.');
        });
      } else {
        window.open(shareUrl, '_blank', 'width=600,height=400,noopener,noreferrer');
      }
    }
    
    // Add click handlers for source link and share buttons
    document.addEventListener('DOMContentLoaded', function() {
      const sourceLink = document.querySelector('.news-source[data-source-url]');
      if (sourceLink) {
        sourceLink.addEventListener('click', function(e) {
          e.preventDefault();
          const sourceUrl = this.getAttribute('data-source-url');
          if (sourceUrl) {
            window.open(sourceUrl, '_blank', 'noopener,noreferrer');
          }
        });
      }
      
      const shareButtons = document.querySelectorAll('.news-share-btn[data-platform]');
      shareButtons.forEach((btn) => {
        btn.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          const platform = this.getAttribute('data-platform');
          const url = this.getAttribute('data-url');
          const title = this.getAttribute('data-title') || '';
          const text = this.getAttribute('data-text') || '';
          
          if (url) {
            shareToPlatform(platform, url, title, text);
          }
        });
      });
    });
  </script>
</body>
</html>
