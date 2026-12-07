<?php
// api/accounting.php — Bilan financier & suivi des impayés (lecture seule)
// GET ?action=bilan[&annee=2026-2027]  : KPIs, évolution mensuelle, répartition, taux de recouvrement
// GET ?action=unpaid                   : élèves ayant un solde restant dû
// GET ?action=students | niveaux       : listes utilitaires (encaissement, grille tarifaire)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

protegerApi(['ADMIN', 'COMPTABLE']);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);

/** Liste des élèves avec attendu / payé / reste, pour le périmètre courant. */
function soldesEleves(PDO $pdo, string $annee): array {
    [$w, $p] = schoolScope('s.school_id');
    $st = $pdo->prepare("
        SELECT s.id, s.school_id, s.nom, s.prenom, s.matricule, s.class_id, c.nom AS classe_nom,
               CONCAT(pu.prenom, ' ', pu.nom) AS parent_nom, pu.telephone AS parent_telephone, pu.email AS parent_email, pu.id AS parent_user_id,
               COALESCE((SELECT SUM(py.montant) FROM payments py
                         WHERE py.student_id = s.id AND py.statut = 'VALIDE' AND py.deleted_at IS NULL AND py.annee_scolaire = ?), 0) AS paye
        FROM students s
        LEFT JOIN school_classes c ON c.id = s.class_id
        LEFT JOIN parents pa ON pa.id = s.parent_id
        LEFT JOIN users pu ON pu.id = pa.user_id
        WHERE s.deleted_at IS NULL AND s.statut = 'ACTIF' $w
        ORDER BY s.nom, s.prenom");
    $st->execute(array_merge([$annee], $p));
    $rows = $st->fetchAll();
    foreach ($rows as &$r) {
        $r['attendu'] = fraisAttendusEleve($pdo, (int)$r['school_id'], $r['class_id'] ? (int)$r['class_id'] : null, $annee);
        $r['paye']    = (float)$r['paye'];
        $r['reste']   = max(0, round($r['attendu'] - $r['paye'], 2));
        // alias lus par l'espace admin
        $r['eleve'] = trim($r['prenom'] . ' ' . $r['nom']); $r['classe'] = $r['classe_nom'];
        $r['total_du'] = $r['attendu']; $r['total_paye'] = $r['paye'];
    }
    return $rows;
}

try {
    $annee  = $_GET['annee'] ?? anneeCourante($pdo);
    $action = $_GET['action'] ?? 'bilan';

    if ($action === 'niveaux') {
        echo json_encode($pdo->query("SELECT id, code, libelle FROM niveaux ORDER BY id")->fetchAll());
        exit;
    }
    if ($action === 'students') {          // liste des élèves actifs avec leur solde (pour encaisser)
        echo json_encode(soldesEleves($pdo, $annee));
        exit;
    }

    if ($action === 'solde_eleve') {      // situation financière d'un élève + historique + échéancier
        $sid = (int)($_GET['student_id'] ?? 0);
        [$w, $p] = schoolScope('s.school_id');
        $st = $pdo->prepare("SELECT s.id, s.school_id, s.nom, s.prenom, s.matricule, s.class_id, c.nom AS classe_nom
                             FROM students s LEFT JOIN school_classes c ON c.id = s.class_id
                             WHERE s.deleted_at IS NULL $w AND s.id = ?");
        $st->execute(array_merge($p, [$sid]));
        $stu = $st->fetch();
        if (!$stu) jsonOut(['success' => false, 'error' => 'Élève introuvable.'], 404);
        $st = $pdo->prepare("SELECT id, recu_numero, montant, mode_paiement, date_paiement, statut, type_frais, reference
                             FROM payments WHERE student_id = ? AND deleted_at IS NULL AND annee_scolaire = ? ORDER BY date_paiement DESC");
        $st->execute([$sid, $annee]);
        $pays = $st->fetchAll();
        $paye = 0.0; foreach ($pays as $x) if ($x['statut'] === 'VALIDE') $paye += (float)$x['montant'];
        $attendu = fraisAttendusEleve($pdo, (int)$stu['school_id'], $stu['class_id'] ? (int)$stu['class_id'] : null, $annee);
        $ech = echeancierEleve($pdo, (int)$stu['school_id'], $stu['class_id'] ? (int)$stu['class_id'] : null, $annee, (float)$attendu, $paye);
        echo json_encode(['success' => true, 'eleve' => $stu, 'annee_scolaire' => $annee, 'total_du' => $attendu, 'total_paye' => $paye,
                          'reste' => max(0, round($attendu - $paye, 3)), 'paiements' => $pays, 'echeances' => $ech]);
        exit;
    }

    if ($action === 'unpaid') {
        $rows = array_values(array_filter(soldesEleves($pdo, $annee), fn($r) => $r['reste'] > 0));
        usort($rows, fn($a, $b) => $b['reste'] <=> $a['reste']);
        echo json_encode($rows);
        exit;
    }

    // ---------------- BILAN ----------------
    [$wp, $pp] = schoolScope('school_id');

    // Recettes / dépenses par mois (12 derniers mois)
    $st = $pdo->prepare("SELECT DATE_FORMAT(date_paiement, '%Y-%m') AS mois, SUM(montant) AS total
                         FROM payments WHERE statut = 'VALIDE' AND deleted_at IS NULL $wp
                           AND date_paiement >= (CURDATE() - INTERVAL 12 MONTH) GROUP BY mois");
    $st->execute($pp);
    $rec = []; foreach ($st->fetchAll() as $r) $rec[$r['mois']] = (float)$r['total'];

    $st = $pdo->prepare("SELECT DATE_FORMAT(date_depense, '%Y-%m') AS mois, SUM(montant) AS total
                         FROM expenses WHERE deleted_at IS NULL $wp
                           AND date_depense >= (CURDATE() - INTERVAL 12 MONTH) GROUP BY mois");
    $st->execute($pp);
    $dep = []; foreach ($st->fetchAll() as $r) $dep[$r['mois']] = (float)$r['total'];

    $mois = array_unique(array_merge(array_keys($rec), array_keys($dep)));
    sort($mois);
    $mensuel = [];
    foreach ($mois as $m) {
        $r = $rec[$m] ?? 0; $d = $dep[$m] ?? 0;
        $mensuel[] = ['mois' => $m, 'recettes' => $r, 'depenses' => $d, 'solde' => $r - $d];
    }

    // Totaux de l'année scolaire
    $st = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM payments WHERE statut='VALIDE' AND deleted_at IS NULL AND annee_scolaire = ? $wp");
    $st->execute(array_merge([$annee], $pp));
    $totalRecettes = (float)$st->fetchColumn();

    $debut = substr($annee, 0, 4) . '-09-01';
    $fin   = (substr($annee, 0, 4) + 1) . '-08-31';
    $st = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM expenses WHERE deleted_at IS NULL AND date_depense BETWEEN ? AND ? $wp");
    $st->execute(array_merge([$debut, $fin], $pp));
    $totalDepenses = (float)$st->fetchColumn();

    // Répartition recettes par mode / dépenses par catégorie
    $st = $pdo->prepare("SELECT mode_paiement AS label, SUM(montant) AS total FROM payments
                         WHERE statut='VALIDE' AND deleted_at IS NULL AND annee_scolaire = ? $wp GROUP BY mode_paiement ORDER BY total DESC");
    $st->execute(array_merge([$annee], $pp));
    $parMode = $st->fetchAll();

    $st = $pdo->prepare("SELECT categorie AS label, SUM(montant) AS total FROM expenses
                         WHERE deleted_at IS NULL AND date_depense BETWEEN ? AND ? $wp GROUP BY categorie ORDER BY total DESC");
    $st->execute(array_merge([$debut, $fin], $pp));
    $parCategorie = $st->fetchAll();

    // Attendu / reste / recouvrement
    $soldes = soldesEleves($pdo, $annee);
    $attendu = array_sum(array_column($soldes, 'attendu'));
    $reste   = array_sum(array_column($soldes, 'reste'));
    $nbImpayes = count(array_filter($soldes, fn($r) => $r['reste'] > 0));
    $taux = $attendu > 0 ? round(min(100, $totalRecettes / $attendu * 100), 1) : null;

    // Ce mois vs mois précédent
    $cur = date('Y-m'); $prev = date('Y-m', strtotime('first day of last month'));
    $recCur = $rec[$cur] ?? 0; $recPrev = $rec[$prev] ?? 0;
    $depCur = $dep[$cur] ?? 0; $depPrev = $dep[$prev] ?? 0;
    $evo = fn($a, $b) => $b > 0 ? round(($a - $b) / $b * 100, 1) : null;

    echo json_encode([
        'success' => true,
        'annee_scolaire' => $annee,
        'kpis' => [
            'recettes_annee'  => $totalRecettes,
            'depenses_annee'  => $totalDepenses,
            'solde_net'       => $totalRecettes - $totalDepenses,
            'total_attendu'   => $attendu,
            'reste_a_encaisser' => $reste,
            'taux_recouvrement' => $taux,
            'nb_impayes'      => $nbImpayes,
            'recettes_mois'   => $recCur,
            'depenses_mois'   => $depCur,
            'evolution_recettes_mois'  => $evo($recCur, $recPrev),
            'evolution_depenses_mois'  => $evo($depCur, $depPrev),
        ],
        'mensuel'        => $mensuel,
        'par_mode'       => $parMode,
        'par_categorie'  => $parCategorie,
        'top_impayes'    => array_slice(array_values(array_filter($soldes, fn($r) => $r['reste'] > 0)), 0, 5),
    ]);
} catch (PDOException $e) {
    error_log('[api/accounting.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
