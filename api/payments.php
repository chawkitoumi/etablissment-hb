<?php
// api/payments.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi('ADMIN');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('p.school_id');
            $sql = "SELECT p.id, p.school_id, p.recu_numero,
                           CONCAT(u.prenom, ' ', u.nom) AS eleve,
                           p.montant, p.mode_paiement, p.date_paiement, p.statut, p.student_id
                    FROM payments p
                    JOIN students s ON p.student_id = s.id
                    JOIN users u    ON s.user_id    = u.id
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

            $schoolId = isSuperAdmin()
                ? (!empty($input['school_id']) ? (int)$input['school_id'] : null)
                : currentSchoolId();
            if ($schoolId === null) jsonOut(['success' => false, 'error' => 'school_id requis.'], 400);

            // Vérifier que l'élève appartient à la même école
            $stmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND school_id = ?");
            $stmt->execute([(int)$input['student_id'], $schoolId]);
            if (!$stmt->fetch()) jsonOut(['success' => false, 'error' => 'Élève non autorisé.'], 403);

            // Récupérer le comptable_id lié au user connecté (s'il existe)
            $comptableId = null;
            $stmtC = $pdo->prepare("SELECT id FROM comptables WHERE user_id = ?");
            $stmtC->execute([(int)$_SESSION['user_id']]);
            $comptableId = $stmtC->fetchColumn() ?: null;

            $recu = 'REC-2026-' . rand(1000, 9999);
            $check = $pdo->prepare("SELECT id FROM payments WHERE recu_numero = ?");
            $check->execute([$recu]);
            if ($check->fetch()) $recu = 'REC-2026-' . rand(10000, 99999);

            $stmt = $pdo->prepare("INSERT INTO payments
                (school_id, student_id, comptable_id, recu_numero, montant, mode_paiement, annee_scolaire, statut)
                VALUES (?, ?, ?, ?, ?, ?, '2026-2027', 'VALIDE')");
            $stmt->execute([
                $schoolId,
                (int)$input['student_id'],
                $comptableId,
                $recu,
                $input['montant'],
                $input['mode_paiement'] ?? 'ESPECES'
            ]);

            jsonOut(['success' => true, 'message' => 'Paiement enregistré. Reçu N° : ' . $recu]);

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