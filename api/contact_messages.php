<?php
// api/contact_messages.php — Messages reçus via le formulaire de contact du site (ADMIN)
// GET  : liste   |   PUT {id, traite}   |   DELETE ?id=
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');
$method = $_SERVER['REQUEST_METHOD'];
try {
    [$where, $params] = schoolScope('school_id');
    switch ($method) {
        case 'GET':
            $st = $pdo->prepare("SELECT id, school_id, nom, email, message, traite, created_at FROM contact_messages WHERE 1=1 $where ORDER BY traite ASC, created_at DESC LIMIT 300");
            $st->execute($params);
            echo json_encode($st->fetchAll());
            break;
        case 'PUT':
            $in = jsonInput();
            $st = $pdo->prepare("SELECT id, school_id FROM contact_messages WHERE 1=1 $where AND id = ?");
            $st->execute(array_merge($params, [(int)($in['id'] ?? 0)]));
            $r = $st->fetch();
            if (!$r) jsonOut(['success' => false, 'error' => 'Message introuvable.'], 404);
            $pdo->prepare("UPDATE contact_messages SET traite = ? WHERE id = ?")->execute([!empty($in['traite']) ? 1 : 0, (int)$r['id']]);
            jsonOut(['success' => true, 'school_id' => (int)$r['school_id'], 'message' => 'Mis à jour.']);
        case 'DELETE':
            $st = $pdo->prepare("SELECT id, school_id FROM contact_messages WHERE 1=1 $where AND id = ?");
            $st->execute(array_merge($params, [(int)($_GET['id'] ?? 0)]));
            $r = $st->fetch();
            if (!$r) jsonOut(['success' => false, 'error' => 'Message introuvable.'], 404);
            $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([(int)$r['id']]);
            jsonOut(['success' => true, 'school_id' => (int)$r['school_id'], 'message' => 'Message supprimé.']);
        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/contact_messages.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
