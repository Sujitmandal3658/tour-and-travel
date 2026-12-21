
<?php
require_once __DIR__ . '/../Backend/database.php';
$user = getCurrentUser();
$siteSettings = ['site_name' => 'Nepal Tour and Travel', 'seo_title' => 'Nepal Tour and Travel - Discover the Magic of Nepal', 'homepage_hero' => 'Discover the Magic of Nepal', 'logo_url' => ''];
$websiteGallery = [];
$homepageSections = [
    'stories' => ['title' => 'Latest Stories', 'subtitle' => 'Discover inspiring travel stories and experiences from our community', 'is_enabled' => 1],
    'featured_places' => ['title' => 'Places to Go', 'subtitle' => 'Explore stunning destinations', 'is_enabled' => 1],
    'activities' => ['title' => 'Things to Do', 'subtitle' => 'Endless activities for every traveler', 'is_enabled' => 1],
];
$featuredPlaces = [];
$activities = [];
try {
    $siteSettings = array_merge($siteSettings, $pdo->query('SELECT setting_key, setting_value FROM website_settings')->fetchAll(PDO::FETCH_KEY_PAIR));
    $websiteGallery = $pdo->query('SELECT title, image_url, category FROM gallery WHERE is_featured = 1 ORDER BY created_at DESC LIMIT 8')->fetchAll();
    
    // Ensure homepage sections exist
    $pdo->exec("INSERT IGNORE INTO homepage_sections (section_key, title, subtitle, is_enabled, sort_order) VALUES
        ('hero', 'Discover the Magic of Nepal', 'Explore breathtaking mountains...', 1, 1),
        ('stories', 'Latest Stories', 'Discover inspiring travel stories and experiences from our community', 1, 2),
        ('featured_places', 'Places to Go', 'Explore stunning destinations', 1, 3),
        ('activities', 'Things to Do', 'Endless activities for every traveler', 1, 4),
        ('testimonials', 'What Our Clients Say', 'Real stories from real travelers', 1, 5),
        ('gallery', 'Website Gallery', 'Moments curated by us', 1, 6)");
    
    $homepageSectionsRows = $pdo->query('SELECT section_key, title, subtitle, is_enabled, sort_order FROM homepage_sections ORDER BY sort_order, section_key')->fetchAll();
    foreach ($homepageSectionsRows as $row) {
        $homepageSections[$row['section_key']] = $row;
    }
    $placeColumns = $pdo->query("SHOW COLUMNS FROM places")->fetchAll(PDO::FETCH_COLUMN);
    $placeCategoryColumn = in_array('place_category', $placeColumns, true)
        ? 'place_category'
        : (in_array('category', $placeColumns, true) ? 'category' : null);
    $placeCategoryExpression = $placeCategoryColumn ? "`$placeCategoryColumn`" : "'provinces'";
    $featuredPlaces = $pdo->query("SELECT id, name, province, district, main_image, $placeCategoryExpression AS category FROM places WHERE status = 'active' AND is_featured = 1 ORDER BY created_at DESC LIMIT 7")->fetchAll();
    if (!$featuredPlaces) {
        $featuredPlaces = $pdo->query("SELECT id, name, province, district, main_image, $placeCategoryExpression AS category FROM places WHERE status = 'active' ORDER BY created_at DESC LIMIT 7")->fetchAll();
    }
} catch (Throwable $e) {
    // The existing website stays available until the dashboard schema is imported.
    error_log('Database error: ' . $e->getMessage());
}
try {
    $activities = $pdo->query("SELECT name, category, page_url, description, image_url FROM activities WHERE status = 'active' ORDER BY sort_order, id")->fetchAll();
} catch (Throwable $e) {
    error_log('Unable to load activities: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($siteSettings['seo_title']) ?></title>
    <meta name="description" content="<?= htmlspecialchars($siteSettings['seo_description'] ?? 'Nepal travel packages, places, and experiences.') ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300;400;500;600;700&family=Noto+Sans+Devanagari:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=4">
    <link rel="stylesheet" href="booking-form.css">
    <link rel="stylesheet" href="profile.css">
</head>
<body data-logged-in="<?= $user ? '1' : '0' ?>" data-user-name="<?= htmlspecialchars($user['name'] ?? '') ?>" data-user-email="<?= htmlspecialchars($user['email'] ?? '') ?>">
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <img src="<?= htmlspecialchars($siteSettings['logo_url'] ?: '../img/logo.png?v=2') ?>" alt="Logo" class="logo-icon">
               
            </a>
            <ul class="nav-menu" id="primary-navigation">
                <li><a href="#places" class="nav-link">Places</a></li>
                <li><a href="#things" class="nav-link">Activities</a></li>
                <li><a href="<?= $user ? 'packages.php' : 'login.php?redirect=packages.php' ?>" class="nav-link">Packages</a></li>
               

                <li><a href="about.php" class="nav-link">About</a></li>
                <?php if ($user && isAdmin()): ?>
                    
                <?php endif; ?>
                
                <?php if ($user): ?>
                    <?php 
                    $avatarUrl = '../img/default-avatar.png';
                    if (!empty($user['profile_pic'])) {
                        $avatarUrl = $user['profile_pic'];
                    }
                    ?>
                    <li>
                        <a href="profile.php" class="profile-direct-btn">
                            <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar" class="profile-avatar" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['name']) ?>&background=2a5298&color=fff'">
                            <span><?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="logout.php" class="logout-direct-btn">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-link">Login</a></li>
                    <li><a href="signup.php" class="nav-link">Signup</a></li>
                <?php endif; ?>
                
            </ul>
            <button class="hamburger" type="button" aria-label="Open navigation menu" aria-controls="primary-navigation" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>

    <section class="hero">
        <div class="nepali-text-container">
            <div class="nepali-text">NEPAL</div>
        </div>
        <div class="hero-content">
            <div class="hero-badge">
                <h2><b>⭐⭐⭐⭐⭐ Trusted by 5,000+ Travelers</b></h2>
            </div>
            <h1><?= htmlspecialchars($siteSettings['homepage_hero']) ?></h1>
            <p>
                Explore breathtaking mountains, ancient temples,
                vibrant festivals and unforgettable adventures
                across the Himalayas.
            </p>
            <div class="hero-buttons">
                <a href="#places" class="cta-button">Explore Destinations</a>
            </div>
            <div class="hero-features">
                <span>✔ Local Guides</span>
                <span>✔ Best Price</span>
                <span>✔ Safe Travel</span>
            </div>
        </div>
    </section>
    <?php if (!empty($homepageSections['stories']['is_enabled'])): ?>
    <!-- Latest Stories Section -->
    <section class="latest-stories" id="stories">
        <div class="container">
                        <h2 class="section-title"><?= htmlspecialchars($homepageSections['stories']['title'] ?? 'Latest Stories') ?></h2>
                    <b>  <p class="section-subtitle"><?= htmlspecialchars($homepageSections['stories']['subtitle'] ?? 'Discover inspiring travel stories and experiences from our community') ?></p></b>
            <div class="stories-grid">
                <article class="story-card">
                    <a class="story-image-link" href="media_detail.php?title=Trekking%20in%20the%20Himalayas&amp;desc=Discover%20the%20best%20trekking%20routes%20and%20prepare%20for%20your%20mountain%20adventure%20with%20expert%20tips.&amp;img=../img/3.jpeg&amp;alt=Trekking%20in%20the%20Himalayas&amp;topic=peaks" aria-label="View Trekking in the Himalayas details"><div class="story-image-wrapper">
                        <img src="../img/3.jpeg" alt="Story 1">
                        <span class="story-badge">Featured</span>
                    </div></a>
                    <div class="story-content">
                        <span class="story-date">May 15, 2026</span>
                        <h3>Trekking in the Himalayas</h3>
                        <p>Discover the best trekking routes and prepare for your mountain adventure with expert tips.</p>
                        <a href="#" class="read-more">Read More →</a>
                    </div>
                </article>
                <article class="story-card">
                    <a class="story-image-link" href="media_detail.php?title=Cultural%20Heritage%20Sites&amp;desc=Explore%20the%20ancient%20temples%20and%20cultural%20landmarks%20that%20define%20Nepal%27s%20rich%20history.&amp;img=../img/4.jpeg&amp;alt=Cultural%20Heritage%20Sites&amp;topic=heritage" aria-label="View Cultural Heritage Sites details"><div class="story-image-wrapper">
                        <img src="../img/4.jpeg" alt="Story 2">
                        <span class="story-badge">Popular</span>
                    </div></a>
                    <div class="story-content">
                        <span class="story-date">May 12, 2026</span>
                        <h3>Cultural Heritage Sites</h3>
                        <p>Explore the ancient temples and cultural landmarks that define Nepal's rich history.</p>
                        <a href="#" class="read-more">Read More →</a>
                    </div>
                </article>
                <article class="story-card">
                    <a class="story-image-link" href="media_detail.php?title=Adventure%20Activities&amp;desc=From%20paragliding%20to%20white-water%20rafting%2C%20find%20your%20next%20adrenaline-pumping%20experience.&amp;img=../img/5.jpeg&amp;alt=Adventure%20Activities&amp;topic=activity" aria-label="View Adventure Activities details"><div class="story-image-wrapper">
                        <img src="../img/5.jpeg" alt="Story 3">
                        <span class="story-badge">Trending</span>
                    </div></a>
                    <div class="story-content">
                        <span class="story-date">May 10, 2026</span>
                        <h3>Adventure Activities</h3>
                     <p>From paragliding to white-water rafting, find your next adrenaline-pumping experience.</p>
                        <a href="#" class="read-more">Read More →</a>
                    </div>
                </article>
           
    </section>
    <?php endif; ?>

    <?php if (!empty($homepageSections['featured_places']['is_enabled'])): ?>
    <?php
    $destinationsDataFile = __DIR__ . '/destinations.json';
    $destData = file_exists($destinationsDataFile) ? json_decode(file_get_contents($destinationsDataFile), true) : null;
    $initialProvinces = $destData['provinces'] ?? [];
    ?>
    <!-- Places to Go Section -->
    <section class="places" id="places">
        <div class="container">
            <h2 class="section-title"><?= htmlspecialchars($homepageSections['featured_places']['title'] ?? 'Places to Go') ?></h2>
            <p class="section-subtitle"><b><?= htmlspecialchars($homepageSections['featured_places']['subtitle'] ?? 'Explore stunning destinations') ?></b></p>
            
            <div class="places-categories" aria-label="Destination category filters">
                <button type="button" class="category-btn active" data-category="provinces"><i class="fa-solid fa-map"></i> Provinces</button>
                <button type="button" class="category-btn" data-category="heritage"><i class="fa-solid fa-landmark-dome"></i> World Heritage (UNESCO)</button>
                <button type="button" class="category-btn" data-category="protected"><i class="fa-solid fa-tree"></i> Protected Area</button>
                <button type="button" class="category-btn" data-category="cities"><i class="fa-solid fa-city"></i> Cities and Towns</button>
                <button type="button" class="category-btn" data-category="peaks"><i class="fa-solid fa-mountain"></i> Eight Thousanders</button>
                <button type="button" class="category-btn" data-category="pilgrimage"><i class="fa-solid fa-om"></i> Pilgrimage Sites</button>
                <button type="button" class="category-btn" data-category="hills"><i class="fa-solid fa-mountain-sun"></i> Mid Hills</button>
            </div>

            <!-- Search, Destination Filter & Sort Toolbar -->
            <div class="places-controls">
                <div class="places-search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="placesSearchInput" class="places-search-input" placeholder="Search destinations by name, region, tags..." autocomplete="off" aria-label="Search destinations">
                </div>

                <div class="places-filter-group">
                    <select id="placesFilterSelect" class="places-select" aria-label="Filter by Province or Destination Type">
                        <option value="all">All <?= count($initialProvinces) ?> Provinces</option>
                        <optgroup label="Provinces">
                            <?php foreach ($initialProvinces as $provinceId => $province): ?>
                                <option value="province:<?= htmlspecialchars((string) $provinceId) ?>"><?= htmlspecialchars($province['name'] ?? (string) $provinceId) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Destination Types">
                        <option value="heritage">World Heritage (UNESCO)</option>
                        <option value="protected">Protected Area</option>
                        <option value="cities">Cities and Towns</option>
                        <option value="peaks">Eight Thousanders</option>
                        <option value="pilgrimage">Pilgrimage Sites</option>
                        <option value="hills">Mid Hills</option>
                        </optgroup>
                    </select>

                    <select id="placesSortSelect" class="places-select" aria-label="Sort Destinations">
                        <option value="featured">Featured / Popular</option>
                        <option value="name-asc">Name (A – Z)</option>
                        <option value="name-desc">Name (Z – A)</option>
                        <option value="rating">Highest Rated</option>
                    </select>

                    <div class="places-count-badge" id="placesCountBadge">
                        <span><?= count($initialProvinces) ?> Provinces</span>
                    </div>
                </div>
            </div>
            
            <!-- Places Grid -->
            <div class="places-grid" id="places-grid">
                <?php if (!empty($initialProvinces)): ?>
                    <?php foreach ($initialProvinces as $pId => $prov): ?>
                        <a href="places.php?province=<?= rawurlencode((string) $pId) ?>" class="province-overview-card" data-category="provinces" data-province="<?= htmlspecialchars($pId) ?>">
                            <img src="<?= htmlspecialchars($prov['featuredImage']) ?>" alt="<?= htmlspecialchars($prov['name']) ?>" loading="lazy">
                            <div class="province-card-overlay">
                                <span class="province-dest-badge"><?= htmlspecialchars($prov['destinationsCount'] ?? 'Explore') ?> Destinations</span>
                                <h3><?= htmlspecialchars($prov['name']) ?></h3>
                                <p><?= htmlspecialchars($prov['shortDescription']) ?></p>
                                <span class="province-card-link">Explore <?= htmlspecialchars(explode(' ', $prov['name'])[0]) ?> →</span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
  
    <?php if (!empty($homepageSections['activities']['is_enabled'])): ?>
    <!-- Things to Do Section -->
    <section class="things-to-do" id="things">
        <div class="container">
            <h2 class="section-title"><?= htmlspecialchars($homepageSections['activities']['title'] ?? 'Things to Do') ?></h2>
            <p class="section-subtitle"><b><?= htmlspecialchars($homepageSections['activities']['subtitle'] ?? 'Endless activities and experiences for every type of traveler') ?></b></p>
            <div class="activities-grid">
                <?php foreach ($activities as $activity): ?>
                    <a href="<?= htmlspecialchars($activity['page_url']) ?>" class="activity-link">
                        <article class="activity-card">
                            <div class="activity-image"><img src="<?= htmlspecialchars($activity['image_url'] ?: '../img/3.jpeg') ?>" alt="<?= htmlspecialchars($activity['name']) ?>" loading="lazy"></div>
                            <div class="activity-body">
                                <span class="activity-tag"><?= htmlspecialchars($activity['category']) ?></span>
                                <h3><?= htmlspecialchars($activity['name']) ?></h3>
                                <p><?= htmlspecialchars($activity['description'] ?? '') ?></p>
                            </div>
                        </article>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    

    <?php require_once __DIR__ . '/footer.php'; ?>

    <script src="script.js?v=<?php echo time(); ?>"></script>
    <script src="booking-form.js"></script>
</body>
</html>
