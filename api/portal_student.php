<?php
// api/portal_student.php — Espace élève (lecture seule)
// GET ?action=profile | overview | grades | bulletins | bulletin&id | homework | timetable | attendance
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/student_data.php';

protegerApi('ELEVE');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);

try {
    $stu = currentStudent($pdo);
    $sid = (int)$stu['id'];
    $cid = $stu['class_id'] ? (int)$stu['class_id'] : null;

    switch ($_GET['action'] ?? 'overview') {
        case 'profile':
            echo json_encode(['success' => true, 'student' => [
                'id' => $sid, 'nom' => $stu['nom'], 'prenom' => $stu['prenom'], 'matricule' => $stu['matricule'],
                'classe_nom' => $stu['classe_nom'], 'date_naissance' => $stu['date_naissance'], 'sexe' => $stu['sexe']]]);
            break;
        case 'overview':
            echo json_encode(['success' => true, 'student' => ['nom' => $stu['nom'], 'prenom' => $stu['prenom'], 'classe_nom' => $stu['classe_nom']],
                              'overview' => sd_overview($pdo, $stu)]);
            break;
        case 'grades':    echo json_encode(['success' => true] + sd_grades($pdo, $sid)); break;
        case 'bulletins': echo json_encode(['success' => true, 'bulletins' => sd_bulletins($pdo, $sid)]); break;
        case 'bulletin':  echo json_encode(['success' => true, 'bulletin' => sd_bulletin_detail($pdo, $sid, (int)($_GET['id'] ?? 0))]); break;
        case 'homework':  echo json_encode(['success' => true, 'homework' => sd_homework($pdo, $cid)]); break;
        case 'timetable': echo json_encode(['success' => true, 'timetable' => sd_timetable($pdo, $cid)]); break;
        case 'attendance':echo json_encode(['success' => true, 'attendance' => sd_attendance($pdo, $sid)]); break;
        default: jsonOut(['success' => false, 'error' => 'Action inconnue.'], 400);
    }
} catch (PDOException $e) {
    error_log('[api/portal_student.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
