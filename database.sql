-- Comprehensive Database Schema for Nepal Tour and Travel
CREATE DATABASE IF NOT EXISTS nepal_travel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nepal_travel_db;

-- 1. Admins Table
CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    profile_image VARCHAR(255) NULL,
    role ENUM('superadmin', 'editor') NOT NULL DEFAULT 'superadmin',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    google_id VARCHAR(100) NULL,
    profile_pic VARCHAR(255) NULL,
    phone VARCHAR(50) NULL,
    bio TEXT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    is_verified TINYINT(1) NOT NULL DEFAULT 1,
    verification_token VARCHAR(100) NULL,
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_email (email),
    INDEX idx_users_google_id (google_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Password Reset Tokens
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token VARCHAR(100) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_password_reset_tokens_user (user_id),
    CONSTRAINT fk_password_reset_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Places Management
CREATE TABLE IF NOT EXISTS places (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    province VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    category VARCHAR(50) NULL,
    description TEXT NULL,
    history TEXT NULL,
    best_time_to_visit VARCHAR(150) NULL,
    entry_fee DECIMAL(10,2) DEFAULT 0.00,
    google_map TEXT NULL,
    main_image VARCHAR(255) NULL,
    is_featured TINYINT(1) DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Places Gallery
CREATE TABLE IF NOT EXISTS place_gallery (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    place_id INT UNSIGNED NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    caption VARCHAR(150) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (place_id) REFERENCES places(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Homepage Activities Manager
CREATE TABLE IF NOT EXISTS activities (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL,
    page_url VARCHAR(500) NOT NULL,
    description TEXT NULL,
    image_url VARCHAR(500) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_activities_name (name),
    INDEX idx_activities_status_order (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_catalog_state (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    initialized TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO activities (name, category, page_url, description, image_url, sort_order, status) VALUES
('Trekking', 'Adventure', 'trekking.php', 'Explore scenic trails through mountains and valleys with breathtaking views.', 'https://www.andbeyond.com/wp-content/uploads/sites/5/trekking-annapurnas-nepal.jpg', 1, 'active'),
('Meditation & Yoga', 'Wellness', 'yoga.php', 'Find inner peace in spiritual retreats and ashrams across the country.', 'https://wallpaperaccess.com/full/654400.jpg', 2, 'active'),
('Paragliding', 'Thrill', 'paragliding.php', 'Experience the thrill of flying over beautiful landscapes and mountain peaks.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQd1fTXUEn5D_e1GoGq4HBhZ7YvWAgtnXh37i-q7ghL9w&s=10', 3, 'active'),
('Photography', 'Creative', 'photography.php', 'Capture stunning moments in nature and culture with professional guidance.', 'https://images.unsplash.com/photo-1516483638261-f4dbaf036963?auto=format&fit=crop&w=900&q=80', 4, 'active'),
('Culinary Tours', 'Taste', 'culinary.php', 'Taste authentic Nepali cuisine and local delicacies in traditional settings.', 'https://images.squarespace-cdn.com/content/v1/53ecd1bde4b0a6f9524254f8/1753609193026-HTNI4HYQ404GS83BTJWD/Savoring+Kathmandu-shankerhotel_com_np.png', 5, 'active');
INSERT IGNORE INTO activity_catalog_state (id, initialized) VALUES (1, 1);

-- Comprehensive Places Data from destinations.json
INSERT IGNORE INTO places (name, province, district, category, description, best_time_to_visit, main_image, is_featured, status) VALUES
('Kathmandu Durbar Square', 'Bagmati Province', 'Kathmandu', 'heritage', 'Kathmandu Durbar Square is the historic royal palace plaza of the ancient Kathmandu Kingdom with UNESCO World Heritage status showcasing rich Newari architecture, royal palaces, wood carvings, and stone temples.', 'October to April', 'https://i.pinimg.com/1200x/23/cc/01/23cc014972450266ecd4c8493139422a.jpg', 1, 'active'),
('Bhaktapur Durbar Square', 'Bagmati Province', 'Bhaktapur', 'heritage,cities', 'Known as the City of Devotees, Bhaktapur Durbar Square is a medieval museum of architecture, featuring the grand 55-window Palace, Golden Gate, and Nyatapola, Nepal\'s tallest pagoda temple.', 'September to May', 'https://i.pinimg.com/736x/6c/e3/6f/6ce36f494ed1bde35a2585e9a089df90.jpg', 1, 'active'),
('Patan Durbar Square', 'Bagmati Province', 'Lalitpur', 'heritage,cities', 'Patan Durbar Square is a marvel of Newari architecture, famous for its stone Krishna Mandir, royal palace courtyards, and Patan Museum, hosting some of the finest metal statuary in Asia.', 'October to March', 'https://c8.alamy.com/comp/C3A701/durbar-square-of-patan-lalitpur-in-kathmandu-nepal-C3A701.jpg', 1, 'active'),
('Lumbini - Birthplace of Buddha', 'Lumbini Province', 'Rupandehi', 'heritage,pilgrimage', 'Lumbini is a UNESCO World Heritage site and the birthplace of Gautama Buddha, featuring the historic Maya Devi Temple, the Ashokan Pillar, and a massive zone of global monasteries.', 'October to April', 'https://i.pinimg.com/1200x/b3/83/c2/b383c22c9aa6854d763a9cbbbe1daed9.jpg', 1, 'active'),
('Chitwan National Park', 'Bagmati Province', 'Chitwan', 'protected', 'Chitwan is Nepal\'s first national park and a UNESCO World Heritage site. It is a sanctuary for endangered One-horned Rhinoceroses, Royal Bengal Tigers, leopards, and crocodiles.', 'October to March', 'https://i.pinimg.com/736x/54/18/d0/5418d03d29c9e31370b567ce516584c1.jpg', 1, 'active'),
('Sagarmatha National Park', 'Koshi Province', 'Solukhumbu', 'protected,peaks', 'Sagarmatha National Park is a UNESCO World Heritage site encompassing Mount Everest (Sagarmatha) and the surrounding peaks, home to Sherpa culture and rare alpine wildlife like snow leopards.', 'March to May, October to November', 'https://media.tacdn.com/media/attractions-splice-spp-674x446/0b/39/79/12.jpg', 1, 'active'),
('Langtang National Park', 'Bagmati Province', 'Rasuwa', 'protected', 'Langtang National Park is a pristine sanctuary of rhododendron and bamboo forests, bordering Tibet, featuring the Langtang Valley, high Gosaikunda lakes, and traditional Tamang settlements.', 'March to May, September to November', 'https://tse3.mm.bing.net/th/id/OIP.Uy8cOh8QNxRq8hV2o3kMtAHaEo?r=0&rs=1&pid=ImgDetMain&o=7&rm=3', 1, 'active'),
('Shey Phoksundo Lake', 'Karnali Province', 'Dolpa', 'protected', 'Nepal\'s largest national park, holding the turquoise Phoksundo Lake and the ancient Bon monasteries of Dolpa, set against barren mountain landscapes.', 'May to October', 'https://i.pinimg.com/736x/6c/39/0b/6c390b2c65c90675ed54577b3def33a3.jpg', 1, 'active'),
('Rara Lake National Park', 'Karnali Province', 'Mugu', 'protected', 'Rara National Park protects Rara Lake, Nepal\'s largest lake, set in high-altitude pine forests, offering scenic meadows and quiet wilderness.', 'October to December, March to May', 'https://www.himalayanforever.com/public/storage/trip-seos/19/5db49d8d1d42d2db790bcce43379e5d6.jpg', 1, 'active'),
('Shivapuri Nagarjun National Park', 'Bagmati Province', 'Kathmandu', 'protected', 'Shivapuri National Park lies on the northern rim of the Kathmandu Valley, serving as a primary water source and offering popular hiking trails through oak and pine forests.', 'September to May', 'https://images.unsplash.com/photo-1508193638397-1c4234db14d8?auto=format&fit=crop&w=800&q=80', 1, 'active'),
('Bardia National Park', 'Lumbini Province', 'Bardiya', 'protected', 'Bardiya National Park is the largest undisturbed wilderness in Nepal\'s plains, famous for tiger tracking safaris and river rafting through crocodile-populated bends.', 'November to April', 'https://cdn.kimkim.com/files/a/images/0154e137ed055ff13ba90694407f33515ff781ba/original-c35f44388a4f983b7c6330d833878f61.jpg', 1, 'active'),
('Shuklaphanta National Park', 'Sudurpashchim Province', 'Kanchanpur', 'protected', 'Shuklaphanta National Park is a vast grassland reserve in far-western Nepal, hosting the world\'s largest herd of endangered swamp deer (Barasingha).', 'November to April', 'https://commons.wikimedia.org/wiki/Special:FilePath/Shuklaphanta.jpg?width=1200', 1, 'active'),
('Makalu Barun National Park', 'Koshi Province', 'Sankhuwasabha', 'protected', 'Makalu Barun National Park protects the wilderness surrounding Mount Makalu. It is the only conservation area in the world with an elevation gain of 8,000m.', 'September to November, March to May', 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=800&q=80', 1, 'active'),
('Kathmandu City', 'Bagmati Province', 'Kathmandu', 'cities', 'Kathmandu, the capital of Nepal, is a vibrant city full of history. Known as the City of Temples, it blends ancient wooden shrines, bustling modern markets, and rich festivals.', 'September to May', 'https://images.unsplash.com/photo-1548013146-72479768bada?auto=format&fit=crop&w=800&q=80', 1, 'active'),
('Pokhara', 'Gandaki Province', 'Kaski', 'cities', 'Pokhara is Nepal\'s premier tourist city. Beautifully situated next to Phewa Lake and beneath the Annapurna range, it is the center of adventure sports, lakeside dining, and relaxation.', 'September to November, March to May', 'https://wallpaperaccess.com/full/4401237.jpg', 1, 'active'),
('Bhaktapur', 'Bagmati Province', 'Bhaktapur', 'cities', 'Bhaktapur is a traditional city that feels frozen in time. Entirely pedestrianized in its historic center, it has red-brick streets, pottery squares, and centuries-old temples.', 'October to March', 'https://static.toiimg.com/photo/54311463/.jpg', 1, 'active'),
('Lalitpur (Patan)', 'Bagmati Province', 'Lalitpur', 'cities', 'Lalitpur, historically called Patan, is the city of fine arts. It is famous for its ancient metal handicraft industry, stone temples, and the magnificent Patan Durbar Square.', 'October to March', 'https://c8.alamy.com/comp/C3A701/durbar-square-of-patan-lalitpur-in-kathmandu-nepal-C3A701.jpg', 1, 'active'),
('Janakpur (Mithila)', 'Madhesh Province', 'Dhanusha', 'cities,pilgrimage', 'Janakpur is the birthplace of Goddess Sita and the capital of the ancient Mithila Kingdom. It is a major pilgrimage hub, featuring the grand Janaki Temple and dozens of holy ponds.', 'October to March', 'https://komalhotels.com/storage/janaki-mandir-of-janakpurdham-nepal.jpg', 1, 'active'),
('Dharan', 'Koshi Province', 'Sunsari', 'cities', 'Dharan is a clean, modern city in the foothills of eastern Nepal. It serves as a major trade center and is known for temples, golf courses, and the nearby Bhedetar viewpoint.', 'October to April', 'https://i.pinimg.com/736x/f4/5d/56/f45d56303612b3a80d8dff73270bdd17.jpg', 1, 'active'),
('Butwal', 'Lumbini Province', 'Rupandehi', 'cities', 'Butwal is a fast-growing city at the intersection of East-West and Siddharth highways. It features the historic Jitgadi Fort and serves as a gateway to Lumbini and Palpa.', 'October to March', 'https://images.unsplash.com/photo-1605649487212-47bdab064df7?auto=format&fit=crop&w=800&q=80', 1, 'active'),
('Tansen', 'Lumbini Province', 'Palpa', 'cities,hills', 'Tansen is a charming hill town known for its cobbled streets, Newari architecture, Palpali Dhaka fabric, and the massive Ranighat Palace on the banks of the Kali Gandaki River.', 'September to May', 'https://images.unsplash.com/photo-1590050752117-238cb0fb12b1?auto=format&fit=crop&w=800&q=80', 1, 'active'),
('Gorkha', 'Gandaki Province', 'Gorkha', 'cities', 'Gorkha is the ancestral home of the Shah dynasty and the legendary Gorkha soldiers. The hilltop Gorkha Durbar serves as a palace, fort, and temple complex.', 'September to May', 'https://www.nepalvisitinfo.com/wp-content/uploads/2019/09/gorkha-durbar.png', 1, 'active'),
('Bandipur', 'Gandaki Province', 'Tanahun', 'cities,hills', 'Bandipur is a beautifully preserved Newari hill town. With its slate-paved streets and 18th-century architecture, it offers panoramic mountain views and a peaceful, vehicle-free core.', 'September to May', 'https://i.pinimg.com/736x/6c/6f/4d/6c6f4dcc0f9240ef799b002d1ca6e341.jpg', 1, 'active'),
('Mount Everest (8,848.86m)', 'Koshi Province', 'Solukhumbu', 'peaks', 'Mount Everest (Sagarmatha) is the world\'s highest peak at 8,848.86m. Nestled in the Himalayas, it is the ultimate symbol of adventure, challenge, and majestic natural scale.', 'April to May, October to November', 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5c/Mount_Everest%2C_Nepal%2C_Himalayas.jpg/1280px-Mount_Everest%2C_Nepal%2C_Himalayas.jpg', 1, 'active'),
('Kangchenjunga (8,586m)', 'Koshi Province', 'Taplejung', 'peaks', 'Mount Kanchenjunga is the third-highest mountain in the world (8,586m). Located on the border of eastern Nepal and India, it offers a raw, remote alpine wilderness experience.', 'March to May, October to November', 'https://th.bing.com/th/id/R.f30e8de98f4df71194c14ff08fe03168?rik=7aXgZC4YmM%2bSlg&pid=ImgRaw&r=0', 1, 'active'),
('Lhotse (8,516m)', 'Koshi Province', 'Solukhumbu', 'peaks', 'Lhotse is the fourth-highest mountain in the world at 8,516m. It is connected directly to Mount Everest via the South Col and features one of the most dramatic mountain walls on earth.', 'April to May, October to November', 'https://climbing4sdgs.com/wp-content/uploads/elementor/thumbs/Mt.-Lhotse-q3oobij347nqlzcvzp1c1uibci6ai16yx433vltn4o.jpg', 1, 'active'),
('Makalu (8,485m)', 'Koshi Province', 'Sankhuwasabha', 'peaks', 'Mount Makalu is the fifth-highest mountain on Earth (8,485m). It is an isolated four-sided pyramid peak located in the Makalu Barun National Park.', 'March to May, October to November', 'https://i.pinimg.com/736x/01/99/65/0199659033e094c0c576f5f76f600135.jpg', 1, 'active'),
('Cho Oyu (8,188m)', 'Koshi Province', 'Solukhumbu', 'peaks', 'Mount Cho Oyu (8,188m) is the sixth-highest mountain in the world. It stands on the Nepal-Tibet border and is considered the easiest of the 8,000m peaks to climb due to its moderate slopes.', 'April to May, September to October', 'https://live.staticflickr.com/65535/54398125656_91afcbae53_b.jpg', 1, 'active'),
('Dhaulagiri I (8,167m)', 'Gandaki Province', 'Myagdi', 'peaks', 'Mount Dhaulagiri I (8,167m) is the seventh-highest mountain on Earth, forming a massive wall that separates the deep Kali Gandaki Gorge from the rest of Nepal.', 'March to May, September to November', 'https://i.pinimg.com/736x/10/29/a3/1029a3d7fc29f45b6acd4f305e1b0575.jpg', 1, 'active'),
('Mount Manaslu', 'Gandaki Province', 'Gorkha', 'peaks', 'Mount Manaslu (8,163m) is the eighth-highest mountain in the world, set in a protected conservation area that displays pristine Tibetan-style villages and a challenging pass (Larkya La).', 'March to May, September to November', 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=800&q=80', 1, 'active'),
('Mount Annapurna I', 'Gandaki Province', 'Kaski', 'peaks', 'Annapurna I is the tenth-highest mountain in the world at 8,091m. It is historically famous as the first 8,000m peak ever scaled by humans.', 'October to November, March to May', 'https://paradisehimalayan.com/public/uploads/frontend/main/annapurna-base-camp-trek-1599407752461.jpg', 1, 'active'),
('Pashupatinath Temple', 'Bagmati Province', 'Kathmandu', 'pilgrimage,heritage', 'Pashupatinath is the oldest and most sacred Hindu temple complex in Kathmandu. Dedicated to Lord Shiva, it is a UNESCO heritage site built in the classic pagoda style along the Bagmati River.', 'All year round', 'https://i.pinimg.com/originals/10/3a/27/103a27cbdb069603fd534d33ddbabe23.jpg', 1, 'active'),
('Muktinath Temple', 'Gandaki Province', 'Mustang', 'pilgrimage', 'Muktinath Temple, located at 3,710m in Mustang, is a highly sacred pilgrimage site for both Hindus and Buddhists, famous for its 108 water spouts and natural gas flames burning on water.', 'March to May, September to November', 'https://1.bp.blogspot.com/-FfOe5crZXAQ/XaFn98m-CTI/AAAAAAAAAMA/HxXdM519zxcVgF8En-st2wgpvoe1SSnQwCLcBGAsYHQ/s1600/muktinath-darshan-yatra86.jpg', 1, 'active'),
('Janaki Temple', 'Madhesh Province', 'Dhanusha', 'pilgrimage,heritage', 'Janaki Mandir is a stunning Rajput-Mughal style white temple dedicated to Goddess Sita. Located in Janakpur, it is considered one of the most magnificent religious monuments in Nepal.', 'October to March', 'https://chinarinepal.com/wp-content/uploads/2022/03/JANAKI-MANDIR-1024x386.png', 1, 'active'),
('Manakamana Temple', 'Gandaki Province', 'Gorkha', 'pilgrimage', 'Manakamana Temple is a highly popular Hindu shrine dedicated to Goddess Bhagwati, believed to fulfill the wishes of her devotees. It is reached by a scenic cable car ride.', 'All year round', 'https://commons.wikimedia.org/wiki/Special:FilePath/ManakamanaTemple.JPG?width=1200', 1, 'active'),
('Pathibhara Temple', 'Koshi Province', 'Taplejung', 'pilgrimage', 'Pathibhara Devi Temple is a sacred hilltop shrine located at 3,794m in eastern Nepal, offering spiritual peace and spectacular views of the Kanchenjunga range.', 'September to November, March to May', 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/95/Pathibhara_taplejung.jpg/960px-Pathibhara_taplejung.jpg', 1, 'active'),
('Gosaikunda Lake', 'Bagmati Province', 'Rasuwa', 'pilgrimage', 'Gosaikunda is a holy alpine lake located at 4,380m in Langtang National Park. Revered by Hindus as the creation of Lord Shiva, it features pristine blue waters surrounded by snow peaks.', 'May to November', 'https://commons.wikimedia.org/wiki/Special:FilePath/Lake%20Gosaikunda.jpg?width=1200', 1, 'active'),
('Halesi Mahadev', 'Koshi Province', 'Khotang', 'pilgrimage', 'Halesi Mahadev is a famous cave temple situated in eastern Nepal. Revered as the \'Pashupatinath of the East\' by Hindus and as Maratika Cave by Buddhists.', 'October to May', 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e8/Halesi_Mahadev_Temple.jpg/960px-Halesi_Mahadev_Temple.jpg', 1, 'active'),
('Dhulikhel', 'Bagmati Province', 'Kavrepalanchok', 'hills', 'Dhulikhel is an ancient Newari town in the mid-hills, famous for its historic brick houses, sweet organic farming, and views of the eastern Himalayan peaks.', 'September to May', 'https://www.holidify.com/images/cmsuploads/compressed/town_20181010191058_20181010191109.jpg', 1, 'active'),
('Nagarkot', 'Bagmati Province', 'Bhaktapur', 'hills', 'Nagarkot is a famous hill station on the rim of the Kathmandu Valley, providing panoramic views of the Himalayas including Everest on clear days.', 'October to March', 'https://travel80.com/wp-content/uploads/2025/08/2025-08-22-002-Nagarkot-sunrise-view.png', 1, 'active'),
('Ilam (Tea Gardens)', 'Koshi Province', 'Ilam', 'hills', 'Ilam is a scenic hill station in eastern Nepal, famous for extensive rolling tea gardens, unique biodiversity in Mai Pokhari, and breathtaking sunrise views.', 'October to April', 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e1/Kanyam_tea_garden_Nepal.jpg/1280px-Kanyam_tea_garden_Nepal.jpg', 1, 'active'),
('Ghandruk Village', 'Gandaki Province', 'Kaski', 'hills', 'Ghandruk is a beautiful Gurung village in the Annapurna foothills, famous for traditional slate-roofed houses, Gurung cultural museums, and direct views of Annapurna South.', 'September to May', 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?auto=format&fit=crop&w=800&q=80', 1, 'active'),
('Ghalegaun', 'Gandaki Province', 'Lamjung', 'hills', 'Ghalegaun is a model smart village located in the Gurung heartland, offering authentic homestay hospitality, traditional Gurung dance performances, and panoramas of Lamjung Himal.', 'September to May', 'https://images.unsplash.com/photo-1605649487212-47bdab064df7?auto=format&fit=crop&w=800&q=80', 1, 'active'),
('Besisahar', 'Gandaki Province', 'Lamjung', 'hills', 'Besisahar is the gateway town to the famous Annapurna Circuit trek, situated in a valley along the Marsyangdi River, surrounded by green hills and waterfalls.', 'September to May', 'https://images.unsplash.com/photo-1590050752117-238cb0fb12b1?auto=format&fit=crop&w=800&q=80', 1, 'active'),
('Changu Narayan Temple', 'Bagmati Province', 'Bhaktapur', 'heritage', 'Changu Narayan Temple is an ancient Hindu temple located on a high hilltop in Bhaktapur district. It is considered one of the oldest Hindu temples in Nepal with beautiful stone, wood, and metal crafts.', 'September to May', 'https://commons.wikimedia.org/wiki/Special:FilePath/Changunarayan%20Temple%2C%20Bhaktapur.JPG?width=1200', 1, 'active'),
('Khaptad National Park', 'Sudurpashchim Province', 'Bajhang', 'protected', 'Khaptad National Park is a hidden gem of western Nepal, known for rolling green meadows, rich oak and pine forests, and spiritual heritage associated with the Khaptad Baba hermitage.', 'March to May, October to November', 'https://commons.wikimedia.org/wiki/Special:FilePath/Khaptad%20National%20Park%20-%20a%20piece%20of%20heaven.jpg?width=1200', 1, 'active'),
('Boudhanath Stupa', 'Bagmati Province', 'Kathmandu', 'heritage,pilgrimage', 'Boudhanath Stupa is one of the largest spherical stupas in Nepal and the world. It is a major pilgrimage site for Tibetan Buddhists and a UNESCO World Heritage site.', 'All year round', 'https://i.pinimg.com/1200x/06/41/58/0641580b200efd746e90e452b9f6e6e6.jpg', 1, 'active');

-- 4. Tour Categories
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    type ENUM('package', 'blog') NOT NULL DEFAULT 'package',
    image_url VARCHAR(255) NULL,
    description TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default Categories
INSERT IGNORE INTO categories (name, slug, type) VALUES 
('Adventure', 'adventure', 'package'),
('Cultural', 'cultural', 'package'),
('Nature & Wildlife', 'nature-wildlife', 'package'),
('Pilgrimage', 'pilgrimage', 'package');

INSERT IGNORE INTO categories (name, slug, type, image_url, description, sort_order, is_featured, status) VALUES
('Student Education Tour', 'student-education-tour', 'package', 'https://images.unsplash.com/photo-1524492514790-1f75cfe62d3d?auto=format&fit=crop&w=1200&q=80', 'Education-focused travel and learning experiences.', 1, 1, 'active'),
('Honeymoon', 'honeymoon', 'package', 'https://images.unsplash.com/photo-1503220317375-aaad61436b1b?auto=format&fit=crop&w=1200&q=80', 'Romantic escapes and premium couple packages.', 2, 1, 'active'),
('Pilgrimage', 'pilgrimage', 'package', 'https://images.unsplash.com/photo-1564550952752-04f0c98f1f66?auto=format&fit=crop&w=1200&q=80', 'Sacred journeys and spiritual destinations.', 3, 1, 'active');

-- 5. Tour Packages
CREATE TABLE IF NOT EXISTS packages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    destination VARCHAR(150) NOT NULL,
    category_id INT UNSIGNED NULL,
    duration VARCHAR(50) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2) NULL,
    short_description TEXT NOT NULL,
    full_description LONGTEXT NOT NULL,
    included_services TEXT NULL,
    excluded_services TEXT NULL,
    itinerary LONGTEXT NULL,
    map_location TEXT NULL,
    main_image VARCHAR(255) NULL,
    is_featured TINYINT(1) DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Package Gallery
CREATE TABLE IF NOT EXISTS package_gallery (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    package_id INT UNSIGNED NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    caption VARCHAR(150) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Bookings Management
CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    service_category VARCHAR(80) NOT NULL,
    service_name VARCHAR(190) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    package_id INT UNSIGNED NULL,
    travelers INT UNSIGNED NOT NULL DEFAULT 1,
    travel_date DATE NOT NULL,
    message TEXT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Main Website Gallery
CREATE TABLE IF NOT EXISTS gallery (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NULL,
    image_url VARCHAR(255) NOT NULL,
    category VARCHAR(100) NULL,
    is_featured TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Testimonials
CREATE TABLE IF NOT EXISTS testimonials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    country VARCHAR(100) NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK(rating BETWEEN 1 AND 5),
    review TEXT NOT NULL,
    photo VARCHAR(255) NULL,
    is_approved TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Blog Posts
CREATE TABLE IF NOT EXISTS blogs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    content LONGTEXT NOT NULL,
    featured_image VARCHAR(255) NULL,
    category_id INT UNSIGNED NULL,
    tags VARCHAR(255) NULL,
    status ENUM('draft', 'published') DEFAULT 'draft',
    published_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Contact Messages
CREATE TABLE IF NOT EXISTS contacts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(190) NULL,
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. Payments
CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NULL,
    customer_name VARCHAR(120) NULL,
    type VARCHAR(50) NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status VARCHAR(50) NOT NULL DEFAULT 'Pending',
    payment_method VARCHAR(50) NULL,
    payment_date DATE NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_payments_booking (booking_id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. Website Settings
CREATE TABLE IF NOT EXISTS website_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT INTO packages (title, destination, category_id, duration, price, main_image, short_description, full_description, included_services, excluded_services, itinerary, is_featured, status)
SELECT 'Kathmandu Student Education Tour', 'Kathmandu', c.id, '4 Days', 18500, 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?auto=format&fit=crop&w=1200&q=80', 'A guided learning tour through Kathmandu Valley museums, heritage sites, and cultural workshops.', 'This package is designed for school and college groups who want a structured educational trip. Students visit UNESCO heritage sites, museums, traditional craft centers, and historic palaces while learning about Nepalese history, culture, architecture, and conservation.', 'Hotel stay, breakfast, private transport, guide, museum entry fees, and educational support materials', 'Lunch, personal expenses, optional activities, and drinks', 'Day 1: Arrival and orientation\nDay 2: UNESCO heritage site visits\nDay 3: Museum and workshop sessions\nDay 4: Departure and group review', 1, 'active'
FROM categories c WHERE c.name = 'Student Education Tour' AND c.type = 'package'
UNION ALL
SELECT 'Pokhara Honeymoon Escape', 'Pokhara', c.id, '5 Days', 32500, 'https://images.unsplash.com/photo-1503220317375-aaad61436b1b?auto=format&fit=crop&w=1200&q=80', 'A romantic lakeside escape with sunrise viewpoints, private stays, and scenic dining experiences.', 'Built for couples, this honeymoon package combines peaceful luxury with the best of Pokhara. Enjoy lakeside relaxation, Sarangkot sunrise views, private transfers, romantic dinners, and flexible free time for boating, spa sessions, or quiet walks around Phewa Lake.', '3-star or boutique hotel, daily breakfast, private vehicle, Sarangkot sunrise trip, airport pickup, and couple welcome amenities', 'Airfare, personal shopping, bar bills, and extra adventure activities', 'Day 1: Arrival and lakeside check-in\nDay 2: Pokhara city tour and boating\nDay 3: Sarangkot sunrise and leisure\nDay 4: Romantic dinner and free day\nDay 5: Departure', 1, 'active'
FROM categories c WHERE c.name = 'Honeymoon' AND c.type = 'package'
UNION ALL
SELECT 'Muktinath Pilgrimage Journey', 'Muktinath', c.id, '6 Days', 28500, 'https://images.unsplash.com/photo-1564550952752-04f0c98f1f66?auto=format&fit=crop&w=1200&q=80', 'A sacred journey to one of Nepal’s most important pilgrimage destinations with comfortable travel support.', 'This pilgrimage journey is ideal for families and spiritual travelers. The route includes cultural stops, scenic mountain travel, and dedicated time at Muktinath Temple. The package balances devotion, comfort, and a smooth overland travel experience through Nepal’s beautiful landscapes.', 'Accommodation, breakfast and dinner, jeep transport, permits if needed, and pilgrimage assistance', 'Lunch, donations, personal purchases, and emergency medical costs', 'Day 1: Departure from Kathmandu\nDay 2: Scenic travel to Pokhara\nDay 3: Drive to Jomsom/Muktinath region\nDay 4: Temple visit and rituals\nDay 5: Return journey\nDay 6: Arrival in Kathmandu', 1, 'active'
FROM categories c WHERE c.name = 'Pilgrimage' AND c.type = 'package'
ON DUPLICATE KEY UPDATE title = VALUES(title);
-- Default Settings
INSERT IGNORE INTO website_settings (setting_key, setting_value) VALUES
('site_name', 'Nepal Tour and Travel'),
('logo_url', ''),
('favicon_url', ''),
('contact_email', 'info@nepalitourtravel.com'),
('contact_phone', '+977 9763658085'),
('address', 'Butwal, Nepal'),
('facebook_url', ''),
('twitter_url', ''),
('instagram_url', ''),
('youtube_url', ''),
('seo_title', 'Nepal Tour & Travel - Discover the Magic of Nepal'),
('seo_description', 'Explore breathtaking mountains and vibrant festivals across the Himalayas.'),
('footer_text', 'Curated tours, mountain adventures, cultural escapes, and trusted local guidance for an unforgettable Nepal experience.');

-- 14. Homepage Sections Layout Config
CREATE TABLE IF NOT EXISTS homepage_sections (
    section_key VARCHAR(100) NOT NULL PRIMARY KEY,
    title VARCHAR(150) NULL,
    subtitle VARCHAR(255) NULL,
    is_enabled TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO homepage_sections (section_key, title, subtitle, sort_order, is_enabled) VALUES
('hero', 'Discover the Magic of Nepal', 'Explore breathtaking mountains...', 1, 1),
('stories', 'Latest Stories', 'Discover inspiring travel stories and experiences from our community', 2, 1),
('featured_places', 'Places to Go', 'Explore stunning destinations', 3, 1),
('activities', 'Things to Do', 'Endless activities for every traveler', 4, 1),
('testimonials', 'What Our Clients Say', 'Real stories from real travelers', 5, 1),
('gallery', 'Website Gallery', 'Moments curated by us', 6, 1);

-- 15. Activity Logs (Audit Trail)
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NULL,
    action VARCHAR(255) NOT NULL,
    module VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
