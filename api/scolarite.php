<?php
// Certificats + absences (élèves et enseignants)
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
protegerApi(['ADMIN','ENSEIGNANT','ELEVE','PARENT','COMPTABLE']);
foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/../migrations/004_certificats_absences.sql')))) as $q) $pdo->exec($q);

$role  = $_SESSION['role'];
$admin = in_array($role, ['ADMIN','SUPER_ADMIN'], true);
$res   = $_GET['res'] ?? 'cert';
$in    = jsonInput();
$m     = $_SERVER['REQUEST_METHOD'];
$run = function (string $sql, array $p = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($p); return $s; };
$deny = fn(string $e = 'Accès interdit', int $c = 403) => jsonOut(['success' => false, 'error' => $e], $c);

// Personnes que l'utilisateur a le droit de voir
$people = function (string $cible) use ($run, $pdo, $role, $admin): array {
    [$w, $p] = in_array($role, ['SUPER_ADMIN','ADMIN'], true) ? schoolScope('x.school_id') : ['', []];
    if ($role === 'COMPTABLE') { $w = ' AND x.school_id = ?'; $p = [currentComptable($pdo)['school_id']]; }
    if ($cible === 'ENSEIGNANT') {
        if ($role === 'ENSEIGNANT') { $w = ' AND x.id = ?'; $p = [currentTeacher($pdo)['id']]; }
        elseif (!$admin) return [];
        return $run("SELECT x.id, x.school_id, CONCAT(u.prenom,' ',u.nom) AS nom FROM teachers x JOIN users u ON u.id=x.user_id WHERE x.deleted_at IS NULL $w ORDER BY nom", $p)->fetchAll();
    }
    if ($role === 'ENSEIGNANT') return [];
    if ($role === 'ELEVE')  { $w = ' AND x.id = ?'; $p = [currentStudent($pdo)['id']]; }
    if ($role === 'PARENT') { $w = ' AND x.parent_id = ?'; $p = [currentParent($pdo)['id']]; }
    return $run("SELECT x.id, x.school_id, x.class_id, CONCAT(x.prenom,' ',x.nom) AS nom FROM students x WHERE x.deleted_at IS NULL $w ORDER BY nom", $p)->fetchAll();
};
$lists = ['ELEVE' => $people('ELEVE'), 'ENSEIGNANT' => $people('ENSEIGNANT')];
$find = function (string $c, $id) use ($lists, $deny) {
    foreach ($lists[$c] ?? [] as $x) if ((int)$x['id'] === (int)$id) return $x;
    $deny();
};
$date = function ($d) use ($deny) {
    $o = DateTime::createFromFormat('!Y-m-d', (string)$d);
    if (!$o || $o->format('Y-m-d') !== $d) $deny('Date invalide.', 422);
    return $d;
};
$table = ['cert' => 'certificates', 'abs_t' => 'teacher_absences', 'abs_s' => 'attendance'][$res] ?? $deny('Ressource inconnue', 404);
if ($res === 'abs_s' && !$admin) $deny();
if ($res === 'abs_t' && !$admin && $role !== 'ENSEIGNANT') $deny();
$cibleDe = fn(array $r) => $res === 'cert' ? [$r['cible'], $r['person_id']] : ($res === 'abs_t' ? ['ENSEIGNANT', $r['teacher_id']] : ['ELEVE', $r['student_id']]);

if ($m === 'GET') {
    $names = [];
    foreach ($lists as $c => $l) foreach ($l as $x) $names[$c][$x['id']] = $x['nom'];
    $schools = $run('SELECT id, name, address FROM schools')->fetchAll(PDO::FETCH_UNIQUE);
    $rows = [];
    foreach ($run("SELECT * FROM $table ORDER BY id DESC")->fetchAll() as $r) {
        [$c, $id] = $cibleDe($r);
        if (!isset($names[$c][$id]) || ($role === 'COMPTABLE' && $r['type'] !== 'PAIEMENT')) continue;
        $r['nom'] = $names[$c][$id];
        $r['ecole'] = $schools[$r['school_id']] ?? null;
        if ($res === 'cert' && $r['type'] === 'PAIEMENT')
            $r['total'] = $run("SELECT COALESCE(SUM(montant),0) FROM payments WHERE student_id=? AND annee_scolaire=? AND statut='VALIDE' AND deleted_at IS NULL", [$id, anneeCourante($pdo)])->fetchColumn();
        $rows[] = $r;
    }
    jsonSuccess(['rows' => $rows, 'people' => $lists, 'annee' => anneeCourante($pdo)]);
}

