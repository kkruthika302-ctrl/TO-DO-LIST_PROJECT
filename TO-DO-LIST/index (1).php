<?php
/* ============================================
   index.php — Main page of the To-Do List app
   Features:
     - CRUD operations
     - Priority (low / normal / high)
     - Due dates
     - Filter by status (all / pending / completed)
     - Task type: one-time (task) or daily — with 🔁 badge
   ============================================ */

// ---- Load tasks from XML ----
$xmlFile = 'tasks.xml';
$tasks   = [];

if (file_exists($xmlFile) && filesize($xmlFile) > 0) {
    $xml = simplexml_load_file($xmlFile);
    if ($xml && isset($xml->task)) {
        foreach ($xml->task as $task) {
            $tasks[] = [
                'id'       => (int)$task->id,
                'name'     => (string)$task->n,
                'status'   => (string)$task->status,
                'priority' => (string)($task->priority ?? 'normal'),
                'due_date' => (string)($task->due_date ?? ''),
                'type'     => (string)($task->type ?? 'task'),  // backward compat default: 'task'
            ];
        }
    }
}

// ---- Filter tasks by status ----
$filter        = in_array($_GET['filter'] ?? '', ['pending', 'completed']) ? $_GET['filter'] : 'all';
$filteredTasks = $filter === 'all'
    ? $tasks
    : array_filter($tasks, fn($t) => $t['status'] === $filter);

// ---- Counts ----
$totalTasks   = count($tasks);
$pendingCount = count(array_filter($tasks, fn($t) => $t['status'] === 'pending'));
$doneCount    = $totalTasks - $pendingCount;

// ---- Flash messages ----
$successMsg = '';
$errorMsg   = '';

if (isset($_GET['success'])) {
    $successMsg = match ($_GET['success']) {
        'added'     => '✅ Task added successfully!',
        'completed' => '🎉 Task marked as completed!',
        'deleted'   => '🗑️ Task deleted successfully.',
        'edited'    => '✏️ Task updated successfully!',
        default     => '✅ Action completed.',
    };
}

if (isset($_GET['error'])) {
    $errorMsg = match ($_GET['error']) {
        'empty'    => '⚠️ Please enter a task before adding.',
        'invalid'  => '⚠️ Invalid task ID.',
        'notfound' => '⚠️ Task not found.',
        default    => '⚠️ Something went wrong.',
    };
}

