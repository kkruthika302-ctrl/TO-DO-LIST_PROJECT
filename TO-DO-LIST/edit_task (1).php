<?php
/* ============================================
   edit_task.php — Edit a task's name, priority, due_date, type
   GET  ?id=X  → shows the edit form
   POST ?id=X  → saves the changes
   ============================================ */

$taskId  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$xmlFile = 'tasks.xml';

if ($taskId <= 0) {
    header('Location: index.php?error=invalid');
    exit;
}

if (!file_exists($xmlFile) || filesize($xmlFile) === 0) {
    header('Location: index.php?error=notfound');
    exit;
}

$xml = simplexml_load_file($xmlFile);

/* ---- Handle Save (POST) ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $newName     = trim(htmlspecialchars($_POST['task_name'] ?? ''));
    $newPriority = in_array($_POST['priority'] ?? '', ['low', 'normal', 'high']) ? $_POST['priority'] : 'normal';
    $newDueDate  = trim($_POST['due_date'] ?? '');
    $newType     = in_array($_POST['type'] ?? '', ['task', 'daily']) ? $_POST['type'] : 'task';

    if ($newDueDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDueDate)) {
        $newDueDate = '';
    }

    if (empty($newName)) {
        header('Location: index.php?error=empty');
        exit;
    }

    $found = false;
    foreach ($xml->task as $task) {
        if ((int)$task->id === $taskId) {
            $task->n        = $newName;
            $task->priority = $newPriority;
            $task->due_date = $newDueDate;
            $task->type     = $newType;

            // Add fields if missing (backward compatibility for old tasks)
            if (!isset($task->priority)) $task->addChild('priority', $newPriority);
            if (!isset($task->due_date)) $task->addChild('due_date', $newDueDate);
            if (!isset($task->type))     $task->addChild('type', $newType);

            $found = true;
            break;
        }
    }

    if (!$found) {
        header('Location: index.php?error=notfound');
        exit;
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->loadXML($xml->asXML());
    $dom->save($xmlFile);

    header('Location: index.php?success=edited');
    exit;
}

/* ---- Show Edit Form (GET) ---- */
$currentTask = null;
foreach ($xml->task as $task) {
    if ((int)$task->id === $taskId) {
        $currentTask = [
            'id'       => (int)$task->id,
            'name'     => (string)$task->n,
            'priority' => (string)($task->priority ?? 'normal'),
            'due_date' => (string)($task->due_date ?? ''),
            'type'     => (string)($task->type ?? 'task'),
        ];
        break;
    }
}

if (!$currentTask) {
    header('Location: index.php?error=notfound');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Task</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <h1>📝 To-Do <span>List</span></h1>
        <p>Stay organized. Get things done.</p>
    </header>

    <main class="container">
        <div class="add-task-card">
            <h2>✏️ Edit Task</h2>

            <form action="edit_task.php?id=<?= $currentTask['id'] ?>" method="POST">
                <input type="hidden" name="id" value="<?= $currentTask['id'] ?>">

                <!-- Task Name -->
                <div class="form-group">
                    <label class="form-label">Task name</label>
                    <input
                        type="text"
                        name="task_name"
                        value="<?= htmlspecialchars($currentTask['name']) ?>"
                        maxlength="200"
                        required
                        class="full-width-input"
                    >
                </div>

                <!-- Priority, Due Date & Type row -->
                <div class="form-row form-row-extras">
                    <div class="form-group">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            <option value="low"    <?= $currentTask['priority'] === 'low'    ? 'selected' : '' ?>>🟢 Low</option>
                            <option value="normal" <?= $currentTask['priority'] === 'normal' ? 'selected' : '' ?>>🔵 Normal</option>
                            <option value="high"   <?= $currentTask['priority'] === 'high'   ? 'selected' : '' ?>>🔴 High</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Due date <span class="optional">(optional)</span></label>
                        <input
                            type="date"
                            name="due_date"
                            value="<?= htmlspecialchars($currentTask['due_date']) ?>"
                            class="form-date"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label">Task type</label>
                        <select name="type" class="form-select">
                            <option value="task"  <?= $currentTask['type'] === 'task'  ? 'selected' : '' ?>>📌 One-time Task</option>
                            <option value="daily" <?= $currentTask['type'] === 'daily' ? 'selected' : '' ?>>🔁 Daily Task</option>
                        </select>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="form-row" style="margin-top: 18px;">
                    <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                    <a href="index.php" class="btn btn-cancel">✕ Cancel</a>
                </div>
            </form>
        </div>
    </main>

    <footer>
        <p>Built with PHP &amp; XML &nbsp;·&nbsp; To-Do List App</p>
    </footer>

</body>
</html>
