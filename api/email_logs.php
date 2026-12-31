<?php
// api/email_logs.php — Historique des e-mails (ADMIN)
// GET ?status=&q=&limit=&offset=   |  GET ?config=1  (mode d'envoi actif)
// POST {action:'test', to}          : envoie un e-mail de test
// POST {action:'resend', id}        : renvoie un e-mail
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi('ADMIN');
$method = $_SERVER['REQUEST_METHOD'];

try {
    [$w, $p] = schoolScope('school_id');

    if ($method === 'GET') {
        if (isset($_GET['config'])) {
            $st = $pdo->prepare("SELECT status, COUNT(*) AS n FROM email_logs WHERE 1=1 $w GROUP BY status");
            $st->execute($p);
            $counts = ['SENT' => 0, 'FAILED' => 0, 'SIMULE' => 0, 'PENDING' => 0];
            foreach ($st->fetchAll() as $r) $counts[$r['status']] = (int)$r['n'];
            jsonOut(['success' => true, 'driver' => mailDriver(), 'from' => mailFrom()[0], 'counts' => $counts]);
        }
        $sql = "SELECT id, user_id, event, to_email, to_name, subject, status, error, created_at, sent_at FROM email_logs WHERE 1=1 $w";
        if (!empty($_GET['status'])) { $sql .= " AND status = ?"; $p[] = $_GET['status']; }
        if (!empty($_GET['q'])) { $sql .= " AND (to_email LIKE ? OR subject LIKE ? OR to_name LIKE ?)"; $l = '%' . $_GET['q'] . '%'; array_push($p, $l, $l, $l); }
        $limit = min(200, max(1, (int)($_GET['limit'] ?? 40))); $offset = max(0, (int)($_GET['offset'] ?? 0));
        $c = $pdo->prepare(str_replace('SELECT id, user_id, event, to_email, to_name, subject, status, error, created_at, sent_at', 'SELECT COUNT(*)', $sql));
        $c->execute($p);
        $st = $pdo->prepare($sql . " ORDER BY id DESC LIMIT $limit OFFSET $offset");
        $st->execute($p);
        jsonOut(['success' => true, 'total' => (int)$c->fetchColumn(), 'rows' => $st->fetchAll()]);
    }

    if ($method === 'POST') {
        $in = jsonInput();
        if (($in['action'] ?? '') === 'test') {
            $to = trim((string)($in['to'] ?? ''));
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) jsonOut(['success' => false, 'error' => 'Adresse e-mail invalide.'], 400);
            $html = mailTemplate('E-mail de test', '<p>Si vous lisez ce message, la configuration d\'envoi fonctionne correctement ✅</p>', ['Mode d\'envoi' => mailDriver(), 'Expéditeur' => mailFrom()[0]]);
            $id = mailQueue($pdo, $to, null, 'Test — notifications e-mail', $html, 'test', (int)$_SESSION['user_id'], currentSchoolId());
            if (!$id) jsonOut(['success' => false, 'error' => "Impossible de mettre l'e-mail en file."], 500);
            $ok = mailSendLog($pdo, $id);
            $st = $pdo->prepare("SELECT status, error FROM email_logs WHERE id = ?"); $st->execute([$id]); $r = $st->fetch();
            jsonOut(['success' => $ok, 'status' => $r['status'], 'error' => $ok ? null : ($r['error'] ?: "Échec de l'envoi."),
                     'message' => $r['status'] === 'SIMULE' ? 'Mode test : rien n\'est envoyé (MAIL_DRIVER=log).' : 'E-mail de test envoyé.'], $ok ? 200 : 502);
        }
        if (($in['action'] ?? '') === 'resend') {
            $st = $pdo->prepare("SELECT id FROM email_logs WHERE id = ? $w"); $st->execute(array_merge([(int)($in['id'] ?? 0)], $p));
            if (!$st->fetch()) jsonOut(['success' => false, 'error' => 'E-mail introuvable.'], 404);
            $ok = mailSendLog($pdo, (int)$in['id']);
            jsonOut(['success' => $ok, 'message' => $ok ? 'E-mail renvoyé.' : 'Échec du renvoi (voir le détail).'], $ok ? 200 : 502);
        }
    }
    jsonOut(['success' => false, 'error' => 'Requête invalide.'], 400);
} catch (PDOException $e) {
    error_log('[api/email_logs.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
