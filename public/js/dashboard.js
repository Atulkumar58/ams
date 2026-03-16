let userRole = '';
let userProfile = {};

// Initialize Dashboard
async function initDashboard() {
    checkAuth();
    
    try {
        const response = await fetch(API_URL + 'auth.php?action=get-profile');
        const data = await response.json();
        
        if (data.success) {
            userProfile = data.user;
            userRole = data.user.role;
            
            loadUserInfo();
            setupMenu();
            
            if (userRole === 'faculty') {
                showFacultyDashboard();
            } else {
                showStudentDashboard();
            }
        }
    } catch (error) {
        console.error('Load error:', error);
    }
}

// Setup Menu
function setupMenu() {
    const menu = document.getElementById('sidebarMenu');
    menu.innerHTML = '';

    if (userRole === 'faculty') {
        menu.innerHTML = `
            <li><a href="#" onclick="showFacultyDashboard()" class="active">Dashboard</a></li>
            <li><a href="#" onclick="loadCourses()">My Courses</a></li>
            <li><a href="#" onclick="loadSessions()">Sessions</a></li>
            <li><a href="#" onclick="loadDefaulters()">Defaulters</a></li>
            <li><a href="#" onclick="openModal('createCourseModal')">Create Course</a></li>
            <li><a href="#" onclick="logout()">Logout</a></li>
        `;
    } else {
        menu.innerHTML = `
            <li><a href="#" onclick="showStudentDashboard()" class="active">Dashboard</a></li>
            <li><a href="#" onclick="showStudentSection('enrolled')">My Courses</a></li>
            <li><a href="#" onclick="showStudentSection('available')">Browse Courses</a></li>
            <li><a href="#" onclick="showStudentSection('requests')">My Requests</a></li>
            <li><a href="#" onclick="logout()">Logout</a></li>
        `;
    }
}

// FACULTY FUNCTIONS

function showFacultyDashboard() {
    const template = document.getElementById('facultyDashboard');
    const clone = template.content.cloneNode(true);
    document.getElementById('content').innerHTML = '';
    document.getElementById('content').appendChild(clone);
    loadFacultyStats();
    loadCourses();
}

async function loadFacultyStats() {
    const statsContainer = document.getElementById('statsContainer');
    if (statsContainer) {
        statsContainer.innerHTML = `
            <div class="stat-card">
                <div class="stat-label">Total Courses</div>
                <div class="stat-value" id="totalCourses">--</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Sessions</div>
                <div class="stat-value" id="totalSessions">--</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Defaulter Students</div>
                <div class="stat-value" id="defaulterCount">--</div>
            </div>
        `;

        try {
            const response = await fetch(API_URL + 'courses.php?action=get-my-courses');
            const data = await response.json();
            
            if (data.success && data.courses.length > 0) {
                document.getElementById('totalCourses').textContent = data.courses.length;
            }
        } catch (error) {
            console.error('Error loading stats:', error);
        }
    }
}

