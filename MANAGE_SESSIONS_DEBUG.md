# 🔧 DEBUGGING GUIDE: Manage Sessions Button Not Working

## Quick Diagnosis Steps

### Step 1: Check Browser Console for Errors
1. Open dashboard page
2. Press **F12** (or Right-click → Inspect) to open Developer Tools
3. Go to **Console** tab
4. Click the **Manage Sessions** button
5. Look for any red error messages in the console

**Screenshot what you see and report it**

---

### Step 2: Test API Connection
Open this page in your browser:
```
http://localhost/ams/debug-manage-sessions.html
```

1. Click **"Test API Call"** button
2. Check console output
3. Click **"Test Manage Sessions (Course ID 5)"** button
4. Report what you see in the output box

---

### Step 3: Check if courseDetailsModal Exists
Open browser console and run this command:
```javascript
console.log(document.getElementById('courseDetailsModal'));
```

**It should return an HTML element, not null**

---

### Step 4: Manually Test manageSessions Function
Open browser console and run:
```javascript
manageSessions(1)
```

**Expected:** If you're logged in as faculty, you should see a table with sessions.
**If error:** Check console for error message.

---

## What I've Fixed

✅ **Added defensive checks** to Modal functions
✅ **Added console logging** throughout manageSessions()
✅ **Added error handling** in viewCourseDetails()
✅ **Improved showAlert()** with fallback to alert()
✅ **Better API response validation**

---

## Common Issues & Solutions

### Issue: "showAlert is not defined"
**Cause:** helpers.js not loading
**Solution:** 
1. Check browser console for script loading errors
2. Refresh the page (Ctrl+F5)
3. Check that helpers.js exists at: `/ams/public/js/helpers.js`

### Issue: "API_URL is not defined"
**Cause:** helpers.js didn't load before dashboard.js
**Solution:**
1. Open dashboard.html
2. Scroll to bottom
3. Verify script order:
   ```html
   <script src="public/js/helpers.js"></script>
   <script src="public/js/dashboard.js"></script>
   <script src="public/js/additional-functions.js"></script>
   ```

### Issue: "courseDetailsContent is not found"
**Cause:** Modal HTML missing from dashboard.html
**Solution:**
1. Search dashboard.html for: `courseDetailsContent`
2. Should find: `<div id="courseDetailsContent">`
3. If missing, the modal definition is broken

### Issue: "manageSessions is not defined"
**Cause:** dashboard.js not loading
**Solution:**
1. Check browser console for loading errors
2. Refresh page
3. Check that dashboard.js exists

### Issue: "Attendence information is coming but cannot mark"
**Cause:** saveAttendance() function error
**Solution:**
1. Check browser console for error messages
2. Verify all students have valid ID numbers
3. Check that session_id is a valid number

---

## How to Report the Issue

When reporting, include:

1. **Screenshot of browser console (F12)** - Show any red errors
2. **Steps to reproduce:**
   - "I log in as faculty"
   - "I click 'My Courses'"
   - "I click 'View' on a course"
   - "I click 'Manage Sessions' and nothing happens"

3. **What you tried:**
   - Did you refresh the page?
   - Did you check console?
   - What error messages do you see?

4. **Run these commands in console and report results:**
   ```javascript
   console.log('API_URL:', API_URL)
   console.log('manageSessions function exists:', typeof manageSessions === 'function')
   console.log('courseDetailsModal:', document.getElementById('courseDetailsModal'))
   manageSessions(1)
   ```

---

## Technical Details of Recent Fixes

### 1. Modal Function Safety
```javascript
// BEFORE
function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
}
// Would crash if modalId doesn't exist

// AFTER
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
    } else {
        console.warn('Modal not found:', modalId);
    }
}
```

### 2. Added Console Logging
Every major step in manageSessions() now logs:
- Function start with courseId
- API URL being called
- Response status and data
- HTML rendering status

### 3. Better Error Messages
Users now see:
- What specifically failed (not just "Error")
- Original API response message
- Console errors for developers

---

## Browser Requirements

✅ **Works on:**
- Chrome 90+
- Firefox 88+
- Edge 90+
- Safari 14+

❌ **Issues with:**
- Internet Explorer (not supported)
- Very old browser versions

---

## Next Steps After Diagnosis

Once you identify the specific error message:

1. **Copy the exact error message**
2. **Copy the browser console output**
3. **Tell me which step fails:**
   - Does the button not respond at all?
   - Does the modal not open?
   - Does the table not appear?
   - Do you get an error message?

Then I can provide a more targeted fix.

---

## Quick Test Checklist

- [ ] F12 console shows no red errors
- [ ] http://localhost/ams/api/attendance.php is accessible
- [ ] courseDetailsModal element exists in HTML
- [ ] Manage Sessions button HTML is correct
- [ ] manageSessions function runs without errors
- [ ] API returns valid JSON with sessions array

---

**Once you run these tests, report back with:**
1. Any error messages from console
2. Output of debug page
3. What page/button you clicked when issue occurs
4. Whether page is refreshing or staying the same

This will help precisely identify what's wrong!
