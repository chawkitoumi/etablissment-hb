<?php
// api/pending_accounts.php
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
            [$where, $params] = schoolScope('school_id');
            $sql = "SELECT id, nom, prenom, email, telephone, role, statut, created_at AS date, school_id
                    FROM users
                    WHERE statut = 'EN_ATTENTE' AND deleted_at IS NULL $where
                    ORDER BY created_at DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['id']) || empty($input['action'])) {
                jsonOut(['success' => false, 'error' => 'ID ou action manquant.'], 400);
            }

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['id'];
            $stmt = $pdo->prepare("SELECT id, role FROM users WHERE deleted_at IS NULL AND 1=1 $where AND id = ?");
            $stmt->execute($params);
            $target = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$target) jsonOut(['success' => false, 'error' => 'Compte introuvable ou non autorisé.'], 404);
            if ($target['role'] === 'SUPER_ADMIN') {
                jsonOut(['success' => false, 'error' => 'Action interdite sur ce compte.'], 403);
            }

            if ($input['action'] === 'approve') {
                $pdo->prepare("UPDATE users SET statut = 'ACTIF' WHERE id = ?")->execute([(int)$input['id']]);
                notifyUser($pdo, (int)$input['id'], 'Votre compte est activé', 'Bienvenue !',
                    '<p>Bonne nouvelle : votre compte a été <strong>approuvé</strong> par l\'administration. Vous pouvez dès maintenant vous connecter.</p>',
                    [], 'Me connecter', '/pages/welcome.php', 'account_approved', true);
                jsonOut(['success' => true, 'message' => 'Compte approuvé.']);
            } elseif ($input['action'] === 'reject') {
                $pdo->prepare("UPDATE users SET statut = 'REJETE' WHERE id = ?")->execute([(int)$input['id']]);
                notifyUser($pdo, (int)$input['id'], "Demande d'inscription refusée", 'Demande non retenue',
                    '<p>Après examen, votre demande de création de compte n\'a malheureusement pas pu être acceptée. Pour plus d\'informations, rapprochez-vous de l\'établissement.</p>',
                    [], null, null, 'account_rejected', true);
                jsonOut(['success' => true, 'message' => 'Compte refusé.']);
            }
            jsonOut(['success' => false, 'error' => 'Action inconnue.'], 400);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/pending_accounts.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}