<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config/database.php';
} catch (Throwable $e) {
    // Return empty result if database config can't be loaded
    echo json_encode([
        'success' => true,
        'data' => [],
        'pagination' => [
            'current_page' => 1,
            'total_pages' => 0,
            'total_items' => 0,
            'items_per_page' => isset($_GET['limit']) ? (int)$_GET['limit'] : 12,
            'has_prev' => false,
            'has_next' => false
        ]
    ]);
    exit;
}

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
        // ignore if already exists
    }
    try {
        $pdo->exec("ALTER TABLE news ADD COLUMN image_url VARCHAR(500) DEFAULT NULL AFTER summary");
    } catch (Exception $e) {
        // ignore if already exists
    }
}

function slugifyLocal(string $text, int $id): string {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim($text, '-');
    $text = $text ?: 'news';
    return $text . '-' . $id;
}

try {
    $pdo = getDBConnection();
    ensureNewsSchema($pdo);

    // Pagination parameters
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = min(max(1, $limit), 50); // Between 1 and 50
    $offset = ($page - 1) * $limit;

    // Get total count
    $countStmt = $pdo->query("SELECT COUNT(*) as total FROM news");
    $totalCount = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalCount / $limit);

    // Get paginated results
    $stmt = $pdo->prepare("SELECT id, title, slug, summary, image_url, source_url, created_at FROM news ORDER BY created_at DESC LIMIT :lim OFFSET :offset");
    $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        if (empty($row['slug'])) {
            $row['slug'] = slugifyLocal($row['title'] ?? 'news', (int)($row['id'] ?? 0));
        }
    }

    echo json_encode([
        'success' => true,
        'data' => $rows,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_items' => $totalCount,
            'items_per_page' => $limit,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    // Return empty result instead of error so page still loads
    echo json_encode([
        'success' => true,
        'data' => [],
        'pagination' => [
            'current_page' => 1,
            'total_pages' => 0,
            'total_items' => 0,
            'items_per_page' => isset($_GET['limit']) ? (int)$_GET['limit'] : 12,
            'has_prev' => false,
            'has_next' => false
        ]
    ]);
}
?>
