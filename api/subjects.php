<?php
// api/subjects.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('school_id');
            if (isset($_GET['id'])) {
                $params[] = (int)$_GET['id'];
                $stmt = $pdo->prepare("SELECT * FROM subjects WHERE 1=1 $where AND id = ?");
                $stmt->execute($params);
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM subjects WHERE 1=1 $where ORDER BY nom ASC");
                $stmt->execute($params);
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            }
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['nom'])) {
                jsonOut(['success' => false, 'error' => 'Le nom est obligatoire.'], 400);
            }

            $schoolId = isSuperAdmin()
                ? (!empty($input['school_id']) ? (int)$input['school_id'] : null)
                : currentSchoolId();
            if ($schoolId === null) jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);

            $stmt = $pdo->prepare("INSERT INTO subjects (school_id, nom, coefficient) VALUES (?, ?, ?)");
            $stmt->execute([$schoolId, $input['nom'], $input['coefficient'] ?? 1]);
            jsonOut(['success' => true, 'message' => 'Matière ajoutée.']);

        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['id']) || empty($input['nom'])) {
                jsonOut(['success' => false, 'error' => 'ID et Nom obligatoires.'], 400);
            }

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['id'];
            $stmt = $pdo->prepare("SELECT id, school_id FROM subjects WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) jsonOut(['success' => false, 'error' => 'Matière introuvable ou non autorisée.'], 404);

            $stmt = $pdo->prepare("UPDATE subjects SET nom = ?, coefficient = ? WHERE id = ? AND school_id = ?");
            $stmt->execute([
                $input['nom'],
                $input['coefficient'] ?? 1,
                (int)$input['id'],
                $existing['school_id']
            ]);
            jsonOut(['success' => true, 'message' => 'Matière modifiée.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT id FROM subjects WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Matière introuvable ou non autorisée.'], 404);

            $pdo->prepare("DELETE FROM subjects WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Matière supprimée.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/subjects.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}