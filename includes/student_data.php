<?php
// includes/student_data.php — Données d'un élève, partagées par l'espace élève et l'espace parent.
require_once __DIR__ . '/helpers.php';

function sd_bulletins(PDO $pdo, int $studentId): array {
    $st = $pdo->prepare("SELECT b.id, b.trimestre, b.annee_scolaire, b.moyenne_generale, b.rang, b.mention, b.appreciation, b.nb_absences,
                                c.nom AS classe_nom,
                                (SELECT COUNT(*) FROM bulletins b2 WHERE b2.classe_id = b.classe_id AND b2.trimestre = b.trimestre
                                    AND b2.annee_scolaire = b.annee_scolaire AND b2.moyenne_generale IS NOT NULL) AS effectif_classe
                         FROM bulletins b LEFT JOIN school_classes c ON c.id = b.classe_id
                         WHERE b.eleve_id = ? ORDER BY b.annee_scolaire DESC, b.trimestre");
    $st->execute([$studentId]);
    return $st->fetchAll();
}

function sd_bulletin_detail(PDO $pdo, int $studentId, int $bulletinId): array {
    $rows = array_filter(sd_bulletins($pdo, $studentId), fn($b) => (int)$b['id'] === $bulletinId);
    $b = reset($rows);
    if (!$b) jsonOut(['success' => false, 'error' => 'Bulletin introuvable.'], 404);

    $cl = $pdo->prepare("SELECT classe_id FROM bulletins WHERE id = ?");
    $cl->execute([$bulletinId]);
    $classId = (int)$cl->fetchColumn();

    $det = detailMoyennesEleve($pdo, $studentId, $b['trimestre']);
    $cm = $pdo->prepare("SELECT e.subject_id, AVG(g.note / e.bareme * 20) AS moy
                         FROM grades g JOIN evaluations e ON e.id = g.evaluation_id
                         WHERE e.class_id = ? AND e.trimestre = ? AND g.note IS NOT NULL GROUP BY e.subject_id");
    $cm->execute([$classId, $b['trimestre']]);
    $moyClasse = [];
    foreach ($cm->fetchAll() as $r) $moyClasse[(int)$r['subject_id']] = round((float)$r['moy'], 2);
    foreach ($det['matieres'] as &$m) $m['moyenne_classe'] = $moyClasse[$m['subject_id']] ?? null;
    unset($m);

    $b['matieres'] = $det['matieres'];
    return $b;
}

function sd_grades(PDO $pdo, int $studentId): array {
    $st = $pdo->prepare("SELECT e.titre, e.type, e.trimestre, e.date_eval, e.bareme, e.coefficient, s.nom AS matiere, g.note, g.commentaire
                         FROM grades g JOIN evaluations e ON e.id = g.evaluation_id JOIN subjects s ON s.id = e.subject_id
                         WHERE g.student_id = ? AND g.note IS NOT NULL ORDER BY e.date_eval DESC");
    $st->execute([$studentId]);
    $notes = $st->fetchAll();
    $moy = [];
    foreach (['T1', 'T2', 'T3'] as $t) {
        $d = detailMoyennesEleve($pdo, $studentId, $t);
        $moy[$t] = ['moyenne' => $d['moyenne'], 'matieres' => $d['matieres']];
    }
    return ['notes' => $notes, 'moyennes' => $moy];
}

function sd_homework(PDO $pdo, ?int $classId): array {
    if (!$classId) return [];
    $st = $pdo->prepare("SELECT h.id, h.titre, h.description, h.date_limite, s.nom AS matiere,
                                CONCAT(u.prenom, ' ', u.nom) AS enseignant
                         FROM homework h JOIN subjects s ON s.id = h.subject_id
                         JOIN teachers t ON t.id = h.teacher_id JOIN users u ON u.id = t.user_id
                         WHERE h.class_id = ? AND h.deleted_at IS NULL ORDER BY h.date_limite DESC LIMIT 100");
    $st->execute([$classId]);
    return $st->fetchAll();
}

function sd_timetable(PDO $pdo, ?int $classId): array {
    if (!$classId) return [];
    $st = $pdo->prepare("SELECT t.jour, t.heure_debut, t.heure_fin, s.nom AS matiere, r.nom AS salle,
                                CONCAT(u.prenom, ' ', u.nom) AS enseignant
                         FROM timetable t JOIN subjects s ON s.id = t.subject_id JOIN rooms r ON r.id = t.room_id
                         JOIN teachers te ON te.id = t.teacher_id JOIN users u ON u.id = te.user_id
                         WHERE t.class_id = ? AND t.annee_scolaire = ?
                         ORDER BY FIELD(t.jour,'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'), t.heure_debut");
    $st->execute([$classId, anneeCourante($pdo)]);
    return $st->fetchAll();
}

function sd_attendance(PDO $pdo, int $studentId): array {
    $st = $pdo->prepare("SELECT date_abs, type, justifie, motif FROM attendance WHERE student_id = ? ORDER BY date_abs DESC LIMIT 100");
    $st->execute([$studentId]);
    return $st->fetchAll();
}

function sd_finance(PDO $pdo, array $stu): array {
    $annee = anneeCourante($pdo);
    $st = $pdo->prepare("SELECT id, recu_numero, montant, mode_paiement, date_paiement, statut, type_frais, reference FROM payments
                         WHERE student_id = ? AND deleted_at IS NULL AND annee_scolaire = ? ORDER BY date_paiement DESC");
    $st->execute([(int)$stu['id'], $annee]);
    $pays = $st->fetchAll();
    $paye = 0.0;
    foreach ($pays as $p) if ($p['statut'] === 'VALIDE') $paye += (float)$p['montant'];
    $attendu = fraisAttendusEleve($pdo, (int)$stu['school_id'], !empty($stu['class_id']) ? (int)$stu['class_id'] : null, $annee);
    return ['annee_scolaire' => $annee, 'attendu' => $attendu, 'paye' => $paye, 'reste' => max(0, round($attendu - $paye, 2)), 'paiements' => $pays,
            'echeances' => echeancierEleve($pdo, (int)$stu['school_id'], !empty($stu['class_id']) ? (int)$stu['class_id'] : null, $annee, (float)$attendu, $paye)];
}

function sd_overview(PDO $pdo, array $stu): array {
    $annee = anneeCourante($pdo);
    $moy = null; $tri = null;
    foreach (['T3', 'T2', 'T1'] as $t) {
        $d = detailMoyennesEleve($pdo, (int)$stu['id'], $t);
        if ($d['moyenne'] !== null) { $moy = $d['moyenne']; $tri = $t; break; }
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND type = 'ABSENT'");
    $st->execute([(int)$stu['id']]);
    $abs = (int)$st->fetchColumn();
    $st = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND type = 'ABSENT' AND justifie = 0");
    $st->execute([(int)$stu['id']]);
    $absNJ = (int)$st->fetchColumn();

    $hw = array_values(array_filter(sd_homework($pdo, !empty($stu['class_id']) ? (int)$stu['class_id'] : null), fn($h) => $h['date_limite'] >= date('Y-m-d')));
    $hw = array_reverse($hw); // les plus proches d'abord

    $rang = $pdo->prepare("SELECT rang, mention FROM bulletins WHERE eleve_id = ? AND trimestre = ? AND annee_scolaire = ?");
    $rang->execute([(int)$stu['id'], (string)$tri, $annee]);
    $r = $rang->fetch() ?: ['rang' => null, 'mention' => null];

    // Évolution par trimestre + profil par matière (élève vs classe) pour les graphiques
    $evol = ['T1' => null, 'T2' => null, 'T3' => null];
    foreach ($evol as $t => $_) $evol[$t] = detailMoyennesEleve($pdo, (int)$stu['id'], $t)['moyenne'];
    $radar = [];
    if ($tri) {
        $det = detailMoyennesEleve($pdo, (int)$stu['id'], $tri);
        $cm = $pdo->prepare("SELECT e.subject_id, AVG(g.note / e.bareme * 20) AS moy FROM grades g JOIN evaluations e ON e.id = g.evaluation_id
                             WHERE e.class_id = ? AND e.trimestre = ? AND g.note IS NOT NULL GROUP BY e.subject_id");
        $cm->execute([(int)($stu['class_id'] ?? 0), $tri]);
        $mc = []; foreach ($cm->fetchAll() as $x) $mc[(int)$x['subject_id']] = round((float)$x['moy'], 2);
        foreach ($det['matieres'] as $m) $radar[] = ['matiere' => $m['matiere'], 'eleve' => $m['moyenne'], 'classe' => $mc[$m['subject_id']] ?? null];
    }

    return ['moyenne' => $moy, 'trimestre' => $tri, 'rang' => $r['rang'], 'mention' => $r['mention'],
            'absences' => $abs, 'absences_non_justifiees' => $absNJ, 'devoirs_a_venir' => array_slice($hw, 0, 5),
            'evolution' => $evol, 'profil' => $radar];
}
