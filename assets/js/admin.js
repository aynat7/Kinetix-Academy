document.addEventListener('DOMContentLoaded', function () {
  const btnLoadUsers = document.getElementById('loadUsers');
  if (btnLoadUsers) btnLoadUsers.addEventListener('click', loadUsers);
  
  const btnLoadEnrollments = document.getElementById('btnLoadEnrollments');
  if (btnLoadEnrollments) btnLoadEnrollments.addEventListener('click', loadEnrollments);
  
  // Initial Loads
  loadCourses();
  loadResources();
  
  // Modal handlers
  const modal = document.getElementById('courseModal');
  const btnAdd = document.getElementById('btnShowAddCourse');
  const btnClose = document.getElementById('closeCourseModal');
  
  if (btnAdd) btnAdd.onclick = () => openModal();
  if (btnClose) btnClose.onclick = () => modal.style.display = 'none';
  
  // Resource Modal handlers
  const resModal = document.getElementById('resourceModal');
  const btnAddRes = document.getElementById('btnShowAddResource');
  const btnCloseRes = document.getElementById('closeResourceModal');
  
  if (btnAddRes) btnAddRes.onclick = () => openResourceModal();
  if (btnCloseRes) btnCloseRes.onclick = () => resModal.style.display = 'none';

  window.onclick = (e) => { 
    if(e.target == modal) modal.style.display = 'none'; 
    if(e.target == resModal) resModal.style.display = 'none'; 
    if(e.target == document.getElementById('lessonModal')) document.getElementById('lessonModal').style.display = 'none';
  };

  // Course Form Submit
  const form = document.getElementById('courseForm');
  if (form) {
      form.onsubmit = async (e) => {
          e.preventDefault();
          const formData = new FormData(form);
          const data = Object.fromEntries(formData.entries());
          
          try {
              const res = await fetch('admin_api.php?action=save_course', {
                  method: 'POST',
                  headers: {'Content-Type': 'application/json'},
                  body: JSON.stringify(data)
              });
              const result = await res.json();
              if (result.status === 'success') {
                  modal.style.display = 'none';
                  loadCourses();
              } else {
                  alert('Error: ' + result.error);
              }
          } catch(err) {
              console.error(err);
              alert('Save failed.');
          }
      };
  }

  // Resource Form Submit
  const resForm = document.getElementById('resourceForm');
  if (resForm) {
      resForm.onsubmit = async (e) => {
          e.preventDefault();
          const formData = new FormData(resForm);
          const data = Object.fromEntries(formData.entries());
          
          try {
              const res = await fetch('admin_api.php?action=save_resource', {
                  method: 'POST',
                  headers: {'Content-Type': 'application/json'},
                  body: JSON.stringify(data)
              });
              const result = await res.json();
              if (result.status === 'success') {
                  resModal.style.display = 'none';
                  loadResources();
              } else {
                  alert('Error: ' + result.error);
              }
          } catch(err) {
              console.error(err);
              alert('Save failed.');
          }
      };
  }

  // Lesson Modal handlers
  const lessonModal = document.getElementById('lessonModal');
  const btnCloseLesson = document.getElementById('closeLessonModal');
  if (btnCloseLesson) btnCloseLesson.onclick = () => lessonModal.style.display = 'none';

  const btnShowAddLesson = document.getElementById('btnShowAddLesson');
  if (btnShowAddLesson) {
    btnShowAddLesson.onclick = () => {
        const form = document.getElementById('lessonForm');
        form.reset();
        document.getElementById('lessonId').value = '';
        document.getElementById('lessonCourseId').value = window.currentCourseId;
        document.getElementById('lessonFormTitle').innerText = 'Add Lesson';
        document.getElementById('lessonFormContainer').style.display = 'block';
    };
  }

  // Lesson Form Submit
  const lessonForm = document.getElementById('lessonForm');
  if (lessonForm) {
      lessonForm.onsubmit = async (e) => {
          e.preventDefault();
          const formData = new FormData(lessonForm);
          const data = Object.fromEntries(formData.entries());
          
          try {
              const res = await fetch('admin_api.php?action=save_lesson', {
                  method: 'POST',
                  headers: {'Content-Type': 'application/json'},
                  body: JSON.stringify(data)
              });
              const result = await res.json();
              if (result.status === 'success') {
                  document.getElementById('lessonFormContainer').style.display = 'none';
                  loadLessons(window.currentCourseId);
              } else {
                  alert('Error: ' + result.error);
              }
          } catch(err) {
              console.error(err);
              alert('Save failed.');
          }
      };
  }
});

