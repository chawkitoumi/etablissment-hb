<?php
// api/dashboard.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');

try {
    $kpis = [];

    // Construction des filtres d'école
    [$whereS,  $pS]  = schoolScope('school_id');       // students
    [$whereT,  $pT]  = schoolScope('school_id');       // teachers
    [$whereC,  $pC]  = schoolScope('school_id');       // school_classes
    [$whereP,  $pP]  = schoolScope('school_id');       // payments

    // 1. Total Élèves
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE deleted_at IS NULL $whereS");
    $stmt->execute($pS);
    $kpis['total_eleves'] = (int)$stmt->fetchColumn();

    // 2. Total Enseignants
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM teachers WHERE deleted_at IS NULL $whereT");
    $stmt->execute($pT);
    $kpis['total_enseignants'] = (int)$stmt->fetchColumn();

    // 3. Total Classes
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM school_classes WHERE deleted_at IS NULL $whereC");
    $stmt->execute($pC);
    $kpis['total_classes'] = (int)$stmt->fetchColumn();

    // 4. Total Encaissé
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) FROM payments WHERE statut = 'VALIDE' AND deleted_at IS NULL $whereP");
    $stmt->execute($pP);
    $kpis['total_encaisse'] = (float)$stmt->fetchColumn();

    // 5. Total Attendu (estimation simple)
    $kpis['total_attendu'] = $kpis['total_eleves'] * 800;
    $kpis['reste_a_payer'] = max(0, $kpis['total_attendu'] - $kpis['total_encaisse']);

    // 6. Élèves par classe
    [$whereCc, $pCc] = schoolScope('c.school_id');
    $stmt = $pdo->prepare("
        SELECT c.nom AS classe, COUNT(s.id) AS effectif
        FROM school_classes c
        LEFT JOIN students s ON s.class_id = c.id AND s.deleted_at IS NULL
        WHERE c.deleted_at IS NULL $whereCc
        GROUP BY c.id
    ");
    $stmt->execute($pCc);
    $kpis['eleves_par_classe'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 7. Derniers paiements
    [$wherePp, $pPp] = schoolScope('p.school_id');
    $stmt = $pdo->prepare("
        SELECT CONCAT(s.prenom, ' ', s.nom) AS eleve, p.montant
        FROM payments p
        JOIN students s ON p.student_id = s.id
        WHERE p.statut = 'VALIDE' AND p.deleted_at IS NULL $wherePp
        ORDER BY p.date_paiement DESC
        LIMIT 5
    ");
    $stmt->execute($pPp);
    $kpis['derniers_paiements'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'kpis' => $kpis]);

} catch (PDOException $e) {
    error_log('[api/dashboard.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}