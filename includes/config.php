<?php
declare(strict_types=1);

/* Time zone for dates on the site and in the admin (the database follows it). */
const SITE_TIMEZONE = 'America/New_York';
date_default_timezone_set(SITE_TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_name('qft_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

/* Hosting environments that do not pass Apache SetEnv values to PHP can keep
   production settings in data/private-config.php. That directory is denied by
   data/.htaccess and the file is ignored by Git. */
$__privateConfigPath = __DIR__ . '/../data/private-config.php';
$__privateConfig = is_file($__privateConfigPath) ? require $__privateConfigPath : [];
if (!is_array($__privateConfig)) $__privateConfig = [];
if (!defined('QFT_PRIVATE_CONFIG')) define('QFT_PRIVATE_CONFIG', $__privateConfig);
unset($__privateConfigPath, $__privateConfig);

require_once __DIR__ . '/db.php';

const SITE_NAME = 'Quantum Family Trust';

/* Public address of the site, used for links in emails (password resets, invitations).
   Set this when the site goes live, e.g. 'https://www.yourdomain.com' (no trailing slash, no folder). */
$__privateConfig = QFT_PRIVATE_CONFIG;
$__siteUrl = rtrim(trim((string) (getenv('QFT_SITE_URL') ?: ($__privateConfig['site_url'] ?? ''))), '/');
$__production = strtolower((string) (getenv('QFT_ENV') ?: ($__privateConfig['env'] ?? 'development'))) === 'production';
if ($__production && ($__siteUrl === '' || !filter_var($__siteUrl, FILTER_VALIDATE_URL) || parse_url($__siteUrl, PHP_URL_SCHEME) !== 'https')) {
    throw new RuntimeException('Set QFT_SITE_URL to the canonical HTTPS site URL before running in production.');
}
define('SITE_URL', $__siteUrl);
unset($__siteUrl, $__production, $__privateConfig);

/* Contact details: edited in Admin → Settings once the database is set up. */
$__settings = load_settings();
define('CONTACT_EMAIL', $__settings['contact_email'] ?? 'office@quantumfamilytrust.com');
define('CONTACT_PHONE', $__settings['contact_phone'] ?? '+1 (000) 000-0000');
define('OFFICE_US',     $__settings['office_us']     ?? 'United States Office');
unset($__settings);

const SUPPORT_WHATSAPP_NUMBER = '17169749661';
const SUPPORT_WHATSAPP_DISPLAY = '+1 (716) 974-9661';

function support_whatsapp_url(string $message = 'Hello, I would like to speak with a trustee.'): string
{
    return 'https://wa.me/' . SUPPORT_WHATSAPP_NUMBER . '?text=' . rawurlencode($message);
}

/** Web path to the site root, e.g. "/quantumft/" — works in any sub-folder. */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
        $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $rel  = ($doc !== '' && stripos($root, $doc) === 0) ? substr($root, strlen($doc)) : '';
        $base = rtrim($rel, '/') . '/';
    }
    // Public page links use extensionless canonical URLs. Apache rewrites these
    // paths back to the matching PHP or HTML file internally.
    $path = preg_replace('~(^|/)index\.(?:php|html)(?=([?#]|$))~i', '$1', $path) ?? $path;
    $path = preg_replace('~\.(?:php|html)(?=([?#]|$))~i', '', $path) ?? $path;
    return $base . ltrim($path, '/');
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** The three sites that make up the group. */
$SITES = [
    'trust' => [
        'brand'   => 'Quantum Family Trust',
        'tagline' => 'Private Family Trust',
        'home'    => 'index.php',
        'icon'    => 'bank',
        'nav'     => [
            'home'          => ['Home', 'index.php'],
            'about'         => ['About', 'about.php'],
            'structure'     => ['Trust Structure', 'structure.php'],
            'beneficiaries' => ['Beneficiaries', 'beneficiaries.php'],
            'reviews'       => ['Reviews', 'reviews.php'],
        ],
        'cta'     => ['Speak With a Trustee', 'contact.php?channel=whatsapp'],
    ],
    'legal' => [
        'brand'   => 'QFT Legal',
        'tagline' => 'Trust & Estate Counsel',
        'home'    => 'legal/index.php',
        'icon'    => 'scale',
        'nav'     => [
            'home'      => ['Home', 'legal/index.php'],
            'attorneys' => ['Attorneys', 'legal/attorneys.php'],
            'practice'  => ['Practice Areas', 'legal/practice-areas.php'],
            'news'      => ['Legal News', 'legal/news.php'],
            'offices'   => ['Offices', 'legal/offices.php'],
        ],
        'cta'     => ['Free Consultation', 'legal/consultation.php'],
    ],
    'crypto' => [
        'brand'   => 'QFT Digital Assets',
        'tagline' => 'Digital Asset Office',
        'home'    => 'digital-assets/index.php',
        'icon'    => 'wallet',
        'nav'     => [
            'home'    => ['Overview', 'digital-assets/index.php'],
            'custody' => ['Custody & Security', 'digital-assets/custody.php'],
            'account' => ['My Account', 'digital/user/dashboard.html'],
        ],
        'cta'     => ['Request a Briefing', 'contact.php?dept=crypto'],
    ],
    'digital' => [
        'brand'   => 'QFS Blockledger',
        'tagline' => 'Digital Assets',
        'home'    => 'digital/index.html',
        'icon'    => 'layers',
        'nav'     => [
            'home'     => ['Home', 'digital/index.html'],
            'about'    => ['About', 'digital/about.html'],
            'branches' => ['Branches', 'digital/branches.html'],
            'faq'      => ['FAQ', 'digital/faq.html'],
        ],
        'cta'     => ['Sign In', 'digital/user/login.html'],
    ],
];

/** Inline SVG icons (stroke style). */
function icon(string $name, string $class = 'ic'): string
{
    $p = [
        'home'      => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'building'  => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4M10 10h4M10 14h4M10 18h4"/>',
        'wallet'    => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'chart'     => '<path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 5-6"/><path d="M15 7h4v4"/>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M2 13h20"/>',
        'bank'      => '<path d="M3 22h18"/><path d="M6 18v-7M10 18v-7M14 18v-7M18 18v-7"/><path d="M12 2 20 7H4z"/><path d="M4 18h16"/>',
        'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'scale'     => '<path d="M12 3v18"/><path d="M7 21h10"/><path d="M5 7h14"/><path d="m5 7-3 7a3 3 0 0 0 6 0z"/><path d="m19 7-3 7a3 3 0 0 0 6 0z"/>',
        'key'       => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'doc'       => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8M16 17H8M10 9H8"/>',
        'globe'     => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 4 10 15 15 0 0 1-4 10 15 15 0 0 1-4-10 15 15 0 0 1 4-10z"/>',
        'arrow'     => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'launch'    => '<path d="M14 3h7v7"/><path d="m21 3-11 11"/><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/>',
        'down-chevron' => '<path d="m6 9 6 6 6-6"/>',
        'bill'      => '<rect x="2" y="5" width="20" height="14" rx="1"/><path d="M6 9h5M6 12h3M6 15h2M14 9h4v6h-4z"/>',
        'transfer'  => '<path d="M3 7h17l-4-4M21 17H4l4 4"/><path d="M17 3l3 4-3 4M7 21l-3-4 3-4"/>',
        'trend'     => '<path d="m3 17 5-5 4 3 8-9"/><path d="M15 6h5v5"/><path d="m3 21 5-4 4 3 8-7"/>',
        'piggy'     => '<path d="M19 8c-1.5-2-4-3-7-3-4.5 0-8 2.5-8 6v4a3 3 0 0 0 3 3h1l1 2h2l1-2h3l1 2h2l1-3a5 5 0 0 0 2-4V9l2-2-3-1z"/><path d="M9 10h.01M15 10h.01M4 12H2M10 5V3"/>',
        'send'      => '<path d="m3 11 18-8-8 18-2-8z"/><path d="m11 13 10-10"/>',
        'circle-plus' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'circle-up' => '<circle cx="12" cy="12" r="9"/><path d="M12 16V8M8 12l4-4 4 4"/>',
        'bars'      => '<path d="M4 20V11h5v9zM15 20V5h5v15z"/>',
        'list-check'=> '<path d="m4 6 1.5 1.5L8 5M11 6h9M4 12l1.5 1.5L8 11M11 12h9M4 18l1.5 1.5L8 17M11 18h9"/>',
        'user-cog'  => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a7 7 0 0 1 12-4.9M17 12v2M17 18v2M14 16h2M18 16h2M15 14l1.4 1.4M18.6 17.6 20 19M20 14l-1.4 1.4M16.4 17.6 15 19"/>',
        'lightning' => '<path d="m13 2-3 8h6l-5 12 1-9H7z"/>',
        'copy'      => '<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
        'up'        => '<path d="M12 19V5M5 12l7-7 7 7"/>',
        'down-circle' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v10M8 13l4 4 4-4"/>',
        'up-circle' => '<circle cx="12" cy="12" r="9"/><path d="M12 17V7M8 11l4-4 4 4"/>',
        'gauge'     => '<path d="M3 13a9 9 0 1 1 18 0"/><path d="M5 18h14M12 13l4-4"/><circle cx="12" cy="13" r="1"/>',
        'deposit'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h7M8 17h4M17 15v6M14 18h6"/>',
        'cash'      => '<rect x="2" y="6" width="20" height="12" rx="1"/><circle cx="12" cy="12" r="3"/><path d="M5 9h1M18 15h1"/>',
        'logout'    => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h5a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4h-5"/>',
        'down'      => '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>',
        'check'     => '<path d="M20 6 9 17l-5-5"/>',
        'layers'    => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>',
        'coins'     => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/>',
        'heart'     => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'grad'      => '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'mail'      => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'phone'     => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'pin'       => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'x'         => '<path d="M18 6 6 18M6 6l12 12"/>',
        'eye'       => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'tree'      => '<circle cx="12" cy="5" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="12" cy="19" r="2"/><circle cx="19" cy="19" r="2"/><path d="M12 7v10M12 12H5v5M12 12h7v5"/>',
        'refresh'   => '<path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M3 21v-5h5"/>',
        'alert'     => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
        'server'    => '<rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/><path d="M6 7h.01M6 17h.01"/>',
        'pen'       => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'compass'   => '<circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-2.12 6.36-6.36 2.12 2.12-6.36z"/>',
    ];
    $inner = $p[$name] ?? $p['check'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}
