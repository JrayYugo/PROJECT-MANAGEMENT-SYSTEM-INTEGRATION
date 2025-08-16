<?php
require_once 'session_check.php';
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ProManage Dashboard</title>

  <!-- Google Font: Poppins -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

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
      background: #f9f9f9;
    }

    .sidebar {
      width: 260px;
      background-color: #06342d;
      color: white;
      padding: 2rem 1rem;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .sidebar .logo {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 3rem;
      user-select: none;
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

    .sidebar .menu a {
      background-color: #ffffff11;
      color: white;
      text-decoration: none;
      padding: 0.75rem 1rem;
      border-radius: 12px;
      font-size: 1rem;
      display: flex;
      align-items: center;
      gap: 0.75rem;
      cursor: pointer;
      transition: background-color 0.3s;
      width: 100%;
    }

    .sidebar .menu a i {
      font-size: 1.2rem;
      width: 20px;
      text-align: center;
    }

    .sidebar .menu a.active,
    .sidebar .menu a:hover {
      background-color: #1dd89c;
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
      flex: 1;
      padding: 2rem;
      background-color: #fff;
    }

    .main h1 {
      font-size: 2rem;
      margin-bottom: 1.5rem;
      color: #06342d;
    }

    .section {
      margin-bottom: 2rem;
    }

    .section h2 {
      font-size: 1.25rem;
      color: #333;
      margin-bottom: 0.5rem;
    }

    .project-list {
      border-collapse: collapse;
      width: 100%;
      margin-bottom: 2rem;
    }

    .project-list th, .project-list td {
      text-align: left;
      padding: 0.75rem 1rem;
      border-bottom: 1px solid #eee;
    }

    .project-list th:nth-child(1), .project-list td:nth-child(1) {
      width: 35%;
    }

    .project-list th:nth-child(2), .project-list td:nth-child(2) {
      width: 25%;
    }

    .project-list th:nth-child(3), .project-list td:nth-child(3) {
      width: 20%;
    }

    .project-list th:nth-child(4), .project-list td:nth-child(4) {
      width: 20%;
    }

    .status {
      display: inline-block;
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.9rem;
      font-weight: bold;
      text-align: center;
    }

    .status.completed {
      background-color: #d1fae5;
      color: #065f46;
      border: 1px solid #28a745;
    }

    .status.delayed {
      background-color: #e8f5e8;
      color: #0a4738;
      border: 1px solid #1dd89c;
    }

    .status.risk {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #dc3545;
    }

    .project-list th {
      background-color: #f8f9fa;
      font-weight: 600;
      color: #06342d;
    }

    .project-list tr:hover {
      background-color: #f8f9fa;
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
      <a href="dash.php"><i class="fas fa-home"></i> Dashboard</a>
      <a href="PROJECT.php" class="active"><i class="fas fa-folder-open"></i> Projects</a>
      <a href="BOARDS.php"><i class="fas fa-clipboard-list"></i> Board</a>
      <a href="NOTIFICATION.php"><i class="fas fa-bell"></i> Notification <span class="notification-badge" style="display: none;"></span></a>
      <a href="PROFILE.php"><i class="fas fa-user"></i> Profile</a>
      <a href="Settings.php"><i class="fas fa-cog"></i> Setting</a>
    </div>
  </div>

  <div class="main">
    <h1>PROJECTS</h1>

    <!-- TODAY -->
    <div class="section">
      <h2>Today</h2>
      <table class="project-list">
        <tr>
          <th>Task</th>
          <th>Assigned From</th>
          <th>Due Date</th>
          <th>Status</th>
        </tr>
        <tbody id="todayTasks">
          <tr>
            <td colspan="4" style="text-align: center; color: #666; padding: 2rem;">Loading tasks...</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- THIS WEEK -->
    <div class="section">
      <h2>This Week</h2>
      <table class="project-list">
        <tr>
          <th>Task</th>
          <th>Assigned From</th>
          <th>Due Date</th>
          <th>Status</th>
        </tr>
        <tbody id="thisWeekTasks">
          <tr>
            <td colspan="4" style="text-align: center; color: #666; padding: 2rem;">Loading tasks...</td>
          </tr>
        </tbody>
      </table>
    </div>


  </div>

  <!-- Project Tasks JavaScript -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      loadProjectTasks();
    });

    function loadProjectTasks() {
      fetch('get_project_tasks.php')
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            displayTasks(data.today_tasks, 'todayTasks');
            displayTasks(data.week_tasks, 'thisWeekTasks');
          } else {
            console.error('Failed to load project tasks:', data.error);
            showError('todayTasks');
            showError('thisWeekTasks');
          }
        })
        .catch(error => {
          console.error('Error loading project tasks:', error);
          showError('todayTasks');
          showError('thisWeekTasks');
        });
    }

    function displayTasks(tasks, containerId) {
      const container = document.getElementById(containerId);

      if (tasks.length === 0) {
        const emptyMessage = containerId === 'todayTasks'
          ? 'No tasks due today'
          : 'No tasks due this week';
        container.innerHTML = `<tr><td colspan="4" style="text-align: center; color: #666; padding: 2rem; font-style: italic;">${emptyMessage}</td></tr>`;
        return;
      }

      let html = '';
      tasks.forEach(task => {
        const statusClass = getStatusClass(task.status, task.is_overdue);
        const statusText = getStatusText(task.status, task.is_overdue);
        const assignmentInfo = getAssignmentInfo(task);

        html += `
          <tr>
            <td>${escapeHtml(task.title)}</td>
            <td>${assignmentInfo}</td>
            <td>${formatDate(task.due_date)}</td>
            <td><span class="status ${statusClass}">${statusText}</span></td>
          </tr>
        `;
      });

      container.innerHTML = html;
    }

    function getStatusClass(status, isOverdue) {
      if (isOverdue && status !== 'completed') {
        return 'risk';
      }

      switch (status) {
        case 'completed':
          return 'completed';
        case 'in_progress':
        case 'accepted':
          return 'delayed';
        case 'pending':
        default:
          return 'delayed';
      }
    }

    function getStatusText(status, isOverdue) {
      if (isOverdue && status !== 'completed') {
        return 'Overdue';
      }

      switch (status) {
        case 'completed':
          return 'Completed';
        case 'in_progress':
          return 'In Progress';
        case 'accepted':
          return 'Accepted';
        case 'pending':
        default:
          return 'Pending';
      }
    }

    function getAssignmentInfo(task) {
      // Only showing tasks assigned TO the current user, so always show who assigned it
      return `From: ${escapeHtml(task.creator_name)}`;
    }

    function formatDate(dateString) {
      const date = new Date(dateString);
      return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      });
    }

    function escapeHtml(text) {
      const div = document.createElement('div');
      div.textContent = text;
      return div.innerHTML;
    }

    function showError(containerId) {
      const container = document.getElementById(containerId);
      container.innerHTML = '<tr><td colspan="4" style="text-align: center; color: #dc3545; padding: 2rem;">Error loading tasks</td></tr>';
    }
  </script>

  <!-- Event-Driven Notification System -->
  <script src="notification_event_driven.js"></script>

  <!-- Event-Driven Task System -->
  <script src="task_event_driven.js"></script>

  <!-- Logout Protection Script -->
  <script src="logout_protection.js"></script>
</body>
</html>
