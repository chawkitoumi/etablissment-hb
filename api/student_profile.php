<?php
// api/student_profile.php?id=  — Fiche complète d'un élève (ADMIN) : identité, parent, notes, bulletins, absences, finances, certificats
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

protegerApi('ADMIN');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);

try {
    [$w, $p] = schoolScope('s.school_id');
    $st = $pdo->prepare("SELECT s.id, s.school_id, s.nom, s.prenom, s.matricule, s.date_naissance, s.lieu_naissance, s.medical_info, s.sexe, s.statut, s.class_id,
                                c.nom AS classe_nom, n.libelle AS niveau, u.email AS email_eleve,
                                CONCAT(pu.prenom, ' ', pu.nom) AS parent_nom, pu.email AS parent_email, COALESCE(pa.telephone, pu.telephone) AS parent_tel, pa.lien_parente
                         FROM students s
                         LEFT JOIN school_classes c ON c.id = s.class_id
                         LEFT JOIN niveaux n ON n.id = c.niveau_id
                         LEFT JOIN users u ON u.id = s.user_id
                         LEFT JOIN parents pa ON pa.id = s.parent_id
                         LEFT JOIN users pu ON pu.id = pa.user_id
                         WHERE s.deleted_at IS NULL $w AND s.id = ?");
    $st->execute(array_merge($p, [(int)($_GET['id'] ?? 0)]));
    $stu = $st->fetch();
    if (!$stu) jsonOut(['success' => false, 'error' => 'Élève introuvable.'], 404);
    $sid = (int)$stu['id']; $annee = anneeCourante($pdo);

    $q = $pdo->prepare("SELECT trimestre, moyenne_generale, rang, mention, nb_absences, appreciation FROM bulletins WHERE eleve_id = ? AND annee_scolaire = ? ORDER BY trimestre");
    $q->execute([$sid, $annee]); $bulletins = $q->fetchAll();

    $q = $pdo->prepare("SELECT sub.nom AS matiere, e.titre, e.trimestre, e.date_eval, g.note, e.bareme
                        FROM grades g JOIN evaluations e ON e.id = g.evaluation_id JOIN subjects sub ON sub.id = e.subject_id
                        WHERE g.student_id = ? AND g.note IS NOT NULL ORDER BY e.date_eval DESC LIMIT 12");
    $q->execute([$sid]); $notes = $q->fetchAll();

    $q = $pdo->prepare("SELECT date_abs, type, justifie, motif FROM attendance WHERE student_id = ? ORDER BY date_abs DESC LIMIT 15");
    $q->execute([$sid]); $abs = $q->fetchAll();
    $q = $pdo->prepare("SELECT SUM(type='ABSENT') AS absences, SUM(type='ABSENT' AND justifie=0) AS non_justifiees, SUM(type='RETARD') AS retards FROM attendance WHERE student_id = ?");
    $q->execute([$sid]); $absTot = $q->fetch();

    $q = $pdo->prepare("SELECT recu_numero, montant, mode_paiement, date_paiement, statut FROM payments WHERE student_id = ? AND deleted_at IS NULL AND annee_scolaire = ? ORDER BY date_paiement DESC");
    $q->execute([$sid, $annee]); $pays = $q->fetchAll();
    $paye = 0.0; foreach ($pays as $x) if ($x['statut'] === 'VALIDE') $paye += (float)$x['montant'];
    $du = fraisAttendusEleve($pdo, (int)$stu['school_id'], $stu['class_id'] ? (int)$stu['class_id'] : null, $annee);

    $q = $pdo->prepare("SELECT id, numero, type, date_emission, statut FROM certificates WHERE student_id = ? ORDER BY date_emission DESC");
    $q->execute([$sid]); $certs = $q->fetchAll();

    echo json_encode(['success' => true, 'eleve' => $stu, 'annee_scolaire' => $annee, 'bulletins' => $bulletins, 'notes' => $notes,
                      'absences' => $abs, 'absences_total' => $absTot,
                      'finances' => ['total_du' => $du, 'total_paye' => $paye, 'reste' => max(0, $du - $paye), 'paiements' => $pays],
                      'certificats' => $certs]);
} catch (PDOException $e) {
    error_log('[api/student_profile.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
