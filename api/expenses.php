<?php
// api/expenses.php — Charges / dépenses de l'école
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi(['ADMIN', 'COMPTABLE']);
$method = $_SERVER['REQUEST_METHOD'];
const EXPENSE_CATS = ['SALAIRES','FOURNITURES','MAINTENANCE','ELECTRICITE_EAU','TRANSPORT','AUTRE'];

function validerDepense(PDO $pdo, array $in, int $schoolId): array {
    $lib = trim((string)($in['libelle'] ?? ''));
    $mt  = (float)($in['montant'] ?? 0);
    $cat = $in['categorie'] ?? 'AUTRE';
    $dt  = $in['date_depense'] ?? date('Y-m-d');
    if ($lib === '' || $mt <= 0) jsonOut(['success' => false, 'error' => 'Libellé et montant (> 0) obligatoires.'], 400);
    if (!in_array($cat, EXPENSE_CATS, true)) jsonOut(['success' => false, 'error' => 'Catégorie invalide.'], 400);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$dt)) jsonOut(['success' => false, 'error' => 'Date invalide.'], 400);
    $sup = !empty($in['supplier_id']) ? (int)$in['supplier_id'] : null;
    if ($sup !== null) {
        $c = $pdo->prepare("SELECT id FROM suppliers WHERE id = ? AND school_id = ? AND deleted_at IS NULL");
        $c->execute([$sup, $schoolId]);
        if (!$c->fetch()) jsonOut(['success' => false, 'error' => 'Fournisseur invalide pour cette école.'], 400);
    }
    return [$lib, $mt, $cat, $dt, $sup];
}

try {
    switch ($method) {
        case 'GET':
            [$w, $p] = schoolScope('e.school_id');
            $sql = "SELECT e.id, e.school_id, e.supplier_id, e.categorie, e.libelle, e.montant, e.date_depense,
                           s.nom AS fournisseur
                    FROM expenses e LEFT JOIN suppliers s ON s.id = e.supplier_id
                    WHERE e.deleted_at IS NULL $w";
            if (!empty($_GET['month']) && preg_match('/^\d{4}-\d{2}$/', $_GET['month'])) {
                $sql .= " AND DATE_FORMAT(e.date_depense, '%Y-%m') = ?"; $p[] = $_GET['month'];
            }
            $sql .= " ORDER BY e.date_depense DESC, e.id DESC";
            $st = $pdo->prepare($sql);
            $st->execute($p);
            echo json_encode($st->fetchAll());
            break;

        case 'POST':
            $in = jsonInput();
            $schoolId = !empty($in['school_id']) ? (int)$in['school_id'] : currentSchoolId();
            if ($schoolId === null || (!isSuperAdmin() && !in_array($schoolId, allowedSchoolIds(), true))) {
                jsonOut(['success' => false, 'error' => 'École non autorisée.'], 403);
            }
            [$lib, $mt, $cat, $dt, $sup] = validerDepense($pdo, $in, $schoolId);
            $pdo->prepare("INSERT INTO expenses (school_id, supplier_id, categorie, libelle, montant, date_depense, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$schoolId, $sup, $cat, $lib, $mt, $dt, (int)$_SESSION['user_id']]);
            jsonOut(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'school_id' => $schoolId, 'message' => 'Charge enregistrée.']);

        case 'PUT':
            $in = jsonInput();
            if (empty($in['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            [$w, $p] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id, school_id FROM expenses WHERE deleted_at IS NULL $w AND id = ?");
            $st->execute(array_merge($p, [(int)$in['id']]));
            $row = $st->fetch();
            if (!$row) jsonOut(['success' => false, 'error' => 'Charge introuvable.'], 404);
            [$lib, $mt, $cat, $dt, $sup] = validerDepense($pdo, $in, (int)$row['school_id']);
            $pdo->prepare("UPDATE expenses SET supplier_id = ?, categorie = ?, libelle = ?, montant = ?, date_depense = ? WHERE id = ?")
                ->execute([$sup, $cat, $lib, $mt, $dt, (int)$in['id']]);
            jsonOut(['success' => true, 'school_id' => (int)$row['school_id'], 'message' => 'Charge modifiée.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            [$w, $p] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id FROM expenses WHERE deleted_at IS NULL $w AND id = ?");
            $st->execute(array_merge($p, [(int)$_GET['id']]));
            if (!$st->fetch()) jsonOut(['success' => false, 'error' => 'Charge introuvable.'], 404);
            $pdo->prepare("UPDATE expenses SET deleted_at = NOW() WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Charge supprimée.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/expenses.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
