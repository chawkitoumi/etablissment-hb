<?php
// api/dashboard.php — KPIs du tableau de bord administrateur
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

protegerApi('ADMIN');

try {
    $kpis = [];
    $annee = anneeCourante($pdo);

    $count = function (string $table, string $extra = '') use ($pdo): int {
        [$w, $p] = schoolScope('school_id');
        $st = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE 1=1 $extra $w");
        $st->execute($p);
        return (int)$st->fetchColumn();
    };

    $kpis['total_eleves']       = $count('students', 'AND deleted_at IS NULL');
    $kpis['total_enseignants']  = $count('teachers', 'AND deleted_at IS NULL');
    $kpis['total_parents']      = $count('parents', 'AND deleted_at IS NULL');
    $kpis['total_classes']      = $count('school_classes', 'AND deleted_at IS NULL');
    $kpis['comptes_en_attente'] = $count('users', "AND statut = 'EN_ATTENTE' AND deleted_at IS NULL");
    $kpis['preinscriptions_en_attente'] = $count('pre_registrations', "AND statut = 'EN_ATTENTE'");
    $kpis['reclamations_ouvertes'] = $count('reclamations', "AND statut IN ('OUVERTE','EN_COURS')");

    // Finances
    [$wp, $pp] = schoolScope('school_id');
    $st = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM payments WHERE statut='VALIDE' AND deleted_at IS NULL AND annee_scolaire = ? $wp");
    $st->execute(array_merge([$annee], $pp));
    $kpis['total_encaisse'] = (float)$st->fetchColumn();

    // Attendu = somme des frais de chaque élève actif selon la grille tarifaire
    [$ws, $ps] = schoolScope('school_id');
    $st = $pdo->prepare("SELECT school_id, class_id FROM students WHERE deleted_at IS NULL AND statut = 'ACTIF' $ws");
    $st->execute($ps);
    $attendu = 0.0; $cache = [];
    foreach ($st->fetchAll() as $s) {
        $k = $s['school_id'] . '-' . ($s['class_id'] ?? 0);
        if (!isset($cache[$k])) $cache[$k] = fraisAttendusEleve($pdo, (int)$s['school_id'], $s['class_id'] ? (int)$s['class_id'] : null, $annee);
        $attendu += $cache[$k];
    }
    $kpis['total_attendu']  = $attendu;
    $kpis['reste_a_payer']  = max(0, $attendu - $kpis['total_encaisse']);
    $kpis['taux_recouvrement'] = $attendu > 0 ? round(min(100, $kpis['total_encaisse'] / $attendu * 100), 1) : null;

    // Élèves par classe
    [$wc, $pc] = schoolScope('c.school_id');
    $st = $pdo->prepare("SELECT c.nom AS classe, c.capacite, COUNT(s.id) AS effectif
                         FROM school_classes c
                         LEFT JOIN students s ON s.class_id = c.id AND s.deleted_at IS NULL
                         WHERE c.deleted_at IS NULL $wc GROUP BY c.id ORDER BY c.nom");
    $st->execute($pc);
    $kpis['eleves_par_classe'] = $st->fetchAll();

    // Derniers paiements
    [$wq, $pq] = schoolScope('p.school_id');
    $st = $pdo->prepare("SELECT CONCAT(s.prenom, ' ', s.nom) AS eleve, p.montant, p.date_paiement
                         FROM payments p JOIN students s ON p.student_id = s.id
                         WHERE p.statut = 'VALIDE' AND p.deleted_at IS NULL $wq
                         ORDER BY p.date_paiement DESC LIMIT 5");
    $st->execute($pq);
    $kpis['derniers_paiements'] = $st->fetchAll();

    // Absences non justifiées sur 7 jours
    [$wa, $pa] = schoolScope('school_id');
    $st = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE type='ABSENT' AND justifie = 0 AND date_abs >= (CURDATE() - INTERVAL 7 DAY) $wa");
    $st->execute($pa);
    $kpis['absences_semaine'] = (int)$st->fetchColumn();

    // Activité récente (journal d'audit)
    [$wl, $pl] = schoolScope('school_id');
    if (!isSuperAdmin()) $wl .= " AND (user_role IS NULL OR user_role <> 'SUPER_ADMIN')";
    $st = $pdo->prepare("SELECT user_nom, user_role, action, description, created_at FROM audit_logs
                         WHERE action <> 'LOGIN' $wl ORDER BY id DESC LIMIT 6");
    $st->execute($pl);
    $kpis['activite_recente'] = $st->fetchAll();

    // Répartition des comptes actifs par rôle
    [$wu, $pu] = schoolScope('school_id');
    $st = $pdo->prepare("SELECT role, COUNT(*) AS n FROM users WHERE statut = 'ACTIF' AND deleted_at IS NULL AND role <> 'SUPER_ADMIN' $wu GROUP BY role");
    $st->execute($pu);
    $kpis['repartition_roles'] = $st->fetchAll();

    // Moyenne /20 par classe (toutes évaluations notées)
    [$we, $pe] = schoolScope('e.school_id');
    $st = $pdo->prepare("SELECT c.nom AS classe, ROUND(AVG(g.note / e.bareme * 20), 2) AS moyenne, COUNT(DISTINCT g.student_id) AS nb_eleves
                         FROM grades g JOIN evaluations e ON e.id = g.evaluation_id JOIN school_classes c ON c.id = e.class_id
                         WHERE g.note IS NOT NULL $we GROUP BY c.id ORDER BY c.nom");
    $st->execute($pe);
    $kpis['moyennes_par_classe'] = $st->fetchAll();

    // Taux de réussite : part des élèves dont la moyenne générale est >= 10
    $st = $pdo->prepare("SELECT m.avg_el FROM (SELECT g.student_id, AVG(g.note / e.bareme * 20) AS avg_el
                         FROM grades g JOIN evaluations e ON e.id = g.evaluation_id WHERE g.note IS NOT NULL $we GROUP BY g.student_id) m");
    $st->execute($pe);
    $avgs = array_map('floatval', $st->fetchAll(PDO::FETCH_COLUMN));
    $kpis['taux_reussite'] = $avgs ? round(count(array_filter($avgs, fn($a) => $a >= 10)) / count($avgs) * 100) : null;
    $kpis['moyenne_generale'] = $avgs ? round(array_sum($avgs) / count($avgs), 2) : null;

    // Absences / retards des 6 derniers mois
    [$wt, $pt] = schoolScope('school_id');
    $st = $pdo->prepare("SELECT DATE_FORMAT(date_abs, '%Y-%m') AS mois, SUM(type = 'ABSENT') AS absences, SUM(type = 'RETARD') AS retards
                         FROM attendance WHERE date_abs >= (CURDATE() - INTERVAL 6 MONTH) $wt GROUP BY mois ORDER BY mois");
    $st->execute($pt);
    $kpis['absences_par_mois'] = $st->fetchAll();

    // E-mails (30 jours)
    $st = $pdo->prepare("SELECT status, COUNT(*) AS n FROM email_logs WHERE created_at >= (NOW() - INTERVAL 30 DAY) $wt GROUP BY status");
    try { $st->execute($pt); $kpis['emails'] = $st->fetchAll(); } catch (PDOException $e) { $kpis['emails'] = []; }

    // Répartition garçons / filles
    $st = $pdo->prepare("SELECT COALESCE(sexe, 'N') AS sexe, COUNT(*) AS n FROM students WHERE deleted_at IS NULL AND statut = 'ACTIF' $wt GROUP BY sexe");
    $st->execute($pt);
    $kpis['repartition_sexe'] = $st->fetchAll();

    echo json_encode(['success' => true, 'kpis' => $kpis]);

} catch (PDOException $e) {
    error_log('[api/dashboard.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
