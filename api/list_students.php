<?php
// api/list_students.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {

        // ==========================================
        // 1. LISTER (GET)
        // ==========================================
        case 'GET':
            [$where, $params] = schoolScope('s.school_id');

            $sql = "SELECT s.id AS profile_id, s.user_id, s.school_id,
                           s.nom, s.prenom, s.matricule, s.date_naissance, s.sexe,
                           s.class_id, c.nom AS classe_nom,
                           s.parent_id, CONCAT(pu.prenom, ' ', pu.nom) AS parent_nom,
                           u.email, u.telephone, COALESCE(u.statut, s.statut) AS statut
                    FROM students s
                    LEFT JOIN users u           ON s.user_id   = u.id
                    LEFT JOIN school_classes c  ON s.class_id  = c.id
                    LEFT JOIN parents p         ON s.parent_id = p.id
                    LEFT JOIN users pu          ON p.user_id   = pu.id
                    WHERE s.deleted_at IS NULL $where";

            if (isset($_GET['id'])) {
                $sql .= " AND s.id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge($params, [(int)$_GET['id']]));
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
                exit;
            }

            $sql .= " ORDER BY s.nom ASC";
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

            // Détermination du school_id
            $schoolId = isSuperAdmin()
                ? (!empty($input['school_id']) ? (int)$input['school_id'] : null)
                : currentSchoolId();

            if ($schoolId === null) {
                jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);
            }

            // Unicité email
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$input['email']]);
            if ($check->fetch()) {
                jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé.'], 409);
            }

            // Créer le compte user
            $tmpPwd = genererMotDePasseTemporaire();
            $password = password_hash($tmpPwd, PASSWORD_DEFAULT);
            $stmtUser = $pdo->prepare("INSERT INTO users (nom, prenom, email, password, role, statut, telephone, school_id)
                                       VALUES (?, ?, ?, ?, 'ELEVE', 'ACTIF', ?, ?)");
            $stmtUser->execute([
                $input['nom'], $input['prenom'] ?? '', $input['email'],
                $password, $input['telephone'] ?? null, $schoolId
            ]);
            $userId = (int)$pdo->lastInsertId();

            // Créer le profil student
            $stmtStu = $pdo->prepare("INSERT INTO students
                (school_id, user_id, matricule, nom, prenom, date_naissance, sexe, class_id, parent_id, statut)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIF')");
            $stmtStu->execute([
                $schoolId, $userId,
                matriculeUnique($pdo, 'students', 'ELV'),
                $input['nom'], $input['prenom'] ?? '',
                !empty($input['date_naissance']) ? $input['date_naissance'] : null,
                !empty($input['sexe']) ? $input['sexe'] : null,
                !empty($input['class_id']) ? (int)$input['class_id'] : null,
                !empty($input['parent_id']) ? (int)$input['parent_id'] : null,
            ]);

            jsonOut(['success' => true, 'message' => 'Élève ajouté. Mot de passe temporaire : ' . $tmpPwd, 'id' => $userId, 'school_id' => $schoolId, 'temp_password' => $tmpPwd]);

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

            // Vérifier que l'élève appartient bien à l'école de l'appelant
            [$where, $params] = schoolScope('school_id');
            $params[] = $profileId;
            $stmt = $pdo->prepare("SELECT id, school_id, user_id FROM students WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                jsonOut(['success' => false, 'error' => 'Élève introuvable ou non autorisé.'], 404);
            }

            // Unicité email (en excluant le user courant)
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
            $check->execute([$input['email'], $userId]);
            if ($check->fetch()) {
                jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé.'], 409);
            }

            // Mise à jour table users
            $stmtUser = $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ? WHERE id = ?");
            $stmtUser->execute([
                $input['nom'], $input['prenom'], $input['email'],
                $input['telephone'] ?? null, $userId
            ]);

            // Mise à jour table students (avec school_id en garde)
            $stmtStu = $pdo->prepare("UPDATE students
                SET class_id = ?, parent_id = ?, date_naissance = ?, sexe = ?
                WHERE id = ? AND school_id = ?");
            $stmtStu->execute([
                !empty($input['class_id']) ? (int)$input['class_id'] : null,
                !empty($input['parent_id']) ? (int)$input['parent_id'] : null,
                !empty($input['date_naissance']) ? $input['date_naissance'] : null,
                !empty($input['sexe']) ? $input['sexe'] : null,
                $profileId,
                $existing['school_id']
            ]);

            jsonOut(['success' => true, 'message' => 'Élève modifié.']);

        // ==========================================
        // 4. SUPPRIMER (DELETE)
        // ==========================================
        case 'DELETE':
            if (!isset($_GET['id'])) {
                jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            }
            $profileId = (int)$_GET['id'];

            // Vérifier appartenance
            [$where, $params] = schoolScope('school_id');
            $params[] = $profileId;
            $stmt = $pdo->prepare("SELECT user_id FROM students WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $stu = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$stu) {
                jsonOut(['success' => false, 'error' => 'Élève introuvable ou non autorisé.'], 404);
            }

            $pdo->prepare("UPDATE students SET deleted_at = NOW() WHERE id = ?")->execute([$profileId]);
            if (!empty($stu['user_id'])) {
                $pdo->prepare("UPDATE users SET deleted_at = NOW() WHERE id = ?")->execute([$stu['user_id']]);
            }

            jsonOut(['success' => true, 'message' => 'Élève supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/list_students.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}