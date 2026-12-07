<?php
// api/attendance.php — Suivi des absences et retards (ADMIN)
// GET [?class_id=&type=&justifie=&from=&to=&student_id=]  + KPI
// POST {student_id, date_abs, type, motif?, justifie?}    : saisie manuelle
// PUT  {id, justifie, motif?}                              : justifier / rejeter
// DELETE ?id=
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

protegerApi('ADMIN');
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            [$where, $params] = schoolScope('a.school_id');
            $sql = "SELECT a.id, a.school_id, a.student_id, a.class_id, a.date_abs, a.type, a.justifie, a.motif,
                           s.nom, s.prenom, s.matricule, c.nom AS classe_nom,
                           CONCAT(u.prenom, ' ', u.nom) AS saisi_par
                    FROM attendance a
                    JOIN students s ON s.id = a.student_id
                    LEFT JOIN school_classes c ON c.id = COALESCE(a.class_id, s.class_id)
                    LEFT JOIN teachers t ON t.id = a.teacher_id
                    LEFT JOIN users u ON u.id = t.user_id
                    WHERE s.deleted_at IS NULL $where";
            foreach (['class_id' => 'COALESCE(a.class_id, s.class_id)', 'student_id' => 'a.student_id'] as $k => $col) {
                if (!empty($_GET[$k])) { $sql .= " AND $col = ?"; $params[] = (int)$_GET[$k]; }
            }
            if (!empty($_GET['type']) && in_array($_GET['type'], ['ABSENT', 'RETARD'], true)) { $sql .= " AND a.type = ?"; $params[] = $_GET['type']; }
            if (isset($_GET['justifie']) && $_GET['justifie'] !== '') { $sql .= " AND a.justifie = ?"; $params[] = (int)$_GET['justifie']; }
            if (!empty($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'])) { $sql .= " AND a.date_abs >= ?"; $params[] = $_GET['from']; }
            if (!empty($_GET['to'])   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to']))   { $sql .= " AND a.date_abs <= ?"; $params[] = $_GET['to']; }
            $sql .= " ORDER BY a.date_abs DESC, s.nom ASC LIMIT 1000";
            $st = $pdo->prepare($sql);
            $st->execute($params);
            $rows = $st->fetchAll();

            $kpi = ['total' => count($rows), 'absences' => 0, 'retards' => 0, 'non_justifiees' => 0, 'justifiees' => 0];
            foreach ($rows as $r) {
                if ($r['type'] === 'ABSENT') $kpi['absences']++; else $kpi['retards']++;
                if ((int)$r['justifie'] === 1) $kpi['justifiees']++; else $kpi['non_justifiees']++;
            }
            // Élèves les plus absents (sur la sélection)
            $top = [];
            foreach ($rows as $r) {
                if ($r['type'] !== 'ABSENT') continue;
                $k = $r['student_id'];
                $top[$k] = $top[$k] ?? ['student_id' => $k, 'eleve' => $r['prenom'] . ' ' . $r['nom'], 'classe' => $r['classe_nom'], 'nb' => 0];
                $top[$k]['nb']++;
            }
            usort($top, fn($a, $b) => $b['nb'] <=> $a['nb']);
            echo json_encode(['rows' => $rows, 'kpi' => $kpi, 'top_absents' => array_slice(array_values($top), 0, 5)]);
            break;

        case 'POST':
            $in = jsonInput();
            [$wS, $pS] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id, school_id, class_id FROM students WHERE deleted_at IS NULL $wS AND id = ?");
            $st->execute(array_merge($pS, [(int)($in['student_id'] ?? 0)]));
            $stu = $st->fetch();
            if (!$stu) jsonOut(['success' => false, 'error' => 'Élève introuvable ou non autorisé.'], 404);
            $date = (!empty($in['date_abs']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$in['date_abs'])) ? $in['date_abs'] : date('Y-m-d');
            if ($date > date('Y-m-d')) jsonOut(['success' => false, 'error' => 'La date ne peut pas être dans le futur.'], 400);
            $type = in_array($in['type'] ?? 'ABSENT', ['ABSENT', 'RETARD'], true) ? $in['type'] : 'ABSENT';
            $pdo->prepare("INSERT INTO attendance (school_id, student_id, class_id, date_abs, type, justifie, motif)
                           VALUES (?, ?, ?, ?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE type = VALUES(type), justifie = VALUES(justifie), motif = VALUES(motif)")
                ->execute([(int)$stu['school_id'], (int)$stu['id'], $stu['class_id'], $date, $type, !empty($in['justifie']) ? 1 : 0, trim((string)($in['motif'] ?? '')) ?: null]);
            if ($type === 'ABSENT') {
                notifyStudentFamily($pdo, (int)$stu['id'], 'Absence signalée', 'Absence enregistrée',
                    '<p>Une absence a été enregistrée le <strong>' . mh($date) . '</strong>. Vous pouvez la justifier depuis votre espace parent.</p>', [], 'Justifier l\'absence', '/pages/parent.php', 'absence');
            }
            jsonOut(['success' => true, 'school_id' => (int)$stu['school_id'], 'message' => 'Enregistré.']);

        case 'PUT':
            $in = jsonInput();
            [$where, $params] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id, school_id FROM attendance WHERE 1=1 $where AND id = ?");
            $st->execute(array_merge($params, [(int)($in['id'] ?? 0)]));
            $row = $st->fetch();
            if (!$row) jsonOut(['success' => false, 'error' => 'Introuvable.'], 404);
            $pdo->prepare("UPDATE attendance SET justifie = ?, motif = COALESCE(?, motif) WHERE id = ?")
                ->execute([!empty($in['justifie']) ? 1 : 0, isset($in['motif']) ? (trim((string)$in['motif']) ?: null) : null, (int)$row['id']]);
            jsonOut(['success' => true, 'school_id' => (int)$row['school_id'], 'message' => 'Mis à jour.']);

        case 'DELETE':
            [$where, $params] = schoolScope('school_id');
            $st = $pdo->prepare("SELECT id, school_id FROM attendance WHERE 1=1 $where AND id = ?");
            $st->execute(array_merge($params, [(int)($_GET['id'] ?? 0)]));
            $row = $st->fetch();
            if (!$row) jsonOut(['success' => false, 'error' => 'Introuvable.'], 404);
            $pdo->prepare("DELETE FROM attendance WHERE id = ?")->execute([(int)$row['id']]);
            jsonOut(['success' => true, 'school_id' => (int)$row['school_id'], 'message' => 'Supprimé.']);

        default:
            jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
    }
} catch (PDOException $e) {
    error_log('[api/attendance.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
