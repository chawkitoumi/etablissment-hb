<?php
// includes/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Protège une page HTML (redirige vers login si non connecté)
 * $role peut être :
 *   - null          => tout utilisateur connecté
 *   - 'ADMIN'       => ADMIN ou SUPER_ADMIN
 *   - 'SUPER_ADMIN' => SUPER_ADMIN uniquement
 *   - autre rôle    => ce rôle uniquement (+ SUPER_ADMIN toujours autorisé)
 */
function protegerPage(?string $role = null): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: /pages/welcome.php');
        exit;
    }

    $currentRole = $_SESSION['role'] ?? '';
    if ($currentRole === 'SUPER_ADMIN') {
        return;
    }

    if ($role !== null) {
        if ($role === 'ADMIN' && $currentRole === 'ADMIN') {
            return;
        }
        if ($currentRole !== $role) {
            http_response_code(403);
            exit('Accès interdit — rôle requis : ' . htmlspecialchars($role));
        }
    }
}

/**
 * Protège une API (renvoie du JSON si non connecté)
 */
function protegerApi(?string $role = null): void {
    header('Content-Type: application/json; charset=utf-8');
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Non authentifié']);
        exit;
    }

    $currentRole = $_SESSION['role'] ?? '';

    if ($currentRole === 'SUPER_ADMIN') {
        return;
    }

    if ($role !== null) {
        if ($role === 'ADMIN' && $currentRole === 'ADMIN') {
            return;
        }
        if ($currentRole !== $role) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Accès interdit']);
            exit;
        }
    }
}

/**
 * École principale de l'utilisateur connecté (null pour SUPER_ADMIN)
 */
function currentSchoolId(): ?int {
    $id = $_SESSION['school_id'] ?? null;
    return $id === null ? null : (int)$id;
}

/**
 * Vrai si l'utilisateur connecté est SUPER_ADMIN
 */
function isSuperAdmin(): bool {
    return ($_SESSION['role'] ?? '') === 'SUPER_ADMIN';
}

/**
 * Liste des écoles que l'utilisateur connecté a le droit de gérer.
 * - SUPER_ADMIN : tableau vide (= aucune restriction, à traiter via isSuperAdmin())
 * - ADMIN       : $_SESSION['school_ids'] (chargé au login depuis admin_schools)
 */
function allowedSchoolIds(): array {
    if (isSuperAdmin()) {
        return [];
    }
    $ids = $_SESSION['school_ids'] ?? [];
    if (empty($ids) && currentSchoolId() !== null) {
        $ids = [currentSchoolId()]; // compatibilité ancienne session
    }
    return array_values(array_unique(array_map('intval', $ids)));
}

/**
 * Construit une clause SQL de filtre par école (paramètres POSITIONNELS uniquement).
 * Utilisation :
 *   [$where, $params] = schoolScope('u.school_id');
 *   $sql = "SELECT * FROM users u WHERE 1=1 $where";
 *   $stmt->execute($params);
 *
 * SUPER_ADMIN : ['', []]  (aucun filtre)
 * ADMIN       : [' AND col IN (?,?)', [1, 2]]
 */
function schoolScope(string $column = 'school_id'): array {
    if (isSuperAdmin()) {
        return ['', []];
    }
    $ids = allowedSchoolIds();
    if (empty($ids)) {
        return [' AND 1 = 0', []]; // admin sans école : ne voit rien
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    return [" AND $column IN ($in)", $ids];
}

/**
 * Récupère les données JSON envoyées en POST/PUT
 */
function jsonInput(): array {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/**
 * Renvoie une réponse JSON et arrête le script
 */
function jsonOut(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}
function jsonSuccess(array $payload, int $status = 200): void {
    jsonOut(array_merge(['success' => true], $payload), $status);
}       