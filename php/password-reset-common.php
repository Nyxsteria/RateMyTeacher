<?php

declare(strict_types=1);

/** Create the token store on first use; tokens are stored only as SHA-256 hashes. */
function ensurePasswordResetTable(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS password_reset_tokens (
            user_id INT NOT NULL PRIMARY KEY,
            token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY password_reset_token_hash_unique (token_hash),
            KEY password_reset_expiry_idx (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

/** Return a validated public base URL configured by the site operator. */
function passwordResetBaseUrl(): ?string
{
    $configured = trim((string) getenv('APP_BASE_URL'));
    $parts = $configured !== '' ? parse_url($configured) : false;
    if (!is_array($parts) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['https', 'http'], true)
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
        || isset($parts['query']) || isset($parts['fragment'])) {
        return null;
    }

    return rtrim($configured, '/');
}
