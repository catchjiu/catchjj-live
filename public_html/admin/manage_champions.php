<?php
/**
 * Champions Management Interface
 * Admin interface for creating, editing, and managing champions
 */

require_once '../db_config.php';
require_once 'admin_auth.php';

// Check if the user has admin access
requireAdminAccess(['admin', 'coach']);

// Fetch all champions, ordered by display_order then name
$sql = "SELECT 
            id,
            name,
            belt_level,
            champion_type,
            medals_gold,
            medals_silver,
            medals_bronze,
            portrait_image,
            display_order,
            is_active
        FROM champions
        ORDER BY display_order ASC, name ASC";

$champions = [];
if ($result = mysqli_query($link, $sql)) {
    while ($row = mysqli_fetch_assoc($result)) {
        $champions[] = $row;
    }
    mysqli_free_result($result);
} else {
    $error = "Error fetching champions: " . mysqli_error($link);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Champions - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .header h1 {
            font-size: 32px;
            color: #333;
            font-weight: 700;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-edit {
            background: #28a745;
            color: white;
        }
        
        .btn-edit:hover {
            background: #218838;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .btn-toggle {
            background: #ffc107;
            color: #212529;
        }
        
        .btn-toggle:hover {
            background: #e0a800;
        }
        
        .content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .champions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        
        .champion-card {
            background: #f8f9fa;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .champion-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .champion-portrait {
            width: 100%;
            padding-top: 150%; /* 2:3 portrait aspect ratio (3/2 = 1.5 = 150%) */
            position: relative;
            background: linear-gradient(135deg, #282420 0%, #1a1714 100%);
            overflow: hidden;
        }
        
        .champion-portrait img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .champion-portrait-placeholder {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #B8A17B;
            font-size: 48px;
        }
        
        .champion-info {
            padding: 20px;
        }
        
        .champion-name {
            font-size: 22px;
            font-weight: 700;
            color: #282420;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .champion-belt {
            display: inline-block;
            background: linear-gradient(135deg, #282420 0%, #1a1714 100%);
            color: #B8A17B;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 15px;
        }
        
        .champion-medals {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #e8e8e8;
        }

        .champion-medals-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 10px;
        }

        .medals-row {
            display: flex;
            gap: 10px;
        }

        .medal-badge {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
        }

        .medal-gold   { background: #fef3c7; color: #92400e; border: 1px solid #d4af37; }
        .medal-silver { background: #f3f4f6; color: #374151; border: 1px solid #9ca3af; }
        .medal-bronze { background: #fef0e4; color: #7c3500; border: 1px solid #c97c44; }
        
        .champion-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .champion-actions .btn {
            flex: 1;
            min-width: 80px;
            text-align: center;
            font-size: 14px;
            padding: 8px 16px;
        }
        
        .champion-order {
            display: inline-block;
            background: #e9ecef;
            color: #495057;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .champion-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .champion-type {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .type-adult {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .type-child {
            background: #fff3cd;
            color: #856404;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .empty-state h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .back-link:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }
        
        .view-link {
            display: inline-block;
            margin-top: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .view-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <a href="admin_dashboard.php" class="back-link">← <span data-en="Back to Dashboard" data-zh="返回仪表盘">Back to Dashboard</span></a>
            <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn" style="background:#f3f4f6;border:1px solid #d1d5db;color:#374151;padding:6px 14px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;">中文</button>
        </div>
        
        <div class="header">
            <h1>🏆 <span data-en="Champions Management" data-zh="冠军管理">Champions Management</span></h1>
            <div>
                <a href="edit_champion.php" class="btn btn-primary"><span data-en="+ Add New Champion" data-zh="+ 添加新冠军">+ Add New Champion</span></a>
                <a href="../champions.php" class="view-link" target="_blank" style="margin-left: 15px;">👁️ <span data-en="View Public Page" data-zh="查看公开页面">View Public Page</span></a>
            </div>
        </div>
        
        <div class="content">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    $action = $_GET['action'] ?? 'saved';
                    if ($action === 'created') {
                        echo '✅ Champion created successfully!';
                    } elseif ($action === 'updated') {
                        echo '✅ Champion updated successfully!';
                    } elseif ($action === 'deleted') {
                        echo '✅ Champion deleted successfully!';
                    }
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    ❌ Error: <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    ❌ <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($champions)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🏆</div>
                    <h2>No champions yet</h2>
                    <p>Add your first champion to get started</p>
                    <br>
                    <a href="edit_champion.php" class="btn btn-primary">Add First Champion</a>
                </div>
            <?php else: ?>
                <div class="champions-grid">
                    <?php foreach ($champions as $champion): ?>
                        <div class="champion-card">
                            <div class="champion-portrait">
                                <?php if (!empty($champion['portrait_image']) && file_exists('../' . $champion['portrait_image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($champion['portrait_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($champion['name']); ?>">
                                <?php else: ?>
                                    <div class="champion-portrait-placeholder">🏆</div>
                                <?php endif; ?>
                            </div>
                            <div class="champion-info">
                                <div>
                                    <span class="champion-order">Order: <?php echo htmlspecialchars($champion['display_order']); ?></span>
                                    <span class="champion-status status-<?php echo $champion['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $champion['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                                <h2 class="champion-name"><?php echo htmlspecialchars($champion['name']); ?></h2>
                                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 15px;">
                                    <span class="champion-belt"><?php echo htmlspecialchars($champion['belt_level']); ?></span>
                                    <?php if (!empty($champion['champion_type'])): ?>
                                        <span class="champion-type type-<?php echo htmlspecialchars($champion['champion_type']); ?>">
                                            <?php echo ucfirst(htmlspecialchars($champion['champion_type'])); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="champion-medals">
                                    <div class="champion-medals-label">Medals</div>
                                    <div class="medals-row">
                                        <span class="medal-badge medal-gold">🥇 <?php echo (int)$champion['medals_gold']; ?></span>
                                        <span class="medal-badge medal-silver">🥈 <?php echo (int)$champion['medals_silver']; ?></span>
                                        <span class="medal-badge medal-bronze">🥉 <?php echo (int)$champion['medals_bronze']; ?></span>
                                    </div>
                                </div>
                                <div class="champion-actions">
                                    <a href="edit_champion.php?id=<?php echo $champion['id']; ?>" class="btn btn-edit">Edit</a>
                                    <a href="champions_handler.php?action=toggle&id=<?php echo $champion['id']; ?>" 
                                       class="btn btn-toggle">
                                        <?php echo $champion['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </a>
                                    <a href="champions_handler.php?action=delete&id=<?php echo $champion['id']; ?>" 
                                       class="btn btn-delete" 
                                       onclick="return confirm('Are you sure you want to delete this champion?')">Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<script src="admin_i18n.js"></script>
</body>
</html>

