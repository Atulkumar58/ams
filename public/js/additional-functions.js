// Additional Dashboard Functions

// CREATE SESSION MODAL - Add this to dashboard.html after courseDetailsModal
`<div id="createSessionModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Create New Session</h2>
            <button class="modal-close" onclick="closeModal('createSessionModal')">&times;</button>
        </div>
        <form id="createSessionForm">
            <div class="form-group">
                <label for="sessionDate">Date</label>
                <input type="date" id="sessionDate" required>
            </div>
            <div class="form-group">
                <label for="sessionTime">Time</label>
                <input type="time" id="sessionTime" required>
            </div>
            <div class="form-group">
                <label for="sessionDescription">Description</label>
                <textarea id="sessionDescription" rows="2"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-small" onclick="closeModal('createSessionModal')">Cancel</button>
                <button type="submit" class="btn btn-primary btn-small">Create Session</button>
            </div>
        </form>
    </div>
</div>`

// Edit Course
async function editCourse(courseId) {
    try {
        const response = await fetch(API_URL + `courses.php?action=get-course&id=${courseId}`);
        const data = await response.json();

        if (data.success) {
            const course = data.course;
            document.getElementById('courseCode').value = course.course_code;
            document.getElementById('courseName').value = course.course_name;
            document.getElementById('description').value = course.description || '';
            document.getElementById('credits').value = course.credits;
            document.getElementById('maxStudents').value = course.max_students;
            document.getElementById('threshold').value = course.attendance_threshold;

            const form = document.getElementById('createCourseForm');
            form.onsubmit = async (e) => {
                e.preventDefault();
                await updateCourse(courseId, form);
            };

            openModal('createCourseModal');
        }
    } catch (error) {
        console.error('Error loading course:', error);
    }
}

async function updateCourse(courseId, form) {
    try {
        const response = await fetch(API_URL + 'courses.php?action=update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                course_id: courseId,
                course_name: document.getElementById('courseName').value,
                description: document.getElementById('description').value,
                credits: parseInt(document.getElementById('credits').value),
                max_students: parseInt(document.getElementById('maxStudents').value),
                threshold: parseInt(document.getElementById('threshold').value)
            })
        });

        const data = await response.json();
        if (data.success) {
            showAlert('Course updated successfully', 'success');
            closeModal('createCourseModal');
            loadCourses();
        } else {
            showAlert(data.message, 'danger');
        }
    } catch (error) {
        showAlert('Error updating course', 'danger');
    }
}

async function completeSession(sessionId) {
    try {
        const response = await fetch(API_URL + 'attendance.php?action=complete-session', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ session_id: sessionId })
        });

        const data = await response.json();
        if (data.success) {
            showAlert('Session marked as completed', 'success');
            location.reload();
        } else {
            showAlert('Error completing session', 'danger');
        }
    } catch (error) {
        showAlert('Error completing session', 'danger');
    }
}

async function deleteSession(sessionId) {
    if (!confirm('Are you sure you want to delete this session?')) return;

    try {
        const response = await fetch(API_URL + 'attendance.php?action=delete-session', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ session_id: sessionId })
        });

        const data = await response.json();
        if (data.success) {
            showAlert('Session deleted successfully', 'success');
            location.reload();
        } else {
            showAlert('Error deleting session', 'danger');
        }
    } catch (error) {
        showAlert('Error deleting session', 'danger');
    }
}

