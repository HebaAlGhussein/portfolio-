<?php
require_once "includes/init.php";

// تحديد userId من الرابط أو من المستخدم المسجّل
if (isset($_GET['u']) && ctype_digit($_GET['u'])) {
    $userId = (int)$_GET['u'];
} elseif (isLoggedIn()) {
    $userId = currentUserId();
} else {
    $userId = null; // مستخدم افتراضي
}

// جلب البروفايل
$stmt = db()->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->execute([$userId]);
$profile = $stmt->fetch();

// جلب الاهتمامات
$stmt = db()->prepare("SELECT interest FROM interests WHERE user_id = ?");
$stmt->execute([$userId]);
$interests = $stmt->fetchAll(PDO::FETCH_COLUMN);

// جلب الأهداف
$stmt = db()->prepare("SELECT goal FROM goals WHERE user_id = ?");
$stmt->execute([$userId]);
$goals = $stmt->fetchAll(PDO::FETCH_COLUMN);

// جلب المشاريع
$stmt = db()->prepare("SELECT * FROM projects WHERE user_id = ? ORDER BY sort_order ASC");
$stmt->execute([$userId]);
$projects = $stmt->fetchAll();

// تجهيز قيم افتراضية للعرض
$fullName       = $profile['full_name']          ?? 'Your Name';
$jobTitle       = $profile['job_title']          ?? 'Your Job Title';
$specialization = $profile['specialization']     ?? 'Specialization';
$heroDesc       = $profile['hero_description']   ?? ($profile['about'] ?? 'This is default text. The user will fill it after creating an account.');
$aboutText      = $profile['about']              ?? 'Default about text.';
$education      = $profile['education']          ?? 'Default education.';
$location       = $profile['location']           ?? 'Default location.';
$profileImage   = $profile['profile_image_path'] ?? 'images/profile.jpg';

// رابط البورتفوليو
$portfolioUrl = 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'] . '?u=' . $userId;

// هل المستخدم الحالي هو صاحب هذا البورتفوليو؟
$isOwner = isLoggedIn() && (currentUserId() === $userId);

// لصاحب البورتفوليو في فورم الاتصال
$toUserId = $userId;

