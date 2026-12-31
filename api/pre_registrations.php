<?php
// api/pre_registrations.php — Demandes d'inscription d'enfants déposées par les parents
// GET                          : liste (ADMIN, COMPTABLE)
// POST {id, action:approve|reject, class_id?}  : décision (ADMIN)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi(['ADMIN', 'COMPTABLE']);
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            [$where, $params] = schoolScope('r.school_id');
            $sql = "SELECT r.id, r.school_id, r.nom, r.prenom, r.date_naissance, r.sexe, r.statut, r.created_at,
                           r.niveau_id, n.libelle AS niveau_libelle, n.code AS niveau_code,
                           CONCAT(u.prenom, ' ', u.nom) AS parent_nom, u.telephone AS parent_telephone
                    FROM pre_registrations r
                    JOIN parents p ON p.id = r.parent_id
                    JOIN users u ON u.id = p.user_id
                    LEFT JOIN niveaux n ON n.id = r.niveau_id
                    WHERE 1=1 $where";
            if (!empty($_GET['statut'])) { $sql .= " AND r.statut = ?"; $params[] = $_GET['statut']; }
            $sql .= " ORDER BY FIELD(r.statut,'EN_ATTENTE','ACCEPTEE','REFUSEE'), r.created_at DESC";
            $st = $pdo->prepare($sql);
            $st->execute($params);
            echo json_encode($st->fetchAll());
            break;

        case 'POST':
            if (!in_array($_SESSION['role'] ?? '', ['ADMIN', 'SUPER_ADMIN'], true)) {
                jsonOut(['success' => false, 'error' => 'Seul un administrateur peut traiter une demande.'], 403);
            }
            $in = jsonInput();
            $action = $in['action'] ?? '';
            if (empty($in['id']) || !in_array($action, ['approve', 'reject'], true)) {
                jsonOut(['success' => false, 'error' => 'ID et action (approve/reject) requis.'], 400);
            }
            [$w, $p] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT * FROM pre_registrations WHERE statut = 'EN_ATTENTE' $w AND id = ?");
            $st->execute(array_merge($p, [(int)$in['id']]));
            $r = $st->fetch();
            if (!$r) jsonOut(['success' => false, 'error' => 'Demande introuvable ou déjà traitée.'], 404);

            if ($action === 'reject') {
                $pdo->prepare("UPDATE pre_registrations SET statut = 'REFUSEE' WHERE id = ?")->execute([(int)$r['id']]);
                $pu = $pdo->prepare("SELECT user_id FROM parents WHERE id = ?"); $pu->execute([(int)$r['parent_id']]);
                if ($puid = $pu->fetchColumn()) notifyUser($pdo, (int)$puid, "Demande d'inscription refusée", 'Demande non retenue',
                    '<p>Votre demande d\'inscription pour <strong>' . mh($r['prenom'] . ' ' . $r['nom']) . '</strong> n\'a pas pu être acceptée. Contactez l\'établissement pour plus de détails.</p>', [], null, null, 'prereg_rejected');
                jsonOut(['success' => true, 'school_id' => (int)$r['school_id'], 'message' => 'Demande refusée.']);
            }

            // Acceptation : création du dossier élève
            $classId = !empty($in['class_id']) ? (int)$in['class_id'] : null;
            if ($classId !== null) {
                $c = $pdo->prepare("SELECT id FROM school_classes WHERE id = ? AND school_id = ? AND deleted_at IS NULL");
                $c->execute([$classId, (int)$r['school_id']]);
                if (!$c->fetch()) jsonOut(['success' => false, 'error' => 'Classe invalide pour cette école.'], 400);
            } elseif (!empty($r['niveau_id'])) {
                $c = $pdo->prepare("SELECT id FROM school_classes WHERE niveau_id = ? AND school_id = ? AND deleted_at IS NULL ORDER BY id LIMIT 1");
                $c->execute([(int)$r['niveau_id'], (int)$r['school_id']]);
                $classId = $c->fetchColumn() ?: null;
            }

            $pdo->beginTransaction();
            try {
                $mat = null;
                for ($i = 0; $i < 10; $i++) {
                    $cand = 'ELV-' . strtoupper(bin2hex(random_bytes(3)));
                    $x = $pdo->prepare("SELECT 1 FROM students WHERE matricule = ?");
                    $x->execute([$cand]);
                    if (!$x->fetchColumn()) { $mat = $cand; break; }
                }
                if ($mat === null) throw new RuntimeException('Matricule impossible à générer.');
                $pdo->prepare("INSERT INTO students (school_id, user_id, matricule, nom, prenom, date_naissance, sexe, class_id, parent_id, statut)
                               VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, 'ACTIF')")
                    ->execute([(int)$r['school_id'], $mat, $r['nom'], $r['prenom'], $r['date_naissance'], $r['sexe'], $classId, (int)$r['parent_id']]);
                $studentId = (int)$pdo->lastInsertId();
                $pdo->prepare("UPDATE pre_registrations SET statut = 'ACCEPTEE' WHERE id = ?")->execute([(int)$r['id']]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
            $pu = $pdo->prepare("SELECT user_id FROM parents WHERE id = ?"); $pu->execute([(int)$r['parent_id']]);
            if ($puid = $pu->fetchColumn()) notifyUser($pdo, (int)$puid, "Inscription acceptée 🎉", 'Inscription acceptée',
                '<p>Nous avons le plaisir de vous confirmer l\'inscription de <strong>' . mh($r['prenom'] . ' ' . $r['nom']) . '</strong>.</p>',
                ['Matricule' => $mat], 'Accéder à mon espace', '/pages/parent.php', 'prereg_accepted');
            jsonOut(['success' => true, 'school_id' => (int)$r['school_id'], 'student_id' => $studentId, 'matricule' => $mat,
                     'message' => 'Inscription acceptée — dossier élève créé (' . $mat . ').',
                     'audit_description' => 'Validation — pré-inscription #' . (int)$r['id'] . ' (' . $r['prenom'] . ' ' . $r['nom'] . ') → élève ' . $mat]);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/pre_registrations.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
} catch (Throwable $e) {
    error_log('[api/pre_registrations.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur serveur.'], 500);
}
