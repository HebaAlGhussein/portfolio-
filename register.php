<?php
require_once __DIR__ . "/includes/init.php";

/**
 * تحويل النص إلى slug (رابط جميل بدون مسافات وحروف خاصة)
 */
function make_slug(string $str): string {
    $str = strtolower(trim($str));
    // تحويل المسافات إلى -
    $str = preg_replace('/\s+/', '-', $str);
    // إزالة أي شيء غير حروف/أرقام/-
    $str = preg_replace('/[^a-z0-9\-]/', '', $str);
    // إزالة - مكررة
    $str = preg_replace('/-+/', '-', $str);
    return $str;
}

if (isLoggedIn()) {
  header("Location: edit.php");
  exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pdo = db();

  try {
    // ===== Read inputs =====
    $fullName   = trim($_POST['fullName'] ?? '');
    $jobTitle   = trim($_POST['jobTitle'] ?? '');
    $heroDesc   = trim($_POST['description'] ?? '');
    $about      = trim($_POST['about'] ?? '');
    $spec       = trim($_POST['specialization'] ?? '');
    $education  = trim($_POST['education'] ?? '');

    $interest1  = trim($_POST['interest1'] ?? '');
    $interest2  = trim($_POST['interest2'] ?? '');
    $interest3  = trim($_POST['interest3'] ?? '');

    $goal1      = trim($_POST['goal1'] ?? '');
    $goal2      = trim($_POST['goal2'] ?? '');
    $goal3      = trim($_POST['goal3'] ?? '');

    $p1Title    = trim($_POST['project1Title'] ?? '');
    $p1Url      = trim($_POST['project1Url'] ?? '');
    $p1Desc     = trim($_POST['project1Desc'] ?? '');

    $p2Title    = trim($_POST['project2Title'] ?? '');
    $p2Url      = trim($_POST['project2Url'] ?? '');
    $p2Desc     = trim($_POST['project2Desc'] ?? '');

    $p3Title    = trim($_POST['project3Title'] ?? '');
    $p3Url      = trim($_POST['project3Url'] ?? '');
    $p3Desc     = trim($_POST['project3Desc'] ?? '');

    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirmPassword'] ?? '';

    // ===== Basic validation =====
    if ($email === '' || $password === '' || $fullName === '' || $jobTitle === '') {
        throw new RuntimeException("Please fill in required fields.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException("Invalid email format.");
    }

    if ($password !== $confirm) {
        throw new RuntimeException("Passwords do not match.");
    }

    if (strlen($password) < 8) {
        throw new RuntimeException("Password must be at least 8 characters.");
    }

    // ===== Check email unique =====
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        throw new RuntimeException("This email is already registered.");
    }

    // ===== Generate unique slug for profile =====
    $baseSlug = make_slug($fullName !== '' ? $fullName : $email);

    $slug = $baseSlug;
    $i = 1;
    while (true) {
        $stmt = $pdo->prepare("SELECT 1 FROM profiles WHERE slug = ?");
        $stmt->execute([$slug]);
        if (!$stmt->fetch()) {
            // slug متاح
            break;
        }
        $slug = $baseSlug . '-' . $i;
        $i++;
    }

    // ===== Upload images =====
    $profileImagePath = uploadImage('profileImage', 'profiles');
    if (!$profileImagePath) {
        throw new RuntimeException("Profile image is required.");
    }

    $p1Img = uploadImage('project1Image', 'projects');
    $p2Img = uploadImage('project2Image', 'projects');
    $p3Img = uploadImage('project3Image', 'projects');

    if (!$p1Img || !$p2Img || !$p3Img) {
        throw new RuntimeException("All project images are required.");
    }

    // ===== Insert into DB (transaction) =====
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    // users
    $stmt = $pdo->prepare("INSERT INTO users (email, password_hash) VALUES (?, ?)");
    $stmt->execute([$email, $hash]);
    $userId = (int)$pdo->lastInsertId();

    // profiles (مع slug)
    $stmt = $pdo->prepare("
      INSERT INTO profiles
        (user_id, full_name, job_title, specialization, hero_description, about, education, profile_image_path, slug)
      VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
      $userId,
      $fullName,
      $jobTitle,
      $spec,
      $heroDesc,
      $about,
      $education,
      $profileImagePath,
      $slug
    ]);

    // interests
    $stmt = $pdo->prepare("INSERT INTO interests (user_id, interest) VALUES (?, ?)");
    foreach ([$interest1, $interest2, $interest3] as $it) {
      if ($it !== '') $stmt->execute([$userId, $it]);
    }

    // goals
    $stmt = $pdo->prepare("INSERT INTO goals (user_id, goal) VALUES (?, ?)");
    foreach ([$goal1, $goal2, $goal3] as $g) {
      if ($g !== '') $stmt->execute([$userId, $g]);
    }

    // projects
    $stmt = $pdo->prepare("
      INSERT INTO projects (user_id, title, url, description, image_path, sort_order)
      VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([$userId, $p1Title, $p1Url, $p1Desc, $p1Img, 1]);
    $stmt->execute([$userId, $p2Title, $p2Url, $p2Desc, $p2Img, 2]);
    $stmt->execute([$userId, $p3Title, $p3Url, $p3Desc, $p3Img, 3]);

    $pdo->commit();

    // Login automatically
    login($userId);
    header("Location: index.php?u=" . $userId);
    exit;

  } catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error = $t->getMessage();
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account</title>
  <link rel="stylesheet" href="css/style.css">
</head>

<body class="auth-body">
  <div class="auth-container auth-container--wide">
    <h2>Create Your Profile</h2>
    <p class="auth-subtitle">Fill in your details to generate your portfolio.</p>

    <?php if ($error): ?>
      <p style="color:red; margin: 10px 0;"><?= e($error) ?></p>
    <?php endif; ?>

    <form id="registerForm"
          action="register.php"
          method="POST"
          enctype="multipart/form-data">

      <!-- Profile Image -->
      <div class="field">
        <label for="profileImage">Profile Image</label>
        <input type="file" id="profileImage" name="profileImage" accept="image/*" required>
      </div>

      <!-- BASIC INFO -->
      <div class="block">
        <h4 class="block-title">Basic Info</h4>

        <div class="auth-grid">
          <div class="field">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="fullName" placeholder="e.g. Heba" required>
          </div>

          <div class="field">
            <label for="job">Job Title</label>
            <input type="text" id="job" name="jobTitle" placeholder="e.g. Front-End Developer" required>
          </div>

          <div class="field auth-span-2">
            <label for="description">Short Description (Hero Section)</label>
            <textarea id="description" name="description" placeholder="Short hero description..." required></textarea>
          </div>

          <div class="field auth-span-2">
            <label for="about">About You</label>
            <textarea id="about" name="about" placeholder="Write your about section..." required></textarea>
          </div>

          <div class="field">
            <label for="specialization">Specialization</label>
            <input type="text" id="specialization" name="specialization" placeholder="e.g. UI/UX, Front-End" required>
          </div>

          <div class="field">
            <label for="education">University Education</label>
            <input type="text" id="education" name="education" placeholder="e.g. IUG - Computer Engineering" required>
          </div>
        </div>
      </div>

      <!-- Interests -->
      <div class="block">
        <h4 class="block-title">Interests (3)</h4>

        <div class="auth-grid">
          <div class="field">
            <label for="interest1">Interest 1</label>
            <input type="text" id="interest1" name="interest1" placeholder="Interest 1" required>
          </div>

          <div class="field">
            <label for="interest2">Interest 2</label>
            <input type="text" id="interest2" name="interest2" placeholder="Interest 2" required>
          </div>

          <div class="field auth-span-2">
            <label for="interest3">Interest 3</label>
            <input type="text" id="interest3" name="interest3" placeholder="Interest 3" required>
          </div>
        </div>
      </div>

      <!-- Goals -->
      <div class="block">
        <h4 class="block-title">Goals (3)</h4>

        <div class="auth-grid">
          <div class="field">
            <label for="goal1">Goal 1</label>
            <input type="text" id="goal1" name="goal1" placeholder="Goal 1" required>
          </div>

          <div class="field">
            <label for="goal2">Goal 2</label>
            <input type="text" id="goal2" name="goal2" placeholder="Goal 2" required>
          </div>

          <div class="field auth-span-2">
            <label for="goal3">Goal 3</label>
            <input type="text" id="goal3" name="goal3" placeholder="Goal 3" required>
          </div>
        </div>
      </div>

      <!-- Projects -->
      <div class="block">
        <h4 class="block-title">Projects (3)</h4>
        <p class="block-subtitle">Add title, URL, description and image for each project.</p>

        <!-- Project 1 -->
        <div class="project-block">
          <div class="project-head"><span class="project-badge">Project 1</span></div>
          <div class="auth-grid">
            <div class="field">
              <label for="project1Title">Project 1 Title</label>
              <input type="text" id="project1Title" name="project1Title" required>
            </div>

            <div class="field">
              <label for="project1Url">Project 1 URL</label>
              <input type="url" id="project1Url" name="project1Url" placeholder="https://example.com" required>
            </div>

            <div class="field auth-span-2">
              <label for="project1Desc">Project 1 Description</label>
              <textarea id="project1Desc" name="project1Desc" required></textarea>
            </div>

            <div class="field auth-span-2">
              <label for="project1Image">Project 1 Image</label>
              <input type="file" id="project1Image" name="project1Image" accept="image/*" required>
            </div>
          </div>
        </div>

        <!-- Project 2 -->
        <div class="project-block">
          <div class="project-head"><span class="project-badge">Project 2</span></div>
          <div class="auth-grid">
            <div class="field">
              <label for="project2Title">Project 2 Title</label>
              <input type="text" id="project2Title" name="project2Title" required>
            </div>

            <div class="field">
              <label for="project2Url">Project 2 URL</label>
              <input type="url" id="project2Url" name="project2Url" placeholder="https://example.com" required>
            </div>

            <div class="field auth-span-2">
              <label for="project2Desc">Project 2 Description</label>
              <textarea id="project2Desc" name="project2Desc" required></textarea>
            </div>

            <div class="field auth-span-2">
              <label for="project2Image">Project 2 Image</label>
              <input type="file" id="project2Image" name="project2Image" accept="image/*" required>
            </div>
          </div>
        </div>

        <!-- Project 3 -->
        <div class="project-block">
          <div class="project-head"><span class="project-badge">Project 3</span></div>
          <div class="auth-grid">
            <div class="field">
              <label for="project3Title">Project 3 Title</label>
              <input type="text" id="project3Title" name="project3Title" required>
            </div>

            <div class="field">
              <label for="project3Url">Project 3 URL</label>
              <input type="url" id="project3Url" name="project3Url" placeholder="https://example.com" required>
            </div>

            <div class="field auth-span-2">
              <label for="project3Desc">Project 3 Description</label>
              <textarea id="project3Desc" name="project3Desc" required></textarea>
            </div>

            <div class="field auth-span-2">
              <label for="project3Image">Project 3 Image</label>
              <input type="file" id="project3Image" name="project3Image" accept="image/*" required>
            </div>
          </div>
        </div>
      </div>

      <!-- Account -->
      <div class="block">
        <h4 class="block-title">Account</h4>
        <div class="auth-grid">
          <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
          </div>

          <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
          </div>

          <div class="field auth-span-2">
            <label for="confirmPassword">Confirm Password</label>
            <input type="password" id="confirmPassword" name="confirmPassword" required>
          </div>
        </div>
      </div>

      <button class="btn btn-primary btn-full" type="submit">Create Account</button>

      <p class="auth-switch">
        Already have an account? <a href="login.php">Login</a>
      </p>
    </form>
  </div>
</body>
</html>