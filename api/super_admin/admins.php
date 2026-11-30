<?php
// api/super_admin/admins.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

protegerApi('SUPER_ADMIN');

$method = $_SERVER['REQUEST_METHOD'];
$b = jsonInput();
$action = $_GET['action'] ?? $b['action'] ?? '';

try {

    if ($method === 'GET' && ($action === '' || $action === 'list')) {
        $sql = "
            SELECT u.id, u.school_id, u.nom, u.prenom, u.email, u.telephone, u.statut,
                   s.name AS school_name
            FROM users u
            LEFT JOIN schools s ON s.id = u.school_id AND s.deleted_at IS NULL
            WHERE u.role = 'ADMIN' AND u.deleted_at IS NULL
            ORDER BY u.nom, u.prenom
        ";
        $rows = $pdo->query($sql)->fetchAll();
        $out = array_map(fn($r) => [
            'id'          => (int)$r['id'],
            'school_id'   => $r['school_id'] !== null ? (int)$r['school_id'] : null,
            'first_name'  => $r['prenom'],
            'last_name'   => $r['nom'],
            'email'       => $r['email'],
            'phone'       => $r['telephone'],
            'statut'      => $r['statut'],
            'school_name' => $r['school_name'],
        ], $rows);
        jsonOut(['success' => true, 'data' => $out]);
    }

    if ($method !== 'POST') {
        jsonOut(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }

    switch ($action) {

        case 'create':
            $prenom   = trim($b['first_name'] ?? '');
            $nom      = trim($b['last_name']  ?? '');
            $email    = strtolower(trim($b['email'] ?? ''));
            $phone    = !empty($b['phone']) ? trim($b['phone']) : null;
            $password = $b['password'] ?? '';
            $schoolId = !empty($b['school_id']) ? (int)$b['school_id'] : null;

            if ($prenom === '' || $nom === '' || $email === '')
                jsonOut(['success' => false, 'error' => 'Prénom, nom et email requis'], 400);
            if (strlen($password) < 8)
                jsonOut(['success' => false, 'error' => 'Mot de passe : 8 caractères minimum'], 400);

            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL");
            $stmt->execute([$email]);
            if ($stmt->fetch()) jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé'], 409);

            if ($schoolId !== null) {
                $stmt = $pdo->prepare("SELECT id, status FROM schools WHERE id = ? AND deleted_at IS NULL");
                $stmt->execute([$schoolId]);
                $sc = $stmt->fetch();
                if (!$sc) jsonOut(['success' => false, 'error' => 'École introuvable'], 404);
                if (($sc['status'] ?? 'ACTIVE') !== 'ACTIVE')
                    jsonOut(['success' => false, 'error' => 'Cette école est suspendue. Affectation impossible.'], 409);
            }

            // ⚠️ Mot de passe en clair — sera à hasher (password_hash) plus tard
            $stmt = $pdo->prepare("
                INSERT INTO users (nom, prenom, email, password, role, statut, telephone, school_id)
                VALUES (?, ?, ?, ?, 'ADMIN', 'ACTIF', ?, ?)
            ");
            $stmt->execute([$nom, $prenom, $email, $password, $phone, $schoolId]);
            jsonOut(['success' => true, 'message' => 'Administrateur créé',
                     'data' => ['id' => (int)$pdo->lastInsertId()]]);

        case 'update':
            $id     = (int)($b['admin_id'] ?? 0);
            $prenom = trim($b['first_name'] ?? '');
            $nom    = trim($b['last_name']  ?? '');
            $email  = strtolower(trim($b['email'] ?? ''));
            $phone  = !empty($b['phone']) ? trim($b['phone']) : null;

            if (!$id) jsonOut(['success' => false, 'error' => 'ID manquant'], 400);
            if ($prenom === '' || $nom === '' || $email === '')
                jsonOut(['success' => false, 'error' => 'Prénom, nom et email requis'], 400);

            $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role='ADMIN' AND deleted_at IS NULL");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Admin introuvable'], 404);

            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ? AND deleted_at IS NULL");
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé'], 409);

            $pdo->prepare("
                UPDATE users SET nom=?, prenom=?, email=?, telephone=?
                WHERE id = ? AND role='ADMIN' AND deleted_at IS NULL
            ")->execute([$nom, $prenom, $email, $phone, $id]);
            jsonOut(['success' => true, 'message' => 'Administrateur modifié']);

        case 'toggle':
            $id = (int)($b['admin_id'] ?? 0);
            if (!$id) jsonOut(['success' => false, 'error' => 'ID manquant'], 400);
            $stmt = $pdo->prepare("SELECT statut FROM users WHERE id = ? AND role='ADMIN' AND deleted_at IS NULL");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) jsonOut(['success' => false, 'error' => 'Admin introuvable'], 404);
            $new = ($row['statut'] === 'ACTIF') ? 'REJETE' : 'ACTIF';
            $pdo->prepare("UPDATE users SET statut = ? WHERE id = ? AND role='ADMIN' AND deleted_at IS NULL")
                ->execute([$new, $id]);
            jsonOut(['success' => true, 'message' => 'Statut administrateur mis à jour', 'data' => ['statut' => $new]]);

        case 'assign':
            $adminId  = (int)($b['admin_id'] ?? 0);
            $schoolId = !empty($b['school_id']) ? (int)$b['school_id'] : null;
            if (!$adminId) jsonOut(['success' => false, 'error' => 'Admin manquant'], 400);

            $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role='ADMIN' AND deleted_at IS NULL");
            $stmt->execute([$adminId]);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Admin introuvable'], 404);

            if ($schoolId !== null) {
                $stmt = $pdo->prepare("SELECT id, status FROM schools WHERE id = ? AND deleted_at IS NULL");
                $stmt->execute([$schoolId]);
                $school = $stmt->fetch();
                if (!$school) jsonOut(['success' => false, 'error' => 'École introuvable'], 404);
                if (($school['status'] ?? 'ACTIVE') !== 'ACTIVE')
                    jsonOut(['success' => false, 'error' => 'Cette école est suspendue. Affectation impossible.'], 409);
            }

            $pdo->prepare("UPDATE users SET school_id = ? WHERE id = ? AND role='ADMIN'")
                ->execute([$schoolId, $adminId]);
            jsonOut(['success' => true, 'message' => 'Affectation enregistrée']);

        case 'delete':
            $id = (int)($b['admin_id'] ?? 0);
            if (!$id) jsonOut(['success' => false, 'error' => 'ID manquant'], 400);
            if ($id === (int)($_SESSION['user_id'] ?? 0))
                jsonOut(['success' => false, 'error' => 'Vous ne pouvez pas supprimer votre propre compte'], 400);

            $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role='ADMIN' AND deleted_at IS NULL");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Admin introuvable'], 404);

            $pdo->prepare("
                UPDATE users SET deleted_at = NOW(), school_id = NULL
                WHERE id = ? AND role='ADMIN'
            ")->execute([$id]);
            jsonOut(['success' => true, 'message' => 'Administrateur supprimé']);

        default:
            jsonOut(['success' => false, 'error' => 'Action inconnue : ' . $action], 400);
    }

} catch (PDOException $e) {
    jsonOut(['success' => false, 'error' => 'Erreur base de données : ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()], 500);
}