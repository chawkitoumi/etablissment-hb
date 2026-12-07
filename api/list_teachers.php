<?php
// api/teachers.php  (à renommer en list_teachers.php si nécessaire)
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
            [$where, $params] = schoolScope('t.school_id');

            $sql = "SELECT t.id AS profile_id, t.user_id, t.school_id,
                           t.specialite, t.matricule,
                           u.nom, u.prenom, u.email, u.telephone, u.statut
                    FROM teachers t
                    JOIN users u ON t.user_id = u.id
                    WHERE t.deleted_at IS NULL AND u.deleted_at IS NULL $where";

            if (isset($_GET['id'])) {
                $sql .= " AND t.id = ?";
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
                                       VALUES (?, ?, ?, ?, 'ENSEIGNANT', 'ACTIF', ?, ?)");
            $tmpPwd = genererMotDePasseTemporaire();
            $stmtUser->execute([
                $input['nom'], $input['prenom'] ?? '', $input['email'],
                password_hash($tmpPwd, PASSWORD_DEFAULT),
                $input['telephone'] ?? null, $schoolId
            ]);
            $userId = (int)$pdo->lastInsertId();

            // Créer profil teacher
            $stmtT = $pdo->prepare("INSERT INTO teachers (school_id, user_id, specialite, matricule) VALUES (?, ?, ?, ?)");
            $stmtT->execute([
                $schoolId, $userId,
                $input['specialite'] ?? 'Généraliste',
                matriculeUnique($pdo, 'teachers', 'ENS')
            ]);

            $pdo->commit();
            } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
            notifyUser($pdo, $userId, 'Votre compte a été créé', 'Bienvenue sur la plateforme',
                '<p>Un compte vient d\'être créé pour vous par l\'administration. Utilisez le mot de passe temporaire ci-dessous puis <strong>changez-le dès votre première connexion</strong>.</p>',
                ['Identifiant' => (string)$input['email'], 'Mot de passe temporaire' => $tmpPwd], 'Me connecter', '/pages/welcome.php', 'welcome', true);
            jsonOut(['success' => true, 'message' => 'Enseignant ajouté. Mot de passe temporaire : ' . $tmpPwd, 'id' => $userId, 'school_id' => $schoolId, 'temp_password' => $tmpPwd]);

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

            // Vérifier appartenance
            [$where, $params] = schoolScope('school_id');
            $params[] = $profileId;
            $stmt = $pdo->prepare("SELECT id, school_id FROM teachers WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                jsonOut(['success' => false, 'error' => 'Enseignant introuvable ou non autorisé.'], 404);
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

            // Mise à jour teachers
            $stmtT = $pdo->prepare("UPDATE teachers SET specialite = ? WHERE id = ? AND school_id = ?");
            $stmtT->execute([
                $input['specialite'] ?? 'Généraliste',
                $profileId,
                $existing['school_id']
            ]);

            jsonOut(['success' => true, 'message' => 'Enseignant modifié.']);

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
            $stmt = $pdo->prepare("SELECT user_id FROM teachers WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $t = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$t) {
                jsonOut(['success' => false, 'error' => 'Enseignant introuvable ou non autorisé.'], 404);
            }

            $pdo->prepare("UPDATE teachers SET deleted_at = NOW() WHERE id = ?")->execute([$profileId]);
            if (!empty($t['user_id'])) {
                $pdo->prepare("UPDATE users SET deleted_at = NOW() WHERE id = ?")->execute([$t['user_id']]);
            }

            jsonOut(['success' => true, 'message' => 'Enseignant supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/teachers.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}