<?php
// api/super_admin/stats.php — indicateurs globaux de la plateforme (SUPER_ADMIN)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

protegerApi('SUPER_ADMIN');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonOut(['success' => false, 'error' => 'Méthode non autorisée'], 405);

try {
    $one = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
    $totaux = [
        'ecoles'       => $one("SELECT COUNT(*) FROM schools WHERE deleted_at IS NULL"),
        'ecoles_actives' => $one("SELECT COUNT(*) FROM schools WHERE deleted_at IS NULL AND status = 'ACTIVE'"),
        'eleves'       => $one("SELECT COUNT(*) FROM students WHERE deleted_at IS NULL AND statut = 'ACTIF'"),
        'enseignants'  => $one("SELECT COUNT(*) FROM teachers WHERE deleted_at IS NULL"),
        'parents'      => $one("SELECT COUNT(*) FROM parents WHERE deleted_at IS NULL"),
        'admins'       => $one("SELECT COUNT(*) FROM users WHERE role = 'ADMIN' AND deleted_at IS NULL"),
        'comptes_en_attente' => $one("SELECT COUNT(*) FROM users WHERE statut = 'EN_ATTENTE' AND deleted_at IS NULL"),
        'licences_expirees'  => $one("SELECT COUNT(*) FROM schools WHERE deleted_at IS NULL AND license_expiry IS NOT NULL AND license_expiry < CURDATE()"),
        'licences_bientot'   => $one("SELECT COUNT(*) FROM schools WHERE deleted_at IS NULL AND license_expiry BETWEEN CURDATE() AND (CURDATE() + INTERVAL 30 DAY)"),
    ];
    $revenus = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM payments WHERE statut = 'VALIDE' AND deleted_at IS NULL")->fetchColumn();
    $roles = $pdo->query("SELECT role, COUNT(*) AS nb FROM users WHERE deleted_at IS NULL GROUP BY role ORDER BY nb DESC")->fetchAll();
    $ecolesParMois = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS mois, COUNT(*) AS nb FROM schools WHERE deleted_at IS NULL GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY mois")->fetchAll();
    $connexions = $pdo->query("SELECT DATE(last_login) AS jour, COUNT(*) AS nb FROM users WHERE last_login >= (CURDATE() - INTERVAL 14 DAY) GROUP BY DATE(last_login) ORDER BY jour")->fetchAll();
    jsonOut(['success' => true, 'data' => ['totaux' => $totaux, 'revenus' => $revenus, 'roles' => $roles, 'ecoles_par_mois' => $ecolesParMois, 'connexions_14j' => $connexions]]);
} catch (PDOException $e) {
    error_log('[super_admin/stats] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}
