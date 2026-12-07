<?php
// api/portal_teacher.php — Espace enseignant (toutes les actions via ?action=)
// GET  overview | classes | students&class_id | evaluations | grades&evaluation_id | stats&class_id&trimestre
//      homework | attendance&class_id&date | timetable
// POST create_evaluation | update_evaluation | save_grades | create_homework | update_homework | message_class | save_attendance
// DELETE delete_evaluation&id | delete_homework&id
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi('ENSEIGNANT');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$teacher = currentTeacher($pdo);
$tid = (int)$teacher['id'];
$sid = (int)$teacher['school_id'];

/** Le couple (classe, matière) est-il enseigné par cet enseignant ? */
function peutEnseigner(PDO $pdo, int $tid, int $classId, int $subjectId): bool {
    $st = $pdo->prepare("SELECT 1 FROM teacher_assignments WHERE teacher_id = ? AND class_id = ? AND subject_id = ?");
    $st->execute([$tid, $classId, $subjectId]);
    return (bool)$st->fetchColumn();
}

/** Charge une évaluation modifiable par l'enseignant ou termine avec 403/404. */
function evaluationAutorisee(PDO $pdo, int $tid, int $sid, int $evalId): array {
    $st = $pdo->prepare("SELECT * FROM evaluations WHERE id = ? AND school_id = ?");
    $st->execute([$evalId, $sid]);
    $e = $st->fetch();
    if (!$e) jsonOut(['success' => false, 'error' => 'Évaluation introuvable.'], 404);
    if ((int)$e['teacher_id'] !== $tid && !peutEnseigner($pdo, $tid, (int)$e['class_id'], (int)$e['subject_id'])) {
        jsonOut(['success' => false, 'error' => "Vous n'enseignez pas cette matière dans cette classe."], 403);
    }
    return $e;
}

function classeAutorisee(PDO $pdo, int $tid, int $classId): void {
    if (!in_array($classId, teacherClassIds($pdo, $tid), true)) {
        jsonOut(['success' => false, 'error' => "Cette classe ne fait pas partie de vos classes."], 403);
    }
}