async function manageEnrollmentRequests(courseId) {
    closeModal('courseDetailsModal');

    try {
        const response = await fetch(API_URL + `courses.php?action=get-enrollment-requests&id=${courseId}`);
        const data = await response.json();

        if (!data) {
            showAlert('Error loading enrollment requests: No data received', 'danger');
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
                    <h1>Enrollment Requests</h1>
                    <button class="btn btn-secondary btn-small" onclick="showFacultyDashboard()">Back</button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${data.requests && data.requests.length > 0 ?
                                        data.requests.map(request => `
                                            <tr>
                                                <td>${request.name}</td>
                                                <td>${request.email}</td>
                                                <td>${request.phone || '-'}</td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <button class="btn btn-success btn-xs" onclick="approveEnrollment(${request.enrollment_id})">Approve</button>
                                                        <button class="btn btn-danger btn-xs" onclick="rejectEnrollment(${request.enrollment_id})">Reject</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        `).join('') :
                                        '<tr><td colspan="4" class="text-center">No pending requests</td></tr>'
                                    }
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        `;
    } catch (error) {
        console.error('Error loading requests:', error);
        showAlert('Error loading enrollment requests: ' + error.message, 'danger');
        showFacultyDashboard();
    }
}

async function approveEnrollment(enrollmentId) {
    try {
        const response = await fetch(API_URL + 'courses.php?action=approve-enrollment', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ enrollment_id: enrollmentId })
        });

        const data = await response.json();
        if (data.success) {
            showAlert('Enrollment approved!', 'success');
            location.reload();
        } else {
            showAlert('Error approving enrollment', 'danger');
        }
    } catch (error) {
        showAlert('Error approving enrollment', 'danger');
    }
}

async function rejectEnrollment(enrollmentId) {
    try {
        const response = await fetch(API_URL + 'courses.php?action=reject-enrollment', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ enrollment_id: enrollmentId })
        });

        const data = await response.json();
        if (data.success) {
            showAlert('Enrollment rejected!', 'success');
            location.reload();
        } else {
            showAlert('Error rejecting enrollment', 'danger');
        }
    } catch (error) {
        showAlert('Error rejecting enrollment', 'danger');
    }
}

async function sendDefaulterEmail(email, name, course, attendance, threshold) {
    alert(`Email will be sent to ${email} notifying them about their low attendance (${attendance}%) in ${course}.`);
}

// Add event listeners for forms
document.addEventListener('DOMContentLoaded', function () {
    // Create Course Form
    const createCourseForm = document.getElementById('createCourseForm');
    if (createCourseForm) {
        createCourseForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            try {
                const response = await fetch(API_URL + 'courses.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        course_code: document.getElementById('courseCode').value,
                        course_name: document.getElementById('courseName').value,
                        description: document.getElementById('description').value,
                        credits: parseInt(document.getElementById('credits').value),
                        max_students: parseInt(document.getElementById('maxStudents').value),
                        threshold: parseInt(document.getElementById('threshold').value)
                    })
                });

                const data = await response.json();
                if (data.success) {
                    showAlert('Course created successfully!', 'success');
                    closeModal('createCourseModal');
                    createCourseForm.reset();
                    loadCourses();
                } else {
                    showAlert(data.message, 'danger');
                }
            } catch (error) {
                showAlert('Error creating course', 'danger');
            }
        });
    }

    // Create Session Form
    const createSessionForm = document.getElementById('createSessionForm');
    if (createSessionForm) {
        createSessionForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const courseId = createSessionForm.dataset.courseId;

            try {
                const response = await fetch(API_URL + 'attendance.php?action=create-session', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        course_id: parseInt(courseId),
                        session_date: document.getElementById('sessionDate').value,
                        session_time: document.getElementById('sessionTime').value,
                        description: document.getElementById('sessionDescription').value
                    })
                });

                const data = await response.json();
                if (data.success) {
                    showAlert('Session created successfully!', 'success');
                    closeModal('createSessionModal');
                    createSessionForm.reset();
                    location.reload();
                } else {
                    showAlert(data.message, 'danger');
                }
            } catch (error) {
                showAlert('Error creating session', 'danger');
            }
        });
    }
});

// Load Sessions (for faculty)
// Load Sessions - Show all courses with their sessions
async function loadSessions() {
    try {
        const response = await fetch(API_URL + 'courses.php?action=get-my-courses');
        const data = await response.json();

        const content = document.getElementById('content');
        content.innerHTML = `
            <div>
                <div class="header">
                    <h1>All Sessions</h1>
                    <button class="btn btn-primary btn-small" onclick="showFacultyDashboard()">Back to Dashboard</button>
                </div>

                <div class="card">
                    <div class="card-body">
                        ${data.courses && data.courses.length > 0 ?
                            data.courses.map(course => `
                                <div class="course-card" style="margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 5px;">
                                    <h3>${course.course_name} (${course.course_code})</h3>
                                    <p><strong>Students Enrolled:</strong> ${course.enrolled_count || 0}</p>
                                    <div style="margin-top: 10px;">
                                        <button class="btn btn-info btn-small" onclick="manageSessions(${course.id})">Manage Sessions</button>
                                        <button class="btn btn-warning btn-small" onclick="viewDefaulters(${course.id})">View Defaulters</button>
                                    </div>
                                </div>
                            `).join('') :
                            '<p style="text-align: center;">No courses found. <a href="#" onclick="showFacultyDashboard()">Create a course first</a></p>'
                        }
                    </div>
                </div>
            </div>
        `;
    } catch (error) {
        console.error('Error loading sessions:', error);
        showAlert('Error loading sessions', 'danger');
    }
}

// Load Defaulters (for faculty) - Show all courses with defaulter counts
async function loadDefaulters() {
    try {
        const response = await fetch(API_URL + 'courses.php?action=get-my-courses');
        const data = await response.json();

        const content = document.getElementById('content');
        content.innerHTML = `
            <div>
                <div class="header">
                    <h1>Student Defaulters</h1>
                    <button class="btn btn-primary btn-small" onclick="showFacultyDashboard()">Back to Dashboard</button>
                </div>

                <div class="card">
                    <div class="card-body">
                        ${data.courses && data.courses.length > 0 ?
                            data.courses.map(course => `
                                <div class="course-card" style="margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 5px;">
                                    <h3>${course.course_name} (${course.course_code})</h3>
                                    <p><strong>Attendance Threshold:</strong> ${course.attendance_threshold}%</p>
                                    <p><strong>Students Enrolled:</strong> ${course.enrolled_count || 0}</p>
                                    <div style="margin-top: 10px;">
                                        <button class="btn btn-danger btn-small" onclick="viewDefaulters(${course.id})">View Defaulters</button>
                                    </div>
                                </div>
                            `).join('') :
                            '<p style="text-align: center;">No courses found. <a href="#" onclick="showFacultyDashboard()">Create a course first</a></p>'
                        }
                    </div>
                </div>
            </div>
        `;
    } catch (error) {
        console.error('Error loading defaulters:', error);
        showAlert('Error loading defaulters', 'danger');
    }
}

// ====== INDIVIDUAL ATTENDANCE MARKING MODULE ======
// Mark attendance one by one with detailed form

async function markAttendanceIndividual(sessionId) {
    try {
        const sessionResponse = await fetch(API_URL + `attendance.php?action=get-session&id=${sessionId}`);
        const sessionData = await sessionResponse.json();

        const courseId = sessionData.session.course_id;
        const courseStudentsResponse = await fetch(API_URL + `courses.php?action=get-students&id=${courseId}`);
        const courseStudentsData = await courseStudentsResponse.json();

        const attendanceResponse = await fetch(API_URL + `attendance.php?action=get-session-attendance&session_id=${sessionId}`);
        const attendanceData = await attendanceResponse.json();

        const content = document.getElementById('content');
        content.innerHTML = `
            <div>
                <div class="header">
                    <h1>Mark Attendance - One by One</h1>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn btn-info btn-small" onclick="markAttendance(${sessionId})">Switch to Bulk View</button>
                        <button class="btn btn-secondary btn-small" onclick="location.reload()">Back</button>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0; margin-bottom: 10px;">${sessionData.session.description || 'Attendance Session'}</h3>
                                <p style="margin: 0; color: #7f8c8d; font-size: 14px;">
                                    📅 ${formatDate(sessionData.session.session_date)} | 🕐 ${formatTime(sessionData.session.session_time)}
                                </p>
                            </div>
                            <div style="text-align: right; background: #ecf0f1; padding: 10px 15px; border-radius: 4px;">
                                <p style="margin: 0; font-size: 12px; color: #7f8c8d;">Students to mark</p>
                                <p style="margin: 0; font-size: 24px; font-weight: bold; color: #2c3e50;">${courseStudentsData.students.length}</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" id="individualAttendanceContainer">
                        <!-- Form will be loaded here -->
                    </div>
                </div>
            </div>
        `;

        // Load individual marking form
        loadIndividualAttendanceForm(courseStudentsData.students, attendanceData.records || [], sessionId);
    } catch (error) {
        console.error('Error loading individual attendance:', error);
        showAlert('Error loading attendance form', 'danger');
    }
}

function loadIndividualAttendanceForm(students, existingRecords, sessionId) {
    const container = document.getElementById('individualAttendanceContainer');
    
    if (students.length === 0) {
        container.innerHTML = '<p style="text-align: center; color: #7f8c8d;">No enrolled students for this course.</p>';
        return;
    }

    let html = `
        <div style="background: #f9f9f9; padding: 10px 15px; margin-bottom: 20px; border-radius: 4px; border-left: 4px solid #3498db;">
            <p style="margin: 0; color: #2c3e50; font-weight: bold;">✓ Mark each student's attendance below</p>
            <p style="margin: 5px 0 0 0; font-size: 12px; color: #7f8c8d;">Click 'Save' after each student or save all at the end</p>
        </div>

        <div id="studentsList" style="display: grid; gap: 15px;">
    `;

    students.forEach((student, index) => {
        const existingRecord = existingRecords.find(r => r.student_id === student.id);
        const currentStatus = existingRecord ? existingRecord.status : 'absent';
        const currentRemarks = existingRecord ? (existingRecord.remarks || '') : '';

        html += `
            <div class="attendance-form-card" style="background: white; padding: 15px; border: 2px solid #ecf0f1; border-radius: 4px; transition: all 0.3s;">
                <div style="display: grid; grid-template-columns: 1fr 2fr 1fr; gap: 15px; align-items: center;">
                    <!-- Student Info -->
                    <div>
                        <div style="font-size: 24px; background: #ecf0f1; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #2c3e50; font-weight: bold;">
                            ${student.name.charAt(0).toUpperCase()}
                        </div>
                        <div style="margin-top: 8px;">
                            <p style="margin: 0; font-weight: bold; color: #2c3e50;">${student.name}</p>
                            <p style="margin: 3px 0 0 0; font-size: 12px; color: #7f8c8d;">${student.email}</p>
                        </div>
                    </div>

                    <!-- Status Selection -->
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: bold; color: #2c3e50;">Attendance Status:</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px;">
                            <label style="display: flex; align-items: center; cursor: pointer; padding: 8px; border: 2px solid #ddd; border-radius: 4px; background: ${currentStatus === 'present' ? '#d5f4e6' : 'white'};">
                                <input type="radio" name="status_${student.id}" value="present" ${currentStatus === 'present' ? 'checked' : ''} style="margin-right: 5px;">
                                <span style="font-weight: bold; color: #27ae60;">✓ Present</span>
                            </label>
                            <label style="display: flex; align-items: center; cursor: pointer; padding: 8px; border: 2px solid #ddd; border-radius: 4px; background: ${currentStatus === 'absent' ? '#fadbd8' : 'white'};">
                                <input type="radio" name="status_${student.id}" value="absent" ${currentStatus === 'absent' ? 'checked' : ''} style="margin-right: 5px;">
                                <span style="font-weight: bold; color: #e74c3c;">✗ Absent</span>
                            </label>
                            <label style="display: flex; align-items: center; cursor: pointer; padding: 8px; border: 2px solid #ddd; border-radius: 4px; background: ${currentStatus === 'leave' ? '#fef5e7' : 'white'};">
                                <input type="radio" name="status_${student.id}" value="leave" ${currentStatus === 'leave' ? 'checked' : ''} style="margin-right: 5px;">
                                <span style="font-weight: bold; color: #f39c12;">📄 Leave</span>
                            </label>
                        </div>
                    </div>

                    <!-- Remarks -->
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: bold; color: #2c3e50; font-size: 13px;">Remarks:</label>
                        <input type="text" 
                            class="attendance-remarks-individual" 
                            data-student-id="${student.id}" 
                            placeholder="e.g., Late by 10 mins" 
                            value="${currentRemarks}"
                            style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px;">
                    </div>
                </div>
            </div>
        `;
    });

    html += `
        </div>

        <div style="margin-top: 30px; padding: 20px; background: #f9f9f9; border-radius: 4px; display: flex; gap: 10px; justify-content: center;">
            <button class="btn btn-primary btn-large" onclick="saveIndividualAttendance(${sessionId})">
                💾 Save All Attendance Records
            </button>
            <button class="btn btn-secondary btn-small" onclick="location.reload()">
                Cancel
            </button>
        </div>
    `;

    container.innerHTML = html;

    // Add live border coloring as user selects status
    students.forEach(student => {
        const radioButtons = document.querySelectorAll(`input[name="status_${student.id}"]`);
        const card = document.querySelector(`[data-student-id="${student.id}"]`).closest('.attendance-form-card');
        
        radioButtons.forEach(radio => {
            radio.addEventListener('change', (e) => {
                if (e.target.value === 'present') {
                    card.style.borderColor = '#27ae60';
                    card.style.background = '#f0fdf4';
                } else if (e.target.value === 'absent') {
                    card.style.borderColor = '#e74c3c';
                    card.style.background = '#fef5f5';
                } else if (e.target.value === 'leave') {
                    card.style.borderColor = '#f39c12';
                    card.style.background = '#fffbf0';
                }
            });
        });

        // Initialize colors
        const selectedRadio = document.querySelector(`input[name="status_${student.id}"]:checked`);
        if (selectedRadio) {
            selectedRadio.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
}

async function saveIndividualAttendance(sessionId) {
    try {
        const form = document.getElementById('individualAttendanceContainer');
        const radioButtons = form.querySelectorAll('input[type="radio"]:checked');
        
        if (radioButtons.length === 0) {
            showAlert('Please mark at least one student', 'warning');
            return;
        }

        showAlert('Saving attendance records...', 'info');

        const attendanceRecords = [];
        radioButtons.forEach(radio => {
            const studentId = radio.name.replace('status_', '');
            const status = radio.value;
            const remarks = document.querySelector(`.attendance-remarks-individual[data-student-id="${studentId}"]`).value;

            attendanceRecords.push({
                session_id: sessionId,
                student_id: parseInt(studentId),
                status: status,
                remarks: remarks
            });
        });

        // Save all records
        for (let record of attendanceRecords) {
            await fetch(API_URL + 'attendance.php?action=mark-attendance', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(record)
            });
        }

        showAlert(`✓ Successfully saved ${attendanceRecords.length} attendance records!`, 'success');
        setTimeout(() => location.reload(), 2000);
    } catch (error) {
        console.error('Error saving attendance:', error);
        showAlert('Error saving attendance', 'danger');
    }
}

// ====== QUICK MARK ATTENDANCE ======
async function quickMarkAttendance() {
    try {
        console.log('Loading quick mark attendance...');
        
        // Get all faculty courses
        const response = await fetch(API_URL + 'courses.php?action=get-my-courses');
        const data = await response.json();

        if (!data.success || !data.courses || data.courses.length === 0) {
            showAlert('No courses found. Please create a course first.', 'warning');
            return;
        }

        const content = document.getElementById('content');
        
        // Create course selection UI
        content.innerHTML = `
            <div>
                <div class="header">
                    <h1>⚡ Quick Mark Attendance</h1>
                    <button class="btn btn-secondary btn-small" onclick="showFacultyDashboard()">Back to Dashboard</button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div style="background: #f0f7ff; padding: 15px; border-radius: 4px; margin-bottom: 20px; border-left: 4px solid #3498db;">
                            <h3 style="margin-top: 0; color: #2c3e50;">Step 1: Select a Course</h3>
                            <p style="margin: 10px 0; color: #555;">Choose the course for which you want to mark attendance</p>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px;" id="coursesList">
                            ${data.courses.map(course => `
                                <div style="background: white; border: 2px solid #e0e0e0; border-radius: 4px; padding: 15px; cursor: pointer; transition: all 0.3s;" 
                                     onclick="showCourseSessions(${course.id}, '${course.course_name}')">
                                    <h3 style="margin-top: 0; color: #2c3e50;">${course.course_name}</h3>
                                    <p style="margin: 10px 0; color: #7f8c8d;"><strong>Code:</strong> ${course.course_code}</p>
                                    <p style="margin: 10px 0; color: #7f8c8d;"><strong>Students Enrolled:</strong> ${course.enrolled_count || 0}</p>
                                    <button class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                                        📚 Select Course
                                    </button>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            </div>
        `;

    } catch (error) {
        console.error('Error loading quick mark attendance:', error);
        showAlert('Error loading courses: ' + error.message, 'danger');
    }
}

// Show sessions for selected course
async function showCourseSessions(courseId, courseName) {
    try {
        console.log('Loading sessions for course:', courseId);
        
        // Get sessions for this course
        const response = await fetch(API_URL + `attendance.php?action=get-sessions&course_id=${courseId}`);
        const data = await response.json();

        if (!data.success) {
            showAlert('Error loading sessions', 'danger');
            return;
        }

        const content = document.getElementById('content');
        const sessions = data.sessions || [];

        content.innerHTML = `
            <div>
                <div class="header">
                    <h1>⚡ Quick Mark Attendance - ${courseName}</h1>
                    <button class="btn btn-secondary btn-small" onclick="quickMarkAttendance()">← Back to Courses</button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div style="background: #f0f7ff; padding: 15px; border-radius: 4px; margin-bottom: 20px; border-left: 4px solid #3498db;">
                            <h3 style="margin-top: 0; color: #2c3e50;">Step 2: Select a Session</h3>
                            <p style="margin: 10px 0; color: #555;">Choose the session for which you want to mark attendance</p>
                        </div>

                        ${sessions.length > 0 ? `
                            <div style="display: grid; gap: 10px;">
                                ${sessions.map(session => `
                                    <div style="background: white; border: 2px solid #e0e0e0; border-radius: 4px; padding: 15px; transition: all 0.3s;">
                                        <div style="display: flex; justify-content: space-between; align-items: center;">
                                            <div>
                                                <h3 style="margin: 0; color: #2c3e50;">${session.description || 'Session'}</h3>
                                                <p style="margin: 5px 0; color: #7f8c8d; font-size: 13px;">
                                                    📅 ${formatDate(session.session_date)} | 🕐 ${formatTime(session.session_time)} | 
                                                    Status: <span style="color: ${session.status === 'completed' ? '#27ae60' : '#f39c12'};">${session.status}</span>
                                                </p>
                                            </div>
                                            <div style="display: flex; gap: 10px;">
                                                <button class="btn btn-info btn-small" onclick="markAttendance(${session.id})">
                                                    📋 Bulk Mark
                                                </button>
                                                <button class="btn btn-primary btn-small" onclick="markAttendanceIndividual(${session.id})">
                                                    👤 One by One
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        ` : `
                            <div style="background: #fff3cd; padding: 15px; border-radius: 4px; color: #856404; text-align: center;">
                                <p style="margin: 0;">No sessions created yet for this course.</p>
                                <p style="margin: 10px 0; font-size: 13px;">Create a session first to mark attendance.</p>
                                <button class="btn btn-warning btn-small" onclick="quickMarkAttendance()">← Back to Courses</button>
                            </div>
                        `}
                    </div>
                </div>
            </div>
        `;

    } catch (error) {
        console.error('Error loading sessions:', error);
        showAlert('Error loading sessions: ' + error.message, 'danger');
    }
}
