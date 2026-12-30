<?php
/** Shared Family Portal logic (used by /portal and /admin). */

const PORTAL_DOC_DIR   = __DIR__ . '/../data/portal-docs'; // inside data/ — never web-accessible
const PORTAL_DOC_MAX   = 20 * 1024 * 1024;
const INVITE_DAYS      = 7;

const PORTAL_ROLES = ['beneficiary' => 'Beneficiary', 'trustee' => 'Trustee', 'protector' => 'Protector'];

const REQUEST_PURPOSES = [
    'education'   => 'Education',
    'health'      => 'Health & medical',
    'housing'     => 'Housing',
    'maintenance' => 'Maintenance & support',
    'business'    => 'Starting a business',
    'other'       => 'Other',
];

const REQUEST_STATUSES = [
    'submitted'    => 'Submitted',
    'under_review' => 'Under review',
    'more_info'    => 'More information needed',
    'approved'     => 'Approved',
    'declined'     => 'Declined',
];

const DOC_TYPES = [
    'application/pdf' => 'pdf',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    'application/msword' => 'doc',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'text/plain' => 'txt',
];

/** Trustees and protectors see trustee-only material. */
function member_is_fiduciary(array $m): bool
{
    return in_array($m['role'], ['trustee', 'protector'], true);
}

/** SQL fragment + args restricting documents to what a member may see. */
function documents_visible_sql(array $m): array
{
    if (member_is_fiduciary($m)) {
        return ["(d.visibility IN ('all','trustees') OR EXISTS (SELECT 1 FROM document_members dm WHERE dm.document_id = d.id AND dm.member_id = ?))", [$m['id']]];
    }
    return ["(d.visibility = 'all' OR EXISTS (SELECT 1 FROM document_members dm WHERE dm.document_id = d.id AND dm.member_id = ?))", [$m['id']]];
}

function announcements_visible_sql(array $m): string
{
    return member_is_fiduciary($m) ? "published = 1" : "published = 1 AND visibility = 'all'";
}

/** Store an uploaded document privately. Returns [stored name, original name, mime, size]. */
function store_document_upload(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Choose a file to upload.');
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('The file could not be uploaded. Please try again.');
    }
    if ($f['size'] > PORTAL_DOC_MAX) {
        throw new RuntimeException('Files must be 20 MB or smaller.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    if (!isset(DOC_TYPES[$mime])) {
        throw new RuntimeException('Allowed file types: PDF, Word, Excel, JPG, PNG or plain text.');
    }
    if (!is_dir(PORTAL_DOC_DIR) && !mkdir(PORTAL_DOC_DIR, 0750, true)) {
        throw new RuntimeException('The document folder is not writable.');
    }
    $stored = bin2hex(random_bytes(16)) . '.' . DOC_TYPES[$mime];
    if (!move_uploaded_file($f['tmp_name'], PORTAL_DOC_DIR . '/' . $stored)) {
        throw new RuntimeException('The file could not be saved.');
    }
    $orig = preg_replace('/[^\w.\- ()]+/u', '_', basename((string) $f['name'])) ?: ('document.' . DOC_TYPES[$mime]);
    return [$stored, mb_substr($orig, 0, 200), $mime, (int) $f['size']];
}

function document_path(string $stored): ?string
{
    if (!preg_match('/^[a-f0-9]{32}\.[a-z]{3,4}$/', $stored)) {
        return null;
    }
    $p = PORTAL_DOC_DIR . '/' . $stored;
    return is_file($p) ? $p : null;
}

/** Send a stored document to the browser as a download. */
function send_document(array $doc): never
{
    $path = document_path($doc['file_name']);
    if (!$path) {
        http_response_code(404);
        exit('File not found.');
    }
    $inline = in_array($doc['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true);
    header('Content-Type: ' . $doc['mime']);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
    $name = str_replace(['"', "\r", "\n"], '', $doc['original_name']);
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode($doc['original_name']));
    readfile($path);
    exit;
}

/** Create a new one-time invite link for a member. Returns the full URL (shown once). */
function create_member_invite(int $memberId): string
{
    $token = bin2hex(random_bytes(24));
    db()->prepare('UPDATE members SET invite_hash = ?, invite_expires = (NOW() + INTERVAL ' . INVITE_DAYS . ' DAY) WHERE id = ?')
        ->execute([hash('sha256', $token), $memberId]);
    return absolute_url('portal/welcome.php?token=' . $token);
}

function fmt_size(int $bytes): string
{
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
}

function fmt_money(?string $amount, string $currency): string
{
    if ($amount === null || $amount === '') {
        return '—';
    }
    return ($currency === 'NGN' ? '₦' : '$') . number_format((float) $amount, 2);
}

function request_badge(string $s): string
{
    $cls = ['submitted' => 'new', 'under_review' => 'contacted', 'more_info' => 'warn', 'approved' => 'closed', 'declined' => 'spam'][$s] ?? 'spam';
    return '<span class="badge badge-' . $cls . '">' . e(REQUEST_STATUSES[$s] ?? $s) . '</span>';
}
