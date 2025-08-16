<?php
require_once 'session_check.php';
$user = getCurrentUser();

// Redirect admin users to admin panel
if ($user['role'] === 'admin') {
    header("Location: ADMINN.php");
    exit();
}

$conn = getDbConnection();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ProManage Dashboard</title>

  <!-- Google Font: Poppins -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    * {
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
      margin: 0;
      padding: 0;
    }

    body {
      display: flex;
      min-height: 100vh;
      background: #f4f7f9;
    }

    .sidebar {
      width: 250px;
      background-color: #06342d;
      color: white;
      padding: 2rem 1rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      position: fixed;
      top: 0;
      bottom: 0;
      left: 0;
    }

    .sidebar .logo {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 3rem;
    }

    .sidebar .logo i {
      font-size: 2rem;
      color: #1dd89c;
    }

    .sidebar .menu {
      width: 100%;
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    .sidebar .menu .menu-btn {
      background-color: transparent;
      color: white;
      border: none;
      padding: 0.75rem 1rem;
      text-align: left;
      border-radius: 8px;
      font-size: 1rem;
      display: flex;
      align-items: center;
      gap: 0.75rem;
      cursor: pointer;
      transition: background 0.3s ease;
      text-decoration: none;
    }

    .sidebar .menu .menu-btn i {
      font-size: 1.1rem;
      width: 20px;
      text-align: center;
    }

    .sidebar .menu .menu-btn:hover,
    .sidebar .menu .menu-btn.active {
      background-color: #1dd89c;
      color: #06342d;
    }

    .notification-badge {
      background: #dc3545;
      color: white;
      border-radius: 50%;
      padding: 2px 6px;
      font-size: 0.75rem;
      font-weight: bold;
      margin-left: 0.5rem;
      min-width: 18px;
      height: 18px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.1); }
      100% { transform: scale(1); }
    }

    .main {
      margin-left: 250px;
      flex: 1;
      padding: 2rem 4rem;
    }

    .main h1 {
      font-size: 2.2rem;
      margin-bottom: 2rem;
      color: #06342d;
    }

    .cards {
      display: flex;
      gap: 1.5rem;
      margin-bottom: 2.5rem;
      flex-wrap: wrap;
    }

    .card {
      flex: 1;
      min-width: 200px;
      background: white;
      padding: 1.5rem;
      border-radius: 16px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
      transition: 0.3s ease;
    }

    .card:hover {
      transform: translateY(-4px);
    }

    .card i {
      margin-right: 0.5rem;
    }

    .section {
      margin-bottom: 3rem;
    }

    .section h2 {
      font-size: 1.5rem;
      color: #333;
      margin-bottom: 1rem;
    }

    .project-list {
      width: 100%;
      border-collapse: collapse;
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    .project-list th,
    .project-list td {
      text-align: left;
      padding: 1rem;
      border-bottom: 1px solid #eee;
    }

    .project-list th {
      background: #f0f4f8;
    }

    .status {
      padding: 0.4rem 1rem;
      border-radius: 20px;
      font-size: 0.85rem;
      font-weight: bold;
      display: inline-block;
    }

    .completed {
      background-color: #28a745;
      color: white;
    }

    .pending {
      background-color: #fef3c7;
      color: #92400e;
    }

    .overdue {
      background-color: #fee2e2;
      color: #991b1b;
    }

    .gauge {
      max-width: 400px;
      margin: 2rem auto;
      background: white;
      padding: 2rem;
      border-radius: 16px;
      text-align: center;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    .gauge .value {
      font-size: 2.5rem;
      font-weight: bold;
      color: #e38b29;
    }

    .summary-stats {
      margin-top: 1rem;
      color: #333;
    }

    .time-box {
      margin-top: 2rem;
      font-size: 0.95rem;
      background: #e6fffa;
      padding: 1rem 1.5rem;
      border-radius: 12px;
      display: inline-block;
      color: #0f766e;
    }

    .time-box i {
      margin-right: 0.5rem;
    }

    .logout-btn {
      margin-top: 2rem;
      background-color: #1dd89c;
      color: #06342d;
      padding: 0.7rem 2rem;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: bold;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    .logout-btn:hover {
      background-color: #17c390;
    }

    .login-logs-section {
      margin-top: 2rem;
      background: white;
      padding: 1.5rem;
      border-radius: 12px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    .login-logs-section h3 {
      color: #06342d;
      margin-bottom: 1rem;
      font-size: 1.2rem;
    }

    .login-stats {
      display: flex;
      gap: 1rem;
      margin-bottom: 1.5rem;
      flex-wrap: wrap;
    }

    .stat-item {
      background: #f8f9fa;
      padding: 1rem;
      border-radius: 8px;
      text-align: center;
      flex: 1;
      min-width: 100px;
    }

    .stat-number {
      display: block;
      font-size: 1.5rem;
      font-weight: bold;
      color: #06342d;
    }

    .stat-label {
      font-size: 0.85rem;
      color: #666;
      margin-top: 0.25rem;
    }

    .login-logs-container {
      max-height: 300px;
      overflow-y: auto;
      border: 1px solid #e9ecef;
      border-radius: 8px;
    }

    .login-log-item {
      padding: 0.75rem 1rem;
      border-bottom: 1px solid #f1f3f4;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .login-log-item:last-child {
      border-bottom: none;
    }

    .login-log-item:hover {
      background-color: #f8f9fa;
    }

    .log-main-info {
      flex: 1;
    }

    .log-time {
      font-weight: 600;
      color: #06342d;
      font-size: 0.9rem;
    }

    .log-details {
      font-size: 0.8rem;
      color: #666;
      margin-top: 0.25rem;
    }

    .log-status {
      padding: 0.25rem 0.5rem;
      border-radius: 12px;
      font-size: 0.75rem;
      font-weight: bold;
    }

    .status-active {
      background-color: #d1fae5;
      color: #065f46;
    }

    .status-completed {
      background-color: #e0f2fe;
      color: #0369a1;
    }

    .device-icon {
      margin-right: 0.5rem;
      color: #666;
    }
  </style>
</head>

<body>
  <div class="sidebar">
    <div class="logo">
      <i class="fas fa-dragon"></i>
      PRO MANAGE
    </div>
    <div class="menu">
      <a href="dash.php" class="menu-btn active"><i class="fas fa-home"></i> Dashboard</a>
      <a href="PROJECT.php" class="menu-btn"><i class="fas fa-folder-open"></i> Projects</a>
      <a href="BOARDS.php" class="menu-btn"><i class="fas fa-clipboard-list"></i> Board</a>
      <a href="NOTIFICATION.php" class="menu-btn"><i class="fas fa-bell"></i> Notification <span class="notification-badge" style="display: none;"></span></a>
      <a href="PROFILE.php" class="menu-btn"><i class="fas fa-user"></i> Profile</a>
      <a href="Settings.php" class="menu-btn"><i class="fas fa-cog"></i> Setting</a>
    </div>
  </div>

  <div class="main">
    <h1>Dashboard</h1>

    <div class="cards">
      <div class="card">
        <strong><i class="fas fa-bell"></i> Notification</strong>
        <p><span id="unreadNotifications">0</span> Unread Notifications</p>
      </div>
      <div class="card">
        <strong><i class="fas fa-folder"></i> Project</strong>
        <p><span id="completedTasks">0</span> Project Last Update</p>
      </div>
      <div class="card">
        <strong><i class="fas fa-user-tie"></i> Client</strong>
        <p><span id="clientsWaiting">0</span> Client Waiting</p>
      </div>
    </div>

    <div class="section">
      <h2>Project Summary</h2>
      <table class="project-list">
        <tr>
          <th>Task</th>
          <th>Assigned To</th>
          <th>Due Date</th>
          <th>Status</th>
        </tr>
        <tbody id="projectSummaryTasks">
          <tr>
            <td colspan="4" style="text-align: center; color: #666; padding: 2rem;">Loading tasks...</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="section">
      <h2>Overall Progress</h2>
      <div class="gauge">
        <div class="value" id="overallPercentage">0%</div>
        <p>Completed</p>
        <div class="summary-stats">
          <p><span id="totalTasks">0</span> Total Tasks</p>
          <p><span id="completedTasksProgress">0</span> Completed | <span id="overdueTasksProgress">0</span> Overdue | <span id="pendingTasksProgress">0</span> Pending</p>
        </div>
      </div>

      <div class="time-box">
        <i class="fas fa-clock"></i> CURRENT SESSION: <strong><span id="currentSession">Loading...</span></strong>
      </div>

      <div class="login-logs-section">
        <h3>Recent Login Activity</h3>
        <div class="login-stats">
          <div class="stat-item">
            <span class="stat-number" id="totalLogins">0</span>
            <span class="stat-label">Total Logins</span>
          </div>
          <div class="stat-item">
            <span class="stat-number" id="todayLogins">0</span>
            <span class="stat-label">Today</span>
          </div>
          <div class="stat-item">
            <span class="stat-number" id="weekLogins">0</span>
            <span class="stat-label">This Week</span>
          </div>
        </div>
        <div class="login-logs-container">
          <div id="loginLogs">Loading login history...</div>
        </div>
      </div>

      <br />
      <a href="logout.php" class="logout-btn" style="text-decoration: none;"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
    </div>
  </div>

  <!-- Logout Protection Script -->
  <script src="logout_protection.js"></script>

  <script>
    // Sidebar active class toggle
    const buttons = document.querySelectorAll('.menu .menu-btn');
    buttons.forEach(button => {
      button.addEventListener('click', () => {
        buttons.forEach(btn => btn.classList.remove('active'));
        button.classList.add('active');
      });
    });
  </script>

  <!-- Event-Driven Notification System -->
  <script src="notification_event_driven.js"></script>

  <!-- Event-Driven Dashboard System -->
  <script src="dashboard_event_driven.js"></script>

</body>
</html>
