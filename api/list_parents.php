<?php
// api/list_parents.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {

        // ==========================================
        // 1. LISTER (GET)
        // ==========================================
        case 'GET':
            [$where, $params] = schoolScope('p.school_id');

            $sql = "SELECT p.id AS profile_id, p.user_id, p.school_id,
                           p.lien_parente, p.telephone AS parent_telephone,
                           u.nom, u.prenom, u.email, u.telephone, u.statut
                    FROM parents p
                    JOIN users u ON p.user_id = u.id
                    WHERE p.deleted_at IS NULL AND u.deleted_at IS NULL $where";

            if (isset($_GET['id'])) {
                $sql .= " AND p.id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge($params, [(int)$_GET['id']]));
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
                exit;
            }

            $sql .= " ORDER BY u.nom ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        // ==========================================
        // 2. AJOUTER (POST)
        // ==========================================
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];

            if (empty($input['nom']) || empty($input['email'])) {
                jsonOut(['success' => false, 'error' => 'Nom et Email obligatoires.'], 400);
            }

            $schoolId = resolveSchoolId($input);

            if ($schoolId === null) {
                jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);
            }

            // Unicité email
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$input['email']]);
            if ($check->fetch()) {
                jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé.'], 409);
            }

            $pdo->beginTransaction();
            try {
            // Créer user
            $stmtUser = $pdo->prepare("INSERT INTO users (nom, prenom, email, password, role, statut, telephone, school_id)
                                       VALUES (?, ?, ?, ?, 'PARENT', 'ACTIF', ?, ?)");
            $tmpPwd = genererMotDePasseTemporaire();
            $stmtUser->execute([
                $input['nom'], $input['prenom'] ?? '', $input['email'],
                password_hash($tmpPwd, PASSWORD_DEFAULT),
                $input['telephone'] ?? null, $schoolId
            ]);
            $userId = (int)$pdo->lastInsertId();

            // Créer profil parent
            $stmtP = $pdo->prepare("INSERT INTO parents (school_id, user_id, telephone, lien_parente) VALUES (?, ?, ?, ?)");
            $stmtP->execute([
                $schoolId, $userId,
                $input['telephone'] ?? null,
                $input['lien_parente'] ?? 'TUTEUR'
            ]);

            $pdo->commit();
            } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
            notifyUser($pdo, $userId, 'Votre compte a été créé', 'Bienvenue sur la plateforme',
                '<p>Un compte vient d\'être créé pour vous par l\'administration. Utilisez le mot de passe temporaire ci-dessous puis <strong>changez-le dès votre première connexion</strong>.</p>',
                ['Identifiant' => (string)$input['email'], 'Mot de passe temporaire' => $tmpPwd], 'Me connecter', '/pages/welcome.php', 'welcome', true);
            jsonOut(['success' => true, 'message' => 'Parent ajouté. Mot de passe temporaire : ' . $tmpPwd, 'id' => $userId, 'school_id' => $schoolId, 'temp_password' => $tmpPwd]);

        // ==========================================
        // 3. MODIFIER (PUT)
        // ==========================================
        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];

            if (empty($input['profile_id']) || empty($input['user_id'])) {
                jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            }

            $profileId = (int)$input['profile_id'];
            $userId    = (int)$input['user_id'];

            [$where, $params] = schoolScope('school_id');
            $params[] = $profileId;
            $stmt = $pdo->prepare("SELECT id, school_id FROM parents WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                jsonOut(['success' => false, 'error' => 'Parent introuvable ou non autorisé.'], 404);
            }

            // Unicité email
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
            $check->execute([$input['email'], $userId]);
            if ($check->fetch()) {
                jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé.'], 409);
            }

            // Mise à jour users
            $stmtUser = $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ? WHERE id = ?");
            $stmtUser->execute([
                $input['nom'], $input['prenom'], $input['email'],
                $input['telephone'] ?? null, $userId
            ]);

            // Mise à jour parents
            $stmtP = $pdo->prepare("UPDATE parents SET lien_parente = ?, telephone = ? WHERE id = ? AND school_id = ?");
            $stmtP->execute([
                $input['lien_parente'] ?? 'TUTEUR',
                $input['telephone'] ?? null,
                $profileId,
                $existing['school_id']
            ]);

            jsonOut(['success' => true, 'message' => 'Parent modifié.']);

        // ==========================================
        // 4. SUPPRIMER (DELETE)
        // ==========================================
        case 'DELETE':
            if (!isset($_GET['id'])) {
                jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            }
            $profileId = (int)$_GET['id'];

            [$where, $params] = schoolScope('school_id');
            $params[] = $profileId;
            $stmt = $pdo->prepare("SELECT user_id FROM parents WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$p) {
                jsonOut(['success' => false, 'error' => 'Parent introuvable ou non autorisé.'], 404);
            }

            $pdo->prepare("UPDATE parents SET deleted_at = NOW() WHERE id = ?")->execute([$profileId]);
            if (!empty($p['user_id'])) {
                $pdo->prepare("UPDATE users SET deleted_at = NOW() WHERE id = ?")->execute([$p['user_id']]);
            }

            jsonOut(['success' => true, 'message' => 'Parent supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/list_parents.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}