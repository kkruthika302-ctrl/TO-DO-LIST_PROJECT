<?php
/* ============================================
   delete_task.php — Deletes a task by ID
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

// Use DOMDocument to delete a node (SimpleXML can't remove nodes directly)
$dom = new DOMDocument('1.0', 'UTF-8');
$dom->preserveWhiteSpace = false;
$dom->formatOutput = true;
$dom->loadXML($xml->asXML());

$tasks = $dom->getElementsByTagName('task');
$nodeToRemove = null;

foreach ($tasks as $task) {
    $idNode = $task->getElementsByTagName('id')->item(0);
    if ($idNode && (int)$idNode->nodeValue === $taskId) {
        $nodeToRemove = $task;
        break;
    }
}

if ($nodeToRemove) {
    $nodeToRemove->parentNode->removeChild($nodeToRemove);
    $dom->save($xmlFile);
    header('Location: index.php?success=deleted');
    exit;
} else {
    header('Location: index.php?error=notfound');
    exit;
}
?>
