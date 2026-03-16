# Testing Guide for Attendance Management System

## Prerequisites
- Postman or similar API testing tool
- System running (Apache + MySQL active)
- Database created and seeded

## Test Data Preparation

### Test Faculty Account
```json
{
  "name": "Dr. John Smith",
  "email": "faculty@test.com",
  "password": "Test123456",
  "role": "faculty",
  "phone": "9999999999"
}
```

### Test Student Accounts
```json
{
  "name": "Alice Johnson",
  "email": "student1@test.com",
  "password": "Test123456",
  "role": "student",
  "phone": "1111111111"
}
```

```json
{
  "name": "Bob Wilson",
  "email": "student2@test.com",
  "password": "Test123456",
  "role": "student",
  "phone": "2222222222"
}
```

---

## Step-by-Step Testing

### Phase 1: Authentication Testing

#### Test 1.1: User Registration
```
Endpoint: POST http://localhost/ams/api/auth.php?action=register
Content-Type: application/json

Body:
{
  "name": "Dr. John Smith",
  "email": "faculty@test.com",
  "password": "Test123456",
  "confirmPassword": "Test123456",
  "role": "faculty",
  "phone": "9999999999"
}

Expected Response:
{
  "success": true,
  "message": "Registration successful",
  "token": "...",
  "user_id": 1
}

Check:
✓ User created in database
✓ Verification email sent
✓ is_verified = 0
```

#### Test 1.2: Email Verification
```
Endpoint: POST http://localhost/ams/api/auth.php?action=verify-email
Content-Type: application/json

Body:
{
  "email": "faculty@test.com",
  "token": "token_from_email"
}

Expected Response:
{
  "success": true,
  "message": "Email verified successfully"
}

Check:
✓ is_verified = 1
✓ verification_token = NULL
```

#### Test 1.3: Login
```
Endpoint: POST http://localhost/ams/api/auth.php?action=login
Content-Type: application/json

Body:
{
  "email": "faculty@test.com",
  "password": "Test123456"
}

Expected Response:
{
  "success": true,
  "message": "Login successful",
  "user": {
    "id": 1,
    "name": "Dr. John Smith",
    "role": "faculty",
    ...
  }
}

Check:
✓ Session created
✓ Can access protected endpoints
```

#### Test 1.4: Forgot Password
```
Endpoint: POST http://localhost/ams/api/auth.php?action=forgot-password
Content-Type: application/json

Body:
{
  "email": "faculty@test.com"
}

Expected Response:
{
  "success": true,
  "message": "If email exists, reset link sent"
}

Check:
✓ reset_token generated
✓ reset_token_expiry set
✓ Email sent with reset link
```

#### Test 1.5: Reset Password
```
Endpoint: POST http://localhost/ams/api/auth.php?action=reset-password
Content-Type: application/json

Body:
{
  "email": "faculty@test.com",
  "token": "reset_token_from_email",
  "password": "NewPassword123",
  "confirmPassword": "NewPassword123"
}

Expected Response:
{
  "success": true,
  "message": "Password reset successful"
}

Check:
✓ Password updated in database
✓ Can login with new password
✓ reset_token cleared
```

---

### Phase 2: Course Management Testing

#### Test 2.1: Create Course
```
Endpoint: POST http://localhost/ams/api/courses.php?action=create
Content-Type: application/json

Body:
{
  "course_code": "CS101",
  "course_name": "Introduction to Programming",
  "description": "Learn programming basics",
  "credits": 3,
  "max_students": 50,
  "threshold": 75
}

Expected Response:
{
  "success": true,
  "message": "Course created",
  "course_id": 1
}

Check:
✓ Course created with faculty_id
✓ course_code is unique
✓ All fields populated
```

#### Test 2.2: Get Faculty Courses
```
Endpoint: GET http://localhost/ams/api/courses.php?action=get-my-courses

Expected Response:
{
  "success": true,
  "courses": [
    {
      "id": 1,
      "faculty_id": 1,
      "course_code": "CS101",
      ...
    }
  ]
}

Check:
✓ Only faculty's courses returned
✓ All course details present
```

#### Test 2.3: Get All Courses
```
Endpoint: GET http://localhost/ams/api/courses.php?action=get-all-courses

Expected Response:
{
  "success": true,
  "courses": [
    {
      "id": 1,
      "course_code": "CS101",
      "faculty_name": "Dr. John Smith",
      ...
    }
  ]
}

Check:
✓ All courses visible
✓ Faculty names included
```

#### Test 2.4: Update Course
```
Endpoint: POST http://localhost/ams/api/courses.php?action=update
Content-Type: application/json

Body:
{
  "course_id": 1,
  "course_name": "Intro to Programming - Updated",
  "description": "Updated description",
  "credits": 4,
  "max_students": 60,
  "threshold": 80
}

Expected Response:
{
  "success": true,
  "message": "Course updated"
}

Check:
✓ Course details updated
✓ Only faculty can update own course
```

