/**
 * account_settings.js - Account settings page functionality with database integration
 */

console.log('account_settings.js loaded');

// ========================================
// VALIDATION FUNCTIONS
// ========================================

function validateName(name) {
    if (!name || name.trim().length === 0) {
        return 'Name is required';
    }
    if (name.trim().length < 2) {
        return 'Name must be at least 2 characters long';
    }
    if (name.trim().length > 100) {
        return 'Name must not exceed 100 characters';
    }
    if (!/^[a-zA-Z\s'-]+$/.test(name)) {
        return 'Name can only contain letters, spaces, hyphens, and apostrophes';
    }
    return null;
}

function validateEmail(email) {
    if (!email || email.trim().length === 0) {
        return 'Email is required';
    }
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        return 'Please enter a valid email address';
    }
    return null;
}

function validatePhone(phone) {
    if (!phone || phone.trim().length === 0) {
        return 'Phone number is required';
    }
    // Philippine phone number format (09 or +639)
    const phoneRegex = /^(09|\+639)\d{9}$/;
    if (!phoneRegex.test(phone.replace(/\s|-/g, ''))) {
        return 'Please enter a valid Philippine phone number (e.g., 09123456789)';
    }
    return null;
}

function validatePassword(password) {
    if (!password || password.length === 0) {
        return 'Password is required';
    }
    if (password.length < 8) {
        return 'Password must be at least 8 characters';
    }
    if (!/[A-Z]/.test(password)) {
        return 'Password must have at least 1 uppercase letter';
    }
    if (!/[a-z]/.test(password)) {
        return 'Password must have at least 1 lowercase letter';
    }
    if (!/[0-9]/.test(password)) {
        return 'Password must have at least 1 number';
    }
    return null;
}

function validateRoomNumber(room) {
    if (!room || room.trim().length === 0) {
        return 'Room number is required';
    }
    const trimmed = room.trim();
    if (!/^\d{3}$/.test(trimmed)) {
        return 'Room number must be a 3-digit number';
    }
    const num = parseInt(trimmed, 10);
    const valid = (num >= 101 && num <= 106) || (num >= 201 && num <= 206);
    if (!valid) {
        return 'Room number must be 101–106 or 201–206';
    }
    return null;
}

function showError(elementId, message) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
        errorElement.textContent = message;
        errorElement.style.display = 'block';
    }
}

function clearError(elementId) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
        errorElement.textContent = '';
        errorElement.style.display = 'none';
    }
}

// ========================================
// MODAL FUNCTIONS
// ========================================

function openEditModal() {
    document.getElementById('editModal').classList.add('active');
    clearError('editError');
}

function closeEditModal() {
    document.getElementById('editModal').classList.remove('active');
    clearError('editError');
}

function openPasswordModal() {
    document.getElementById('passwordModal').classList.add('active');
    clearError('passwordError');
    document.getElementById('currentPassword').value = '';
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
}

function closePasswordModal() {
    document.getElementById('passwordModal').classList.remove('active');
    clearError('passwordError');
}

function openExtrasModal() {
    document.getElementById('extrasModal').classList.add('active');
}

function closeExtrasModal() {
    document.getElementById('extrasModal').classList.remove('active');
}

// ========================================
// FORM SUBMISSION FUNCTIONS
// ========================================

