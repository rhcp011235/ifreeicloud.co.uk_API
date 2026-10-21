<?php
declare(strict_types=1);

function require_login(bool $json = false): void
{
    session_start();
    if (!isset($_SESSION['user'])) {
        if ($json) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Please sign in again.']);
        } else {
            header('Location: index.php');
        }
        exit;
    }
}

function escape_html(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
