<?php
session_start();

$logs = [];
$currentPage = 1;
$perPage = 50;
$totalPages = 1;
$totalLogs = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['logFile'])) {
    $file = $_FILES['logFile']['tmp_name'];

    if (is_uploaded_file($file) && file_exists($file)) {
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $parsedLogs = [];

        foreach ($lines as $line) {
            $pattern = '/^(\S+) \S+ \S+ \[([^\]]+)\] "(\S+) (\S+) (\S+)" (\d{3}) (\S+) "([^"]*)" "([^"]*)"/';

            if (preg_match($pattern, $line, $matches)) {
                $parsedLogs[] = [
                    'ip' => $matches[1],
                    'datetime' => $matches[2],
                    'method' => $matches[3],
                    'url' => $matches[4],
                    'protocol' => $matches[5],
                    'status' => $matches[6],
                    'bytes' => $matches[7],
                    'referrer' => $matches[8],
                    'agent' => $matches[9],
                ];
            }
        }
        
        $_SESSION['parsed_logs'] = $parsedLogs;
        $_SESSION['log_upload_time'] = time();
    }
}

if (isset($_SESSION['parsed_logs']) && !empty($_SESSION['parsed_logs'])) {
    $allLogs = $_SESSION['parsed_logs'];
    $totalLogs = count($allLogs);
    $totalPages = ceil($totalLogs / $perPage);
    
    // Get current page from query string
    $currentPage = isset($_GET['page']) ? max(1, min($totalPages, intval($_GET['page']))) : 1;
    
    // Calculate slice for current page
    $startIndex = ($currentPage - 1) * $perPage;
    $logs = array_slice($allLogs, $startIndex, $perPage);
}

