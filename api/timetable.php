<?php
// api/timetable.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

function anneeCourante(PDO $pdo): string {
    $annee = $pdo->query("SELECT annee_scolaire FROM academic_years WHERE is_current = 1 LIMIT 1")->fetchColumn();
    return $annee ?: '2026-2027';
}

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('t.school_id');
            $sql = "SELECT t.id, t.school_id, t.jour, t.heure_debut, t.heure_fin,
                           c.nom AS classe, s.nom AS matiere,
                           CONCAT(u.prenom, ' ', u.nom) AS enseignant, r.nom AS salle
                    FROM timetable t
                    LEFT JOIN school_classes c ON t.class_id = c.id
                    LEFT JOIN subjects s       ON t.subject_id = s.id
                    LEFT JOIN teachers te      ON t.teacher_id = te.id
                    LEFT JOIN users u          ON te.user_id = u.id
                    LEFT JOIN rooms r          ON t.room_id = r.id
                    WHERE 1=1 $where
                    ORDER BY FIELD(t.jour,'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'), t.heure_debut ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];

            if (empty($input['jour']) || empty($input['heure_debut']) || empty($input['heure_fin'])) {
                jsonOut(['success' => false, 'error' => 'Jour et horaires obligatoires.'], 400);
            }

            $schoolId = isSuperAdmin()
                ? (!empty($input['school_id']) ? (int)$input['school_id'] : null)
                : currentSchoolId();
            if ($schoolId === null) jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);

            $classId   = $input['class_id']   ?? null;
            $subjectId = $input['subject_id'] ?? null;
            $teacherId = $input['teacher_id'] ?? null;
            $roomId    = $input['room_id']    ?? null;

            // Résolution par nom (fallback), mais filtré par école
            if (!$classId && !empty($input['classe'])) {
                $s = $pdo->prepare("SELECT id FROM school_classes WHERE nom = ? AND school_id = ? AND deleted_at IS NULL LIMIT 1");
                $s->execute([$input['classe'], $schoolId]);
                $classId = $s->fetchColumn() ?: null;
            }
            if (!$subjectId && !empty($input['matiere'])) {
                $s = $pdo->prepare("SELECT id FROM subjects WHERE nom = ? AND school_id = ? LIMIT 1");
                $s->execute([$input['matiere'], $schoolId]);
                $subjectId = $s->fetchColumn() ?: null;
            }
            if (!$teacherId && !empty($input['enseignant'])) {
                $s = $pdo->prepare("SELECT t.id FROM teachers t JOIN users u ON t.user_id = u.id
                                    WHERE CONCAT(u.prenom, ' ', u.nom) = ? AND t.school_id = ? AND t.deleted_at IS NULL LIMIT 1");
                $s->execute([$input['enseignant'], $schoolId]);
                $teacherId = $s->fetchColumn() ?: null;
            }
            if (!$roomId && !empty($input['salle'])) {
                $s = $pdo->prepare("SELECT id FROM rooms WHERE nom = ? AND school_id = ? LIMIT 1");
                $s->execute([$input['salle'], $schoolId]);
                $roomId = $s->fetchColumn() ?: null;
            }

            if (!$classId || !$subjectId || !$teacherId || !$roomId) {
                jsonOut(['success' => false, 'error' => 'Classe, matière, enseignant et salle doivent être valides et appartenir à votre école.'], 400);
            }

            $stmt = $pdo->prepare("INSERT INTO timetable
                (school_id, annee_scolaire, class_id, teacher_id, subject_id, room_id, jour, heure_debut, heure_fin)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $schoolId,
                anneeCourante($pdo),
                (int)$classId,
                (int)$teacherId,
                (int)$subjectId,
                (int)$roomId,
                $input['jour'],
                $input['heure_debut'],
                $input['heure_fin']
            ]);
            jsonOut(['success' => true, 'message' => 'Créneau ajouté.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT id FROM timetable WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Créneau introuvable ou non autorisé.'], 404);

            $pdo->prepare("DELETE FROM timetable WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Créneau supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/timetable.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}