<?php
/* ============================================
   complete_task.php — Marks a task as completed
   Called via GET request: ?id=X
   ============================================ */

$taskId = (int)($_GET['id'] ?? 0);

if ($taskId <= 0) {
    header('Location: index.php?error=invalid');
    exit;
}

$xmlFile = 'tasks.xml';

if (!file_exists($xmlFile) || filesize($xmlFile) === 0) {
    header('Location: index.php?error=notfound');
    exit;
}

$xml = simplexml_load_file($xmlFile);

$found = false;
foreach ($xml->task as $task) {
    if ((int)$task->id === $taskId) {
        $task->status = 'completed';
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

header('Location: index.php?success=completed');
exit;
?>
