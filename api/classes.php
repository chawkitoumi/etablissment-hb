<?php
// api/classes.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('c.school_id');
            $base = "SELECT c.*, n.libelle AS niveau_libelle,
                            (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.deleted_at IS NULL) AS effectif
                     FROM school_classes c LEFT JOIN niveaux n ON n.id = c.niveau_id
                     WHERE c.deleted_at IS NULL $where";
            if (isset($_GET['id'])) {
                $params[] = (int)$_GET['id'];
                $stmt = $pdo->prepare("$base AND c.id = ?");
                $stmt->execute($params);
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
            } else {
                $stmt = $pdo->prepare("$base ORDER BY c.nom ASC");
                $stmt->execute($params);
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            }
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['nom'])) jsonOut(['success' => false, 'error' => 'Le nom de la classe est obligatoire.'], 400);

            $schoolId = isSuperAdmin()
                ? (!empty($input['school_id']) ? (int)$input['school_id'] : null)
                : currentSchoolId();
            if ($schoolId === null) jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);

            $annee  = $input['annee_scolaire'] ?? '2026-2027';
            $niveau = !empty($input['niveau_id']) ? (int)$input['niveau_id'] : 1;

            $stmt = $pdo->prepare("INSERT INTO school_classes (school_id, nom, niveau_id, capacite, annee_scolaire)
                                   VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$schoolId, $input['nom'], $niveau, $input['capacite'] ?? 30, $annee]);

            jsonOut(['success' => true, 'message' => 'Classe ajoutée.']);

        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['id']) || empty($input['nom'])) {
                jsonOut(['success' => false, 'error' => 'ID et Nom obligatoires.'], 400);
            }

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['id'];
            $stmt = $pdo->prepare("SELECT id, school_id FROM school_classes WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) jsonOut(['success' => false, 'error' => 'Classe introuvable ou non autorisée.'], 404);

            $niv = !empty($input['niveau_id']) ? (int)$input['niveau_id'] : null;
            $stmt = $pdo->prepare("UPDATE school_classes SET nom = ?, capacite = ?, niveau_id = COALESCE(?, niveau_id) WHERE id = ? AND school_id = ?");
            $stmt->execute([$input['nom'], $input['capacite'] ?? 30, $niv, (int)$input['id'], $existing['school_id']]);

            jsonOut(['success' => true, 'message' => 'Classe modifiée.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT id FROM school_classes WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Classe introuvable ou non autorisée.'], 404);

            $pdo->prepare("UPDATE school_classes SET deleted_at = NOW() WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Classe supprimée.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/classes.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}