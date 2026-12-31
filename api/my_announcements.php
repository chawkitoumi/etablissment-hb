<?php
// api/my_announcements.php — Annonces visibles par l'utilisateur connecté (selon son rôle)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

protegerApi();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);

try {
    $aud = ['PARENT' => 'PARENTS', 'ENSEIGNANT' => 'ENSEIGNANTS', 'ELEVE' => 'ELEVES'][$_SESSION['role'] ?? ''] ?? null;
    [$w, $p] = schoolScope('school_id');
    $sql = "SELECT id, title, content, type, audience, created_at FROM announcements WHERE deleted_at IS NULL $w";
    if ($aud !== null) { $sql .= " AND audience IN ('TOUS', ?)"; $p[] = $aud; }
    $sql .= " ORDER BY created_at DESC LIMIT 30";
    $st = $pdo->prepare($sql);
    $st->execute($p);
    echo json_encode($st->fetchAll());
} catch (PDOException $e) {
    error_log('[api/my_announcements.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