if (isset($_GET['clear']) && $_GET['clear'] == '1') {
    unset($_SESSION['parsed_logs']);
    unset($_SESSION['log_upload_time']);
    header('Location: ' . str_replace('?clear=1', '', $_SERVER['REQUEST_URI']));
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Apache Log Viewer</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root {
        --primary: #4361ee;
        --primary-dark: #3a56d4;
        --secondary: #7209b7;
        --success: #4cc9f0;
        --danger: #f72585;
        --warning: #f8961e;
        --dark: #2b2d42;
        --light: #f8f9fa;
        --gray: #6c757d;
        --border: #dee2e6;
    }
    
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: var(--dark);
        line-height: 1.6;
        min-height: 100vh;
        padding: 20px;
    }
    
    .container {
        max-width: 1400px;
        margin: 0 auto;
    }
    
    .card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        margin-bottom: 20px;
    }
    
    .card-header {
        background: var(--dark);
        color: white;
        padding: 20px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .card-body {
        padding: 30px;
    }
    
    h1 {
        font-size: 2.2rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    h1 i {
        color: var(--success);
    }
    
    .upload-section {
        display: flex;
        gap: 15px;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .file-input-wrapper {
        flex: 1;
        min-width: 300px;
    }
    
    .file-input {
        width: 100%;
        padding: 14px 20px;
        border: 2px dashed var(--border);
        border-radius: 12px;
        background: var(--light);
        font-size: 16px;
        transition: all 0.3s;
    }
    
    .file-input:focus {
        border-color: var(--primary);
        outline: none;
    }
    
    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 14px 28px;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
    }
    
    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .btn-outline {
        background: transparent;
        color: var(--primary);
        border: 2px solid var(--primary);
    }
    
    .btn-outline:hover {
        background: var(--primary);
        color: white;
    }
    
    .btn-danger {
        background: var(--danger);
        color: white;
    }
    
    .btn-danger:hover {
        background: #e1156d;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .session-info {
        background: rgba(255, 255, 255, 0.1);
        padding: 10px 15px;
        border-radius: 8px;
        font-size: 0.9rem;
    }
    
    .stats-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        background: var(--light);
        border-radius: 10px;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .stat-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
    }
    
    .stat-value {
        color: var(--primary);
        font-size: 1.1rem;
    }
    
    .table-container {
        overflow-x: auto;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
        background: white;
        min-width: 1000px;
    }
    
    th {
        background: var(--dark);
        color: white;
        padding: 16px 12px;
        text-align: left;
        font-weight: 600;
        position: sticky;
        top: 0;
    }
    
    td {
        padding: 14px 12px;
        border-bottom: 1px solid var(--border);
    }
    
    tr:hover {
        background: rgba(67, 97, 238, 0.05);
    }
    
    .status-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.85rem;
    }
    
    .status-200 { background: #e8f5e9; color: #2e7d32; }
    .status-301, .status-302 { background: #e3f2fd; color: #1565c0; }
    .status-403, .status-404 { background: #ffebee; color: #c62828; }
    .status-500, .status-502, .status-503 { background: #fbe9e7; color: #d84315; }
    
    .method-badge {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.8rem;
        text-transform: uppercase;
    }
    
    .method-GET { background: #e8f5e9; color: #2e7d32; }
    .method-POST { background: #e3f2fd; color: #1565c0; }
    .method-PUT { background: #fff3e0; color: #ef6c00; }
    .method-DELETE { background: #ffebee; color: #c62828; }
    .method-PATCH { background: #f3e5f5; color: #7b1fa2; }
    
    .pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 30px;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .pagination-controls {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .page-info {
        margin: 0 15px;
        font-weight: 600;
    }
    
    .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 8px;
        background: white;
        color: var(--dark);
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
        border: 1px solid var(--border);
    }
    
    .page-link:hover {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
    
    .page-link.active {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
    
    .page-link.disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    
    .page-link.disabled:hover {
        background: white;
        color: var(--dark);
        border-color: var(--border);
    }
    
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: var(--gray);
    }
    
    .empty-state i {
        font-size: 4rem;
        margin-bottom: 20px;
        color: var(--border);
    }
    
    .empty-state h3 {
        font-size: 1.5rem;
        margin-bottom: 10px;
    }
    
    @media (max-width: 768px) {
        .card-body {
            padding: 20px;
        }
        
        .card-header {
            flex-direction: column;
            align-items: stretch;
        }
        
        h1 {
            font-size: 1.8rem;
        }
        
        .upload-section {
            flex-direction: column;
            align-items: stretch;
        }
        
        .file-input-wrapper {
            min-width: auto;
        }
        
        .stats-bar {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .pagination {
            flex-direction: column;
            align-items: center;
        }
    }
</style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1><i class="fas fa-file-alt"></i> Apache Log Viewer</h1>
                <?php if (isset($_SESSION['parsed_logs'])): ?>
                    <div class="session-info">
                        <i class="fas fa-database"></i> 
                        <?= number_format(count($_SESSION['parsed_logs'])) ?> logs loaded | 
                        <a href="?clear=1" class="btn btn-danger" style="padding: 5px 10px; font-size: 0.8rem; margin-left: 10px;">
                            <i class="fas fa-trash"></i> Clear
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="upload-section">
                        <div class="file-input-wrapper">
                            <input type="file" name="logFile" class="file-input" required>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Upload & Parse Logs
                        </button>
                    </div>
                </form>
                
                <?php if (!empty($logs) && isset($_SESSION['parsed_logs'])): ?>
                    <div class="stats-bar">
                        <div class="stat-item">
                            <i class="fas fa-file-lines"></i>
                            <span>Total Entries:</span>
                            <span class="stat-value"><?= number_format($totalLogs) ?></span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-layer-group"></i>
                            <span>Pages:</span>
                            <span class="stat-value"><?= $currentPage ?> of <?= $totalPages ?></span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-eye"></i>
                            <span>Showing:</span>
                            <span class="stat-value"><?= number_format(count($logs)) ?> entries</span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-clock"></i>
                            <span>From:</span>
                            <span class="stat-value"><?= number_format(($currentPage - 1) * $perPage + 1) ?> - <?= number_format(min($currentPage * $perPage, $totalLogs)) ?></span>
                        </div>
                    </div>
                    
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>IP Address</th>
                                    <th>Date/Time</th>
                                    <th>Method</th>
                                    <th>URL</th>
                                    <th>Status</th>
                                    <th>Bytes</th>
                                    <th>Referrer</th>
                                    <th>User Agent</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $i => $log): 
                                    $globalIndex = (($currentPage - 1) * $perPage) + $i + 1;
                                ?>
                                <tr>
                                    <td><?= $globalIndex ?></td>
                                    <td><?= htmlspecialchars($log['ip']) ?></td>
                                    <td><?= htmlspecialchars($log['datetime']) ?></td>
                                    <td>
                                        <span class="method-badge method-<?= htmlspecialchars($log['method']) ?>">
                                            <?= htmlspecialchars($log['method']) ?>
                                        </span>
                                    </td>
                                    <td title="<?= htmlspecialchars($log['url']) ?>">
                                        <?= htmlspecialchars(substr($log['url'], 0, 50)) . (strlen($log['url']) > 50 ? '...' : '') ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= htmlspecialchars($log['status']) ?>">
                                            <?= htmlspecialchars($log['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($log['bytes']) ?></td>
                                    <td title="<?= htmlspecialchars($log['referrer']) ?>">
                                        <?= $log['referrer'] === '-' ? '-' : (htmlspecialchars(substr($log['referrer'], 0, 30)) . (strlen($log['referrer']) > 30 ? '...' : '')) ?>
                                    </td>
                                    <td title="<?= htmlspecialchars($log['agent']) ?>">
                                        <?= htmlspecialchars(substr($log['agent'], 0, 40)) . (strlen($log['agent']) > 40 ? '...' : '') ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <div class="pagination-controls">
                            <a href="?page=1" class="page-link <?= $currentPage == 1 ? 'disabled' : '' ?>">
                                <i class="fas fa-angle-double-left"></i>
                            </a>
                            <a href="?page=<?= $currentPage - 1 ?>" class="page-link <?= $currentPage == 1 ? 'disabled' : '' ?>">
                                <i class="fas fa-angle-left"></i>
                            </a>
                            
                            <span class="page-info">Page <?= $currentPage ?> of <?= $totalPages ?></span>
                            
                            <a href="?page=<?= $currentPage + 1 ?>" class="page-link <?= $currentPage == $totalPages ? 'disabled' : '' ?>">
                                <i class="fas fa-angle-right"></i>
                            </a>
                            <a href="?page=<?= $totalPages ?>" class="page-link <?= $currentPage == $totalPages ? 'disabled' : '' ?>">
                                <i class="fas fa-angle-double-right"></i>
                            </a>
                        </div>
                        
                        <div class="pagination-info">
                            Showing <?= number_format(($currentPage - 1) * $perPage + 1) ?> - <?= number_format(min($currentPage * $perPage, $totalLogs)) ?> of <?= number_format($totalLogs) ?> entries
                        </div>
                    </div>
                    <?php endif; ?>
                    
                <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($logs)): ?>
                    <div class="empty-state">
                        <i class="fas fa-file-exclamation"></i>
                        <h3>No Valid Log Entries Found</h3>
                        <p>Please check that your log file is in the correct Apache combined log format.</p>
                    </div>
                <?php elseif (!isset($_SESSION['parsed_logs'])): ?>
                    <div class="empty-state">
                        <i class="fas fa-file-upload"></i>
                        <h3>Upload Apache Log File</h3>
                        <p>Select an Apache access log file to view and analyze its contents.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>