<?php
// api/payments.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi(['ADMIN', 'COMPTABLE']);

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('p.school_id');
            $sql = "SELECT p.id, p.school_id, p.recu_numero,
                           CONCAT(s.prenom, ' ', s.nom) AS eleve,
                           p.montant, p.mode_paiement, p.date_paiement, p.statut, p.student_id
                    FROM payments p
                    JOIN students s ON p.student_id = s.id
                    WHERE p.deleted_at IS NULL $where";

            if (isset($_GET['id'])) {
                $sql .= " AND p.id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge($params, [(int)$_GET['id']]));
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
                exit;
            }

            $sql .= " ORDER BY p.date_paiement DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['student_id']) || empty($input['montant'])) {
                jsonOut(['success' => false, 'error' => 'Élève et montant obligatoires.'], 400);
            }

            if ((float)$input['montant'] <= 0) jsonOut(['success' => false, 'error' => 'Le montant doit être positif.'], 400);
            $modes = ['ESPECES','VIREMENT','MOBILE_MONEY','CHEQUE'];
            $mode  = $input['mode_paiement'] ?? 'ESPECES';
            if (!in_array($mode, $modes, true)) jsonOut(['success' => false, 'error' => 'Mode de paiement invalide.'], 400);

            // L'école est déduite de l'élève, puis vérifiée par rapport au périmètre de l'utilisateur
            [$wS, $pS] = schoolScope('school_id');
            $stmt = $pdo->prepare("SELECT id, school_id FROM students WHERE deleted_at IS NULL $wS AND id = ?");
            $stmt->execute(array_merge($pS, [(int)$input['student_id']]));
            $stu = $stmt->fetch();
            if (!$stu) jsonOut(['success' => false, 'error' => 'Élève non autorisé.'], 403);
            $schoolId = (int)$stu['school_id'];

            // Récupérer le comptable_id lié au user connecté (s'il existe)
            $comptableId = null;
            $stmtC = $pdo->prepare("SELECT id FROM comptables WHERE user_id = ?");
            $stmtC->execute([(int)$_SESSION['user_id']]);
            $comptableId = $stmtC->fetchColumn() ?: null;

            $annee = anneeCourante($pdo);
            $recu = null;
            for ($i = 0; $i < 10; $i++) {
                $cand = 'REC-' . substr($annee, 0, 4) . '-' . strtoupper(bin2hex(random_bytes(3)));
                $check = $pdo->prepare("SELECT id FROM payments WHERE recu_numero = ?");
                $check->execute([$cand]);
                if (!$check->fetch()) { $recu = $cand; break; }
            }
            if ($recu === null) jsonOut(['success' => false, 'error' => 'Impossible de générer le reçu.'], 500);

            $stmt = $pdo->prepare("INSERT INTO payments
                (school_id, student_id, comptable_id, recu_numero, montant, mode_paiement, annee_scolaire, statut)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'VALIDE')");
            $stmt->execute([
                $schoolId,
                (int)$input['student_id'],
                $comptableId,
                $recu,
                $input['montant'],
                $mode,
                $annee
            ]);

            $payId = (int)$pdo->lastInsertId();
            $nm = $pdo->prepare("SELECT prenom, nom, class_id FROM students WHERE id = ?");
            $nm->execute([(int)$input['student_id']]);
            $stuRow = $nm->fetch();
            $attendu = fraisAttendusEleve($pdo, $schoolId, $stuRow && $stuRow['class_id'] ? (int)$stuRow['class_id'] : null, $annee);
            $pq = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM payments WHERE student_id = ? AND statut = 'VALIDE' AND deleted_at IS NULL AND annee_scolaire = ?");
            $pq->execute([(int)$input['student_id'], $annee]);
            $totalPaye = (float)$pq->fetchColumn();
            notifyStudentFamily($pdo, (int)$input['student_id'], 'Reçu de paiement ' . $recu, 'Paiement bien reçu',
                '<p>Nous accusons réception du paiement pour la scolarité de <strong>' . mh(($stuRow['prenom'] ?? '') . ' ' . ($stuRow['nom'] ?? '')) . '</strong>. Merci !</p>',
                ['N° de reçu' => $recu, 'Montant' => number_format((float)$input['montant'], 3, ',', ' ') . ' TND', 'Mode' => $mode,
                 'Total payé' => number_format($totalPaye, 3, ',', ' ') . ' TND', 'Reste à payer' => number_format(max(0, $attendu - $totalPaye), 3, ',', ' ') . ' TND'],
                'Voir mes paiements', '/pages/parent.php', 'payment');
            jsonOut(['success' => true, 'id' => $payId, 'school_id' => $schoolId, 'recu_numero' => $recu,
                     'message' => 'Paiement enregistré. Reçu N° : ' . $recu]);

        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['id'];
            $stmt = $pdo->prepare("SELECT id, school_id FROM payments WHERE deleted_at IS NULL AND 1=1 $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) jsonOut(['success' => false, 'error' => 'Paiement introuvable ou non autorisé.'], 404);

            $stmt = $pdo->prepare("UPDATE payments SET statut = 'ANNULE' WHERE id = ? AND school_id = ?");
            $stmt->execute([(int)$input['id'], $existing['school_id']]);

            jsonOut(['success' => true, 'message' => 'Paiement annulé.']);

        case 'DELETE':
            if (!in_array($_SESSION['role'] ?? '', ['ADMIN', 'SUPER_ADMIN'], true)) {
                jsonOut(['success' => false, 'error' => 'Seul un administrateur peut supprimer un paiement (utilisez « Annuler »).'], 403);
            }
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT id FROM payments WHERE deleted_at IS NULL AND 1=1 $where AND id = ?");
            $stmt->execute($params);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Paiement introuvable ou non autorisé.'], 404);

            $pdo->prepare("UPDATE payments SET deleted_at = NOW() WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Paiement supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/payments.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}