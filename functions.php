<?php
// Compact Series generator - works in CLI and via browser
function p($t){ if(function_exists('readline')) return trim(readline($t)); echo $t; return trim(fgets(STDIN)); }
function gen($type,$n){ $r=[]; if($n<1) return $r; switch($type){
  case 'odd': for($i=0;$i<$n;$i++) $r[]=2*$i+1; break;
  case 'even': for($i=1;$i<=$n;$i++) $r[]=2*$i; break;
  case 'sqrt': for($i=1;$i<=$n;$i++) $r[]=sqrt($i); break;
  case 'fibo': $r=[]; if($n>=1)$r[] = 0; if($n>=2)$r[] = 1; for($i=2;$i<$n;$i++) $r[] = $r[$i-1] + $r[$i-2]; break;
}
  return $r; }
function ssum($a){ return array_sum($a); }
function fmt($a,$t){ if($t==='sqrt') return implode(', ', array_map(function($v){ return number_format((float)$v,4); }, $a)); return implode(', ',$a); }

if(PHP_SAPI==='cli'){
  echo "Available: odd, even, sqrt, fibo\n";
  $c = strtolower(p('choice: ')); $n = (int)p('terms: ');
  if(!$c || $n<1){ echo "Invalid input\n"; exit(1); }
  $arr = gen($c,$n);
  echo fmt($arr,$c)."\n";
  echo 'Sum: '.($c==='sqrt'?number_format(ssum($arr),4):ssum($arr))."\n";
  exit;
}

