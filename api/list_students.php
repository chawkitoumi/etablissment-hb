<?php
// api/list_students.php — Dossiers élèves (ADMIN)
// L'élève peut avoir un compte de connexion (email renseigné) ou seulement un dossier (enfant d'un parent).
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

/** Classe et parent doivent appartenir à l'école de l'élève. */
function verifierRattachements(PDO $pdo, array $in, int $schoolId): void {
    if (!empty($in['class_id'])) {
        $c = $pdo->prepare("SELECT 1 FROM school_classes WHERE id = ? AND school_id = ? AND deleted_at IS NULL");
        $c->execute([(int)$in['class_id'], $schoolId]);
        if (!$c->fetchColumn()) jsonOut(['success' => false, 'error' => 'Classe invalide pour cette école.'], 400);
    }
    if (!empty($in['parent_id'])) {
        $p = $pdo->prepare("SELECT 1 FROM parents WHERE id = ? AND school_id = ? AND deleted_at IS NULL");
        $p->execute([(int)$in['parent_id'], $schoolId]);
        if (!$p->fetchColumn()) jsonOut(['success' => false, 'error' => 'Parent invalide pour cette école.'], 400);
    }
}

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('s.school_id');

            $sql = "SELECT s.id AS profile_id, s.user_id, s.school_id,
                           s.nom, s.prenom, s.matricule, s.date_naissance, s.lieu_naissance, s.medical_info, s.sexe,
                           s.class_id, c.nom AS classe_nom,
                           s.parent_id, CONCAT(pu.prenom, ' ', pu.nom) AS parent_nom,
                           u.email, COALESCE(u.telephone, pu.telephone) AS telephone, COALESCE(u.statut, s.statut) AS statut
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

            $sql .= " ORDER BY s.nom ASC, s.prenom ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            $input = jsonInput();
            $nom = trim((string)($input['nom'] ?? '')); $prenom = trim((string)($input['prenom'] ?? ''));
            $email = strtolower(trim((string)($input['email'] ?? '')));
            if ($nom === '' || $prenom === '') jsonOut(['success' => false, 'error' => 'Nom et prénom obligatoires.'], 400);
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['success' => false, 'error' => 'Email invalide.'], 400);

            $schoolId = resolveSchoolId($input);
            if ($schoolId === null) jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);
            verifierRattachements($pdo, $input, $schoolId);

            // Quota de la licence de l'établissement (0 = illimité)
            $q = $pdo->prepare("SELECT student_quota, (SELECT COUNT(*) FROM students WHERE school_id = ? AND deleted_at IS NULL AND statut = 'ACTIF') AS actifs FROM schools WHERE id = ?");
            $q->execute([$schoolId, $schoolId]);
            $lic = $q->fetch();
            if ($lic && (int)$lic['student_quota'] > 0 && (int)$lic['actifs'] >= (int)$lic['student_quota']) {
                jsonOut(['success' => false, 'error' => 'Quota d\'élèves de la licence atteint (' . (int)$lic['student_quota'] . '). Contactez le super administrateur.'], 403);
            }

            if ($email !== '') {
                $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $check->execute([$email]);
                if ($check->fetch()) jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé.'], 409);
            }

            $userId = null; $tmpPwd = null;
            $pdo->beginTransaction();
            try {
                if ($email !== '') {
                    $tmpPwd = genererMotDePasseTemporaire();
                    $pdo->prepare("INSERT INTO users (nom, prenom, email, password, role, statut, telephone, school_id)
                                   VALUES (?, ?, ?, ?, 'ELEVE', 'ACTIF', ?, ?)")
                        ->execute([$nom, $prenom, $email, password_hash($tmpPwd, PASSWORD_DEFAULT), $input['telephone'] ?? null, $schoolId]);
                    $userId = (int)$pdo->lastInsertId();
                }
                $pdo->prepare("INSERT INTO students (school_id, user_id, matricule, nom, prenom, date_naissance, lieu_naissance, medical_info, sexe, class_id, parent_id, statut)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIF')")
                    ->execute([
                        $schoolId, $userId, matriculeUnique($pdo, 'students', 'ELV'), $nom, $prenom,
                        !empty($input['date_naissance']) ? $input['date_naissance'] : null,
                        trim((string)($input['lieu_naissance'] ?? '')) ?: null,
                        trim((string)($input['medical_info'] ?? '')) ?: null,
                        in_array($input['sexe'] ?? '', ['M', 'F'], true) ? $input['sexe'] : null,
                        !empty($input['class_id']) ? (int)$input['class_id'] : null,
                        !empty($input['parent_id']) ? (int)$input['parent_id'] : null,
                    ]);
                $profileId = (int)$pdo->lastInsertId();
                $pdo->commit();
            } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }

            if ($userId) {
                notifyUser($pdo, $userId, 'Votre compte élève a été créé', 'Bienvenue sur la plateforme',
                    '<p>Un compte vient d\'être créé pour vous par l\'administration. Utilisez le mot de passe temporaire ci-dessous puis <strong>changez-le dès votre première connexion</strong>.</p>',
                    ['Identifiant' => $email, 'Mot de passe temporaire' => $tmpPwd], 'Me connecter', '/pages/welcome.php', 'welcome', true);
            }
            jsonOut(['success' => true, 'message' => $tmpPwd ? 'Élève ajouté. Mot de passe temporaire : ' . $tmpPwd : 'Dossier élève créé (sans compte de connexion).',
                     'id' => $profileId, 'user_id' => $userId, 'school_id' => $schoolId, 'temp_password' => $tmpPwd]);

        case 'PUT':
            $input = jsonInput();
            if (empty($input['profile_id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            $profileId = (int)$input['profile_id'];

            [$where, $params] = schoolScope('school_id');
            $params[] = $profileId;
            $stmt = $pdo->prepare("SELECT id, school_id, user_id FROM students WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) jsonOut(['success' => false, 'error' => 'Élève introuvable ou non autorisé.'], 404);

            $nom = trim((string)($input['nom'] ?? '')); $prenom = trim((string)($input['prenom'] ?? ''));
            if ($nom === '' || $prenom === '') jsonOut(['success' => false, 'error' => 'Nom et prénom obligatoires.'], 400);
            $email = strtolower(trim((string)($input['email'] ?? '')));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['success' => false, 'error' => 'Email invalide.'], 400);
            verifierRattachements($pdo, $input, (int)$existing['school_id']);

            $userId = $existing['user_id'] ? (int)$existing['user_id'] : null;
            if ($email !== '') {
                $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
                $check->execute([$email, $userId ?? 0]);
                if ($check->fetch()) jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé.'], 409);
            }
            $statut = in_array($input['statut'] ?? '', ['ACTIF', 'ABANDON', 'TRANSFERE'], true) ? $input['statut'] : null;

            $tmpPwd = null;
            $pdo->beginTransaction();
            try {
                if ($userId) {
                    $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, telephone = ?" . ($email !== '' ? ", email = ?" : "") . " WHERE id = ?")
                        ->execute(array_merge([$nom, $prenom, $input['telephone'] ?? null], $email !== '' ? [$email] : [], [$userId]));
                } elseif ($email !== '') {   // création tardive d'un compte de connexion
                    $tmpPwd = genererMotDePasseTemporaire();
                    $pdo->prepare("INSERT INTO users (nom, prenom, email, password, role, statut, telephone, school_id) VALUES (?, ?, ?, ?, 'ELEVE', 'ACTIF', ?, ?)")
                        ->execute([$nom, $prenom, $email, password_hash($tmpPwd, PASSWORD_DEFAULT), $input['telephone'] ?? null, (int)$existing['school_id']]);
                    $userId = (int)$pdo->lastInsertId();
                }
                $pdo->prepare("UPDATE students SET user_id = ?, nom = ?, prenom = ?, class_id = ?, parent_id = ?, date_naissance = ?, lieu_naissance = ?, medical_info = ?, sexe = ?"
                              . ($statut ? ", statut = ?" : "") . " WHERE id = ? AND school_id = ?")
                    ->execute(array_merge([
                        $userId, $nom, $prenom,
                        !empty($input['class_id']) ? (int)$input['class_id'] : null,
                        !empty($input['parent_id']) ? (int)$input['parent_id'] : null,
                        !empty($input['date_naissance']) ? $input['date_naissance'] : null,
                        trim((string)($input['lieu_naissance'] ?? '')) ?: null,
                        trim((string)($input['medical_info'] ?? '')) ?: null,
                        in_array($input['sexe'] ?? '', ['M', 'F'], true) ? $input['sexe'] : null,
                    ], $statut ? [$statut] : [], [$profileId, $existing['school_id']]));
                $pdo->commit();
            } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }

            if ($tmpPwd) {
                notifyUser($pdo, $userId, 'Votre compte élève a été créé', 'Bienvenue sur la plateforme',
                    '<p>Un compte vient d\'être créé pour vous. Changez le mot de passe temporaire dès votre première connexion.</p>',
                    ['Identifiant' => $email, 'Mot de passe temporaire' => $tmpPwd], 'Me connecter', '/pages/welcome.php', 'welcome', true);
            }
            jsonOut(['success' => true, 'id' => $profileId, 'school_id' => (int)$existing['school_id'],
                     'message' => $tmpPwd ? 'Élève modifié. Compte créé, mot de passe temporaire : ' . $tmpPwd : 'Élève modifié.', 'temp_password' => $tmpPwd]);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            $profileId = (int)$_GET['id'];

            [$where, $params] = schoolScope('school_id');
            $params[] = $profileId;
            $stmt = $pdo->prepare("SELECT user_id FROM students WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $stu = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$stu) jsonOut(['success' => false, 'error' => 'Élève introuvable ou non autorisé.'], 404);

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
