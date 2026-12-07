<?php
// api/fees.php — Grille tarifaire (frais de scolarité par niveau)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

protegerApi(['ADMIN', 'COMPTABLE']);
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            [$w, $p] = schoolScope('f.school_id');
            $st = $pdo->prepare("SELECT f.id, f.school_id, f.niveau_id, f.annee_scolaire, f.libelle, f.montant, f.frais_inscription, f.nb_echeances,
                                        f.montant AS frais_scolarite,
                                        COALESCE(n.libelle, 'Tous niveaux (défaut)') AS niveau_libelle
                                 FROM fee_structure f LEFT JOIN niveaux n ON n.id = f.niveau_id
                                 WHERE 1=1 $w ORDER BY f.annee_scolaire DESC, f.niveau_id IS NOT NULL, f.niveau_id");
            $st->execute($p);
            echo json_encode($st->fetchAll());
            break;

        case 'POST':
        case 'PUT':
            $in = jsonInput();
            if (!isset($in['montant']) && !isset($in['frais_scolarite'])) jsonOut(['success' => false, 'error' => 'Montant invalide.'], 400);
            if ((float)($in['montant'] ?? $in['frais_scolarite']) < 0) jsonOut(['success' => false, 'error' => 'Montant invalide.'], 400);
            $niveau = !empty($in['niveau_id']) ? (int)$in['niveau_id'] : null;
            $annee  = $in['annee_scolaire'] ?? anneeCourante($pdo);
            $libelle = trim((string)($in['libelle'] ?? '')) ?: 'Frais de scolarité annuels';
            // Le formulaire admin envoie frais_scolarite ; le comptable envoie montant
            if (!isset($in['montant']) && isset($in['frais_scolarite'])) $in['montant'] = $in['frais_scolarite'];
            $inscr = max(0, (float)($in['frais_inscription'] ?? 0));
            $nbEch = in_array((int)($in['nb_echeances'] ?? 3), [1, 2, 3, 4, 5, 6, 9, 10, 12], true) ? (int)$in['nb_echeances'] : 3;

            if ($method === 'PUT') {
                if (empty($in['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
                [$w, $p] = schoolScope('school_id');
                $st = $pdo->prepare("SELECT id, school_id FROM fee_structure WHERE 1=1 $w AND id = ?");
                $st->execute(array_merge($p, [(int)$in['id']]));
                $row = $st->fetch();
                if (!$row) jsonOut(['success' => false, 'error' => 'Tarif introuvable.'], 404);
                $pdo->prepare("UPDATE fee_structure SET libelle = ?, montant = ?, frais_inscription = ?, nb_echeances = ? WHERE id = ?")
                    ->execute([$libelle, $in['montant'], $inscr, $nbEch, (int)$in['id']]);
                jsonOut(['success' => true, 'school_id' => (int)$row['school_id'], 'message' => 'Tarif modifié.']);
            }

            // POST : école = école de l'utilisateur (ou fournie et autorisée)
            $schoolId = resolveSchoolId($in);
            if ($schoolId === null) jsonOut(['success' => false, 'error' => 'École non autorisée.'], 403);
            // Un tarif par (école, niveau, année) : on met à jour s'il existe
            $ex = $pdo->prepare("SELECT id FROM fee_structure WHERE school_id = ? AND niveau_id <=> ? AND annee_scolaire = ?");
            $ex->execute([$schoolId, $niveau, $annee]);
            $id = $ex->fetchColumn();
            if ($id) {
                $pdo->prepare("UPDATE fee_structure SET libelle = ?, montant = ?, frais_inscription = ?, nb_echeances = ? WHERE id = ?")->execute([$libelle, $in['montant'], $inscr, $nbEch, (int)$id]);
            } else {
                $pdo->prepare("INSERT INTO fee_structure (school_id, niveau_id, annee_scolaire, libelle, montant, frais_inscription, nb_echeances) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$schoolId, $niveau, $annee, $libelle, $in['montant'], $inscr, $nbEch]);
                $id = $pdo->lastInsertId();
            }
            jsonOut(['success' => true, 'id' => (int)$id, 'school_id' => $schoolId, 'message' => 'Tarif enregistré.']);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            [$w, $p] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id FROM fee_structure WHERE 1=1 $w AND id = ?");
            $st->execute(array_merge($p, [(int)$_GET['id']]));
            if (!$st->fetch()) jsonOut(['success' => false, 'error' => 'Tarif introuvable.'], 404);
            $pdo->prepare("DELETE FROM fee_structure WHERE id = ?")->execute([(int)$_GET['id']]);
            jsonOut(['success' => true, 'message' => 'Tarif supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/fees.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