// فلاج لرسالة "تم إرسال الرسالة"
$sent = isset($_GET['sent']) && $_GET['sent'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($fullName) ?> - Portfolio</title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">

  <!-- CSS -->
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="css/index.css" />
</head>

<body>

<header class="site-header">
  <div class="container">
    <nav class="nav">

      <div class="nav-left">
        <a class="logo" href="#index">
          <span class="logo-text">Portly<span class="logo-dot">.</span></span>
        </a>
      </div>

      <div class="nav-center" id="navCenter">
        <ul class="menu" id="mainMenu">
          <li><a href="#index" class="active">Home</a></li>
          <li><a href="#about">About</a></li>
          <li><a href="#projects">Projects</a></li>
          <li><a href="#contact">Contact</a></li>
        </ul>
      </div>

      <div class="nav-right">
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Open Menu">☰</button>
        <button class="theme-btn" id="themeToggle" type="button">Dark</button>

        <?php if (isLoggedIn()): ?>
          <a class="auth-btn auth-login" href="dashboard.php">Dashboard</a>
          <a class="auth-btn auth-signup" href="logout.php">Logout</a>
        <?php else: ?>
          <a class="auth-btn auth-login" href="login.php">Login</a>
          <a class="auth-btn auth-signup" href="register.php">Sign up</a>
        <?php endif; ?>
      </div>

    </nav>
  </div>
</header>

<main>

  <!-- لو حابة زر تنزيل بسيط للزائر والمالك، في أعلى الهيرو -->
  <section id="index" class="section hero">
    <div class="container">
      <div class="hero-card">

        <div class="hero-content">
          <div class="badge"><span></span> Available</div>

          <p class="subtitle">
            Hello, <span id="heroName"><?= e($fullName) ?></span>
          </p>

          <h1 class="title">
            <span id="heroJob"><?= e($jobTitle) ?></span> <br>
            <span class="highlight" id="heroSpec"><?= e($specialization) ?></span>
          </h1>

          <div class="underline"></div>

          <p class="desc" id="heroDesc">
            <?= nl2br(e($heroDesc)) ?>
          </p>

          <div class="btns">
            <a class="btn btn-primary" href="#projects">View Projects</a>
            <a class="btn btn-outline" href="#contact">Let’s Talk <span class="arrow">→</span></a>
          </div>

          <div class="social">
            <span class="social-label">Find me on</span>
            <div class="social-icons">
              <a href="#"><img src="images/facebook.png" alt="Facebook"></a>
              <a href="#"><img src="images/snapchat.png" alt="Snapchat"></a>
              <a href="#"><img src="images/twittr.png" alt="Twitter"></a>
              <a href="#"><img src="images/whatsapp.png" alt="WhatsApp"></a>
            </div>
          </div>

          <!-- لو صاحب البورتفوليو، أظهر له أدواته الخاصة هنا -->
          <?php if ($isOwner): ?>
            <div class="field" style="margin-top:18px; max-width:420px;">
              <label>Your portfolio link</label>
              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <input type="text"
                       id="portfolioLink"
                       value="<?= e($portfolioUrl) ?>"
                       readonly
                       style="flex:1; min-width:220px;">
                <button type="button"
                        class="btn btn-outline"
                        onclick="copyPortfolioLink()">
                  Copy Link
                </button>
              </div>
            </div>
          <?php endif; ?>

        </div>

        <div class="hero-image">
          <img id="heroImage" src="<?= e($profileImage) ?>" alt="Profile Image">
        </div>

      </div>

      
    </div>
  </section>

  <!-- ABOUT -->
    <!-- ABOUT -->
  <section id="about" class="section about">
    <div class="container">

      <!-- عنوان القسم + وصف مختصر -->
      <div class="section-head">
        <h2 class="section-title">About <span>Me</span></h2>
        <div class="section-line"></div>
        <p class="section-subtitle" id="aboutIntro">
          <?= nl2br(e($heroDesc)) ?>
        </p>
      </div>

      <div class="about-grid about-grid--modern">
        <!-- الكرت الرئيسي (يسار) -->
        <div class="about-main about-main--card">
          <div class="about-main-left">
            <div class="about-photo about-photo--full">
              <img id="aboutImage" src="<?= e($profileImage) ?>" alt="Profile">
            </div>
          </div>

          <div class="about-main-content about-main-content--modern">
            <div class="mini-label">Who I Am</div>
            <h3 class="about-title"><?= e($jobTitle) ?></h3>

            <p class="about-text">
              <?= nl2br(e($aboutText)) ?>
            </p>

            <div class="chips chips--wrap">
              <!-- Focus / specialization -->
              <span><?= e($specialization) ?></span>
              <!-- Location -->
              <span><?= e($location) ?></span>
              <!-- مثال على شارة إضافية -->
              <span>Front-End Focused</span>
            </div>

            <!-- سطر بسيط للإحصائيات (اختياري) -->
            <div class="stats stats--compact">
              <div class="stat">
                <div class="num">2+</div>
                <div class="label">Years Learning</div>
              </div>
              <div class="stat">
                <div class="num"><?= count($projects) ?></div>
                <div class="label">Projects</div>
              </div>
            </div>
          </div>
        </div>

        <!-- الأعمدة الجانبية (يمين) -->
        <div class="about-side about-side--stack">

          <!-- My Journey -->
          <div class="info-card info-card--modern">
            <h4>My Journey</h4>
            <p>
              <?= nl2br(e($aboutText)) ?>
            </p>
          </div>

          <!-- Education -->
          <div class="info-card info-card--modern">
            <h4>Education</h4>
            <p><?= e($education) ?></p>
          </div>

          <!-- Interests -->
          <div class="info-card info-card--modern">
            <h4>Interests</h4>
            <?php if (!empty($interests)): ?>
              <ul>
                <?php foreach ($interests as $interest): ?>
                  <li><?= e($interest) ?></li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <ul>
                <li>Front-End Development</li>
                <li>UI / UX Design</li>
                <li>Responsive Web Design</li>
              </ul>
            <?php endif; ?>
          </div>

          <!-- Goals -->
          <div class="info-card info-card--modern">
            <h4>Goals</h4>
            <?php if (!empty($goals)): ?>
              <ul>
                <?php foreach ($goals as $goal): ?>
                  <li><?= e($goal) ?></li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <ul>
                <li>Build real-world web projects</li>
                <li>Improve UI/UX skills</li>
                <li>Become a professional Front-End Developer</li>
              </ul>
            <?php endif; ?>
          </div>

        </div>

      </div>
    </div>
  </section>
  <!-- PROJECTS -->
  
<section id="projects" class="section projects">
  <div class="container">
    <div class="section-head">
      <h2 class="section-title"><span>Projects</span></h2>
      <div class="section-line"></div>
      <p class="section-subtitle">My recent work.</p>
    </div>

    <div class="projects-grid" id="projectsGrid">
      <?php if (!empty($projects)): ?>
        <?php foreach ($projects as $project): ?>
          <article class="project-card">
            <a class="project-img"
               href="<?= e($project['url'] ?? '#') ?>"
               target="_blank"
               rel="noopener noreferrer">
              <img src="<?= e($project['image_path'] ?? 'images/resturant.png') ?>" alt="Project Preview">
            </a>
            <div class="project-body">
              <div class="project-top">
                <span class="icon">📁</span>
                <div>
                  <h3><?= e($project['title'] ?? 'Project') ?></h3>
                  <p class="meta">Project</p>
                </div>
              </div>
              <p class="p"><?= e($project['description'] ?? '') ?></p>
              <?php if (!empty($project['url'])): ?>
                <a class="project-link" href="<?= e($project['url']) ?>" target="_blank" rel="noopener noreferrer">
                  Open <span>↗</span>
                </a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      <?php else: ?>

        <!-- Project 1 (default) -->
        <article class="project-card">
          <a class="project-img" href="#" target="_blank" rel="noopener noreferrer">
            <img src="images/resturant.png" alt="Project Preview">
          </a>
          <div class="project-body">
            <div class="project-top">
              <span class="icon">📁</span>
              <div>
                <h3>Project 1</h3>
                <p class="meta">Default</p>
              </div>
            </div>
            <p class="p">Default description.</p>
            <a class="project-link" href="#" target="_blank" rel="noopener noreferrer">Open <span>↗</span></a>
          </div>
        </article>

        <!-- Project 2 (default) -->
        <article class="project-card">
          <a class="project-img" href="#" target="_blank" rel="noopener noreferrer">
            <img src="images/coffe.png" alt="Project Preview">
          </a>
          <div class="project-body">
            <div class="project-top">
              <span class="icon">📁</span>
              <div>
                <h3>Project 2</h3>
                <p class="meta">Default</p>
              </div>
            </div>
            <p class="p">Default description.</p>
            <a class="project-link" href="#" target="_blank" rel="noopener noreferrer">Open <span>↗</span></a>
          </div>
        </article>

        <!-- Project 3 (default) -->
        <article class="project-card">
          <a class="project-img" href="#" target="_blank" rel="noopener noreferrer">
            <img src="images/toDoList.PNG" alt="Project Preview">
          </a>
          <div class="project-body">
            <div class="project-top">
              <span class="icon">📁</span>
              <div>
                <h3>Project 3</h3>
                <p class="meta">Default</p>
              </div>
            </div>
            <p class="p">Default description.</p>
            <a class="project-link" href="#" target="_blank" rel="noopener noreferrer">Open <span>↗</span></a>
          </div>
        </article>

      <?php endif; ?>
    </div>
  </div>
</section>

  <!-- CONTACT -->
  <section id="contact" class="section contact">
    <div class="container">
      <div class="contact-card">

        <div class="contact-left">
          <div class="mini-label">Contact</div>
          <h2 class="section-title">Let’s <span>connect</span></h2>
          <p class="section-subtitle left">
            Send a message.
          </p>
        </div>

        <div class="contact-right">
          <h3 class="form-title">Send a message</h3>

          <?php if ($sent): ?>
            <p style="color: green; margin-bottom: 12px;">Message sent successfully.</p>
          <?php endif; ?>

          <form action="contact.php" method="POST">
            <input type="hidden" name="to_user_id" value="<?= (int)$toUserId ?>">

            <div class="field">
              <label for="c_name">Name</label>
              <input id="c_name" name="name" type="text" placeholder="Your name" required>
            </div>

            <div class="field">
              <label for="c_email">Email</label>
              <input id="c_email" name="email" type="email" placeholder="your-email@example.com" required>
            </div>

            <div class="field">
              <label for="c_message">Message</label>
              <textarea id="c_message" name="message" placeholder="Write your message..." required></textarea>
            </div>

            <input type="hidden" name="source" value="portfolio-index">
            <button class="btn btn-primary btn-full" type="submit">Send Message</button>
          </form>

        </div>

      </div>
    </div>
  </section>

</main>

<script src="js/main.js"></script>
<?php if ($isOwner): ?>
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
<?php endif; ?>
</body>
</html>