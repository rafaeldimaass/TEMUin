
 <?php
$host = "localhost";
$port = "5432";
$db   = "ISI DB SENDIRI";
$user = "postgres";
$pass = "ISI PASSWORD SENDIRI"; 
date_default_timezone_set('Asia/Jakarta');


try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$db", $user, $pass);
    // Set error mode PDO ke exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
} catch (PDOException $e) {
    die("Koneksi database PostgreSQL gagal: " . $e->getMessage());
}
?>