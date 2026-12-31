<?php
require_once __DIR__ . '/auth.php';
requireAdmin();

// Get database connection
require_once __DIR__ . '/../config/database.php';

// Fetch all contact submissions
$pdo = getDBConnection();
$stmt = $pdo->query("SELECT * FROM contact_submissions ORDER BY created_at DESC");
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$totalSubmissions = count($submissions);
$stmt = $pdo->query("SELECT COUNT(DISTINCT email) as unique_emails FROM contact_submissions");
$uniqueEmails = $stmt->fetch(PDO::FETCH_ASSOC)['unique_emails'];

// Today submissions count
$today = date('Y-m-d');
$todaySubmissions = 0;
foreach ($submissions as $submission) {
  if (isset($submission['created_at']) && strpos($submission['created_at'], $today) === 0) {
    $todaySubmissions++;
  }
}

// Latest submissions (top 3)
$latestSubmissions = array_slice($submissions, 0, 3);

// Handle delete submission
$deleteSuccess = '';
$deleteError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_submission') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM contact_submissions WHERE id = :id LIMIT 1");
                $stmt->execute([':id' => $id]);
                if ($stmt->rowCount() > 0) {
                    $deleteSuccess = 'Submission deleted successfully.';
                    // Refresh the page to update the list
                    header('Location: dashboard.php?success=' . urlencode($deleteSuccess));
                    exit;
                } else {
                    $deleteError = 'Submission not found.';
                }
            } catch (Exception $e) {
                $deleteError = 'Error deleting submission.';
            }
        } else {
            $deleteError = 'Invalid submission ID.';
        }
    } elseif ($_POST['action'] === 'bulk_delete_submissions') {
        $ids = $_POST['ids'] ?? [];
        if (!empty($ids) && is_array($ids)) {
            // Sanitize IDs
            $ids = array_map('intval', $ids);
            $ids = array_filter($ids, function($id) { return $id > 0; });
            
            if (!empty($ids)) {
                try {
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    $stmt = $pdo->prepare("DELETE FROM contact_submissions WHERE id IN ($placeholders)");
                    $stmt->execute($ids);
                    
                    $count = $stmt->rowCount();
                    if ($count > 0) {
                        $deleteSuccess = $count . ' submissions deleted successfully.';
                        header('Location: dashboard.php?success=' . urlencode($deleteSuccess));
                        exit;
                    } else {
                        $deleteError = 'No submissions found to delete.';
                    }
                } catch (Exception $e) {
                    $deleteError = 'Error deleting submissions.';
                }
            } else {
                $deleteError = 'Invalid submission IDs.';
            }
        } else {
            $deleteError = 'No submissions selected.';
        }
    }
}

