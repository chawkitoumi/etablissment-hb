<?php
// api/grades.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {

        case 'GET':
            // Filtre école via la jointure evaluation
            [$where, $params] = schoolScope('e.school_id');

            if (isset($_GET['evaluation_id'])) {
                $sql = "SELECT g.id, g.evaluation_id, g.student_id, g.note, g.commentaire
                        FROM grades g
                        JOIN evaluations e ON g.evaluation_id = e.id
                        WHERE e.id = ? $where";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge([(int)$_GET['evaluation_id']], $params));
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            } elseif (isset($_GET['student_id'])) {
                $sql = "SELECT g.id, g.evaluation_id, g.student_id, g.note, g.commentaire
                        FROM grades g
                        JOIN evaluations e ON g.evaluation_id = e.id
                        JOIN students    s ON g.student_id    = s.id
                        WHERE g.student_id = ? $where";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge([(int)$_GET['student_id']], $params));
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            } else {
                $sql = "SELECT g.id, g.evaluation_id, g.student_id, g.note, g.commentaire
                        FROM grades g
                        JOIN evaluations e ON g.evaluation_id = e.id
                        WHERE 1=1 $where";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            }
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['evaluation_id']) || empty($input['student_id'])) {
                jsonOut(['success' => false, 'error' => 'Évaluation et élève obligatoires.'], 400);
            }

            // Évaluation dans le périmètre de l'appelant
            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['evaluation_id'];
            $stmt = $pdo->prepare("SELECT id, school_id, class_id, bareme FROM evaluations WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            $ev = $stmt->fetch();
            if (!$ev) jsonOut(['success' => false, 'error' => 'Évaluation non autorisée.'], 403);

            // L'élève doit appartenir à la classe de l'évaluation
            $chk = $pdo->prepare("SELECT 1 FROM students WHERE id = ? AND class_id = ? AND school_id = ? AND deleted_at IS NULL");
            $chk->execute([(int)$input['student_id'], (int)$ev['class_id'], (int)$ev['school_id']]);
            if (!$chk->fetchColumn()) jsonOut(['success' => false, 'error' => "Cet élève n'appartient pas à la classe de l'évaluation."], 400);

            $raw = $input['note'] ?? null;
            $note = ($raw === '' || $raw === null) ? null : $raw;
            if ($note !== null && (!is_numeric($note) || (float)$note < 0 || (float)$note > (float)$ev['bareme'])) {
                jsonOut(['success' => false, 'error' => 'La note doit être comprise entre 0 et ' . (float)$ev['bareme'] . '.'], 400);
            }

            $stmt = $pdo->prepare("
                INSERT INTO grades (evaluation_id, student_id, note, commentaire)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire)
            ");
            $stmt->execute([
                (int)$input['evaluation_id'],
                (int)$input['student_id'],
                $note,
                $input['commentaire'] ?? null
            ]);

            jsonOut(['success' => true, 'message' => 'Note enregistrée.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            // Vérifier l'appartenance via la jointure evaluation
            [$where, $params] = schoolScope('e.school_id');
            $stmt = $pdo->prepare("SELECT g.id FROM grades g JOIN evaluations e ON g.evaluation_id = e.id WHERE 1=1 $where AND g.id = ?");
            $stmt->execute(array_merge($params, [(int)$_GET['id']]));
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Note introuvable ou non autorisée.'], 404);

            $pdo->prepare("DELETE FROM grades WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Note supprimée.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/grades.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}