<?php
// api/reclamations.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('r.school_id');
            $sql = "SELECT r.id, r.school_id, r.sujet, r.description, r.statut, r.created_at AS date,
                           CONCAT(u.prenom, ' ', u.nom) AS user
                    FROM reclamations r
                    LEFT JOIN users u ON r.user_id = u.id
                    WHERE 1=1 $where
                    ORDER BY r.created_at DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['sujet']) || empty($input['description'])) {
                jsonOut(['success' => false, 'error' => 'Sujet et description obligatoires.'], 400);
            }

            $schoolId = isSuperAdmin()
                ? (!empty($input['school_id']) ? (int)$input['school_id'] : null)
                : currentSchoolId();
            if ($schoolId === null) jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);

            $userId = (int)($input['user_id'] ?? $_SESSION['user_id'] ?? 0);
            if (!$userId) jsonOut(['success' => false, 'error' => 'Utilisateur inconnu.'], 400);

            $stmt = $pdo->prepare("INSERT INTO reclamations (school_id, user_id, sujet, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([$schoolId, $userId, $input['sujet'], $input['description']]);
            jsonOut(['success' => true, 'message' => 'Réclamation enregistrée.']);

        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['id']) || empty($input['statut'])) {
                jsonOut(['success' => false, 'error' => 'ID et statut obligatoires.'], 400);
            }

            $statut = strtoupper($input['statut']);
            if ($statut === 'RESOLU') $statut = 'RESOLUE';
            if (!in_array($statut, ['OUVERTE','EN_COURS','RESOLUE','FERMEE'], true)) {
                jsonOut(['success' => false, 'error' => 'Statut invalide.'], 400);
            }

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['id'];
            $stmt = $pdo->prepare("SELECT id, school_id FROM reclamations WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) jsonOut(['success' => false, 'error' => 'Réclamation introuvable ou non autorisée.'], 404);

            $pdo->prepare("UPDATE reclamations SET statut = ? WHERE id = ? AND school_id = ?")
                ->execute([$statut, (int)$input['id'], $existing['school_id']]);
            $rc = $pdo->prepare("SELECT user_id, sujet FROM reclamations WHERE id = ?");
            $rc->execute([(int)$input['id']]);
            if ($r = $rc->fetch()) {
                $lib = ['OUVERTE' => 'Ouverte', 'EN_COURS' => 'En cours de traitement', 'RESOLUE' => 'Résolue', 'FERMEE' => 'Fermée'][$statut];
                notifyUser($pdo, (int)$r['user_id'], 'Mise à jour de votre réclamation', 'Votre réclamation a évolué',
                    '<p>Le statut de votre réclamation a changé.</p>', ['Sujet' => (string)$r['sujet'], 'Nouveau statut' => $lib], null, null, 'reclamation');
            }

            jsonOut(['success' => true, 'message' => 'Réclamation mise à jour.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT id FROM reclamations WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Réclamation introuvable ou non autorisée.'], 404);

            $pdo->prepare("DELETE FROM reclamations WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Réclamation supprimée.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/reclamations.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}