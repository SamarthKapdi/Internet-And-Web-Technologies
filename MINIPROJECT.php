<?php session_start();
$db_host='127.0.0.1';$db_user='samarth';$db_pass='Sam@123';$db_name='samarth';
try{$pdo=new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",$db_user,$db_pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}catch(PDOException $e){die("DB Error: ".$e->getMessage());}
$action=$_GET['action']??'home';$msg='';$err='';
if(isset($_SESSION['user_id'])){$action=$_GET['action']??'dashboard';}else{$action=$_GET['action']??'login';}
if($_SERVER['REQUEST_METHOD']==='POST'){$act=$_POST['act']??'';
if($act==='signup'){$u=trim($_POST['user']??'');$p=trim($_POST['pass']??'');$e=trim($_POST['email']??'');
if(!$u||!$p||!$e){$err='All fields required';}elseif(strlen($p)<6){$err='Password min 6 chars';}else{try{$stmt=$pdo->prepare('SELECT id FROM users WHERE username=?');$stmt->execute([$u]);if($stmt->fetch()){$err='User exists';}else{$hash=password_hash($p,PASSWORD_BCRYPT);$stmt=$pdo->prepare('INSERT INTO users(username,password,email) VALUES(?,?,?)');$stmt->execute([$u,$hash,$e]);$_SESSION['user_id']=$pdo->lastInsertId();$_SESSION['username']=$u;header('Location: ?action=dashboard');exit;}}catch(PDOException $e){$err='Error: '.$e->getMessage();}}
}elseif($act==='login'){$u=trim($_POST['user']??'');$p=trim($_POST['pass']??'');
if(!$u||!$p){$err='All fields required';}else{try{$stmt=$pdo->prepare('SELECT id,password,username FROM users WHERE username=?');$stmt->execute([$u]);if($row=$stmt->fetch()){if(password_verify($p,$row['password'])){$_SESSION['user_id']=$row['id'];$_SESSION['username']=$row['username'];header('Location: ?action=dashboard');exit;}else{$err='Invalid password';}}else{$err='User not found';}}catch(PDOException $e){$err='Error: '.$e->getMessage();}}
}elseif($act==='logout'){unset($_SESSION['user_id']);unset($_SESSION['username']);header('Location: ?action=login');exit;}
elseif($act==='insert_person'){$person=trim($_POST['person']??'');if($person){$stmt=$pdo->prepare('INSERT INTO people(name) VALUES(?)');$stmt->execute([$person]);$msg='Inserted '.$person;}}
}
$pdo->exec('CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(100) UNIQUE NOT NULL,password VARCHAR(255) NOT NULL,email VARCHAR(100) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
$pdo->exec('CREATE TABLE IF NOT EXISTS people(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
if(isset($_SESSION['user_id'])&&$action!=='login'&&$action!=='signup'){$rows=$pdo->query('SELECT * FROM people ORDER BY id DESC LIMIT 10')->fetchAll();}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>All-in-One Suite</title>
<style>*{margin:0;padding:0;box-sizing:border-box}body{font-family:Arial,sans-serif;background:#0f172a;color:#e2e8f0}nav{background:#1e293b;padding:16px;text-align:center}nav a{color:#60a5fa;margin:0 12px;text-decoration:none;font-weight:600}nav a:hover{color:#93c5fd}.container{max-width:1000px;margin:20px auto;padding:20px;background:#1e293b;border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,.3)}h2{color:#93c5fd;margin-bottom:16px}form{margin:16px 0}label{display:block;margin:8px 0 4px;font-weight:600}input,select,textarea{width:100%;padding:10px;margin:8px 0;border:1px solid #334155;border-radius:6px;background:#0f172a;color:#e2e8f0;font-size:14px}button{padding:10px 20px;margin-top:12px;background:#2563eb;color:#fff;border:0;border-radius:6px;cursor:pointer;font-weight:600}button:hover{background:#1d4ed8}.error{color:#fca5a5;padding:10px;background:#7f1d1d;border-radius:6px;margin:10px 0}.success{color:#86efac;padding:10px;background:#15803d;border-radius:6px;margin:10px 0}.tab{display:none}.tab.active{display:block}table{width:100%;border-collapse:collapse;margin-top:16px}th,td{padding:10px;border-bottom:1px solid #334155;text-align:left}th{background:#334155;font-weight:600}
</style></head><body>
<nav><a href="?action=login">Login</a><a href="?action=signup">Signup</a><?php if(isset($_SESSION['user_id'])){echo '<a href="?action=dashboard">Dashboard</a><a href="?action=logout">Logout</a>';}?></nav>
<div class="container">
<?php if($action==='login'&&!isset($_SESSION['user_id'])){?>
<h2>Login</h2><?php if($err)echo '<div class="error">'.$err.'</div>';?>
<form method="post"><input type="hidden" name="act" value="login"><input type="text" name="user" placeholder="Username" required><input type="password" name="pass" placeholder="Password" required><button type="submit">Login</button></form>
<p>Don't have account? <a href="?action=signup">Sign up</a></p>
<?php }elseif($action==='signup'&&!isset($_SESSION['user_id'])){?>
<h2>Sign Up</h2><?php if($err)echo '<div class="error">'.$err.'</div>';?>
<form method="post"><input type="hidden" name="act" value="signup"><input type="text" name="user" placeholder="Username" required><input type="email" name="email" placeholder="Email" required><input type="password" name="pass" placeholder="Password (min 6)" required><button type="submit">Sign Up</button></form>
<p>Already have account? <a href="?action=login">Login</a></p>
<?php }elseif(isset($_SESSION['user_id'])){?>
<h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']);?>!</h2>
<?php if($msg)echo '<div class="success">'.$msg.'</div>';?>
<div style="margin:20px 0;display:flex;gap:10px;flex-wrap:wrap">
<button onclick="showTab('dashboard')">Dashboard</button>
<button onclick="showTab('calc')">Calculator</button>
<button onclick="showTab('form')">Form Validator</button>
<button onclick="showTab('series')">Series Generator</button>
<button onclick="showTab('db')">Database</button>
</div>
<div id="dashboard" class="tab active">
<h3>Quick Stats</h3>
<p>Total people in DB: <?php echo count($rows);?></p>
<h3>Recent Entries</h3>
<?php if($rows){echo '<table><thead><tr><th>ID</th><th>Name</th><th>Created</th></tr></thead><tbody>';foreach($rows as $r){echo '<tr><td>'.$r['id'].'</td><td>'.htmlspecialchars($r['name']).'</td><td>'.$r['created_at'].'</td></tr>';}echo '</tbody></table>';}else{echo '<p>No entries yet.</p>';}?>
</div>
<div id="calc" class="tab">
<h3>Calculator</h3>
<input type="number" id="n1" placeholder="Number 1"><select id="op"><option>+</option><option>-</option><option>*</option><option>/</option></select><input type="number" id="n2" placeholder="Number 2"><button onclick="calculate()">Calculate</button>
<p id="calcResult" style="margin-top:10px;font-weight:bold"></p>
</div>
<div id="form" class="tab">
<h3>Form Validator</h3>
<form id="valForm"><input type="text" id="fname" placeholder="Name (max 15)" maxlength="15"><input type="email" id="femail" placeholder="Email"><input type="password" id="fpass" placeholder="Password (8+ chars, mixed)"><input type="password" id="fpass2" placeholder="Confirm Password"><button type="button" onclick="validateForm()">Validate</button></form>
<p id="formMsg" style="margin-top:10px;font-weight:bold"></p>
</div>
<div id="series" class="tab">
<h3>Series Generator</h3>
<select id="seriesType"><option value="odd">Odd Numbers</option><option value="even">Even Numbers</option><option value="sqrt">Square Roots</option><option value="fibo">Fibonacci</option></select>
<input type="number" id="seriesN" placeholder="Terms (n)" min="1">
<button onclick="generateSeries()">Generate</button>
<p id="seriesResult" style="margin-top:10px;white-space:pre-wrap;background:#0f172a;padding:10px;border-radius:6px"></p>
</div>
<div id="db" class="tab">
<h3>Add Person to Database</h3>
<form method="post"><input type="hidden" name="act" value="insert_person"><input type="text" name="person" placeholder="Enter name" required><button type="submit">Insert</button></form>
</div>
<?php }else{echo '<p>Please <a href="?action=login">login</a> first.</p>';}?>
</div>
<script>
function showTab(t){document.querySelectorAll('.tab').forEach(e=>e.classList.remove('active'));document.getElementById(t).classList.add('active');}
function calculate(){const n1=parseFloat(document.getElementById('n1').value);const op=document.getElementById('op').value;const n2=parseFloat(document.getElementById('n2').value);if(!n1||!n2){document.getElementById('calcResult').textContent='Enter both numbers';return;}let res;if(op==='+')res=n1+n2;else if(op==='-')res=n1-n2;else if(op==='*')res=n1*n2;else if(op==='/'){if(n2===0){document.getElementById('calcResult').textContent='Cannot divide by 0';return;}res=n1/n2;}document.getElementById('calcResult').textContent='Result: '+res.toFixed(2);}
function validateForm(){const n=document.getElementById('fname').value.trim();const e=document.getElementById('femail').value.trim();const p=document.getElementById('fpass').value;const p2=document.getElementById('fpass2').value;let ok=true;let msg='';if(!n){msg+='Name required. ';ok=false;}if(!/^\S+@\S+\.\S+$/.test(e)){msg+='Invalid email. ';ok=false;}if(p.length<8){msg+='Password min 8 chars. ';ok=false;}if(p!==p2){msg+='Passwords not match. ';ok=false;}document.getElementById('formMsg').textContent=ok?'Valid!':msg;document.getElementById('formMsg').style.color=ok?'#86efac':'#fca5a5';}
function generateSeries(){const t=document.getElementById('seriesType').value;const n=parseInt(document.getElementById('seriesN').value);if(!n||n<1){document.getElementById('seriesResult').textContent='Enter n >= 1';return;}let r=[];if(t==='odd'){for(let i=0;i<n;i++)r.push(2*i+1);}else if(t==='even'){for(let i=1;i<=n;i++)r.push(2*i);}else if(t==='sqrt'){for(let i=1;i<=n;i++)r.push(Math.sqrt(i).toFixed(4));}else if(t==='fibo'){r=[0];if(n>1)r.push(1);for(let i=2;i<n;i++)r.push(r[i-1]+r[i-2]);}const sum=r.reduce((a,b)=>parseFloat(b)+a,0);document.getElementById('seriesResult').textContent='Series: '+r.join(', ')+'\nSum: '+sum.toFixed(4);}
</script>
</body></html>