// ==================== Nepal Text Scroll Zoom & Navbar Hiding ==================== //
const nepaliText = document.querySelector('.nepali-text');
const navbar = document.querySelector('.navbar');
const maxScroll = 800;

window.addEventListener('scroll', function() {
    if (!nepaliText) return;
    
    const scrollY = window.scrollY;
    // Subtle zoom effect on scroll
    const progress = Math.min(scrollY, maxScroll) / maxScroll;
    const scale = 1 + progress * 0.6; // up to ~1.3x
    nepaliText.style.transform = `scale(${scale})`;
    nepaliText.style.opacity = `${1 - progress * 0.05}`;

    if (navbar) {
        if (scrollY > 100) {
            navbar.style.boxShadow = '0 20px 40px rgba(0, 0, 0, 0.2)';
        } else {
            navbar.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
        }
    }
});
// ==================== Navbar Scroll Effect ==================== //
window.addEventListener("scroll", function () {
    const navbar = document.querySelector(".navbar");
    if (!navbar) return;

    if(window.scrollY > 50){
        navbar.classList.add("scrolled");
    }else{
        navbar.classList.remove("scrolled");
    }
});
// ==================== Mobile Menu Toggle ==================== //
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');

    if (hamburger && navMenu) {
        hamburger.addEventListener('click', function() {
            const isExpanded = hamburger.getAttribute('aria-expanded') === 'true';
            hamburger.setAttribute('aria-expanded', String(!isExpanded));
            hamburger.setAttribute('aria-label', isExpanded ? 'Open navigation menu' : 'Close navigation menu');
            hamburger.classList.toggle('active', !isExpanded);
            navMenu.classList.toggle('active', !isExpanded);
        });

        navMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function() {
                hamburger.setAttribute('aria-expanded', 'false');
                hamburger.setAttribute('aria-label', 'Open navigation menu');
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
            });
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                hamburger.setAttribute('aria-expanded', 'false');
                hamburger.setAttribute('aria-label', 'Open navigation menu');
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
            }
        });
    }
});
// ==================== Smooth Scrolling ==================== //
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// ==================== Scroll Animation for Cards ==================== //
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -100px 0px'
};

const observer = new IntersectionObserver(function(entries) {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document.querySelectorAll('.story-card, .place-card, .activity-card, .festival-card, .planning-step').forEach(element => {
    element.style.opacity = '0';
    element.style.transform = 'translateY(20px)';
    element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(element);
});

// ==================== Scroll to Top Button ==================== //
const scrollToTopBtn = document.getElementById('scrollToTop');

if (scrollToTopBtn) {
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            scrollToTopBtn.classList.add('show');
        } else {
            scrollToTopBtn.classList.remove('show');
        }
    });

    scrollToTopBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
}

