<?php
// api/certificates.php — Certificats d'élèves (ADMIN)
// GET [?student_id=&type=&statut=]  : historique des certificats émis
// GET ?id=                          : certificat complet, prêt à imprimer (élève, école, moyenne, absences…)
// POST {student_id, type, motif?, date_emission?}  : émet un certificat numéroté
// DELETE ?id=                       : annule un certificat (statut ANNULE, conservé pour traçabilité)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi('ADMIN');

const CERT_TYPES = [
    'SCOLARITE'   => 'Certificat de scolarité',
    'INSCRIPTION' => "Attestation d'inscription",
    'REUSSITE'    => 'Certificat de réussite',
    'ASSIDUITE'   => "Attestation d'assiduité",
    'CONDUITE'    => 'Certificat de bonne conduite',
    'RADIATION'   => 'Certificat de radiation / de sortie',
];

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {

        case 'GET':
            [$where, $params] = schoolScope('ce.school_id');

            if (isset($_GET['id'])) {
                $st = $pdo->prepare("SELECT ce.*, s.nom, s.prenom, s.matricule, s.date_naissance, s.lieu_naissance, s.sexe, s.class_id,
                                            c.nom AS classe_nom, n.libelle AS niveau,
                                            sc.name AS ecole, sc.address AS ecole_adresse, sc.phone AS ecole_tel, sc.email AS ecole_email,
                                            CONCAT(u.prenom, ' ', u.nom) AS emis_par_nom
                                     FROM certificates ce
                                     JOIN students s ON s.id = ce.student_id
                                     JOIN schools sc ON sc.id = ce.school_id
                                     LEFT JOIN school_classes c ON c.id = s.class_id
                                     LEFT JOIN niveaux n ON n.id = c.niveau_id
                                     LEFT JOIN users u ON u.id = ce.emis_par
                                     WHERE 1=1 $where AND ce.id = ?");
                $st->execute(array_merge($params, [(int)$_GET['id']]));
                $cert = $st->fetch();
                if (!$cert) jsonOut(['success' => false, 'error' => 'Certificat introuvable.'], 404);
                $cert['type_libelle'] = CERT_TYPES[$cert['type']] ?? $cert['type'];

                // Données de contexte selon le type
                $b = $pdo->prepare("SELECT trimestre, moyenne_generale, rang, mention FROM bulletins WHERE eleve_id = ? AND annee_scolaire = ? AND moyenne_generale IS NOT NULL ORDER BY trimestre DESC LIMIT 1");
                $b->execute([(int)$cert['student_id'], $cert['annee_scolaire']]);
                $cert['dernier_bulletin'] = $b->fetch() ?: null;
                $a = $pdo->prepare("SELECT SUM(type='ABSENT') AS absences, SUM(type='ABSENT' AND justifie=0) AS non_justifiees, SUM(type='RETARD') AS retards
                                    FROM attendance WHERE student_id = ?");
                $a->execute([(int)$cert['student_id']]);
                $cert['assiduite'] = $a->fetch();
                echo json_encode($cert);
                exit;
            }

            $sql = "SELECT ce.id, ce.school_id, ce.numero, ce.type, ce.annee_scolaire, ce.date_emission, ce.motif, ce.statut, ce.student_id,
                           s.nom, s.prenom, s.matricule, c.nom AS classe_nom
                    FROM certificates ce
                    JOIN students s ON s.id = ce.student_id
                    LEFT JOIN school_classes c ON c.id = s.class_id
                    WHERE 1=1 $where";
            if (!empty($_GET['student_id'])) { $sql .= " AND ce.student_id = ?"; $params[] = (int)$_GET['student_id']; }
            if (!empty($_GET['type']) && isset(CERT_TYPES[$_GET['type']])) { $sql .= " AND ce.type = ?"; $params[] = $_GET['type']; }
            if (!empty($_GET['statut']) && in_array($_GET['statut'], ['VALIDE', 'ANNULE'], true)) { $sql .= " AND ce.statut = ?"; $params[] = $_GET['statut']; }
            $sql .= " ORDER BY ce.date_emission DESC, ce.id DESC";
            $st = $pdo->prepare($sql);
            $st->execute($params);
            $rows = $st->fetchAll();
            foreach ($rows as &$r) $r['type_libelle'] = CERT_TYPES[$r['type']] ?? $r['type'];
            echo json_encode($rows);
            break;

        case 'POST':
            $in = jsonInput();
            $type = (string)($in['type'] ?? '');
            if (!isset(CERT_TYPES[$type])) jsonOut(['success' => false, 'error' => 'Type de certificat invalide.'], 400);

            [$wS, $pS] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id, school_id, nom, prenom, class_id, statut FROM students WHERE deleted_at IS NULL $wS AND id = ?");
            $st->execute(array_merge($pS, [(int)($in['student_id'] ?? 0)]));
            $stu = $st->fetch();
            if (!$stu) jsonOut(['success' => false, 'error' => 'Élève introuvable ou non autorisé.'], 404);
            if ($type !== 'RADIATION' && $stu['statut'] !== 'ACTIF') jsonOut(['success' => false, 'error' => "Cet élève n'est plus actif dans l'établissement."], 422);

            $date = (!empty($in['date_emission']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$in['date_emission'])) ? $in['date_emission'] : date('Y-m-d');
            $annee = anneeCourante($pdo);
            $schoolId = (int)$stu['school_id'];

            // Numéro séquentiel par école et par année : CERT-2026-0007
            $numero = null;
            for ($i = 0; $i < 8; $i++) {
                $q = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE school_id = ? AND YEAR(date_emission) = ?");
                $q->execute([$schoolId, (int)substr($date, 0, 4)]);
                $cand = sprintf('CERT-%s-%04d', substr($date, 0, 4), (int)$q->fetchColumn() + 1 + $i);
                $c = $pdo->prepare("SELECT 1 FROM certificates WHERE numero = ?");
                $c->execute([$cand]);
                if (!$c->fetchColumn()) { $numero = $cand; break; }
            }
            if ($numero === null) jsonOut(['success' => false, 'error' => 'Impossible de générer le numéro.'], 500);

            $pdo->prepare("INSERT INTO certificates (school_id, student_id, numero, type, annee_scolaire, date_emission, motif, emis_par)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$schoolId, (int)$stu['id'], $numero, $type, $annee, $date, trim((string)($in['motif'] ?? '')) ?: null, (int)$_SESSION['user_id']]);
            $id = (int)$pdo->lastInsertId();

            notifyStudentFamily($pdo, (int)$stu['id'], CERT_TYPES[$type] . ' disponible', 'Un document a été délivré',
                '<p>L\'administration a délivré un document officiel pour <strong>' . mh($stu['prenom'] . ' ' . $stu['nom']) . '</strong>. Vous pouvez le retirer au secrétariat.</p>',
                ['Document' => CERT_TYPES[$type], 'Numéro' => $numero, 'Date' => $date], null, null, 'certificate');
            jsonOut(['success' => true, 'id' => $id, 'numero' => $numero, 'school_id' => $schoolId, 'message' => CERT_TYPES[$type] . ' émis : ' . $numero]);

        case 'DELETE':
            if (!isset($_GET['id'])) jsonOut(['success' => false, 'error' => 'ID manquant.'], 400);
            [$where, $params] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id, school_id, statut FROM certificates WHERE 1=1 $where AND id = ?");
            $st->execute(array_merge($params, [(int)$_GET['id']]));
            $row = $st->fetch();
            if (!$row) jsonOut(['success' => false, 'error' => 'Certificat introuvable.'], 404);
            if ($row['statut'] === 'ANNULE') jsonOut(['success' => false, 'error' => 'Déjà annulé.'], 409);
            $pdo->prepare("UPDATE certificates SET statut = 'ANNULE' WHERE id = ?")->execute([(int)$row['id']]);
            jsonOut(['success' => true, 'school_id' => (int)$row['school_id'], 'message' => 'Certificat annulé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/certificates.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