if ($m === 'POST') {
    $motif = mb_substr(trim((string)($in['motif'] ?? '')), 0, 255);
    if ($res === 'cert') {
        [$c, $id] = explode(':', (string)($in['person'] ?? ':')) + [1 => 0];
        $x = $find($c, $id);
        $type = (string)($in['type'] ?? '');
        $ok = $c === 'ELEVE' ? ['SCOLARITE','PRESENCE','PAIEMENT'] : ['TRAVAIL'];
        if ($role === 'COMPTABLE') $ok = ['PAIEMENT'];
        if (!in_array($type, $ok, true)) $deny('Ce type ne correspond pas à cette personne.', 422);
        $now = $admin || $role === 'COMPTABLE';
        $run('INSERT INTO certificates (school_id,cible,person_id,type,motif,statut,issued_at) VALUES (?,?,?,?,?,?,?)',
             [$x['school_id'], $c, $x['id'], $type, $motif, $now ? 'DELIVRE' : 'DEMANDE', $now ? date('Y-m-d H:i:s') : null]);
    } else {
        $c = $res === 'abs_t' ? 'ENSEIGNANT' : 'ELEVE';
        $x = $find($c, $role === 'ENSEIGNANT' ? ($lists[$c][0]['id'] ?? 0) : ($in['person'] ?? 0));
        $d = $date($in['date_debut'] ?? '');
        if ($res === 'abs_t') {
            $f = $date(($in['date_fin'] ?? '') ?: $d);
            if ($f < $d) $deny('La date de fin précède le début.', 422);
            if (!in_array($in['type'] ?? '', ['ABSENCE','RETARD','MALADIE','CONGE'], true)) $deny('Type invalide.', 422);
            $run('INSERT INTO teacher_absences (school_id,teacher_id,date_debut,date_fin,type,motif,statut) VALUES (?,?,?,?,?,?,?)',
                 [$x['school_id'], $x['id'], $d, $f, $in['type'], $motif, $admin ? 'APPROUVEE' : 'EN_ATTENTE']);
        } else {
            if (!in_array($in['type'] ?? '', ['ABSENT','RETARD'], true)) $deny('Type invalide.', 422);
            $run('INSERT INTO attendance (school_id,student_id,class_id,date_abs,type,motif) VALUES (?,?,?,?,?,?)
                  ON DUPLICATE KEY UPDATE type=VALUES(type), motif=VALUES(motif)',
                 [$x['school_id'], $x['id'], $x['class_id'], $d, $in['type'], $motif]);
        }
    }
    jsonSuccess([], 201);
}

// Décision ou suppression : administration uniquement
if (!$admin) $deny();
$r = $run("SELECT * FROM $table WHERE id=?", [(int)($in['id'] ?? $_GET['id'] ?? 0)])->fetch() ?: $deny('Introuvable', 404);
$find(...$cibleDe($r));
if ($m === 'DELETE') $run("DELETE FROM $table WHERE id=?", [$r['id']]);
elseif ($m === 'PUT') {
    $ok = !empty($in['ok']);
    if ($res === 'abs_s') $run('UPDATE attendance SET justifie=? WHERE id=?', [(int)$ok, $r['id']]);
    elseif ($res === 'abs_t') $run('UPDATE teacher_absences SET statut=? WHERE id=?', [$ok ? 'APPROUVEE' : 'REFUSEE', $r['id']]);
    else $run('UPDATE certificates SET statut=?, issued_at=? WHERE id=?', [$ok ? 'DELIVRE' : 'REFUSE', $ok ? date('Y-m-d H:i:s') : null, $r['id']]);
} else $deny('Méthode non autorisée', 405);
jsonSuccess([]);
