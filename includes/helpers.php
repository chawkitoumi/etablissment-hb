<?php
// includes/helpers.php — fonctions partagées par les APIs des espaces
// enseignant / élève / parent / comptable.

require_once __DIR__ . '/auth.php';

/** Année scolaire courante (academic_years.is_current = 1). */
function anneeCourante(PDO $pdo): string {
    $a = $pdo->query("SELECT annee_scolaire FROM academic_years WHERE is_current = 1 LIMIT 1")->fetchColumn();
    return $a ?: '2026-2027';
}

/** Ligne `teachers` de l'utilisateur connecté (403 si absente). */
function currentTeacher(PDO $pdo): array {
    $st = $pdo->prepare("SELECT t.*, u.nom, u.prenom FROM teachers t JOIN users u ON u.id = t.user_id
                         WHERE t.user_id = ? AND t.deleted_at IS NULL");
    $st->execute([(int)$_SESSION['user_id']]);
    $row = $st->fetch();
    if (!$row) jsonOut(['success' => false, 'error' => 'Profil enseignant introuvable.'], 403);
    return $row;
}

/** Ligne `students` de l'utilisateur connecté (403 si absente). */
function currentStudent(PDO $pdo): array {
    $st = $pdo->prepare("SELECT s.*, c.nom AS classe_nom FROM students s
                         LEFT JOIN school_classes c ON c.id = s.class_id
                         WHERE s.user_id = ? AND s.deleted_at IS NULL");
    $st->execute([(int)$_SESSION['user_id']]);
    $row = $st->fetch();
    if (!$row) jsonOut(['success' => false, 'error' => 'Profil élève introuvable.'], 403);
    return $row;
}

/** Ligne `parents` de l'utilisateur connecté (403 si absente). */
function currentParent(PDO $pdo): array {
    $st = $pdo->prepare("SELECT * FROM parents WHERE user_id = ? AND deleted_at IS NULL");
    $st->execute([(int)$_SESSION['user_id']]);
    $row = $st->fetch();
    if (!$row) jsonOut(['success' => false, 'error' => 'Profil parent introuvable.'], 403);
    return $row;
}

/** Ligne `comptables` de l'utilisateur connecté (403 si absente). */
function currentComptable(PDO $pdo): array {
    $st = $pdo->prepare("SELECT * FROM comptables WHERE user_id = ?");
    $st->execute([(int)$_SESSION['user_id']]);
    $row = $st->fetch();
    if (!$row) jsonOut(['success' => false, 'error' => 'Profil comptable introuvable.'], 403);
    return $row;
}

/** Enfants d'un parent : tableau de lignes students. */
function parentChildren(PDO $pdo, int $parentId): array {
    $st = $pdo->prepare("SELECT s.id, s.school_id, s.nom, s.prenom, s.matricule, s.class_id, s.date_naissance, s.sexe,
                                c.nom AS classe_nom
                         FROM students s
                         LEFT JOIN school_classes c ON c.id = s.class_id
                         WHERE s.parent_id = ? AND s.deleted_at IS NULL
                         ORDER BY s.prenom");
    $st->execute([$parentId]);
    return $st->fetchAll();
}

/** Classes enseignées par un enseignant (affectations + emploi du temps). */
function teacherClassIds(PDO $pdo, int $teacherId): array {
    $st = $pdo->prepare("SELECT class_id FROM teacher_assignments WHERE teacher_id = ?
                         UNION SELECT class_id FROM timetable WHERE teacher_id = ?");
    $st->execute([$teacherId, $teacherId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Matières d'un enseignant pour une classe (affectations). */
function teacherSubjectIds(PDO $pdo, int $teacherId, ?int $classId = null): array {
    $sql = "SELECT subject_id FROM teacher_assignments WHERE teacher_id = ?";
    $p = [$teacherId];
    if ($classId !== null) { $sql .= " AND class_id = ?"; $p[] = $classId; }
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Mention selon la moyenne /20. */
function mentionPourMoyenne($moy): ?string {
    if ($moy === null) return null;
    $m = (float)$moy;
    if ($m >= 16) return 'Excellent';
    if ($m >= 14) return 'Très bien';
    if ($m >= 12) return 'Bien';
    if ($m >= 10) return 'Passable';
    return 'Insuffisant';
}

/** Appréciation automatique par défaut. */
function appreciationAuto($moy): ?string {
    if ($moy === null) return null;
    $m = (float)$moy;
    if ($m >= 16) return 'Résultats excellents, félicitations.';
    if ($m >= 14) return 'Très bon trimestre, continuez ainsi.';
    if ($m >= 12) return 'Bon travail, des efforts à maintenir.';
    if ($m >= 10) return 'Résultats satisfaisants mais peuvent progresser.';
    return 'Résultats insuffisants, un effort soutenu est nécessaire.';
}

/**
 * Détail des moyennes d'un élève pour un trimestre.
 * Retourne ['matieres' => [...], 'moyenne' => float|null].
 * Moyenne matière = moyenne pondérée (coef. évaluation) ramenée sur 20.
 * Moyenne générale = moyenne pondérée des matières par leur coefficient.
 */
function detailMoyennesEleve(PDO $pdo, int $studentId, string $trimestre): array {
    $st = $pdo->prepare("
        SELECT s.id AS subject_id, s.nom AS matiere, s.coefficient AS coef_matiere,
               g.note, e.bareme, e.coefficient AS coef_eval, e.titre, e.type
        FROM grades g
        JOIN evaluations e ON e.id = g.evaluation_id
        JOIN subjects s    ON s.id = e.subject_id
        WHERE g.student_id = ? AND e.trimestre = ? AND g.note IS NOT NULL
        ORDER BY s.nom, e.date_eval");
    $st->execute([$studentId, $trimestre]);

    $par = [];
    foreach ($st->fetchAll() as $r) {
        $sid = (int)$r['subject_id'];
        if (!isset($par[$sid])) {
            $par[$sid] = ['subject_id' => $sid, 'matiere' => $r['matiere'], 'coefficient' => (float)$r['coef_matiere'],
                          'pts' => 0.0, 'poids' => 0.0, 'notes' => []];
        }
        $bareme = (float)($r['bareme'] ?: 20);
        $coefE  = (float)($r['coef_eval'] ?: 1);
        $note20 = (float)$r['note'] / $bareme * 20;
        $par[$sid]['pts']   += $note20 * $coefE;
        $par[$sid]['poids'] += $coefE;
        $par[$sid]['notes'][] = ['titre' => $r['titre'], 'type' => $r['type'], 'note' => (float)$r['note'], 'bareme' => $bareme];
    }

    $totPts = 0.0; $totCoef = 0.0; $out = [];
    foreach ($par as $m) {
        $moy = $m['poids'] > 0 ? round($m['pts'] / $m['poids'], 2) : null;
        $out[] = ['subject_id' => $m['subject_id'], 'matiere' => $m['matiere'], 'coefficient' => $m['coefficient'],
                  'moyenne' => $moy, 'notes' => $m['notes']];
        if ($moy !== null) { $totPts += $moy * $m['coefficient']; $totCoef += $m['coefficient']; }
    }
    return ['matieres' => $out, 'moyenne' => $totCoef > 0 ? round($totPts / $totCoef, 2) : null];
}

/** Montant attendu pour un élève = scolarité + frais d'inscription (tarif du niveau, sinon tarif par défaut de l'école). */
function fraisAttendusEleve(PDO $pdo, int $schoolId, ?int $classId, string $annee): float {
    $niveau = null;
    if ($classId) {
        $st = $pdo->prepare("SELECT niveau_id FROM school_classes WHERE id = ?");
        $st->execute([$classId]);
        $niveau = $st->fetchColumn() ?: null;
    }
    if ($niveau) {
        $st = $pdo->prepare("SELECT montant + frais_inscription FROM fee_structure WHERE school_id = ? AND niveau_id = ? AND annee_scolaire = ?");
        $st->execute([$schoolId, $niveau, $annee]);
        $m = $st->fetchColumn();
        if ($m !== false && $m !== null) return (float)$m;
    }
    $st = $pdo->prepare("SELECT montant + frais_inscription FROM fee_structure WHERE school_id = ? AND niveau_id IS NULL AND annee_scolaire = ?");
    $st->execute([$schoolId, $annee]);
    $m = $st->fetchColumn();
    return $m !== false && $m !== null ? (float)$m : 0.0;
}

/** Mot de passe temporaire lisible (12 caractères, sans ambiguïtés 0/O/1/l). */
function genererMotDePasseTemporaire(int $len = 12): string {
    $chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) $out .= $chars[random_int(0, strlen($chars) - 1)];
    return $out;
}

/** Matricule unique pour une table donnée (students / teachers / comptables). */
function matriculeUnique(PDO $pdo, string $table, string $prefix): string {
    if (!in_array($table, ['students', 'teachers', 'comptables'], true)) throw new InvalidArgumentException('table');
    for ($i = 0; $i < 20; $i++) {
        $m = $prefix . '-' . strtoupper(bin2hex(random_bytes(3)));
        $st = $pdo->prepare("SELECT 1 FROM $table WHERE matricule = ?");
        $st->execute([$m]);
        if (!$st->fetchColumn()) return $m;
    }
    throw new RuntimeException('Impossible de générer un matricule.');
}

/** Échéancier d'un élève : nb_echeances parts égales du total attendu, couvertes dans l'ordre par les paiements validés. */
function echeancierEleve(PDO $pdo, int $schoolId, ?int $classId, string $annee, float $attendu, float $paye): array {
    $nb = 1;
    if ($classId) {
        $q = $pdo->prepare("SELECT f.nb_echeances FROM fee_structure f JOIN school_classes c ON c.niveau_id = f.niveau_id
                            WHERE c.id = ? AND f.school_id = ? AND f.annee_scolaire = ?");
        $q->execute([$classId, $schoolId, $annee]);
        $nb = (int)($q->fetchColumn() ?: 0);
        if ($nb < 1) {
            $q = $pdo->prepare("SELECT nb_echeances FROM fee_structure WHERE school_id = ? AND niveau_id IS NULL AND annee_scolaire = ?");
            $q->execute([$schoolId, $annee]);
            $nb = max(1, (int)($q->fetchColumn() ?: 1));
        }
    }
    $part = round($attendu / $nb, 3); $reste = $paye; $out = [];
    for ($i = 1; $i <= $nb; $i++) {
        $due = $i === $nb ? round($attendu - $part * ($nb - 1), 3) : $part;
        $couvert = min($due, max(0, $reste)); $reste -= $due;
        $out[] = ['n' => $i, 'montant' => $due, 'regle' => round($couvert, 3), 'statut' => $couvert + 0.0005 >= $due ? 'PAYE' : ($couvert > 0 ? 'PARTIEL' : 'A_PAYER')];
    }
    return $out;
}
