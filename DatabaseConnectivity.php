<?php
$host = $_POST['host'] ?? '127.0.0.1';
$user = $_POST['user'] ?? 'root';
$pass = $_POST['pass'] ?? '';
$db   = $_POST['db']   ?? 'samarth';
$person = trim($_POST['person'] ?? '');
$messages = [];
$error = '';
$rows = [];

try {
    $base = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $base->exec("CREATE DATABASE IF NOT EXISTS `$db`");
    $messages[] = "Database `$db` is ready.";

    // Try to create user for the exact host the client chose (localhost vs 127.0.0.1 matters)
    try {
        $userHost = $host; // e.g. 'localhost' or '127.0.0.1'
        // Ensure native password plugin for compatibility
        $base->exec("CREATE USER IF NOT EXISTS 'samarth'@'" . str_replace("'","''", $userHost) . "' IDENTIFIED WITH mysql_native_password BY 'Sam@123'");
        $base->exec("GRANT ALL PRIVILEGES ON `$db`.* TO 'samarth'@'" . str_replace("'","''", $userHost) . "'");
        // Also grant for 'localhost' to cover common case
        if ($userHost !== 'localhost') {
            $base->exec("CREATE USER IF NOT EXISTS 'samarth'@'localhost' IDENTIFIED WITH mysql_native_password BY 'Sam@123'");
            $base->exec("GRANT ALL PRIVILEGES ON `$db`.* TO 'samarth'@'localhost'");
        }
        $base->exec("FLUSH PRIVILEGES");
        $messages[] = "User 'samarth' created/granted for host '".$userHost."' (and localhost).";
    } catch (PDOException $e) {
        $messages[] = "User creation/grant failed: " . $e->getMessage();
    }

    // Now try connecting as 'samarth' on the same host the user selected
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", 'samarth', 'Sam@123', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $messages[] = "Connected to `$db` as 'samarth'.";

        $pdo->exec("CREATE TABLE IF NOT EXISTS people(
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
        $messages[] = "Table `people` ready.";

        if ($person !== '') {
            $stmt = $pdo->prepare('INSERT INTO people(name) VALUES(?)');
            $stmt->execute([$person]);
            $messages[] = "Inserted `{$person}`.";
        }

        $rows = $pdo->query('SELECT id, name, created_at FROM people ORDER BY id DESC LIMIT 20')->fetchAll();
    } catch (PDOException $e) {
        $error = "User 'samarth' connection failed: " . $e->getMessage();
    }
} catch (PDOException $e) {
    $error = $e->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>MySQL Connection + Insert Demo</title>
<style>
body{font-family:sans-serif;background:#0f172a;color:#e2e8f0;padding:36px}
.card{max-width:720px;margin:auto;background:#1e293b;padding:24px;border-radius:12px;box-shadow:0 25px 50px -12px rgba(15,23,42,.45)}
label{display:block;margin:12px 0 6px;font-weight:600}
input{width:100%;padding:10px;border-radius:6px;border:1px solid #334155;background:#0f172a;color:#e2e8f0}
button{margin-top:16px;padding:10px 18px;border:0;border-radius:6px;background:#2563eb;color:#fff;font-weight:600;cursor:pointer}
button:hover{background:#1d4ed8}
.status{margin-top:18px;padding:14px;border-radius:8px;background:#0f172a;border:1px solid #334155}
.status.error{color:#fca5a5;border-color:#b91c1c}
table{margin-top:20px;width:100%;border-collapse:collapse;background:#0f172a;border:1px solid #334155}
th,td{padding:10px;border-bottom:1px solid #334155;text-align:left}
</style>
</head>
<body>
<div class="card">
    <h2>MySQL Connectivity & Quick Insert</h2>
    <form method="post">
        <label>Host<input name="host" value="<?=htmlspecialchars($host,ENT_QUOTES)?>"></label>
        <label>User<input name="user" value="<?=htmlspecialchars($user,ENT_QUOTES)?>"></label>
        <label>Password<input name="pass" type="password" value="<?=htmlspecialchars($pass,ENT_QUOTES)?>"></label>
        <label>Database<input name="db" value="<?=htmlspecialchars($db,ENT_QUOTES)?>"></label>
        <label>Insert new person (optional)<input name="person" placeholder="e.g. Samarth" value="<?=htmlspecialchars($person,ENT_QUOTES)?>"></label>
        <button type="submit">Connect & Run</button>
    </form>

    <?php if ($error): ?>
        <div class="status error">Connection failed: <?=htmlspecialchars($error,ENT_QUOTES)?></div>
    <?php else: ?>
        <?php if ($messages): ?>
            <div class="status"><?php foreach ($messages as $line) echo htmlspecialchars($line,ENT_QUOTES)."\n"; ?></div>
        <?php endif; ?>
        <?php if ($rows): ?>
            <table>
                <thead><tr><th>#</th><th>Name</th><th>Created</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr><td><?=htmlspecialchars($r['id'])?></td><td><?=htmlspecialchars($r['name'])?></td><td><?=htmlspecialchars($r['created_at'])?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>