---

### Phase 3: Enrollment Testing

#### Test 3.1: Register Student
```
Register as Student:
{
  "name": "Alice Johnson",
  "email": "student1@test.com",
  "password": "Test123456",
  "confirmPassword": "Test123456",
  "role": "student",
  "phone": "1111111111"
}

Then verify email for student account
```

#### Test 3.2: Request to Join Course
```
Endpoint: POST http://localhost/ams/api/courses.php?action=request-join
Content-Type: application/json

Body:
{
  "course_id": 1
}

(Must be logged in as student)

Expected Response:
{
  "success": true,
  "message": "Request sent"
}

Check:
✓ Enrollment record created
✓ enrollment_status = 'pending'
```

#### Test 3.3: View Enrollment Requests
```
Endpoint: GET http://localhost/ams/api/courses.php?action=get-enrollment-requests?id=1

(Faculty endpoint)

Expected Response:
{
  "success": true,
  "requests": [
    {
      "id": 1,
      "name": "Alice Johnson",
      "email": "student1@test.com",
      "enrollment_id": 1,
      "enrollment_status": "pending"
    }
  ]
}

Check:
✓ Pending requests shown
✓ Faculty can see student details
```

#### Test 3.4: Approve Enrollment
```
Endpoint: POST http://localhost/ams/api/courses.php?action=approve-enrollment
Content-Type: application/json

Body:
{
  "enrollment_id": 1
}

Expected Response:
{
  "success": true,
  "message": "Enrollment approved"
}

Check:
✓ enrollment_status = 'approved'
✓ Student can now see course
```

---

### Phase 4: Session & Attendance Testing

#### Test 4.1: Create Session
```
Endpoint: POST http://localhost/ams/api/attendance.php?action=create-session
Content-Type: application/json

Body:
{
  "course_id": 1,
  "session_date": "2024-01-15",
  "session_time": "10:00:00",
  "description": "First class"
}

Expected Response:
{
  "success": true,
  "message": "Session created",
  "session_id": 1
}

Check:
✓ Session created
✓ status = 'pending'
✓ course_id linked
```

#### Test 4.2: Get Sessions
```
Endpoint: GET http://localhost/ams/api/attendance.php?action=get-sessions?course_id=1

Expected Response:
{
  "success": true,
  "sessions": [
    {
      "id": 1,
      "course_id": 1,
      "session_date": "2024-01-15",
      "session_time": "10:00:00",
      "description": "First class",
      "status": "pending"
    }
  ]
}

Check:
✓ All sessions listed
✓ Correct chronological order
```

#### Test 4.3: Mark Attendance
```
Endpoint: POST http://localhost/ams/api/attendance.php?action=mark-attendance
Content-Type: application/json

Body:
{
  "session_id": 1,
  "student_id": 2,
  "status": "present",
  "remarks": "Good attendance"
}

Expected Response:
{
  "success": true,
  "message": "Attendance marked"
}

Check:
✓ Attendance record created
✓ Status saved correctly
✓ Timestamp recorded
```

#### Test 4.4: Get Student Attendance
```
Endpoint: GET http://localhost/ams/api/attendance.php?action=get-my-attendance?course_id=1

(Student endpoint)

Expected Response:
{
  "success": true,
  "records": [
    {
      "id": 1,
      "session_id": 1,
      "student_id": 2,
      "status": "present",
      "remarks": "Good attendance",
      "session_date": "2024-01-15",
      "session_time": "10:00:00"
    }
  ],
  "stats": {
    "present": 1,
    "total": 1,
    "percentage": 100.00
  }
}

Check:
✓ Only user's attendance shown
✓ Percentage calculated correctly
```

---

### Phase 5: Defaulter Testing

#### Test 5.1: Mark Some Absences
Create additional sessions and mark some as absent:
```
Session 2: Mark Alice as absent
Session 3: Mark Alice as absent
Session 4: Mark Alice as present
```

This creates: 2 present out of 4 = 50%

#### Test 5.2: Get Defaulters
```
Endpoint: GET http://localhost/ams/api/attendance.php?action=get-defaulters?course_id=1

(Faculty endpoint, threshold=75%)

Expected Response:
{
  "success": true,
  "defaulters": [
    {
      "id": 2,
      "name": "Alice Johnson",
      "email": "student1@test.com",
      "attendance_percentage": 50.00,
      "attendance_threshold": 75
    }
  ],
  "course": {
    "course_name": "Introduction to Programming",
    "attendance_threshold": 75
  }
}

Check:
✓ Only students below threshold shown
✓ Percentage calculated correctly
✓ Correct course info included
```

