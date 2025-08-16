<?php
require_once 'session_check.php';
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>ProManage Profile</title>

  <!-- Google Font: Poppins -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      display: flex;
      min-height: 100vh;
      background: #f9f9f9;
      color: #1E1E1E;
      overflow-x: hidden;
    }

    .sidebar {
      width: 260px;
      background-color: #06342d;
      color: white;
      padding: 2rem 1rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      flex-shrink: 0;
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

    .main-content {
      flex: 1;
      padding: 2rem 3rem;
      background-color: #fff;
      overflow-y: auto;
    }

    .header-image {
      width: 100%;
      max-width: 900px;
      height: 300px;
      background: url('https://i.pinimg.com/736x/19/f9/58/19f958b3f58d70f4977cc09e905c8f29.jpg') center/cover no-repeat;
      margin: 0 auto 20px;
      border-radius: 15px;
    }

    .avatar-container {
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-top: -90px;
      margin-bottom: 20px;
    }

    .avatar {
      width: 180px;
      height: 180px;
      border-radius: 50%;
      overflow: hidden;
      border: 5px solid #ffffff;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    #change-photo-btn {
      margin-top: 10px;
      padding: 0.5rem 1rem;
      border-radius: 12px;
      border: 1px solid #06342d;
      background: transparent;
      cursor: pointer;
      font-weight: 600;
      display: none;
    }

    #change-photo-btn:hover {
      background-color: #06342d;
      color: white;
    }

    .user-info {
      text-align: center;
      margin-bottom: 30px;
    }

    .user-name {
      font-size: 2rem;
      font-weight: 600;
      color: #06342d;
    }

    .user-email,
    .user-title {
      font-size: 1.2rem;
      color: #333;
    }

    .personal-info-card {
      background: #fff;
      border-radius: 15px;
      padding: 2rem;
      width: 100%;
      max-width: 800px;
      margin: 0 auto;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      border: 1px solid #eee;
    }

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
    }

    .card-title {
      font-size: 1.25rem;
      font-weight: 600;
      color: #1E1E1E;
    }

    .edit-button {
      padding: 0.5rem 1rem;
      border-radius: 12px;
      border: 1px solid #06342d;
      background: transparent;
      cursor: pointer;
      transition: 0.3s;
      font-weight: 600;
    }

    .edit-button:hover {
      background: #06342d;
      color: #fff;
    }

    .info-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1.5rem;
    }

    .info-item {
      display: flex;
      flex-direction: column;
    }

    .info-label {
      font-weight: 600;
      color: #666;
      margin-bottom: 0.5rem;
    }

    .info-value input,
    .info-value textarea {
      padding: 0.5rem;
      border: 1px solid #ccc;
      border-radius: 12px;
      font-size: 1rem;
      background: #f9f9f9;
      resize: none;
      transition: border-color 0.3s;
    }

    .info-value input:focus,
    .info-value textarea:focus {
      outline: none;
      border-color: #1dd89c;
      background: #fff;
    }

    .info-value input::placeholder,
    .info-value textarea::placeholder {
      color: #999;
      font-style: normal;
      font-size: 0.9em;
      opacity: 0.8;
    }

    .info-value input:disabled::placeholder,
    .info-value textarea:disabled::placeholder {
      color: #999;
      font-style: normal;
      font-size: 0.7em;
      opacity: 1;
    }

    @media (max-width: 768px) {
      .info-grid {
        grid-template-columns: 1fr;
      }

      .header-image {
        height: 200px;
      }

      .avatar {
        width: 140px;
        height: 140px;
      }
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
      <a href="BOARDS.php"><i class="fas fa-clipboard-list"></i> Board</a>
      <a href="NOTIFICATION.php"><i class="fas fa-bell"></i> Notification <span class="notification-badge" style="display: none;"></span></a>
      <a href="PROFILE.php" class="active"><i class="fas fa-user"></i> Profile</a>
      <a href="Settings.php"><i class="fas fa-cog"></i> Setting</a>
    </div>
  </div>

  <div class="main-content">
    <div class="header-image"></div>

    <div class="avatar-container">
      <div class="avatar">
        <img src="uploads/default-avatar.svg" alt="Profile picture" id="avatar-img" />
      </div>
      <input type="file" id="profile-image-input" accept="image/*" style="display: none;" />
      <button id="change-photo-btn">Change Photo</button>
    </div>

    <div class="user-info">
      <h1 class="user-name" id="user-display-name">Loading...</h1>
      <p class="user-email" id="user-display-email">Loading...</p>
      <p class="user-title" id="user-display-bio">Loading...</p>
    </div>

    <div class="personal-info-card" id="profile-form">
      <div class="card-header">
        <h2 class="card-title">Personal Information</h2>
        <button class="edit-button" id="edit-btn">Edit</button>
      </div>

      <div class="info-grid">
        <div class="info-item">
          <div class="info-label">First Name</div>
          <div class="info-value">
            <input type="text" id="first-name" value="Loading..." pattern="[A-Za-z\s]*" disabled />
          </div>
        </div>

        <div class="info-item">
          <div class="info-label">Last Name</div>
          <div class="info-value">
            <input type="text" id="last-name" value="Loading..." pattern="[A-Za-z\s]*" disabled />
          </div>
        </div>

        <div class="info-item">
          <div class="info-label">Email address</div>
          <div class="info-value">
            <input type="email" id="email" value="Loading..." maxlength="50" disabled />
          </div>
        </div>

        <div class="info-item">
          <div class="info-label">Phone</div>
          <div class="info-value">
            <input type="text" id="phone" value="Loading..." pattern="[0-9]*" inputmode="numeric" disabled />
          </div>
        </div>

        <div class="info-item" style="grid-column: span 3;">
          <div class="info-label">Bio</div>
          <div class="info-value"><textarea id="bio" maxlength="50" disabled>Loading...</textarea></div>
        </div>
      </div>
    </div>
  </div>

  <script>
    const editBtn = document.getElementById('edit-btn');
    const inputs = document.querySelectorAll('#profile-form input, #profile-form textarea');
    const imageInput = document.getElementById('profile-image-input');
    const changePhotoBtn = document.getElementById('change-photo-btn');
    const avatarImg = document.getElementById('avatar-img');

    let isEditing = false;
    let currentProfileData = {};
    let originalFormData = {};

    // Load profile data on page load
    document.addEventListener('DOMContentLoaded', function() {
      loadProfileData();
      setupFieldValidation();
    });

    function setupFieldValidation() {
      const firstNameInput = document.getElementById('first-name');
      const lastNameInput = document.getElementById('last-name');
      const phoneInput = document.getElementById('phone');
      const emailInput = document.getElementById('email');
      const bioInput = document.getElementById('bio');

      // First name validation - only letters and spaces
      firstNameInput.addEventListener('input', function(e) {
        // Remove any non-letter and non-space characters
        this.value = this.value.replace(/[^A-Za-z\s]/g, '');
      });

      // Last name validation - only letters and spaces
      lastNameInput.addEventListener('input', function(e) {
        // Remove any non-letter and non-space characters
        this.value = this.value.replace(/[^A-Za-z\s]/g, '');
      });

      // Phone validation - only numbers
      phoneInput.addEventListener('input', function(e) {
        // Remove any non-numeric characters
        this.value = this.value.replace(/[^0-9]/g, '');
      });

      // Email validation with regex pattern
      emailInput.addEventListener('input', function(e) {
        const email = this.value;
        let isValid = true;

        if (email.length > 0) {
          // Check for basic email pattern
          const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,4}$/;

          // Check for invalid patterns
          const hasConsecutiveDots = email.includes('..');
          const hasInvalidDotPlacement = email.includes('.@') || email.includes('@.');

          isValid = emailPattern.test(email) && !hasConsecutiveDots && !hasInvalidDotPlacement;
        }

        if (!isValid && email.length > 0) {
          this.setCustomValidity('Please enter a valid email address');
        } else {
          this.setCustomValidity('');
        }
      });

      // Bio character counter
      bioInput.addEventListener('input', function(e) {
        const remaining = 50 - this.value.length;
        let counterElement = document.getElementById('bio-counter');

        if (!counterElement) {
          counterElement = document.createElement('div');
          counterElement.id = 'bio-counter';
          counterElement.style.cssText = 'font-size: 12px; color: #666; margin-top: 5px;';
          this.parentNode.appendChild(counterElement);
        }

        counterElement.textContent = `${this.value.length}/50 characters`;

        if (remaining < 10) {
          counterElement.style.color = '#ff6b6b';
        } else {
          counterElement.style.color = '#666';
        }
      });
    }

    function loadProfileData() {
      fetch('get_profile.php')
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            currentProfileData = data.data;
            updateProfileDisplay();
          } else {
            console.error('Failed to load profile data:', data.message);
            // Set default empty values if loading fails
            setDefaultValues();
          }
        })
        .catch(error => {
          console.error('Error loading profile data:', error);
          // Set default empty values if loading fails
          setDefaultValues();
        });
    }

    function setDefaultValues() {
      document.getElementById('user-display-name').textContent = 'Unknown';
      document.getElementById('user-display-email').textContent = 'No email';
      document.getElementById('user-display-bio').textContent = 'No bio.';

      document.getElementById('first-name').value = '';
      document.getElementById('last-name').value = '';
      document.getElementById('email').value = '';
      document.getElementById('phone').value = '';
      document.getElementById('bio').value = '';

      // Set N/A placeholders for all empty fields
      updatePlaceholders();
    }

    function updateProfileDisplay() {
      // Update display elements with "Unknown" for empty fields - preserve exact case
      const displayName = (currentProfileData.first_name && currentProfileData.last_name)
        ? `${currentProfileData.first_name} ${currentProfileData.last_name}`
        : (currentProfileData.first_name || currentProfileData.last_name)
          ? `${currentProfileData.first_name || ''} ${currentProfileData.last_name || ''}`.trim()
          : 'Unknown';

      document.getElementById('user-display-name').textContent = displayName;
      document.getElementById('user-display-email').textContent = currentProfileData.email || 'No email';
      document.getElementById('user-display-bio').textContent = currentProfileData.bio || 'No bio.';

      // Update form inputs with actual values or N/A for empty fields
      const firstNameInput = document.getElementById('first-name');
      const lastNameInput = document.getElementById('last-name');
      const emailInput = document.getElementById('email');
      const phoneInput = document.getElementById('phone');
      const bioInput = document.getElementById('bio');

      firstNameInput.value = currentProfileData.first_name || '';
      lastNameInput.value = currentProfileData.last_name || '';
      emailInput.value = currentProfileData.email || '';
      phoneInput.value = currentProfileData.phone || '';
      bioInput.value = currentProfileData.bio || '';

      // Set placeholder text for empty fields when disabled
      firstNameInput.placeholder = currentProfileData.first_name ? '' : 'N/A';
      lastNameInput.placeholder = currentProfileData.last_name ? '' : 'N/A';
      emailInput.placeholder = currentProfileData.email ? '' : 'N/A';
      phoneInput.placeholder = currentProfileData.phone ? '' : 'N/A';
      bioInput.placeholder = currentProfileData.bio ? '' : 'N/A';

      // Store original form data for comparison
      storeOriginalFormData();

      // Update profile image
      avatarImg.src = currentProfileData.profile_image;
    }

    function updatePlaceholders() {
      // Set N/A placeholders for empty fields when in view mode
      const firstNameInput = document.getElementById('first-name');
      const lastNameInput = document.getElementById('last-name');
      const emailInput = document.getElementById('email');
      const phoneInput = document.getElementById('phone');
      const bioInput = document.getElementById('bio');

      firstNameInput.placeholder = firstNameInput.value ? '' : 'N/A';
      lastNameInput.placeholder = lastNameInput.value ? '' : 'N/A';
      emailInput.placeholder = emailInput.value ? '' : 'N/A';
      phoneInput.placeholder = phoneInput.value ? '' : 'N/A';
      bioInput.placeholder = bioInput.value ? '' : 'N/A';
    }

    function storeOriginalFormData() {
      originalFormData = {
        first_name: document.getElementById('first-name').value,
        last_name: document.getElementById('last-name').value,
        email: document.getElementById('email').value,
        phone: document.getElementById('phone').value,
        bio: document.getElementById('bio').value
      };
    }

    function hasFormChanges() {
      // Check if a new profile image was selected (this counts as a change)
      if (imageInput.files[0]) {
        return true;
      }

      const currentFormData = {
        first_name: document.getElementById('first-name').value,
        last_name: document.getElementById('last-name').value,
        email: document.getElementById('email').value,
        phone: document.getElementById('phone').value,
        bio: document.getElementById('bio').value
      };

      // Check if any text field has changed
      for (let field in originalFormData) {
        if (originalFormData[field] !== currentFormData[field]) {
          return true;
        }
      }

      return false;
    }

    editBtn.addEventListener('click', () => {
      if (isEditing) {
        // Check for changes before saving
        if (!hasFormChanges()) {
          alert('No changes detected. Please make changes before saving.');
          return;
        }
        // Save profile
        saveProfile();
      } else {
        // Enter edit mode
        isEditing = true;
        inputs.forEach(input => {
          input.disabled = false;
          input.placeholder = ''; // Clear N/A placeholders when editing
        });
        editBtn.textContent = 'Save';
        changePhotoBtn.style.display = 'inline-block';
        // Store current values as original for comparison
        storeOriginalFormData();
      }
    });

    function validateForm() {
      const firstName = document.getElementById('first-name').value;
      const lastName = document.getElementById('last-name').value;
      const email = document.getElementById('email').value;
      const phone = document.getElementById('phone').value;
      const bio = document.getElementById('bio').value;

      // Check if previously filled fields are being left empty
      // Once a field has been populated, it cannot be made empty in subsequent updates

      if (currentProfileData.first_name && !firstName.trim()) {
        alert('First name cannot be left empty once it has been filled.');
        return false;
      }

      if (currentProfileData.last_name && !lastName.trim()) {
        alert('Last name cannot be left empty once it has been filled.');
        return false;
      }

      if (currentProfileData.email && !email.trim()) {
        alert('Email cannot be left empty once it has been filled.');
        return false;
      }

      if (currentProfileData.phone && !phone.trim()) {
        alert('Phone cannot be left empty once it has been filled.');
        return false;
      }

      if (currentProfileData.bio && !bio.trim()) {
        alert('Bio cannot be left empty once it has been filled.');
        return false;
      }

      // First name validation
      if (firstName && !/^[A-Za-z\s]*$/.test(firstName)) {
        alert('First name can only contain letters and spaces.');
        return false;
      }

      // Last name validation
      if (lastName && !/^[A-Za-z\s]*$/.test(lastName)) {
        alert('Last name can only contain letters and spaces.');
        return false;
      }

      // Email validation
      if (email && email.length > 50) {
        alert('Email must be 50 characters or less.');
        return false;
      }

      if (email) {
        const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,4}$/;
        const hasConsecutiveDots = email.includes('..');
        const hasInvalidDotPlacement = email.includes('.@') || email.includes('@.');

        if (!emailPattern.test(email) || hasConsecutiveDots || hasInvalidDotPlacement) {
          alert('Please enter a valid email address.');
          return false;
        }
      }

      // Phone validation
      if (phone && !/^[0-9]*$/.test(phone)) {
        alert('Phone number can only contain numbers.');
        return false;
      }

      // Bio validation
      if (bio && bio.length > 50) {
        alert('Bio must be 50 characters or less.');
        return false;
      }

      return true;
    }

    function saveProfile() {
      // Validate form before saving
      if (!validateForm()) {
        return;
      }

      const formData = new FormData();

      // Add form data
      formData.append('first_name', document.getElementById('first-name').value);
      formData.append('last_name', document.getElementById('last-name').value);
      formData.append('email', document.getElementById('email').value);
      formData.append('phone', document.getElementById('phone').value);
      formData.append('bio', document.getElementById('bio').value);

      // Add profile image if selected
      if (imageInput.files[0]) {
        formData.append('profile_image', imageInput.files[0]);
      }

      // Show loading state
      editBtn.textContent = 'Saving...';
      editBtn.disabled = true;

      fetch('update_profile.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Update current profile data with exact case preservation
          currentProfileData = { ...currentProfileData, ...data.data };

          // Immediately update display with exact case from form inputs
          const firstName = document.getElementById('first-name').value;
          const lastName = document.getElementById('last-name').value;
          const email = document.getElementById('email').value;
          const bio = document.getElementById('bio').value;

          // Update display with exact case
          const displayName = (firstName && lastName)
            ? `${firstName} ${lastName}`
            : (firstName || lastName)
              ? `${firstName || ''} ${lastName || ''}`.trim()
              : 'Unknown';

          document.getElementById('user-display-name').textContent = displayName;
          document.getElementById('user-display-email').textContent = email || 'No email';
          document.getElementById('user-display-bio').textContent = bio || 'No bio.';

          // Exit edit mode
          isEditing = false;
          inputs.forEach(input => input.disabled = true);
          editBtn.textContent = 'Edit';
          changePhotoBtn.style.display = 'none';

          // Restore N/A placeholders for empty fields
          updatePlaceholders();

          // Clear the file input
          imageInput.value = '';

          alert('Profile updated successfully!');
        } else {
          alert('Error: ' + data.message);
        }
      })
      .catch(error => {
        console.error('Error saving profile:', error);
        alert('An error occurred while saving the profile.');
      })
      .finally(() => {
        editBtn.disabled = false;
        if (isEditing) {
          editBtn.textContent = 'Save';
        }
      });
    }

    changePhotoBtn.addEventListener('click', () => {
      imageInput.click();
    });

    imageInput.addEventListener('change', () => {
      const file = imageInput.files[0];
      if (file) {
        // Validate file size (5MB max)
        if (file.size > 5 * 1024 * 1024) {
          alert('File size too large. Maximum 5MB allowed.');
          imageInput.value = '';
          return;
        }

        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!allowedTypes.includes(file.type)) {
          alert('Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.');
          imageInput.value = '';
          return;
        }

        const reader = new FileReader();
        reader.onload = e => {
          avatarImg.src = e.target.result;
        };
        reader.readAsDataURL(file);
      }
    });
  </script>

  <!-- Event-Driven Notification System -->
  <script src="notification_event_driven.js"></script>

  <!-- Logout Protection Script -->
  <script src="logout_protection.js"></script>
</body>
</html>
