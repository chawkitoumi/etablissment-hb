<?php
// api/stats.php — Statistiques avancées de l'établissement (ADMIN)
// GET ?trimestre=T1|T2|T3  → performance par matière, par classe, élèves à risque, recouvrement, inscriptions par mois
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

protegerApi('ADMIN');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);

try {
    $tri = in_array($_GET['trimestre'] ?? '', ['T1', 'T2', 'T3'], true) ? $_GET['trimestre'] : null;
    $annee = anneeCourante($pdo);
    [$wE, $pE] = schoolScope('e.school_id');
    [$wS, $pS] = schoolScope('s.school_id');
    $triSql = $tri ? " AND e.trimestre = ?" : '';
    $triP = $tri ? [$tri] : [];

    // 1) Moyenne par matière (notes ramenées sur 20)
    $st = $pdo->prepare("SELECT sub.nom AS matiere, ROUND(AVG(g.note / e.bareme * 20), 2) AS moyenne, COUNT(g.id) AS nb_notes,
                                ROUND(100 * SUM(g.note / e.bareme * 20 >= 10) / COUNT(g.id), 1) AS taux_reussite
                         FROM grades g JOIN evaluations e ON e.id = g.evaluation_id JOIN subjects sub ON sub.id = e.subject_id
                         WHERE g.note IS NOT NULL $wE $triSql
                         GROUP BY sub.nom ORDER BY moyenne DESC");
    $st->execute(array_merge($pE, $triP));
    $parMatiere = $st->fetchAll();

    // 2) Moyenne et réussite par classe (à partir des bulletins)
    $params = $pE; // même périmètre (école) : on réutilise la colonne e.school_id -> b.school_id
    [$wB, $pB] = schoolScope('b.school_id');
    $st = $pdo->prepare("SELECT c.nom AS classe, ROUND(AVG(b.moyenne_generale), 2) AS moyenne, COUNT(*) AS effectif,
                                ROUND(100 * SUM(b.moyenne_generale >= 10) / COUNT(*), 1) AS taux_reussite
                         FROM bulletins b JOIN school_classes c ON c.id = b.classe_id
                         WHERE b.moyenne_generale IS NOT NULL AND b.annee_scolaire = ? $wB" . ($tri ? " AND b.trimestre = ?" : '') . "
                         GROUP BY c.id, c.nom ORDER BY moyenne DESC");
    $st->execute(array_merge([$annee], $pB, $tri ? [$tri] : []));
    $parClasse = $st->fetchAll();

    // 3) Élèves à risque : moyenne < 10, ≥ 3 absences non justifiées ou impayé important
    $st = $pdo->prepare("SELECT s.id, s.prenom, s.nom, c.nom AS classe_nom,
                                (SELECT b.moyenne_generale FROM bulletins b WHERE b.eleve_id = s.id AND b.moyenne_generale IS NOT NULL AND b.annee_scolaire = ? ORDER BY b.trimestre DESC LIMIT 1) AS moyenne,
                                (SELECT COUNT(*) FROM attendance a WHERE a.student_id = s.id AND a.type = 'ABSENT' AND a.justifie = 0) AS abs_nj,
                                (SELECT COUNT(*) FROM attendance a WHERE a.student_id = s.id AND a.type = 'RETARD') AS retards
                         FROM students s LEFT JOIN school_classes c ON c.id = s.class_id
                         WHERE s.deleted_at IS NULL AND s.statut = 'ACTIF' $wS");
    $st->execute(array_merge([$annee], $pS));
    $risque = [];
    foreach ($st->fetchAll() as $r) {
        $motifs = [];
        if ($r['moyenne'] !== null && (float)$r['moyenne'] < 10) $motifs[] = 'Moyenne ' . number_format((float)$r['moyenne'], 2) . '/20';
        if ((int)$r['abs_nj'] >= 3) $motifs[] = $r['abs_nj'] . ' absences non justifiées';
        if ((int)$r['retards'] >= 4) $motifs[] = $r['retards'] . ' retards';
        if ($motifs) $risque[] = ['id' => (int)$r['id'], 'eleve' => $r['prenom'] . ' ' . $r['nom'], 'classe' => $r['classe_nom'],
                                  'moyenne' => $r['moyenne'] !== null ? (float)$r['moyenne'] : null, 'niveau_risque' => count($motifs) >= 2 ? 'ELEVE' : 'MOYEN', 'motifs' => $motifs];
    }
    usort($risque, fn($a, $b) => [$b['niveau_risque'] === 'ELEVE', count($b['motifs'])] <=> [$a['niveau_risque'] === 'ELEVE', count($a['motifs'])]);

    // 4) Inscriptions par mois (élèves) — 12 derniers mois d'après les dossiers (via users.created_at sinon via préinscriptions)
    [$wP, $pP] = schoolScope('p.school_id');
    $st = $pdo->prepare("SELECT DATE_FORMAT(p.created_at, '%Y-%m') AS mois, COUNT(*) AS nb
                         FROM pre_registrations p WHERE p.created_at >= (CURDATE() - INTERVAL 12 MONTH) $wP GROUP BY DATE_FORMAT(p.created_at, '%Y-%m') ORDER BY mois");
    $st->execute($pP);
    $inscriptions = $st->fetchAll();

    // 5) Recouvrement des frais par classe
    [$wS2, $pS2] = schoolScope('s.school_id');
    $st = $pdo->prepare("SELECT c.nom AS classe,
                                COALESCE(SUM(CASE WHEN p.statut='VALIDE' AND p.deleted_at IS NULL AND p.annee_scolaire = ? THEN p.montant END), 0) AS encaisse,
                                COUNT(DISTINCT s.id) AS eleves
                         FROM students s JOIN school_classes c ON c.id = s.class_id
                         LEFT JOIN payments p ON p.student_id = s.id
                         WHERE s.deleted_at IS NULL $wS2 GROUP BY c.id, c.nom ORDER BY c.nom");
    $st->execute(array_merge([$annee], $pS2));
    $recouv = $st->fetchAll();

    // 6) Répartition des mentions
    $st = $pdo->prepare("SELECT COALESCE(b.mention, 'Sans mention') AS mention, COUNT(*) AS nb FROM bulletins b
                         WHERE b.annee_scolaire = ? AND b.moyenne_generale IS NOT NULL $wB" . ($tri ? " AND b.trimestre = ?" : '') . " GROUP BY COALESCE(b.mention, 'Sans mention') ORDER BY nb DESC");
    $st->execute(array_merge([$annee], $pB, $tri ? [$tri] : []));
    $mentions = $st->fetchAll();

    echo json_encode(['success' => true, 'annee_scolaire' => $annee, 'trimestre' => $tri,
                      'par_matiere' => $parMatiere, 'par_classe' => $parClasse, 'eleves_risque' => $risque,
                      'inscriptions' => $inscriptions, 'recouvrement' => $recouv, 'mentions' => $mentions]);
} catch (PDOException $e) {
    error_log('[api/stats.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
