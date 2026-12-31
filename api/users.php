<?php
// api/users.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

// Protection : il faut être connecté, et être ADMIN ou SUPER_ADMIN
protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

// ------------------------------------------------------------
// Constantes
// ------------------------------------------------------------
const ROLES_VALIDES   = ['SUPER_ADMIN', 'ADMIN', 'COMPTABLE', 'ENSEIGNANT', 'PARENT', 'ELEVE'];
const STATUTS_VALIDES = ['EN_ATTENTE', 'ACTIF', 'REJETE'];

// Mettre à true quand ton login.php utilisera password_verify()
const HASHER_MOTS_DE_PASSE = true;

// ------------------------------------------------------------
// Helpers
// ------------------------------------------------------------

/** Un admin d'école ne voit/touche ni SUPER_ADMIN ni ADMIN. */
function filtreRolesSql(): string {
    return isSuperAdmin() ? '' : " AND role NOT IN ('SUPER_ADMIN','ADMIN')";
}

function preparerMotDePasse(string $plain): string {
    return HASHER_MOTS_DE_PASSE ? password_hash($plain, PASSWORD_DEFAULT) : $plain;
}

/**
 * Génère un matricule unique en vérifiant son existence en base.
 * Évite les collisions qui feraient échouer la transaction.
 */
function genererMatricule(PDO $pdo, string $prefix, string $table): string {
    for ($i = 0; $i < 10; $i++) {
        // 3 octets = 6 caractères hexadécimaux (ex: A1B2C3)
        $matricule = $prefix . '-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $pdo->prepare("SELECT 1 FROM $table WHERE matricule = ?");
        $stmt->execute([$matricule]);
        if (!$stmt->fetchColumn()) {
            return $matricule;
        }
    }
    throw new RuntimeException("Impossible de générer un matricule unique pour la table $table après 10 tentatives.");
}

/** Nettoie une liste d'ids d'écoles : entiers > 0, uniques. */
function nettoyerIds($ids): array {
    $ids = array_map('intval', (array)$ids);
    $ids = array_filter($ids, fn($v) => $v > 0);
    return array_values(array_unique($ids));
}

/** Vérifie que la classe et le parent appartiennent bien à l'école $schoolId. */
function verifierClasseEtParent(PDO $pdo, array $input, int $schoolId): void {
    if (!empty($input['class_id'])) {
        $c = $pdo->prepare("SELECT id FROM school_classes WHERE id = ? AND school_id = ? AND deleted_at IS NULL");
        $c->execute([(int)$input['class_id'], $schoolId]);
        if (!$c->fetch()) {
            jsonOut(['success' => false, 'error' => 'Classe invalide pour cette école.'], 400);
        }
    }
    if (!empty($input['parent_id'])) {
        $p = $pdo->prepare("SELECT id FROM parents WHERE id = ? AND school_id = ? AND deleted_at IS NULL");
        $p->execute([(int)$input['parent_id'], $schoolId]);
        if (!$p->fetch()) {
            jsonOut(['success' => false, 'error' => 'Parent invalide pour cette école.'], 400);
        }
    }
}

/** Vérifie que toutes les écoles existent (et ne sont pas supprimées). */
function verifierEcolesExistent(PDO $pdo, array $ids): void {
    if (empty($ids)) return;
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM schools WHERE id IN ($in) AND deleted_at IS NULL");
    $stmt->execute($ids);
    if ((int)$stmt->fetchColumn() !== count($ids)) {
        jsonOut(['success' => false, 'error' => 'Une ou plusieurs écoles sont introuvables.'], 400);
    }
}

/** Remplace les écoles d'un admin (la première = principale). */
function synchroniserEcolesAdmin(PDO $pdo, int $adminId, array $ids): void {
    $pdo->prepare("DELETE FROM admin_schools WHERE admin_id = ?")->execute([$adminId]);
    $ins = $pdo->prepare("INSERT INTO admin_schools (admin_id, school_id, is_primary) VALUES (?, ?, ?)");
    foreach ($ids as $i => $sid) {
        $ins->execute([$adminId, $sid, $i === 0 ? 1 : 0]);
    }
    $pdo->prepare("UPDATE users SET school_id = ? WHERE id = ?")->execute([$ids[0], $adminId]);
}

