<?php
date_default_timezone_set('Africa/Tunis');
// config/database.php
// Sur Render : definir les variables d'environnement DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS (et DB_SSL=1 si le fournisseur l'exige).
// En local (XAMPP) : les valeurs par defaut ci-dessous sont utilisees.
$host   = getenv('DB_HOST') ?: '127.0.0.1';
$port   = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'gestion_ecole';
$user   = getenv('DB_USER') ?: 'root';
$pass   = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

$options = [
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+01:00'",
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

if (getenv('DB_SSL') === '1') {
    $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $pass, $options);
} catch (Throwable $e) {
    error_log('DB connection error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Connexion à la base de données impossible. Vérifiez les variables DB_* du serveur.']);
    exit;
}
