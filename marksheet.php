<?php
// Simple Marksheet Viewer
// Usage: place this file in your web server folder (e.g., XAMPP htdocs) and open in browser.

function grade_for($percent) {
    if ($percent >= 90) return 'A+';
    if ($percent >= 80) return 'A';
    if ($percent >= 70) return 'B';
    if ($percent >= 60) return 'C';
    if ($percent >= 50) return 'D';
    return 'F';
}

function safe($v) { return htmlspecialchars((string)$v); }

$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';

$student = [
    'name' => $submitted ? ($_POST['name'] ?? '') : '',
    'roll' => $submitted ? ($_POST['roll'] ?? '') : '',
    'class' => $submitted ? ($_POST['class'] ?? '') : '',
];

$subjects = [];
for ($i = 1; $i <= 6; $i++) {
    $sub = $submitted ? ($_POST["sub{$i}"] ?? '') : '';
    $mrk = $submitted ? ($_POST["mark{$i}"] ?? '') : '';
    if ($sub !== '' || $mrk !== '') {
        $subjects[] = ['name' => $sub, 'mark' => $mrk];
    }
}

// default to 5 subjects if none provided
if (!$submitted && empty($subjects)) {
    $subjects = [
        ['name' => 'Math', 'mark' => ''],
        ['name' => 'Science', 'mark' => ''],
        ['name' => 'English', 'mark' => ''],
        ['name' => 'History', 'mark' => ''],
        ['name' => 'Computer', 'mark' => ''],
    ];
}

