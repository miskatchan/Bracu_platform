<?php
session_start();
require 'db_connect.php';

// =============================
// Restrict access to admin only
// =============================
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$msg = "";

// =============================
// Handle actions
// =============================
if (isset($_GET['action']) && isset($_GET['user_id'])) {
    $action = $_GET['action'];
    $uid = intval($_GET['user_id']);

    // First, check if the target user is an admin (prevent deletion of admin accounts)
    $target_user = $conn->query("SELECT role FROM users WHERE id=$uid")->fetch_assoc();
    
    if ($action === 'approve') {
        $conn->query("UPDATE users SET status='approved' WHERE id=$uid");
        $msg = "✅ Member approved successfully.";
    } elseif ($action === 'reject') {
        $conn->query("UPDATE users SET status='rejected' WHERE id=$uid");
        $msg = "❌ Member rejected.";
    } elseif ($action === 'delete') {
        // Prevent deletion of admin accounts
        if ($target_user && $target_user['role'] === 'admin') {
            $msg = "⚠️ Cannot delete admin accounts.";
        } else {
            $conn->query("DELETE FROM users WHERE id=$uid");
            $msg = "🗑 Member deleted.";
        }
    }
}

// =============================
// Stats for summary boxes
// =============================
$total_requests    = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
$pending_requests  = $conn->query("SELECT COUNT(*) AS c FROM users WHERE status='pending'")->fetch_assoc()['c'];
$approved_members  = $conn->query("SELECT COUNT(*) AS c FROM users WHERE status='approved'")->fetch_assoc()['c'];
$rejected_requests = $conn->query("SELECT COUNT(*) AS c FROM users WHERE status='rejected'")->fetch_assoc()['c'];

// =============================
// Filter logic
// =============================
$filter = $_GET['filter'] ?? 'all';