// ------------------------------------------------------------
// Routage
// ------------------------------------------------------------
try {
    switch ($method) {

        // ==========================================
        // 1. LIRE (GET)
        // ==========================================
        case 'GET':

            // --- Liste des parents (pour les selects) : renvoie parents.id ---
            if (isset($_GET['action']) && $_GET['action'] === 'get_parents') {
                [$where, $params] = schoolScope('p.school_id');

                $sql = "SELECT p.id, u.nom, u.prenom, p.school_id
                        FROM parents p
                        JOIN users u ON u.id = p.user_id
                        WHERE p.deleted_at IS NULL AND u.deleted_at IS NULL $where";

                if (!empty($_GET['school_id'])) {
                    $sql .= " AND p.school_id = ?";
                    $params[] = (int)$_GET['school_id'];
                }
                $sql .= " ORDER BY u.nom ASC";

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                exit;
            }

            // --- Détail d'un utilisateur ---
            if (isset($_GET['id'])) {
                [$where, $params] = schoolScope('school_id');
                $params[] = (int)$_GET['id'];

                $sql = "SELECT id, nom, prenom, email, role, statut, telephone, school_id
                        FROM users
                        WHERE deleted_at IS NULL $where" . filtreRolesSql() . " AND id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    echo json_encode([]);
                    exit;
                }

                // Le super admin voit aussi les écoles gérées par un ADMIN
                if ($user['role'] === 'ADMIN') {
                    $s = $pdo->prepare("SELECT school_id FROM admin_schools WHERE admin_id = ? ORDER BY is_primary DESC");
                    $s->execute([$user['id']]);
                    $user['school_ids'] = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
                }

                echo json_encode($user);
                exit;
            }

            // --- Liste des utilisateurs ---
            [$where, $params] = schoolScope('school_id');

            $sql = "SELECT id, nom, prenom, email, role, statut, telephone, school_id
                    FROM users
                    WHERE deleted_at IS NULL $where" . filtreRolesSql();

            if (!empty($_GET['role'])) {
                $sql .= " AND role = ?";
                $params[] = $_GET['role'];
            }
            if (!empty($_GET['school_id'])) {
                $sql .= " AND school_id = ?";
                $params[] = (int)$_GET['school_id'];
            }

            $sql .= " ORDER BY nom ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        // ==========================================
        // 2. CRÉER (POST)
        // ==========================================
        case 'POST':
            $input = jsonInput();

            $nom    = trim((string)($input['nom'] ?? ''));
            $prenom = trim((string)($input['prenom'] ?? ''));
            $email  = trim((string)($input['email'] ?? ''));
            $role   = (string)($input['role'] ?? '');
            $statut = (string)($input['statut'] ?? 'ACTIF');

            // --- Validations ---
            if ($nom === '' || $email === '' || $role === '') {
                jsonOut(['success' => false, 'error' => 'Nom, Email et Rôle sont obligatoires.'], 400);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                jsonOut(['success' => false, 'error' => 'Email invalide.'], 400);
            }
            if (!in_array($role, ROLES_VALIDES, true)) {
                jsonOut(['success' => false, 'error' => 'Rôle invalide.'], 400);
            }
            if (!in_array($statut, STATUTS_VALIDES, true)) {
                jsonOut(['success' => false, 'error' => 'Statut invalide.'], 400);
            }

            // Un admin d'école ne peut créer ni SUPER_ADMIN ni ADMIN
            if (!isSuperAdmin() && in_array($role, ['SUPER_ADMIN', 'ADMIN'], true)) {
                jsonOut(['success' => false, 'error' => 'Vous n\'êtes pas autorisé à créer ce rôle.'], 403);
            }

            // --- Détermination des écoles ---
            $schoolId       = null;
            $adminSchoolIds = [];

            if ($role === 'SUPER_ADMIN') {
                $schoolId = null;
            }
            elseif ($role === 'ADMIN') {
                $ids = $input['school_ids'] ?? (!empty($input['school_id']) ? [$input['school_id']] : []);
                $adminSchoolIds = nettoyerIds($ids);
                if (empty($adminSchoolIds)) {
                    jsonOut(['success' => false, 'error' => 'Au moins une école est requise pour un ADMIN.'], 400);
                }
                verifierEcolesExistent($pdo, $adminSchoolIds);
                $schoolId = $adminSchoolIds[0];
            }
            else {
                if (isSuperAdmin()) {
                    $schoolId = !empty($input['school_id']) ? (int)$input['school_id'] : null;
                    if ($schoolId === null) {
                        jsonOut(['success' => false, 'error' => 'school_id requis pour ce rôle.'], 400);
                    }
                    verifierEcolesExistent($pdo, [$schoolId]);
                } else {
                    $schoolId = !empty($input['school_id']) ? (int)$input['school_id'] : currentSchoolId();
                    if ($schoolId === null || !in_array($schoolId, allowedSchoolIds(), true)) {
                        jsonOut(['success' => false, 'error' => 'École non autorisée.'], 403);
                    }
                }
            }

            // --- Unicité email ---
            $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $checkEmail->execute([$email]);
            if ($checkEmail->fetch()) {
                jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé.'], 409);
            }

            // --- Cohérence élève ---
            if ($role === 'ELEVE') {
                verifierClasseEtParent($pdo, $input, $schoolId);
            }

            // --- Mot de passe ---
            $motDePasseTemporaire = null;
            if (!empty($input['password'])) {
                $plain = (string)$input['password'];
            } else {
                $plain = bin2hex(random_bytes(6));
                $motDePasseTemporaire = $plain;
            }

            // --- Transaction : tout ou rien ---
            $pdo->beginTransaction();
            try {
                // 1) INSERT dans users
                $stmtUser = $pdo->prepare("INSERT INTO users
                    (nom, prenom, email, password, role, statut, telephone, school_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtUser->execute([
                    $nom,
                    $prenom,
                    $email,
                    preparerMotDePasse($plain),
                    $role,
                    $statut,
                    $input['telephone'] ?? null,
                    $schoolId
                ]);
                $userId = (int)$pdo->lastInsertId();

                // 2) INSERT dans la table du rôle spécifique
                switch ($role) {
                    case 'ADMIN':
                        $ins = $pdo->prepare("INSERT INTO admin_schools (admin_id, school_id, is_primary) VALUES (?, ?, ?)");
                        foreach ($adminSchoolIds as $i => $sid) {
                            $ins->execute([$userId, $sid, $i === 0 ? 1 : 0]);
                        }
                        break;

                    case 'ENSEIGNANT':
                        $matricule = genererMatricule($pdo, 'ENS', 'teachers');
                        $pdo->prepare("INSERT INTO teachers (school_id, user_id, specialite, matricule) VALUES (?, ?, ?, ?)")
                            ->execute([$schoolId, $userId, $input['specialite'] ?? 'Généraliste', $matricule]);
                        break;

                    case 'PARENT':
                        $pdo->prepare("INSERT INTO parents (school_id, user_id, telephone, lien_parente) VALUES (?, ?, ?, ?)")
                            ->execute([$schoolId, $userId, $input['telephone'] ?? null, $input['lien_parente'] ?? 'TUTEUR']);
                        break;

                    case 'ELEVE':
                        $matricule = genererMatricule($pdo, 'ELV', 'students');
                        $pdo->prepare("INSERT INTO students
                            (school_id, user_id, matricule, nom, prenom, date_naissance, sexe, class_id, parent_id, statut)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIF')")
                            ->execute([
                                $schoolId, $userId, $matricule, $nom, $prenom,
                                !empty($input['date_naissance']) ? $input['date_naissance'] : null,
                                !empty($input['sexe']) ? $input['sexe'] : null,
                                !empty($input['class_id']) ? (int)$input['class_id'] : null,
                                !empty($input['parent_id']) ? (int)$input['parent_id'] : null,
                            ]);
                        break;

                    case 'COMPTABLE':
                        $matricule = genererMatricule($pdo, 'COMP', 'comptables');
                        $pdo->prepare("INSERT INTO comptables (school_id, user_id, matricule) VALUES (?, ?, ?)")
                            ->execute([$schoolId, $userId, $matricule]);
                        break;

                    // SUPER_ADMIN : pas de table de profil spécifique
                }

                $pdo->commit();

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('[api/users.php POST] ' . $e->getMessage());
                throw $e;
            }

            $response = ['success' => true, 'message' => 'Utilisateur créé avec succès.', 'id' => $userId];
            notifyUser($pdo, (int)$userId, 'Votre compte a été créé', 'Bienvenue sur la plateforme',
                '<p>Un compte vient d\'être créé pour vous par l\'administration.</p>' .
                ($motDePasseTemporaire !== null ? '<p>Utilisez le mot de passe temporaire ci-dessous, puis <strong>changez-le dès votre première connexion</strong>.</p>' : ''),
                ['Identifiant' => (string)($input['email'] ?? '')] + ($motDePasseTemporaire !== null ? ['Mot de passe temporaire' => $motDePasseTemporaire] : []),
                'Me connecter', '/pages/welcome.php', 'welcome', true);
            if ($motDePasseTemporaire !== null) {
                $response['mot_de_passe_temporaire'] = $motDePasseTemporaire;
            }
            jsonOut($response);
            break;

        // ==========================================
        // 3. MODIFIER (PUT)
        // ==========================================
        case 'PUT':
            $input = jsonInput();

            if (empty($input['id'])) {
                jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            }
            $targetId = (int)$input['id'];

            $nom    = trim((string)($input['nom'] ?? ''));
            $prenom = trim((string)($input['prenom'] ?? ''));
            $email  = trim((string)($input['email'] ?? ''));
            $statut = (string)($input['statut'] ?? 'ACTIF');

            if ($nom === '' || $email === '') {
                jsonOut(['success' => false, 'error' => 'Nom et Email sont obligatoires.'], 400);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                jsonOut(['success' => false, 'error' => 'Email invalide.'], 400);
            }
            if (!in_array($statut, STATUTS_VALIDES, true)) {
                jsonOut(['success' => false, 'error' => 'Statut invalide.'], 400);
            }

            // Cible : filtrée par école ET par rôle
            [$where, $params] = schoolScope('school_id');
            $params[] = $targetId;
            $stmt = $pdo->prepare("SELECT id, role, school_id FROM users
                                   WHERE deleted_at IS NULL $where" . filtreRolesSql() . " AND id = ?");
            $stmt->execute($params);
            $target = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$target) {
                jsonOut(['success' => false, 'error' => 'Utilisateur introuvable ou non autorisé.'], 404);
            }

            // Unicité de l'email
            $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
            $checkEmail->execute([$email, $targetId]);
            if ($checkEmail->fetch()) {
                jsonOut(['success' => false, 'error' => 'Cet email est déjà utilisé par un autre compte.'], 409);
            }

            // Cohérence classe / parent avec l'école de la cible
            if ($target['role'] === 'ELEVE' && $target['school_id'] !== null) {
                verifierClasseEtParent($pdo, $input, (int)$target['school_id']);
            }

            // Écoles d'un ADMIN (super admin uniquement)
            $nouvellesEcoles = null;
            if ($target['role'] === 'ADMIN' && isSuperAdmin() && isset($input['school_ids'])) {
                $nouvellesEcoles = nettoyerIds($input['school_ids']);
                if (empty($nouvellesEcoles)) {
                    jsonOut(['success' => false, 'error' => 'Un ADMIN doit avoir au moins une école.'], 400);
                }
                verifierEcolesExistent($pdo, $nouvellesEcoles);
            }

            $pdo->beginTransaction();
            try {
                // Mise à jour users
                $sql = "UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ?, statut = ?";
                $values = [$nom, $prenom, $email, $input['telephone'] ?? null, $statut];

                if (!empty($input['password'])) {
                    $sql .= ", password = ?";
                    $values[] = preparerMotDePasse((string)$input['password']);
                }
                $sql .= " WHERE id = ?";
                $values[] = $targetId;
                $pdo->prepare($sql)->execute($values);

                // Mise à jour table spécifique
                if ($nouvellesEcoles !== null) {
                    synchroniserEcolesAdmin($pdo, $targetId, $nouvellesEcoles);
                }

                if ($target['role'] === 'ELEVE') {
                    $stmtStu = $pdo->prepare("UPDATE students
                        SET nom = ?, prenom = ?, class_id = ?, parent_id = ?, date_naissance = ?, sexe = ?
                        WHERE user_id = ? AND school_id = ?");
                    $stmtStu->execute([
                        $nom, $prenom,
                        !empty($input['class_id']) ? (int)$input['class_id'] : null,
                        !empty($input['parent_id']) ? (int)$input['parent_id'] : null,
                        !empty($input['date_naissance']) ? $input['date_naissance'] : null,
                        !empty($input['sexe']) ? $input['sexe'] : null,
                        $targetId, $target['school_id']
                    ]);
                }
                elseif ($target['role'] === 'ENSEIGNANT') {
                    $stmtT = $pdo->prepare("UPDATE teachers SET specialite = ? WHERE user_id = ? AND school_id = ?");
                    $stmtT->execute([
                        $input['specialite'] ?? 'Généraliste',
                        $targetId, $target['school_id']
                    ]);
                }
                elseif ($target['role'] === 'PARENT') {
                    $stmtP = $pdo->prepare("UPDATE parents SET lien_parente = ?, telephone = ? WHERE user_id = ? AND school_id = ?");
                    $stmtP->execute([
                        $input['lien_parente'] ?? 'TUTEUR',
                        $input['telephone'] ?? null,
                        $targetId, $target['school_id']
                    ]);
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('[api/users.php PUT] ' . $e->getMessage());
                throw $e;
            }

            jsonOut(['success' => true, 'message' => 'Utilisateur modifié avec succès.']);
            break;

        // ==========================================
        // 4. SUPPRIMER (DELETE)
        // ==========================================
        case 'DELETE':
            if (!isset($_GET['id'])) {
                jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            }
            $targetId = (int)$_GET['id'];

            // Interdiction de se supprimer soi-même
            if ($targetId === (int)$_SESSION['user_id']) {
                jsonOut(['success' => false, 'error' => 'Vous ne pouvez pas supprimer votre propre compte.'], 403);
            }

            [$where, $params] = schoolScope('school_id');
            $params[] = $targetId;
            $stmt = $pdo->prepare("SELECT id, role, school_id FROM users
                                   WHERE deleted_at IS NULL $where" . filtreRolesSql() . " AND id = ?");
            $stmt->execute($params);
            $target = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$target) {
                jsonOut(['success' => false, 'error' => 'Utilisateur introuvable ou non autorisé.'], 404);
            }

            // Le SUPER_ADMIN n'est jamais supprimable
            if ($target['role'] === 'SUPER_ADMIN') {
                jsonOut(['success' => false, 'error' => 'Le SUPER_ADMIN ne peut pas être supprimé.'], 403);
            }

            $pdo->beginTransaction();
            try {
                // Soft delete users
                $pdo->prepare("UPDATE users SET deleted_at = NOW() WHERE id = ?")->execute([$targetId]);

                // Soft delete du profil
                $profil = [
                    'ELEVE'      => 'students',
                    'ENSEIGNANT' => 'teachers',
                    'PARENT'     => 'parents',
                ];
                if (isset($profil[$target['role']])) {
                    $table = $profil[$target['role']];
                    $pdo->prepare("UPDATE $table SET deleted_at = NOW() WHERE user_id = ? AND school_id = ?")
                        ->execute([$targetId, $target['school_id']]);
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('[api/users.php DELETE] ' . $e->getMessage());
                throw $e;
            }

            jsonOut(['success' => true, 'message' => 'Utilisateur supprimé.']);
            break;

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/users.php] ' . $e->getMessage());
    // Doublon (email, matricule) détecté par la base : course entre deux requêtes
    if (($e->errorInfo[1] ?? 0) === 1062) {
        jsonOut(['success' => false, 'error' => 'Valeur déjà utilisée (email ou matricule).'], 409);
    }
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
} catch (Throwable $e) {
    error_log('[api/users.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur serveur.'], 500);
}