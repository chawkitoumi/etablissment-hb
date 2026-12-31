<?php
// api/assignments.php — Affectations enseignant ↔ classe ↔ matière
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            [$where, $params] = schoolScope('a.school_id');
            $st = $pdo->prepare("SELECT a.id, a.school_id, a.teacher_id, a.class_id, a.subject_id,
                                        CONCAT(u.prenom, ' ', u.nom) AS enseignant_nom,
                                        c.nom AS classe_nom, s.nom AS matiere_nom
                                 FROM teacher_assignments a
                                 JOIN teachers t ON t.id = a.teacher_id
                                 JOIN users u ON u.id = t.user_id
                                 JOIN school_classes c ON c.id = a.class_id
                                 JOIN subjects s ON s.id = a.subject_id
                                 WHERE t.deleted_at IS NULL $where ORDER BY u.nom, c.nom, s.nom");
            $st->execute($params);
            echo json_encode($st->fetchAll());
            break;

        case 'POST':
            $in = jsonInput();
            foreach (['teacher_id', 'class_id', 'subject_id'] as $k) {
                if (empty($in[$k])) jsonOut(['success' => false, 'error' => 'Enseignant, classe et matière sont obligatoires.'], 400);
            }
            [$w, $p] = schoolScope('t.school_id');
            // Les trois éléments doivent appartenir à la MÊME école, dans le périmètre de l'admin
            $chk = $pdo->prepare("SELECT t.school_id FROM teachers t
                                  JOIN school_classes c ON c.id = ? AND c.school_id = t.school_id AND c.deleted_at IS NULL
                                  JOIN subjects s ON s.id = ? AND s.school_id = t.school_id
                                  WHERE t.id = ? AND t.deleted_at IS NULL $w");
            $chk->execute(array_merge([(int)$in['class_id'], (int)$in['subject_id'], (int)$in['teacher_id']], $p));
            $schoolId = $chk->fetchColumn();
            if (!$schoolId) jsonOut(['success' => false, 'error' => 'Enseignant, classe ou matière invalide pour cette école.'], 400);

            $pdo->prepare("INSERT IGNORE INTO teacher_assignments (school_id, teacher_id, class_id, subject_id) VALUES (?, ?, ?, ?)")
                ->execute([(int)$schoolId, (int)$in['teacher_id'], (int)$in['class_id'], (int)$in['subject_id']]);
            jsonOut(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'school_id' => (int)$schoolId, 'message' => 'Affectation enregistrée.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            [$w, $p] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id FROM teacher_assignments WHERE 1=1 $w AND id = ?");
            $st->execute(array_merge($p, [(int)$_GET['id']]));
            if (!$st->fetch()) jsonOut(['success' => false, 'error' => 'Affectation introuvable.'], 404);
            $pdo->prepare("DELETE FROM teacher_assignments WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Affectation supprimée.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/assignments.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
