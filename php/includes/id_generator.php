<?php
/**
 * php/includes/id_generator.php
 * -------------------------------------------------------------
 * Generates a unique account ID in xxxx-xxxx format (e.g. 7421-0038).
 * This is the user's permanent reservation ID — shown on every
 * booking confirmation, used in place of exposing their email or
 * database row number to other users (prevents ID enumeration by
 * sequential integers, which is part of Protection #4 — account
 * enumeration prevention).
 * -------------------------------------------------------------
 */

declare(strict_types=1);

function generateIdNumber(PDO $pdo): string
{
    do {
        $id = sprintf('%04d-%04d', random_int(1000, 9999), random_int(0, 9999));
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE id_number = :id');
        $stmt->execute(['id' => $id]);
        $exists = (bool)$stmt->fetchColumn();
    } while ($exists);

    return $id;
}
