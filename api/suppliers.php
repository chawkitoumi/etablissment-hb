<?php
// api/suppliers.php — Fournisseurs
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi(['ADMIN', 'COMPTABLE']);
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            [$w, $p] = schoolScope('s.school_id');
            $st = $pdo->prepare("SELECT s.id, s.school_id, s.nom, s.categorie, s.telephone, s.email,
                                        COALESCE((SELECT SUM(e.montant) FROM expenses e WHERE e.supplier_id = s.id AND e.deleted_at IS NULL), 0) AS total_depense
                                 FROM suppliers s WHERE s.deleted_at IS NULL $w ORDER BY s.nom");
            $st->execute($p);
            echo json_encode($st->fetchAll());
            break;

        case 'POST':
            $in = jsonInput();
            if (trim((string)($in['nom'] ?? '')) === '') jsonOut(['success' => false, 'error' => 'Le nom est obligatoire.'], 400);
            $schoolId = !empty($in['school_id']) ? (int)$in['school_id'] : currentSchoolId();
            if ($schoolId === null || (!isSuperAdmin() && !in_array($schoolId, allowedSchoolIds(), true))) {
                jsonOut(['success' => false, 'error' => 'École non autorisée.'], 403);
            }
            $pdo->prepare("INSERT INTO suppliers (school_id, nom, categorie, telephone, email) VALUES (?, ?, ?, ?, ?)")
                ->execute([$schoolId, trim($in['nom']), $in['categorie'] ?? null, $in['telephone'] ?? null, $in['email'] ?? null]);
            jsonOut(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'school_id' => $schoolId, 'message' => 'Fournisseur ajouté.']);

        case 'PUT':
            $in = jsonInput();
            if (empty($in['id']) || trim((string)($in['nom'] ?? '')) === '') jsonOut(['success' => false, 'error' => 'ID et nom obligatoires.'], 400);
            [$w, $p] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id, school_id FROM suppliers WHERE deleted_at IS NULL $w AND id = ?");
            $st->execute(array_merge($p, [(int)$in['id']]));
            $row = $st->fetch();
            if (!$row) jsonOut(['success' => false, 'error' => 'Fournisseur introuvable.'], 404);
            $pdo->prepare("UPDATE suppliers SET nom = ?, categorie = ?, telephone = ?, email = ? WHERE id = ?")
                ->execute([trim($in['nom']), $in['categorie'] ?? null, $in['telephone'] ?? null, $in['email'] ?? null, (int)$in['id']]);
            jsonOut(['success' => true, 'school_id' => (int)$row['school_id'], 'message' => 'Fournisseur modifié.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            [$w, $p] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id FROM suppliers WHERE deleted_at IS NULL $w AND id = ?");
            $st->execute(array_merge($p, [(int)$_GET['id']]));
            if (!$st->fetch()) jsonOut(['success' => false, 'error' => 'Fournisseur introuvable.'], 404);
            $pdo->prepare("UPDATE suppliers SET deleted_at = NOW() WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Fournisseur supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/suppliers.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
