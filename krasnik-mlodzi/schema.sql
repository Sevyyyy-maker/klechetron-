SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

CREATE DATABASE IF NOT EXISTS krasnik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE krasnik;

CREATE TABLE data_sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    legal_basis TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE industries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pkd_code VARCHAR(10) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    UNIQUE KEY (pkd_code)
) ENGINE=InnoDB;

CREATE TABLE companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    pkd_code VARCHAR(10),
    industry_id INT,
    address VARCHAR(255),
    lat DECIMAL(10,7),
    lng DECIMAL(10,7),
    source_id INT,
    is_active TINYINT(1) DEFAULT 1,
    is_suspicious TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (industry_id) REFERENCES industries(id) ON DELETE SET NULL,
    FOREIGN KEY (source_id) REFERENCES data_sources(id) ON DELETE SET NULL,
    INDEX idx_lat_lng (lat, lng),
    INDEX idx_pkd (pkd_code)
) ENGINE=InnoDB;

CREATE TABLE market_gaps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    industry_id INT,
    area_name VARCHAR(150),
    description TEXT,
    severity TINYINT DEFAULT 3,
    lat DECIMAL(10,7),
    lng DECIMAL(10,7),
    radius_m INT DEFAULT 500,
    source_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (industry_id) REFERENCES industries(id) ON DELETE SET NULL,
    FOREIGN KEY (source_id) REFERENCES data_sources(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE hotspots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150),
    lat DECIMAL(10,7) NOT NULL,
    lng DECIMAL(10,7) NOT NULL,
    score DECIMAL(5,2),
    traffic_level TINYINT,
    competition_level TINYINT,
    description TEXT,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_hotspot_loc (lat, lng)
) ENGINE=InnoDB;

CREATE TABLE surveys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE survey_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    survey_id INT NOT NULL,
    qr_code VARCHAR(64),
    source_type VARCHAR(30),
    variant VARCHAR(20),
    ip_hash CHAR(64),
    device_hash CHAR(64),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE,
    INDEX idx_survey (survey_id)
) ENGINE=InnoDB;

CREATE TABLE survey_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    response_id INT NOT NULL,
    question_key VARCHAR(80) NOT NULL,
    answer_value TEXT,
    FOREIGN KEY (response_id) REFERENCES survey_responses(id) ON DELETE CASCADE,
    INDEX idx_qkey (question_key)
) ENGINE=InnoDB;

CREATE TABLE waitlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    contact VARCHAR(180) NOT NULL,
    idea_ref VARCHAR(100),
    rodo_consent TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE forum_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nickname VARCHAR(60) NOT NULL,
    device_hash CHAR(64) NOT NULL,
    ip_hash CHAR(64),
    is_trusted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_device (device_hash),
    INDEX idx_nick (nickname)
) ENGINE=InnoDB;

CREATE TABLE forum_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    industry_id INT,
    upvotes INT DEFAULT 0,
    downvotes INT DEFAULT 0,
    is_reported TINYINT(1) DEFAULT 0,
    is_hidden TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES forum_users(id) ON DELETE SET NULL,
    FOREIGN KEY (industry_id) REFERENCES industries(id) ON DELETE SET NULL,
    INDEX idx_created (created_at),
    INDEX idx_votes (upvotes, downvotes)
) ENGINE=InnoDB;

CREATE TABLE forum_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT,
    body TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES forum_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES forum_users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE forum_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    vote TINYINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_vote (post_id, user_id),
    FOREIGN KEY (post_id) REFERENCES forum_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES forum_users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ai_post_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL UNIQUE,
    score TINYINT NOT NULL,
    justification TEXT,
    risks TEXT,
    credibility ENUM('orientacyjnie','srednia','dobra') DEFAULT 'orientacyjnie',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES forum_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE moderation_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT,
    reason TEXT,
    reporter_hash CHAR(64),
    status ENUM('new','reviewed','dismissed') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES forum_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE idea_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NULL,
    custom_idea VARCHAR(255) NULL,
    competition_score DECIMAL(5,2),
    demand_score DECIMAL(5,2),
    community_score DECIMAL(5,2),
    readiness_score DECIMAL(5,2),
    total_score DECIMAL(5,2),
    credibility ENUM('orientacyjnie','srednia','dobra'),
    sources_json JSON,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE ai_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    endpoint VARCHAR(50),
    prompt_hash CHAR(64),
    tokens_approx INT,
    success TINYINT(1),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE chat_rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_hash CHAR(64) NOT NULL,
    request_count INT DEFAULT 1,
    window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_device (device_hash)
) ENGINE=InnoDB;

-- Dane startowe
INSERT INTO data_sources (name, legal_basis, description) VALUES
('CEIDG', 'Ustawa o CEIDG', 'Centralna Ewidencja i Informacja o Działalności Gospodarczej'),
('OpenStreetMap', 'ODbL', 'Dane przestrzenne OSM'),
('Ankieta własna', 'Zgoda respondenta + RODO', 'Ankieta mieszkańców Kraśnika'),
('Forum platformy', 'Regulamin + RODO', 'Pomysły i głosy użytkowników'),
('GUS BDL', 'Dane publiczne GUS', 'Agregaty statystyczne');

