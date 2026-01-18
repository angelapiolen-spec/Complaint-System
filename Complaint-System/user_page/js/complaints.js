// complaints.js - Shared functions for all complaint-related pages

/**
 * Open complaint submission modal
 */
function openSubmitModal() {
    document.getElementById('submitModal').classList.add('active');
}

/**
 * Close complaint submission modal
 */
function closeSubmitModal() {
    const modal = document.getElementById('submitModal');
    const errorEl = document.getElementById('submitError');
    
    modal.classList.remove('active');
    document.getElementById('complaintType').value = '';
    document.getElementById('complaintDescription').value = '';
    
    if (errorEl) {
        errorEl.style.display = 'none';
        errorEl.textContent = '';
    }
}

/**
 * Submit a new complaint
 */
function submitComplaint() {
    const complaintType = document.getElementById('complaintType').value;
    const description = document.getElementById('complaintDescription').value;
    const errorEl = document.getElementById('submitError');

    // Validation
    if (!complaintType) {
        errorEl.textContent = 'Please select a complaint type';
        errorEl.style.display = 'block';
        return;
    }

    if (!description.trim()) {
        errorEl.textContent = 'Please enter a description';
        errorEl.style.display = 'block';
        return;
    }

    if (description.trim().length < 10) {
        errorEl.textContent = 'Description must be at least 10 characters';
        errorEl.style.display = 'block';
        return;
    }

    errorEl.style.display = 'none';

    // Create FormData
    const formData = new FormData();
    formData.append('complaint_type', complaintType);
    formData.append('description', description);

    // Submit to server
    const apiUrl = (window.BASE_URL || '') + '/user_page/handlers/complaint_handler.php';
    fetch(apiUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Complaint submitted successfully!');
            document.getElementById('complaintType').value = '';
            document.getElementById('complaintDescription').value = '';
            closeSubmitModal();
            location.reload();
        } else {
            errorEl.textContent = 'Error: ' + (data.message || 'Failed to submit complaint');
            errorEl.style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        errorEl.textContent = 'An error occurred. Please try again.';
        errorEl.style.display = 'block';
    });
}

/**
 * Delete complaint function
 * @param {number} id - Complaint ID
 * @param {string} redirectPage - Optional page to redirect to after deletion
 */
