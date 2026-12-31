<?php
// api/messages.php — Messagerie interne (tous les rôles connectés)
// GET ?action=inbox | sent | contacts | unread
// POST {receiver_id, subject, body}
// PUT  {id}  → marque un message reçu comme lu
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi();   // tout utilisateur connecté
$uid    = (int)$_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

/** Écoles visibles pour la messagerie de l'utilisateur courant. */
function ecolesMessagerie(): array {
    if (isSuperAdmin()) return [];
    $ids = allowedSchoolIds();
    if (!$ids && currentSchoolId() !== null) $ids = [currentSchoolId()];
    return $ids;
}

try {
    if ($method === 'GET') {
        switch ($_GET['action'] ?? 'inbox') {
            case 'inbox':
                $st = $pdo->prepare("SELECT m.id, m.subject, m.body, m.is_read, m.created_at, m.sender_id,
                                            CONCAT(u.prenom, ' ', u.nom) AS contact, u.role AS contact_role
                                     FROM messages m JOIN users u ON u.id = m.sender_id
                                     WHERE m.receiver_id = ? ORDER BY m.created_at DESC LIMIT 200");
                $st->execute([$uid]);
                echo json_encode($st->fetchAll());
                break;
            case 'sent':
                $st = $pdo->prepare("SELECT m.id, m.subject, m.body, m.created_at, m.receiver_id,
                                            CONCAT(u.prenom, ' ', u.nom) AS contact, u.role AS contact_role
                                     FROM messages m JOIN users u ON u.id = m.receiver_id
                                     WHERE m.sender_id = ? ORDER BY m.created_at DESC LIMIT 200");
                $st->execute([$uid]);
                echo json_encode($st->fetchAll());
                break;
            case 'unread':
                $st = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
                $st->execute([$uid]);
                echo json_encode(['success' => true, 'count' => (int)$st->fetchColumn()]);
                break;
            case 'contacts':
                $ecoles = ecolesMessagerie();
                $sql = "SELECT id, prenom, nom, role FROM users
                        WHERE statut = 'ACTIF' AND deleted_at IS NULL AND id <> ? AND role <> 'SUPER_ADMIN'";
                $p = [$uid];
                if (!isSuperAdmin()) {
                    if (!$ecoles) { echo json_encode([]); break; }
                    $sql .= " AND school_id IN (" . implode(',', array_fill(0, count($ecoles), '?')) . ")";
                    $p = array_merge($p, $ecoles);
                }
                $sql .= " ORDER BY role, nom";
                $st = $pdo->prepare($sql); $st->execute($p);
                echo json_encode($st->fetchAll());
                break;
            default:
                jsonOut(['success' => false, 'error' => 'Action inconnue.'], 400);
        }
        exit;
    }

    if ($method === 'POST') {
        $in = jsonInput();
        $to = (int)($in['receiver_id'] ?? 0);
        $body = trim((string)($in['body'] ?? ''));
        if (!$to || $body === '') jsonOut(['success' => false, 'error' => 'Destinataire et message obligatoires.'], 400);
        if ($to === $uid) jsonOut(['success' => false, 'error' => 'Vous ne pouvez pas vous écrire à vous-même.'], 400);
        if (mb_strlen($body) > 5000) jsonOut(['success' => false, 'error' => 'Message trop long (5000 caractères max).'], 400);

        $st = $pdo->prepare("SELECT id, school_id FROM users WHERE id = ? AND statut = 'ACTIF' AND deleted_at IS NULL AND role <> 'SUPER_ADMIN'");
        $st->execute([$to]);
        $dest = $st->fetch();
        if (!$dest) jsonOut(['success' => false, 'error' => 'Destinataire introuvable.'], 404);
        if (!isSuperAdmin() && !in_array((int)$dest['school_id'], ecolesMessagerie(), true)) {
            jsonOut(['success' => false, 'error' => 'Destinataire hors de votre établissement.'], 403);
        }
        $schoolId = (int)$dest['school_id'];
        $pdo->prepare("INSERT INTO messages (school_id, sender_id, receiver_id, subject, body) VALUES (?, ?, ?, ?, ?)")
            ->execute([$schoolId, $uid, $to, trim((string)($in['subject'] ?? '')) ?: null, $body]);
        $msgId = (int)$pdo->lastInsertId();
        notifyUser($pdo, $to, 'Nouveau message : ' . (trim((string)($in['subject'] ?? '')) ?: 'sans objet'), 'Vous avez un nouveau message',
            '<p>' . mh(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''))) . ' vous a écrit :</p><blockquote style="margin:10px 0;padding:10px 14px;background:#f6f7fb;border-left:3px solid #4f46e5;border-radius:6px">' . nl2br(mh(mb_substr($body, 0, 400))) . '</blockquote>',
            [], 'Lire et répondre', '/pages/welcome.php', 'message');
        jsonOut(['success' => true, 'id' => $msgId, 'message' => 'Message envoyé.']);
    }

    if ($method === 'PUT') {
        $in = jsonInput();
        if (empty($in['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
        $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?")->execute([(int)$in['id'], $uid]);
        jsonOut(['success' => true]);
    }

    jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
} catch (PDOException $e) {
    error_log('[api/messages.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
