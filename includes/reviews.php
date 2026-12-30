<?php
declare(strict_types=1);

/** Published, administrator-approved trust reviews for public pages. */
function public_trust_reviews(int $limit = 12): array
{
    if (!db_ready()) {
        return [];
    }
    $limit = max(1, min(50, $limit));
    try {
        return db()->query(
            'SELECT author_name, attribution, body, rating, created_at FROM trust_reviews WHERE published = 1 ORDER BY sort_order ASC, created_at DESC, id DESC LIMIT ' . $limit
        )->fetchAll() ?: [];
    } catch (PDOException $e) {
        return [];
    }
}