switch ($filter) {
    case 'pending':
        $query = "SELECT * FROM users WHERE status='pending' ORDER BY created_at ASC";
        $section_title = "Pending Member Requests";
        break;
    case 'approved':
        $query = "SELECT * FROM users WHERE status='approved' ORDER BY created_at DESC";
        $section_title = "Approved Members";
        break;
    case 'rejected':
        $query = "SELECT * FROM users WHERE status='rejected' ORDER BY created_at DESC";
        $section_title = "Rejected Members";
        break;
    default: // all
        $query = "SELECT * FROM users ORDER BY created_at DESC";
        $section_title = "All Members";
}
$users = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Member Management</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Georgia', serif;
            background: linear-gradient(135deg, #e6e6fa 0%, #b3c6e7 30%, #9bb0e6 60%, #a8b3e6 100%);
            min-height: 100vh;
            color: #2c3e50;
            padding: 20px;
        }
        
        .container { 
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.85);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(59, 93, 161, 0.15);
            border: 2px solid rgba(155, 176, 230, 0.3);
        }
        
        .header { 
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(155, 176, 230, 0.4);
        }
        
        .header h2 { 
            margin: 0;
            color: #2c3e50;
            font-size: 1.8rem;
            font-weight: normal;
            font-family: 'Georgia', serif;
        }
        
        .nav-links a { 
            background: linear-gradient(to bottom, #6b82c4, #4a67a8);
            color: #ffffff;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: normal;
            font-family: 'Georgia', serif;
            border: none;
            cursor: pointer;
        }

        .nav-links a:hover {
            background: linear-gradient(to bottom, #4a67a8, #3b5494);
        }

        .stats { 
            display: grid; 
            grid-template-columns: repeat(4, 1fr); 
            gap: 15px; 
            margin: 20px 0; 
        }
        
        .stat-box { 
            background: linear-gradient(135deg, #9bb0e6, #6b82c4);
            color: #ffffff; 
            padding: 20px; 
            border-radius: 8px; 
            text-align: center; 
            text-decoration: none; 
            display: block;
            border: 2px solid rgba(155, 176, 230, 0.3);
            font-family: 'Georgia', serif;
            box-shadow: 0 4px 12px rgba(107, 130, 196, 0.2);
        }
        
        .stat-box:hover { 
            background: linear-gradient(135deg, #6b82c4, #4a67a8);
        }
        
        .stat-number { 
            font-size: 24px; 
            font-weight: normal; 
        }
        
        .stat-label { 
            margin-top: 5px; 
            font-size: 14px; 
        }

        h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-family: 'Georgia', serif;
            font-weight: normal;
            font-size: 1.3em;
            border-bottom: 2px solid #9bb0e6;
            padding-bottom: 10px;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px; 
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(107, 130, 196, 0.1);
        }
        
        table th, table td { 
            padding: 12px; 
            border-bottom: 1px solid rgba(155, 176, 230, 0.3); 
            text-align: left; 
            font-family: 'Georgia', serif;
        }
        
        table th { 
            background: linear-gradient(to bottom, #9bb0e6, #6b82c4);
            color: #ffffff; 
            font-weight: normal;
        }

        table tr:hover {
            background: rgba(155, 176, 230, 0.1);
        }
        
        .user-info { 
            display: flex; 
            align-items: center; 
        }
        
        .user-avatar { 
            width: 32px; 
            height: 32px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, #9bb0e6, #6b82c4); 
            color: #ffffff; 
            text-align: center; 
            line-height: 32px; 
            margin-right: 10px; 
            font-weight: normal;
            border: 2px solid rgba(155, 176, 230, 0.5);
        }
        
        .btn { 
            padding: 6px 12px; 
            border-radius: 5px; 
            text-decoration: none; 
            color: white; 
            margin-right: 5px; 
            font-size: 12px;
            font-family: 'Georgia', serif;
            border: none;
            cursor: pointer;
        }
        
        .btn-approve { 
            background: linear-gradient(to bottom, #5cb85c, #449d44);
        }

        .btn-approve:hover {
            background: linear-gradient(to bottom, #449d44, #398439);
        }
        
        .btn-reject  { 
            background: linear-gradient(to bottom, #d9534f, #c9302c);
        }

        .btn-reject:hover {
            background: linear-gradient(to bottom, #c9302c, #ac2925);
        }
        
        .btn-delete  { 
            background: linear-gradient(to bottom, #777, #555);
        }

        .btn-delete:hover {
            background: linear-gradient(to bottom, #555, #333);
        }
        
        .status-pending { 
            color: #f0ad4e; 
            font-weight: normal;
            font-style: italic;
        }
        
        .status-approved { 
            color: #5cb85c; 
            font-weight: normal;
            font-style: italic;
        }
        
        .status-rejected { 
            color: #d9534f; 
            font-weight: normal;
            font-style: italic;
        }
        
        .message { 
            margin: 10px 0; 
            padding: 12px; 
            background: rgba(155, 176, 230, 0.2);
            border: 1px solid rgba(107, 130, 196, 0.3);
            border-radius: 8px;
            color: #2c3e50;
            font-family: 'Georgia', serif;
            text-align: center;
        }
        
        .no-data { 
            text-align: center; 
            padding: 20px; 
            color: #6c7b7d;
            font-style: italic;
            font-family: 'Georgia', serif;
        }

        /* Profile link styling */
        .profile-link {
            color: #4a67a8;
            text-decoration: none;
            font-weight: normal;
            font-family: 'Georgia', serif;
        }

        .profile-link:hover {
            color: #3b5494;
            text-decoration: underline;
        }

        /* Admin badge */
        .admin-badge {
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 12px;
            margin-left: 8px;
            font-weight: normal;
            display: inline-block;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .container {
                padding: 20px;
                margin: 10px;
            }

            table {
                font-size: 14px;
            }

            table th, table td {
                padding: 8px;
            }
        }

        @media (max-width: 480px) {
            .stats {
                grid-template-columns: 1fr;
            }

            .stat-box {
                padding: 15px;
            }

            .btn {
                padding: 4px 8px;
                font-size: 11px;
                margin-right: 3px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2><i class="fas fa-users-cog"></i> Member Request Management</h2>
        <div class="nav-links">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="message">
            <i class="fas fa-info-circle"></i> <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats">
        <a href="admin_panel.php?filter=all" class="stat-box">
            <div class="stat-number"><?php echo $total_requests; ?></div>
            <div class="stat-label"><i class="fas fa-users"></i> Total Members</div>
        </a>
        <a href="admin_panel.php?filter=pending" class="stat-box">
            <div class="stat-number"><?php echo $pending_requests; ?></div>
            <div class="stat-label"><i class="fas fa-clock"></i> Pending Requests</div>
        </a>
        <a href="admin_panel.php?filter=approved" class="stat-box">
            <div class="stat-number"><?php echo $approved_members; ?></div>
            <div class="stat-label"><i class="fas fa-check-circle"></i> Approved Members</div>
        </a>
        <a href="admin_panel.php?filter=rejected" class="stat-box">
            <div class="stat-number"><?php echo $rejected_requests; ?></div>
            <div class="stat-label"><i class="fas fa-times-circle"></i> Rejected Members</div>
        </a>
    </div>

    <!-- Table -->
    <h3><i class="fas fa-table"></i> <?php echo $section_title; ?></h3>
    <table>
        <tr>
            <th><i class="fas fa-user"></i> Applicant Info</th>
            <th><i class="fas fa-envelope"></i> Email</th>
            <th><i class="fas fa-user-tag"></i> Role</th>
            <th><i class="fas fa-info-circle"></i> Status</th>
            <th><i class="fas fa-calendar"></i> Request Date</th>
            <th><i class="fas fa-cog"></i> Actions</th>
        </tr>
        <?php 
        if ($users->num_rows > 0) {
            while($u = $users->fetch_assoc()) {
                $initials = strtoupper(substr($u['name'], 0, 1));
                echo "<tr>
                    <td>
                        <div class='user-info'>
                            <div class='user-avatar'>{$initials}</div>
                            <div>
                                <strong><a href='profile.php?id={$u['id']}' class='profile-link'>" . htmlspecialchars($u['name']) . "</a></strong>";
                
                // Add admin badge if user is admin
                if ($u['role'] === 'admin') {
                    echo "<span class='admin-badge'><i class='fas fa-crown'></i> ADMIN</span>";
                }
                
                echo "<br><small style='color: #6c7b7d;'>ID: {$u['id']}</small>
                            </div>
                        </div>
                    </td>
                    <td>" . htmlspecialchars($u['email']) . "</td>
                    <td>" . ucfirst(htmlspecialchars($u['role'])) . "</td>
                    <td><span class='status-{$u['status']}'>" . ucfirst($u['status']) . "</span></td>
                    <td>" . date('M j, Y g:i A', strtotime($u['created_at'])) . "</td>
                    <td>";

                // Only pending users get approve/reject buttons
                if ($u['status'] === 'pending') {
                    echo "<a class='btn btn-approve' href='?action=approve&user_id={$u['id']}'><i class='fas fa-check'></i> Approve</a>
                          <a class='btn btn-reject' href='?action=reject&user_id={$u['id']}'><i class='fas fa-times'></i> Reject</a>";
                }
                
                // Delete button is available for non-admin users only
                if ($u['role'] !== 'admin') {
                    echo "<a class='btn btn-delete' href='?action=delete&user_id={$u['id']}'><i class='fas fa-trash'></i> Delete</a>";
                } else {
                    echo "<span style='color: #6c7b7d; font-size: 12px; font-style: italic;'><i class='fas fa-shield-alt'></i> Protected</span>";
                }
                
                echo "</td>
                </tr>";
            }
        } else {
            echo "<tr><td colspan='6' class='no-data'><i class='fas fa-inbox'></i> No records found.</td></tr>";
        }
        ?>
    </table>
</div>
</body>
</html>