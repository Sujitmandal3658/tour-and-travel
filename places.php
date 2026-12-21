<?php
require_once __DIR__ . '/../Backend/database.php';
$user = getCurrentUser();

// 1. Calculate Base URL dynamically for resources like CSS and images
$base_url = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if (substr($base_url, -1) !== '/') {
    $base_url .= '/';
}

// 2. Load destinations data
$destinations_file = __DIR__ . '/destinations.json';
if (!file_exists($destinations_file)) {
    die("Destinations data file not found.");
}
$data_json = file_get_contents($destinations_file);
$provinces_data = json_decode($data_json, true);

// 3. Resolve province parameter
$province_id = isset($_GET['province']) ? strtolower(trim($_GET['province'])) : '';
if (empty($province_id) || !isset($provinces_data['provinces'][$province_id])) {
    // Default to koshi or redirect
    $province_keys = array_keys($provinces_data['provinces'] ?? []);
    if (!empty($province_keys)) {
        $province_id = $province_keys[0];
    } else {
        header("Location: index.php#places");
        exit;
    }
}

$province = $provinces_data['provinces'][$province_id];

// Filter destinations that belong to this province
$destinations = array_values(array_filter($provinces_data['destinations'] ?? [], function($dest) use ($province_id) {
    return strtolower($dest['province_id'] ?? '') === $province_id;
}));

// 4. Resolve destination details parameter (by slug)
$destination_slug = isset($_GET['destination']) ? strtolower(trim($_GET['destination'])) : '';
$destination = null;