function openModal(course = null) {
    const modal = document.getElementById('courseModal');
    const title = document.getElementById('modalTitle');
    const form = document.getElementById('courseForm');
    
    form.reset();
    
    if (course) {
        title.innerText = 'Edit Course';
        document.getElementById('courseId').value = course.id;
        document.getElementById('cTitle').value = course.title;
        document.getElementById('cCat').value = course.category;
        document.getElementById('cLevel').value = course.level;
        document.getElementById('cDesc').value = course.description || '';
        document.getElementById('cDuration').value = course.p_duration || '';
        document.getElementById('cXp').value = course.xp_reward || 0;
        document.getElementById('cThumb').value = course.thumbnail || '';
        document.getElementById('cSkills').value = course.skills_list || '';
    } else {
         title.innerText = 'Add New Course';
         document.getElementById('courseId').value = '';
    }
    
    modal.style.display = 'flex';
}

function openResourceModal(resource = null) {
    const modal = document.getElementById('resourceModal');
    const title = document.getElementById('resModalTitle');
    const form = document.getElementById('resourceForm');
    
    form.reset();
    
    if (resource) {
        title.innerText = 'Edit Resource';
        document.getElementById('resId').value = resource.id;
        document.getElementById('resTitle').value = resource.title;
        document.getElementById('resType').value = resource.type;
        document.getElementById('resDesc').value = resource.description || '';
        document.getElementById('resUrl').value = resource.url;
    } else {
         title.innerText = 'Add New Resource';
         document.getElementById('resId').value = '';
    }
    
    modal.style.display = 'flex';
}

function loadCourses() {
    const container = document.getElementById('courseList');
    if(!container) return;
    container.innerHTML = 'Loading...';
    
    fetch('admin_api.php?action=list_courses')
        .then(r => r.json())
        .then(data => {
            if(!data.courses || data.courses.length === 0) {
                container.innerHTML = 'No courses found.';
                return;
            }
            
            let html = `<table class="admin-users-table">
                <tr><th>ID</th><th>Title</th><th>Category</th><th>Level</th><th>Actions</th></tr>`;
                
            data.courses.forEach(c => {
                html += `<tr>
                    <td>${c.id}</td>
                    <td><b>${escapeHtml(c.title)}</b></td>
                    <td>${c.category}</td>
                    <td>${c.level}</td>
                    <td>
                        <button class="btn-small" onclick='editCourse(${JSON.stringify(c)})' title="Edit Course"><i class="fas fa-edit"></i></button>
                        <button class="btn-small success" onclick='manageLessons("${c.id}", "${escapeHtml(c.title)}")' title="Manage Lessons"><i class="fas fa-list"></i></button>
                        <button class="btn-small delete" onclick="deleteCourse(${JSON.stringify(c.id)})" title="Delete Course"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>`;
            });
            html += '</table>';
            container.innerHTML = html;
        })
        .catch(e => container.innerHTML = 'Error loading courses.');
}

function loadResources() {
    const container = document.getElementById('resourceList');
    if (!container) return;
    container.innerHTML = 'Loading...';
    
    fetch('admin_api.php?action=list_resources')
        .then(r => r.json())
        .then(data => {
            if(!data.resources || data.resources.length === 0) {
                container.innerHTML = 'No resources found.';
                return;
            }
            
            let html = `<table class="admin-users-table">
                <tr><th>ID</th><th>Title</th><th>Type</th><th>Actions</th></tr>`;
                
            data.resources.forEach(r => {
                html += `<tr>
                    <td>${r.id}</td>
                    <td><b>${escapeHtml(r.title)}</b></td>
                    <td>${r.type.toUpperCase()}</td>
                    <td>
                        <button class="btn-small" onclick='editResource(${JSON.stringify(r)})' title="Edit Resource"><i class="fas fa-edit"></i></button>
                        <button class="btn-small delete" onclick="deleteResource(${r.id})" title="Delete Resource"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>`;
            });
            html += '</table>';
            container.innerHTML = html;
        })
        .catch(e => container.innerHTML = 'Error loading resources.');
}

window.editResource = function(resource) {
    openResourceModal(resource);
};

window.deleteResource = async function(id) {
    if(!confirm('Are you sure you want to delete this resource?')) return;
    try {
        const res = await fetch(`admin_api.php?action=delete_resource&id=${id}`);
        const result = await res.json();
        if(result.status === 'success') loadResources();
        else alert('Error: ' + result.error);
    } catch(e) {
        alert('Delete failed');
    }
};

window.manageLessons = function(courseId, courseTitle) {
    window.currentCourseId = courseId;
    document.getElementById('targetCourseTitle').innerText = courseTitle;
    document.getElementById('lessonFormContainer').style.display = 'none';
    document.getElementById('lessonModal').style.display = 'flex';
    loadLessons(courseId);
};