function elevesDeClasse(PDO $pdo, int $classId, int $sid): array {
    $st = $pdo->prepare("SELECT id, nom, prenom, matricule, sexe FROM students
                         WHERE class_id = ? AND school_id = ? AND deleted_at IS NULL AND statut = 'ACTIF' ORDER BY nom, prenom");
    $st->execute([$classId, $sid]);
    return $st->fetchAll();
}

try {
    // ======================= GET =======================
    if ($method === 'GET') {
        switch ($action) {

            case 'overview':
                $classIds = teacherClassIds($pdo, $tid);
                $nbEleves = 0;
                if ($classIds) {
                    $in = implode(',', array_fill(0, count($classIds), '?'));
                    $st = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class_id IN ($in) AND deleted_at IS NULL AND statut='ACTIF'");
                    $st->execute($classIds);
                    $nbEleves = (int)$st->fetchColumn();
                }
                $st = $pdo->prepare("SELECT COUNT(*) FROM evaluations WHERE teacher_id = ?");
                $st->execute([$tid]);
                $nbEval = (int)$st->fetchColumn();
                $st = $pdo->prepare("SELECT COUNT(*) FROM evaluations e WHERE e.teacher_id = ? AND NOT EXISTS (SELECT 1 FROM grades g WHERE g.evaluation_id = e.id)");
                $st->execute([$tid]);
                $aCorriger = (int)$st->fetchColumn();
                $st = $pdo->prepare("SELECT COUNT(*) FROM homework WHERE teacher_id = ? AND deleted_at IS NULL AND date_limite >= CURDATE()");
                $st->execute([$tid]);
                $devoirsActifs = (int)$st->fetchColumn();

                $jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi'];
                $jour = $jours[(int)date('N')] ?? null;
                $cours = [];
                if ($jour) {
                    $st = $pdo->prepare("SELECT t.heure_debut, t.heure_fin, c.nom AS classe, s.nom AS matiere, r.nom AS salle
                                         FROM timetable t JOIN school_classes c ON c.id = t.class_id
                                         JOIN subjects s ON s.id = t.subject_id JOIN rooms r ON r.id = t.room_id
                                         WHERE t.teacher_id = ? AND t.jour = ? AND t.annee_scolaire = ? ORDER BY t.heure_debut");
                    $st->execute([$tid, $jour, anneeCourante($pdo)]);
                    $cours = $st->fetchAll();
                }
                // Données graphiques : moyenne par classe, élèves en difficulté, évolution des dernières évaluations
                $parClasse = []; $difficulte = []; $evolution = [];
                if ($classIds) {
                    $in = implode(',', array_fill(0, count($classIds), '?'));
                    $st = $pdo->prepare("SELECT c.nom AS classe, ROUND(AVG(g.note / e.bareme * 20), 2) AS moyenne FROM grades g
                                         JOIN evaluations e ON e.id = g.evaluation_id JOIN school_classes c ON c.id = e.class_id
                                         WHERE e.class_id IN ($in) AND g.note IS NOT NULL GROUP BY c.id ORDER BY c.nom");
                    $st->execute($classIds); $parClasse = $st->fetchAll();
                    $st = $pdo->prepare("SELECT s.id, CONCAT(s.prenom, ' ', s.nom) AS eleve, c.nom AS classe, ROUND(AVG(g.note / e.bareme * 20), 2) AS moyenne
                                         FROM grades g JOIN evaluations e ON e.id = g.evaluation_id JOIN students s ON s.id = g.student_id AND s.deleted_at IS NULL
                                         JOIN school_classes c ON c.id = s.class_id
                                         WHERE e.class_id IN ($in) AND g.note IS NOT NULL GROUP BY s.id HAVING moyenne < 10 ORDER BY moyenne ASC LIMIT 5");
                    $st->execute($classIds); $difficulte = $st->fetchAll();
                }
                $st = $pdo->prepare("SELECT e.titre, e.date_eval, ROUND(AVG(g.note / e.bareme * 20), 2) AS moyenne FROM evaluations e
                                     JOIN grades g ON g.evaluation_id = e.id AND g.note IS NOT NULL WHERE e.teacher_id = ?
                                     GROUP BY e.id ORDER BY e.date_eval DESC LIMIT 8");
                $st->execute([$tid]); $evolution = array_reverse($st->fetchAll());
                $absSemaine = 0;
                if ($classIds) {
                    $in = implode(',', array_fill(0, count($classIds), '?'));
                    $st = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE class_id IN ($in) AND type = 'ABSENT' AND date_abs >= (CURDATE() - INTERVAL 7 DAY)");
                    $st->execute($classIds); $absSemaine = (int)$st->fetchColumn();
                }
                echo json_encode(['success' => true,
                    'graphiques' => ['par_classe' => $parClasse, 'en_difficulte' => $difficulte, 'evolution' => $evolution, 'absences_semaine' => $absSemaine],
                    'teacher' => ['nom' => $teacher['nom'], 'prenom' => $teacher['prenom'], 'matricule' => $teacher['matricule'], 'specialite' => $teacher['specialite']],
                    'kpis' => ['classes' => count($classIds), 'eleves' => $nbEleves, 'evaluations' => $nbEval,
                               'a_corriger' => $aCorriger, 'devoirs_actifs' => $devoirsActifs],
                    'cours_du_jour' => $cours]);
                break;

            case 'classes':
                $st = $pdo->prepare("SELECT a.class_id, a.subject_id, c.nom AS classe_nom, s.nom AS matiere_nom,
                                            (SELECT COUNT(*) FROM students st WHERE st.class_id = a.class_id AND st.deleted_at IS NULL AND st.statut='ACTIF') AS effectif
                                     FROM teacher_assignments a
                                     JOIN school_classes c ON c.id = a.class_id AND c.deleted_at IS NULL
                                     JOIN subjects s ON s.id = a.subject_id
                                     WHERE a.teacher_id = ? ORDER BY c.nom, s.nom");
                $st->execute([$tid]);
                echo json_encode($st->fetchAll());
                break;

            case 'students':
                $cid = (int)($_GET['class_id'] ?? 0);
                classeAutorisee($pdo, $tid, $cid);
                $st = $pdo->prepare("SELECT s.id, s.nom, s.prenom, s.matricule, s.sexe, pa.user_id AS parent_user_id,
                                            CONCAT(pu.prenom, ' ', pu.nom) AS parent_nom,
                                            (SELECT ROUND(AVG(g.note / e.bareme * 20), 2) FROM grades g JOIN evaluations e ON e.id = g.evaluation_id WHERE g.student_id = s.id AND g.note IS NOT NULL) AS moyenne,
                                            (SELECT COUNT(*) FROM attendance a WHERE a.student_id = s.id AND a.type = 'ABSENT') AS absences
                                     FROM students s LEFT JOIN parents pa ON pa.id = s.parent_id LEFT JOIN users pu ON pu.id = pa.user_id
                                     WHERE s.class_id = ? AND s.school_id = ? AND s.deleted_at IS NULL AND s.statut = 'ACTIF' ORDER BY s.nom, s.prenom");
                $st->execute([$cid, $sid]);
                echo json_encode($st->fetchAll());
                break;

            case 'evaluations':
                $sql = "SELECT e.id, e.titre, e.class_id, e.subject_id, e.type, e.trimestre, e.date_eval, e.bareme, e.coefficient,
                               c.nom AS classe_nom, s.nom AS matiere_nom,
                               (SELECT COUNT(*) FROM grades g WHERE g.evaluation_id = e.id AND g.note IS NOT NULL) AS nb_notes,
                               (SELECT AVG(g.note / e.bareme * 20) FROM grades g WHERE g.evaluation_id = e.id AND g.note IS NOT NULL) AS moyenne
                        FROM evaluations e JOIN school_classes c ON c.id = e.class_id JOIN subjects s ON s.id = e.subject_id
                        WHERE e.teacher_id = ? AND e.school_id = ?";
                $p = [$tid, $sid];
                if (!empty($_GET['class_id'])) { $sql .= " AND e.class_id = ?"; $p[] = (int)$_GET['class_id']; }
                $sql .= " ORDER BY e.date_eval DESC";
                $st = $pdo->prepare($sql); $st->execute($p);
                $rows = $st->fetchAll();
                foreach ($rows as &$r) $r['moyenne'] = $r['moyenne'] !== null ? round((float)$r['moyenne'], 2) : null;
                echo json_encode($rows);
                break;

            case 'grades':
                $e = evaluationAutorisee($pdo, $tid, $sid, (int)($_GET['evaluation_id'] ?? 0));
                $st = $pdo->prepare("SELECT s.id AS student_id, s.nom, s.prenom, s.matricule, g.note, g.commentaire
                                     FROM students s LEFT JOIN grades g ON g.student_id = s.id AND g.evaluation_id = ?
                                     WHERE s.class_id = ? AND s.school_id = ? AND s.deleted_at IS NULL AND s.statut = 'ACTIF'
                                     ORDER BY s.nom, s.prenom");
                $st->execute([(int)$e['id'], (int)$e['class_id'], $sid]);
                echo json_encode(['success' => true, 'evaluation' => $e, 'rows' => $st->fetchAll()]);
                break;

            case 'stats':
                $cid = (int)($_GET['class_id'] ?? 0);
                classeAutorisee($pdo, $tid, $cid);
                $tri = $_GET['trimestre'] ?? 'T1';
                if (!in_array($tri, ['T1', 'T2', 'T3'], true)) jsonOut(['success' => false, 'error' => 'Trimestre invalide.'], 400);
                $out = [];
                foreach (elevesDeClasse($pdo, $cid, $sid) as $el) {
                    $d = detailMoyennesEleve($pdo, (int)$el['id'], $tri);
                    $out[] = ['student_id' => (int)$el['id'], 'nom' => $el['nom'], 'prenom' => $el['prenom'], 'moyenne' => $d['moyenne']];
                }
                $moys = array_values(array_filter(array_column($out, 'moyenne'), fn($m) => $m !== null));
                $distrib = ['0-5' => 0, '5-10' => 0, '10-15' => 0, '15-20' => 0];
                foreach ($moys as $m) {
                    if ($m < 5) $distrib['0-5']++; elseif ($m < 10) $distrib['5-10']++; elseif ($m < 15) $distrib['10-15']++; else $distrib['15-20']++;
                }
                usort($out, fn($a, $b) => ($b['moyenne'] ?? -1) <=> ($a['moyenne'] ?? -1));
                echo json_encode(['success' => true, 'eleves' => $out,
                    'moyenne_classe' => $moys ? round(array_sum($moys) / count($moys), 2) : null,
                    'meilleure' => $moys ? max($moys) : null, 'plus_faible' => $moys ? min($moys) : null,
                    'taux_reussite' => $moys ? round(count(array_filter($moys, fn($m) => $m >= 10)) / count($moys) * 100) : null,
                    'distribution' => $distrib]);
                break;

            case 'homework':
                $st = $pdo->prepare("SELECT h.id, h.titre, h.description, h.date_limite, h.class_id, h.subject_id, c.nom AS classe_nom, s.nom AS matiere_nom
                                     FROM homework h JOIN school_classes c ON c.id = h.class_id JOIN subjects s ON s.id = h.subject_id
                                     WHERE h.teacher_id = ? AND h.deleted_at IS NULL ORDER BY h.date_limite DESC");
                $st->execute([$tid]);
                echo json_encode($st->fetchAll());
                break;

            case 'attendance':
                $cid = (int)($_GET['class_id'] ?? 0);
                classeAutorisee($pdo, $tid, $cid);
                $date = $_GET['date'] ?? date('Y-m-d');
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) jsonOut(['success' => false, 'error' => 'Date invalide.'], 400);
                $st = $pdo->prepare("SELECT s.id AS student_id, s.nom, s.prenom, a.type, COALESCE(a.justifie,0) AS justifie, a.motif
                                     FROM students s LEFT JOIN attendance a ON a.student_id = s.id AND a.date_abs = ?
                                     WHERE s.class_id = ? AND s.school_id = ? AND s.deleted_at IS NULL AND s.statut='ACTIF' ORDER BY s.nom, s.prenom");
                $st->execute([$date, $cid, $sid]);
                echo json_encode($st->fetchAll());
                break;

            case 'timetable':
                $st = $pdo->prepare("SELECT t.jour, t.heure_debut, t.heure_fin, c.nom AS classe, s.nom AS matiere, r.nom AS salle
                                     FROM timetable t JOIN school_classes c ON c.id = t.class_id
                                     JOIN subjects s ON s.id = t.subject_id JOIN rooms r ON r.id = t.room_id
                                     WHERE t.teacher_id = ? AND t.annee_scolaire = ?
                                     ORDER BY FIELD(t.jour,'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'), t.heure_debut");
                $st->execute([$tid, anneeCourante($pdo)]);
                echo json_encode($st->fetchAll());
                break;

            default:
                jsonOut(['success' => false, 'error' => 'Action inconnue.'], 400);
        }
        exit;
    }

    // ======================= POST =======================
    if ($method === 'POST') {
        $in = jsonInput();
        switch ($action) {

            case 'create_evaluation':
                $cid = (int)($in['class_id'] ?? 0); $subj = (int)($in['subject_id'] ?? 0);
                if (trim((string)($in['titre'] ?? '')) === '' || !$cid || !$subj) jsonOut(['success' => false, 'error' => 'Titre, classe et matière obligatoires.'], 400);
                if (!peutEnseigner($pdo, $tid, $cid, $subj)) jsonOut(['success' => false, 'error' => "Vous n'enseignez pas cette matière dans cette classe."], 403);
                $type = in_array($in['type'] ?? '', ['CONTINU', 'EXAMEN'], true) ? $in['type'] : 'CONTINU';
                $tri  = in_array($in['trimestre'] ?? '', ['T1', 'T2', 'T3'], true) ? $in['trimestre'] : 'T1';
                $date = $in['date_eval'] ?? date('Y-m-d');
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) jsonOut(['success' => false, 'error' => 'Date invalide.'], 400);
                $bareme = (float)($in['bareme'] ?? 20); $coef = (float)($in['coefficient'] ?? 1);
                if ($bareme <= 0 || $coef <= 0) jsonOut(['success' => false, 'error' => 'Barème et coefficient doivent être positifs.'], 400);
                $pdo->prepare("INSERT INTO evaluations (school_id, titre, class_id, subject_id, teacher_id, type, trimestre, date_eval, bareme, coefficient)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$sid, trim($in['titre']), $cid, $subj, $tid, $type, $tri, $date, $bareme, $coef]);
                jsonOut(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'school_id' => $sid, 'message' => 'Évaluation créée.']);

            case 'save_grades':
                $e = evaluationAutorisee($pdo, $tid, $sid, (int)($in['evaluation_id'] ?? 0));
                $grades = $in['grades'] ?? [];
                if (!is_array($grades)) jsonOut(['success' => false, 'error' => 'Format invalide.'], 400);
                $ok = array_column(elevesDeClasse($pdo, (int)$e['class_id'], $sid), 'id');
                $ok = array_map('intval', $ok);
                $pdo->beginTransaction();
                try {
                    $n = 0; $changed = [];
                    $prev = $pdo->prepare("SELECT note FROM grades WHERE evaluation_id = ? AND student_id = ?");
                    $up = $pdo->prepare("INSERT INTO grades (evaluation_id, student_id, note, commentaire) VALUES (?, ?, ?, ?)
                                         ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire)");
                    $del = $pdo->prepare("DELETE FROM grades WHERE evaluation_id = ? AND student_id = ?");
                    foreach ($grades as $g) {
                        $stu = (int)($g['student_id'] ?? 0);
                        if (!in_array($stu, $ok, true)) throw new InvalidArgumentException("Élève #$stu hors de la classe.");
                        $raw = $g['note'] ?? null;
                        if ($raw === null || $raw === '') { $del->execute([(int)$e['id'], $stu]); continue; }
                        if (!is_numeric($raw) || (float)$raw < 0 || (float)$raw > (float)$e['bareme']) {
                            throw new InvalidArgumentException("Note invalide (doit être entre 0 et " . (float)$e['bareme'] . ").");
                        }
                        $prev->execute([(int)$e['id'], $stu]);
                        $old = $prev->fetchColumn();
                        if ($old === false || $old === null || (float)$old !== (float)$raw) $changed[] = [$stu, (float)$raw, trim((string)($g['commentaire'] ?? ''))];
                        $up->execute([(int)$e['id'], $stu, (float)$raw, trim((string)($g['commentaire'] ?? '')) ?: null]);
                        $n++;
                    }
                    $pdo->commit();
                } catch (InvalidArgumentException $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    jsonOut(['success' => false, 'error' => $ex->getMessage()], 400);
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    throw $ex;
                }
                $sn = $pdo->prepare("SELECT nom FROM subjects WHERE id = ?"); $sn->execute([(int)$e['subject_id']]);
                $matiereNom = (string)$sn->fetchColumn();
                foreach ($changed as [$stuId, $noteVal, $com]) {
                    notifyStudentFamily($pdo, $stuId, 'Nouvelle note en ' . $matiereNom, 'Une nouvelle note est disponible',
                        '<p>Une note vient d\'être publiée pour l\'évaluation <strong>' . mh((string)$e['titre']) . '</strong>.</p>' . ($com !== '' ? '<p><em>« ' . mh($com) . ' »</em></p>' : ''),
                        ['Matière' => $matiereNom, 'Note' => rtrim(rtrim(number_format($noteVal, 2, ',', ''), '0'), ',') . ' / ' . (float)$e['bareme'], 'Trimestre' => (string)$e['trimestre']],
                        'Voir mes notes', '/pages/parent.php', 'grade', true);
                }
                jsonOut(['success' => true, 'id' => (int)$e['id'], 'school_id' => $sid, 'message' => "$n note(s) enregistrée(s).",
                         'audit_description' => "Saisie de notes — « {$e['titre']} » ($n notes)"]);

            case 'create_homework':
                $cid = (int)($in['class_id'] ?? 0); $subj = (int)($in['subject_id'] ?? 0);
                if (trim((string)($in['titre'] ?? '')) === '' || !$cid || !$subj || empty($in['date_limite'])) {
                    jsonOut(['success' => false, 'error' => 'Titre, classe, matière et date limite obligatoires.'], 400);
                }
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$in['date_limite'])) jsonOut(['success' => false, 'error' => 'Date invalide.'], 400);
                if (!peutEnseigner($pdo, $tid, $cid, $subj)) jsonOut(['success' => false, 'error' => "Vous n'enseignez pas cette matière dans cette classe."], 403);
                $pdo->prepare("INSERT INTO homework (school_id, class_id, subject_id, teacher_id, titre, description, date_limite) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$sid, $cid, $subj, $tid, trim($in['titre']), $in['description'] ?? null, $in['date_limite']]);
                $hwId = (int)$pdo->lastInsertId();
                $sn = $pdo->prepare("SELECT nom FROM subjects WHERE id = ?"); $sn->execute([$subj]);
                notifyClassFamilies($pdo, $cid, 'Nouveau devoir : ' . trim($in['titre']), 'Nouveau devoir publié',
                    '<p>Un nouveau devoir a été ajouté.</p>' . (!empty($in['description']) ? '<p>' . nl2br(mh((string)$in['description'])) . '</p>' : ''),
                    ['Devoir' => trim($in['titre']), 'Matière' => (string)$sn->fetchColumn(), 'À rendre le' => date('d/m/Y', strtotime($in['date_limite']))], 'homework');
                jsonOut(['success' => true, 'id' => $hwId, 'school_id' => $sid, 'message' => 'Devoir publié.']);

            case 'update_evaluation':
                $e = evaluationAutorisee($pdo, $tid, $sid, (int)($in['id'] ?? 0));
                if ((int)$e['teacher_id'] !== $tid) jsonOut(['success' => false, 'error' => 'Vous ne pouvez modifier que vos propres évaluations.'], 403);
                if (trim((string)($in['titre'] ?? '')) === '') jsonOut(['success' => false, 'error' => 'Titre obligatoire.'], 400);
                $type = in_array($in['type'] ?? '', ['CONTINU', 'EXAMEN'], true) ? $in['type'] : $e['type'];
                $tri  = in_array($in['trimestre'] ?? '', ['T1', 'T2', 'T3'], true) ? $in['trimestre'] : $e['trimestre'];
                $date = (string)($in['date_eval'] ?? $e['date_eval']);
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) jsonOut(['success' => false, 'error' => 'Date invalide.'], 400);
                $bareme = (float)($in['bareme'] ?? $e['bareme']); $coef = (float)($in['coefficient'] ?? $e['coefficient']);
                if ($bareme <= 0 || $coef <= 0) jsonOut(['success' => false, 'error' => 'Barème et coefficient doivent être positifs.'], 400);
                $mx = $pdo->prepare("SELECT MAX(note) FROM grades WHERE evaluation_id = ?");
                $mx->execute([(int)$e['id']]);
                $maxNote = $mx->fetchColumn();
                if ($maxNote !== null && (float)$maxNote > $bareme) jsonOut(['success' => false, 'error' => "Une note saisie ($maxNote) dépasse ce barème. Corrigez les notes d'abord."], 422);
                $pdo->prepare("UPDATE evaluations SET titre = ?, type = ?, trimestre = ?, date_eval = ?, bareme = ?, coefficient = ? WHERE id = ?")
                    ->execute([trim($in['titre']), $type, $tri, $date, $bareme, $coef, (int)$e['id']]);
                jsonOut(['success' => true, 'id' => (int)$e['id'], 'school_id' => $sid, 'message' => 'Évaluation modifiée.']);

            case 'update_homework':
                $st = $pdo->prepare("SELECT id FROM homework WHERE id = ? AND teacher_id = ? AND deleted_at IS NULL");
                $st->execute([(int)($in['id'] ?? 0), $tid]);
                if (!$st->fetch()) jsonOut(['success' => false, 'error' => 'Devoir introuvable.'], 404);
                if (trim((string)($in['titre'] ?? '')) === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['date_limite'] ?? ''))) {
                    jsonOut(['success' => false, 'error' => 'Titre et date limite valides obligatoires.'], 400);
                }
                $pdo->prepare("UPDATE homework SET titre = ?, description = ?, date_limite = ? WHERE id = ?")
                    ->execute([trim($in['titre']), $in['description'] ?? null, $in['date_limite'], (int)$in['id']]);
                jsonOut(['success' => true, 'id' => (int)$in['id'], 'school_id' => $sid, 'message' => 'Devoir modifié.']);

            case 'message_class':   // message groupé aux familles d'une classe
                $cid = (int)($in['class_id'] ?? 0);
                $subj = trim((string)($in['subject'] ?? '')); $body = trim((string)($in['body'] ?? ''));
                if (!$cid || $subj === '' || $body === '') jsonOut(['success' => false, 'error' => 'Classe, objet et message obligatoires.'], 400);
                classeAutorisee($pdo, $tid, $cid);
                $ps = $pdo->prepare("SELECT DISTINCT pa.user_id FROM students s JOIN parents pa ON pa.id = s.parent_id
                                     JOIN users u ON u.id = pa.user_id AND u.statut = 'ACTIF' AND u.deleted_at IS NULL
                                     WHERE s.class_id = ? AND s.school_id = ? AND s.deleted_at IS NULL AND s.statut = 'ACTIF'");
                $ps->execute([$cid, $sid]);
                $parents = $ps->fetchAll(PDO::FETCH_COLUMN);
                if (!$parents) jsonOut(['success' => false, 'error' => 'Aucune famille à contacter dans cette classe.'], 422);
                $ins = $pdo->prepare("INSERT INTO messages (school_id, sender_id, receiver_id, subject, body) VALUES (?, ?, ?, ?, ?)");
                foreach ($parents as $pu) $ins->execute([$sid, (int)$_SESSION['user_id'], (int)$pu, mb_substr($subj, 0, 200), $body]);
                notifyClassFamilies($pdo, $cid, 'Message de votre enseignant : ' . $subj, 'Nouveau message', '<p>' . nl2br(mh($body)) . '</p>', [], 'message');
                jsonOut(['success' => true, 'school_id' => $sid, 'message' => count($parents) . ' famille(s) contactée(s).']);

            case 'save_attendance':
                $cid = (int)($in['class_id'] ?? 0);
                classeAutorisee($pdo, $tid, $cid);
                $date = $in['date'] ?? date('Y-m-d');
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date)) jsonOut(['success' => false, 'error' => 'Date invalide.'], 400);
                if ($date > date('Y-m-d')) jsonOut(['success' => false, 'error' => "Impossible de faire l'appel pour une date future."], 400);
                $ok = array_map('intval', array_column(elevesDeClasse($pdo, $cid, $sid), 'id'));
                $pdo->beginTransaction();
                try {
                    $up = $pdo->prepare("INSERT INTO attendance (school_id, student_id, class_id, teacher_id, date_abs, type, justifie, motif)
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                                         ON DUPLICATE KEY UPDATE type = VALUES(type), justifie = VALUES(justifie), motif = VALUES(motif), teacher_id = VALUES(teacher_id)");
                    $del = $pdo->prepare("DELETE FROM attendance WHERE student_id = ? AND date_abs = ?");
                    $nAbs = 0; $toNotify = [];
                    $names = []; foreach (elevesDeClasse($pdo, $cid, $sid) as $el) $names[(int)$el['id']] = $el['prenom'] . ' ' . $el['nom'];
                    $prevAtt = $pdo->prepare("SELECT type FROM attendance WHERE student_id = ? AND date_abs = ?");
                    foreach (($in['records'] ?? []) as $r) {
                        $stu = (int)($r['student_id'] ?? 0);
                        if (!in_array($stu, $ok, true)) throw new InvalidArgumentException("Élève #$stu hors de la classe.");
                        $type = $r['type'] ?? null;
                        if (!in_array($type, ['ABSENT', 'RETARD'], true)) { $del->execute([$stu, $date]); continue; }
                        $prevAtt->execute([$stu, $date]);
                        if ($prevAtt->fetchColumn() !== $type) $toNotify[] = [$stu, $type];
                        $up->execute([$sid, $stu, $cid, $tid, $date, $type, !empty($r['justifie']) ? 1 : 0, trim((string)($r['motif'] ?? '')) ?: null]);
                        $nAbs++;
                    }
                    $pdo->commit();
                } catch (InvalidArgumentException $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    jsonOut(['success' => false, 'error' => $ex->getMessage()], 400);
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    throw $ex;
                }
                foreach ($toNotify as [$stuId, $typ]) {
                    $lib = $typ === 'ABSENT' ? 'Absence' : 'Retard';
                    notifyStudentFamily($pdo, $stuId, $lib . ' de ' . ($names[$stuId] ?? 'votre enfant') . ' le ' . date('d/m/Y', strtotime($date)), $lib . ' signalé' . ($typ === 'ABSENT' ? 'e' : ''),
                        '<p>' . mh($names[$stuId] ?? 'Votre enfant') . ' a été marqué(e) <strong>' . mb_strtolower($lib) . '</strong>. Vous pouvez justifier l\'absence depuis votre espace parent.</p>',
                        ['Date' => date('d/m/Y', strtotime($date)), 'Type' => $lib], 'Justifier depuis mon espace', '/pages/parent.php', 'absence');
                }
                jsonOut(['success' => true, 'school_id' => $sid, 'message' => "Appel enregistré ($nAbs absence(s)/retard(s)).",
                         'audit_description' => "Appel du $date — classe #$cid ($nAbs absences/retards)"]);

            default:
                jsonOut(['success' => false, 'error' => 'Action inconnue.'], 400);
        }
    }

    // ======================= DELETE =======================
    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($action === 'delete_evaluation') {
            $e = evaluationAutorisee($pdo, $tid, $sid, $id);
            if ((int)$e['teacher_id'] !== $tid) jsonOut(['success' => false, 'error' => 'Vous ne pouvez supprimer que vos propres évaluations.'], 403);
            $pdo->prepare("DELETE FROM evaluations WHERE id = ?")->execute([$id]);
            jsonOut(['success' => true, 'school_id' => $sid, 'message' => 'Évaluation supprimée.']);
        }
        if ($action === 'delete_homework') {
            $st = $pdo->prepare("SELECT id FROM homework WHERE id = ? AND teacher_id = ? AND deleted_at IS NULL");
            $st->execute([$id, $tid]);
            if (!$st->fetch()) jsonOut(['success' => false, 'error' => 'Devoir introuvable.'], 404);
            $pdo->prepare("UPDATE homework SET deleted_at = NOW() WHERE id = ?")->execute([$id]);
            jsonOut(['success' => true, 'school_id' => $sid, 'message' => 'Devoir supprimé.']);
        }
        jsonOut(['success' => false, 'error' => 'Action inconnue.'], 400);
    }

    jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);

} catch (PDOException $e) {
    error_log('[api/portal_teacher.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