INSERT INTO industries (pkd_code, name) VALUES
('96.02.Z', 'Fryzjerstwo i pozostałe zabiegi kosmetyczne'),
('56.10.A', 'Restauracje i inne stałe placówki gastronomiczne'),
('47.11.Z', 'Sprzedaż detaliczna w niewyspecjalizowanych sklepach'),
('62.01.Z', 'Działalność związana z oprogramowaniem'),
('85.59.B', 'Pozostałe formy edukacji'),
('95.11.Z', 'Naprawa i konserwacja komputerów'),
('43.22.Z', 'Wykonywanie instalacji wodno-kanalizacyjnych'),
('74.20.Z', 'Działalność fotograficzna'),
('70.22.Z', 'Pozostałe doradztwo w zakresie prowadzenia działalności gospodarczej'),
('96.04.Z', 'Działalność usługowa związana z poprawą kondycji fizycznej');

INSERT INTO companies (name, pkd_code, industry_id, address, lat, lng, source_id) VALUES
('Salon Fryzjerski Anna', '96.02.Z', 1, 'ul. Kościuszki 12, Kraśnik', 50.9241, 22.2285, 1),
('Pizzeria Napoli', '56.10.A', 2, 'ul. Lubelska 5, Kraśnik', 50.9228, 22.2259, 1),
('Sklep Spożywczy Mini', '47.11.Z', 3, 'ul. 11 Listopada 3', 50.9250, 22.2301, 2),
('Serwis Komputerowy TechFix', '95.11.Z', 6, 'ul. Mickiewicza 8', 50.9215, 22.2240, 1),
('Studio Foto Kraśnik', '74.20.Z', 8, 'ul. Słowackiego 2', 50.9238, 22.2265, 2),
('Kawiarnia Zielona', '56.10.A', 2, 'Rynek 4', 50.9232, 22.2268, 2),
('Fryzjer Męski Bartek', '96.02.Z', 1, 'ul. Piłsudskiego 15', 50.9245, 22.2290, 1);

INSERT INTO market_gaps (industry_id, area_name, description, severity, lat, lng, source_id) VALUES
(5, 'Kraśnik Fabryczny', 'Brak lokalnych zajęć językowych / korepetycji dla młodzieży', 4, 50.9350, 22.2400, 3),
(10, 'Centrum', 'Mało oferty wellness / masażu', 3, 50.9235, 22.2275, 3),
(4, 'Całe miasto', 'Niewielu lokalnych programistów oferujących usługi B2B', 3, 50.9233, 22.2270, 1);

INSERT INTO hotspots (name, lat, lng, score, traffic_level, competition_level, description) VALUES
('Rynek / Stare Miasto', 50.9230, 22.2260, 78.5, 4, 2, 'Duży ruch pieszy, umiarkowana konkurencja usługowa'),
('Okolicę dworca', 50.9180, 22.2200, 65.0, 3, 2, 'Przepływ osób dojeżdżających'),
('Centrum handlowe okolica', 50.9265, 22.2320, 71.2, 4, 3, 'Wysoki ruch, średnia konkurencja');

INSERT INTO surveys (slug, title) VALUES
('mieszkancy-2025', 'Ankieta potrzeb mieszkańców Kraśnika 2025');

INSERT INTO forum_users (nickname, device_hash, ip_hash, is_trusted) VALUES
('LokalnyPomysłodawca', SHA2('demo-device-1', 256), SHA2('127.0.0.1', 256), 1),
('KasiaZKrasnika', SHA2('demo-device-2', 256), SHA2('127.0.0.1', 256), 0);

INSERT INTO forum_posts (user_id, title, body, industry_id, upvotes, downvotes) VALUES
(1, 'Warsztaty programowania dla młodzieży', 'Chcę otworzyć małe studio z zajęciami programowania i robotyki dla dzieci i młodzieży w Kraśniku Fabrycznym. Lokal przy szkole lub domu kultury.', 5, 12, 1),
(2, 'Mobilny serwis rowerowy', 'Serwis rowerów z dojazdem do klienta + wypożyczalnia w sezonie. Idealne na ścieżki rowerowe wokół Kraśnika.', 6, 8, 0),
(1, 'Kawiarnia z przestrzenią coworkingową', 'Miejsce gdzie można pracować zdalnie, napić się dobrej kawy i poznać innych freelancerów z miasta.', 2, 15, 2);

INSERT INTO ai_post_scores (post_id, score, justification, risks, credibility) VALUES
(1, 72, 'Istnieje luka edukacyjna, umiarkowana konkurencja. Potrzeba potwierdzenia popytu ankietą.', 'Sezonowość, konieczność lokalizacji z dobrym dojazdem', 'srednia'),
(2, 68, 'Usługa mobilna może uzupełnić lokalny rynek. Niski próg wejścia.', 'Zależność od pogody i sezonu rowerowego', 'srednia'),
(3, 75, 'Rosnące zainteresowanie pracą zdalną. Rynek kawiarni w centrum jest konkurencyjny, ale model coworking wyróżnia ofertę.', 'Wysokie koszty najmu w centrum, potrzeba stabilnej bazy klientów', 'srednia');