function loadLessons(courseId) {
    const tableContainer = document.getElementById('lessonListTable');
    tableContainer.innerHTML = 'Loading lessons...';

    fetch(`admin_api.php?action=list_lessons&course_id=${courseId}`)
        .then(r => r.json())
        .then(data => {
            if (!data.lessons || data.lessons.length === 0) {
                tableContainer.innerHTML = '<p class="text-muted">No lessons found for this course.</p>';
                return;
            }

            let html = `<table class="admin-users-table" style="font-size:0.9rem;">
                <tr><th>Order</th><th>Title</th><th>Content</th><th>Actions</th></tr>`;
            
            data.lessons.forEach(l => {
                const hasVideo = l.video_url ? '<i class="fas fa-video" title="Video"></i> ' : '';
                const hasPdf = l.pdf_url ? '<i class="fas fa-file-pdf" title="PDF"></i> ' : '';
                
                html += `<tr>
                    <td>${l.order_index}</td>
                    <td>${escapeHtml(l.title)}</td>
                    <td>${hasVideo}${hasPdf}</td>
                    <td>
                        <button class="btn-small" onclick='editLesson(${JSON.stringify(l)})'><i class="fas fa-edit"></i></button>
                        <button class="btn-small delete" onclick="deleteLesson(${l.id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>`;
            });
            html += '</table>';
            tableContainer.innerHTML = html;
        })
        .catch(err => {
            tableContainer.innerHTML = 'Error loading lessons.';
        });
}

window.editLesson = function(lesson) {
    document.getElementById('lessonId').value = lesson.id;
    document.getElementById('lessonCourseId').value = lesson.course_id;
    document.getElementById('lTitle').value = lesson.title;
    document.getElementById('lVideo').value = lesson.video_url || '';
    document.getElementById('lPdf').value = lesson.pdf_url || '';
    document.getElementById('lOrder').value = lesson.order_index || 0;
    document.getElementById('lessonFormTitle').innerText = 'Edit Lesson';
    document.getElementById('lessonFormContainer').style.display = 'block';
};

window.deleteLesson = async function(id) {
    if(!confirm('Delete this lesson?')) return;
    try {
        const res = await fetch(`admin_api.php?action=delete_lesson&id=${id}`);
        const result = await res.json();
        if(result.status === 'success') loadLessons(window.currentCourseId);
        else alert('Error: ' + result.error);
    } catch(e) {
        alert('Delete failed');
    }
};

window.editCourse = function(course) { 
    openModal(course);
};

window.deleteCourse = async function(id) {
    if(!confirm('Are you sure you want to delete this course?')) return;
    try {
        const res = await fetch(`admin_api.php?action=delete_course&id=${id}`);
        const result = await res.json();
        if(result.status === 'success') loadCourses();
        else alert('Error: ' + result.error);
    } catch(e) {
        alert('Delete failed');
    }
};

function loadUsers() {
  const container = document.getElementById('users');
  if (!container) return;
  container.textContent = 'Loading...';

  fetch('admin_api.php?action=list_users')
    .then(resp => resp.json())
    .then(data => {
      if (data.error) {
        container.textContent = 'Error: ' + data.error;
        return;
      }
      const users = data.users || [];
      if (users.length === 0) {
        container.textContent = 'No users found.';
        return;
      }
      const table = document.createElement('table');
      table.className = 'admin-users-table';
      const header = document.createElement('tr');
      header.innerHTML = '<th>ID</th><th>Name</th><th>Email</th><th>Skill</th><th>Joined</th>';
      table.appendChild(header);
      users.forEach(u => {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td>${u.id}</td><td>${escapeHtml(u.name)}</td><td>${escapeHtml(u.email)}</td><td>${escapeHtml(u.skill_level||'')}</td><td>${escapeHtml(u.created_at||'')}</td>`;
        table.appendChild(tr);
      });
      container.innerHTML = '';
      container.appendChild(table);
    })
    .catch(err => {
      container.textContent = 'Fetch error: ' + err.message;
    });
}

function loadEnrollments() {
    const container = document.getElementById('enrollmentList');
    if(!container) return;
    container.innerHTML = 'Loading...';
    
    fetch('admin_api.php?action=list_enrollments')
        .then(r => r.json())
        .then(data => {
            if(!data.enrollments || data.enrollments.length === 0) {
                container.innerHTML = 'No enrollments found.';
                return;
            }
            
            let html = `<table class="admin-users-table">
                <tr><th>Date</th><th>User</th><th>Course</th><th>Progress</th></tr>`;
                
            data.enrollments.forEach(e => {
                html += `<tr>
                    <td>${escapeHtml(e.enrolled_at)}</td>
                    <td>${escapeHtml(e.email)}</td>
                    <td>${escapeHtml(e.course_title)}</td>
                    <td>${e.progress_percent}%</td>
                </tr>`;
            });
            html += '</table>';
            container.innerHTML = html;
        })
        .catch(e => container.innerHTML = 'Error loading enrollments.');
}

function escapeHtml(s) {
  if (!s) return '';
  return String(s).replace(/[&<>\"]/g, function (c) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
  });
}
