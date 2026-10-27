/* Central site script: shared data, helpers and page initializers. */

(function () {
    "use strict";
  
    // 2) Utility: safe query
    function $$(sel, ctx) { return (ctx || document).querySelector(sel); }
    function $$$(sel, ctx) { return Array.from((ctx || document).querySelectorAll(sel)); }
  
    // 3) Toast Notification
    function showToast(message, duration = 3000) {
        let t = document.querySelector('.toast');
        if(!t) {
            t = document.createElement("div");
            t.className = "toast";
            document.body.appendChild(t);
        }
        t.textContent = message;
        requestAnimationFrame(() => t.classList.add("show"));
        setTimeout(() => {
          t.classList.remove("show");
        }, duration);
    }
    window.showToast = showToast;

    // 4) Enrollment Handler
    async function enrollUser(btnEl) {
        if (!btnEl) return;
        const courseId = btnEl.dataset.courseId;
        
        btnEl.disabled = true;
        btnEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enrolling...';

        try {
            const response = await fetch('api/enroll_course.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ courseId: courseId })
            });
            const result = await response.json();

            if (response.ok) {
                showToast(result.message || 'Enrolled successfully!');
                btnEl.innerHTML = "Enrolled ✓";
                btnEl.classList.add("enrolled");
                setTimeout(() => {
                    window.location.href = "my_learning.php";
                }, 900);
            } else {
                if (response.status === 401) {
                    showToast("Please sign in to enroll.");
                    setTimeout(() => window.location.href = "login.html", 1500);
                } else {
                    showToast(result.error || "Enrollment failed.");
                    btnEl.disabled = false;
                    btnEl.innerHTML = "Enroll Now";
                }
            }
        } catch (err) {
            console.error(err);
            showToast("Network error. Try again.");
            btnEl.disabled = false;
            btnEl.innerHTML = "Enroll Now";
        }
    }
    window.enrollUser = enrollUser;

    // 5) Course Hub Rendering helpers (Moved up to be available for fetchCourses)
    window.currentPath = window.currentPath || "all";
    window.searchQuery = window.searchQuery || "";

    window.filterPath = function (path, el) {
        window.currentPath = path;
        $$$(".path-card").forEach((c) => c.classList.remove("active"));
        if (el) el.classList.add("active");
        
        const titles = {
            'all': 'Featured Courses',
            'cyber': 'Cyber Security Tracks',
            'dev': 'Development Tracks',
            'ai': 'AI & Data Science'
        };
        const titleEl = document.getElementById('pathTitle');
        if(titleEl) titleEl.innerText = titles[path] || 'Courses';

        renderHub();
    };

    window.searchHub = function () {
        const searchInput = $$("#hubSearch");
        if (!searchInput) return;
        
        window.searchQuery = searchInput.value.toLowerCase();
        
        // If searching, we reset the path to 'all' to ensure a global search
        // This makes the search much more intuitive.
        if (window.searchQuery.length > 0 && window.currentPath !== "all") {
            window.currentPath = "all";
            // Update UI active state if search happens from a filtered view
            $$$(".path-card, .btn-sm").forEach((c) => {
                if (c.innerText.toLowerCase().includes('all') || c.onclick?.toString().includes("'all'")) {
                    c.classList.add("active");
                } else {
                    c.classList.remove("active");
                }
            });
            
            const titleEl = document.getElementById('pathTitle');
            if(titleEl) titleEl.innerText = 'Search Results';
        }
        
        renderHub();
    };

    window.renderHub = function () {
        const grid = $$("#hubGrid");
        if (!grid) return;

        const filtered = window.courseDatabase.filter((course) => {
          // If searching, search globally (ignore category) OR strictly within category
          // Users usually prefer global search if they are typing in a main bar. 
          // Let's stick to current category if one is selected, but match title/description/skills
          const matchesPath = window.currentPath === "all" || course.cat === window.currentPath;
          const q = (window.searchQuery || "").toLowerCase();
          
          const matchesSearch = !q || 
                              course.title.toLowerCase().includes(q) || 
                              (course.desc || "").toLowerCase().includes(q) ||
                              (course.skills || []).some(s => s.toLowerCase().includes(q));
                              
          return matchesPath && matchesSearch;
        });

        if (filtered.length === 0) {
            grid.innerHTML = `<div style="grid-column: 1/-1; text-align: center; color: rgba(255,255,255,0.5); padding: 50px;">
                <h3>No courses found</h3>
                <p>Try adjusting your search query.</p>
            </div>`;
            return;
        }

        const escapeHtml = (text) => {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        };
        
        grid.innerHTML = filtered.map((course) => {
            const escapedIcon = escapeHtml(course.icon || '');
            const escapedLevel = escapeHtml(course.level || '');
            const escapedTitle = escapeHtml(course.title || '');
            const escapedDesc = escapeHtml(course.desc || '');
            const escapedDuration = escapeHtml(course.duration || '');
            const escapedId = escapeHtml(course.id || '');
            const escapedSkills = (course.skills || []).map(s => escapeHtml(s));
            // Show Thumbnail if exists, else Icon
            const thumbnail = course.thumbnail ? `<img src="${course.thumbnail}" class="card-thumb">` : `<div class="icon-circle"><i class="${escapedIcon}"></i></div>`;
            
            return `
            <div class="premium-card animate-pop">
                ${thumbnail}
                <div class="card-meta">
                    <span class="level-tag">${escapedLevel}</span>
                    <span class="xp-tag">+${course.xp || 0} XP</span>
                </div>
                <h3>${escapedTitle}</h3>
                <p>${escapedDesc}</p>
                <div class="skill-tags">${escapedSkills.map((s) => `<span class="s-pill">${s}</span>`).join("")}</div>
                <div class="course-stats">
                    <span><i class="far fa-clock"></i> ${escapedDuration}</span>
                    <span><i class="fas fa-play-circle"></i> ${course.lessons || 10} Lessons</span>
                </div>
                <button class="btn-enroll" data-course-id="${escapedId}" data-course-title="${escapedTitle.replace(/"/g, "&quot;")}">
                    Enroll Now
                </button>
            </div>
        `;
        }).join("");

        $$$(".btn-enroll", grid).forEach((btn) => {
          btn.addEventListener("click", function (e) {
            enrollUser(e.currentTarget);
          });
        });
    };

    // 1) Central Course Database - Fetched from API
    window.courseDatabase = [];

    async function fetchCourses() {
        if (window.location.protocol === 'file:') {
            console.warn("⚠️ Running via file:// protocol. PHP APIs will not work. Please open this project via http://localhost/...");
            showToast("Open via localhost to see courses!");
            return;
        }
        try {
            const response = await fetch('api/api_courses.php');
            if (!response.ok) {
                throw new Error(`HTTP Error ${response.status}: ${response.statusText}`);
            }
            const data = await response.json();
            window.courseDatabase = data;
            if (window.renderHub) window.renderHub();
        } catch (error) {
            console.error('Failed to fetch courses:', error);
        }
    }
    fetchCourses();
  
    // 6) DOM Ready & Event Listeners
    document.addEventListener("DOMContentLoaded", function () {
      
      // -- Mobile Menu Toggles --

      // 1. Landing Page Navbar
      const mobileBtn = document.querySelector('.mobile-menu-btn');
      const navLinks = document.querySelector('.nav-links');
      if(mobileBtn && navLinks) {
          mobileBtn.addEventListener('click', () => {
              navLinks.classList.toggle('active');
              // Handle icon toggle: button might BE the icon or contain it
              const icon = mobileBtn.tagName === 'I' ? mobileBtn : mobileBtn.querySelector('i');
              if(icon) {
                  icon.classList.toggle('fa-bars');
                  icon.classList.toggle('fa-times');
              }
          });
      }

      // 2. Sidebar Toggles (Dashboard/Hub)
      const sidebarToggle = document.querySelector('.sidebar-toggle');
      const sidebar = document.querySelector('.sidebar-glass') || document.querySelector('.path-sidebar');
      if(sidebarToggle && sidebar) {
          sidebarToggle.addEventListener('click', () => {
              sidebar.classList.toggle('active');
          });
          
          // Close sidebar when clicking outside on mobile
          document.addEventListener('click', (e) => {
              if(window.innerWidth <= 768 && 
                 sidebar.classList.contains('active') && 
                 !sidebar.contains(e.target) && 
                 !sidebarToggle.contains(e.target)) {
                  sidebar.classList.remove('active');
              }
          });
      }

      // 3. Search Bar Event Listener
      const hubSearch = $$("#hubSearch");
      if(hubSearch) {
          hubSearch.addEventListener('input', () => {
              window.searchHub();
          });
      }

      // -- Init Logic --
      if ($$("#hubGrid")) { try { renderHub(); } catch (e) { console.warn("renderHub init failed", e); } }
      
      
      // Avatar Init
      const imgInput = $$("#imageUpload");
      const displayPic = $$("#displayPic");
      if (imgInput && displayPic) {
        imgInput.addEventListener("change", function () {
          const file = this.files && this.files[0];
          if (!file) return;
          const reader = new FileReader();
          reader.onload = function (e) {
            displayPic.src = e.target.result;
            localStorage.setItem("savedAvatar", e.target.result);
          };
          reader.readAsDataURL(file);
        });
        const saved = localStorage.getItem("savedAvatar");
        if (saved) displayPic.src = saved;
      }
    });

})();
