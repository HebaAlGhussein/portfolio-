<?php
require_once "includes/init.php";

if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

$userId = currentUserId();

// جلب البروفايل
$stmt = db()->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->execute([$userId]);
$profile = $stmt->fetch();

// قيم افتراضية للعرض في الفورم
$full_name      = $profile['full_name']         ?? '';
$job_title      = $profile['job_title']         ?? '';
$specialization = $profile['specialization']    ?? '';
$hero_desc      = $profile['hero_description']  ?? '';
$about          = $profile['about']             ?? '';
$education      = $profile['education']         ?? '';
$profile_image  = $profile['profile_image_path'] ?? null;

// رابط البورتفوليو العام
$portfolioUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/index.php?u=' . $userId;

// تحضير CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // تحقق من CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Invalid CSRF token');
    }

    $full_name      = trim($_POST['full_name']      ?? '');
    $job_title      = trim($_POST['job_title']      ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $hero_desc      = trim($_POST['hero_description'] ?? '');
    $about          = trim($_POST['about']          ?? '');
    $education      = trim($_POST['education']      ?? '');

    if ($full_name === '')      $errors[] = "Full name is required.";
    if ($job_title === '')      $errors[] = "Job title is required.";
    if ($hero_desc === '')      $errors[] = "Hero description is required.";
    if ($about === '')          $errors[] = "About is required.";
    if ($specialization === '') $errors[] = "Specialization is required.";
    if ($education === '')      $errors[] = "Education is required.";

    if (empty($errors)) {
        $pdo = db();

        if ($profile) {
            $stmt = $pdo->prepare("
                UPDATE profiles
                   SET full_name = ?,
                       job_title = ?,
                       specialization = ?,
                       hero_description = ?,
                       about = ?,
                       education = ?
                 WHERE user_id = ?
            ");
            $stmt->execute([
                $full_name,
                $job_title,
                $specialization,
                $hero_desc,
                $about,
                $education,
                $userId
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO profiles
                    (user_id, full_name, job_title, specialization, hero_description, about, education, profile_image_path)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId,
                $full_name,
                $job_title,
                $specialization,
                $hero_desc,
                $about,
                $education,
                $profile_image
            ]);
        }

        header("Location: dashboard.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Edit Profile</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="auth-body">

<div class="dashboard-shell">

    <!-- SIDEBAR -->
    <aside class="dash-sidebar">
        <div class="dash-user">
            <div class="dash-avatar">
                <?php if (!empty($profile_image)): ?>
                    <img src="<?= e($profile_image) ?>" alt="Profile">
                <?php else: ?>
                    <span><?= e(strtoupper($full_name[0] ?? 'U')) ?></span>
                <?php endif; ?>
            </div>
            <div class="dash-user-info">
                <h2><?= e($full_name ?: 'Your Name') ?></h2>
                <p><?= e($job_title ?: 'Your Job Title') ?></p>
            </div>
        </div>

        <nav class="dash-nav">
            <a href="index.php?u=<?= e($userId) ?>" target="_blank">View Portfolio</a>
            <a href="logout.php">Logout</a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="dash-main">
        <header class="dash-header">
            <h1>Edit Profile</h1>
            <p>Update your main portfolio information and copy your public link.</p>
        </header>

        <!-- بلوك رابط البورتفوليو -->
        <div class="dash-alert">
            <label style="font-size:13px; font-weight:700; display:block; margin-bottom:6px;">
                Your public portfolio link
            </label>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <input type="text"
                       id="portfolioLink"
                       value="<?= e($portfolioUrl) ?>"
                       readonly
                       style="flex:1; min-width:220px; padding:8px 10px; border-radius:8px; border:1px solid rgba(148,163,184,0.55);">
                <button type="button"
                        class="btn btn-outline"
                        onclick="copyPortfolioLink()">
                    Copy Link
                </button>
            </div>
        </div>

        <!-- أخطاء التحقق -->
        <?php if (!empty($errors)): ?>
            <div class="dash-alert dash-alert-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- فورم تعديل البروفايل -->
        <form method="POST" class="dash-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <div class="dash-grid">
                <div class="dash-field">
                    <label for="full_name">Full Name</label>
                    <input id="full_name" name="full_name" type="text"
                           value="<?= e($full_name) ?>" required>
                </div>

                <div class="dash-field">
                    <label for="job_title">Job Title</label>
                    <input id="job_title" name="job_title" type="text"
                           value="<?= e($job_title) ?>" required>
                </div>

                <div class="dash-field">
                    <label for="specialization">Specialization</label>
                    <input id="specialization" name="specialization" type="text"
                           value="<?= e($specialization) ?>" required>
                </div>

                <div class="dash-field dash-span-2">
                    <label for="hero_description">Hero Description</label>
                    <textarea id="hero_description" name="hero_description" required><?= e($hero_desc) ?></textarea>
                </div>

                <div class="dash-field dash-span-2">
                    <label for="about">About</label>
                    <textarea id="about" name="about" required><?= e($about) ?></textarea>
                </div>

                <div class="dash-field dash-span-2">
                    <label for="education">Education</label>
                    <input id="education" name="education" type="text"
                           value="<?= e($education) ?>" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Save Changes</button>
        </form>
    </main>
</div>

<script>
function copyPortfolioLink() {
    var input = document.getElementById('portfolioLink');
    if (!input) return;
    input.select();
    input.setSelectionRange(0, 99999); // للموبايل
    try {
        document.execCommand('copy');
        alert('Link copied to clipboard!');
    } catch (e) {
        alert('Could not copy. Please copy it manually.');
    }
}
</script>

</body>
</html>