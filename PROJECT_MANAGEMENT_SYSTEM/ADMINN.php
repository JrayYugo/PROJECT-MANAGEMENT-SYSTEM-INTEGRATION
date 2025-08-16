<?php
require_once 'admin_session_check.php';
$current_admin = getCurrentAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Panel - ProManage</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; font-family: 'Poppins', sans-serif; margin: 0; padding: 0; }
    
    body { display: flex; min-height: 100vh; background: linear-gradient(135deg, #f4f7f9 0%, #e8f4f8 100%); }
    
    .sidebar {
      width: 250px; background: linear-gradient(145deg, #06342d, #0a4738); color: white; padding: 2rem 1rem;
      display: flex; flex-direction: column; align-items: center; position: fixed; top: 0; bottom: 0; left: 0;
      box-shadow: 4px 0 20px rgba(0,0,0,0.1);
    }
    
    .sidebar .logo { display: flex; align-items: center; gap: 0.75rem; font-size: 1.5rem; font-weight: 600; margin-bottom: 3rem; }
    .sidebar .logo i { font-size: 2rem; color: #1dd89c; }
    
    .sidebar .welcome-section {
      background: rgba(29,216,156,0.1); padding: 1.5rem; border-radius: 15px; margin-bottom: 2rem;
      text-align: center; width: 100%; border: 1px solid rgba(29,216,156,0.2);
    }
    .sidebar .welcome-section h2 { font-size: 1.2rem; margin-bottom: 0.5rem; color: #1dd89c; }
    .sidebar .welcome-section p { font-size: 0.9rem; color: #e0e0e0; }
    
    .main { margin-left: 250px; flex: 1; padding: 2rem 4rem; }
    .main h1 { font-size: 2.5rem; margin-bottom: 2rem; color: #06342d; text-shadow: 2px 2px 4px rgba(0,0,0,0.1); }
    
    .admin-header {
      background: linear-gradient(135deg, #fff, #f8f9fa); padding: 2rem; border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin-bottom: 2rem; border-left: 5px solid #1dd89c;
      display: flex; justify-content: space-between; align-items: center;
    }
    .admin-header h2 { color: #06342d; font-size: 1.8rem; }
    .admin-header .signout-btn {
      background: linear-gradient(135deg, #dc3545, #c82333); color: white; border: none;
      padding: 0.75rem 1.5rem; border-radius: 12px; font-weight: bold; cursor: pointer;
      transition: all 0.3s ease; font-size: 1rem;
    }
    .admin-header .signout-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(220,53,69,0.3); }
    
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
    .stat-card {
      background: linear-gradient(135deg, #fff, #f8f9fa); padding: 1.5rem; border-radius: 15px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.08); text-align: center; transition: transform 0.3s ease;
      position: relative; overflow: hidden;
    }
    .stat-card:hover { transform: translateY(-5px); }
    .stat-card::before {
      content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
      background: linear-gradient(90deg, #1dd89c, #17c390);
    }
    .stat-card h3 { font-size: 2rem; color: #1dd89c; margin-bottom: 0.5rem; }
    .stat-card p { color: #666; font-weight: 600; margin-bottom: 0.5rem; }
    .stat-card .stat-icon { font-size: 2.5rem; color: #1dd89c; opacity: 0.3; margin-bottom: 1rem; }
    
    .controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; gap: 1rem; }
    .search-container { position: relative; flex: 1; max-width: 400px; }
    .search-container input {
      width: 100%; padding: 0.75rem 1rem 0.75rem 3rem; border-radius: 25px; border: 2px solid #e0e0e0;
      font-size: 1rem; transition: all 0.3s ease; background: rgba(255,255,255,0.9);
    }
    .search-container input:focus { border-color: #1dd89c; outline: none; box-shadow: 0 0 0 3px rgba(29,216,156,0.1); }
    .search-container i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #888; }
    
    .filter-buttons { display: flex; gap: 0.5rem; }
    .filter-btn {
      padding: 0.5rem 1rem; border: 2px solid #1dd89c; background: transparent; color: #1dd89c;
      border-radius: 20px; cursor: pointer; transition: all 0.3s ease; font-weight: 600;
    }
    .filter-btn:hover, .filter-btn.active { background: #1dd89c; color: white; }
    
    .task-management {
      background: linear-gradient(135deg, #fff, #f8f9fa); padding: 2rem; border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin-bottom: 2rem; border-left: 5px solid #1dd89c;
    }
    .task-management h2 { font-size: 1.8rem; color: #06342d; margin-bottom: 1.5rem; }
    
    .task-item {
      background: rgba(255,255,255,0.7); padding: 1.5rem; border-radius: 15px; margin-bottom: 1rem;
      box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: all 0.3s ease; position: relative;
      border-left: 4px solid transparent;
    }
    .task-item:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
    .task-item.completed { border-left-color: #28a745; opacity: 0.8; }
    .task-item.pending { border-left-color: #1dd89c; }
    .task-item.overdue { border-left-color: #dc3545; }
    
    .task-header { display: flex; justify-content: between; align-items: flex-start; margin-bottom: 1rem; }
    .task-icon { font-size: 2rem; color: #1dd89c; margin-right: 1rem; flex-shrink: 0; }
    .task-details { flex: 1; }
    .task-details h3 { font-size: 1.2rem; color: #06342d; margin-bottom: 0.5rem; }
    .task-details p { color: #666; font-size: 0.9rem; line-height: 1.5; }
    
    .task-meta { display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 1rem; font-size: 0.85rem; }
    .task-meta span { display: flex; align-items: center; gap: 0.3rem; color: #666; }
    .task-meta i { color: #1dd89c; }
    
    .assignment-info {
      background: rgba(29,216,156,0.05); padding: 1rem; border-radius: 10px; margin-top: 1rem;
      border: 1px solid rgba(29,216,156,0.2);
    }
    .assignment-info h4 { color: #06342d; margin-bottom: 0.5rem; font-size: 0.95rem; }
    .assignment-info p { color: #666; font-size: 0.85rem; margin-bottom: 0.3rem; }
    
    .priority { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 15px; font-weight: 600; font-size: 0.8rem; }
    .priority.high { background: #ffebee; color: #c62828; }
    .priority.medium { background: #fff3e0; color: #ef6c00; }
    .priority.low { background: #e8f5e8; color: #2e7d32; }
    
    .status-badge { padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.8rem; font-weight: 600; }
    .status-badge.completed { background: #d4edda; color: #155724; }
    .status-badge.pending { background: #d1ecf1; color: #0c5460; }
    .status-badge.overdue { background: #f8d7da; color: #721c24; }
    
    .progress-container {
      margin-top: 1rem; background: #e0e0e0; border-radius: 10px; height: 8px;
      position: relative; overflow: hidden;
    }
    .progress-bar { background: linear-gradient(90deg, #1dd89c, #17c390); height: 100%; transition: width 0.4s ease; }
    .progress-text { margin-top: 0.5rem; font-size: 0.85rem; color: #06342d; font-weight: 600; }
    
    @media (max-width: 768px) {
      .sidebar { width: 200px; }
      .main { margin-left: 200px; padding: 1rem 2rem; }
      .stats { grid-template-columns: 1fr; }
      .controls { flex-direction: column; align-items: stretch; }
      .admin-header { flex-direction: column; gap: 1rem; text-align: center; }
    }
  </style>
</head>

<body>
  <div class="sidebar">
    <div class="logo">
      <i class="fas fa-dragon"></i>
      PRO MANAGE
    </div>
    
    <div class="welcome-section">
      <h2><i class="fas fa-user-shield"></i> Admin Panel</h2>
      <p>Welcome Back <?php echo htmlspecialchars($current_admin['name']); ?>!</p>
    </div>
  </div>

  <div class="main">
    <div class="admin-header">
      <h2><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h2>
      <button class="signout-btn" onclick="signOut()">
        <i class="fas fa-sign-out-alt"></i> Signout
      </button>
    </div>

    <div class="stats">
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <h3 id="totalUsers">0</h3>
        <p>Total Users</p>
      </div>
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-tasks"></i></div>
        <h3 id="totalTasks">0</h3>
        <p>Tasks Assigned</p>
      </div>
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <h3 id="completedTasks">0</h3>
        <p>Tasks Completed</p>
      </div>
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <h3 id="overdueTasks">0</h3>
        <p>Overdue Tasks</p>
      </div>
    </div>

    <div class="controls">
      <div class="search-container">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search tasks, users, or projects..." id="searchInput" />
      </div>
      <div class="filter-buttons">
        <button class="filter-btn active" data-filter="all">All Tasks</button>
        <button class="filter-btn" data-filter="pending">Pending</button>
        <button class="filter-btn" data-filter="completed">Completed</button>
        <button class="filter-btn" data-filter="overdue">Overdue</button>
      </div>
    </div>

    <div class="task-management">
      <h2><i class="fas fa-clipboard-list"></i> Task Management Overview</h2>
      <div id="tasksContainer">
        <!-- Tasks will be loaded dynamically -->
        <div class="loading-message" style="text-align: center; padding: 2rem; color: #666;">
          <i class="fas fa-spinner fa-spin"></i> Loading tasks...
        </div>
      </div>
    </div>
  </div>

  <script>
    let lastEventId = 0;
    let currentTasks = [];
    let currentFilter = 'all';

    // Search functionality
    document.getElementById('searchInput').addEventListener('input', (e) => {
      const query = e.target.value.toLowerCase();
      document.querySelectorAll('.task-item').forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(query) ? 'block' : 'none';
      });
    });

    // Filter functionality
    document.querySelectorAll('.filter-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        
        currentFilter = btn.dataset.filter;
        applyFilter();
      });
    });

    function applyFilter() {
      document.querySelectorAll('.task-item').forEach(item => {
        if (currentFilter === 'all' || item.dataset.status === currentFilter) {
          item.style.display = 'block';
        } else {
          item.style.display = 'none';
        }
      });
    }

    function signOut() {
      if (confirm('Are you sure you want to sign out?')) {
        window.location.href = 'logout.php';
      }
    }

    // Load admin statistics
    async function loadAdminStats() {
      try {
        const response = await fetch('get_admin_stats.php');
        const data = await response.json();
        
        if (data.success) {
          document.getElementById('totalUsers').textContent = data.stats.total_users;
          document.getElementById('totalTasks').textContent = data.stats.total_tasks;
          document.getElementById('completedTasks').textContent = data.stats.completed_tasks;
          document.getElementById('overdueTasks').textContent = data.stats.overdue_tasks;
        }
      } catch (error) {
        console.error('Error loading admin stats:', error);
      }
    }

    // Load admin tasks
    async function loadAdminTasks() {
      try {
        const response = await fetch('get_admin_tasks.php');
        const data = await response.json();
        
        if (data.success) {
          currentTasks = data.tasks;
          renderTasks();
        }
      } catch (error) {
        console.error('Error loading admin tasks:', error);
      }
    }

    // Render tasks in the UI
    function renderTasks() {
      const container = document.getElementById('tasksContainer');
      
      if (currentTasks.length === 0) {
        container.innerHTML = '<div class="no-tasks" style="text-align: center; padding: 2rem; color: #666;"><i class="fas fa-clipboard"></i> No tasks found.</div>';
        return;
      }

      container.innerHTML = currentTasks.map(task => {
        const priorityClass = task.priority.toLowerCase();
        const statusClass = task.status;
        const dueDate = task.due_date ? new Date(task.due_date).toLocaleDateString() : 'No due date';
        const createdDate = new Date(task.created_at).toLocaleDateString();
        
        return `
          <div class="task-item ${statusClass}" data-status="${statusClass}">
            <div class="task-header">
              <div class="task-icon"><i class="fas fa-tasks"></i></div>
              <div class="task-details">
                <h3>${task.title}</h3>
                <span class="priority ${priorityClass}">${task.priority} Priority</span>
                <span class="status-badge ${statusClass}">${task.status.charAt(0).toUpperCase() + task.status.slice(1)}</span>
                <p>${task.description}</p>
                <div class="task-meta">
                  <span><i class="fas fa-calendar"></i> Due: ${dueDate}</span>
                  <span><i class="fas fa-clock"></i> Created: ${createdDate}</span>
                </div>
                <div class="assignment-info">
                  <h4><i class="fas fa-user-cog"></i> Assignment Details</h4>
                  <p><strong>Assigned To:</strong> ${task.assigned_to} (${task.assigned_username || 'N/A'})</p>
                  <p><strong>Created By:</strong> ${task.created_by} (${task.creator_username || 'N/A'})</p>
                </div>
                <div class="progress-container">
                  <div class="progress-bar" style="width: ${task.progress}%;"></div>
                </div>
                <span class="progress-text">${task.progress}% Complete</span>
              </div>
            </div>
          </div>
        `;
      }).join('');
      
      applyFilter();
    }

    // Event-driven updates
    async function checkForUpdates() {
      try {
        const response = await fetch(`get_admin_task_events.php?last_event_id=${lastEventId}`);
        const data = await response.json();
        
        if (data.success && data.events.length > 0) {
          // Update last event ID
          lastEventId = Math.max(...data.events.map(e => e.id));
          
          // Reload stats and tasks when events occur
          await loadAdminStats();
          await loadAdminTasks();
        }
      } catch (error) {
        console.error('Error checking for updates:', error);
      }
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', async () => {
      await loadAdminStats();
      await loadAdminTasks();
      
      // Start event-driven updates
      setInterval(checkForUpdates, 2000); // Check every 2 seconds
    });
  </script>
</body>
</html>