// Check for success message from redirect
if (isset($_GET['success'])) {
    $deleteSuccess = $_GET['success'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | Act of Valor</title>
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

    /* Grid overlay */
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

    .dashboard-container {
      position: relative;
      z-index: 1;
      max-width: 1320px;
      margin: 0 auto;
      padding: 32px 20px 48px;
    }

    .dashboard-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 28px;
      flex-wrap: wrap;
      gap: 12px;
    }

    .dashboard-title {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .dashboard-title img {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: rgba(0, 255, 170, 0.08);
      padding: 6px;
    }

    .dashboard-title h1 {
      font-size: 26px;
      color: var(--accent-strong);
      letter-spacing: 0.2px;
      text-shadow: 0 0 12px rgba(0, 255, 170, 0.5);
    }

    .dashboard-title small {
      display: block;
      color: var(--muted);
      font-size: 13px;
    }

    .header-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }

    .btn {
      padding: 10px 16px;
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

    .btn-primary {
      background: linear-gradient(135deg, rgba(0,255,170,0.25), rgba(0,255,170,0.12));
      color: var(--text);
    }

    .btn-logout {
      background: rgba(255, 71, 87, 0.12);
      color: var(--danger);
      border-color: rgba(255, 71, 87, 0.35);
      box-shadow: 0 0 12px rgba(255, 71, 87, 0.2);
    }

    .dash-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 20px;
      margin-bottom: 20px;
    }

    .card {
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 20px;
      box-shadow: var(--shadow);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
    }

    .stat-card {
      background: linear-gradient(135deg, rgba(0,255,170,0.12), rgba(0,255,170,0.04));
      border: 1px solid rgba(0, 255, 170, 0.35);
      border-radius: 14px;
      padding: 16px;
      box-shadow: 0 10px 24px rgba(0,0,0,0.25);
    }

    .stat-label {
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: var(--muted);
      margin-bottom: 6px;
    }

    .stat-value {
      font-size: 30px;
      font-weight: 700;
      color: var(--accent-strong);
      text-shadow: 0 0 10px rgba(0, 255, 170, 0.4);
    }

    .stat-subtext {
      font-size: 12px;
      color: var(--muted);
      margin-top: 4px;
    }

    .panel-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
    }

    .panel-header h2 {
      font-size: 18px;
      color: var(--accent-strong);
      text-shadow: 0 0 8px rgba(0, 255, 170, 0.3);
    }

    .table-wrapper {
      overflow-x: auto;
      border: 1px solid var(--border);
      border-radius: 12px;
      background: var(--panel-soft);
    }

    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    thead { background: rgba(0, 255, 170, 0.06); }
    th, td { padding: 12px 14px; text-align: left; }
    th { color: var(--muted); font-size: 12px; letter-spacing: 0.6px; text-transform: uppercase; }
    tbody tr { border-top: 1px solid rgba(0, 255, 170, 0.08); }
    tbody tr:hover { background: rgba(0, 255, 170, 0.04); }
    .email-cell { color: var(--accent-strong); font-weight: 600; }
    .service-badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      background: rgba(0, 255, 170, 0.12);
      color: var(--accent);
      font-size: 12px;
      font-weight: 600;
      border: 1px solid rgba(0, 255, 170, 0.35);
    }
    .date-cell { color: var(--muted); font-size: 12px; white-space: nowrap; }

    .empty-state { text-align: center; padding: 48px 16px; color: var(--muted); }
    .empty-state h3 { color: var(--text); margin-bottom: 6px; }

    .message {
      padding: 12px 16px;
      border-radius: 10px;
      border: 1px solid var(--border);
      margin-bottom: 12px;
    }

    .message.success { 
      background: rgba(0, 255, 170, 0.12); 
      color: var(--accent); 
      border-color: rgba(0, 255, 170, 0.35);
    }
    
    .message.error { 
      background: rgba(255, 71, 87, 0.12); 
      color: var(--danger); 
      border-color: rgba(255, 71, 87, 0.35);
    }

    .btn-delete-submission {
      font-size: 12px;
      padding: 6px 12px;
    }

    .timeline {
      display: grid;
      gap: 12px;
      margin-top: 12px;
    }

    .timeline-item {
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px;
      background: rgba(0, 255, 170, 0.04);
      box-shadow: 0 10px 24px rgba(0,0,0,0.25);
    }

    .timeline-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 6px;
    }

    .timeline-name { font-weight: 700; color: var(--text); }
    .timeline-email { color: var(--muted); font-size: 13px; }
    .timeline-meta { color: var(--muted); font-size: 12px; }
    .pill { padding: 4px 10px; border-radius: 999px; background: rgba(0, 255, 170, 0.1); color: var(--accent-strong); font-size: 12px; font-weight: 600; border: 1px solid rgba(0,255,170,0.35); }

    /* Expandable Section Styles */
    .section-toggle {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: rgba(0, 255, 170, 0.08);
      color: var(--accent);
      cursor: pointer;
      transition: all 0.3s ease;
      padding: 0;
      margin: 0;
    }

    .section-toggle:hover {
      background: rgba(0, 255, 170, 0.15);
      border-color: var(--accent);
      transform: scale(1.05);
    }

    .section-toggle svg {
      width: 18px;
      height: 18px;
      transition: transform 0.3s ease;
    }

    .section-toggle.expanded svg {
      transform: rotate(180deg);
    }

    .section-content {
      overflow: visible;
      transition: opacity 0.3s ease;
      opacity: 1;
    }

    /* Hide activities beyond the first one by default */
    .timeline-item[data-index="2"],
    .timeline-item[data-index="3"] {
      display: none;
    }

    .expandable-section.expanded .timeline-item[data-index="2"],
    .expandable-section.expanded .timeline-item[data-index="3"] {
      display: block;
    }

    /* Hide submission rows beyond the first 5 */
    .submission-row-hidden {
      display: none;
    }

    /* Load More Button Styles */
    #load-more-submissions {
      min-width: 140px;
      position: relative;
    }

    #load-more-submissions:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      pointer-events: none;
    }

    #load-more-submissions.loading {
      color: transparent;
    }

    #load-more-submissions.loading::after {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 16px;
      height: 16px;
      border: 2px solid currentColor;
      border-top-color: transparent;
      border-radius: 50%;
      animation: spin 0.6s linear infinite;
    }

    @keyframes spin {
      to { transform: translate(-50%, -50%) rotate(360deg); }
    }

    @media (max-width: 1024px) { .dash-grid { grid-template-columns: 1fr; } }
    @media (max-width: 768px) {
      .dashboard-container { padding: 20px 14px 32px; }
      table { font-size: 12px; }
      th, td { padding: 10px; }
    }
  </style>