async function loadCourses() {
    try {
        const response = await fetch(API_URL + 'courses.php?action=get-my-courses');
        const data = await response.json();

        const tbody = document.getElementById('coursesTableBody');
        if (tbody) {
            tbody.innerHTML = '';

            if (data.success && data.courses.length > 0) {
                data.courses.forEach(course => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${course.course_code}</td>
                        <td>${course.course_name}</td>
                        <td>${course.credits}</td>
                        <td>${course.attendance_threshold}%</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-info btn-xs" onclick="viewCourseDetails(${course.id})">View</button>
                                <button class="btn btn-warning btn-xs" onclick="editCourse(${course.id})">Edit</button>
                                <button class="btn btn-danger btn-xs" onclick="deleteCourse(${course.id})">Delete</button>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center">No courses found. Create one to get started.</td></tr>';
            }
        }
    } catch (error) {
        console.error('Error loading courses:', error);
    }
}

async function viewCourseDetails(courseId) {
    console.log('viewCourseDetails called with courseId:', courseId);
    
    try {
        const response = await fetch(`${API_URL}courses.php?action=get-course&id=${courseId}`);
        const data = await response.json();

        console.log('Course data received:', data);

        if (!data.success) {
            showAlert('Error loading course: ' + (data.message || 'Unknown error'), 'danger');
            return;
        }

        const course = data.course;
        const studentResponse = await fetch(`${API_URL}courses.php?action=get-students&id=${courseId}`);
        const studentData = await studentResponse.json();

        console.log('Student data received:', studentData);

        const detailsContent = document.getElementById('courseDetailsContent');
        if (!detailsContent) {
            console.error('courseDetailsContent element not found');
            showAlert('Error: UI element not found', 'danger');
            return;
        }

        detailsContent.innerHTML = `
            <div class="card">
                <div class="card-body">
                    <p><strong>Code:</strong> ${course.course_code}</p>
                    <p><strong>Name:</strong> ${course.course_name}</p>
                    <p><strong>Description:</strong> ${course.description || 'N/A'}</p>
                    <p><strong>Credits:</strong> ${course.credits}</p>
                    <p><strong>Max Students:</strong> ${course.max_students}</p>
                    <p><strong>Attendance Threshold:</strong> ${course.attendance_threshold}%</p>
                    <p><strong>Enrolled Students:</strong> ${studentData.students ? studentData.students.length : 0}</p>
                    
                    <h4 style="margin-top: 20px;">Enrolled Students</h4>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Enrolled Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${studentData.students && studentData.students.length > 0 ? 
                                    studentData.students.map(s => `
                                        <tr>
                                            <td>${s.name}</td>
                                            <td>${s.email}</td>
                                            <td>${formatDate(s.enrolled_date)}</td>
                                        </tr>
                                    `).join('') :
                                    '<tr><td colspan="3" class="text-center">No students enrolled</td></tr>'
                                }
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-top: 20px;">
                        <button class="btn btn-primary btn-small" onclick="manageEnrollmentRequests(${courseId})">View Enrollment Requests</button>
                        <button class="btn btn-warning btn-small" onclick="manageSessions(${courseId})">Manage Sessions</button>
                        <button class="btn btn-danger btn-small" onclick="viewDefaulters(${courseId})">View Defaulters</button>
                    </div>
                </div>
            </div>
        `;

        console.log('About to open courseDetailsModal');
        openModal('courseDetailsModal');
        console.log('courseDetailsModal opened');
    } catch (error) {
        console.error('Error loading course details:', error);
        console.error('Error stack:', error.stack);
        showAlert('Error loading course details: ' + error.message, 'danger');
    }
}

async function manageSessions(courseId) {
    console.log('manageSessions called with courseId:', courseId);
    
    // Close modal safely
    try {
        closeModal('courseDetailsModal');
    } catch (err) {
        console.warn('Could not close modal:', err);
    }
    
    try {
        console.log('Fetching sessions from:', API_URL + `attendance.php?action=get-sessions&course_id=${courseId}`);
        
        const response = await fetch(API_URL + `attendance.php?action=get-sessions&course_id=${courseId}`);
        console.log('Response status:', response.status, response.statusText);
        
        const data = await response.json();
        console.log('Data received:', data);

        if (!data) {
            showAlert('Error loading sessions: No data received from server', 'danger');
            showFacultyDashboard();
            return;
        }

        if (!data.sessions) {
            showAlert('Error loading sessions: ' + (data?.message || 'Sessions property missing'), 'danger');
            showFacultyDashboard();
            return;
        }

        const content = document.getElementById('content');
        if (!content) {
            console.error('Content container not found');
            showAlert('Error: Content container not found', 'danger');
            return;
        }

        console.log('Rendering sessions table with', data.sessions.length, 'sessions');

        content.innerHTML = `
            <div>
                <div class="header">
                    <h1>Manage Sessions - Course ${courseId}</h1>
                    <button class="btn btn-primary btn-small" onclick="openCreateSessionModal(${courseId})">+ New Session</button>
                    <button class="btn btn-secondary btn-small" onclick="showFacultyDashboard()">Back</button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Description</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${data.sessions && data.sessions.length > 0 ?
                                        data.sessions.map(session => `
                                            <tr>
                                                <td>${formatDate(session.session_date)}</td>
                                                <td>${formatTime(session.session_time)}</td>
                                                <td>${session.description || '-'}</td>
                                                <td><span class="badge badge-${session.status === 'completed' ? 'success' : 'warning'}">${session.status}</span></td>
                                                <td>
                                                    <div class="action-buttons" style="display: grid; gap: 5px;">
                                                        <div>
                                                            <button class="btn btn-info btn-xs" onclick="markAttendance(${session.id})">📋 Bulk Mark</button>
                                                            <button class="btn btn-primary btn-xs" onclick="markAttendanceIndividual(${session.id})">👤 One by One</button>
                                                        </div>
                                                        <div>
                                                            <button class="btn btn-success btn-xs" onclick="completeSession(${session.id})">Complete</button>
                                                            <button class="btn btn-danger btn-xs" onclick="deleteSession(${session.id})">Delete</button>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        `).join('') :
                                        '<tr><td colspan="5" class="text-center">No sessions created yet</td></tr>'
                                    }
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        console.log('Sessions rendered successfully');
    } catch (error) {
        console.error('Error loading sessions:', error);
        console.error('Error stack:', error.stack);
        showAlert('Error loading sessions: ' + error.message, 'danger');
        showFacultyDashboard();
    }
}

async function markAttendance(sessionId) {
    try {
        const sessionResponse = await fetch(API_URL + `attendance.php?action=get-session&id=${sessionId}`);
        const sessionData = await sessionResponse.json();

        if (!sessionData || !sessionData.session) {
            showAlert('Error: Could not load session details', 'danger');
            return;
        }

        const studentsResponse = await fetch(API_URL + `attendance.php?action=get-session-attendance&session_id=${sessionId}`);
        const studentDataResponse = await studentsResponse.json();

        // Get all enrolled students for this session
        const courseId = sessionData.session.course_id;
        const courseStudentsResponse = await fetch(API_URL + `courses.php?action=get-students&id=${courseId}`);
        const courseStudentsData = await courseStudentsResponse.json();

        if (!courseStudentsData || !courseStudentsData.students) {
            showAlert('Error: Could not load enrolled students', 'danger');
            return;
        }

        const content = document.getElementById('content');
        if (!content) {
            console.error('Content container not found');
            return;
        }

        content.innerHTML = `
            <div>
                <div class="header">
                    <h1>Mark Attendance</h1>
                    <button class="btn btn-secondary btn-small" onclick="showFacultyDashboard()">Back</button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <p><strong>Date:</strong> ${formatDate(sessionData.session.session_date)}</p>
                        <p><strong>Time:</strong> ${formatTime(sessionData.session.session_time)}</p>
                        <p><strong>Description:</strong> ${sessionData.session.description || 'N/A'}</p>
                        
                        <div class="table-responsive" style="margin-top: 20px;">
                            <table id="attendanceTable">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody id="attendanceBody">
                                    <!-- Students will be loaded here -->
                                </tbody>
                            </table>
                        </div>

                        <div class="card-footer">
                            <button class="btn btn-primary" onclick="saveAttendance(${sessionId})">💾 Save Attendance</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Load students
        const tbody = document.getElementById('attendanceBody');
        const records = studentDataResponse.records || [];
        
        courseStudentsData.students.forEach(student => {
            const existingRecord = records.find(r => r.student_id === student.id);
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${student.name}</td>
                <td>${student.email}</td>
                <td>
                    <select class="attendance-status" data-student-id="${student.id}">
                        <option value="absent">Absent</option>
                        <option value="present">Present</option>
                        <option value="leave">Leave</option>
                    </select>
                </td>
                <td>
                    <input type="text" class="attendance-remarks" data-student-id="${student.id}" placeholder="Remarks (optional)">
                </td>
            `;
            tbody.appendChild(row);
            
            // Set existing values
            if (existingRecord) {
                row.querySelector('.attendance-status').value = existingRecord.status;
                row.querySelector('.attendance-remarks').value = existingRecord.remarks || '';
            }
        });

    } catch (error) {
        console.error('Error loading attendance:', error);
        showAlert('Error loading attendance: ' + error.message, 'danger');
    }
}

async function saveAttendance(sessionId) {
    try {
        const rows = document.querySelectorAll('#attendanceTable tbody tr');
        
        if (rows.length === 0) {
            showAlert('No students to mark attendance for', 'warning');
            return;
        }

        let successCount = 0;
        let errorCount = 0;

        for (let row of rows) {
            const studentId = row.querySelector('.attendance-status').getAttribute('data-student-id');
            const status = row.querySelector('.attendance-status').value;
            const remarks = row.querySelector('.attendance-remarks').value;

            try {
                const response = await fetch(API_URL + 'attendance.php?action=mark-attendance', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ session_id: parseInt(sessionId), student_id: parseInt(studentId), status, remarks })
                });

                const result = await response.json();
                if (result.success) {
                    successCount++;
                } else {
                    errorCount++;
                    console.error('Error marking attendance for student', studentId, result.message);
                }
            } catch (err) {
                errorCount++;
                console.error('Error marking attendance for student', studentId, err);
            }
        }

        if (successCount > 0) {
            showAlert(`Attendance saved: ${successCount} students marked, ${errorCount} errors`, successCount > errorCount ? 'success' : 'warning');
            setTimeout(() => location.reload(), 1500);
        } else {
            showAlert('Error saving attendance', 'danger');
        }
    } catch (error) {
        console.error('Error saving attendance:', error);
        showAlert('Error saving attendance: ' + error.message, 'danger');
    }
}

async function viewDefaulters(courseId) {
    try {
        const response = await fetch(API_URL + `attendance.php?action=get-defaulters&course_id=${courseId}`);
        const data = await response.json();

        if (!data || !data.course) {
            showAlert('Error loading defaulters: ' + (data?.message || 'No data received'), 'danger');
            showFacultyDashboard();
            return;
        }

        const content = document.getElementById('content');
        if (!content) {
            console.error('Content container not found');
            return;
        }

        content.innerHTML = `
            <div>
                <div class="header">
                    <h1>Defaulter Students</h1>
                    <button class="btn btn-warning btn-small" onclick="sendDefaulterAlerts(${courseId})">Send Alerts to All</button>
                    <button class="btn btn-secondary btn-small" onclick="showFacultyDashboard()">Back</button>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Students with Attendance Below ${data.course.attendance_threshold}%</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Email</th>
                                        <th>Attendance %</th>
                                        <th>Threshold</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${data.defaulters && data.defaulters.length > 0 ?
                                        data.defaulters.map(student => `
                                            <tr class="status-absent">
                                                <td>${student.name}</td>
                                                <td>${student.email}</td>
                                                <td><strong>${student.attendance_percentage}%</strong></td>
                                                <td>${student.attendance_threshold}%</td>
                                                <td>
                                                    <button class="btn btn-warning btn-xs" onclick="sendDefaulterEmail('${student.email}', '${student.name}', '${data.course.course_name}', ${student.attendance_percentage}, ${data.course.attendance_threshold})">Send Email</button>
                                                </td>
                                            </tr>
                                        `).join('') :
                                        '<tr><td colspan="5" class="text-center">No defaulter students</td></tr>'
                                    }
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        `;
    } catch (error) {
        console.error('Error loading defaulters:', error);
        showAlert('Error loading defaulters: ' + error.message, 'danger');
        showFacultyDashboard();
    }
}

async function sendDefaulterAlerts(courseId) {
    try {
        const response = await fetch(API_URL + 'attendance.php?action=send-defaulter-alerts', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ course_id: courseId })
        });

        const data = await response.json();
        if (data.success) {
            showAlert(`${data.count} alert emails sent successfully!`, 'success');
        }
    } catch (error) {
        showAlert('Error sending alerts', 'danger');
    }
}

async function deleteCourse(courseId) {
    if (!confirm('Are you sure you want to delete this course?')) return;

    try {
        const response = await fetch(API_URL + 'courses.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ course_id: courseId })
        });

        const data = await response.json();
        if (data.success) {
            showAlert('Course deleted successfully', 'success');
            loadCourses();
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        showAlert('Error deleting course', 'danger');
    }
}

async function openCreateSessionModal(courseId) {
    closeModal('courseDetailsModal');
    document.getElementById('createSessionForm').dataset.courseId = courseId;
    openModal('createSessionModal');
}

// STUDENT FUNCTIONS

function showStudentDashboard() {
    const template = document.getElementById('studentDashboard');
    const clone = template.content.cloneNode(true);
    document.getElementById('content').innerHTML = '';
    document.getElementById('content').appendChild(clone);
    showStudentSection('enrolled');
}

function showStudentSection(section) {
    const enrolledSection = document.getElementById('enrolledCoursesSection');
    const availableSection = document.getElementById('availableCoursesSection');
    const requestsSection = document.getElementById('requestsSection');

    if (enrolledSection) enrolledSection.style.display = 'none';
    if (availableSection) availableSection.style.display = 'none';
    if (requestsSection) requestsSection.style.display = 'none';

    switch (section) {
        case 'enrolled':
            if (enrolledSection) enrolledSection.style.display = 'block';
            loadEnrolledCourses();
            break;
        case 'available':
            if (availableSection) availableSection.style.display = 'block';
            loadAvailableCourses();
            break;
        case 'requests':
            if (requestsSection) requestsSection.style.display = 'block';
            loadEnrollmentRequests();
            break;
    }
}

async function loadEnrolledCourses() {
    try {
        const response = await fetch(API_URL + 'courses.php?action=get-my-enrolled-courses');
        const data = await response.json();

        const tbody = document.getElementById('enrolledCoursesTableBody');
        if (tbody) {
            tbody.innerHTML = '';

            if (data.success && data.courses.length > 0) {
                data.courses.forEach(course => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${course.course_code}</td>
                        <td>${course.course_name}</td>
                        <td>${course.faculty_name}</td>
                        <td>${course.credits}</td>
                        <td>
                            <button class="btn btn-info btn-xs" onclick="viewMyAttendance(${course.id})">View Attendance</button>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center">No enrolled courses</td></tr>';
            }
        }
    } catch (error) {
        console.error('Error loading enrolled courses:', error);
    }
}

async function loadAvailableCourses() {
    try {
        const response = await fetch(API_URL + 'courses.php?action=get-all-courses');
        const data = await response.json();

        const tbody = document.getElementById('availableCoursesTableBody');
        if (tbody) {
            tbody.innerHTML = '';

            if (data.success && data.courses.length > 0) {
                data.courses.forEach(course => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${course.course_code}</td>
                        <td>${course.course_name}</td>
                        <td>${course.faculty_name}</td>
                        <td>${course.credits}</td>
                        <td>${course.attendance_threshold}%</td>
                        <td>
                            <button class="btn btn-success btn-xs" onclick="requestJoinCourse(${course.id})">Request Join</button>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center">No courses available</td></tr>';
            }
        }
    } catch (error) {
        console.error('Error loading available courses:', error);
    }
}

async function loadEnrollmentRequests() {
    try {
        const response = await fetch(API_URL + 'courses.php?action=get-enrollment-status');
        const data = await response.json();

        const tbody = document.getElementById('requestsTableBody');
        if (tbody) {
            tbody.innerHTML = '';

            if (data.success && data.requests.length > 0) {
                data.requests.forEach(request => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${request.course_name}</td>
                        <td><span class="badge ${getBadgeClass(request.enrollment_status)}">${request.enrollment_status}</span></td>
                        <td>${formatDate(request.enrolled_date)}</td>
                    `;
                    tbody.appendChild(row);
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="3" class="text-center">No pending requests</td></tr>';
            }
        }
    } catch (error) {
        console.error('Error loading requests:', error);
    }
}

async function requestJoinCourse(courseId) {
    try {
        const response = await fetch(API_URL + 'courses.php?action=request-join', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ course_id: courseId })
        });

        const data = await response.json();
        if (data.success) {
            showAlert('Request submitted successfully!', 'success');
            loadAvailableCourses();
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        showAlert('Error submitting request', 'danger');
    }
}

