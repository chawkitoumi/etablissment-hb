<?php
// api/report_cards.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

function anneeCouranteBulletin(PDO $pdo): string {
    $annee = $pdo->query("SELECT annee_scolaire FROM academic_years WHERE is_current = 1 LIMIT 1")->fetchColumn();
    return $annee ?: '2026-2027';
}

function moyenneEleve(PDO $pdo, $studentId, $trimestre) {
    $stmt = $pdo->prepare("
        SELECT g.note, e.bareme, s.coefficient
        FROM grades g
        JOIN evaluations e ON g.evaluation_id = e.id
        JOIN subjects s ON e.subject_id = s.id
        WHERE g.student_id = ? AND e.trimestre = ? AND g.note IS NOT NULL
    ");
    $stmt->execute([$studentId, $trimestre]);
    $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalPoints = 0.0;
    $totalCoef = 0.0;
    foreach ($lignes as $l) {
        $bareme = (float)($l['bareme'] ?: 20);
        $coef = (float)($l['coefficient'] ?: 1);
        $totalPoints += ((float)$l['note'] / $bareme * 20) * $coef;
        $totalCoef += $coef;
    }
    return $totalCoef > 0 ? round($totalPoints / $totalCoef, 2) : null;
}

const BULLETIN_SELECT = "
    SELECT b.id, b.school_id, b.trimestre, b.annee_scolaire, b.moyenne_generale, b.rang, b.appreciation,
           CONCAT(s.prenom, ' ', s.nom) AS eleve_nom, s.matricule,
           c.nom AS classe_nom,
           NULL AS date_generation,
           b.appreciation AS commentaire_general
    FROM bulletins b
    LEFT JOIN students s ON b.eleve_id = s.id
    LEFT JOIN school_classes c ON b.classe_id = c.id
";

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('b.school_id');

            if (isset($_GET['id'])) {
                $sql = BULLETIN_SELECT . " WHERE 1=1 $where AND b.id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge($params, [(int)$_GET['id']]));
                $bulletin = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($bulletin) {
                    $notes = $pdo->prepare("
                        SELECT g.note, e.bareme, s.nom AS matiere_nom, s.coefficient
                        FROM grades g
                        JOIN evaluations e ON g.evaluation_id = e.id
                        JOIN subjects s ON e.subject_id = s.id
                        WHERE g.student_id = (SELECT eleve_id FROM bulletins WHERE id = ?) AND e.trimestre = ?
                    ");
                    $notes->execute([(int)$_GET['id'], $bulletin['trimestre']]);
                    $bulletin['notes'] = $notes->fetchAll(PDO::FETCH_ASSOC);
                }
                echo json_encode($bulletin ?: []);
            } else {
                $sql = BULLETIN_SELECT . " WHERE 1=1 $where ORDER BY b.trimestre ASC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            }
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['student_id']) || empty($input['trimestre'])) {
                jsonOut(['success' => false, 'error' => 'Élève et trimestre obligatoires.'], 400);
            }

            $trimestre = strtoupper($input['trimestre']);
            if (!in_array($trimestre, ['T1','T2','T3'], true)) {
                jsonOut(['success' => false, 'error' => 'Trimestre invalide.'], 400);
            }

            // Vérifier l'élève et récupérer son école
            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['student_id'];
            $stmt = $pdo->prepare("SELECT id, class_id, school_id FROM students WHERE deleted_at IS NULL AND 1=1 $where AND id = ?");
            $stmt->execute($params);
            $stu = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$stu) jsonOut(['success' => false, 'error' => 'Élève introuvable ou non autorisé.'], 404);
            if (!$stu['class_id']) jsonOut(['success' => false, 'error' => "L'élève n'est rattaché à aucune classe."], 400);

            $annee = anneeCouranteBulletin($pdo);
            $moyenne = moyenneEleve($pdo, (int)$input['student_id'], $trimestre);

            $stmt = $pdo->prepare("
                INSERT INTO bulletins (school_id, eleve_id, classe_id, trimestre, annee_scolaire, moyenne_generale, appreciation)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE classe_id = VALUES(classe_id), moyenne_generale = VALUES(moyenne_generale), appreciation = VALUES(appreciation)
            ");
            $stmt->execute([
                $stu['school_id'],
                (int)$input['student_id'],
                (int)$stu['class_id'],
                $trimestre,
                $annee,
                $moyenne,
                $input['commentaire_general'] ?? null
            ]);

            jsonOut(['success' => true, 'message' => 'Bulletin généré.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT id FROM bulletins WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Bulletin introuvable ou non autorisé.'], 404);

            $pdo->prepare("DELETE FROM bulletins WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Bulletin supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/report_cards.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}