// ==================== Places Discovery Controller (Dynamic JSON) ==================== //
document.addEventListener('DOMContentLoaded', function() {
    const placesSection = document.getElementById('places');
    const categoryBtns = document.querySelectorAll('.places-categories .category-btn');
    const placesGrid = document.getElementById('places-grid');
    const searchInput = document.getElementById('placesSearchInput');
    const placesFilterSelect = document.getElementById('placesFilterSelect');
    const sortSelect = document.getElementById('placesSortSelect');
    const countBadge = document.getElementById('placesCountBadge');
    
    if (!placesGrid) return;

    // Determine script directory dynamically to resolve relative assets and links cleanly
    const scriptTag = document.querySelector('script[src*="script.js"]');
    const scriptDir = scriptTag ? scriptTag.src.substring(0, scriptTag.src.lastIndexOf('/') + 1) : '';

    let cachedData = null;
    let currentCategory = 'provinces';
    let currentPlaceCategory = 'all';
    let currentSearch = '';
    let currentProvince = 'all';
    let currentSort = 'featured';

    // Fetch destinations data once
    async function loadPlacesData() {
        if (cachedData) return cachedData;
        try {
            const response = await fetch(scriptDir + 'api/places.php');
            const data = await response.json();
            cachedData = data;
            return cachedData;
        } catch (error) {
            console.error('Failed to load places data:', error);
            return { destinations: [], provinces: {} };
        }
    }

    // Helper to format category name
    function formatCategoryName(cat) {
        const map = {
            'provinces': 'Provinces',
            'heritage': 'World Heritage (UNESCO)',
            'protected': 'Protected Area',
            'cities': 'Cities & Towns',
            'peaks': 'Eight Thousanders',
            'pilgrimage': 'Pilgrimage Sites',
            'hills': 'Mid Hills'
        };
        return map[cat] || cat.toUpperCase();
    }

    // Render cards based on current state
    async function renderPlaces() {
        // Show skeleton loading
        placesGrid.style.opacity = '0.35';
        placesGrid.style.transition = 'opacity 0.2s ease';

        const data = await loadPlacesData();
        const allDestinations = data.destinations || [];
        const provinces = data.provinces || {};
        const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        })[char]);

        // Filter Logic
        let filtered = [];

        if (currentCategory === 'provinces' && currentPlaceCategory === 'all' && !currentSearch && currentProvince === 'all') {
            // Render Province Overview Cards
            placesGrid.innerHTML = '';
            const provEntries = Object.entries(provinces);
            
            provEntries.forEach(([pId, prov]) => {
                const card = document.createElement('a');
                card.className = 'province-overview-card';
                card.href = `${scriptDir}places.php?province=${encodeURIComponent(pId)}`;
                card.setAttribute('data-category', 'provinces');
                card.setAttribute('data-province', pId);

                card.innerHTML = `
                    <img src="${prov.featuredImage}" alt="${prov.name}" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800'">
                    <div class="province-card-overlay">
                        <span class="province-dest-badge">${prov.destinationsCount || 'Explore'} Destinations</span>
                        <h3>${prov.name}</h3>
                        <p>${prov.shortDescription || ''}</p>
                        <span class="province-card-link">Explore ${prov.name.split(' ')[0]} →</span>
                    </div>
                `;
                placesGrid.appendChild(card);
            });

            if (countBadge) {
                countBadge.textContent = `${provEntries.length} Provinces`;
            }
            
            setTimeout(() => {
                placesGrid.style.opacity = '1';
            }, 50);
            return;
        }

        // Destination Filtering
        filtered = allDestinations.filter(dest => {
            // 1. Category Filter
            if (currentCategory !== 'provinces' && currentCategory !== 'all') {
                const cats = (dest.category || '').toLowerCase().split(',').map(s => s.trim());
                if (currentCategory === 'featured' ? !dest.is_featured : !cats.includes(currentCategory.toLowerCase())) {
                    return false;
                }
            }

            // 2. Toolbar category filter
            if (currentPlaceCategory !== 'all') {
                const cats = (dest.category || '').toLowerCase().split(',').map(s => s.trim());
                if (!cats.includes(currentPlaceCategory)) return false;
            }

            // 3. Province Filter
            if (currentProvince !== 'all') {
                if ((dest.province_id || '').toLowerCase() !== currentProvince.toLowerCase()) {
                    return false;
                }
            }

            // 4. Search Filter
            if (currentSearch) {
                const q = currentSearch.toLowerCase();
                const name = (dest.name || '').toLowerCase();
                const district = (dest.district || '').toLowerCase();
                const prov = (dest.province || '').toLowerCase();
                const desc = (dest.shortDescription || dest.description || '').toLowerCase();
                const tags = (dest.tags || []).join(' ').toLowerCase();
                const cats = (dest.category || '').toLowerCase();

                const matches = name.includes(q) || district.includes(q) || prov.includes(q) || desc.includes(q) || tags.includes(q) || cats.includes(q);
                if (!matches) return false;
            }

            return true;
        });

        // Sorting Logic
        if (currentSort === 'name-asc') {
            filtered.sort((a, b) => a.name.localeCompare(b.name));
        } else if (currentSort === 'name-desc') {
            filtered.sort((a, b) => b.name.localeCompare(a.name));
        } else if (currentSort === 'rating') {
            filtered.sort((a, b) => (b.rating || 0) - (a.rating || 0));
        }

        // Update Count Badge
        if (countBadge) {
            countBadge.textContent = `${filtered.length} Destination${filtered.length === 1 ? '' : 's'}`;
        }

        // Clear grid
        placesGrid.innerHTML = '';

        if (filtered.length === 0) {
            // Empty State
            const empty = document.createElement('div');
            empty.className = 'places-empty-state';
            const emptyTitle = currentCategory === 'featured' ? 'No Featured Places Yet' : 'No Destinations Found';
            const emptyDescription = currentCategory === 'featured'
                ? 'Add a place in the admin Places manager, set it to Active, and mark it Featured to show it here.'
                : "We couldn't find any destinations matching your current filters. Try changing your search query or reset filters.";
            empty.innerHTML = `
                <i class="fa-solid fa-compass"></i>
                <h3>${emptyTitle}</h3>
                <p>${emptyDescription}</p>
                <button type="button" class="places-reset-btn" id="placesResetFiltersBtn">
                    <i class="fa-solid fa-rotate-left"></i> Reset All Filters
                </button>
            `;
            placesGrid.appendChild(empty);

            const resetBtn = document.getElementById('placesResetFiltersBtn');
            if (resetBtn) {
                resetBtn.addEventListener('click', () => {
                    if (searchInput) searchInput.value = '';
                    if (placesFilterSelect) placesFilterSelect.value = 'all';
                    if (sortSelect) sortSelect.value = 'featured';
                    currentSearch = '';
                    currentProvince = 'all';
                    currentPlaceCategory = 'all';
                    currentSort = 'featured';
                    currentCategory = 'provinces';
                    categoryBtns.forEach(btn => btn.classList.toggle('active', btn.dataset.category === 'provinces'));
                    renderPlaces();
                });
            }
        } else {
            // Render Destination Cards
            filtered.forEach(dest => {
                const card = document.createElement('a');
                card.className = 'place-card';
                card.href = `${scriptDir}places.php?province=${encodeURIComponent(dest.province_id || '')}&destination=${encodeURIComponent(dest.slug || '')}`;
                card.setAttribute('data-category', dest.category || '');
                card.setAttribute('data-province', dest.province_id || '');

                const primaryTag = escapeHtml((dest.tags && dest.tags.length > 0) ? dest.tags[0] : (dest.district || 'Nepal'));
                const badgeRight = escapeHtml(dest.elevation ? dest.elevation.split(' ')[0] : (dest.duration || 'Scenic'));
                const name = escapeHtml(dest.name);
                const district = escapeHtml(dest.district);
                const province = escapeHtml(dest.province);
                const description = escapeHtml(dest.shortDescription || dest.description || '');
                const image = escapeHtml(dest.heroImage || '');

                card.innerHTML = `
                    <div class="place-image">
                        <img src="${image}" alt="${name}" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=800'">
                        <span class="place-card-badge-left">${primaryTag}</span>
                        <span class="place-card-badge-right"><i class="fa-solid fa-star"></i> ${Number(dest.rating || 4.8).toFixed(1)}</span>
                    </div>
                    <div class="place-card-body">
                        <div class="place-location-row">
                            <i class="fa-solid fa-location-dot"></i>
                            <span>${district ? district + ', ' : ''}${province}</span>
                        </div>
                        <h3 class="place-card-title">${name}</h3>
                        <p class="place-card-desc">${description}</p>
                        <div class="place-card-footer">
                            <span class="place-card-tag"><i class="fa-solid fa-tag"></i> ${badgeRight}</span>
                            <span class="place-card-btn">Explore Details <i class="fa-solid fa-arrow-right"></i></span>
                        </div>
                    </div>
                `;
                placesGrid.appendChild(card);
            });
        }

        setTimeout(() => {
            placesGrid.style.opacity = '1';
        }, 50);
    }

    categoryBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const category = this.dataset.category;
            currentProvince = 'all';
            currentPlaceCategory = category === 'provinces' ? 'all' : category;
            currentCategory = category;
            if (placesFilterSelect) {
                placesFilterSelect.value = category === 'provinces' ? 'all' : category;
            }
            categoryBtns.forEach(categoryBtn => categoryBtn.classList.toggle('active', categoryBtn === this));
            renderPlaces();
        });
    });

    // Province and destination type share one filter dropdown.
    if (placesFilterSelect) {
        placesFilterSelect.addEventListener('change', function() {
            const value = this.value;
            currentProvince = value.startsWith('province:') ? value.slice('province:'.length) : 'all';
            currentPlaceCategory = value.startsWith('province:') || value === 'all' ? 'all' : value;
            currentCategory = value === 'all' ? 'provinces' : (value.startsWith('province:') ? 'all' : value);
            const activeButtonCategory = value.startsWith('province:') ? 'provinces' : currentCategory;
            categoryBtns.forEach(btn => btn.classList.toggle('active', btn.dataset.category === activeButtonCategory));
            renderPlaces();
        });
    }

    // Search Input Handler with Debounce
    let debounceTimer;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                currentSearch = searchInput.value.trim();
                renderPlaces();
            }, 250);
        });
    }

    // Sort Dropdown Handler
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            currentSort = this.value;
            renderPlaces();
        });
    }

    // Initial pre-load of data
    loadPlacesData();
});

