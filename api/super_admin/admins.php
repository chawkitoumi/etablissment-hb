<?php
// api/super_admin/admins.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/mailer.php';

protegerApi('SUPER_ADMIN');

$method = $_SERVER['REQUEST_METHOD'];
$b = jsonInput();
$action = $_GET['action'] ?? $b['action'] ?? '';

try {

    if ($method === 'GET' && ($action === '' || $action === 'list')) {
        $sql = "
            SELECT u.id, u.school_id, u.nom, u.prenom, u.email, u.telephone, u.statut,
                   s.name AS school_name, u.last_login,
                   (SELECT GROUP_CONCAT(sc2.name ORDER BY sc2.name SEPARATOR ', ') FROM admin_schools a2
                    JOIN schools sc2 ON sc2.id = a2.school_id AND sc2.deleted_at IS NULL WHERE a2.admin_id = u.id) AS schools_names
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
            'schools_names' => $r['schools_names'],
            'last_login'  => $r['last_login'],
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

            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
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

            // Mot de passe hashé
            $stmt = $pdo->prepare("
                INSERT INTO users (nom, prenom, email, password, role, statut, telephone, school_id)
                VALUES (?, ?, ?, ?, 'ADMIN', 'ACTIF', ?, ?)
            ");
            $stmt->execute([$nom, $prenom, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $schoolId]);
            $newId = (int)$pdo->lastInsertId();
            if ($schoolId !== null) {
                $pdo->prepare("INSERT INTO admin_schools (admin_id, school_id, is_primary) VALUES (?, ?, 1)")->execute([$newId, $schoolId]);
            }
            if (!empty($b['send_invite'])) {
                notifyUser($pdo, $newId, 'Votre compte administrateur a été créé', 'Bienvenue sur la plateforme',
                    '<p>Un compte administrateur vient d\'être créé pour vous. Connectez-vous avec les identifiants ci-dessous et changez votre mot de passe.</p>',
                    ['Identifiant' => $email, 'Mot de passe' => $password], 'Me connecter', '/pages/welcome.php', 'welcome', true);
            }
            jsonOut(['success' => true, 'message' => 'Administrateur créé', 'data' => ['id' => $newId]]);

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

            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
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

            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET school_id = ? WHERE id = ? AND role='ADMIN'")->execute([$schoolId, $adminId]);
            $pdo->prepare("UPDATE admin_schools SET is_primary = 0 WHERE admin_id = ?")->execute([$adminId]);
            if ($schoolId !== null) {   // l'école choisie devient l'école principale ; les autres restent accessibles
                $pdo->prepare("INSERT INTO admin_schools (admin_id, school_id, is_primary) VALUES (?, ?, 1)
                               ON DUPLICATE KEY UPDATE is_primary = 1")->execute([$adminId, $schoolId]);
            }
            $pdo->commit();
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
            $pdo->prepare("DELETE FROM admin_schools WHERE admin_id = ?")->execute([$id]);
            jsonOut(['success' => true, 'message' => 'Administrateur supprimé']);

        default:
            jsonOut(['success' => false, 'error' => 'Action inconnue : ' . $action], 400);
    }

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[super_admin/admins] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur serveur.'], 500);
}