$c = $_POST['choice'] ?? '';
$n = isset($_POST['n']) ? intval($_POST['n']) : 0;
$err = '';$arr=[];$sum=0;
if($_SERVER['REQUEST_METHOD']==='POST'){ if(!in_array($c,['odd','even','sqrt','fibo'])) $err='Choose valid series'; if($n<1) $err = ($err?'':'').'n must be >=1'; if(!$err){ $arr=gen($c,$n); $sum=ssum($arr);} }
function h($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Series</title>
<style>body{font-family:Arial;background:#f6f8fb;padding:18px}.card{max-width:720px;margin:20px auto;background:#fff;padding:16px;border-radius:8px}</style>
</head><body><div class="card"><h3>Series Generator</h3>
<?php if($err): ?><div style="color:#b91c1c"><?=h($err)?></div><?php endif; ?>
<form method="post"><label>Series
<select name="choice"><option value="">--</option><?php foreach(['odd','even','sqrt','fibo'] as $op): ?><option value="<?=h($op)?>"<?= $c===$op?' selected':''?>><?=h($op)?></option><?php endforeach; ?></select>
</label>
<label>Terms <input type="number" name="n" min="1" value="<?=h($n)?>"></label>
<p><button>Generate</button></p></form>
<?php if($arr): ?><pre><?=h(fmt($arr,$c))?></pre><div><strong>Sum:</strong> <?= $c==='sqrt'?h(number_format($sum,4)):h($sum) ?></div><?php endif; ?>
</div></body></html>
<?php

function prompt($text) {
        if (function_exists('readline')) {
                $in = readline($text);
        } else {
                echo $text;
                $in = fgets(STDIN);
        }
        return trim($in);
}

function generateOdd(int $n): array {
        $res = [];
        for ($i = 0; $i < $n; $i++) $res[] = 2 * $i + 1;
        return $res;
}

function generateEven(int $n): array {
        $res = [];
        for ($i = 1; $i <= $n; $i++) $res[] = 2 * $i;
        return $res;
}

function generateSqrtSeries(int $n): array {
        $res = [];
        for ($i = 1; $i <= $n; $i++) $res[] = sqrt($i);
        return $res;
}

function generateFibonacci(int $n): array {
        $res = [];
        if ($n <= 0) return $res;
        if ($n >= 1) $res[] = 0;
        if ($n >= 2) $res[] = 1;
        for ($i = 2; $i < $n; $i++) {
                $res[] = $res[$i - 1] + $res[$i - 2];
        }
        return $res;
}

function sumSeries(array $series): float {
        return array_sum($series);
}

function formatSeries(array $series, string $type): string {
        if ($type === 'sqrt') {
                return implode(', ', array_map(function($v){ return number_format((float)$v, 4); }, $series));
        }
        return implode(', ', $series);
}

// Main: support both CLI and Web usage
if (php_sapi_name() === 'cli') {
        // CLI behavior
        $choices = ['odd','even','sqrt','fibo'];
        echo "Available series: odd, even, sqrt, fibo\n";
        $choice = strtolower(prompt("Kaunsi series chahiye? (type one of: odd/even/sqrt/fibo): "));
        if (!in_array($choice, $choices)) {
                echo "Invalid choice. Exiting.\n";
                exit(1);
        }

        $termsInput = prompt("Kitne terms chahiye? (positive integer): ");
        if (!ctype_digit($termsInput) || (int)$termsInput <= 0) {
                echo "Invalid number of terms. Exiting.\n";
                exit(1);
        }
        $n = (int)$termsInput;

        switch ($choice) {
                case 'odd':   $series = generateOdd($n); break;
                case 'even':  $series = generateEven($n); break;
                case 'sqrt':  $series = generateSqrtSeries($n); break;
                case 'fibo':  $series = generateFibonacci($n); break;
                default:      $series = []; break;
        }
        $sum = sumSeries($series);
        if ($choice === 'sqrt') {
                echo "Sum: " . number_format($sum, 4) . "\n";
        } else {
                echo "Sum: " . $sum . "\n";
        }

} else {
        // Web behavior: display a simple HTML form and results
        $available = ['odd','even','sqrt','fibo'];
        $choice = $_POST['choice'] ?? '';
        $n = isset($_POST['n']) ? intval($_POST['n']) : 0;
        $errors = [];
        $series = [];
        $sum = 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!in_array($choice, $available, true)) {
                        $errors[] = 'Invalid choice. Choose one of: ' . implode(', ', $available);
                }
                if ($n <= 0) {
                        $errors[] = 'Number of terms must be a positive integer.';
                }

                if (empty($errors)) {
                        switch ($choice) {
                                case 'odd': $series = generateOdd($n); break;
                                case 'even': $series = generateEven($n); break;
                                case 'sqrt': $series = generateSqrtSeries($n); break;
                                case 'fibo': $series = generateFibonacci($n); break;
                        }
                        $sum = sumSeries($series);
                }
        }

        // render HTML
        function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
        ?>
        <!doctype html>
        <html lang="en">
        <head>
          <meta charset="utf-8">
          <meta name="viewport" content="width=device-width,initial-scale=1">
          <title>Series Generator</title>
          <style>
                body{font-family:Arial,Helvetica,sans-serif;background:#f6f8fb;color:#111;padding:20px}
                .card{max-width:760px;margin:20px auto;background:#fff;padding:18px;border-radius:8px;box-shadow:0 8px 30px rgba(10,20,40,0.06)}
                label{display:block;margin-bottom:6px;font-weight:600}
                input,select{padding:8px 10px;border:1px solid #dfe7f2;border-radius:6px;width:100%}
                .row{display:flex;gap:12px}
                .row > *{flex:1}
                pre{background:#0b1220;color:#dbeafe;padding:12px;border-radius:6px;overflow:auto}
                .errors{background:#fff5f6;color:#7a1a1a;padding:10px;border-radius:6px}
          </style>
        </head>
        <body>
          <div class="card">
                <h2>Series Generator</h2>
                <p>Generate series: odd, even, sqrt, fibo</p>
                <?php if (!empty($errors)): ?>
                  <div class="errors"><ul><?php foreach($errors as $e) echo '<li>'.h($e).'</li>'; ?></ul></div>
                <?php endif; ?>
                <form method="post">
                  <div class="row" style="margin-bottom:10px">
                        <div>
                          <label for="choice">Series</label>
                          <select id="choice" name="choice">
                                <option value="">-- choose --</option>
                                <?php foreach ($available as $a): ?><option value="<?= h($a) ?>" <?= $choice===$a ? 'selected' : '' ?>><?= h($a) ?></option><?php endforeach; ?>
                          </select>
                        </div>
                        <div>
                          <label for="n">Terms (n)</label>
                          <input id="n" name="n" type="number" min="1" value="<?= h($n) ?>">
                        </div>
                  </div>
                  <p><button type="submit">Generate</button></p>
                </form>

                <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)): ?>
                  <h3>Generated (<?= h($choice) ?>) - <?= h($n) ?> terms</h3>
                  <pre><?= h(formatSeries($series, $choice)) ?></pre>
                  <p><strong>Sum:</strong> <?= $choice==='sqrt' ? h(number_format($sum,4)) : h($sum) ?></p>
                <?php endif; ?>
          </div>
        </body>
        </html>
        <?php
}
    