// ==================== Services Page Interactions ==================== //
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.service-tab');
    const panels = document.querySelectorAll('.service-section');
    const searchInput = document.getElementById('serviceSearch');
    const searchBtn = document.getElementById('serviceSearchBtn');
    const liveTrackBtn = document.getElementById('liveTrackBtn');
    const feedback = document.getElementById('serviceFeedback');

    if (!tabs.length || !panels.length) return;

    const fallbackServiceData = {
        flights: [
            { name: 'Buddha Air Mountain Flight', location: 'Kathmandu', rating: '4.8', description: 'One-hour Himalayan sightseeing flight with early morning departures.', price: 'From NPR 13,500', contact: '+977-1-5550001' },
            { name: 'Kathmandu-Pokhara Flight', location: 'Kathmandu / Pokhara', rating: '4.7', description: 'Fast domestic connection for lake city trips and Annapurna departures.', price: 'From NPR 5,200', contact: '+977-1-5550002' },
            { name: 'Kathmandu-Bhairahawa Flight', location: 'Kathmandu / Lumbini', rating: '4.6', description: 'Convenient route for Lumbini visits and western Nepal travel plans.', price: 'From NPR 4,900', contact: '+977-1-5550003' }
        ],
        hotels: [
            { name: 'Hotel Himalaya', location: 'Kathmandu', rating: '4.8', description: 'Mountain-view suites with spa and breakfast.', price: 'From NPR 8,500', contact: '+977-1-5550101' },
            { name: 'Lake Side Inn', location: 'Pokhara', rating: '4.7', description: 'Relaxing lakeside stay with premium rooms.', price: 'From NPR 6,000', contact: '+977-61-555101' },
            { name: 'Chitwan Jungle Resort', location: 'Chitwan', rating: '4.9', description: 'Luxury jungle villas and safari tours.', price: 'From NPR 9,500', contact: '+977-56-555201' }
        ],
        buses: [
            { name: 'Deluxe Kathmandu-Pokhara', location: 'Kathmandu / Pokhara', rating: '4.6', description: 'Comfort seats and restroom stops.', price: 'NPR 1,500', contact: '+977-9800001111' },
            { name: 'Express Butwal-Bhairahawa', location: 'Butwal / Bhairahawa', rating: '4.5', description: 'Fast route with evening departures.', price: 'NPR 350', contact: '+977-9800002222' },
            { name: 'Kathmandu-Chitwan Tourist Coach', location: 'Kathmandu / Chitwan', rating: '4.7', description: 'Morning coach for jungle safari travelers.', price: 'NPR 1,200', contact: '+977-9800003333' }
        ],
        rentals: [
            { name: 'Adventure Bike Hub', location: 'Pokhara', rating: '4.8', description: 'Scooters and bikes for mountain roads.', price: 'From NPR 1,200/day', contact: '+977-61-555303' },
            { name: 'City Car Rentals', location: 'Kathmandu', rating: '4.7', description: 'Sedans and SUVs for city and valley trips.', price: 'From NPR 5,000/day', contact: '+977-1-5550303' }
        ],
        malls: [
            { name: 'Civil Mall', location: 'Kathmandu', rating: '4.6', description: 'Shopping, dining, and entertainment in the city.', price: 'Shopping tour available', contact: '+977-1-5550404' },
            { name: 'Phewa Mall', location: 'Pokhara', rating: '4.5', description: 'Modern retail and food court experience.', price: 'Shopping tour available', contact: '+977-61-555404' }
        ]
    };

    const serviceData = { ...fallbackServiceData };
    Object.entries(window.serviceCatalogData || {}).forEach(([category, items]) => {
        if (Array.isArray(items) && items.length) serviceData[category] = items;
    });

    const gridIds = {
        flights: 'flightsGrid',
        hotels: 'hotelsGrid',
        buses: 'busesGrid',
        rentals: 'rentalGrid',
        malls: 'mallGrid'
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[char]));

    const renderCards = (category) => {
        const container = document.getElementById(gridIds[category] || `${category}Grid`);
        if (!container) return;

        const query = (searchInput?.value || '').trim().toLowerCase();
        let items = serviceData[category] || [];

        if (query) {
            items = items.filter(item =>
                [item.name, item.location, item.description, item.price, item.contact].join(' ').toLowerCase().includes(query)
            );
        }

        if (!items.length) {
            container.innerHTML = '<div class="empty-state">No matching services found. Try a broader search.</div>';
            return;
        }

        container.innerHTML = items.map(item => `
            <article class="service-card-item">
                ${item.image ? `<img class="service-card-thumb" src="${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}">` : ''}
                <div class="service-card-header">
                    <h3>${escapeHtml(item.name)}</h3>
                    <span class="service-rating">Star ${escapeHtml(item.rating || '4.6')}</span>
                </div>
                <p>${escapeHtml(item.description)}</p>
                <div class="service-card-footer">
                    <span>${escapeHtml(item.location)}</span>
                    <span>${escapeHtml(item.price || '')}</span>
                </div>
                <div class="service-card-footer">
                    <span>${escapeHtml(item.contact || 'Contact after request')}</span>
                    <a href="#serviceBooking" class="service-link service-book-button" data-service-name="${escapeHtml(item.name)}" data-service-category="${escapeHtml(category)}">Book Now</a>
                </div>
            </article>
        `).join('');
    };

    const setActiveTab = (category) => {
        tabs.forEach(tab => tab.classList.toggle('active', tab.dataset.serviceTab === category));
        panels.forEach(panel => panel.classList.toggle('active', panel.dataset.servicePanel === category));
        renderCards(category);
    };

    tabs.forEach(tab => {
        tab.addEventListener('click', () => setActiveTab(tab.dataset.serviceTab));
    });

    searchBtn?.addEventListener('click', () => {
        const active = document.querySelector('.service-tab.active')?.dataset.serviceTab || 'hotels';
        renderCards(active);
        if (feedback) feedback.textContent = 'Search refreshed for your selected service category.';
    });

    searchInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            searchBtn?.click();
        }
    });

    liveTrackBtn?.addEventListener('click', () => {
        const tracking = document.getElementById('liveTracking');
        if (tracking) {
            tracking.textContent = 'Live Tracking: Bus KTMT-101 - 12 km from Pokhara, ETA: 18 mins';
            if (feedback) feedback.textContent = 'Live tracking updated.';
        }
    });

    document.body.addEventListener('click', (event) => {
        const bookButton = event.target.closest('.service-book-button');
        if (!bookButton) return;
        event.preventDefault();

        const serviceName = bookButton.dataset.serviceName || '';
        const serviceCategory = bookButton.dataset.serviceCategory || 'hotels';
        const categorySelect = document.getElementById('serviceCategory');
        const serviceNameInput = document.getElementById('serviceName');

        if (categorySelect) categorySelect.value = serviceCategory;
        if (serviceNameInput) serviceNameInput.value = serviceName;
        setActiveTab(serviceCategory);
        document.getElementById('serviceBooking')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        if (feedback) feedback.textContent = `Preparing booking form for ${serviceName}.`;
    });

    const params = new URLSearchParams(window.location.search);
    const requestedCategory = params.get('service') || params.get('category') || 'hotels';
    const requestedName = params.get('name') || '';
    setActiveTab(serviceData[requestedCategory] ? requestedCategory : 'hotels');
    if (requestedName) {
        const serviceNameInput = document.getElementById('serviceName');
        if (serviceNameInput) serviceNameInput.value = requestedName;
        document.getElementById('serviceBooking')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
});