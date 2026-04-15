<?php
/* ============================================
   add_task.php — Handles adding a new task
   Supports: priority, due_date, type (task/daily)
   ============================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $taskName = trim(htmlspecialchars($_POST['task_name'] ?? ''));
    $priority = in_array($_POST['priority'] ?? '', ['low', 'normal', 'high']) ? $_POST['priority'] : 'normal';
    $dueDate  = trim($_POST['due_date'] ?? '');
    $type     = in_array($_POST['type'] ?? '', ['task', 'daily']) ? $_POST['type'] : 'task';

    // Validate date format if provided
    if ($dueDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
        $dueDate = '';
    }

    if (empty($taskName)) {
        header('Location: index.php?error=empty');
        exit;
    }

    $xmlFile = 'tasks.xml';

    if (file_exists($xmlFile) && filesize($xmlFile) > 0) {
        $xml = simplexml_load_file($xmlFile);
    } else {
        $xml = new SimpleXMLElement('<tasks></tasks>');
    }

    // Find next ID
    $maxId = 0;
    foreach ($xml->task as $task) {
        if ((int)$task->id > $maxId) {
            $maxId = (int)$task->id;
        }
    }
    $newId = $maxId + 1;

    // Build new task node
    $newTask = $xml->addChild('task');
    $newTask->addChild('id', $newId);
    $newTask->addChild('n', $taskName);
    $newTask->addChild('status', 'pending');
    $newTask->addChild('priority', $priority);
    $newTask->addChild('due_date', $dueDate);
    $newTask->addChild('type', $type);

    // Save with nice formatting
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->loadXML($xml->asXML());
    $dom->save($xmlFile);

    header('Location: index.php?success=added');
    exit;
}

header('Location: index.php');
exit;
?>
