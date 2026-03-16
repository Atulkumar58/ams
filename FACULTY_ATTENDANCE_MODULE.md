# FACULTY ATTENDANCE MARKING MODULE

## Quick Start - 3 Steps to Mark Attendance

### Step 1: Access Dashboard
- Log in with your faculty email/password
- You'll see the Faculty Dashboard with your courses

### Step 2: Create an Attendance Session
1. Click on any course or use **"My Courses"** in sidebar
2. Click **"Manage Sessions"** button
3. Click **"+ New Session"** button
4. Fill in:
   - **Date**: When attendance is for
   - **Time**: Class time
   - **Description**: (Optional) What was taught
5. Click **"Create Session"**

### Step 3: Mark Attendance
1. Session appears in the list
2. Click **"Mark Attendance"** for that session
3. Table appears with all enrolled students
4. For each student, select:
   - ✓ **Present** - Attended
   - ✗ **Absent** - Did not attend
   - 📄 **Leave** - Approved absence
5. (Optional) Add remarks like "Late by 10 mins"
6. Click **"Save Attendance"**

---

## Features Available

### 1. MY COURSES (Sidebar)
- View all your courses
- See course details (code, name, credits, threshold)
- Click course to:
  - **View enrolled students** and their attendance %
  - **Manage Sessions** - Create or mark attendance
  - **View Defaulters** - See low attendance students

### 2. SESSIONS (Sidebar)
- Quick view of all sessions across courses
- Select a course
- Directly access "Manage Sessions"

### 3. DEFAULTERS (Sidebar)
- View all students below attendance threshold
- Select a course to see defaulters
- Send email alerts to low attendance students
- Send alerts to all defaulters at once

---

## Attendance Management Workflow

```
Login
  ↓
My Courses or Sessions or Defaulters
  ↓
Select Course
  ↓
For ATTENDANCE MARKING:
  - Click "Manage Sessions"
  - Create New Session (or use existing)
  - Click "Mark Attendance"
  - Select student status
  - Save Attendance
  ↓
For DEFAULTER ALERTS:
  - Click "View Defaulters"
  - Send email to select students or all
```

---

## Important Notes

### Sessions
- Once **"Complete"** button is clicked, session is locked
- Cannot edit attendance after completion
- Delete and recreate if needed

### Students
- Only **enrolled and approved** students appear
- Check enrollment requests in course details
- Must approve students before they get attendance marks

### Attendance Threshold
- Set when creating course (e.g., 75%)
- Can be changed anytime via course edit
- Automatically detects defaulters below threshold

### Emails
- Verification emails use configured SMTP
- Defaulter alerts are sent to student email
- Welcome email sent after email verification

---

## Dashboard Statistics

- **Total Courses**: Number of courses you created
- **Total Sessions**: Count of all attendance sessions
- **Defaulter Students**: Count of students below threshold

---

## Accessing the Attendance Guide

Inside the AMS, click on the dashboard info box link or visit:
```
http://localhost/ams/faculty-attendance-guide.html
```

---

## Troubleshooting

### "No students when marking attendance"
→ Check if students enrolled and are approved for course

### "Can't mark attendance after completing"
→ Sessions lock after completion. Delete/recreate if needed.

### "Attendance not saving"
→ Browser console (F12) shows errors. Check session still open.

### "Email not sending"
→ Configure SMTP in config/config.php with Gmail credentials

---

## Key Buttons in Attendance Module

| Button | Location | Action |
|--------|----------|--------|
| **Manage Sessions** | Course Details | View & create sessions |
| **Mark Attendance** | Session Row | Mark student attendance |
| **Save Attendance** | Attendance Table | Save all marked attendance |
| **Complete** | Session Row | Lock session (no more edits) |
| **View Defaulters** | Course Details | See low attendance students |
| **Send Email** | Defaulter List | Email individual student |
| **Send Alerts to All** | Defaulter Header | Email all defaulters |

---

## Best Practices

1. **Create sessions immediately** after class ends
2. **Mark attendance before end of day** while still fresh
3. **Complete sessions** when all marks are done
4. **Review defaulters weekly** and send proactive emails
5. **Set realistic threshold** (75-80% is standard)
6. **Document remarks** for absences (medical, permission, etc.)

---

## API Endpoints Used

For reference, these endpoints handle attendance:

- `POST /api/attendance.php?action=create-session` - Create session
- `GET /api/attendance.php?action=get-sessions` - List sessions
- `POST /api/attendance.php?action=mark-attendance` - Save attendance
- `GET /api/attendance.php?action=get-session-attendance` - View marks
- `GET /api/attendance.php?action=get-defaulters` - Get low attendance students
- `POST /api/attendance.php?action=send-defaulter-alerts` - Send alerts
- `POST /api/attendance.php?action=complete-session` - Lock session

---

Last Updated: March 2026
Attendance Management System v1.0