// Validate and compute when submitted
$errors = [];
$result = null;
if ($submitted) {
    // validate basic fields
    if (trim($student['name']) === '') $errors[] = 'Student name is required.';
    if (trim($student['roll']) === '') $errors[] = 'Roll number is required.';
    if (trim($student['class']) === '') $errors[] = 'Class is required.';

    $total = 0;
    $maxPerSubject = intval($_POST['max_per'] ?? 100);
    $passedAll = true;
    $numSubjects = 0;

    foreach ($subjects as $idx => $s) {
        $name = trim($s['name']);
        $markRaw = trim($s['mark']);
        if ($name === '' && $markRaw === '') continue;
        $numSubjects++;
        if ($name === '') $errors[] = 'Subject name missing for subject #' . ($idx+1);
        if ($markRaw === '') { $errors[] = 'Mark missing for subject ' . ($name ?: '#'.($idx+1)); continue; }
        if (!is_numeric($markRaw)) { $errors[] = 'Invalid mark for ' . $name . '. Use numbers only.'; continue; }
        $mark = floatval($markRaw);
        if ($mark < 0 || $mark > $maxPerSubject) { $errors[] = "$name: mark must be between 0 and $maxPerSubject"; }
        if ($mark < ($maxPerSubject * 0.33)) $passedAll = false;
        $total += $mark;
        $subjects[$idx]['mark'] = $mark;
    }

    if ($numSubjects === 0) $errors[] = 'Enter at least one subject.';

    if (empty($errors)) {
        $percentage = ($total / ($numSubjects * $maxPerSubject)) * 100;
        $grade = grade_for($percentage);
        $result = [
            'total' => $total,
            'max_total' => $numSubjects * $maxPerSubject,
            'percentage' => round($percentage, 2),
            'grade' => $grade,
            'passed' => $passedAll,
            'numSubjects' => $numSubjects,
            'maxPerSubject' => $maxPerSubject,
        ];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Marksheet Viewer</title>
  <style>
    :root{--accent:#1976D2;--muted:#6b7280}
    body{font-family:Arial,Helvetica,sans-serif;background:#f3f6fb;padding:30px}
    .card{max-width:900px;margin:0 auto;background:#fff;border-radius:10px;box-shadow:0 6px 20px rgba(20,30,60,0.08);overflow:hidden}
    header{background:linear-gradient(90deg,var(--accent),#4aa3ff);color:#fff;padding:18px 24px}
    header h1{margin:0;font-size:20px}
    .content{padding:20px}
    form .row{display:flex;gap:12px;margin-bottom:12px}
    label{font-weight:600;color:var(--muted);display:block;margin-bottom:6px}
    input[type=text], input[type=number], select{width:100%;padding:8px 10px;border:1px solid #e2e8f0;border-radius:6px}
    table{width:100%;border-collapse:collapse;margin-top:12px}
    th,td{padding:10px;border-bottom:1px solid #eef2f7;text-align:left}
    th{background:#fbfdff}
    .actions{display:flex;gap:10px;align-items:center}
    .btn{background:var(--accent);color:#fff;padding:8px 14px;border-radius:6px;border:none;cursor:pointer}
    .btn.secondary{background:#6b7280}
    .errors{background:#fff2f2;color:#8a1f1f;padding:10px;border-radius:6px;margin-bottom:12px}
    .marksheet{margin-top:18px;padding:18px;border:1px dashed #e6eefb;border-radius:8px;background:#fbfdff}
    .summary{display:flex;justify-content:space-between;gap:12px;margin-top:12px}
    .print{float:right}
    @media (max-width:700px){.row{flex-direction:column}}
  </style>
</head>
<body>
  <div class="card">
    <header>
      <h1>Marksheet Viewer</h1>
    </header>
    <div class="content">
      <p>Enter student details and marks. Click <strong>View Marksheet</strong> to render.</p>
      <?php if (!empty($errors)): ?>
        <div class="errors"><strong>Errors:</strong><ul><?php foreach($errors as $e) echo '<li>'.safe($e).'</li>'; ?></ul></div>
      <?php endif; ?>

      <form method="post">
        <div class="row">
          <div style="flex:1">
            <label for="name">Student Name</label>
            <input id="name" name="name" type="text" value="<?= safe($student['name']) ?>">
          </div>
          <div style="width:150px">
            <label for="roll">Roll No.</label>
            <input id="roll" name="roll" type="text" value="<?= safe($student['roll']) ?>">
          </div>
          <div style="width:140px">
            <label for="class">Class</label>
            <input id="class" name="class" type="text" value="<?= safe($student['class']) ?>">
          </div>
        </div>

        <div style="display:flex;gap:12px;align-items:end;margin-bottom:8px">
          <div style="width:180px">
            <label for="max_per">Max marks per subject</label>
            <input id="max_per" name="max_per" type="number" value="<?= safe($_POST['max_per'] ?? 100) ?>">
          </div>
          <div class="actions">
            <button type="submit" class="btn">View Marksheet</button>
            <button type="button" class="btn secondary" onclick="document.querySelector('form').reset();">Reset</button>
          </div>
        </div>

        <table>
          <thead>
            <tr><th style="width:55%">Subject</th><th style="width:25%">Marks</th><th style="width:20%">Action</th></tr>
          </thead>
          <tbody id="subjects">
            <?php
            $count = max(5, count($subjects));
            for ($i=0;$i<$count;$i++):
              $s = $subjects[$i] ?? ['name'=>'','mark'=>''];
            ?>
            <tr>
              <td><input name="sub<?= $i+1 ?>" type="text" value="<?= safe($s['name']) ?>" placeholder="Subject <?= $i+1 ?>"></td>
              <td><input name="mark<?= $i+1 ?>" type="number" value="<?= safe($s['mark']) ?>" min="0"></td>
              <td><button type="button" onclick="removeRow(this)" class="btn secondary">Remove</button></td>
            </tr>
            <?php endfor; ?>
          </tbody>
        </table>
        <p style="margin-top:8px"><button type="button" onclick="addRow()" class="btn">Add Subject</button></p>
      </form>

      <?php if ($result): ?>
        <div class="marksheet">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <div>
              <h2 style="margin:0"><?= safe($student['name']) ?></h2>
              <div style="color:var(--muted)">Roll: <?= safe($student['roll']) ?> &nbsp; | &nbsp; Class: <?= safe($student['class']) ?></div>
            </div>
            <div class="print">
              <button class="btn" onclick="window.print()">Print</button>
            </div>
          </div>

          <table>
            <thead><tr><th>Subject</th><th style="text-align:right">Marks (<?= safe($result['maxPerSubject']) ?>)</th></tr></thead>
            <tbody>
              <?php foreach ($subjects as $s): if ($s['name'] === '' && $s['mark'] === '') continue; ?>
              <tr><td><?= safe($s['name']) ?></td><td style="text-align:right"><?= safe($s['mark']) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>

          <div class="summary">
            <div><strong>Total:</strong> <?= safe($result['total']) ?> / <?= safe($result['max_total']) ?></div>
            <div><strong>Percentage:</strong> <?= safe($result['percentage']) ?>%</div>
            <div><strong>Grade:</strong> <?= safe($result['grade']) ?></div>
            <div><strong>Status:</strong> <?= $result['passed'] ? '<span style="color:green">Pass</span>' : '<span style="color:#b91c1c">Fail</span>' ?></div>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <script>
    function addRow() {
      const tbody = document.getElementById('subjects');
      const idx = tbody.rows.length + 1;
      const tr = document.createElement('tr');
      tr.innerHTML = `<td><input name="sub${idx}" type="text" placeholder="Subject ${idx}"></td><td><input name="mark${idx}" type="number" min="0"></td><td><button type="button" onclick="removeRow(this)" class="btn secondary">Remove</button></td>`;
      tbody.appendChild(tr);
    }
    function removeRow(btn){ const tr = btn.closest('tr'); tr.parentNode.removeChild(tr); }
  </script>
</body>
</html>
