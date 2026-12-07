<?php
// api/super_admin/schools.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$b = jsonInput();

function licensePlan($v): ?string { return in_array($v, ['STANDARD', 'PREMIUM', 'ENTERPRISE'], true) ? $v : null; }
function dateOuNull($v): ?string { return (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}/', $v)) ? substr($v, 0, 10) : null; }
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
            SELECT sc.id, sc.name, sc.code, sc.email, sc.phone, sc.address, sc.status, sc.created_at,
                   sc.zone, sc.license_plan, sc.license_start, sc.license_expiry, sc.student_quota,
                   (SELECT COUNT(*) FROM students s WHERE s.school_id = sc.id AND s.deleted_at IS NULL AND s.statut = 'ACTIF') AS student_count,
                   (SELECT COUNT(*) FROM teachers t WHERE t.school_id = sc.id AND t.deleted_at IS NULL) AS teacher_count,
                   (SELECT COUNT(*) FROM school_classes c WHERE c.school_id = sc.id AND c.deleted_at IS NULL) AS class_count,
                   (SELECT COUNT(*) FROM users u WHERE u.role = 'ADMIN' AND u.deleted_at IS NULL
                       AND (u.school_id = sc.id OR u.id IN (SELECT a.admin_id FROM admin_schools a WHERE a.school_id = sc.id))) AS admin_count,
                   (SELECT ROUND(AVG(b.moyenne_generale), 2) FROM bulletins b WHERE b.school_id = sc.id AND b.moyenne_generale IS NOT NULL) AS moyenne,
                   (SELECT COALESCE(SUM(p.montant), 0) FROM payments p WHERE p.school_id = sc.id AND p.statut = 'VALIDE' AND p.deleted_at IS NULL) AS revenus
            FROM schools sc
            WHERE sc.deleted_at IS NULL
            ORDER BY sc.name ASC
        ")->fetchAll();
        foreach ($rows as &$r) {
            foreach (['student_count', 'teacher_count', 'class_count', 'admin_count', 'student_quota'] as $k) $r[$k] = (int)$r[$k];
            $r['moyenne'] = $r['moyenne'] !== null ? (float)$r['moyenne'] : null;
            $r['revenus'] = (float)$r['revenus'];
        }
        unset($r);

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
            $stmt = $pdo->prepare("SELECT id FROM schools WHERE code = ?");
            $stmt->execute([$code]);
            if ($stmt->fetch()) {
                jsonOut(['success' => false, 'error' => 'Ce code est déjà utilisé'], 409);
            }
            $stmt = $pdo->prepare("
                INSERT INTO schools (name, code, email, phone, address, zone, license_plan, license_start, license_expiry, student_quota, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, 'ACTIVE')
            ");
            $stmt->execute([
                $name, $code,
                !empty($b['email'])   ? trim($b['email'])   : null,
                !empty($b['phone'])   ? trim($b['phone'])   : null,
                !empty($b['address']) ? trim($b['address']) : null,
                !empty($b['zone'])    ? trim($b['zone'])    : null,
                licensePlan($b['license_plan'] ?? null),
                dateOuNull($b['license_expiry'] ?? null),
                max(0, (int)($b['student_quota'] ?? 0)),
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
                UPDATE schools SET name=?, email=?, phone=?, address=?, zone=?, license_plan=?, license_expiry=?, student_quota=?
                WHERE id = ? AND deleted_at IS NULL
            ");
            $stmt->execute([
                trim($b['name'] ?? ''),
                !empty($b['email'])   ? trim($b['email'])   : null,
                !empty($b['phone'])   ? trim($b['phone'])   : null,
                !empty($b['address']) ? trim($b['address']) : null,
                !empty($b['zone'])    ? trim($b['zone'])    : null,
                licensePlan($b['license_plan'] ?? null),
                dateOuNull($b['license_expiry'] ?? null),
                max(0, (int)($b['student_quota'] ?? 0)),
                $id,
            ]);
            jsonOut(['success' => true, 'message' => 'École modifiée']);

        case 'update_license':
            $id = (int)($b['school_id'] ?? 0);
            if (!$id) jsonOut(['success' => false, 'error' => 'ID manquant'], 400);
            $stmt = $pdo->prepare("SELECT id FROM schools WHERE id = ? AND deleted_at IS NULL");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'École introuvable'], 404);
            $debut = dateOuNull($b['license_start'] ?? null); $fin = dateOuNull($b['license_expiry'] ?? null);
            if ($debut && $fin && $fin < $debut) jsonOut(['success' => false, 'error' => "La date de fin doit être après la date de début"], 400);
            $pdo->prepare("UPDATE schools SET license_plan = ?, license_start = ?, license_expiry = ?, student_quota = ? WHERE id = ?")
                ->execute([licensePlan($b['license_plan'] ?? null), $debut, $fin, max(0, (int)($b['student_quota'] ?? 0)), $id]);
            jsonOut(['success' => true, 'message' => 'Licence mise à jour']);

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