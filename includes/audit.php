<?php
// includes/audit.php
// Journal d'audit : chaque action (création / modification / suppression /
// validation ...) réussie est enregistrée dans la table `audit_logs`.
//
//  - auditAutoStart() est appelé automatiquement par protegerApi() :
//    toute requête POST/PUT/DELETE réussie ({"success":true}) est journalisée.
//  - auditLog() permet d'enregistrer manuellement un évènement
//    (connexion, inscription, génération de bulletins ...).

const AUDIT_ENTITY_LABELS = [
    'users'            => 'utilisateur',
    'list_students'    => 'dossier élève',
    'list_teachers'    => 'dossier enseignant',
    'list_parents'     => 'dossier parent',
    'classes'          => 'classe',
    'subjects'         => 'matière',
    'rooms'            => 'salle',
    'timetable'        => 'créneau emploi du temps',
    'evaluations'      => 'évaluation',
    'grades'           => 'note',
    'payments'         => 'paiement',
    'report_cards'     => 'bulletin',
    'announcements'    => 'annonce',
    'reclamations'     => 'réclamation',
    'pending_accounts' => 'compte en attente',
    'pre_registrations'=> 'pré-inscription',
    'assignments'      => 'affectation enseignant',
    'schools'          => 'école',
    'admins'           => 'administrateur',
    'homework'         => 'devoir',
    'attendance'       => 'absence/retard',
    'expenses'         => 'charge',
    'suppliers'        => 'fournisseur',
    'fees'             => 'tarif',
    'messages'         => 'message',
    'portal_teacher'   => 'espace enseignant',
    'portal_parent'    => 'espace parent',
];

const AUDIT_ACTION_LABELS = [
    'CREATE'  => 'Création',
    'UPDATE'  => 'Modification',
    'DELETE'  => 'Suppression',
    'APPROVE' => 'Validation',
    'REJECT'  => 'Rejet',
    'LOGIN'   => 'Connexion',
    'REGISTER'=> 'Inscription',
    'GENERATE'=> 'Génération',
    'CANCEL'  => 'Annulation',
];

/** Retire les champs sensibles avant de stocker le corps de la requête. */
function auditSanitize($data) {
    if (!is_array($data)) return $data;
    foreach (['password', 'mot_de_passe', 'new_password', 'old_password', 'current_password', 'confirm_password'] as $k) {
        if (array_key_exists($k, $data)) $data[$k] = '***';
    }
    return $data;
}

/**
 * Enregistre une ligne dans audit_logs. Ne lève jamais d'exception :
 * un échec de journalisation ne doit pas casser l'action métier.
 */
function auditLog(PDO $pdo, string $action, string $entity, $entityId = null, ?string $description = null, $details = null, ?int $schoolId = null): void {
    try {
        $uid  = $_SESSION['user_id'] ?? null;
        $nom  = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''));
        $role = $_SESSION['role'] ?? null;
        if ($schoolId === null) $schoolId = currentSchoolId();

        $json = null;
        if ($details !== null) {
            $json = is_string($details) ? $details : json_encode(auditSanitize($details), JSON_UNESCAPED_UNICODE);
            if ($json !== null && strlen($json) > 4000) $json = substr($json, 0, 4000) . '…';
        }

        $stmt = $pdo->prepare("INSERT INTO audit_logs
            (school_id, user_id, user_nom, user_role, action, entity, entity_id, description, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $schoolId,
            $uid !== null ? (int)$uid : null,
            $nom !== '' ? $nom : null,
            $role,
            $action,
            $entity,
            $entityId !== null && $entityId !== '' ? (int)$entityId : null,
            $description !== null ? mb_substr($description, 0, 500) : null,
            $json,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        error_log('[audit] ' . $e->getMessage());
    }
}

/**
 * Démarre la journalisation automatique de la requête courante.
 * Au moment de l'arrêt du script, si la réponse JSON contient success=true,
 * l'action est écrite dans audit_logs.
 */
function auditAutoStart(): void {
    static $started = false;
    if ($started) return;

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) return;
    $entity0 = basename($_SERVER['SCRIPT_NAME'] ?? 'api', '.php');
    // Les messages privés ne sont pas journalisés (confidentialité)
    if (in_array($entity0, ['messages'], true)) return;
    $started = true;

    $raw    = file_get_contents('php://input');
    $entity = basename($_SERVER['SCRIPT_NAME'] ?? 'api', '.php');
    $query  = $_GET;

    ob_start();

    register_shutdown_function(function () use ($method, $raw, $entity, $query) {
        global $pdo;
        if (!($pdo instanceof PDO)) return;
        if (ob_get_level() < 1) return;

        try {
            $out  = ob_get_contents();
            $resp = json_decode((string)$out, true);
            if (!is_array($resp) || empty($resp['success'])) return;

            $body = json_decode((string)$raw, true);
            if (!is_array($body)) $body = [];

            // --- Action ---
            $action = ['POST' => 'CREATE', 'PUT' => 'UPDATE', 'PATCH' => 'UPDATE', 'DELETE' => 'DELETE'][$method];
            $bodyAction = strtolower((string)($body['action'] ?? $query['action'] ?? ''));
            if ($bodyAction === 'approve')  $action = 'APPROVE';
            elseif ($bodyAction === 'reject') $action = 'REJECT';
            elseif ($bodyAction === 'generate' || $bodyAction === 'generate_class') $action = 'GENERATE';
            elseif ($bodyAction === 'cancel') $action = 'CANCEL';
            elseif ($method === 'PUT' && $entity === 'payments') $action = 'CANCEL';
            if (isset($resp['audit_action'])) $action = (string)$resp['audit_action'];

            // --- Entité ---
            $entityId = $resp['id'] ?? $body['id'] ?? $body['profile_id'] ?? $query['id'] ?? null;
            $label = AUDIT_ENTITY_LABELS[$entity] ?? $entity;

            // --- Libellé lisible ---
            $nameHint = '';
            foreach (['titre', 'title', 'sujet', 'name', 'libelle'] as $k) {
                if (!empty($body[$k]) && is_string($body[$k])) { $nameHint = $body[$k]; break; }
            }
            if ($nameHint === '' && (!empty($body['nom']) || !empty($body['prenom']))) {
                $nameHint = trim(($body['prenom'] ?? '') . ' ' . ($body['nom'] ?? ''));
            }
            $desc = (AUDIT_ACTION_LABELS[$action] ?? $action) . ' — ' . $label
                  . ($entityId ? ' #' . (int)$entityId : '')
                  . ($nameHint !== '' ? ' (' . $nameHint . ')' : '');
            if (strpos($entity, 'portal_') === 0 && !empty($query['action'])) {
                $desc = (AUDIT_ACTION_LABELS[$action] ?? $action) . ' — ' . str_replace('_', ' ', (string)$query['action'])
                      . ($entityId ? ' #' . (int)$entityId : '') . ($nameHint !== '' ? ' (' . $nameHint . ')' : '');
            }
            if (!empty($resp['audit_description'])) $desc = (string)$resp['audit_description'];

            $schoolId = null;
            if (!empty($body['school_id'])) $schoolId = (int)$body['school_id'];
            elseif (!empty($resp['school_id'])) $schoolId = (int)$resp['school_id'];

            $details = $body;
            if (!empty($query)) $details['_query'] = $query;

            auditLog($pdo, $action, $entity, $entityId, $desc, $details, $schoolId);
        } catch (Throwable $e) {
            error_log('[audit shutdown] ' . $e->getMessage());
        }
        // Le tampon de sortie est vidé normalement par PHP après cette fonction.
    });
}
