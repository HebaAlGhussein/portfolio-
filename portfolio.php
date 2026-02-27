<?php
require_once "includes/init.php";

$userId = $_GET['u'] ?? null;

$profile = null;

if ($userId) {
    $stmt = db()->prepare("SELECT * FROM profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch();
}
?>

<?php if ($profile): ?>

<h1><?= e($profile['full_name']) ?></h1>
<h3><?= e($profile['job_title']) ?></h3>
<p><?= e($profile['about']) ?></p>

<?php else: ?>

<h2>No portfolio found</h2>

<?php endif; ?>