function deleteComplaint(id, redirectPage = '') {
    if (confirm('Are you sure you want to delete this complaint?')) {
        const payload = { complaint_id: id };
        
        // Determine correct path based on current location
        let deleteUrl = 'delete_complaint.php';
        if (window.location.pathname.includes('/pages/')) {
            deleteUrl = '../delete_complaint.php';
        }
        
        fetch(deleteUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Complaint deleted successfully!');
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to delete complaint'));
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}

/**
 * Export PDF function - Opens complaint receipt in new tab
 * @param {number} complaintId - Complaint ID
 */
function exportToPDF(complaintId) {
    window.open('export_complaint.php?id=' + complaintId, '_blank');
}

/**
 * Common validation for complaint forms
 * @param {string} complaintType - Type of complaint
 * @param {string} description - Complaint description
 * @param {string} urgency - Urgency level
 * @returns {boolean} True if valid, false otherwise
 */
function validateComplaintForm(complaintType, description, urgency) {
    if (!complaintType) {
        alert('Please select a complaint type.');
        return false;
    }
    
    if (!description.trim()) {
        alert('Please enter a description of your complaint.');
        return false;
    }
    
    if (description.trim().length < 10) {
        alert('Please provide a more detailed description (minimum 10 characters).');
        return false;
    }
    
    if (!urgency) {
        alert('Please select an urgency level.');
        return false;
    }
    
    return true;
}

/**
 * Format date in readable format
 * @param {string} dateString - ISO date string
 * @returns {string} Formatted date
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

/**
 * Apply filters for user front page (all complaints)
 */
function applyFilters() {
    const type = document.getElementById('filter-type')?.value || '';
    const month = document.getElementById('filter-month')?.value || '';
    const year = document.getElementById('filter-year')?.value || '';

    const params = new URLSearchParams(window.location.search);
    
    // Keep the page parameter (default to home if not set)
    if (!params.has('page')) {
        params.set('page', 'home');
    }
    
    // Set filter parameters
    if (type) {
        params.set('type', type);
    } else {
        params.delete('type');
    }
    
    if (month) {
        params.set('month', month);
    } else {
        params.delete('month');
    }
    
    if (year) {
        params.set('year', year);
    } else {
        params.delete('year');
    }

    // Navigate with all parameters
    window.location.href = window.location.pathname + '?' + params.toString();
}

/**
 * Clear filters for user front page (all complaints)
 */
function clearFilters() {
    const filterType = document.getElementById('filter-type');
    const filterMonth = document.getElementById('filter-month');
    const filterYear = document.getElementById('filter-year');

    if (filterType) filterType.value = '';
    if (filterMonth) filterMonth.value = '';
    if (filterYear) filterYear.value = '';

    // Keep only the page parameter or go to default home
    const params = new URLSearchParams(window.location.search);
    const currentPage = params.get('page') || 'home';
    window.location.href = window.location.pathname + '?page=' + currentPage;
}

/**
 * Sync filters from URL query parameters
 */
function syncFiltersFromQuery() {
    const params = new URLSearchParams(window.location.search);
    const type = params.get('type') || '';
    const month = params.get('month') || '';
    const year = params.get('year') || '';

    const filterType = document.getElementById('filter-type');
    const filterMonth = document.getElementById('filter-month');
    const filterYear = document.getElementById('filter-year');

    if (filterType) filterType.value = type;
    if (filterMonth) filterMonth.value = month;
    if (filterYear) filterYear.value = year;
}

/**
 * Apply filters for complaint history page (resolved complaints only)
 */
function applyFiltersHistory() {
    const type = document.getElementById('filter-type')?.value || '';
    const month = document.getElementById('filter-month')?.value || '';
    const year = document.getElementById('filter-year')?.value || '';

    const params = new URLSearchParams(window.location.search);
    
    // Keep the page parameter
    params.set('page', 'history');
    
    // Set filter parameters
    if (type) {
        params.set('type', type);
    } else {
        params.delete('type');
    }
    
    if (month) {
        params.set('month', month);
    } else {
        params.delete('month');
    }
    
    if (year) {
        params.set('year', year);
    } else {
        params.delete('year');
    }

    // Navigate with all parameters
    window.location.href = window.location.pathname + '?' + params.toString();
}

/**
 * Clear filters for complaint history page (resolved complaints only)
 */
function clearFiltersHistory() {
    const filterType = document.getElementById('filter-type');
    const filterMonth = document.getElementById('filter-month');
    const filterYear = document.getElementById('filter-year');

    if (filterType) filterType.value = '';
    if (filterMonth) filterMonth.value = '';
    if (filterYear) filterYear.value = '';

    // Keep only the page parameter
    window.location.href = window.location.pathname + '?page=history';
}

/**
 * Toggle complaint details
 * @param {string} complaintId - Complaint ID
 */
function toggleComplaintDetails(complaintId) {
    const details = document.getElementById('details-' + complaintId);
    if (details) {
        details.style.display = details.style.display === 'none' ? 'block' : 'none';
    }
}

/**
 * Update complaint status (for admin use)
 * @param {number} complaintId - Complaint ID
 * @param {string} status - New status
 */
function updateComplaintStatus(complaintId, status) {
    if (confirm('Are you sure you want to update the complaint status to ' + status + '?')) {
        window.location.href = 'update_status.php?id=' + complaintId + '&status=' + status;
    }
}

/**
 * Show loading state on buttons
 * @param {HTMLElement} button - Button element
 * @param {string} loadingText - Text to show while loading
 */
function setButtonLoading(button, loadingText = 'Processing...') {
    button.dataset.originalText = button.innerHTML;
    button.innerHTML = '<span class="loading-spinner"></span>' + loadingText;
    button.disabled = true;
}

/**
 * Reset button to original state
 * @param {HTMLElement} button - Button element
 */
function resetButton(button) {
    if (button.dataset.originalText) {
        button.innerHTML = button.dataset.originalText;
        button.disabled = false;
    }
}

// Event listeners for complaint cards
document.addEventListener('DOMContentLoaded', function() {
    syncFiltersFromQuery();

    // Close modal when clicking outside
    const submitModal = document.getElementById('submitModal');
    if (submitModal) {
        submitModal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeSubmitModal();
            }
        });
    }
    
    // Add hover effects to complaint cards
    const cards = document.querySelectorAll('.complaint-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '0 1px 4px rgba(0,0,0,0.05)';
        });
    });
    
    // Auto-close alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            if (alert.parentNode) {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    });
});