<?php
session_start();
// Allow only admin users. By default, user with ID 1 is allowed for convenience.
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.html');
    exit;
}
$is_admin = false;
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $is_admin = true;
}
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] === 1) {
    $is_admin = true; // convenience fallback
}
if (!$is_admin) {
    http_response_code(403);
    echo 'Access denied. Admins only.';
    exit;
}
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Admin');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Panel | Kinetix Academy</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar-glass">
        <div class="logo" style="padding: 20px;">Kinetix<span>Academy</span></div>
        <nav class="sidebar-nav">
            <a href="../dashboard.php"><i class="fas fa-home"></i> Back to Dashboard</a>
            <a href="#" class="active"><i class="fas fa-user-shield"></i> Admin Panel</a>
            <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </aside>

    <main class="dashboard-content">
        <header class="dashboard-header">
            <div class="welcome-text">
                <h1>Admin Control Center</h1>
                <p>Manage users and platform settings</p>
            </div>
            <div class="user-profile">
                <span style="font-weight:bold; color:var(--primary); margin-right:10px;">ADMIN</span>
                <img src="../assets/images/pp-image.jpg" alt="Admin" class="avatar">
            </div>
        </header>

        <section class="glass-card" style="padding: 30px; margin-bottom: 30px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h2>Course Management</h2>
                <button id="btnShowAddCourse" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Course</button>
            </div>
            
            <div id="courseList" style="overflow-x:auto;">
                 <!-- Populated by JS -->
                 <p class="text-muted">Loading courses...</p>
            </div>
        </section>

        <!-- Add/Edit Course Modal -->
        <div id="courseModal" class="modal-overlay" style="display:none;">
            <div class="glass-card modal-content" style="max-width: 600px;">
                <button class="close-modal" id="closeCourseModal">&times;</button>
                <h3 id="modalTitle">Add New Course</h3>
                <form id="courseForm">
                    <input type="hidden" id="courseId" name="id">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" id="cTitle" name="title" required placeholder="e.g. Advanced React Patterns">
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select id="cCat" name="category" required>
                            <option value="dev">Development</option>
                            <option value="cyber">Cyber Security</option>
                            <option value="ai">AI & Data</option>
                        </select>
                    </div>
                    <div class="form-group">
                         <label>Level</label>
                         <select id="cLevel" name="level">
                            <option value="Beginner">Beginner</option>
                            <option value="Intermediate">Intermediate</option>
                            <option value="Hard">Hard</option>
                            <option value="Expert">Expert</option>
                         </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea id="cDesc" name="description" rows="3" required></textarea>
                    </div>
                    <div class="form-group two-col">
                        <div>
                            <label>Duration</label>
                            <input type="text" id="cDuration" name="duration" placeholder="e.g. 10h">
                        </div>
                        <div>
                            <label>XP Reward</label>
                            <input type="number" id="cXp" name="xp" value="500">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Thumbnail URL</label>
                        <input type="text" id="cThumb" name="thumbnail" placeholder="assets/images/course-thumb.jpg">
                    </div>
                    <div class="form-group">
                        <label>Skills (comma separated)</label>
                        <input type="text" id="cSkills" name="skills" placeholder="React, JS, CSS">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%">Save Course</button>
                </form>
            </div>
        </div>

        <section class="glass-card" style="padding: 30px; margin-bottom: 30px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h2>Student Enrollments</h2>
                <button id="btnLoadEnrollments" class="btn btn-primary"><i class="fas fa-sync"></i> Refresh</button>
            </div>
            <div id="enrollmentList" style="overflow-x:auto;">
                 <p class="text-muted">Click refresh to load enrollments...</p>
            </div>
        </section>

        <section class="glass-card" style="padding: 30px; margin-bottom: 30px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h2>Resource Management</h2>
                <button id="btnShowAddResource" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Resource</button>
            </div>
            
            <div id="resourceList" style="overflow-x:auto;">
                 <!-- Populated by JS -->
                 <p class="text-muted">Loading resources...</p>
            </div>
        </section>

        <section class="glass-card" style="padding: 30px; margin-bottom: 30px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h2>Registered Users</h2>
                <button id="loadUsers" class="btn btn-primary"><i class="fas fa-sync"></i> Refresh List</button>
            </div>
            
            <div id="users" style="overflow-x:auto;">
                <p class="text-muted">Click refresh to load users...</p>
            </div>
        </section>
        <!-- Lesson Management Modal -->
        <div id="lessonModal" class="modal-overlay" style="display:none;">
            <div class="glass-card modal-content" style="max-width: 800px;">
                <button class="close-modal" id="closeLessonModal">&times;</button>
                <h3 id="lessonModalTitle">Manage Lessons: <span id="targetCourseTitle"></span></h3>
                
                <div style="margin-bottom: 20px; display:flex; gap:10px;">
                    <button id="btnShowAddLesson" class="btn btn-primary btn-small"><i class="fas fa-plus"></i> Add Lesson</button>
                </div>

                <div id="lessonListTable" style="max-height: 300px; overflow-y:auto; margin-bottom:20px;">
                    <!-- Lessons table populated by JS -->
                </div>

                <!-- Add/Edit Lesson Form (Nested or shown when needed) -->
                <div id="lessonFormContainer" style="display:none; border-top:1px solid #eee; padding-top:20px;">
                    <h4 id="lessonFormTitle">Add Lesson</h4>
                    <form id="lessonForm">
                        <input type="hidden" id="lessonId" name="id">
                        <input type="hidden" id="lessonCourseId" name="course_id">
                        <div class="form-group">
                            <label>Lesson Title</label>
                            <input type="text" id="lTitle" name="title" required placeholder="e.g. 1.1 Introduction">
                        </div>
                        <div class="form-group">
                            <label>Video URL (YouTube/Embed)</label>
                            <input type="text" id="lVideo" name="video_url" placeholder="https://www.youtube.com/embed/...">
                        </div>
                        <div class="form-group">
                            <label>Resource PDF URL</label>
                            <input type="text" id="lPdf" name="pdf_url" placeholder="assets/docs/cheatsheet.pdf">
                        </div>
                        <div class="form-group">
                            <label>Order Index</label>
                            <input type="number" id="lOrder" name="order_index" value="0">
                        </div>
                        <div style="display:flex; gap:10px;">
                            <button type="submit" class="btn btn-primary">Save Lesson</button>
                            <button type="button" class="btn btn-outline" onclick="document.getElementById('lessonFormContainer').style.display='none'">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Resource Management Modal -->
        <div id="resourceModal" class="modal-overlay" style="display:none;">
            <div class="glass-card modal-content" style="max-width: 600px;">
                <button class="close-modal" id="closeResourceModal">&times;</button>
                <h3 id="resModalTitle">Add New Resource</h3>
                <form id="resourceForm">
                    <input type="hidden" id="resId" name="id">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" id="resTitle" name="title" required placeholder="e.g. Nmap Cheat Sheet">
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select id="resType" name="type" required>
                            <option value="pdf">PDF (Cheat Sheet)</option>
                            <option value="zip">ZIP (Code Lab)</option>
                            <option value="link">Link (Tool)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Short Description (e.g. PDF • 1.2 MB)</label>
                        <input type="text" id="resDesc" name="description" placeholder="PDF • 1.2 MB">
                    </div>
                    <div class="form-group">
                        <label>URL (Full path or external link)</label>
                        <input type="text" id="resUrl" name="url" required placeholder="assets/docs/file.pdf or https://...">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%">Save Resource</button>
                </form>
            </div>
        </div>
    </main>

  <script src="../assets/js/admin.js?v=<?php echo time(); ?>"></script>
</body>
</html>
