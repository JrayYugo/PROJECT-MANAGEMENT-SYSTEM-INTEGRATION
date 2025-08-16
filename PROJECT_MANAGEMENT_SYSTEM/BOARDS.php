<?php
require_once 'session_check.php';
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Board - ProManage</title>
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
    
    .sidebar .menu { width: 100%; display: flex; flex-direction: column; gap: 1rem; }
    .sidebar .menu a {
      background: transparent; color: white; padding: 0.75rem 1rem; text-align: left; border-radius: 12px;
      font-size: 1rem; display: flex; align-items: center; gap: 0.75rem; text-decoration: none;
      transition: all 0.3s ease; position: relative; overflow: hidden;
    }
    .sidebar .menu a::before {
      content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%;
      background: linear-gradient(90deg, transparent, rgba(29,216,156,0.1), transparent);
      transition: left 0.5s;
    }
    .sidebar .menu a:hover::before { left: 100%; }
    .sidebar .menu a i { font-size: 1.1rem; width: 20px; text-align: center; }
    .sidebar .menu a:hover, .sidebar .menu a.active {
      background: linear-gradient(135deg, #1dd89c, #17c390); color: #06342d; transform: translateX(5px);
    }
    
    .main { margin-left: 250px; flex: 1; padding: 2rem 4rem; }
    .main h1 { font-size: 2.5rem; margin-bottom: 2rem; color: #06342d; text-shadow: 2px 2px 4px rgba(0,0,0,0.1); }
    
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
    
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
    .stat-card {
      background: linear-gradient(135deg, #fff, #f8f9fa); padding: 1rem; border-radius: 15px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.08); text-align: center; transition: all 0.3s ease;
      position: relative; overflow: hidden;
    }
    .stat-card:hover { transform: translateY(-5px); box-shadow: 0 12px 35px rgba(0,0,0,0.12); }
    .stat-card h3 { font-size: 2rem; margin-bottom: 0.5rem; font-weight: 700; }
    .stat-card p { color: #666; font-weight: 600; }

    /* Stat card icons */
    .stat-icon { font-size: 1.5rem; margin-bottom: 0.75rem; opacity: 0.8; }

    /* Add subtle colored borders to match the status colors */
    .stat-card:nth-child(1) { border-top: 4px solid #1dd89c; } /* Total - Primary green */
    .stat-card:nth-child(2) { border-top: 4px solid #28a745; } /* Completed - Success green */
    .stat-card:nth-child(3) { border-top: 4px solid #1dd89c; } /* Pending - Primary green */
    .stat-card:nth-child(4) { border-top: 4px solid #dc3545; } /* Overdue - Danger red */
    
    .create-task-form {
      background: linear-gradient(135deg, #fff, #f8f9fa); padding: 2rem; border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin-bottom: 2rem; max-width: 800px;
      margin-left: auto; margin-right: auto; border: 1px solid rgba(29,216,156,0.1);
    }
    .create-task-form h2 { margin-bottom: 1.5rem; color: #06342d; font-size: 1.8rem; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
    .form-group { margin-bottom: 1rem; }
    .create-task-form label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: #06342d; }
    .create-task-form input, .create-task-form textarea, .create-task-form select {
      width: 100%; padding: 0.75rem 1rem; border-radius: 12px; border: 2px solid #e0e0e0;
      font-family: 'Poppins', sans-serif; font-size: 1rem; transition: all 0.3s ease;
    }
    .create-task-form input:focus, .create-task-form textarea:focus, .create-task-form select:focus {
      border-color: #1dd89c; outline: none; box-shadow: 0 0 0 3px rgba(29,216,156,0.1);
    }
    .create-task-form button {
      background: linear-gradient(135deg, #1dd89c, #17c390); color: white; border: none;
      padding: 1rem 2rem; border-radius: 12px; font-weight: bold; cursor: pointer;
      transition: all 0.3s ease; font-size: 1rem; width: 100%;
    }
    .create-task-form button:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(29,216,156,0.3); }
    
    .section h2 { font-size: 1.8rem; color: #06342d; margin-bottom: 1.5rem; }
    
    .project-box {
      background: linear-gradient(135deg, #fff, #f8f9fa); padding: 2rem; border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.08); position: relative; margin-bottom: 2rem;
      transition: all 0.3s ease; border-left: 5px solid #1dd89c;
    }
    .project-box:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.12); }
    
    .project-header { display: flex; align-items: flex-start; gap: 1rem; margin-bottom: 1rem; }
    .project-icon { font-size: 2.5rem; color: #1dd89c; flex-shrink: 0; }
    .project-details h3 { font-size: 1.4rem; color: #06342d; margin: 0; }
    .project-details p { color: #555; font-size: 1rem; line-height: 1.6; margin-top: 0.5rem; }
    
    .task-actions { position: absolute; top: 1.5rem; right: 1.5rem; display: flex; gap: 0.5rem; }
    .task-btn {
      padding: 0.5rem 1rem; border: none; border-radius: 8px; cursor: pointer;
      font-weight: 600; transition: all 0.3s ease; font-size: 0.9rem;
    }
    .files-btn { background: #007bff; color: white; }
    .done-btn { background: #28a745; color: white; }
    .send-btn { background: #17a2b8; color: white; }
    .delete-btn { background: #dc3545; color: white; }
    .task-btn:hover { transform: translateY(-2px); }

    /* Disabled button styles */
    .task-btn.disabled {
      background: #e0e0e0 !important;
      color: #999 !important;
      cursor: not-allowed !important;
      opacity: 0.6;
    }
    .task-btn.disabled:hover {
      transform: none !important;
    }

    /* Send button initially hidden */
    .send-btn.hidden {
      display: none;
    }
    
    .deadline { margin-top: 1rem; font-weight: bold; color: #444; }
    .priority { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 15px; font-weight: 600; font-size: 0.8rem; margin-top: 0.5rem; }
    .priority.high { background: #ffebee; color: #c62828; }
    .priority.medium { background: #fff3e0; color: #ef6c00; }
    .priority.low { background: #e8f5e8; color: #2e7d32; }
    
    .progress-container {
      margin-top: 1rem; background: #e0e0e0; border-radius: 10px; height: 12px;
      position: relative; overflow: hidden;
    }
    .progress-bar { background: linear-gradient(90deg, #1dd89c, #17c390); height: 100%; transition: width 0.4s ease; }
    .progress-text { margin-top: 0.5rem; font-size: 0.9rem; color: #06342d; font-weight: 600; }
    
    /* File attachment styles */
    .file-attachments {
      margin-top: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 10px;
      border: 2px dashed #dee2e6; transition: all 0.3s ease;
    }
    
    .file-list {
      display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;
    }
    
    .file-item {
      background: #e7f3ff; color: #0066cc; padding: 0.25rem 0.5rem; border-radius: 15px;
      font-size: 0.85rem; display: flex; align-items: center; gap: 0.25rem;
      transition: all 0.3s ease;
    }
    
    .file-item:hover { background: #cce7ff; }
    
    .file-item i { font-size: 0.8rem; }
    
    .file-count {
      color: #666; font-size: 0.9rem; font-weight: 600;
      display: flex; align-items: center; gap: 0.5rem;
    }
    
    .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
    .modal-content {
      background: white; margin: 5% auto; padding: 2rem; width: 80%; max-width: 600px;
      border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    }
    .close { color: #aaa; float: right; font-size: 2rem; font-weight: bold; cursor: pointer; }
    .close:hover { color: #000; }
    
    /* File upload modal styles */
    .file-upload-area {
      border: 3px dashed #1dd89c; border-radius: 15px; padding: 2rem; text-align: center;
      background: linear-gradient(135deg, #f0fdf9, #ecfdf5); transition: all 0.3s ease;
      margin-bottom: 1rem;
    }
    
    .file-upload-area.dragover {
      background: linear-gradient(135deg, #ecfdf5, #d1fae5);
      border-color: #16a085; transform: scale(1.02);
    }
    
    .file-upload-area i { font-size: 3rem; color: #1dd89c; margin-bottom: 1rem; }
    
    .file-upload-area p { color: #06342d; font-size: 1.1rem; margin-bottom: 0.5rem; }
    
    .file-upload-area small { color: #666; }
    
    .file-input {
      display: none;
    }
    
    .upload-btn {
      background: linear-gradient(135deg, #1dd89c, #17c390); color: white; border: none;
      padding: 0.75rem 1.5rem; border-radius: 10px; font-weight: 600; cursor: pointer;
      transition: all 0.3s ease; margin-top: 1rem; font-size: 1rem;
    }
    
    .upload-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(29,216,156,0.3); }
    
    .selected-files {
      margin-top: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 10px;
    }
    
    .selected-file {
      display: flex; justify-content: space-between; align-items: center; padding: 0.5rem;
      background: white; border-radius: 8px; margin-bottom: 0.5rem; box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    
    .file-info { display: flex; align-items: center; gap: 0.5rem; }
    
    .file-info i { color: #007bff; }
    
    .remove-file { background: #dc3545; color: white; border: none; border-radius: 50%;
      width: 25px; height: 25px; cursor: pointer; transition: all 0.3s ease; }
    
    .remove-file:hover { background: #c82333; transform: scale(1.1); }
    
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

    @media (max-width: 768px) {
      .form-row { grid-template-columns: 1fr; }
      .controls { flex-direction: column; align-items: stretch; }
      .stats { grid-template-columns: 1fr; }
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
      <a href="PROJECT.php"><i class="fas fa-folder-open"></i> Projects</a>
      <a href="BOARDS.php" class="active"><i class="fas fa-clipboard-list"></i> Board</a>
      <a href="NOTIFICATION.php"><i class="fas fa-bell"></i> Notification <span class="notification-badge" style="display: none;"></span></a>
      <a href="PROFILE.php"><i class="fas fa-user"></i> Profile</a>
      <a href="Settings.php"><i class="fas fa-cog"></i> Setting</a>
    </div>
  </div>

  <div class="main">
    <h1>Task Board</h1>

    <div class="stats">
      <div class="stat-card">
        <div class="stat-icon" style="color: #1dd89c;"><i class="fas fa-tasks"></i></div>
        <h3 id="totalTasks" style="color: #1dd89c;">2</h3>
        <p>Total Tasks</p>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="color: #28a745;"><i class="fas fa-check-circle"></i></div>
        <h3 id="completedTasks" style="color: #28a745;">0</h3>
        <p>Completed</p>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="color: #1dd89c;"><i class="fas fa-clock"></i></div>
        <h3 id="pendingTasks" style="color: #1dd89c;">2</h3>
        <p>Pending</p>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="color: #dc3545;"><i class="fas fa-exclamation-triangle"></i></div>
        <h3 id="overdue" style="color: #dc3545;">0</h3>
        <p>Overdue</p>
      </div>
    </div>

    <form class="create-task-form" id="createTaskForm">
      <h2><i class="fas fa-plus-circle"></i> Create New Task</h2>
      <div class="form-row">
        <div class="form-group">
          <label for="taskTitle">Task Title</label>
          <input type="text" id="taskTitle" required placeholder="Enter task title" />
        </div>
        <div class="form-group">
          <label for="assignedUser">Assign to User</label>
          <select id="assignedUser" required>
            <option value="">Select a user...</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="deadline">Deadline</label>
          <input type="date" id="deadline" required />
          <small style="color: #666; font-size: 0.85rem; margin-top: 0.25rem; display: block;">
            <i class="fas fa-info-circle"></i> Deadline must be today or a future date
          </small>
        </div>
        <div class="form-group">
          <label for="priority">Priority</label>
          <select id="priority" required>
            <option value="low">Low</option>
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label for="taskInfo">Task Description</label>
        <textarea id="taskInfo" rows="4" required placeholder="Enter detailed task description"></textarea>
      </div>
      <button type="submit"><i class="fas fa-plus"></i> Create Task</button>
    </form>

    <div class="controls">
      <div class="search-container">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search tasks..." id="searchInput" />
      </div>
      <div class="filter-buttons">
        <button class="filter-btn active" data-filter="all">All</button>
        <button class="filter-btn" data-filter="pending">Pending</button>
        <button class="filter-btn" data-filter="completed">Completed</button>
        <button class="filter-btn" data-filter="overdue">Overdue</button>
      </div>
    </div>

    <div class="section" id="projectsSection">
      <h2><i class="fas fa-tasks"></i> Active Tasks</h2>
      <div id="tasksContainer">
        <!-- Tasks will be loaded here dynamically -->
      </div>
    </div>
  </div>

  <!-- File Upload Modal -->
  <div id="filesModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeFilesModal()">&times;</span>
      <h2><i class="fas fa-paperclip"></i> Manage Task Files</h2>
      
      <div class="file-upload-area" id="fileDropZone">
        <i class="fas fa-cloud-upload-alt"></i>
        <p>Drag and drop files here or click to browse</p>
        <small>Supported formats: PDF, DOC, DOCX, JPG, PNG, ZIP (Max 10MB per file)</small>
        <input type="file" id="fileInput" class="file-input" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip,.txt,.xlsx,.xls">
        <button type="button" class="upload-btn" onclick="document.getElementById('fileInput').click()">
          <i class="fas fa-folder-open"></i> Browse Files
        </button>
      </div>
      
      <div id="selectedFiles" class="selected-files" style="display: none;">
        <h4>Selected Files:</h4>
        <div id="filesList"></div>
        <button type="button" class="upload-btn" onclick="uploadFiles()">
          <i class="fas fa-upload"></i> Upload Files
        </button>
      </div>
      
      <div id="existingFiles" class="existing-files">
        <h4>Existing Files:</h4>
        <div id="existingFilesList"></div>
      </div>
    </div>
  </div>

  <script>
    let tasks = [];
    let currentTaskId = null;
    let selectedFiles = [];
    
    // Initialize
    document.addEventListener('DOMContentLoaded', () => {
      checkUserProfile();
      loadUsers();
      loadTasks();

      // Set minimum date to today for deadline input
      setMinimumDate();

      // Add status legend
      addStatusLegend();

      // Setup file upload drag and drop
      setupFileUpload();
    });

    // Setup file upload functionality
    function setupFileUpload() {
      const dropZone = document.getElementById('fileDropZone');
      const fileInput = document.getElementById('fileInput');

      // Drag and drop events
      dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('dragover');
      });

      dropZone.addEventListener('dragleave', (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
      });

      dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        const files = e.dataTransfer.files;
        handleFileSelection(files);
      });

      // File input change event
      fileInput.addEventListener('change', (e) => {
        handleFileSelection(e.target.files);
      });
    }

    // Handle file selection
    function handleFileSelection(files) {
      selectedFiles = Array.from(files);
      displaySelectedFiles();
    }

    // Display selected files
    function displaySelectedFiles() {
      const selectedFilesDiv = document.getElementById('selectedFiles');
      const filesList = document.getElementById('filesList');
      
      if (selectedFiles.length === 0) {
        selectedFilesDiv.style.display = 'none';
        return;
      }

      selectedFilesDiv.style.display = 'block';
      filesList.innerHTML = '';

      selectedFiles.forEach((file, index) => {
        const fileDiv = document.createElement('div');
        fileDiv.className = 'selected-file';
        fileDiv.innerHTML = `
          <div class="file-info">
            <i class="fas ${getFileIcon(file.name)}"></i>
            <span>${file.name} (${formatFileSize(file.size)})</span>
          </div>
          <button class="remove-file" onclick="removeSelectedFile(${index})">
            <i class="fas fa-times"></i>
          </button>
        `;
        filesList.appendChild(fileDiv);
      });
    }

    // Remove selected file
    function removeSelectedFile(index) {
      selectedFiles.splice(index, 1);
      displaySelectedFiles();
    }

    // Upload files
    function uploadFiles() {
      if (!currentTaskId || selectedFiles.length === 0) {
        alert('Please select files to upload.');
        return;
      }

      const formData = new FormData();
      formData.append('task_id', currentTaskId);
      
      selectedFiles.forEach((file, index) => {
        formData.append(`files[]`, file);
      });

      fetch('upload_task_files.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('Files uploaded successfully!');
          selectedFiles = [];
          document.getElementById('fileInput').value = '';
          displaySelectedFiles();
          loadTaskFiles(currentTaskId);
          loadTasks(); // Reload tasks to update file counts and show send button
        } else {
          alert('Error uploading files: ' + data.error);
        }
      })
      .catch(error => {
        console.error('Error uploading files:', error);
        alert('Error uploading files. Please try again.');
      });
    }

    // Load task files
    function loadTaskFiles(taskId) {
      fetch(`get_task_files.php?task_id=${taskId}`)
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            displayExistingFiles(data.files);
          }
        })
        .catch(error => {
          console.error('Error loading task files:', error);
        });
    }

    // Display existing files
    function displayExistingFiles(files) {
      const existingFilesList = document.getElementById('existingFilesList');
      
      if (files.length === 0) {
        existingFilesList.innerHTML = '<p style="color: #666; text-align: center; padding: 1rem;">No files uploaded yet.</p>';
        return;
      }

      existingFilesList.innerHTML = '';
      files.forEach(file => {
        const fileDiv = document.createElement('div');
        fileDiv.className = 'selected-file';
        fileDiv.innerHTML = `
          <div class="file-info">
            <i class="fas ${getFileIcon(file.original_name)}"></i>
            <span>${file.original_name} (${formatFileSize(file.file_size)})</span>
          </div>
          <div style="display: flex; gap: 0.5rem;">
            <button class="upload-btn" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;" onclick="downloadFile(${file.id})">
              <i class="fas fa-download"></i>
            </button>
            <button class="remove-file" onclick="deleteTaskFile(${file.id})">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        `;
        existingFilesList.appendChild(fileDiv);
      });
    }

    // Download file
    function downloadFile(fileId) {
      window.open(`download_task_file.php?file_id=${fileId}`, '_blank');
    }

    // Delete task file
    function deleteTaskFile(fileId) {
      if (confirm('Are you sure you want to delete this file?')) {
        const formData = new FormData();
        formData.append('file_id', fileId);

        fetch('delete_task_file.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            loadTaskFiles(currentTaskId);
            loadTasks(); // Reload tasks to update file counts and send button visibility
          } else {
            alert('Error deleting file: ' + data.error);
          }
        })
        .catch(error => {
          console.error('Error deleting file:', error);
          alert('Error deleting file. Please try again.');
        });
      }
    }

    // Get file icon based on extension
    function getFileIcon(filename) {
      const ext = filename.split('.').pop().toLowerCase();
      switch (ext) {
        case 'pdf': return 'fa-file-pdf';
        case 'doc':
        case 'docx': return 'fa-file-word';
        case 'xls':
        case 'xlsx': return 'fa-file-excel';
        case 'jpg':
        case 'jpeg':
        case 'png': return 'fa-file-image';
        case 'zip':
        case 'rar': return 'fa-file-archive';
        case 'txt': return 'fa-file-alt';
        default: return 'fa-file';
      }
    }

    // Format file size
    function formatFileSize(bytes) {
      if (bytes === 0) return '0 Bytes';
      const k = 1024;
      const sizes = ['Bytes', 'KB', 'MB', 'GB'];
      const i = Math.floor(Math.log(bytes) / Math.log(k));
      return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    // Open files modal
    function openFilesModal(taskId) {
      currentTaskId = taskId;
      document.getElementById('filesModal').style.display = 'block';
      loadTaskFiles(taskId);
      
      // Clear previous selections
      selectedFiles = [];
      document.getElementById('fileInput').value = '';
      displaySelectedFiles();
    }

    // Close files modal
    function closeFilesModal() {
      document.getElementById('filesModal').style.display = 'none';
      currentTaskId = null;
      selectedFiles = [];
    }

    // Send task files to assigned user
    function sendTask(btn) {
      const box = btn.closest('.project-box');
      const taskId = box.dataset.taskId;

      if (!taskId) {
        alert('Task ID not found');
        return;
      }

      if (confirm('Are you sure you want to send this task? This action will notify the assigned user that the task is ready for review.')) {
        const formData = new FormData();
        formData.append('task_id', taskId);
        formData.append('action', 'send_task');

        fetch('update_task.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert('Task sent successfully! The assigned user will be notified.');
            loadTasks(); // Reload tasks to reflect changes
          } else {
            alert('Error sending task: ' + data.error);
          }
        })
        .catch(error => {
          console.error('Error sending task:', error);
          alert('Error sending task. Please try again.');
        });
      }
    }

    // Check if current user has complete profile
    function checkUserProfile() {
      fetch('check_user_profile.php')
        .then(response => response.json())
        .then(data => {
          if (!data.success || !data.has_complete_profile) {
            // Disable task creation form and show warning
            const form = document.getElementById('createTaskForm');
            const formElements = form.querySelectorAll('input, select, textarea, button');

            formElements.forEach(element => {
              element.disabled = true;
            });

            // Add warning message
            const warningDiv = document.createElement('div');
            warningDiv.className = 'profile-warning';
            warningDiv.innerHTML = `
              <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 10px; padding: 1rem; margin-bottom: 1rem; color: #856404;">
                <i class="fas fa-exclamation-triangle" style="color: #f39c12; margin-right: 0.5rem;"></i>
                <strong>Profile Incomplete:</strong> You must complete your profile (first name and last name) before creating tasks.
                <a href="PROFILE.php" style="color: #1dd89c; text-decoration: none; font-weight: bold;">
                  <i class="fas fa-user-edit"></i> Update Profile
                </a>
              </div>
            `;

            form.parentNode.insertBefore(warningDiv, form);
          }
        })
        .catch(error => {
          console.error('Error checking user profile:', error);
        });
    }

    // Set minimum date to today
    function setMinimumDate() {
      const today = new Date();
      const todayString = today.toISOString().split('T')[0];
      const deadlineInput = document.getElementById('deadline');
      deadlineInput.min = todayString;

      // Add event listener for real-time validation
      deadlineInput.addEventListener('change', function() {
        const selectedDate = new Date(this.value);
        const todayDate = new Date();
        todayDate.setHours(0, 0, 0, 0);

        if (selectedDate < todayDate) {
          this.style.borderColor = '#dc3545';
          this.style.boxShadow = '0 0 0 3px rgba(220, 53, 69, 0.1)';

          // Show error message
          let errorMsg = this.parentNode.querySelector('.date-error');
          if (!errorMsg) {
            errorMsg = document.createElement('small');
            errorMsg.className = 'date-error';
            errorMsg.style.cssText = 'color: #dc3545; font-size: 0.85rem; margin-top: 0.25rem; display: block;';
            this.parentNode.appendChild(errorMsg);
          }
          errorMsg.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Please select today or a future date';
        } else {
          this.style.borderColor = '#1dd89c';
          this.style.boxShadow = '0 0 0 3px rgba(29, 216, 156, 0.1)';

          // Remove error message
          const errorMsg = this.parentNode.querySelector('.date-error');
          if (errorMsg) errorMsg.remove();
        }
      });
    }
    
    function addStatusLegend() {
      const legend = document.createElement('div');
      legend.className = 'status-legend';
      legend.innerHTML = `
        <h3>Task Status Guide:</h3>
        <div class="legend-items">
          <div class="legend-item">
            <span class="legend-color pending"></span>
            <strong>Pending:</strong> Tasks not yet completed and within deadline
          </div>
          <div class="legend-item">
            <span class="legend-color completed"></span>
            <strong>Completed:</strong> Tasks marked as done (100% progress)
          </div>
          <div class="legend-item">
            <span class="legend-color overdue"></span>
            <strong>Overdue:</strong> Tasks past their deadline and not completed
          </div>
        </div>
      `;
      legend.style.cssText = `
        background: linear-gradient(135deg, #fff, #f8f9fa);
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
      `;
      
      const style = document.createElement('style');
      style.textContent = `
        .status-legend h3 { color: #06342d; margin-bottom: 1rem; font-size: 1.2rem; }
        .legend-items { display: grid; gap: 0.75rem; }
        .legend-item { display: flex; align-items: center; gap: 0.75rem; }
        .legend-color { width: 20px; height: 20px; border-radius: 50%; }
        .legend-color.pending { background: #1dd89c; }
        .legend-color.completed { background: #28a745; }
        .legend-color.overdue { background: #dc3545; }
      `;
      document.head.appendChild(style);
      
      const main = document.querySelector('.main');
      const statsSection = document.querySelector('.stats');
      main.insertBefore(legend, statsSection.nextSibling);
    }
    
    // Load users for dropdown
    function loadUsers() {
      console.log('Loading users for dropdown...');
      const dropdown = document.getElementById('assignedUser');

      // Add visual indicator that dropdown is refreshing
      dropdown.style.opacity = '0.6';
      dropdown.style.transition = 'opacity 0.3s ease';

      fetch('get_users.php')
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            console.log('Users loaded successfully:', data.users.length, 'users found');
            dropdown.innerHTML = '<option value="">Select a user...</option>';

            data.users.forEach(user => {
              const option = document.createElement('option');
              option.value = user.id;
              option.textContent = user.display_name;
              dropdown.appendChild(option);
              console.log('Added user to dropdown:', user.display_name);
            });

            console.log('User dropdown updated with', data.users.length, 'eligible users');

            // Brief highlight effect to show dropdown was updated
            dropdown.style.opacity = '1';
            dropdown.style.backgroundColor = '#e8f5e8';
            setTimeout(() => {
              dropdown.style.backgroundColor = '';
            }, 1000);

          } else {
            console.error('Failed to load users:', data.error);
            dropdown.style.opacity = '1';
          }
        })
        .catch(error => {
          console.error('Error loading users:', error);
          dropdown.style.opacity = '1';
        });
    }

    // Load tasks from backend
    function loadTasks() {
      fetch('get_tasks.php')
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            tasks = data.tasks;
            displayTasks();
            updateStats();
          } else {
            console.error('Failed to load tasks:', data.error);
          }
        })
        .catch(error => {
          console.error('Error loading tasks:', error);
        });
    }
    
    // Display tasks in the UI
    function displayTasks() {
      const container = document.getElementById('tasksContainer');
      container.innerHTML = '';

      if (tasks.length === 0) {
        container.innerHTML = '<p style="text-align: center; color: #666; padding: 2rem;">No tasks found. Create your first task above!</p>';
        return;
      }

      tasks.forEach(task => {
        const icons = ['fas fa-tasks', 'fas fa-code', 'fas fa-chart-line', 'fas fa-cogs', 'fas fa-rocket'];
        const randomIcon = icons[Math.floor(Math.random() * icons.length)];

        const taskElement = document.createElement('div');
        taskElement.classList.add('project-box');
        taskElement.dataset.status = task.status;
        taskElement.dataset.taskId = task.id;

        // Determine status display
        let statusBadge = '';
        if (task.status === 'completed') {
          statusBadge = '<span class="completed-badge" style="background: #28a745; color: white; padding: 0.25rem 0.5rem; border-radius: 10px; font-size: 0.8rem; font-weight: bold; margin-left: 1rem;"><i class="fas fa-check-circle"></i> COMPLETED</span>';
        } else if (task.is_overdue) {
          statusBadge = '<span class="overdue-badge" style="background-color: #fee2e2; color: #991b1b; padding: 0.25rem 0.5rem; border-radius: 10px; font-size: 0.8rem; font-weight: bold; margin-left: 1rem;"><i class="fas fa-exclamation-triangle"></i> OVERDUE</span>';
        } else if (task.status === 'pending' || task.status === 'accepted' || task.status === 'in_progress') {
          statusBadge = '<span class="pending-badge" style="background-color: #fef3c7; color: #92400e; padding: 0.25rem 0.5rem; border-radius: 10px; font-size: 0.8rem; font-weight: bold; margin-left: 1rem;"><i class="fas fa-clock"></i> PENDING</span>';
        }

        // Generate task action buttons - DONE BUTTON ONLY ENABLED WITH FILES
        let taskActions = '';
        if (task.status === 'completed') {
          // For completed tasks, only show files and delete buttons
          taskActions = `
            <div class="task-actions">
              <button class="task-btn files-btn" onclick="openFilesModal(${task.id})" title="Manage Files"><i class="fas fa-paperclip"></i></button>
              <button class="task-btn done-btn disabled" disabled title="Task already completed"><i class="fas fa-check"></i></button>
              <button class="task-btn send-btn ${task.file_count > 0 ? '' : 'hidden'}" onclick="sendTask(this)" title="Send Task"><i class="fas fa-paper-plane"></i></button>
              <button class="task-btn delete-btn" onclick="deleteTask(this)"><i class="fas fa-trash"></i></button>
            </div>`;
        } else {
          // For pending/in-progress tasks, show all buttons - Done button disabled without files
          const doneButtonClass = task.file_count > 0 ? 'done-btn' : 'done-btn disabled';
          const doneButtonDisabled = task.file_count > 0 ? '' : 'disabled';
          const doneButtonTitle = task.file_count > 0 ? 'Mark as Done' : 'Upload files first to mark as done';
          const sendButtonClass = task.file_count > 0 ? 'send-btn' : 'send-btn hidden';
          
          taskActions = `
            <div class="task-actions">
              <button class="task-btn files-btn" onclick="openFilesModal(${task.id})" title="Manage Files"><i class="fas fa-paperclip"></i></button>
              <button class="task-btn ${doneButtonClass}" onclick="markDone(this)" ${doneButtonDisabled} title="${doneButtonTitle}"><i class="fas fa-check"></i></button>
              <button class="task-btn ${sendButtonClass}" onclick="sendTask(this)" title="Send Task"><i class="fas fa-paper-plane"></i></button>
              <button class="task-btn delete-btn" onclick="deleteTask(this)"><i class="fas fa-trash"></i></button>
            </div>`;
        }

        // File attachments display
        let fileAttachments = '';
        if (task.file_count > 0) {
          fileAttachments = `
            <div class="file-attachments">
              <div class="file-count">
                <i class="fas fa-paperclip"></i>
                <strong>${task.file_count}</strong> file${task.file_count > 1 ? 's' : ''} attached
              </div>
            </div>
          `;
        }

        taskElement.innerHTML = taskActions + `
          <div class="project-header">
            <div class="project-icon"><i class="${randomIcon}"></i></div>
            <div class="project-details">
              <h3>${task.title}${statusBadge}</h3>
              <span class="priority ${task.priority}">${task.priority.charAt(0).toUpperCase() + task.priority.slice(1)} Priority</span>
            </div>
          </div>
          <div class="project-details">
            <p>${task.description}</p>
            <p class="deadline" style="${task.is_overdue ? 'color: #dc3545;' : ''}"><i class="fas fa-calendar"></i> <strong>Deadline:</strong> ${new Date(task.due_date).toLocaleDateString()}</p>
            <p><i class="fas fa-user"></i> <strong>Assigned to:</strong> ${task.assigned_to}</p>
            ${fileAttachments}
            <div class="progress-container">
              <div class="progress-bar" style="width: ${task.progress}%;"></div>
            </div>
            <span class="progress-text">${task.progress}% Complete</span>
          </div>
        `;

        // Apply styling based on status
        if (task.status === 'completed') {
          taskElement.style.opacity = '0.8';
          taskElement.style.borderLeft = '5px solid #28a745';
        } else if (task.is_overdue) {
          taskElement.style.borderLeft = '5px solid #dc3545';
        } else {
          taskElement.style.borderLeft = '5px solid #1dd89c';
        }

        container.appendChild(taskElement);
      });
    }

    // Create Task
    document.getElementById('createTaskForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const title = document.getElementById('taskTitle').value.trim();
      const description = document.getElementById('taskInfo').value.trim();
      const due_date = document.getElementById('deadline').value;
      const assigned_to_user_id = document.getElementById('assignedUser').value;
      const priority = document.getElementById('priority').value;

      if (!title || !description || !due_date || !assigned_to_user_id) {
        alert('Please fill all fields.');
        return;
      }

      // Validate deadline is not in the past
      const selectedDate = new Date(due_date);
      const today = new Date();
      today.setHours(0, 0, 0, 0); // Set to start of day for comparison

      if (selectedDate < today) {
        alert('Deadline cannot be in the past. Please select today or a future date.');
        return;
      }

      // Create FormData for the request
      const formData = new FormData();
      formData.append('title', title);
      formData.append('description', description);
      formData.append('due_date', due_date);
      formData.append('assigned_to_user_id', assigned_to_user_id);
      formData.append('priority', priority);

      fetch('create_task.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          document.getElementById('createTaskForm').reset();
          loadTasks(); // Reload tasks to show the new one

          // Note: Notification badge will update automatically via event-driven system
          alert('Task created successfully!');
        } else {
          // Check if it's a profile completion error
          if (data.error.includes('complete your profile')) {
            alert(data.error + '\n\nYou will be redirected to your profile page.');
            setTimeout(() => {
              window.location.href = 'PROFILE.php';
            }, 2000);
          } else {
            alert('Error creating task: ' + data.error);
          }
        }
      })
      .catch(error => {
        console.error('Error creating task:', error);
        alert('Error creating task. Please try again.');
      });
    });

    // Task actions - Mark Done function
    function markDone(btn) {
      // Check if button is disabled
      if (btn.disabled || btn.classList.contains('disabled')) {
        alert('Please upload files before marking the task as done.');
        return;
      }

      const box = btn.closest('.project-box');
      const taskId = box.dataset.taskId;

      if (!taskId) {
        alert('Task ID not found');
        return;
      }

      if (confirm('Are you sure you want to mark this task as completed?')) {
        const formData = new FormData();
        formData.append('task_id', taskId);
        formData.append('action', 'mark_done');

        fetch('update_task.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            loadTasks(); // Reload tasks to reflect changes
            alert('Task marked as completed successfully!');
          } else {
            alert('Error updating task: ' + data.error);
          }
        })
        .catch(error => {
          console.error('Error updating task:', error);
          alert('Error updating task. Please try again.');
        });
      }
    }

    function deleteTask(btn) {
      if (confirm('Are you sure you want to delete this task?')) {
        const box = btn.closest('.project-box');
        const taskId = box.dataset.taskId;

        if (!taskId) {
          alert('Task ID not found');
          return;
        }

        const formData = new FormData();
        formData.append('task_id', taskId);

        fetch('delete_task.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            loadTasks(); // Reload tasks to reflect changes
          } else {
            alert('Error deleting task: ' + data.error);
          }
        })
        .catch(error => {
          console.error('Error deleting task:', error);
          alert('Error deleting task. Please try again.');
        });
      }
    }
    
    // Modal close functionality
    window.onclick = (e) => {
      const modal = document.getElementById('filesModal');
      if (e.target === modal) {
        closeFilesModal();
      }
    };
    
    function updateStats() {
      const total = tasks.length;
      const completed = tasks.filter(t => t.status === 'completed').length;
      const overdue = tasks.filter(t => t.is_overdue && t.status !== 'completed').length;
      const pending = tasks.filter(t => t.status === 'pending' || t.status === 'accepted' || t.status === 'in_progress').length;

      document.getElementById('totalTasks').textContent = total;
      document.getElementById('completedTasks').textContent = completed;
      document.getElementById('pendingTasks').textContent = pending;
      document.getElementById('overdue').textContent = overdue;
    }
    
    // Update search and filter functionality to work with new task structure
    document.getElementById('searchInput').addEventListener('input', (e) => {
      const query = e.target.value.toLowerCase();
      document.querySelectorAll('.project-box').forEach(box => {
        const text = box.textContent.toLowerCase();
        box.style.display = text.includes(query) ? 'block' : 'none';
      });
    });

    // Filter functionality
    document.querySelectorAll('.filter-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const filter = btn.dataset.filter;
        document.querySelectorAll('.project-box').forEach(box => {
          const task = tasks.find(t => t.id == box.dataset.taskId);
          let shouldShow = false;

          if (filter === 'all') {
            shouldShow = true;
          } else if (filter === 'completed') {
            shouldShow = task && task.status === 'completed';
          } else if (filter === 'overdue') {
            shouldShow = task && task.is_overdue && task.status !== 'completed';
          } else if (filter === 'pending') {
            shouldShow = task && (task.status === 'pending' || task.status === 'accepted' || task.status === 'in_progress');
          }

          box.style.display = shouldShow ? 'block' : 'none';
        });
      });
    });
  </script>

  <!-- Event-Driven Notification System -->
  <script src="notification_event_driven.js"></script>

  <!-- Event-Driven Task System -->
  <script src="task_event_driven.js"></script>

  <!-- Logout Protection Script -->
  <script src="logout_protection.js"></script>
</body>
</html>