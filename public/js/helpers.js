// API Base URL
const API_URL = 'http://localhost/ams/api/';

// Check Authentication
function checkAuth() {
    fetch(API_URL + 'auth.php?action=get-profile')
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                window.location.href = 'login.html';
            }
            return data;
        })
        .catch(() => window.location.href = 'login.html');
}

// Show Alert
function showAlert(message, type = 'success', elementId = 'alert') {
    console.log('showAlert called:', { message, type, elementId });
    
    const alertDiv = document.getElementById(elementId);
    if (alertDiv) {
        alertDiv.className = `alert alert-${type}`;
        alertDiv.textContent = message;
        alertDiv.style.display = 'block';

        if (type === 'success') {
            setTimeout(() => {
                alertDiv.style.display = 'none';
            }, 3000);
        }
    } else {
        console.warn('Alert element not found with id:', elementId);
        // Fallback to alert() if div not found
        alert(message);
    }
}

// Show Loading
function showLoading(show = true) {
    const loader = document.getElementById('loader');
    if (loader) {
        loader.style.display = show ? 'flex' : 'none';
    }
}

// Parse Query String
function getQueryParam(param) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(param);
}

// Logout Function
function logout() {
    fetch(API_URL + 'auth.php?action=logout', {
        method: 'POST'
    }).then(response => response.json())
        .then(data => {
            window.location.href = 'login.html';
        });
}

// Format Date
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

// Format Time
function formatTime(timeString) {
    return new Date('1970-01-01T' + timeString).toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Get User Profile
async function getUserProfile() {
    const response = await fetch(API_URL + 'auth.php?action=get-profile');
    const data = await response.json();
    return data.user;
}

// Update Navbar with User Info
async function loadUserInfo() {
    const user = await getUserProfile();
    const userName = document.getElementById('user-name');
    const userRole = document.getElementById('user-role');

    if (userName) userName.textContent = user.name;
    if (userRole) userRole.textContent = user.role.charAt(0).toUpperCase() + user.role.slice(1);
}

// Create Table Row
function createTableRow(headers, data, actions = '') {
    let row = '<tr>';
    headers.forEach(header => {
        if (data[header]) {
            row += '<td>' + (data[header] || '-') + '</td>';
        }
    });
    if (actions) {
        row += '<td>' + actions + '</td>';
    }
    row += '</tr>';
    return row;
}

// Format Badge Status
function getBadgeClass(status) {
    const statusMap = {
        'present': 'badge-success',
        'absent': 'badge-danger',
        'leave': 'badge-warning',
        'approved': 'badge-success',
        'pending': 'badge-pending',
        'rejected': 'badge-danger'
    };
    return statusMap[status] || 'badge-info';
}

// Modal Functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
    } else {
        console.warn('Modal not found:', modalId);
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
    } else {
        console.warn('Modal not found:', modalId);
    }
}

function closeAllModals() {
    document.querySelectorAll('.modal').forEach(m => m.classList.remove('show'));
}

// Close modal when clicking outside
window.addEventListener('click', function (event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
    }
});

// Format Number
function formatNumber(num) {
    return parseFloat(num).toFixed(2);
}

// Calculate Attendance Percentage
function calculateAttendancePercentage(present, total) {
    if (total === 0) return 0;
    return ((present / total) * 100).toFixed(2);
}

// Export to CSV
function exportToCSV(filename, data) {
    const csv = data.join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    window.URL.revokeObjectURL(url);
}

// Print Table
function printTable(tableId) {
    const printWindow = window.open('', '', 'height=400,width=800');
    printWindow.document.write('<pre>');
    printWindow.document.write(document.getElementById(tableId).outerHTML);
    printWindow.document.write('</pre>');
    printWindow.document.close();
    printWindow.print();
}
