<?php
// api/audit_logs.php — Journal des actions (lecture seule)
// GET ?q=&action=&entity=&role=&user_id=&date_from=&date_to=&limit=&offset=
// GET ?stats=1 : compteurs par action / par utilisateur (30 derniers jours)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonOut(['success' => false, 'error' => 'Le journal est en lecture seule.'], 405);
}

try {
    [$where, $params] = schoolScope('school_id');
    // Un admin d'école ne voit pas les actions du super administrateur
    if (!isSuperAdmin()) $where .= " AND (user_role IS NULL OR user_role <> 'SUPER_ADMIN')";

    if (isset($_GET['stats'])) {
        $st = $pdo->prepare("SELECT action, COUNT(*) AS n FROM audit_logs
                             WHERE 1=1 $where AND created_at >= (NOW() - INTERVAL 30 DAY) GROUP BY action ORDER BY n DESC");
        $st->execute($params);
        $parAction = $st->fetchAll();
        $st = $pdo->prepare("SELECT COALESCE(user_nom,'Système') AS user_nom, COUNT(*) AS n FROM audit_logs
                             WHERE 1=1 $where AND created_at >= (NOW() - INTERVAL 30 DAY) GROUP BY user_id, user_nom ORDER BY n DESC LIMIT 5");
        $st->execute($params);
        jsonOut(['success' => true, 'par_action' => $parAction, 'top_users' => $st->fetchAll()]);
    }

    if (!empty($_GET['q'])) {
        $where .= " AND (description LIKE ? OR user_nom LIKE ? OR entity LIKE ?)";
        $like = '%' . $_GET['q'] . '%';
        array_push($params, $like, $like, $like);
    }
    if (!empty($_GET['action'])) { $where .= " AND action = ?";    $params[] = $_GET['action']; }
    if (!empty($_GET['entity'])) { $where .= " AND entity = ?";    $params[] = $_GET['entity']; }
    if (!empty($_GET['role']))   { $where .= " AND user_role = ?"; $params[] = $_GET['role']; }
    if (!empty($_GET['user_id'])){ $where .= " AND user_id = ?";   $params[] = (int)$_GET['user_id']; }
    if (!empty($_GET['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from'])) {
        $where .= " AND created_at >= ?"; $params[] = $_GET['date_from'] . ' 00:00:00';
    }
    if (!empty($_GET['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to'])) {
        $where .= " AND created_at <= ?"; $params[] = $_GET['date_to'] . ' 23:59:59';
    }

    $limit  = min(200, max(1, (int)($_GET['limit'] ?? 50)));
    $offset = max(0, (int)($_GET['offset'] ?? 0));

    $c = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE 1=1 $where");
    $c->execute($params);
    $total = (int)$c->fetchColumn();

    $st = $pdo->prepare("SELECT id, school_id, user_id, user_nom, user_role, action, entity, entity_id,
                                description, details, ip_address, created_at
                         FROM audit_logs WHERE 1=1 $where
                         ORDER BY id DESC LIMIT $limit OFFSET $offset");
    $st->execute($params);
    jsonOut(['success' => true, 'total' => $total, 'rows' => $st->fetchAll()]);
} catch (PDOException $e) {
    error_log('[api/audit_logs.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
