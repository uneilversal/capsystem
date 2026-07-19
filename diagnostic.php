<?php
// diagnostic.php — DROP THIS FILE AFTER DEBUGGING, it's for testing only
require_once 'config.php';

echo "<h2>Job Posts Table — Column Definition</h2>";
$r = $conn->query("SHOW COLUMNS FROM job_posts LIKE 'status'");
$col = $r->fetch_assoc();
echo "<pre>"; print_r($col); echo "</pre>";

echo "<h2>All Distinct Status Values Currently in DB</h2>";
$r = $conn->query("SELECT status, COUNT(*) as count FROM job_posts GROUP BY status");
echo "<table border='1' cellpadding='6'><tr><th>status</th><th>count</th></tr>";
while ($row = $r->fetch_assoc()) {
    echo "<tr><td>" . htmlspecialchars($row['status']) . "</td><td>{$row['count']}</td></tr>";
}
echo "</table>";

echo "<h2>Last 5 Job Posts (raw)</h2>";
$r = $conn->query("SELECT id, job_title, status, created_at FROM job_posts ORDER BY created_at DESC LIMIT 5");
echo "<table border='1' cellpadding='6'><tr><th>id</th><th>job_title</th><th>status</th><th>created_at</th></tr>";
while ($row = $r->fetch_assoc()) {
    echo "<tr><td>{$row['id']}</td><td>" . htmlspecialchars($row['job_title']) . "</td><td>" . htmlspecialchars($row['status']) . "</td><td>{$row['created_at']}</td></tr>";
}
echo "</table>";

echo "<h2>Fix — Run This Now</h2>";
echo "<form method='POST'><button name='fix' type='submit' style='padding:10px 20px; background:red; color:white; font-size:16px;'>Run Migration Fix</button></form>";

if (isset($_POST['fix'])) {
    $conn->query("ALTER TABLE job_posts MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending'");
    $conn->query("UPDATE job_posts SET status = 'approved' WHERE status = 'active'");
    echo "<p style='color:green; font-weight:bold;'>✅ Done! Refresh this page to verify the column is now VARCHAR(20).</p>";
}
?>
