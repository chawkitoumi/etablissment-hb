<?php
// api/report_cards.php — Bulletins scolaires
// GET                       : liste (filtres : class_id, trimestre, student_id)
// GET ?id=                  : bulletin détaillé (matières, moyennes, rang, moyenne de classe, absences)
// POST {student_id,trimestre,commentaire_general?}                 : génère un bulletin
// POST {action:'generate_class', class_id, trimestre}              : génère TOUTE la classe (+ rangs)
// PUT  {id, appreciation}   : modifie l'appréciation du conseil de classe
// DELETE ?id=
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

/** Génère / met à jour le bulletin d'un élève. Retourne la moyenne. */
function genererBulletin(PDO $pdo, array $stu, string $trimestre, string $annee, ?string $commentaire = null) {
    $det = detailMoyennesEleve($pdo, (int)$stu['id'], $trimestre);
    $moy = $det['moyenne'];

    $abs = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND type = 'ABSENT' AND justifie = 0");
    $abs->execute([(int)$stu['id']]);
    $nbAbs = (int)$abs->fetchColumn();

    $stmt = $pdo->prepare("
        INSERT INTO bulletins (school_id, eleve_id, classe_id, trimestre, annee_scolaire, moyenne_generale, appreciation, mention, nb_absences, generated_at, generated_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
        ON DUPLICATE KEY UPDATE classe_id = VALUES(classe_id), moyenne_generale = VALUES(moyenne_generale),
            appreciation = COALESCE(VALUES(appreciation), appreciation), mention = VALUES(mention),
            nb_absences = VALUES(nb_absences), generated_at = NOW(), generated_by = VALUES(generated_by)");
    $stmt->execute([
        (int)$stu['school_id'], (int)$stu['id'], (int)$stu['class_id'], $trimestre, $annee,
        $moy, ($commentaire !== null && $commentaire !== '') ? $commentaire : appreciationAuto($moy),
        mentionPourMoyenne($moy), $nbAbs, (int)$_SESSION['user_id']
    ]);
    return $moy;
}

/** Recalcule le rang de tous les élèves d'une classe pour un trimestre. */
function recalculerRangs(PDO $pdo, int $classId, string $trimestre, string $annee): void {
    $st = $pdo->prepare("SELECT id, moyenne_generale FROM bulletins
                         WHERE classe_id = ? AND trimestre = ? AND annee_scolaire = ? AND moyenne_generale IS NOT NULL
                         ORDER BY moyenne_generale DESC");
    $st->execute([$classId, $trimestre, $annee]);
    $rang = 0; $prev = null; $i = 0;
    $upd = $pdo->prepare("UPDATE bulletins SET rang = ? WHERE id = ?");
    foreach ($st->fetchAll() as $b) {
        $i++;
        if ($prev === null || (float)$b['moyenne_generale'] !== $prev) { $rang = $i; $prev = (float)$b['moyenne_generale']; } // ex æquo
        $upd->execute([$rang, (int)$b['id']]);
    }
}

/** Informe la famille qu'un bulletin est disponible. */
function notifierBulletin(PDO $pdo, int $studentId, string $trimestre, string $annee): void {
    $st = $pdo->prepare("SELECT b.moyenne_generale, b.rang, b.mention, s.prenom, s.nom,
                                (SELECT COUNT(*) FROM bulletins x WHERE x.classe_id = b.classe_id AND x.trimestre = b.trimestre AND x.annee_scolaire = b.annee_scolaire AND x.moyenne_generale IS NOT NULL) AS effectif
                         FROM bulletins b JOIN students s ON s.id = b.eleve_id WHERE b.eleve_id = ? AND b.trimestre = ? AND b.annee_scolaire = ?");
    $st->execute([$studentId, $trimestre, $annee]);
    $b = $st->fetch();
    if (!$b) return;
    $facts = ['Trimestre' => $trimestre, 'Moyenne générale' => $b['moyenne_generale'] !== null ? number_format((float)$b['moyenne_generale'], 2, ',', '') . ' / 20' : '—'];
    if ($b['rang']) $facts['Rang'] = $b['rang'] . ' / ' . $b['effectif'];
    if ($b['mention']) $facts['Mention'] = $b['mention'];
    notifyStudentFamily($pdo, $studentId, 'Bulletin ' . $trimestre . ' disponible — ' . $b['prenom'], 'Votre bulletin est disponible',
        '<p>Le bulletin du trimestre de <strong>' . mh($b['prenom'] . ' ' . $b['nom']) . '</strong> vient d\'être publié.</p>', $facts, 'Consulter le bulletin', '/pages/parent.php', 'report_card', true);
}

const BULLETIN_SELECT = "
    SELECT b.id, b.school_id, b.eleve_id, b.classe_id, b.trimestre, b.annee_scolaire, b.moyenne_generale, b.rang,
           b.appreciation, b.mention, b.nb_absences, b.generated_at AS date_generation,
           CONCAT(s.prenom, ' ', s.nom) AS eleve_nom, s.matricule,
           c.nom AS classe_nom,
           b.appreciation AS commentaire_general,
           (SELECT COUNT(*) FROM bulletins b2 WHERE b2.classe_id = b.classe_id AND b2.trimestre = b.trimestre
                AND b2.annee_scolaire = b.annee_scolaire AND b2.moyenne_generale IS NOT NULL) AS effectif_classe
    FROM bulletins b
    LEFT JOIN students s ON b.eleve_id = s.id
    LEFT JOIN school_classes c ON b.classe_id = c.id
";

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('b.school_id');

            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare(BULLETIN_SELECT . " WHERE 1=1 $where AND b.id = ?");
                $stmt->execute(array_merge($params, [(int)$_GET['id']]));
                $bulletin = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$bulletin) { echo json_encode([]); break; }

                $det = detailMoyennesEleve($pdo, (int)$bulletin['eleve_id'], $bulletin['trimestre']);
                // moyenne de la classe par matière
                $cm = $pdo->prepare("
                    SELECT e.subject_id, AVG(g.note / e.bareme * 20) AS moy
                    FROM grades g JOIN evaluations e ON e.id = g.evaluation_id
                    WHERE e.class_id = ? AND e.trimestre = ? AND g.note IS NOT NULL
                    GROUP BY e.subject_id");
                $cm->execute([(int)$bulletin['classe_id'], $bulletin['trimestre']]);
                $moyClasse = [];
                foreach ($cm->fetchAll() as $r) $moyClasse[(int)$r['subject_id']] = round((float)$r['moy'], 2);
                foreach ($det['matieres'] as &$m) $m['moyenne_classe'] = $moyClasse[$m['subject_id']] ?? null;
                unset($m);

                $bulletin['matieres'] = $det['matieres'];
                // compat ancien format : liste plate
                $bulletin['notes'] = [];
                foreach ($det['matieres'] as $m) foreach ($m['notes'] as $n) {
                    $bulletin['notes'][] = ['note' => $n['note'], 'bareme' => $n['bareme'], 'matiere_nom' => $m['matiere'], 'coefficient' => $m['coefficient']];
                }
                echo json_encode($bulletin);
                break;
            }

            $sql = BULLETIN_SELECT . " WHERE 1=1 $where";
            if (!empty($_GET['class_id']))   { $sql .= " AND b.classe_id = ?";  $params[] = (int)$_GET['class_id']; }
            if (!empty($_GET['student_id'])) { $sql .= " AND b.eleve_id = ?";   $params[] = (int)$_GET['student_id']; }
            if (!empty($_GET['trimestre']) && in_array($_GET['trimestre'], ['T1','T2','T3'], true)) {
                $sql .= " AND b.trimestre = ?"; $params[] = $_GET['trimestre'];
            }
            $sql .= " ORDER BY b.annee_scolaire DESC, b.trimestre ASC, c.nom ASC, b.rang ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            $input = jsonInput();
            $trimestre = strtoupper((string)($input['trimestre'] ?? ''));
            if (!in_array($trimestre, ['T1','T2','T3'], true)) {
                jsonOut(['success' => false, 'error' => 'Trimestre invalide.'], 400);
            }
            $annee = anneeCourante($pdo);

            // ---------- Génération d'une classe entière ----------
            if (($input['action'] ?? '') === 'generate_class') {
                if (empty($input['class_id'])) jsonOut(['success' => false, 'error' => 'Classe obligatoire.'], 400);
                [$w, $p] = schoolScope('school_id');
                $c = $pdo->prepare("SELECT id, school_id FROM school_classes WHERE deleted_at IS NULL $w AND id = ?");
                $c->execute(array_merge($p, [(int)$input['class_id']]));
                $classe = $c->fetch();
                if (!$classe) jsonOut(['success' => false, 'error' => 'Classe introuvable ou non autorisée.'], 404);

                $s = $pdo->prepare("SELECT id, school_id, class_id FROM students WHERE class_id = ? AND deleted_at IS NULL AND statut = 'ACTIF'");
                $s->execute([(int)$classe['id']]);
                $eleves = $s->fetchAll();
                if (!$eleves) jsonOut(['success' => false, 'error' => 'Aucun élève dans cette classe.'], 400);

                $pdo->beginTransaction();
                try {
                    $n = 0;
                    foreach ($eleves as $e) { genererBulletin($pdo, $e, $trimestre, $annee); $n++; }
                    recalculerRangs($pdo, (int)$classe['id'], $trimestre, $annee);
                    $pdo->commit();
                    foreach ($eleves as $e) notifierBulletin($pdo, (int)$e['id'], $trimestre, $annee);
                } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }

                jsonOut(['success' => true, 'count' => $n, 'school_id' => (int)$classe['school_id'],
                         'message' => "$n bulletin(s) générés avec classement.",
                         'audit_description' => "Génération — bulletins $trimestre de la classe #" . (int)$classe['id'] . " ($n élèves)"]);
            }

            // ---------- Génération individuelle ----------
            if (empty($input['student_id'])) jsonOut(['success' => false, 'error' => 'Élève et trimestre obligatoires.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['student_id'];
            $stmt = $pdo->prepare("SELECT id, class_id, school_id FROM students WHERE deleted_at IS NULL $where AND id = ?");
            $stmt->execute($params);
            $stu = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$stu) jsonOut(['success' => false, 'error' => 'Élève introuvable ou non autorisé.'], 404);
            if (!$stu['class_id']) jsonOut(['success' => false, 'error' => "L'élève n'est rattaché à aucune classe."], 400);

            genererBulletin($pdo, $stu, $trimestre, $annee, $input['commentaire_general'] ?? null);
            recalculerRangs($pdo, (int)$stu['class_id'], $trimestre, $annee);
            notifierBulletin($pdo, (int)$stu['id'], $trimestre, $annee);
            jsonOut(['success' => true, 'school_id' => (int)$stu['school_id'], 'message' => 'Bulletin généré.']);

        case 'PUT':
            $input = jsonInput();
            if (empty($input['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['id'];
            $stmt = $pdo->prepare("SELECT id FROM bulletins WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Bulletin introuvable ou non autorisé.'], 404);
            $appr = $input['appreciation'] ?? $input['commentaire_general'] ?? null;
            $pdo->prepare("UPDATE bulletins SET appreciation = ? WHERE id = ?")->execute([$appr, (int)$input['id']]);
            jsonOut(['success' => true, 'message' => 'Appréciation enregistrée.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT id FROM bulletins WHERE 1=1 $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Bulletin introuvable ou non autorisé.'], 404);

            $pdo->prepare("DELETE FROM bulletins WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Bulletin supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/report_cards.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
