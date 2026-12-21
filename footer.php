<?php
// Ensure site settings are available
if (!isset($siteSettings)) {
    if (isset($pdo)) {
        try {
            $stmt = $pdo->query('SELECT setting_key, setting_value FROM website_settings');
            $siteSettings = $stmt ? $stmt->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        } catch (Throwable $e) {
            $siteSettings = [];
        }
    } else {
        $siteSettings = [];
    }
}

$siteName = !empty($siteSettings['site_name']) ? $siteSettings['site_name'] : 'Nepal Tour & Travel';
$contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'info@nepalitourtravel.com';
$contactPhone = !empty($siteSettings['contact_phone']) ? $siteSettings['contact_phone'] : '+977 9763658085';
$address = !empty($siteSettings['address']) ? $siteSettings['address'] : 'Butwal, Lumbini Province, Nepal';
$footerText = !empty($siteSettings['footer_text']) ? $siteSettings['footer_text'] : 'Your premier gateway to exploring Nepal. Handcrafted mountain expeditions, rich cultural immersions, wildlife adventures, and trusted local guidance across all 7 provinces.';
$fbUrl = !empty($siteSettings['facebook_url']) ? $siteSettings['facebook_url'] : 'https://facebook.com';
$twUrl = !empty($siteSettings['twitter_url']) ? $siteSettings['twitter_url'] : 'https://twitter.com';
$instaUrl = !empty($siteSettings['instagram_url']) ? $siteSettings['instagram_url'] : 'https://instagram.com';
$ytUrl = !empty($siteSettings['youtube_url']) ? $siteSettings['youtube_url'] : 'https://youtube.com';
$footerTagline = !empty($siteSettings['footer_tagline']) ? $siteSettings['footer_tagline'] : 'Discover the Magic of the Himalayas';
$footerOperatingHours = !empty($siteSettings['footer_operating_hours']) ? $siteSettings['footer_operating_hours'] : 'Sun - Sat: 6:00 AM - 10:00 PM NPT';
$whatsappUrl = !empty($siteSettings['whatsapp_url']) ? $siteSettings['whatsapp_url'] : 'https://wa.me/9779763658085';

