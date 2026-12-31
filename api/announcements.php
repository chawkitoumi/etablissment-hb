<?php
// api/announcements.php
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
            $sql = "SELECT id, title, content, type, audience, created_by, created_at, school_id
                    FROM announcements
                    WHERE deleted_at IS NULL $where
                    ORDER BY created_at DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];

            if (empty($input['title']) || empty($input['content'])) {
                jsonOut(['success' => false, 'error' => 'Titre et contenu obligatoires.'], 400);
            }

            $schoolId = isSuperAdmin()
                ? (!empty($input['school_id']) ? (int)$input['school_id'] : null)
                : currentSchoolId();
            if ($schoolId === null) {
                jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);
            }

            $type = strtoupper($input['type'] ?? 'INFORMATION');
            if (!in_array($type, ['INFORMATION','URGENT','EVENEMENT'], true)) $type = 'INFORMATION';

            $audience = strtoupper($input['audience'] ?? 'TOUS');
            if (!in_array($audience, ['TOUS','PARENTS','ENSEIGNANTS','ELEVES'], true)) $audience = 'TOUS';

            $createdBy = (int)($_SESSION['user_id'] ?? 0);

            $stmt = $pdo->prepare("INSERT INTO announcements (school_id, title, content, type, audience, created_by)
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$schoolId, $input['title'], $input['content'], $type, $audience, $createdBy]);

            $annId = (int)$pdo->lastInsertId();
            $roles = ['TOUS' => ['PARENT', 'ENSEIGNANT', 'ELEVE'], 'PARENTS' => ['PARENT'], 'ENSEIGNANTS' => ['ENSEIGNANT'], 'ELEVES' => ['ELEVE']][$audience];
            $in = implode(',', array_fill(0, count($roles), '?'));
            $dest = $pdo->prepare("SELECT id FROM users WHERE school_id = ? AND statut = 'ACTIF' AND deleted_at IS NULL AND role IN ($in) LIMIT 250");
            $dest->execute(array_merge([$schoolId], $roles));
            $badge = ['URGENT' => '🔴 Urgent', 'EVENEMENT' => '📅 Événement', 'INFORMATION' => 'Information'][$type];
            foreach ($dest->fetchAll(PDO::FETCH_COLUMN) as $uid) {
                notifyUser($pdo, (int)$uid, '[' . $badge . '] ' . $input['title'], (string)$input['title'],
                    '<p>' . nl2br(mh((string)$input['content'])) . '</p>', ['Type' => $badge], 'Voir dans mon espace', '/pages/welcome.php', 'announcement');
            }
            jsonOut(['success' => true, 'id' => $annId, 'school_id' => $schoolId, 'message' => 'Annonce publiée et envoyée par e-mail.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT id FROM announcements WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Annonce introuvable ou non autorisée.'], 404);

            $pdo->prepare("UPDATE announcements SET deleted_at = NOW() WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Annonce supprimée.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/announcements.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}