async function viewMyAttendance(courseId) {
    try {
        const response = await fetch(API_URL + `attendance.php?action=get-my-attendance&course_id=${courseId}`);
        const data = await response.json();

        const content = document.getElementById('content');
        const stats = data.stats || { present: 0, total: 0, percentage: 0 };

        const chartData = data.records ? data.records.map(r => ({ date: r.session_date, status: r.status })) : [];
        const presentCount = chartData.filter(r => r.status === 'present').length;
        const absentCount = chartData.filter(r => r.status === 'absent').length;

        content.innerHTML = `
            <div>
                <div class="header">
                    <h1>My Attendance</h1>
                    <button class="btn btn-secondary btn-small" onclick="showStudentDashboard()">Back to Dashboard</button>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-label">Total Sessions</div>
                        <div class="stat-value">${stats.total || 0}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Present</div>
                        <div class="stat-value">${presentCount}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Absent</div>
                        <div class="stat-value">${absentCount}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Overall %</div>
                        <div class="stat-value">${stats.percentage || 0}%</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Attendance Details</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${data.records && data.records.length > 0 ?
                                        data.records.map(record => `
                                            <tr class="status-${record.status}">
                                                <td>${formatDate(record.session_date)}</td>
                                                <td>${formatTime(record.session_time)}</td>
                                                <td><span class="badge ${getBadgeClass(record.status)}">${record.status}</span></td>
                                                <td>${record.remarks || '-'}</td>
                                            </tr>
                                        `).join('') :
                                        '<tr><td colspan="4" class="text-center">No attendance records</td></tr>'
                                    }
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        `;
    } catch (error) {
        showAlert('Error loading attendance', 'danger');
    }
}

// Initialize dashboard on load
document.addEventListener('DOMContentLoaded', initDashboard);
