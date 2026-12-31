<?php
// api/super_admin/schools.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$b = jsonInput();
$action = $_GET['action'] ?? $b['action'] ?? '';

// Seule la liste minimale 'public_list' (formulaire d'inscription) est publique.
// Toutes les autres actions, y compris 'list', sont réservées au SUPER_ADMIN.
$isPublicList = ($method === 'GET' && $action === 'public_list');
if (!$isPublicList) {
    protegerApi('SUPER_ADMIN');
}

try {

    // GET public_list : champs minimaux, uniquement les écoles ACTIVE
    if ($method === 'GET' && $action === 'public_list') {
        $rows = $pdo->query("
            SELECT id, name, code
            FROM schools
            WHERE status = 'ACTIVE'
              AND deleted_at IS NULL
            ORDER BY name ASC
        ")->fetchAll();

        $out = array_map(fn($r) => [
            'id'   => (int)$r['id'],
            'name' => $r['name'],
            'code' => $r['code'],
        ], $rows);

        jsonOut(['success' => true, 'data' => $out]);
    }

    // GET list : vue complète SUPER_ADMIN (écoles ACTIVE et SUSPENDED, hors supprimées)
    if ($method === 'GET' && ($action === '' || $action === 'list')) {
        $rows = $pdo->query("
            SELECT id, name, code, email, phone, address, status, created_at
            FROM schools
            WHERE deleted_at IS NULL
            ORDER BY name ASC
        ")->fetchAll();

        jsonOut(['success' => true, 'data' => $rows]);
    }

    if ($method !== 'POST') {
        jsonOut(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }

    switch ($action) {

        case 'create':
            $name = trim($b['name'] ?? '');
            $code = trim($b['code'] ?? '');
            if ($name === '' || $code === '') {
                jsonOut(['success' => false, 'error' => 'Nom et code requis'], 400);
            }
            $stmt = $pdo->prepare("SELECT id FROM schools WHERE code = ? AND deleted_at IS NULL");
            $stmt->execute([$code]);
            if ($stmt->fetch()) {
                jsonOut(['success' => false, 'error' => 'Ce code est déjà utilisé'], 409);
            }
            $stmt = $pdo->prepare("
                INSERT INTO schools (name, code, email, phone, address, status)
                VALUES (?, ?, ?, ?, ?, 'ACTIVE')
            ");
            $stmt->execute([
                $name, $code,
                !empty($b['email'])   ? trim($b['email'])   : null,
                !empty($b['phone'])   ? trim($b['phone'])   : null,
                !empty($b['address']) ? trim($b['address']) : null,
            ]);
            jsonOut(['success' => true, 'message' => 'École créée',
                     'data' => ['id' => (int)$pdo->lastInsertId()]]);

        case 'update':
            $id = (int)($b['id'] ?? 0);
            if (!$id) jsonOut(['success' => false, 'error' => 'ID manquant'], 400);
            $stmt = $pdo->prepare("SELECT id FROM schools WHERE id = ? AND deleted_at IS NULL");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'École introuvable'], 404);

            $stmt = $pdo->prepare("
                UPDATE schools SET name=?, email=?, phone=?, address=? WHERE id = ? AND deleted_at IS NULL
            ");
            $stmt->execute([
                trim($b['name'] ?? ''),
                !empty($b['email'])   ? trim($b['email'])   : null,
                !empty($b['phone'])   ? trim($b['phone'])   : null,
                !empty($b['address']) ? trim($b['address']) : null,
                $id,
            ]);
            jsonOut(['success' => true, 'message' => 'École modifiée']);

        case 'toggle':
            $id = (int)($b['school_id'] ?? 0);
            if (!$id) jsonOut(['success' => false, 'error' => 'ID manquant'], 400);
            $stmt = $pdo->prepare("SELECT status FROM schools WHERE id = ? AND deleted_at IS NULL");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) jsonOut(['success' => false, 'error' => 'École introuvable'], 404);
            $new = ($row['status'] === 'ACTIVE') ? 'SUSPENDED' : 'ACTIVE';
            $pdo->prepare("UPDATE schools SET status = ? WHERE id = ? AND deleted_at IS NULL")
                ->execute([$new, $id]);
            jsonOut(['success' => true, 'message' => 'Statut mis à jour', 'data' => ['status' => $new]]);

        case 'delete':
            $id = (int)($b['school_id'] ?? 0);
            if (!$id) jsonOut(['success' => false, 'error' => 'ID manquant'], 400);
            $stmt = $pdo->prepare("SELECT id FROM schools WHERE id = ? AND deleted_at IS NULL");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'École introuvable'], 404);

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE school_id = ? AND deleted_at IS NULL");
            $stmt->execute([$id]);
            $count = (int)$stmt->fetchColumn();

            if ($count > 0 && empty($b['force'])) {
                jsonOut([
                    'success' => false,
                    'error'   => "Cette école a $count utilisateur(s) affecté(s). Désaffectez-les ou passez force=true.",
                    'data'    => ['admins_count' => $count],
                ], 409);
            }

            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE users SET school_id = NULL WHERE school_id = ?")->execute([$id]);
                $pdo->prepare("UPDATE schools SET deleted_at = NOW(), status='SUSPENDED' WHERE id = ?")->execute([$id]);
                $pdo->commit();
            } catch (Throwable $ex) {
                $pdo->rollBack();
                throw $ex;
            }
            jsonOut(['success' => true, 'message' => 'École supprimée (les utilisateurs ont été désaffectés)']);

        default:
            jsonOut(['success' => false, 'error' => 'Action inconnue : ' . $action], 400);
    }

} catch (PDOException $e) {
    jsonOut(['success' => false, 'error' => 'Erreur base de données : ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()], 500);
}