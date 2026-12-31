<?php
// api/portal_parent.php — Espace parent
// GET  ?action=children | overview&student_id | grades&student_id | bulletins&student_id | bulletin&student_id&id
//                       | homework&student_id | timetable&student_id | attendance&student_id | finance&student_id
//                       | pre_registrations | reclamations | niveaux
// POST ?action=pre_register {nom,prenom,date_naissance,sexe,niveau_id} | reclamation {sujet,description}
//                       | justify_absence {student_id,date,motif}
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/student_data.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi('PARENT');

try {
    $parent   = currentParent($pdo);
    $children = parentChildren($pdo, (int)$parent['id']);
    $method   = $_SERVER['REQUEST_METHOD'];
    $action   = $_GET['action'] ?? 'children';

    /** Retourne la ligne de l'enfant demandé, uniquement s'il appartient bien à ce parent. */
    $enfant = function ($id) use ($children) {
        foreach ($children as $c) if ((int)$c['id'] === (int)$id) return $c;
        jsonOut(['success' => false, 'error' => 'Enfant introuvable.'], 404);
    };

    if ($method === 'GET') {
        switch ($action) {
            case 'children':
                $out = [];
                foreach ($children as $c) { $f = sd_finance($pdo, $c); $out[] = $c + ['overview' => sd_overview($pdo, $c), 'finance' => ['attendu' => $f['attendu'], 'paye' => $f['paye'], 'reste' => $f['reste']]]; }
                echo json_encode(['success' => true, 'children' => $out]);
                break;
            case 'overview':   $c = $enfant($_GET['student_id'] ?? 0); echo json_encode(['success' => true, 'overview' => sd_overview($pdo, $c)]); break;
            case 'grades':     $c = $enfant($_GET['student_id'] ?? 0); echo json_encode(['success' => true] + sd_grades($pdo, (int)$c['id'])); break;
            case 'bulletins':  $c = $enfant($_GET['student_id'] ?? 0); echo json_encode(['success' => true, 'bulletins' => sd_bulletins($pdo, (int)$c['id'])]); break;
            case 'bulletin':   $c = $enfant($_GET['student_id'] ?? 0); echo json_encode(['success' => true, 'bulletin' => sd_bulletin_detail($pdo, (int)$c['id'], (int)($_GET['id'] ?? 0))]); break;
            case 'homework':   $c = $enfant($_GET['student_id'] ?? 0); echo json_encode(['success' => true, 'homework' => sd_homework($pdo, $c['class_id'] ? (int)$c['class_id'] : null)]); break;
            case 'timetable':  $c = $enfant($_GET['student_id'] ?? 0); echo json_encode(['success' => true, 'timetable' => sd_timetable($pdo, $c['class_id'] ? (int)$c['class_id'] : null)]); break;
            case 'attendance': $c = $enfant($_GET['student_id'] ?? 0); echo json_encode(['success' => true, 'attendance' => sd_attendance($pdo, (int)$c['id'])]); break;
            case 'finance':    $c = $enfant($_GET['student_id'] ?? 0); echo json_encode(['success' => true, 'finance' => sd_finance($pdo, $c)]); break;

            case 'pre_registrations':
                $st = $pdo->prepare("SELECT r.id, r.nom, r.prenom, r.date_naissance, r.sexe, r.statut, r.created_at, n.libelle AS niveau_libelle
                                     FROM pre_registrations r LEFT JOIN niveaux n ON n.id = r.niveau_id
                                     WHERE r.parent_id = ? ORDER BY r.created_at DESC");
                $st->execute([(int)$parent['id']]);
                echo json_encode(['success' => true, 'rows' => $st->fetchAll()]);
                break;

            case 'reclamations':
                $st = $pdo->prepare("SELECT id, sujet, description, statut, created_at FROM reclamations WHERE user_id = ? ORDER BY created_at DESC");
                $st->execute([(int)$_SESSION['user_id']]);
                echo json_encode(['success' => true, 'rows' => $st->fetchAll()]);
                break;

            case 'niveaux':
                echo json_encode(['success' => true, 'rows' => $pdo->query("SELECT id, code, libelle FROM niveaux ORDER BY id")->fetchAll()]);
                break;

            default: jsonOut(['success' => false, 'error' => 'Action inconnue.'], 400);
        }
        exit;
    }

    if ($method === 'POST') {
        $in = jsonInput();
        $sid = (int)$parent['school_id'];
        switch ($action) {
            case 'pre_register':
                $nom = trim((string)($in['nom'] ?? '')); $prenom = trim((string)($in['prenom'] ?? ''));
                if ($nom === '' || $prenom === '') jsonOut(['success' => false, 'error' => "Nom et prénom de l'enfant obligatoires."], 400);
                $sexe = in_array($in['sexe'] ?? '', ['M', 'F'], true) ? $in['sexe'] : null;
                $dn = !empty($in['date_naissance']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['date_naissance']) ? $in['date_naissance'] : null;
                $niv = !empty($in['niveau_id']) ? (int)$in['niveau_id'] : null;
                if ($niv !== null) {
                    $c = $pdo->prepare("SELECT id FROM niveaux WHERE id = ?"); $c->execute([$niv]);
                    if (!$c->fetch()) jsonOut(['success' => false, 'error' => 'Niveau invalide.'], 400);
                }
                $pdo->prepare("INSERT INTO pre_registrations (school_id, parent_id, nom, prenom, date_naissance, sexe, niveau_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$sid, (int)$parent['id'], $nom, $prenom, $dn, $sexe, $niv]);
                $newId = (int)$pdo->lastInsertId();
                notifyAdmins($pdo, $sid, "Nouvelle pré-inscription", 'Une pré-inscription attend votre décision',
                    '<p>Un parent vient de déposer une demande d\'inscription pour <strong>' . mh("$prenom $nom") . '</strong>.</p>', [], 'Traiter la demande', '/pages/admin.php', 'prereg_admin');
                notifyUser($pdo, (int)$_SESSION['user_id'], "Pré-inscription reçue", 'Demande bien reçue',
                    '<p>Nous avons bien reçu la demande d\'inscription de <strong>' . mh("$prenom $nom") . '</strong>. L\'administration vous répondra prochainement.</p>', [], null, null, 'prereg_ack');
                jsonOut(['success' => true, 'id' => $newId, 'school_id' => $sid,
                         'message' => "Demande envoyée à l'administration."]);

            case 'reclamation':
                if (trim((string)($in['sujet'] ?? '')) === '' || trim((string)($in['description'] ?? '')) === '') {
                    jsonOut(['success' => false, 'error' => 'Sujet et description obligatoires.'], 400);
                }
                $pdo->prepare("INSERT INTO reclamations (school_id, user_id, sujet, description) VALUES (?, ?, ?, ?)")
                    ->execute([$sid, (int)$_SESSION['user_id'], trim($in['sujet']), trim($in['description'])]);
                $recId = (int)$pdo->lastInsertId();
                notifyAdmins($pdo, $sid, 'Nouvelle réclamation : ' . trim($in['sujet']), 'Une réclamation a été déposée',
                    '<p>' . nl2br(mh(trim($in['description']))) . '</p>', ['Sujet' => trim($in['sujet'])], 'Voir la réclamation', '/pages/admin.php', 'reclamation_admin');
                jsonOut(['success' => true, 'id' => $recId, 'school_id' => $sid, 'message' => 'Réclamation envoyée.']);

            case 'justify_absence':
                $c = $enfant($in['student_id'] ?? 0);
                $date = (string)($in['date'] ?? '');
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || trim((string)($in['motif'] ?? '')) === '') {
                    jsonOut(['success' => false, 'error' => 'Date et motif obligatoires.'], 400);
                }
                $st = $pdo->prepare("UPDATE attendance SET justifie = 1, motif = ? WHERE student_id = ? AND date_abs = ?");
                $st->execute([trim($in['motif']), (int)$c['id'], $date]);
                if ($st->rowCount() === 0) jsonOut(['success' => false, 'error' => 'Aucune absence à cette date (ou déjà justifiée).'], 404);
                jsonOut(['success' => true, 'school_id' => $sid, 'message' => 'Absence justifiée.']);

            default: jsonOut(['success' => false, 'error' => 'Action inconnue.'], 400);
        }
    }

    jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
} catch (PDOException $e) {
    error_log('[api/portal_parent.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