#### Test 5.3: Send Defaulter Alerts
```
Endpoint: POST http://localhost/ams/api/attendance.php?action=send-defaulter-alerts
Content-Type: application/json

Body:
{
  "course_id": 1
}

Expected Response:
{
  "success": true,
  "message": "1 emails sent",
  "count": 1
}

Check:
✓ Email sent to student
✓ Email body correct
✓ Log recorded in email_logs table
```

---

## Test Scenarios

### Success Path Testing
- [ ] Register → Email Verify → Login → View Dashboard
- [ ] Faculty: Create Course → Student Request → Faculty Approve
- [ ] Faculty: Create Session → Mark Attendance → Complete Session
- [ ] Student: View Courses → View Attendance → Check Percentage

### Error Path Testing
- [ ] Register with duplicate email → Error
- [ ] Register with weak password → Error
- [ ] Login with wrong password → Error
- [ ] Access student dashboard as faculty → Redirect
- [ ] Approve non-existent enrollment → Error

### Edge Cases
- [ ] Mark attendance without creating session first
- [ ] Approve same student twice
- [ ] Create course with duplicate code
- [ ] Mark attendance after completing session
- [ ] View defaulters with 0% threshold

### Boundary Testing
- [ ] Max students limit
- [ ] Threshold = 0%
- [ ] Threshold = 100%
- [ ] Very long course name
- [ ] Special characters in description

---

## Performance Testing

### Load Testing
```
Tool: Apache JMeter or Artillery

Test 1: Multiple Concurrent Logins
- 100 users login simultaneously
- Measure: Response time, failures

Test 2: Attendance Marking
- 50 users marking attendance simultaneously
- Measure: Database lock, response time

Test 3: Report Generation
- 20 concurrent defaulter queries
- Measure: Server CPU, memory usage
```

### Response Time Targets
- Login: < 500ms
- Create Course: < 200ms
- Mark Attendance: < 300ms
- Get Attendance: < 400ms
- Send Email: < 5 seconds

---

## Security Testing

### SQL Injection Testing
```
Test: POST /api/courses.php?action=create
Body:
{
  "course_code": "'; DROP TABLE courses; --",
  "course_name": "Test"
}

Expected: Safe - prepared statements prevent
Actual: ✓
```

### XSS Testing
```
Test: POST /api/auth.php?action=register
Body:
{
  "name": "<script>alert('XSS')</script>",
  "email": "test@test.com"
}

Expected: Safe - input sanitized
Actual: ✓
```

### Authentication Testing
```
Test: Try to access /api/courses.php?action=get-students
Without Login: Should fail
With Login: Should succeed
As Student: Should fail
As Faculty: Should succeed
```

---

## Checklist for Complete Testing

### Unit Testing
- [ ] User registration works
- [ ] Email verification works
- [ ] Login/logout works
- [ ] Course CRUD works
- [ ] Enrollment requests work
- [ ] Session creation works
- [ ] Attendance marking works
- [ ] Defaulter calculation works
- [ ] Email sending works
- [ ] Password reset works

### Integration Testing
- [ ] Full registration flow
- [ ] Full enrollment flow
- [ ] Full attendance flow
- [ ] Full defaulter flow
- [ ] Multi-course enrollment
- [ ] Multiple sessions per course
- [ ] Concurrent operations

### UI Testing
- [ ] Forms validate correctly
- [ ] Error messages show
- [ ] Success messages show
- [ ] Responsive design works
- [ ] Navigation works
- [ ] Modals work
- [ ] Tables display correctly
- [ ] Buttons are functional

### Browser Testing
- [ ] Chrome (latest)
- [ ] Firefox (latest)
- [ ] Safari (if on Mac)
- [ ] Edge (on Windows)
- [ ] Mobile browsers

### Device Testing
- [ ] Desktop (1920x1080)
- [ ] Tablet (768x1024)
- [ ] Mobile (360x640)

---

## Test Report Template

```
TEST EXECUTION REPORT
=====================
Date: 2024-01-20
Tester: John Doe
Build: v1.0.0

SUMMARY:
Total Tests: 50
Passed: 48
Failed: 2
Blocked: 0
Pass Rate: 96%

FAILED TESTS:
1. Test ID: T-4.5 - Email sending timeout
   Severity: Medium
   Description: Email takes > 5 seconds
   Action: Check Gmail limits

2. Test ID: T-3.2 - Mobile form validation
   Severity: Low
   Description: Date picker misaligned
   Action: CSS fix needed

RECOMMENDATIONS:
- Optimize email queue
- Fix mobile CSS issues
- Add caching layer
- Implement rate limiting

Approved By: _____________
Date: _____________
```

---

This comprehensive testing guide ensures every feature works correctly!
