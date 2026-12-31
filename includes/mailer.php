<?php
// includes/mailer.php — Notifications par e-mail
//
// Variables d'environnement (Render / Docker / XAMPP) :
//   MAIL_DRIVER    = log (défaut : rien n'est envoyé, tout est journalisé) | smtp | brevo | resend
//   MAIL_FROM      = adresse expéditrice (ex: no-reply@votre-domaine.tn)   MAIL_FROM_NAME = École Habib Bourguiba
//   APP_URL        = https://votre-site.onrender.com   (liens dans les e-mails)
//   smtp   : SMTP_HOST, SMTP_PORT (587), SMTP_SECURE (tls|ssl), SMTP_USER, SMTP_PASS
//   brevo  : BREVO_API_KEY        (HTTP, recommandé sur Render : les ports SMTP y sont souvent bloqués)
//   resend : RESEND_API_KEY
//
// Les e-mails sont mis en file (table email_logs) puis envoyés APRÈS la réponse HTTP :
// l'utilisateur n'attend jamais le serveur de mail.

require_once __DIR__ . '/auth.php';

function mailDriver(): string {
    $d = strtolower((string)(getenv('MAIL_DRIVER') ?: 'log'));
    return in_array($d, ['smtp', 'brevo', 'resend', 'log'], true) ? $d : 'log';
}
function mailFrom(): array {
    return [getenv('MAIL_FROM') ?: 'no-reply@ecole.local', getenv('MAIL_FROM_NAME') ?: 'École Habib Bourguiba'];
}
function appUrl(): string {
    $u = getenv('APP_URL');
    if ($u) return rtrim($u, '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

/** Nettoie une valeur destinée à un en-tête (anti-injection CRLF). */
function mailHeaderSafe(string $s): string { return trim(preg_replace('/[\r\n]+/', ' ', $s)); }
function mh(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

/**
 * Gabarit HTML professionnel. $bodyHtml doit déjà être échappé par l'appelant (utiliser mh()).
 * $facts = ['Libellé' => 'Valeur', ...] affiché sous forme de tableau.
 */
function mailTemplate(string $title, string $bodyHtml, array $facts = [], ?string $ctaLabel = null, ?string $ctaPath = null): string {
    $rows = '';
    foreach ($facts as $k => $v) {
        $rows .= '<tr><td style="padding:9px 14px;border-bottom:1px solid #eef0f6;color:#667085;font-size:13px">' . mh((string)$k)
              . '</td><td style="padding:9px 14px;border-bottom:1px solid #eef0f6;font-weight:600;color:#1b2233;font-size:14px;text-align:right">' . mh((string)$v) . '</td></tr>';
    }
    $factsHtml = $rows ? '<table role="presentation" width="100%" cellspacing="0" style="margin:18px 0;border:1px solid #eef0f6;border-radius:10px;border-collapse:separate">' . $rows . '</table>' : '';
    $cta = '';
    if ($ctaLabel && $ctaPath) {
        $cta = '<p style="text-align:center;margin:26px 0 6px"><a href="' . mh(appUrl() . $ctaPath) . '" style="background:#4f46e5;color:#ffffff;text-decoration:none;padding:13px 26px;border-radius:10px;font-weight:700;display:inline-block">' . mh($ctaLabel) . '</a></p>';
    }
    [, $fromName] = mailFrom();
    return '<!DOCTYPE html><html lang="fr"><body style="margin:0;background:#f3f5fb;font-family:Segoe UI,Arial,sans-serif">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:28px 12px">'
        . '<table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 6px 24px rgba(30,40,90,.08)">'
        . '<tr><td style="background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:26px 30px;color:#fff"><div style="font-size:13px;opacity:.85;letter-spacing:.4px">' . mh($fromName) . '</div>'
        . '<div style="font-size:22px;font-weight:700;margin-top:4px">' . mh($title) . '</div></td></tr>'
        . '<tr><td style="padding:28px 30px;color:#344054;font-size:15px;line-height:1.6">' . $bodyHtml . $factsHtml . $cta . '</td></tr>'
        . '<tr><td style="padding:16px 30px;background:#fafbfe;color:#98a2b3;font-size:12px;text-align:center">Message automatique de la plateforme de gestion scolaire — merci de ne pas répondre à cet e-mail.</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/** Met un e-mail en file d'attente. Retourne l'id du log (ou null). */
function mailQueue(PDO $pdo, ?string $toEmail, ?string $toName, string $subject, string $html, string $event = '', ?int $userId = null, ?int $schoolId = null): ?int {
    static $count = 0;
    if (!$toEmail || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) return null;
    if (++$count > 300) return null; // garde-fou : jamais plus de 300 e-mails par requête
    try {
        $pdo->prepare("INSERT INTO email_logs (school_id, user_id, event, to_email, to_name, subject, body, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDING')")
            ->execute([$schoolId, $userId, $event ?: null, $toEmail, $toName !== null ? mb_substr(mailHeaderSafe($toName), 0, 190) : null, mb_substr(mailHeaderSafe($subject), 0, 250), $html]);
        $id = (int)$pdo->lastInsertId();
    } catch (Throwable $e) { error_log('[mail queue] ' . $e->getMessage()); return null; }

    static $registered = false;
    if (!$registered) {
        $registered = true;
        register_shutdown_function(function () use ($pdo) {
            // Termine d'abord la réponse HTTP, puis envoie.
            while (ob_get_level() > 0) @ob_end_flush();
            if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
            mailFlush($pdo);
        });
    }
    return $id;
}

/** Envoie tous les e-mails PENDING (appelé après la réponse). */
function mailFlush(PDO $pdo, int $limit = 50): void {
    try {
        $rows = $pdo->query("SELECT id FROM email_logs WHERE status = 'PENDING' ORDER BY id LIMIT " . (int)$limit)->fetchAll(PDO::FETCH_COLUMN);
        foreach ($rows as $id) mailSendLog($pdo, (int)$id);
    } catch (Throwable $e) { error_log('[mail flush] ' . $e->getMessage()); }
}

/** Envoie un log précis et met à jour son statut. Retourne true si envoyé/simulé. */
function mailSendLog(PDO $pdo, int $id): bool {
    $st = $pdo->prepare("SELECT * FROM email_logs WHERE id = ?");
    $st->execute([$id]);
    $m = $st->fetch();
    if (!$m) return false;
    $driver = mailDriver();
    try {
        if ($driver === 'log') {
            $pdo->prepare("UPDATE email_logs SET status = 'SIMULE', error = ?, sent_at = NOW() WHERE id = ?")->execute(['MAIL_DRIVER=log : e-mail non envoyé (mode test).', $id]);
            return true;
        }
        [$from, $fromName] = mailFrom();
        $ok = false; $err = null;
        if ($driver === 'smtp')       [$ok, $err] = mailViaSmtp($m, $from, $fromName);
        elseif ($driver === 'brevo')  [$ok, $err] = mailViaBrevo($m, $from, $fromName);
        elseif ($driver === 'resend') [$ok, $err] = mailViaResend($m, $from, $fromName);
        $pdo->prepare("UPDATE email_logs SET status = ?, error = ?, sent_at = NOW() WHERE id = ?")->execute([$ok ? 'SENT' : 'FAILED', $ok ? null : mb_substr((string)$err, 0, 480), $id]);
        return $ok;
    } catch (Throwable $e) {
        $pdo->prepare("UPDATE email_logs SET status = 'FAILED', error = ? WHERE id = ?")->execute([mb_substr($e->getMessage(), 0, 480), $id]);
        return false;
    }
}

/* ------------------------------------------------------------------ drivers ---- */

function httpJsonPost(string $url, array $headers, array $payload): array {
    $ctx = stream_context_create(['http' => [
        'method' => 'POST', 'timeout' => 12, 'ignore_errors' => true,
        'header' => implode("\r\n", array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers)),
        'content' => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    $status = 0;
    foreach (($http_response_header ?? []) as $h) if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $mm)) $status = (int)$mm[1];
    return [$status, (string)$body];
}

function mailViaBrevo(array $m, string $from, string $fromName): array {
    $key = getenv('BREVO_API_KEY');
    if (!$key) return [false, 'BREVO_API_KEY manquante.'];
    [$s, $b] = httpJsonPost('https://api.brevo.com/v3/smtp/email', ['api-key: ' . $key], [
        'sender' => ['email' => $from, 'name' => $fromName], 'to' => [['email' => $m['to_email'], 'name' => $m['to_name'] ?: $m['to_email']]],
        'subject' => $m['subject'], 'htmlContent' => $m['body'],
    ]);
    return [$s >= 200 && $s < 300, "HTTP $s " . mb_substr($b, 0, 200)];
}
function mailViaResend(array $m, string $from, string $fromName): array {
    $key = getenv('RESEND_API_KEY');
    if (!$key) return [false, 'RESEND_API_KEY manquante.'];
    [$s, $b] = httpJsonPost('https://api.resend.com/emails', ['Authorization: Bearer ' . $key], [
        'from' => "$fromName <$from>", 'to' => [$m['to_email']], 'subject' => $m['subject'], 'html' => $m['body'],
    ]);
    return [$s >= 200 && $s < 300, "HTTP $s " . mb_substr($b, 0, 200)];
}

/** Client SMTP minimal (AUTH LOGIN, STARTTLS ou SSL). */
function mailViaSmtp(array $m, string $from, string $fromName): array {
    $host = getenv('SMTP_HOST'); $port = (int)(getenv('SMTP_PORT') ?: 587);
    $secure = strtolower((string)(getenv('SMTP_SECURE') ?: 'tls')); $user = getenv('SMTP_USER'); $pass = getenv('SMTP_PASS');
    if (!$host) return [false, 'SMTP_HOST manquant.'];
    $errno = 0; $errstr = '';
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 10);
    if (!$fp) return [false, "Connexion SMTP impossible : $errstr"];
    stream_set_timeout($fp, 10);
    $read = function () use ($fp) { $r = ''; while (($l = fgets($fp, 515)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $r; };
    $cmd = function (string $c, string $ok) use ($fp, $read) { if ($c !== '') fwrite($fp, $c . "\r\n"); $r = $read(); return [strpos($r, $ok) === 0, $r]; };
    try {
        [$a, $r] = $cmd('', '220'); if (!$a) throw new RuntimeException($r);
        $ehlo = $_SERVER['SERVER_NAME'] ?? 'localhost';
        [$a, $r] = $cmd("EHLO $ehlo", '250'); if (!$a) throw new RuntimeException($r);
        if ($secure === 'tls') {
            [$a, $r] = $cmd('STARTTLS', '220'); if (!$a) throw new RuntimeException($r);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('TLS impossible.');
            [$a, $r] = $cmd("EHLO $ehlo", '250'); if (!$a) throw new RuntimeException($r);
        }
        if ($user) {
            [$a, $r] = $cmd('AUTH LOGIN', '334'); if (!$a) throw new RuntimeException($r);
            [$a, $r] = $cmd(base64_encode($user), '334'); if (!$a) throw new RuntimeException($r);
            [$a, $r] = $cmd(base64_encode((string)$pass), '235'); if (!$a) throw new RuntimeException('Authentification SMTP refusée.');
        }
        [$a, $r] = $cmd("MAIL FROM:<$from>", '250'); if (!$a) throw new RuntimeException($r);
        [$a, $r] = $cmd('RCPT TO:<' . $m['to_email'] . '>', '250'); if (!$a) throw new RuntimeException($r);
        [$a, $r] = $cmd('DATA', '354'); if (!$a) throw new RuntimeException($r);
        $enc = fn($s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $msg = 'From: ' . $enc($fromName) . " <$from>\r\n" . 'To: ' . ($m['to_name'] ? $enc($m['to_name']) . ' ' : '') . '<' . $m['to_email'] . ">\r\n"
             . 'Subject: ' . $enc($m['subject']) . "\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n"
             . 'Date: ' . date('r') . "\r\n\r\n" . chunk_split(base64_encode($m['body']));
        fwrite($fp, $msg . "\r\n.\r\n");
        $r = $read(); if (strpos($r, '250') !== 0) throw new RuntimeException($r);
        fwrite($fp, "QUIT\r\n"); fclose($fp);
        return [true, null];
    } catch (Throwable $e) { @fclose($fp); return [false, $e->getMessage()]; }
}

/* ------------------------------------------------------------ helpers métier ---- */

/** Notifie un utilisateur (par id). $facts = tableau libellé→valeur. */
function notifyUser(PDO $pdo, int $userId, string $subject, string $title, string $bodyHtml, array $facts = [], ?string $ctaLabel = null, ?string $ctaPath = null, string $event = '', bool $allowInactive = false): void {
    $st = $pdo->prepare("SELECT id, email, prenom, nom, school_id, statut FROM users WHERE id = ? AND deleted_at IS NULL");
    $st->execute([$userId]);
    $u = $st->fetch();
    if (!$u || (!$allowInactive && $u['statut'] !== 'ACTIF')) return;
    $name = trim($u['prenom'] . ' ' . $u['nom']);
    $html = mailTemplate($title, '<p>Bonjour <strong>' . mh($name) . '</strong>,</p>' . $bodyHtml, $facts, $ctaLabel, $ctaPath);
    mailQueue($pdo, $u['email'], $name, $subject, $html, $event, (int)$u['id'], $u['school_id'] !== null ? (int)$u['school_id'] : null);
}

/** Notifie les parents (et optionnellement l'élève lui-même) d'un élève. */
function notifyStudentFamily(PDO $pdo, int $studentId, string $subject, string $title, string $bodyHtml, array $facts = [], ?string $ctaLabel = null, ?string $ctaPath = null, string $event = '', bool $includeStudent = false): void {
    $st = $pdo->prepare("SELECT s.user_id AS stu_user, p.user_id AS par_user FROM students s LEFT JOIN parents p ON p.id = s.parent_id WHERE s.id = ?");
    $st->execute([$studentId]);
    $r = $st->fetch();
    if (!$r) return;
    if ($r['par_user']) notifyUser($pdo, (int)$r['par_user'], $subject, $title, $bodyHtml, $facts, $ctaLabel, $ctaPath ? '/pages/parent.php' : null, $event);
    if ($includeStudent && $r['stu_user']) notifyUser($pdo, (int)$r['stu_user'], $subject, $title, $bodyHtml, $facts, $ctaLabel, $ctaPath ? '/pages/eleve.php' : null, $event);
}

/** Notifie toute une classe (parents + élèves). */
function notifyClassFamilies(PDO $pdo, int $classId, string $subject, string $title, string $bodyHtml, array $facts = [], string $event = ''): void {
    $st = $pdo->prepare("SELECT id FROM students WHERE class_id = ? AND deleted_at IS NULL AND statut = 'ACTIF'");
    $st->execute([$classId]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $sid) notifyStudentFamily($pdo, (int)$sid, $subject, $title, $bodyHtml, $facts, 'Ouvrir mon espace', '/pages/parent.php', $event, true);
}

/** Notifie les administrateurs d'une école. */
function notifyAdmins(PDO $pdo, ?int $schoolId, string $subject, string $title, string $bodyHtml, array $facts = [], ?string $ctaLabel = null, ?string $ctaPath = null, string $event = ''): void {
    if ($schoolId === null) return;
    $st = $pdo->prepare("SELECT id FROM users WHERE school_id = ? AND role = 'ADMIN' AND statut = 'ACTIF' AND deleted_at IS NULL");
    $st->execute([$schoolId]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $uid) notifyUser($pdo, (int)$uid, $subject, $title, $bodyHtml, $facts, $ctaLabel, $ctaPath, $event);
}