// ---- Helper: format due date for display ----
function formatDueDate(string $date): string {
    if (empty($date)) return '';
    $d     = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d) return '';
    $today = new DateTime('today');
    $diff  = (int)$today->diff($d)->format('%r%a');
    if ($diff < 0)  return '<span class="due-overdue">⚠ Overdue</span>';
    if ($diff === 0) return '<span class="due-today">📅 Today</span>';
    if ($diff === 1) return '<span class="due-soon">📅 Tomorrow</span>';
    return '<span class="due-normal">📅 ' . $d->format('M j') . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>To-Do List</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <h1>📝 To-Do <span>List</span></h1>
        <p>Stay organized. Get things done.</p>
    </header>

    <main class="container">

        <!-- ---- Flash Messages ---- -->
        <?php if ($successMsg): ?>
            <div class="flash flash-success"><?= $successMsg ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div class="flash flash-error"><?= $errorMsg ?></div>
        <?php endif; ?>

        <!-- ---- Add Task Card ---- -->
        <div class="add-task-card">
            <h2>➕ New Task</h2>

            <form action="add_task.php" method="POST">
                <!-- Task name row -->
                <div class="form-row">
                    <input
                        type="text"
                        name="task_name"
                        placeholder="What do you need to do?"
                        maxlength="200"
                        autocomplete="off"
                        required
                    >
                    <button type="submit" class="btn btn-primary">Add Task</button>
                </div>

                <!-- Priority, Due Date & Type row -->
                <div class="form-row form-row-extras">
                    <div class="form-group">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            <option value="low">🟢 Low</option>
                            <option value="normal" selected>🔵 Normal</option>
                            <option value="high">🔴 High</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Due date <span class="optional">(optional)</span></label>
                        <input type="date" name="due_date" class="form-date">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Task type</label>
                        <select name="type" class="form-select">
                            <option value="task" selected>📌 One-time Task</option>
                            <option value="daily">🔁 Daily Task</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <!-- ---- Tasks List Section ---- -->
        <div class="tasks-section">
            <div class="tasks-header">
                <h2>
                    📋 My Tasks
                    <?php if ($totalTasks > 0): ?>
                        <span class="task-count"><?= $pendingCount ?> pending</span>
                    <?php endif; ?>
                </h2>

                <!-- Filter Tabs -->
                <?php if ($totalTasks > 0): ?>
                <div class="filter-tabs">
                    <a href="index.php?filter=all"      class="filter-tab <?= $filter === 'all'       ? 'active' : '' ?>">All <span class="filter-num"><?= $totalTasks ?></span></a>
                    <a href="index.php?filter=pending"  class="filter-tab <?= $filter === 'pending'   ? 'active' : '' ?>">Pending <span class="filter-num"><?= $pendingCount ?></span></a>
                    <a href="index.php?filter=completed" class="filter-tab <?= $filter === 'completed' ? 'active' : '' ?>">Done <span class="filter-num"><?= $doneCount ?></span></a>
                </div>
                <?php endif; ?>
            </div>

            <?php if (empty($tasks)): ?>
                <div class="empty-state">
                    <span class="empty-icon">🌿</span>
                    <p>No tasks available</p>
                    <span>Add a task above to get started!</span>
                </div>

            <?php elseif (empty($filteredTasks)): ?>
                <div class="empty-state">
                    <span class="empty-icon">🔍</span>
                    <p>No <?= $filter ?> tasks</p>
                    <span>Nothing to show for this filter.</span>
                </div>

            <?php else: ?>
                <?php foreach ($filteredTasks as $task): ?>
                    <?php
                        $isCompleted = $task['status'] === 'completed';
                        $cardClass   = $isCompleted ? 'task-item completed' : 'task-item';
                        $badgeClass  = $isCompleted ? 'badge badge-completed' : 'badge badge-pending';
                        $badgeText   = $isCompleted ? '✔ Done' : '⏳ Pending';
                        $isDaily     = $task['type'] === 'daily';

                        // Priority badge info
                        $priorityMap = [
                            'high'   => ['class' => 'priority-high',   'label' => '🔴 High'],
                            'low'    => ['class' => 'priority-low',    'label' => '🟢 Low'],
                            'normal' => ['class' => 'priority-normal', 'label' => '🔵 Normal'],
                        ];
                        $pInfo = $priorityMap[$task['priority']] ?? $priorityMap['normal'];
                    ?>
                    <div class="<?= $cardClass ?>">
                        <div class="status-dot"></div>

                        <div class="task-main">
                            <span class="task-text"><?= htmlspecialchars($task['name']) ?></span>
                            <div class="task-meta">
                                <!-- Priority badge -->
                                <span class="priority-badge <?= $pInfo['class'] ?>"><?= $pInfo['label'] ?></span>
                                <!-- Status badge -->
                                <span class="<?= $badgeClass ?>"><?= $badgeText ?></span>
                                <!-- Daily badge — only shown for daily tasks -->
                                <?php if ($isDaily): ?>
                                    <span class="type-badge type-daily">🔁 Daily</span>
                                <?php endif; ?>
                                <!-- Due date -->
                                <?php if (!empty($task['due_date'])): ?>
                                    <?= formatDueDate($task['due_date']) ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="task-actions">
                            <?php if (!$isCompleted): ?>
                                <a href="complete_task.php?id=<?= $task['id'] ?>" class="btn btn-success" title="Mark as done">✔ Done</a>
                            <?php endif; ?>
                            <a href="edit_task.php?id=<?= $task['id'] ?>" class="btn btn-edit" title="Edit task">✏️</a>
                            <a
                                href="delete_task.php?id=<?= $task['id'] ?>"
                                class="btn btn-danger"
                                title="Delete task"
                                onclick="return confirm('Delete this task?')"
                            >🗑</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>

    <footer>
        <p>Built with PHP &amp; XML &nbsp;·&nbsp; To-Do List App</p>
    </footer>

</body>
</html>
