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
                           p.montant, p.mode_paiement, p.date_paiement, p.statut, p.student_id,
                           p.reference, p.type_frais, p.note, p.annee_scolaire, s.matricule, c.nom AS classe
                    FROM payments p
                    JOIN students s ON p.student_id = s.id
                    LEFT JOIN school_classes c ON c.id = s.class_id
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
            $nm = $pdo->prepare("SELECT prenom, nom, class_id, matricule FROM students WHERE id = ?");
            $nm->execute([(int)$input['student_id']]);
            $stuRow = $nm->fetch();
            $attendu = fraisAttendusEleve($pdo, $schoolId, $stuRow && $stuRow['class_id'] ? (int)$stuRow['class_id'] : null, $annee);
            $pq = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM payments WHERE student_id = ? AND statut = 'VALIDE' AND deleted_at IS NULL AND annee_scolaire = ?");
            $pq->execute([(int)$input['student_id'], $annee]);
            $dejaPaye = (float)$pq->fetchColumn();
            $montant = round((float)$input['montant'], 3);
            if ($attendu > 0 && $dejaPaye + $montant > $attendu + 0.0005 && empty($input['force'])) {
                jsonOut(['success' => false, 'error' => 'Ce paiement dépasse le solde restant (' . number_format(max(0, $attendu - $dejaPaye), 3, ',', ' ') . ' TND). Vérifiez le montant.'], 422);
            }

            // Date : aujourd'hui par défaut, jamais dans le futur
            $date = !empty($input['date_paiement']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$input['date_paiement']) ? $input['date_paiement'] : date('Y-m-d');
            if ($date > date('Y-m-d')) jsonOut(['success' => false, 'error' => 'La date de paiement ne peut pas être dans le futur.'], 400);
            $datetime = $date . ' ' . date('H:i:s');
            $types = ['SCOLARITE', 'INSCRIPTION', 'CANTINE', 'TRANSPORT', 'AUTRE'];
            $typeFrais = in_array($input['type_frais'] ?? 'SCOLARITE', $types, true) ? ($input['type_frais'] ?? 'SCOLARITE') : 'SCOLARITE';

            $recu = null;
            for ($i = 0; $i < 10; $i++) {
                $cand = 'REC-' . substr($annee, 0, 4) . '-' . strtoupper(bin2hex(random_bytes(3)));
                $check = $pdo->prepare("SELECT id FROM payments WHERE recu_numero = ?");
                $check->execute([$cand]);
                if (!$check->fetch()) { $recu = $cand; break; }
            }
            if ($recu === null) jsonOut(['success' => false, 'error' => 'Impossible de générer le reçu.'], 500);

            $pdo->prepare("INSERT INTO payments
                (school_id, student_id, comptable_id, recu_numero, montant, date_paiement, mode_paiement, annee_scolaire, statut, reference, type_frais, note)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'VALIDE', ?, ?, ?)")
                ->execute([$schoolId, (int)$input['student_id'], $comptableId, $recu, $montant, $datetime, $mode, $annee,
                           trim((string)($input['reference'] ?? '')) ?: null, $typeFrais, trim((string)($input['note'] ?? '')) ?: null]);
            $payId = (int)$pdo->lastInsertId();

            $totalPaye = $dejaPaye + $montant;
            notifyStudentFamily($pdo, (int)$input['student_id'], 'Reçu de paiement ' . $recu, 'Paiement bien reçu',
                '<p>Nous accusons réception du paiement pour la scolarité de <strong>' . mh(($stuRow['prenom'] ?? '') . ' ' . ($stuRow['nom'] ?? '')) . '</strong>. Merci !</p>',
                ['N° de reçu' => $recu, 'Montant' => number_format($montant, 3, ',', ' ') . ' TND', 'Mode' => $mode,
                 'Total payé' => number_format($totalPaye, 3, ',', ' ') . ' TND', 'Reste à payer' => number_format(max(0, $attendu - $totalPaye), 3, ',', ' ') . ' TND'],
                'Voir mes paiements', '/pages/parent.php', 'payment');
            jsonOut(['success' => true, 'id' => $payId, 'school_id' => $schoolId, 'recu_numero' => $recu,
                     'eleve' => trim(($stuRow['prenom'] ?? '') . ' ' . ($stuRow['nom'] ?? '')), 'matricule' => $stuRow['matricule'] ?? null,
                     'montant' => $montant, 'mode_paiement' => $mode, 'date_paiement' => $datetime, 'statut' => 'VALIDE',
                     'type_frais' => $typeFrais, 'reference' => $input['reference'] ?? null,
                     'total_paye' => $totalPaye, 'reste' => max(0, $attendu - $totalPaye),
                     'message' => 'Paiement enregistré. Reçu N° : ' . $recu]);

        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);

            [$where, $params] = schoolScope('school_id');
            $params[] = (int)$input['id'];
            $stmt = $pdo->prepare("SELECT id, school_id, statut FROM payments WHERE deleted_at IS NULL AND 1=1 $where AND id = ?");
            $stmt->execute($params);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) jsonOut(['success' => false, 'error' => 'Paiement introuvable ou non autorisé.'], 404);

            if ($existing['statut'] === 'ANNULE') jsonOut(['success' => false, 'error' => 'Ce paiement est déjà annulé.'], 409);
            $stmt = $pdo->prepare("UPDATE payments SET statut = 'ANNULE' WHERE id = ? AND school_id = ?");
            $stmt->execute([(int)$input['id'], $existing['school_id']]);

            jsonOut(['success' => true, 'school_id' => (int)$existing['school_id'], 'message' => 'Paiement annulé.']);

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