function footerSettingLinks(array $siteSettings, string $key, string $defaults): array
{
    $raw = trim((string) ($siteSettings[$key] ?? ''));
    $lines = preg_split('/\r\n|\r|\n/', $raw !== '' ? $raw : $defaults) ?: [];
    $links = [];

    foreach ($lines as $line) {
        $parts = explode('|', $line, 2);
        $label = trim($parts[0] ?? '');
        $url = trim($parts[1] ?? '');
        if ($label === '' || $url === '' || str_starts_with($url, '//')) {
            continue;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (is_string($scheme) && !in_array(strtolower($scheme), ['http', 'https', 'mailto', 'tel'], true)) {
            continue;
        }
        $links[] = ['label' => $label, 'url' => $url];
    }

    return $links;
}

$footerDestinations = footerSettingLinks($siteSettings, 'footer_destinations', "Mount Everest & Khumbu | places.php?province=koshi&destination=mount-everest\nAnnapurna Base Camp | places.php?province=gandaki&destination=annapurna-i\nPokhara Valley & Lakes | places.php?province=gandaki&destination=pokhara\nChitwan Safari | places.php?province=bagmati&destination=chitwan-national-park\nMustang & Muktinath | places.php?province=gandaki&destination=upper-mustang\nRara & Phoksundo Lakes | places.php?province=karnali&destination=rara-national-park");
$footerActivities = footerSettingLinks($siteSettings, 'footer_activities', "Himalayan Trekking | trekking.php\nParagliding Adventures | paragliding.php\nPhotography & Wildlife | photography.php\nAuthentic Culinary Tours | culinary.php\nYoga & Spiritual Retreats | yoga.php\nAll Tour Packages | packages.php");
$footerQuickLinks = footerSettingLinks($siteSettings, 'footer_quick_links', "Home | index.php\nAll 7 Provinces | index.php#places\nCustom Travel Planner | travel_plan.php\nAbout Us & Mission | about.php\nTraveler Login | login.php\nRegister Account | signup.php");
$footerLegalLinks = footerSettingLinks($siteSettings, 'footer_legal_links', "Privacy Policy | about.php#privacy\nTerms of Service | about.php#terms\nRefund & Cancellation | about.php#refund\nExplore Nepal | index.php#places");
$footerTrustPills = preg_split('/\r\n|\r|\n/', trim((string) ($siteSettings['footer_trust_pills'] ?? ''))) ?: [];
$footerTrustPills = array_values(array_filter(array_map('trim', $footerTrustPills)));
if (!$footerTrustPills) {
    $footerTrustPills = ['Govt. Certified Agency', '24/7 Dedicated Support', 'Certified Local Guides', '100% Secure Payments'];
}
$footerTrustIcons = ['fa-shield-halved text-emerald', 'fa-headset text-cyan', 'fa-mountain-sun text-amber', 'fa-lock text-indigo'];
$footerTrustPills = array_slice($footerTrustPills, 0, 4);
?>
<!-- ==================== PREMIUM MASTER FOOTER ==================== -->
<footer class="site-master-footer" id="siteFooter">
    <!-- Ambient Backdrop Gradient Glow -->
    <div class="footer-ambient-glow" aria-hidden="true"></div>

    <div class="footer-container">
        <!-- TOP BRAND & VALUE PROPOSITION BAR -->
        <div class="footer-top-row">
            <div class="footer-brand-lockup">
                <a href="index.php" class="footer-brand-link" aria-label="Nepal Tour & Travel Homepage">
                    <img src="<?= htmlspecialchars($siteSettings['logo_url'] ?: '../img/logo.png?v=3') ?>" alt="<?= htmlspecialchars($siteName) ?> Logo" class="footer-logo-img" onerror="this.src='../img/logo.png?v=3'">
                    <div class="footer-brand-titles">
                        <span class="footer-brand-name"><?= htmlspecialchars($siteName) ?></span>
                        <span class="footer-brand-tagline"><?= htmlspecialchars($footerTagline) ?></span>
                    </div>
                </a>
            </div>

            <!-- Value Highlights & Trust Pills -->
            <div class="footer-trust-pills" aria-label="Our Service Commitments">
                <?php foreach ($footerTrustPills as $index => $trustPill): ?>
                    <div class="trust-pill">
                        <i class="fa-solid <?= htmlspecialchars($footerTrustIcons[$index] ?? 'fa-circle-check') ?>"></i>
                        <span><?= htmlspecialchars($trustPill) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- MAIN MULTI-COLUMN GRID -->
        <div class="footer-main-grid">
            <!-- Col 1: About & Story -->
            <div class="footer-col col-about">
                <h4 class="footer-col-title"><?= htmlspecialchars($siteSettings['footer_about_title'] ?? 'About Nepal Tour') ?></h4>
                <p class="footer-about-text">
                    <?= htmlspecialchars($footerText) ?>
                </p>
                <div class="footer-social-wrap">
                    <span class="social-label"><?= htmlspecialchars($siteSettings['footer_social_label'] ?? 'Connect With Us:') ?></span>
                    <div class="footer-social-links">
                        <a href="<?= htmlspecialchars($fbUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-btn fb" aria-label="Facebook" title="Follow on Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                        
                        <a href="<?= htmlspecialchars($instaUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-btn insta" aria-label="Instagram" title="Follow on Instagram"><i class="fa-brands fa-instagram"></i></a>

                        <a href="<?= htmlspecialchars($ytUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-btn yt" aria-label="YouTube" title="Subscribe on YouTube"><i class="fa-brands fa-youtube"></i></a>
                        <a href="<?= htmlspecialchars($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-btn wa" aria-label="WhatsApp" title="Chat on WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                    </div>
                </div>
            </div>

            <!-- Col 2: Top Destinations -->
            <div class="footer-col">
                <h4 class="footer-col-title"><?= htmlspecialchars($siteSettings['footer_destinations_title'] ?? 'Top Destinations') ?></h4>
                <ul class="footer-links-list">
                    <?php foreach ($footerDestinations as $link): ?>
                        <li><a href="<?= htmlspecialchars($link['url']) ?>"><i class="fa-solid fa-chevron-right"></i> <?= htmlspecialchars($link['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Col 3: Popular Activities & Packages -->
            <div class="footer-col">
                <h4 class="footer-col-title"><?= htmlspecialchars($siteSettings['footer_activities_title'] ?? 'Tours & Activities') ?></h4>
                <ul class="footer-links-list">
                    <?php foreach ($footerActivities as $link): ?>
                        <li><a href="<?= htmlspecialchars($link['url']) ?>"><i class="fa-solid fa-chevron-right"></i> <?= htmlspecialchars($link['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Col 4: Quick Navigation -->
            <div class="footer-col">
                <h4 class="footer-col-title"><?= htmlspecialchars($siteSettings['footer_quick_links_title'] ?? 'Quick Links') ?></h4>
                <ul class="footer-links-list">
                    <?php foreach ($footerQuickLinks as $link): ?>
                        <li><a href="<?= htmlspecialchars($link['url']) ?>"><i class="fa-solid fa-chevron-right"></i> <?= htmlspecialchars($link['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Col 5: Contact Info -->
            <div class="footer-col col-contact">
                <h4 class="footer-col-title"><?= htmlspecialchars($siteSettings['footer_contact_title'] ?? 'Get in Touch') ?></h4>
                <ul class="footer-contact-list">
                    <li>
                        <div class="contact-icon"><i class="fa-solid fa-phone"></i></div>
                        <div class="contact-info">
                            <span class="contact-label">24/7 Booking Helpline:</span>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9\+]/', '', $contactPhone)) ?>" class="contact-value"><?= htmlspecialchars($contactPhone) ?></a>
                        </div>
                    </li>
                    <li>
                        <div class="contact-icon"><i class="fa-solid fa-envelope"></i></div>
                        <div class="contact-info">
                            <span class="contact-label">Email Inquiries:</span>
                            <a href="mailto:<?= htmlspecialchars($contactEmail) ?>" class="contact-value"><?= htmlspecialchars($contactEmail) ?></a>
                        </div>
                    </li>
                    <li>
                        <div class="contact-icon"><i class="fa-solid fa-location-dot"></i></div>
                        <div class="contact-info">
                            <span class="contact-label">Head Office:</span>
                            <span class="contact-value"><?= htmlspecialchars($address) ?></span>
                        </div>
                    </li>
                    <li>
                        <div class="contact-icon"><i class="fa-solid fa-clock"></i></div>
                        <div class="contact-info">
                            <span class="contact-label">Operating Hours:</span>
                            <span class="contact-value"><?= htmlspecialchars($footerOperatingHours) ?></span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

      
        

        <!-- BOTTOM LEGAL & COPYRIGHT BAR -->
        <div class="footer-bottom-bar">
            <div class="copyright-text">
                <p>&copy; <?= date('Y') ?> <strong><?= htmlspecialchars($siteName) ?></strong>. All rights reserved. Nepal Tourism Board Verified Partner.</p>
            </div>
            <div class="footer-legal-links">
                <?php foreach ($footerLegalLinks as $index => $link): ?>
                    <?php if ($index > 0): ?><span class="sep">•</span><?php endif; ?>
                    <a href="<?= htmlspecialchars($link['url']) ?>"><?= htmlspecialchars($link['label']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</footer>

<!-- Floating Scroll to Top Widget -->
<button id="scrollToTop" class="scroll-to-top" aria-label="Scroll back to top" title="Scroll to top" style="display:none;">
    <i class="fa-solid fa-chevron-up"></i>
</button>
