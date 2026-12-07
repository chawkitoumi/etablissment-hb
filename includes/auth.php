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
function protegerPage($role = null): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: /pages/welcome.php');
        exit;
    }

    $currentRole = $_SESSION['role'] ?? '';
    if (!roleAutorise($currentRole, $role)) {
        http_response_code(403);
        $txt = is_array($role) ? implode(', ', $role) : (string)$role;
        exit('Accès interdit — rôle requis : ' . htmlspecialchars($txt));
    }
}

/**
 * Vrai si $currentRole est autorisé pour $role (string, tableau de rôles ou null).
 * SUPER_ADMIN est toujours autorisé. 'ADMIN' autorise ADMIN.
 */
function roleAutorise(string $currentRole, $role): bool {
    if ($currentRole === 'SUPER_ADMIN' || $role === null) return true;
    $roles = is_array($role) ? $role : [$role];
    return in_array($currentRole, $roles, true);
}

/**
 * Protège une API (renvoie du JSON si non connecté).
 * $role : null | 'ADMIN' | 'ENSEIGNANT' | ['PARENT','ELEVE'] ...
 * Active aussi le journal d'audit automatique des actions POST/PUT/DELETE.
 */
function protegerApi($role = null): void {
    header('Content-Type: application/json; charset=utf-8');
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Non authentifié']);
        exit;
    }

    if (!roleAutorise($_SESSION['role'] ?? '', $role)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Accès interdit']);
        exit;
    }

    require_once __DIR__ . '/audit.php';
    auditAutoStart();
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
 * École cible d'une création (POST).
 * - SUPER_ADMIN : school_id obligatoire dans la requête
 * - ADMIN / autres : school_id de la requête s'il est dans leur périmètre, sinon école principale
 * Renvoie null si aucune école valable (l'appelant répond 400/403).
 */
function resolveSchoolId(array $input): ?int {
    $req = !empty($input['school_id']) ? (int)$input['school_id'] : null;
    if (isSuperAdmin()) return $req;
    $allowed = allowedSchoolIds();
    if ($req !== null) return in_array($req, $allowed, true) ? $req : null;
    return currentSchoolId();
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