<?php
// api/evaluations.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

/** Vérifie que classe, matière et enseignant appartiennent à l'école ; renvoie [bareme, coef]. */
function validerEvaluation(PDO $pdo, array $in, int $schoolId): array {
    $c = $pdo->prepare("SELECT 1 FROM school_classes WHERE id = ? AND school_id = ? AND deleted_at IS NULL");
    $c->execute([(int)($in['class_id'] ?? 0), $schoolId]);
    if (!$c->fetchColumn()) jsonOut(['success' => false, 'error' => 'Classe invalide pour cette école.'], 400);
    $s = $pdo->prepare("SELECT 1 FROM subjects WHERE id = ? AND school_id = ?");
    $s->execute([(int)($in['subject_id'] ?? 0), $schoolId]);
    if (!$s->fetchColumn()) jsonOut(['success' => false, 'error' => 'Matière invalide pour cette école.'], 400);
    if (!empty($in['teacher_id'])) {
        $t = $pdo->prepare("SELECT 1 FROM teachers WHERE id = ? AND school_id = ? AND deleted_at IS NULL");
        $t->execute([(int)$in['teacher_id'], $schoolId]);
        if (!$t->fetchColumn()) jsonOut(['success' => false, 'error' => 'Enseignant invalide pour cette école.'], 400);
    }
    $bareme = (float)($in['bareme'] ?? 20); $coef = (float)($in['coefficient'] ?? 1);
    if ($bareme <= 0 || $coef <= 0) jsonOut(['success' => false, 'error' => 'Barème et coefficient doivent être positifs.'], 400);
    return [$bareme, $coef];
}

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('e.school_id');
            $sql = "SELECT e.id, e.school_id, e.titre, e.class_id, e.subject_id, e.trimestre,
                           e.date_eval, e.bareme, e.coefficient, e.type, e.teacher_id,
                           c.nom AS classe_nom, s.nom AS matiere_nom,
                           CONCAT(u.prenom, ' ', u.nom) AS enseignant_nom
                    FROM evaluations e
                    LEFT JOIN school_classes c ON e.class_id = c.id
                    LEFT JOIN subjects s       ON e.subject_id = s.id
                    LEFT JOIN teachers t       ON e.teacher_id = t.id
                    LEFT JOIN users u          ON t.user_id = u.id
                    WHERE 1=1 $where";

            if (isset($_GET['id'])) {
                $sql .= " AND e.id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge($params, [(int)$_GET['id']]));
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
                exit;
            }

            $sql .= " ORDER BY e.date_eval DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['titre']) || empty($input['class_id']) || empty($input['subject_id'])) {
                jsonOut(['success' => false, 'error' => 'Titre, classe et matière sont obligatoires.'], 400);
            }

            $schoolId = resolveSchoolId($input);
            if ($schoolId === null) jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);
            [$bareme, $coef] = validerEvaluation($pdo, $input, $schoolId);

            $stmt = $pdo->prepare("INSERT INTO evaluations
                (school_id, titre, class_id, subject_id, teacher_id, type, trimestre, date_eval, bareme, coefficient)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $schoolId,
                $input['titre'],
                (int)$input['class_id'],
                (int)$input['subject_id'],
                !empty($input['teacher_id']) ? (int)$input['teacher_id'] : null,
                in_array($input['type'] ?? '', ['CONTINU','EXAMEN'], true) ? $input['type'] : 'CONTINU',
                in_array($input['trimestre'] ?? '', ['T1','T2','T3'], true) ? $input['trimestre'] : 'T1',
                !empty($input['date_eval']) ? $input['date_eval'] : date('Y-m-d'),
                $bareme,
                $coef
            ]);

            jsonOut(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'school_id' => $schoolId, 'message' => 'Évaluation créée.']);

        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['id'];
            $stmt = $pdo->prepare("SELECT id, school_id FROM evaluations WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) jsonOut(['success' => false, 'error' => 'Évaluation introuvable ou non autorisée.'], 404);
            [$bareme, $coef] = validerEvaluation($pdo, $input, (int)$existing['school_id']);

            $stmt = $pdo->prepare("UPDATE evaluations
                SET titre = ?, class_id = ?, subject_id = ?, teacher_id = ?, type = ?,
                    trimestre = ?, date_eval = ?, bareme = ?, coefficient = ?
                WHERE id = ? AND school_id = ?");
            $stmt->execute([
                $input['titre'],
                (int)$input['class_id'],
                (int)$input['subject_id'],
                !empty($input['teacher_id']) ? (int)$input['teacher_id'] : null,
                in_array($input['type'] ?? '', ['CONTINU','EXAMEN'], true) ? $input['type'] : 'CONTINU',
                in_array($input['trimestre'] ?? '', ['T1','T2','T3'], true) ? $input['trimestre'] : 'T1',
                !empty($input['date_eval']) ? $input['date_eval'] : date('Y-m-d'),
                $bareme,
                $coef,
                (int)$input['id'],
                $existing['school_id']
            ]);

            jsonOut(['success' => true, 'message' => 'Évaluation modifiée.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT id FROM evaluations WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Évaluation introuvable ou non autorisée.'], 404);

            $pdo->prepare("DELETE FROM evaluations WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Évaluation supprimée.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/evaluations.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}