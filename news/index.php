<?php
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
// Ensure news table exists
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;
");

// Pagination parameters
$itemsPerPage = 12;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $itemsPerPage;

// Get total count
$countStmt = $pdo->query("SELECT COUNT(*) as total FROM news");
$totalCount = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalCount / $itemsPerPage);

// Get paginated results
$stmt = $pdo->prepare("SELECT id, title, slug, summary, image_url, source_url, created_at FROM news ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$newsItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ensure slugs exist
foreach ($newsItems as &$item) {
    if (empty($item['slug'])) {
        $item['slug'] = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $item['title'])) . '-' . $item['id'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
  <title>USA Crime News & Public Safety Updates | Act of Valor Restoration Services</title>
  <meta name="description" content="Stay informed with the latest crime-related news and public safety updates across the United States. Curated incidents and public safety stories from Act of Valor.">
  <meta name="keywords" content="crime news USA, public safety news, crime updates, safety news, crime incidents, public safety stories, US crime news">
  <meta name="author" content="Act of Valor LLC">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <meta name="googlebot" content="index, follow">
  
  <!-- Open Graph / Facebook -->
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://actofvalorllc.com/news/">
  <meta property="og:title" content="USA Crime News & Public Safety Updates | Act of Valor">
  <meta property="og:description" content="Stay informed with the latest crime-related news and public safety updates across the United States. Curated incidents and public safety stories.">
  <meta property="og:image" content="https://actofvalorllc.com/assets/images/logo.png">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="USA Crime News">
  <meta property="og:site_name" content="Act of Valor Restoration Services">
  <meta property="og:locale" content="en_US">
  
  <!-- Twitter -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:url" content="https://actofvalorllc.com/news/">
  <meta name="twitter:title" content="USA Crime News & Public Safety Updates">
  <meta name="twitter:description" content="Latest crime-related news and public safety updates across the United States.">
  <meta name="twitter:image" content="https://actofvalorllc.com/assets/images/logo.png">
  <meta name="twitter:image:alt" content="USA Crime News">
  
  <!-- Canonical URL -->
  <link rel="canonical" href="https://actofvalorllc.com/news/">
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="../assets/images/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../styles.css">
  <script src="../js/header.js" defer></script>
  <script src="../js/footer.js" defer></script>
  <script src="../js/weather-alerts.js" defer></script>
  
  <!-- Structured Data (JSON-LD) -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "CollectionPage",
    "name": "USA Crime News & Public Safety Updates",
    "description": "Latest crime-related news and public safety updates across the United States",
    "url": "https://actofvalorllc.com/news/",
    "mainEntity": {
      "@type": "ItemList",
      "itemListElement": []
    },
    "publisher": {
      "@type": "Organization",
      "name": "Act of Valor Restoration Services",
      "url": "https://actofvalorllc.com",
      "logo": {
        "@type": "ImageObject",
        "url": "https://actofvalorllc.com/assets/images/logo.png"
      }
    }
  }
  </script>
</head>
<body>
  <main>
    <section class="section" style="padding-top: 140px;">
      <div class="container news-header" style="margin-bottom: 32px;">
        <div>
          <p class="eyebrow">USA Crime News</p>
          <h1>Latest crime-related updates</h1>
          <p class="news-subtext">Curated incidents and public safety stories from across the United States.</p>
        </div>
        <div class="news-cta">
          <a class="link" href="/contact-us/">Share a tip →</a>
        </div>
      </div>
      <div class="container">
        <div class="news-grid" aria-live="polite">
          <?php if (empty($newsItems)): ?>
            <div class="news-empty">No news available yet.</div>
          <?php else: ?>
            <?php foreach ($newsItems as $item): ?>
              <article class="news-card">
                <?php if (!empty($item['slug'])): ?>
                  <a href="/news/<?php echo htmlspecialchars($item['slug']); ?>" class="news-link">
                    <?php if (!empty($item['image_url'])): ?>
                      <div class="news-thumb"><img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="News image"></div>
                    <?php endif; ?>
                  </a>
                <?php else: ?>
                  <?php if (!empty($item['image_url'])): ?>
                    <div class="news-thumb"><img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="News image"></div>
                  <?php endif; ?>
                <?php endif; ?>
                <div class="news-meta">
                  <?php
                    $date = new DateTime($item['created_at']);
                    echo $date->format('M d, Y');
                  ?>
                </div>
                <?php if (!empty($item['slug'])): ?>
                  <a href="/news/<?php echo htmlspecialchars($item['slug']); ?>" class="news-link">
                    <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                  </a>
                <?php else: ?>
                  <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                <?php endif; ?>
                <div class="news-summary"><?php echo $item['summary']; ?></div>
                <div class="news-meta">
                  <?php if (!empty($item['source_url'])): ?>
                    <a class="news-source" href="#" data-source-url="<?php echo htmlspecialchars($item['source_url']); ?>" target="_blank" rel="noopener">Read full article</a>
                  <?php endif; ?>
                  <?php if (!empty($item['slug'])): ?>
                    <?php
                      $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                      $articleUrl = $baseUrl . '/news/' . htmlspecialchars($item['slug']);
                      $shareTitle = htmlspecialchars($item['title']);
                      $shareText = htmlspecialchars(mb_substr($item['summary'], 0, 100));
                    ?>
                    <div class="news-share">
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
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        
        <?php if ($totalPages > 1): ?>
          <div class="news-pagination">
            <?php if ($page > 1): ?>
              <a href="?page=<?php echo $page - 1; ?>" class="pagination-btn pagination-prev">← Previous</a>
            <?php else: ?>
              <span class="pagination-btn pagination-prev disabled">← Previous</span>
            <?php endif; ?>
            
            <div class="pagination-numbers">
              <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                
                if ($startPage > 1): ?>
                  <a href="?page=1" class="pagination-number">1</a>
                  <?php if ($startPage > 2): ?>
                    <span class="pagination-ellipsis">...</span>
                  <?php endif; ?>
                <?php endif;
                
                for ($i = $startPage; $i <= $endPage; $i++): ?>
                  <?php if ($i == $page): ?>
                    <span class="pagination-number active"><?php echo $i; ?></span>
                  <?php else: ?>
                    <a href="?page=<?php echo $i; ?>" class="pagination-number"><?php echo $i; ?></a>
                  <?php endif; ?>
                <?php endfor;
                
                if ($endPage < $totalPages): ?>
                  <?php if ($endPage < $totalPages - 1): ?>
                    <span class="pagination-ellipsis">...</span>
                  <?php endif; ?>
                  <a href="?page=<?php echo $totalPages; ?>" class="pagination-number"><?php echo $totalPages; ?></a>
                <?php endif; ?>
            </div>
            
            <?php if ($page < $totalPages): ?>
              <a href="?page=<?php echo $page + 1; ?>" class="pagination-btn pagination-next">Next →</a>
            <?php else: ?>
              <span class="pagination-btn pagination-next disabled">Next →</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
  <script src="../script.js"></script>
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
    
    // Add click handlers for source links and share buttons
    document.addEventListener('DOMContentLoaded', function() {
      const sourceLinks = document.querySelectorAll('.news-source[data-source-url]');
      sourceLinks.forEach((link) => {
        link.addEventListener('click', function(e) {
          e.preventDefault();
          const sourceUrl = this.getAttribute('data-source-url');
          if (sourceUrl) {
            window.open(sourceUrl, '_blank', 'noopener,noreferrer');
          }
        });
      });
      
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
