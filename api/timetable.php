<?php
// api/timetable.php — Emploi du temps (ADMIN)
// GET [?class_id=]                     : créneaux
// POST/PUT {class_id,subject_id,teacher_id,room_id,jour,heure_debut,heure_fin}  : ajout / modification (détecte les conflits)
// DELETE ?id=
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];
const JOURS_VALIDES = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];

/** Normalise "8:00" / "08:00:00" en "HH:MM:00" ou null. */
function heureSql($h): ?string {
    if (!preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', trim((string)$h), $m)) return null;
    if ((int)$m[1] > 23 || (int)$m[2] > 59) return null;
    return sprintf('%02d:%02d:00', (int)$m[1], (int)$m[2]);
}

/** Cherche un créneau qui chevauche celui demandé pour la classe, l'enseignant ou la salle. */
function conflitCreneau(PDO $pdo, string $annee, string $jour, string $debut, string $fin, int $classId, int $teacherId, int $roomId, ?int $ignoreId): ?string {
    $st = $pdo->prepare("SELECT t.id, t.class_id, t.teacher_id, t.room_id, c.nom AS classe, CONCAT(u.prenom,' ',u.nom) AS prof, r.nom AS salle,
                                t.heure_debut, t.heure_fin
                         FROM timetable t
                         JOIN school_classes c ON c.id = t.class_id
                         JOIN teachers te ON te.id = t.teacher_id JOIN users u ON u.id = te.user_id
                         JOIN rooms r ON r.id = t.room_id
                         WHERE t.annee_scolaire = ? AND t.jour = ? AND t.heure_debut < ? AND t.heure_fin > ?
                           AND (t.class_id = ? OR t.teacher_id = ? OR t.room_id = ?)" . ($ignoreId ? " AND t.id <> " . (int)$ignoreId : ''));
    $st->execute([$annee, $jour, $fin, $debut, $classId, $teacherId, $roomId]);
    foreach ($st->fetchAll() as $x) {
        $h = substr($x['heure_debut'], 0, 5) . '–' . substr($x['heure_fin'], 0, 5);
        if ((int)$x['class_id'] === $classId)     return "La classe {$x['classe']} a déjà un cours le $jour ($h).";
        if ((int)$x['teacher_id'] === $teacherId) return "{$x['prof']} enseigne déjà le $jour ($h) en {$x['classe']}.";
        if ((int)$x['room_id'] === $roomId)       return "La salle {$x['salle']} est déjà occupée le $jour ($h).";
    }
    return null;
}

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('t.school_id');
            $sql = "SELECT t.id, t.school_id, t.class_id, t.subject_id, t.teacher_id, t.room_id, t.jour, t.heure_debut, t.heure_fin,
                           c.nom AS classe, s.nom AS matiere,
                           CONCAT(u.prenom, ' ', u.nom) AS enseignant, r.nom AS salle
                    FROM timetable t
                    LEFT JOIN school_classes c ON t.class_id = c.id
                    LEFT JOIN subjects s       ON t.subject_id = s.id
                    LEFT JOIN teachers te      ON t.teacher_id = te.id
                    LEFT JOIN users u          ON te.user_id = u.id
                    LEFT JOIN rooms r          ON t.room_id = r.id
                    WHERE 1=1 $where";
            if (!empty($_GET['class_id'])) { $sql .= " AND t.class_id = ?"; $params[] = (int)$_GET['class_id']; }
            $sql .= " ORDER BY FIELD(t.jour,'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'), t.heure_debut ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
        case 'PUT':
            $input = jsonInput();
            $id = $method === 'PUT' ? (int)($input['id'] ?? 0) : null;
            if ($method === 'PUT' && !$id) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            $jour = (string)($input['jour'] ?? '');
            $debut = heureSql($input['heure_debut'] ?? ''); $fin = heureSql($input['heure_fin'] ?? '');
            if (!in_array($jour, JOURS_VALIDES, true) || !$debut || !$fin) jsonOut(['success' => false, 'error' => 'Jour et horaires valides obligatoires.'], 400);
            if ($debut >= $fin) jsonOut(['success' => false, 'error' => "L'heure de fin doit être après l'heure de début."], 400);

            if ($method === 'PUT') {
                [$w, $p] = schoolScope('school_id');
                $s = $pdo->prepare("SELECT id, school_id FROM timetable WHERE 1=1 $w AND id = ?");
                $s->execute(array_merge($p, [$id]));
                $row = $s->fetch();
                if (!$row) jsonOut(['success' => false, 'error' => 'Créneau introuvable ou non autorisé.'], 404);
                $schoolId = (int)$row['school_id'];
            } else {
                $schoolId = resolveSchoolId($input);
                if ($schoolId === null) jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);
            }

            $classId = (int)($input['class_id'] ?? 0); $subjectId = (int)($input['subject_id'] ?? 0);
            $teacherId = (int)($input['teacher_id'] ?? 0); $roomId = (int)($input['room_id'] ?? 0);
            $chk = $pdo->prepare("SELECT
                (SELECT COUNT(*) FROM school_classes WHERE id = ? AND school_id = ? AND deleted_at IS NULL) +
                (SELECT COUNT(*) FROM subjects WHERE id = ? AND school_id = ?) +
                (SELECT COUNT(*) FROM teachers WHERE id = ? AND school_id = ? AND deleted_at IS NULL) +
                (SELECT COUNT(*) FROM rooms WHERE id = ? AND school_id = ?)");
            $chk->execute([$classId, $schoolId, $subjectId, $schoolId, $teacherId, $schoolId, $roomId, $schoolId]);
            if ((int)$chk->fetchColumn() !== 4) jsonOut(['success' => false, 'error' => 'Classe, matière, enseignant et salle doivent exister et appartenir à la même école.'], 400);

            $annee = anneeCourante($pdo);
            $conflit = conflitCreneau($pdo, $annee, $jour, $debut, $fin, $classId, $teacherId, $roomId, $id);
            if ($conflit) jsonOut(['success' => false, 'error' => 'Conflit : ' . $conflit], 409);

            if ($method === 'PUT') {
                $pdo->prepare("UPDATE timetable SET class_id=?, teacher_id=?, subject_id=?, room_id=?, jour=?, heure_debut=?, heure_fin=? WHERE id=?")
                    ->execute([$classId, $teacherId, $subjectId, $roomId, $jour, $debut, $fin, $id]);
                jsonOut(['success' => true, 'id' => $id, 'school_id' => $schoolId, 'message' => 'Créneau modifié.']);
            }
            $pdo->prepare("INSERT INTO timetable (school_id, annee_scolaire, class_id, teacher_id, subject_id, room_id, jour, heure_debut, heure_fin)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$schoolId, $annee, $classId, $teacherId, $subjectId, $roomId, $jour, $debut, $fin]);
            jsonOut(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'school_id' => $schoolId, 'message' => 'Créneau ajouté.']);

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