if (!empty($destination_slug)) {
    foreach ($provinces_data['destinations'] as $dest) {
        if (strtolower($dest['slug']) === $destination_slug) {
            $destination = $dest;
            break;
        }
    }

    try {
        $placeRows = $pdo->query("SELECT * FROM places WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($placeRows as $placeRow) {
            $placeSlug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', (string) $placeRow['name']) ?? '', '-'));
            if ($placeSlug !== $destination_slug) {
                continue;
            }

            $description = (string) ($placeRow['description'] ?? '');
            $image = (string) ($placeRow['main_image'] ?? '');
            $placeProvince = (string) $placeRow['province'];
            $placeProvinceId = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', preg_replace('/\s+province$/i', '', $placeProvince) ?? '') ?? '', '-'));
            $destination = array_merge($destination ?? [], [
                'id' => (string) $placeRow['id'],
                'name' => (string) $placeRow['name'],
                'slug' => $placeSlug,
                'category' => (string) ($placeRow['place_category'] ?? $placeRow['category'] ?? ($destination['category'] ?? 'featured')),
                'province' => $placeProvince,
                'province_id' => $placeProvinceId ?: $province_id,
                'district' => (string) $placeRow['district'],
                'description' => $description,
                'shortDescription' => $description ?: (string) ($destination['shortDescription'] ?? ''),
                'history' => (string) ($placeRow['history'] ?? ''),
                'heroImage' => $image ?: (string) ($destination['heroImage'] ?? 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?auto=format&fit=crop&w=1200&q=80'),
                'galleryImages' => $image ? [$image] : ($destination['galleryImages'] ?? []),
                'bestSeason' => (string) ($placeRow['best_time_to_visit'] ?? ''),
                'travelInfo' => array_merge($destination['travelInfo'] ?? [], [
                    'bestTime' => (string) ($placeRow['best_time_to_visit'] ?? ''),
                    'entryFee' => (string) ($placeRow['entry_fee'] ?? ''),
                ]),
                'coordinates' => (string) ($placeRow['google_map'] ?? ($destination['coordinates'] ?? '')),
                'is_featured' => (bool) $placeRow['is_featured'],
            ]);
            break;
        }
    } catch (Throwable $e) {
        error_log('Unable to load managed place details: ' . $e->getMessage());
    }

    // If destination slug was provided but not found, redirect to the province page.
    if (!$destination) {
        header('Location: places.php?' . http_build_query(['province' => $province_id]));
        exit;
    }
}

// 5. Define SEO-friendly Title and Meta Description
if ($destination) {
    $page_title = htmlspecialchars($destination['name']) . " | " . htmlspecialchars($province['name']) . ", Nepal | Places to Go";
    $page_desc = htmlspecialchars(substr($destination['shortDescription'] ?? $destination['description'] ?? '', 0, 160));
} else {
    $page_title = htmlspecialchars($province['name']) . " Tourist Destinations | Nepal Tourism Discovery";
    $page_desc = htmlspecialchars($province['shortDescription'] ?? 'Explore stunning destinations in ' . $province['name'] . ', Nepal.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo $page_desc; ?>">
    
    <!-- Dynamic Base URL to ensure resources resolve perfectly on rewritten paths -->
    <base href="<?php echo htmlspecialchars($base_url); ?>">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300;400;500;600;700&family=Noto+Sans+Devanagari:wght@400;700;900&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="style.css?v=5">
    <link rel="stylesheet" href="places.css?v=5">
    <link rel="stylesheet" href="profile.css">
</head>
<body data-logged-in="<?= $user ? '1' : '0' ?>" data-user-name="<?= htmlspecialchars($user['name'] ?? '') ?>" data-user-email="<?= htmlspecialchars($user['email'] ?? '') ?>">
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <img src="../img/logo.png?v=2" alt="Logo" class="logo-icon">
              
                
            </a>
            <ul class="nav-menu">
                <li><a href="index.php#places" class="nav-link">Places</a></li>
                <li><a href="index.php#things" class="nav-link">Activities</a></li>
                <li><a href="index.php#festivals" class="nav-link">Festivals</a></li>
                <li><a href="about.php" class="nav-link">About</a></li>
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
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <?php if ($destination): ?>
        <!-- ==================== DESTINATION DETAILS VIEW ==================== -->
        <!-- Breadcrumb Navigation Bar -->
        <div class="breadcrumb-bar">
            <div class="container">
                <nav aria-label="breadcrumb" class="breadcrumb-nav">
                    <a href="index.php"><i class="fa-solid fa-house"></i> Home</a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <a href="index.php#places">Places to Go</a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <a href="places.php?province=<?php echo rawurlencode($province_id); ?>"><?php echo htmlspecialchars($province['name']); ?></a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <span class="breadcrumb-current"><?php echo htmlspecialchars($destination['name']); ?></span>
                </nav>
            </div>
        </div>

        <div class="details-container">
            <div class="container">
                <!-- Top Navigation & Utility Controls -->
                <div class="details-top-bar">
                    <a href="places.php?province=<?php echo rawurlencode($province_id); ?>" class="back-link">
                        <i class="fa-solid fa-arrow-left"></i> Back to <?php echo htmlspecialchars($province['name']); ?>
                    </a>
                    
                    <div class="details-top-actions">
                        <button type="button" class="top-action-btn" id="shareDestBtn" title="Share this destination">
                            <i class="fa-solid fa-share-nodes"></i> <span>Share</span>
                        </button>
                        <button type="button" class="top-action-btn wishlist-toggle-btn" id="wishlistDestBtn" data-slug="<?php echo htmlspecialchars($destination['slug']); ?>" title="Save to wishlist">
                            <i class="fa-regular fa-heart"></i> <span>Save</span>
                        </button>
                    </div>
                </div>

                <!-- 1. Hero Banner Section -->
                <div class="details-hero-banner">
                    <img src="<?php echo htmlspecialchars($destination['heroImage']); ?>" alt="<?php echo htmlspecialchars($destination['name']); ?>" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=1200'">
                    <div class="details-hero-overlay">
                        <div class="details-hero-meta">
                            <?php 
                                $cats = explode(',', $destination['category'] ?? '');
                                $primaryCat = !empty($cats[0]) ? strtoupper(trim($cats[0])) : 'NEPAL';
                            ?>
                            <span class="hero-cat-pill"><?php echo htmlspecialchars($primaryCat); ?></span>
                            <?php if (!empty($destination['difficulty'])): ?>
                                <span class="hero-difficulty-pill"><?php echo htmlspecialchars($destination['difficulty']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($destination['elevation'])): ?>
                                <span class="hero-elevation-pill"><i class="fa-solid fa-mountain"></i> <?php echo htmlspecialchars($destination['elevation']); ?></span>
                            <?php endif; ?>
                        </div>
                        <h1 class="details-hero-title"><?php echo htmlspecialchars($destination['name']); ?></h1>
                        <div class="details-hero-info">
                            <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($destination['district']); ?>, <?php echo htmlspecialchars($destination['province']); ?></span>
                            <span><i class="fa-solid fa-star star-filled"></i> <?php echo number_format((float)($destination['rating'] ?? 4.9), 1); ?> (Verified NTB Listing)</span>
                            <?php if (!empty($destination['duration'])): ?>
                                <span><i class="fa-solid fa-clock"></i> <?php echo htmlspecialchars($destination['duration']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- 2. Two-Column Split Layout -->
                <div class="details-grid">
                    <!-- Main Content (Left Column) -->
                    <div class="details-main-column">
                        <!-- Overview Description -->
                        <div class="details-card">
                            <h2 class="details-section-heading"><i class="fa-solid fa-circle-info"></i> About the Destination</h2>
                            <p class="details-lead-paragraph"><?php echo nl2br(htmlspecialchars($destination['description'] ?? '')); ?></p>
                            
                            <?php if (!empty($destination['history'])): ?>
                                <div class="details-subblock">
                                    <h3><i class="fa-solid fa-landmark"></i> Historical Background</h3>
                                    <p><?php echo nl2br(htmlspecialchars($destination['history'])); ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($destination['culturalSignificance'])): ?>
                                <div class="details-subblock">
                                    <h3><i class="fa-solid fa-om"></i> Cultural & Spiritual Significance</h3>
                                    <p><?php echo nl2br(htmlspecialchars($destination['culturalSignificance'])); ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($destination['naturalSignificance'])): ?>
                                <div class="details-subblock">
                                    <h3><i class="fa-solid fa-leaf"></i> Natural & Ecological Significance</h3>
                                    <p><?php echo nl2br(htmlspecialchars($destination['naturalSignificance'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Highlights Category Matrix -->
                        <?php if (!empty($destination['highlights'])): ?>
                        <div class="details-card">
                            <h2 class="details-section-heading"><i class="fa-solid fa-star"></i> Key Highlights</h2>
                            <div class="highlights-grid-matrix">
                                <?php if (!empty($destination['highlights']['nature'])): ?>
                                <div class="highlight-matrix-item">
                                    <div class="matrix-icon"><i class="fa-solid fa-tree"></i></div>
                                    <div class="matrix-content">
                                        <h4>Nature & Scenery</h4>
                                        <p><?php echo htmlspecialchars($destination['highlights']['nature']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['highlights']['history'])): ?>
                                <div class="highlight-matrix-item">
                                    <div class="matrix-icon"><i class="fa-solid fa-monument"></i></div>
                                    <div class="matrix-content">
                                        <h4>History & Origin</h4>
                                        <p><?php echo htmlspecialchars($destination['highlights']['history']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['highlights']['culture'])): ?>
                                <div class="highlight-matrix-item">
                                    <div class="matrix-icon"><i class="fa-solid fa-hands-praying"></i></div>
                                    <div class="matrix-content">
                                        <h4>Culture & Traditions</h4>
                                        <p><?php echo htmlspecialchars($destination['highlights']['culture']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['highlights']['adventure'])): ?>
                                <div class="highlight-matrix-item">
                                    <div class="matrix-icon"><i class="fa-solid fa-person-hiking"></i></div>
                                    <div class="matrix-content">
                                        <h4>Adventure & Trails</h4>
                                        <p><?php echo htmlspecialchars($destination['highlights']['adventure']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['highlights']['wildlife'])): ?>
                                <div class="highlight-matrix-item">
                                    <div class="matrix-icon"><i class="fa-solid fa-paw"></i></div>
                                    <div class="matrix-content">
                                        <h4>Wildlife & Flora</h4>
                                        <p><?php echo htmlspecialchars($destination['highlights']['wildlife']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['highlights']['photography'])): ?>
                                <div class="highlight-matrix-item">
                                    <div class="matrix-icon"><i class="fa-solid fa-camera-retro"></i></div>
                                    <div class="matrix-content">
                                        <h4>Photography Spots</h4>
                                        <p><?php echo htmlspecialchars($destination['highlights']['photography']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Photo Gallery with Lightbox -->
                        <?php if (!empty($destination['galleryImages'])): ?>
                        <div class="details-card">
                            <h2 class="details-section-heading"><i class="fa-solid fa-images"></i> Photo Gallery</h2>
                            <div class="photo-gallery-grid" id="destGalleryGrid">
                                <?php foreach ($destination['galleryImages'] as $idx => $gallery_img): ?>
                                    <div class="gallery-item" data-src="<?php echo htmlspecialchars($gallery_img); ?>" data-index="<?php echo $idx; ?>">
                                        <img src="<?php echo htmlspecialchars($gallery_img); ?>" alt="<?php echo htmlspecialchars($destination['name']); ?> Photo <?php echo $idx+1; ?>" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800'">
                                        <div class="gallery-hover-overlay">
                                            <i class="fa-solid fa-magnifying-glass-plus"></i>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (!empty($destination['imageCredits'])): ?>
                                <div class="gallery-credits-note">
                                    <small><i class="fa-solid fa-camera"></i> Image Attribution / Credits: <?php echo htmlspecialchars($destination['imageCredits']); ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Travel Logistics & Practical Info Grid -->
                        <?php if (!empty($destination['travelInfo'])): ?>
                        <div class="details-card">
                            <h2 class="details-section-heading"><i class="fa-solid fa-route"></i> Travel Logistics & Practical Info</h2>
                            <div class="travel-info-matrix">
                                <div class="info-matrix-item">
                                    <i class="fa-regular fa-calendar-check matrix-main-icon"></i>
                                    <div>
                                        <h4>Best Time to Visit</h4>
                                        <p><?php echo htmlspecialchars($destination['travelInfo']['bestTime'] ?? $destination['bestSeason'] ?? 'Autumn & Spring'); ?></p>
                                    </div>
                                </div>

                                <div class="info-matrix-item">
                                    <i class="fa-solid fa-van-shuttle matrix-main-icon"></i>
                                    <div>
                                        <h4>How to Reach / Transport</h4>
                                        <p><?php echo htmlspecialchars($destination['travelInfo']['transportation'] ?? 'Highway bus, taxi, or regional flights.'); ?></p>
                                    </div>
                                </div>

                                <?php if (!empty($destination['travelInfo']['roadAccess'])): ?>
                                <div class="info-matrix-item">
                                    <i class="fa-solid fa-road matrix-main-icon"></i>
                                    <div>
                                        <h4>Road Access</h4>
                                        <p><?php echo htmlspecialchars($destination['travelInfo']['roadAccess']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['travelInfo']['flightAccess'])): ?>
                                <div class="info-matrix-item">
                                    <i class="fa-solid fa-plane-departure matrix-main-icon"></i>
                                    <div>
                                        <h4>Flight Access</h4>
                                        <p><?php echo htmlspecialchars($destination['travelInfo']['flightAccess']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['travelInfo']['budget'])): ?>
                                <div class="info-matrix-item">
                                    <i class="fa-solid fa-wallet matrix-main-icon"></i>
                                    <div>
                                        <h4>Estimated Budget</h4>
                                        <p><?php echo htmlspecialchars($destination['travelInfo']['budget']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['travelInfo']['entryFee'])): ?>
                                <div class="info-matrix-item">
                                    <i class="fa-solid fa-ticket matrix-main-icon"></i>
                                    <div>
                                        <h4>Official Entry Fee</h4>
                                        <p><?php echo htmlspecialchars($destination['travelInfo']['entryFee']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['travelInfo']['permitRequirements'])): ?>
                                <div class="info-matrix-item">
                                    <i class="fa-solid fa-id-card-clip matrix-main-icon"></i>
                                    <div>
                                        <h4>Permits Required</h4>
                                        <p><?php echo htmlspecialchars($destination['travelInfo']['permitRequirements']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['travelInfo']['openingHours'])): ?>
                                <div class="info-matrix-item">
                                    <i class="fa-solid fa-door-open matrix-main-icon"></i>
                                    <div>
                                        <h4>Opening Hours</h4>
                                        <p><?php echo htmlspecialchars($destination['travelInfo']['openingHours']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Safety & Visitor Etiquette -->
                        <div class="details-card">
                            <h2 class="details-section-heading"><i class="fa-solid fa-shield-halved"></i> Safety Guidance & Etiquette</h2>
                            <div class="safety-tips-grid">
                                <?php if (!empty($destination['travelInfo']['safetyTips'])): ?>
                                <div class="tip-box tip-safety">
                                    <h4><i class="fa-solid fa-triangle-exclamation"></i> Safety Advisory</h4>
                                    <p><?php echo htmlspecialchars($destination['travelInfo']['safetyTips']); ?></p>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($destination['travelInfo']['travelTips'])): ?>
                                <div class="tip-box tip-advice">
                                    <h4><i class="fa-solid fa-lightbulb"></i> Travel & Etiquette Tip</h4>
                                    <p><?php echo htmlspecialchars($destination['travelInfo']['travelTips']); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Interactive Google Map -->
                        <?php if (!empty($destination['coordinates'])): ?>
                        <div class="details-card">
                            <h2 class="details-section-heading"><i class="fa-solid fa-map-location-dot"></i> Interactive Location Map</h2>
                            <div class="map-container">
                                <iframe src="<?php echo htmlspecialchars($destination['coordinates']); ?>" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map of <?php echo htmlspecialchars($destination['name']); ?>"></iframe>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Verified References & Sources Block -->
                        <div class="details-card sources-card">
                            <h2 class="details-section-heading"><i class="fa-solid fa-certificate"></i> Verified Data Sources & References</h2>
                            <p class="sources-intro">This destination profile was curated using factual research and authoritative institutional data from:</p>
                            <div class="sources-badges-list">
                                <?php 
                                    $sources = $destination['sources'] ?? ['Nepal Tourism Board (NTB)', 'Government of Nepal', 'UNESCO World Heritage Centre'];
                                    foreach ($sources as $source_item):
                                ?>
                                    <span class="source-badge"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($source_item); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar (Right Column) -->
                    <div class="details-sidebar-column">
                        <div class="sidebar-wrapper">
                            <!-- Quick Facts Card -->
                            <div class="sidebar-card">
                                <h3><i class="fa-solid fa-list-check"></i> Quick Facts</h3>
                                <div class="fact-item">
                                    <span class="fact-label">District</span>
                                    <span class="fact-value"><?php echo htmlspecialchars($destination['district'] ?? 'Nepal'); ?></span>
                                </div>
                                <div class="fact-item">
                                    <span class="fact-label">Province</span>
                                    <span class="fact-value"><?php echo htmlspecialchars($destination['province'] ?? $province['name']); ?></span>
                                </div>
                                <?php if (!empty($destination['elevation'])): ?>
                                <div class="fact-item">
                                    <span class="fact-label">Elevation</span>
                                    <span class="fact-value"><?php echo htmlspecialchars($destination['elevation']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="fact-item">
                                    <span class="fact-label">Primary Category</span>
                                    <span class="fact-value"><?php echo htmlspecialchars($primaryCat); ?></span>
                                </div>
                                <div class="fact-item">
                                    <span class="fact-label">Difficulty</span>
                                    <span class="fact-value"><?php echo htmlspecialchars($destination['difficulty'] ?? 'Easy'); ?></span>
                                </div>
                                <div class="fact-item">
                                    <span class="fact-label">Ideal Duration</span>
                                    <span class="fact-value"><?php echo htmlspecialchars($destination['duration'] ?? '1-2 Days'); ?></span>
                                </div>
                                <div class="fact-item">
                                    <span class="fact-label">Best Season</span>
                                    <span class="fact-value" style="font-size: 0.82rem; max-width: 140px; text-align: right; line-height: 1.3;">
                                        <?php echo htmlspecialchars($destination['bestSeason'] ?? 'Autumn / Spring'); ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Take Action Card -->
                            <div class="sidebar-card action-cta-card">
                                <i class="fa-solid fa-compass-drafting cta-icon"></i>
                                <h3>Plan Your Experience</h3>
                                <p>Ready to discover <?php echo htmlspecialchars($destination['name']); ?>? Customize a personalized itinerary with trusted local guides.</p>
                                
                                <div class="cta-actions-grid">
                                    <a href="travel_plan.php?destination=<?php echo urlencode($destination['name']); ?>&action=plan" class="cta-btn-action btn-plan">
                                        <i class="fa-solid fa-map-location-dot"></i> Plan Custom Trip
                                    </a>
                                    <a href="travel_plan.php?destination=<?php echo urlencode($destination['name']); ?>&action=book" class="cta-btn-action btn-book">
                                        <i class="fa-solid fa-suitcase-rolling"></i> Book Guided Tour
                                    </a>
                                </div>
                            </div>

                            <!-- Related / Nearby Destinations -->
                            <div class="sidebar-card">
                                <h3><i class="fa-solid fa-signs-post"></i> Nearby & Related Places</h3>
                                <div class="related-list">
                                    <?php 
                                    $nearbySlugs = $destination['nearbyAttractions'] ?? [];
                                    $relatedItems = [];

                                    // Match nearby slugs
                                    foreach ($provinces_data['destinations'] as $rel) {
                                        if (in_array($rel['slug'], $nearbySlugs) && $rel['slug'] !== $destination['slug']) {
                                            $relatedItems[] = $rel;
                                        }
                                    }

                                    // Fallback: Fill with other destinations from same province
                                    if (count($relatedItems) < 3) {
                                        foreach ($provinces_data['destinations'] as $rel) {
                                            if ($rel['slug'] !== $destination['slug'] && !in_array($rel, $relatedItems)) {
                                                if (strtolower($rel['province_id']) === strtolower($destination['province_id'])) {
                                                    $relatedItems[] = $rel;
                                                    if (count($relatedItems) >= 4) break;
                                                }
                                            }
                                        }
                                    }

                                    foreach ($relatedItems as $rel):
                                    ?>
                                        <a href="places.php?province=<?php echo rawurlencode($rel['province_id']); ?>&amp;destination=<?php echo rawurlencode($rel['slug']); ?>" class="related-item">
                                            <div class="related-thumb">
                                                <img src="<?php echo htmlspecialchars($rel['heroImage']); ?>" alt="<?php echo htmlspecialchars($rel['name']); ?>" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=300'">
                                            </div>
                                            <div class="related-info">
                                                <span class="related-name"><?php echo htmlspecialchars($rel['name']); ?></span>
                                                <span class="related-location"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($rel['district'] ?? $rel['province']); ?></span>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lightbox Modal for Gallery Images -->
        <div id="galleryLightboxModal" class="gallery-lightbox-modal" hidden>
            <button type="button" class="lightbox-close-btn" id="lightboxCloseBtn" aria-label="Close Lightbox">&times;</button>
            <button type="button" class="lightbox-nav-btn prev" id="lightboxPrevBtn" aria-label="Previous image"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" class="lightbox-nav-btn next" id="lightboxNextBtn" aria-label="Next image"><i class="fa-solid fa-chevron-right"></i></button>
            <div class="lightbox-content">
                <img src="" alt="Enlarged gallery photo" id="lightboxImage">
                <p id="lightboxCaption" class="lightbox-caption"></p>
            </div>
        </div>

    <?php else: ?>
        <!-- ==================== PROVINCE LISTING VIEW ==================== -->
        <!-- Breadcrumb Navigation Bar -->
        <div class="breadcrumb-bar">
            <div class="container">
                <nav aria-label="breadcrumb" class="breadcrumb-nav">
                    <a href="index.php"><i class="fa-solid fa-house"></i> Home</a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <a href="index.php#places">Places to Go</a>
                    <span class="breadcrumb-sep">&gt;</span>
                    <span class="breadcrumb-current"><?php echo htmlspecialchars($province['name']); ?></span>
                </nav>
            </div>
        </div>

        <!-- Hero Header -->
        <section class="province-hero" style="background-image: linear-gradient(135deg, rgba(30, 58, 138, 0.93), rgba(15, 23, 42, 0.88)), url('<?php echo htmlspecialchars($province['featuredImage'] ?? 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=1200'); ?>');">
            <div class="province-hero-content">
                <h1><?php echo htmlspecialchars($province['name']); ?></h1>
                <p><?php echo htmlspecialchars($province['shortDescription'] ?? ''); ?></p>
                <div class="province-stats">
                    <span><i class="fa-solid fa-map-location-dot"></i> <?php echo count($destinations); ?> Destinations</span>
                    <span><i class="fa-solid fa-city"></i> Capital: <?php echo htmlspecialchars($province['capital'] ?? 'Regional Hub'); ?></span>
                </div>
            </div>
        </section>

        <!-- Destination Cards Listing -->
        <section class="destinations-section">
            <div class="container">
                <div class="province-filter-toolbar">
                    <a href="index.php#places" class="back-link">
                        <i class="fa-solid fa-arrow-left"></i> Back to All Places
                    </a>
                    <div class="province-nav-pills">
                        <?php foreach ($provinces_data['provinces'] as $pKey => $pObj): ?>
                            <a href="places.php?province=<?php echo rawurlencode($pKey); ?>" class="p-nav-pill <?php echo ($pKey === $province_id) ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars(explode(' ', $pObj['name'])[0]); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="destinations-grid">
                    <?php if (empty($destinations)): ?>
                        <div class="places-empty-state" style="grid-column: 1 / -1;">
                            <i class="fa-solid fa-compass"></i>
                            <h3>No destinations found for this province yet.</h3>
                            <p>Check back soon or explore our other 6 provinces across Nepal.</p>
                            <a href="index.php#places" class="places-reset-btn">Explore All Places</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($destinations as $dest): ?>
                            <a href="places.php?province=<?php echo rawurlencode($province_id); ?>&amp;destination=<?php echo rawurlencode($dest['slug']); ?>" class="place-card">
                                <div class="place-image">
                                    <img src="<?php echo htmlspecialchars($dest['heroImage']); ?>" alt="<?php echo htmlspecialchars($dest['name']); ?>" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800'">
                                    <span class="place-card-badge-left">
                                        <?php echo htmlspecialchars($dest['tags'][0] ?? ($dest['district'] ?? 'Nepal')); ?>
                                    </span>
                                    <span class="place-card-badge-right">
                                        <i class="fa-solid fa-star"></i> <?php echo number_format((float)($dest['rating'] ?? 4.8), 1); ?>
                                    </span>
                                </div>
                                <div class="place-card-body">
                                    <div class="place-location-row">
                                        <i class="fa-solid fa-location-dot"></i>
                                        <span><?php echo htmlspecialchars($dest['district']); ?>, <?php echo htmlspecialchars($dest['province']); ?></span>
                                    </div>
                                    <h3 class="place-card-title"><?php echo htmlspecialchars($dest['name']); ?></h3>
                                    <p class="place-card-desc"><?php echo htmlspecialchars($dest['shortDescription'] ?? substr($dest['description'] ?? '', 0, 110)); ?></p>
                                    <div class="place-card-footer">
                                        <span class="place-card-tag"><i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars(!empty($dest['elevation']) ? explode(' ', $dest['elevation'])[0] : ($dest['duration'] ?? 'Scenic')); ?></span>
                                        <span class="place-card-btn">Explore Details <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Master Footer -->
    <?php require_once __DIR__ . '/footer.php'; ?>

    <!-- Client-side Interactive Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Hamburger toggle
            const hamburger = document.querySelector('.hamburger');
            const navMenu = document.querySelector('.nav-menu');
            if (hamburger && navMenu) {
                hamburger.addEventListener('click', function() {
                    hamburger.classList.toggle('active');
                    navMenu.classList.toggle('active');
                });
            }

            // Scroll to top
            const scrollToTopBtn = document.getElementById('scrollToTop');
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    if (scrollToTopBtn) scrollToTopBtn.style.display = 'block';
                } else {
                    if (scrollToTopBtn) scrollToTopBtn.style.display = 'none';
                }
            });

            scrollToTopBtn?.addEventListener('click', function() {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            // Lightbox Gallery Functionality
            const galleryItems = document.querySelectorAll('.gallery-item');
            const lightbox = document.getElementById('galleryLightboxModal');
            const lightboxImg = document.getElementById('lightboxImage');
            const lightboxCaption = document.getElementById('lightboxCaption');
            const closeBtn = document.getElementById('lightboxCloseBtn');
            const prevBtn = document.getElementById('lightboxPrevBtn');
            const nextBtn = document.getElementById('lightboxNextBtn');

            let currentGalleryIdx = 0;
            const gallerySrcs = Array.from(galleryItems).map(item => item.getAttribute('data-src'));

            function openLightbox(idx) {
                if (!lightbox || !lightboxImg || gallerySrcs.length === 0) return;
                currentGalleryIdx = idx;
                lightboxImg.src = gallerySrcs[currentGalleryIdx];
                if (lightboxCaption) {
                    lightboxCaption.textContent = `Photo ${currentGalleryIdx + 1} of ${gallerySrcs.length}`;
                }
                lightbox.hidden = false;
                document.body.style.overflow = 'hidden';
            }

            function closeLightbox() {
                if (!lightbox) return;
                lightbox.hidden = true;
                document.body.style.overflow = '';
            }

            galleryItems.forEach((item, idx) => {
                item.addEventListener('click', () => openLightbox(idx));
            });

            closeBtn?.addEventListener('click', closeLightbox);
            prevBtn?.addEventListener('click', () => {
                currentGalleryIdx = (currentGalleryIdx - 1 + gallerySrcs.length) % gallerySrcs.length;
                openLightbox(currentGalleryIdx);
            });
            nextBtn?.addEventListener('click', () => {
                currentGalleryIdx = (currentGalleryIdx + 1) % gallerySrcs.length;
                openLightbox(currentGalleryIdx);
            });

            document.addEventListener('keydown', (e) => {
                if (lightbox && !lightbox.hidden) {
                    if (e.key === 'Escape') closeLightbox();
                    if (e.key === 'ArrowLeft') prevBtn?.click();
                    if (e.key === 'ArrowRight') nextBtn?.click();
                }
            });

            // Share Button
            const shareBtn = document.getElementById('shareDestBtn');
            if (shareBtn) {
                shareBtn.addEventListener('click', async () => {
                    if (navigator.share) {
                        try {
                            await navigator.share({
                                title: document.title,
                                text: 'Explore this breathtaking destination in Nepal:',
                                url: window.location.href
                            });
                        } catch (err) {}
                    } else {
                        // Fallback: Copy link
                        navigator.clipboard.writeText(window.location.href);
                        alert('Destination link copied to clipboard!');
                    }
                });
            }

            // Wishlist Toggle
            const wishlistBtn = document.getElementById('wishlistDestBtn');
            if (wishlistBtn) {
                const slug = wishlistBtn.getAttribute('data-slug');
                let saved = JSON.parse(localStorage.getItem('nepal_wishlist') || '[]');
                if (saved.includes(slug)) {
                    wishlistBtn.classList.add('active');
                    wishlistBtn.innerHTML = '<i class="fa-solid fa-heart" style="color:#ef4444;"></i> <span>Saved</span>';
                }

                wishlistBtn.addEventListener('click', () => {
                    saved = JSON.parse(localStorage.getItem('nepal_wishlist') || '[]');
                    if (saved.includes(slug)) {
                        saved = saved.filter(s => s !== slug);
                        wishlistBtn.classList.remove('active');
                        wishlistBtn.innerHTML = '<i class="fa-regular fa-heart"></i> <span>Save</span>';
                    } else {
                        saved.push(slug);
                        wishlistBtn.classList.add('active');
                        wishlistBtn.innerHTML = '<i class="fa-solid fa-heart" style="color:#ef4444;"></i> <span>Saved</span>';
                    }
                    localStorage.setItem('nepal_wishlist', JSON.stringify(saved));
                });
            }
        });
    </script>
</body>
</html>
