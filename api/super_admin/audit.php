<?php
// api/super_admin/audit.php?action=list&limit=100[&q=&school_id=] — journal d'audit global (SUPER_ADMIN)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

protegerApi('SUPER_ADMIN');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonOut(['success' => false, 'error' => 'Méthode non autorisée'], 405);

try {
    $limit = max(1, min(500, (int)($_GET['limit'] ?? 100)));
    $sql = "SELECT a.id, a.school_id, sc.name AS school_name, a.user_id, a.user_nom AS user_name, a.user_role, a.action, a.entity, a.entity_id,
                   a.description, a.ip_address, a.created_at
            FROM audit_logs a LEFT JOIN schools sc ON sc.id = a.school_id WHERE 1=1";
    $params = [];
    if (!empty($_GET['school_id'])) { $sql .= " AND a.school_id = ?"; $params[] = (int)$_GET['school_id']; }
    if (!empty($_GET['action_type'])) { $sql .= " AND a.action = ?"; $params[] = $_GET['action_type']; }
    $sql .= " ORDER BY a.created_at DESC, a.id DESC LIMIT $limit";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    jsonOut(['success' => true, 'data' => $st->fetchAll()]);
} catch (PDOException $e) {
    error_log('[super_admin/audit] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
