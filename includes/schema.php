<?php
/** Database schema + initial content seeding (used by admin/setup.php). */

function install_schema(PDO $pdo): void
{
    $sql = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin','editor') NOT NULL DEFAULT 'editor',
            active TINYINT(1) NOT NULL DEFAULT 1,
            last_login_at DATETIME NULL,
            totp_secret VARCHAR(64) NULL,
            totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
            totp_last_step BIGINT NULL,
            recovery_codes TEXT NULL,
            reset_hash CHAR(64) NULL,
            reset_expires DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS login_attempts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip VARCHAR(45) NOT NULL,
            email VARCHAR(190) NOT NULL,
            attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (ip, attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS inquiries (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            department VARCHAR(80) NOT NULL,
            name VARCHAR(160) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(40) NOT NULL DEFAULT '',
            country VARCHAR(80) NOT NULL DEFAULT '',
            topic VARCHAR(200) NOT NULL DEFAULT '',
            message TEXT NOT NULL,
            ip VARCHAR(45) NOT NULL DEFAULT '',
            status ENUM('new','contacted','closed','spam') NOT NULL DEFAULT 'new',
            notes TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX (status), INDEX (department), INDEX (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS attorneys (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(90) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            title VARCHAR(160) NOT NULL,
            photo VARCHAR(255) NOT NULL DEFAULT '',
            office_key VARCHAR(40) NOT NULL DEFAULT '',
            practice VARCHAR(255) NOT NULL DEFAULT '',
            email VARCHAR(190) NOT NULL DEFAULT '',
            phone VARCHAR(40) NOT NULL DEFAULT '',
            admissions TEXT NULL,
            education TEXT NULL,
            languages TEXT NULL,
            bio TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            published TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS news (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(120) NOT NULL UNIQUE,
            title VARCHAR(220) NOT NULL,
            category VARCHAR(80) NOT NULL,
            excerpt VARCHAR(400) NOT NULL DEFAULT '',
            body MEDIUMTEXT NOT NULL,
            published_at DATE NOT NULL,
            published TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS trust_reviews (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            author_name VARCHAR(120) NOT NULL,
            attribution VARCHAR(160) NOT NULL DEFAULT '',
            body TEXT NOT NULL,
            rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
            sort_order INT NOT NULL DEFAULT 0,
            published TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX (published, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS practice_areas (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(60) NOT NULL UNIQUE,
            icon VARCHAR(30) NOT NULL DEFAULT 'doc',
            title VARCHAR(160) NOT NULL,
            intro TEXT NOT NULL,
            items TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS offices (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            office_key VARCHAR(40) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            address VARCHAR(255) NOT NULL DEFAULT '',
            phone VARCHAR(40) NOT NULL DEFAULT '',
            email VARCHAR(190) NOT NULL DEFAULT '',
            hours TEXT NULL,
            serves VARCHAR(255) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS settings (
            k VARCHAR(60) PRIMARY KEY,
            v TEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS mail_log (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            recipient VARCHAR(500) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            mode VARCHAR(10) NOT NULL,
            status ENUM('sent','saved','failed','skipped') NOT NULL,
            error VARCHAR(500) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        /* ---------- Family Portal ---------- */
        "CREATE TABLE IF NOT EXISTS members (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            relationship VARCHAR(120) NOT NULL DEFAULT '',
            role ENUM('beneficiary','trustee','protector') NOT NULL DEFAULT 'beneficiary',
            password_hash VARCHAR(255) NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            invite_hash CHAR(64) NULL,
            invite_expires DATETIME NULL,
            last_login_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS documents (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            category VARCHAR(80) NOT NULL DEFAULT 'General',
            description VARCHAR(500) NOT NULL DEFAULT '',
            file_name VARCHAR(120) NOT NULL,
            original_name VARCHAR(200) NOT NULL,
            mime VARCHAR(100) NOT NULL,
            size INT UNSIGNED NOT NULL DEFAULT 0,
            visibility ENUM('all','trustees','selected') NOT NULL DEFAULT 'all',
            uploaded_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS document_members (
            document_id INT UNSIGNED NOT NULL,
            member_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (document_id, member_id),
            FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
            FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS announcements (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            kind ENUM('announcement','meeting') NOT NULL DEFAULT 'announcement',
            title VARCHAR(200) NOT NULL,
            body TEXT NOT NULL,
            meeting_at DATETIME NULL,
            location VARCHAR(200) NOT NULL DEFAULT '',
            visibility ENUM('all','trustees') NOT NULL DEFAULT 'all',
            pinned TINYINT(1) NOT NULL DEFAULT 0,
            published TINYINT(1) NOT NULL DEFAULT 1,
            author VARCHAR(120) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS distribution_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            member_id INT UNSIGNED NOT NULL,
            purpose ENUM('education','health','housing','maintenance','business','other') NOT NULL,
            amount DECIMAL(14,2) NULL,
            currency ENUM('USD') NOT NULL DEFAULT 'USD',
            needed_by DATE NULL,
            details TEXT NOT NULL,
            status ENUM('submitted','under_review','more_info','approved','declined') NOT NULL DEFAULT 'submitted',
            response TEXT NULL,
            decided_by VARCHAR(120) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX (status),
            FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];
    foreach ($sql as $q) {
        $pdo->exec($q);
    }
    // Columns added after the first release.
    $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    $add = [
        'totp_secret'    => 'VARCHAR(64) NULL',
        'totp_enabled'   => 'TINYINT(1) NOT NULL DEFAULT 0',
        'totp_last_step' => 'BIGINT NULL',
        'recovery_codes' => 'TEXT NULL',
        'reset_hash'     => 'CHAR(64) NULL',
        'reset_expires'  => 'DATETIME NULL',
    ];
    foreach ($add as $c => $def) {
        if (!in_array($c, $cols, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN $c $def");
        }
    }
}

/** Copy the built-in default content into empty tables. */
function seed_content(PDO $pdo, array $practice, array $offices, array $news): void
{
    if (!(int) $pdo->query('SELECT COUNT(*) FROM practice_areas')->fetchColumn()) {
        $st = $pdo->prepare('INSERT INTO practice_areas (slug, icon, title, intro, items, sort_order) VALUES (?,?,?,?,?,?)');
        $i = 0;
        foreach ($practice as $slug => [$icon, $title, $intro, $items]) {
            $st->execute([$slug, $icon, $title, $intro, implode("\n", $items), $i++]);
        }
    }
    if (!(int) $pdo->query('SELECT COUNT(*) FROM offices')->fetchColumn()) {
        $st = $pdo->prepare('INSERT INTO offices (office_key, name, address, phone, email, hours, serves, sort_order) VALUES (?,?,?,?,?,?,?,?)');
        $i = 0;
        foreach ($offices as $key => $o) {
            $st->execute([$key, $o['name'], $o['address'], $o['phone'], $o['email'], implode("\n", $o['hours']), $o['serves'], $i++]);
        }
    }
    if (!(int) $pdo->query('SELECT COUNT(*) FROM news')->fetchColumn()) {
        $st = $pdo->prepare('INSERT INTO news (slug, title, category, excerpt, body, published_at, published) VALUES (?,?,?,?,?,?,1)');
        foreach ($news as $n) {
            $blocks = array_map(static function ($p) {
                return preg_match('#^<h3>(.*?)</h3>(.*)$#s', $p, $m) ? "## {$m[1]}\n" . trim($m[2]) : $p;
            }, $n['body']);
            $st->execute([$n['slug'], $n['title'], $n['cat'], $n['excerpt'], implode("\n\n", $blocks), $n['date']]);
        }
    }
    $st = $pdo->prepare('INSERT IGNORE INTO settings (k, v) VALUES (?, ?)');
    foreach ([
        'contact_email' => CONTACT_EMAIL,
        'contact_phone' => CONTACT_PHONE,
        'office_us'     => OFFICE_US,
        'require_2fa'   => '1',
    ] as $k => $v) {
        $st->execute([$k, $v]);
    }
}