</head>
<body>
  <div class="dashboard-container">
    <div class="dashboard-header">
      <div class="dashboard-title">
        <img src="/assets/images/logo.png" alt="Act of Valor logo">
        <div>
          <h1>Admin Dashboard</h1>
          <div style="color: var(--muted); font-size: 13px;">Operational overview & contact insights</div>
        </div>
      </div>
      <div class="header-actions">
        <a href="backup.php" class="btn btn-primary">Backup Database</a>
        <a href="news.php" class="btn btn-primary">Manage News</a>
        <a href="../" class="btn">← Back to site</a>
        <a href="logout.php" class="btn btn-logout">Logout</a>
      </div>
    </div>

    <div class="dash-grid">
      <div class="card">
        <div class="panel-header">
          <h2>At a glance</h2>
        </div>
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-label">Total Submissions</div>
            <div class="stat-value"><?php echo number_format($totalSubmissions); ?></div>
            <div class="stat-subtext">All time</div>
          </div>
          <div class="stat-card">
            <div class="stat-label">Unique Emails</div>
            <div class="stat-value"><?php echo number_format($uniqueEmails); ?></div>
            <div class="stat-subtext">Distinct contacts</div>
          </div>
          <div class="stat-card">
            <div class="stat-label">Today</div>
            <div class="stat-value"><?php echo number_format($todaySubmissions); ?></div>
            <div class="stat-subtext">New submissions</div>
          </div>
        </div>
      </div>

      <div class="card expandable-section">
        <div class="panel-header">
          <h2>Latest activity</h2>
          <div style="display: flex; align-items: center; gap: 10px;">
            <span class="pill" id="activity-count"><?php echo min(1, count($latestSubmissions)); ?> shown</span>
            <button class="section-toggle" aria-label="Toggle section" aria-expanded="false">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 9l6 6 6-6"/>
              </svg>
            </button>
          </div>
        </div>
        <div class="section-content">
          <?php if (empty($latestSubmissions)): ?>
            <div class="empty-state">
              <h3>No activity yet</h3>
              <p>Recent submissions will appear here.</p>
            </div>
          <?php else: ?>
            <div class="timeline">
              <?php 
              $index = 0;
              foreach ($latestSubmissions as $submission): 
                $index++;
              ?>
                <div class="timeline-item" data-index="<?php echo $index; ?>">
                  <div class="timeline-top">
                    <div>
                      <div class="timeline-name">
                        <?php echo htmlspecialchars($submission['first_name'] . ' ' . $submission['last_name']); ?>
                      </div>
                      <div class="timeline-email"><?php echo htmlspecialchars($submission['email']); ?></div>
                    </div>
                    <span class="pill"><?php echo htmlspecialchars($submission['service']); ?></span>
                  </div>
                  <div class="timeline-meta">
                    <?php 
                      $date = new DateTime($submission['created_at']);
                      echo $date->format('M d, Y • H:i');
                    ?>
                     • <?php echo htmlspecialchars($submission['phone'] ?: 'No phone'); ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="panel-header">
        <h2>Contact form submissions</h2>
        <div id="bulk-actions" style="display: none;">
          <button id="btn-bulk-delete" class="btn btn-logout" style="padding: 6px 12px; font-size: 12px;" title="Delete selected submissions">
            Delete Selected (<span id="selected-count">0</span>)
          </button>
        </div>
      </div>

      <?php if (!empty($deleteSuccess)): ?>
        <div class="message success" style="margin-bottom: 16px;"><?php echo htmlspecialchars($deleteSuccess); ?></div>
      <?php endif; ?>
      <?php if (!empty($deleteError)): ?>
        <div class="message error" style="margin-bottom: 16px;"><?php echo htmlspecialchars($deleteError); ?></div>
      <?php endif; ?>
      <?php if (empty($submissions)): ?>
        <div class="empty-state">
          <h3>No submissions yet</h3>
          <p>Contact form submissions will appear here once users start submitting.</p>
        </div>
      <?php else: ?>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th style="width: 40px;"><input type="checkbox" id="select-all-submissions" style="cursor: pointer;"></th>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Service</th>
                <th>Message</th>
                <th>IP Address</th>
                <th>Submitted</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $rowIndex = 0;
              $serialNumber = 0;
              foreach ($submissions as $submission): 
                $rowIndex++;
                $serialNumber++;
                $isHidden = $rowIndex > 5 ? 'submission-row-hidden' : '';
              ?>
                <tr class="submission-row <?php echo $isHidden; ?>" data-row-index="<?php echo $rowIndex; ?>" data-db-id="<?php echo htmlspecialchars($submission['id']); ?>">
                  <td><input type="checkbox" class="submission-checkbox" data-db-id="<?php echo htmlspecialchars($submission['id']); ?>" style="cursor: pointer;"></td>
                  <td>#<?php echo $serialNumber; ?></td>
                  <td>
                    <strong><?php echo htmlspecialchars($submission['first_name'] . ' ' . $submission['last_name']); ?></strong>
                  </td>
                  <td class="email-cell"><?php echo htmlspecialchars($submission['email']); ?></td>
                  <td><?php echo htmlspecialchars($submission['phone']); ?></td>
                  <td>
                    <span class="service-badge"><?php echo htmlspecialchars($submission['service']); ?></span>
                  </td>
                  <td>
                    <?php 
                    $message = $submission['message'] ?? '';
                    echo $message ? htmlspecialchars(substr($message, 0, 50)) . (strlen($message) > 50 ? '...' : '') : '<em style="color: var(--muted);">No message</em>';
                    ?>
                  </td>
                  <td style="color: var(--muted); font-size: 11px;">
                    <?php echo htmlspecialchars($submission['ip_address'] ?? 'N/A'); ?>
                  </td>
                  <td class="date-cell">
                    <?php 
                    $date = new DateTime($submission['created_at']);
                    echo $date->format('M d, Y') . '<br>' . $date->format('H:i:s');
                    ?>
                  </td>
                  <td>
                    <button class="btn-delete-submission btn btn-logout" data-db-id="<?php echo htmlspecialchars($submission['id']); ?>" style="padding: 6px 12px; font-size: 12px;" title="Delete submission">
                      Delete
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if (count($submissions) > 5): ?>
          <div style="display: flex; justify-content: center; margin-top: 20px;">
            <button id="load-more-submissions" class="btn btn-primary" data-total="<?php echo count($submissions); ?>" data-shown="5" data-per-page="5">
              Load More
            </button>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <script>
    // Initialize expandable sections
    (function() {
      const expandableSections = document.querySelectorAll('.expandable-section');
      
      expandableSections.forEach((section) => {
        const toggle = section.querySelector('.section-toggle');
        const content = section.querySelector('.section-content');
        const countPill = section.querySelector('#activity-count');
        
        if (!toggle || !content) return;
        
        // Set initial state (collapsed by default - showing only 1 activity)
        section.classList.remove('expanded');
        toggle.classList.remove('expanded');
        toggle.setAttribute('aria-expanded', 'false');
        
        // Function to update count
        function updateCount() {
          if (!countPill) return;
          const isExpanded = section.classList.contains('expanded');
          const totalItems = section.querySelectorAll('.timeline-item').length;
          
          if (isExpanded) {
            // Show up to 3 activities when expanded
            const shown = Math.min(3, totalItems);
            countPill.textContent = shown + ' shown';
          } else {
            // Show only 1 activity when collapsed
            countPill.textContent = '1 shown';
          }
        }
        
        // Initial count update
        updateCount();
        
        // Toggle on click
        toggle.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          
          const isExpanded = section.classList.contains('expanded');
          
          if (isExpanded) {
            section.classList.remove('expanded');
            toggle.classList.remove('expanded');
            toggle.setAttribute('aria-expanded', 'false');
          } else {
            section.classList.add('expanded');
            toggle.classList.add('expanded');
            toggle.setAttribute('aria-expanded', 'true');
          }
          
          // Update count after toggle
          setTimeout(updateCount, 100);
        });
      });
    })();

    // Load More Submissions functionality
    (function() {
      const loadMoreBtn = document.getElementById('load-more-submissions');
      if (!loadMoreBtn) return;

      loadMoreBtn.addEventListener('click', function() {
        const total = parseInt(loadMoreBtn.getAttribute('data-total'));
        const shown = parseInt(loadMoreBtn.getAttribute('data-shown'));
        const perPage = parseInt(loadMoreBtn.getAttribute('data-per-page'));
        const nextShown = shown + perPage;

        // Show loading state
        loadMoreBtn.disabled = true;
        loadMoreBtn.classList.add('loading');
        loadMoreBtn.textContent = 'Loading...';

        // Show next batch of rows
        setTimeout(function() {
          const hiddenRows = document.querySelectorAll('.submission-row-hidden');
          let shownCount = 0;

          hiddenRows.forEach(function(row) {
            if (shownCount < perPage) {
              row.classList.remove('submission-row-hidden');
              shownCount++;
            }
          });

          // Update button state
          if (nextShown >= total) {
            // All rows are shown, hide the button
            loadMoreBtn.style.display = 'none';
          } else {
            // Update shown count
            loadMoreBtn.setAttribute('data-shown', nextShown);
            loadMoreBtn.disabled = false;
            loadMoreBtn.classList.remove('loading');
            loadMoreBtn.textContent = 'Load More';
          }
        }, 300); // Small delay for smooth transition
      });
    })();

    // Delete submission functionality
    (function() {
      const deleteButtons = document.querySelectorAll('.btn-delete-submission');
      
      deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          
          const dbId = button.getAttribute('data-db-id');
          if (!dbId) return;
          
          // Confirm deletion
          const confirmed = confirm('Are you sure you want to delete this submission? This action cannot be undone.');
          if (!confirmed) return;
          
          // Create form and submit
          const form = document.createElement('form');
          form.method = 'POST';
          form.style.display = 'none';
          
          const actionInput = document.createElement('input');
          actionInput.type = 'hidden';
          actionInput.name = 'action';
          actionInput.value = 'delete_submission';
          form.appendChild(actionInput);
          
          const idInput = document.createElement('input');
          idInput.type = 'hidden';
          idInput.name = 'id';
          idInput.value = dbId;
          form.appendChild(idInput);
          
          document.body.appendChild(form);
          form.submit();
        });
      });
    })();

    // Bulk delete functionality
    (function() {
      const selectAllCheckbox = document.getElementById('select-all-submissions');
      const submissionCheckboxes = document.querySelectorAll('.submission-checkbox');
      const bulkActions = document.getElementById('bulk-actions');
      const selectedCountSpan = document.getElementById('selected-count');
      const bulkDeleteBtn = document.getElementById('btn-bulk-delete');

      function updateBulkActionsState() {
        const checkedCount = document.querySelectorAll('.submission-checkbox:checked').length;
        if (checkedCount > 0) {
          bulkActions.style.display = 'block';
          selectedCountSpan.textContent = checkedCount;
        } else {
          bulkActions.style.display = 'none';
        }
        
        // Update select all checkbox state
        if (selectAllCheckbox) {
          selectAllCheckbox.checked = checkedCount === submissionCheckboxes.length && submissionCheckboxes.length > 0;
        }
      }

      if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
          submissionCheckboxes.forEach(cb => {
            cb.checked = selectAllCheckbox.checked;
          });
          updateBulkActionsState();
        });
      }

      submissionCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateBulkActionsState);
      });

      if (bulkDeleteBtn) {
        bulkDeleteBtn.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          
          console.log('Bulk delete button clicked');
          
          const checkedCheckboxes = document.querySelectorAll('.submission-checkbox:checked');
          console.log('Checked checkboxes count:', checkedCheckboxes.length);
          
          if (checkedCheckboxes.length === 0) {
            console.warn('No items selected for deletion');
            return;
          }
          
          const ids = [];
          checkedCheckboxes.forEach(function(cb) {
            const id = cb.getAttribute('data-db-id');
            if (id) ids.push(id);
          });
          
          console.log('IDs to delete:', ids);
          
          if (ids.length === 0) {
            console.error('No valid IDs found in selected items');
            return;
          }
          
          if (!confirm(`Are you sure you want to delete ${ids.length} selected submission(s)? This action cannot be undone.`)) {
            console.log('Deletion cancelled by user');
            return;
          }
          
          try {
            console.log('Creating submission form...');
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'dashboard.php';
            form.style.display = 'none';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'bulk_delete_submissions';
            form.appendChild(actionInput);
            
            ids.forEach(function(id) {
              const idInput = document.createElement('input');
              idInput.type = 'hidden';
              idInput.name = 'ids[]';
              idInput.value = id;
              form.appendChild(idInput);
            });
            
            document.body.appendChild(form);
            console.log('Submitting form...');
            form.submit();
          } catch (err) {
            console.error('Error during form creation or submission:', err);
            alert('An error occurred while trying to delete submissions. Please check the console for details.');
          }
        });
      }
    })();
  </script>
</body>
</html>
