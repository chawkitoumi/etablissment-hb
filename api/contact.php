<?php
// api/contact.php — formulaire de contact public (page d'accueil) : enregistré + e-mail aux admins
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
$in = jsonInput();
$nom = trim((string)($in['nom'] ?? '')); $email = trim((string)($in['email'] ?? '')); $msg = trim((string)($in['message'] ?? ''));
$schoolId = !empty($in['school_id']) ? (int)$in['school_id'] : 1;
if ($nom === '' || $msg === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['success' => false, 'error' => 'Nom, e-mail valide et message obligatoires.'], 400);
if (mb_strlen($msg) > 1000 || mb_strlen($nom) > 150) jsonOut(['success' => false, 'error' => 'Message trop long.'], 400);

try {
    // 5 messages / heure / IP
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $c = $pdo->prepare("SELECT COUNT(*) FROM contact_messages WHERE ip_address = ? AND created_at >= (NOW() - INTERVAL 1 HOUR)");
    $c->execute([$ip]);
    if ((int)$c->fetchColumn() >= 5) jsonOut(['success' => false, 'error' => 'Trop de messages envoyés. Réessayez plus tard.'], 429);

    $s = $pdo->prepare("SELECT id FROM schools WHERE id = ? AND status = 'ACTIVE' AND deleted_at IS NULL");
    $s->execute([$schoolId]);
    if (!$s->fetchColumn()) jsonOut(['success' => false, 'error' => 'École invalide.'], 400);

    $pdo->prepare("INSERT INTO contact_messages (school_id, nom, email, message, ip_address) VALUES (?, ?, ?, ?, ?)")->execute([$schoolId, $nom, $email, $msg, $ip]);
    notifyAdmins($pdo, $schoolId, 'Nouveau message de contact', 'Message reçu via le site',
        '<p>' . nl2br(mh($msg)) . '</p>', ['De' => $nom, 'E-mail' => $email], 'Ouvrir la messagerie du site', '/pages/admin.php', 'contact');
    jsonOut(['success' => true, 'message' => "Message envoyé au secrétariat de l'établissement."]);
} catch (PDOException $e) {
    error_log('[contact] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