function saveProfile() {
    clearError('editError');
    
    if (!CURRENT_USER_ID) {
        showError('editError', 'Session expired. Please log in again.');
        return;
    }

    const name = document.getElementById('profileName').value;
    const email = document.getElementById('profileEmail').value;
    const phone = document.getElementById('profilePhone').value;
    const roomNumber = document.getElementById('roomNumber').value;

    // Validate all fields
    const nameError = validateName(name);
    if (nameError) {
        showError('editError', nameError);
        return;
    }

    const emailError = validateEmail(email);
    if (emailError) {
        showError('editError', emailError);
        return;
    }

    const phoneError = validatePhone(phone);
    if (phoneError) {
        showError('editError', phoneError);
        return;
    }

    const roomError = validateRoomNumber(roomNumber);
    if (roomError) {
        showError('editError', roomError);
        return;
    }

    // Send to server
    const formData = new FormData();
    formData.append('action', 'update_profile');
    formData.append('user_id', CURRENT_USER_ID);
    formData.append('full_name', name);
    formData.append('email', email);
    formData.append('phone_number', phone);
    formData.append('room_number', roomNumber);

    const apiUrl = (window.BASE_URL || '') + '/user_page/handlers/account_handler.php';
    fetch(apiUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        console.log('Raw response:', text);
        return JSON.parse(text);
    })
    .then(data => {
        if (data.success) {
            alert('Profile updated successfully!');
            closeEditModal();
            location.reload();
        } else {
            showError('editError', data.message || 'Failed to update profile');
        }
    })
    .catch(error => {
        console.error('Full error:', error);
        showError('editError', 'Error: ' + error.message);
    });
}

function savePassword() {
    clearError('passwordError');
    
    if (!CURRENT_USER_ID) {
        showError('passwordError', 'Session expired. Please log in again.');
        return;
    }

    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;

    // Validate current password
    if (!currentPassword || currentPassword.length === 0) {
        showError('passwordError', 'Current password is required');
        return;
    }

    // Validate new password
    const passwordError = validatePassword(newPassword);
    if (passwordError) {
        showError('passwordError', passwordError);
        return;
    }

    // Check if new password is same as current
    if (currentPassword === newPassword) {
        showError('passwordError', 'New password must be different from current password');
        return;
    }

    // Validate password confirmation
    if (!confirmPassword || confirmPassword.length === 0) {
        showError('passwordError', 'Please confirm your new password');
        return;
    }

    if (newPassword !== confirmPassword) {
        showError('passwordError', 'New password and confirmation do not match');
        return;
    }

    // Send to server
    const formData = new FormData();
    formData.append('action', 'change_password');
    formData.append('user_id', CURRENT_USER_ID);
    formData.append('current_password', currentPassword);
    formData.append('new_password', newPassword);

    const apiUrl = (window.BASE_URL || '') + '/user_page/handlers/account_handler.php';
    fetch(apiUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        console.log('Raw response:', text);
        return JSON.parse(text);
    })
    .then(data => {
        if (data.success) {
            alert('Password changed successfully!');
            closePasswordModal();
        } else {
            showError('passwordError', data.message || 'Failed to change password');
        }
    })
    .catch(error => {
        console.error('Full error:', error);
        showError('passwordError', 'Error: ' + error.message);
    });
}

function handleLogout() {
    if (confirm('Are you sure you want to logout?')) {
        // Redirect to logout endpoint relative to the page (user_page/pages -> user_page/logout.php)
        window.location.href = '../logout.php';
    }
}

// ========================================
// LOAD COMPLAINT COUNT
// ========================================

function loadComplaintCount() {
    if (!CURRENT_USER_ID) {
        console.error('User ID not available');
        return;
    }

    const formData = new FormData();
    formData.append('action', 'get_complaint_count');
    formData.append('user_id', CURRENT_USER_ID);

    const apiUrl = (window.BASE_URL || '') + '/user_page/handlers/account_handler.php';
    fetch(apiUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const countElement = document.getElementById('complaintCount');
        if (countElement) {
            if (data.success) {
                countElement.textContent = data.count || 0;
            } else {
                countElement.textContent = '0';
            }
        }
    })
    .catch(error => {
        console.error('Error loading complaint count:', error);
        const countElement = document.getElementById('complaintCount');
        if (countElement) {
            countElement.textContent = '0';
        }
    });
}

// ========================================
// EVENT LISTENERS
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    // Load complaint count
    loadComplaintCount();

    // Close modals when clicking outside
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    });
});
