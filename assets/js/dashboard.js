document.addEventListener('DOMContentLoaded', async () => {
    const enrollmentContainer = document.getElementById('activeCoursesContainer');
    if (!enrollmentContainer) return;

    try {
        const response = await fetch('api/api_user_enrollments.php');
        
        // If 401, maybe redirect or just show empty?
        // But dashboard.php checks session, so we should be good unless session expired just now.
        
        const myEnrolledData = await response.json();

        if (!Array.isArray(myEnrolledData) || myEnrolledData.length === 0) {
             enrollmentContainer.innerHTML = `
                <div class="glass-card text-center" style="padding: 40px;">
                    <p>You haven't enrolled in any courses yet.</p>
                    <a href="courses.html" class="btn btn-primary" style="margin-top:15px">Browse Catalog</a>
                </div>`;
            return;
        }

        enrollmentContainer.innerHTML = myEnrolledData.map(course => {
            const progress = course.progress || 0;
            const next = escapeHtml(course.next || 'Start Learning');
            const iconClass = escapeHtml(course.icon || 'fas fa-book');
            const category = escapeHtml((course.cat || '').toUpperCase());
            const title = escapeHtml(course.title || 'Untitled Course');
            const courseId = escapeHtml(course.id || '');
            
            return `
            <div class="course-progress-card glass animate-in">
                <div class="course-info-row">
                    <div class="icon-circle" style="width:60px; height:60px;"><i class="${iconClass}"></i></div>
                    <div class="details">
                        <span class="tag">${category}</span>
                        <h3>${title}</h3>
                        <div class="progress-container">
                            <div class="progress-bar" data-width="${progress}%"></div>
                        </div>
                        <p class="progress-info">${progress}% Complete • Next: ${next}</p>
                    </div>
                    <a href="course-details.html?id=${encodeURIComponent(courseId)}" class="btn btn-primary">Resume</a>
                </div>
            </div>
            `;
        }).join('');

        // Trigger progress bar animation
        setTimeout(() => {
            document.querySelectorAll('.progress-bar').forEach(bar => {
                const w = bar.getAttribute('data-width') || '0%';
                bar.style.width = w;
            });
        }, 100);

    } catch (e) {
        console.error("Error loading dashboard courses:", e);
        enrollmentContainer.innerHTML = `<p style="text-align:center; color:red;">Failed to load your courses.</p>`;
    }
});
document.addEventListener('DOMContentLoaded', () => {
    // 1. Fetch Real Leaderboard Data from API
    fetch('api/api_scholars.php')
        .then(response => response.json())
        .then(data => {
            const listContainer = document.getElementById('leaderboardList');
            if (data.scholars && data.scholars.length > 0) {
                listContainer.innerHTML = data.scholars.map((user, index) => {
                    const escapedName = escapeHtml(user.name || '');
                    const escapedSkill = escapeHtml(user.skill || '');
                    const escapedJoined = escapeHtml(user.joined || '');
                    const escapedAvatar = escapeHtml(user.avatar || '');
                    return `
                    <div class="leader-item ${user.isMe ? 'me' : ''}" onclick="showScholarDetails('${escapedName.replace(/'/g, "\\'")}', '${escapedSkill.replace(/'/g, "\\'")}', '${escapedJoined.replace(/'/g, "\\'")}')" title="Click to view details">
                        <span class="rank">${index + 1}</span>
                        <img src="${escapedAvatar}" alt="user">
                        <div class="user-info" style="flex:1;">
                            <span class="name" style="display:block; font-weight:600;">${escapedName}</span>
                            <span class="skill-badge" style="font-size:0.75rem; color:var(--text-muted);">${escapedSkill}</span>
                        </div>
                        <span class="xp">${user.xp.toLocaleString()} XP</span>
                    </div>
                `;
                }).join('');
            } else {
                listContainer.innerHTML = '<p style="text-align:center; opacity:0.7;">No scholars yet. Be the first!</p>';
            }
        })
        .catch(err => {
            console.error('Failed to load scholars:', err);
            document.getElementById('leaderboardList').innerHTML = '<p style="color:red; text-align:center;">Failed to load.</p>';
        });

    // Simple interaction function (attach to window for onclick access)
    window.showScholarDetails = (name, skill, joined) => {
        // Escape HTML to prevent XSS
        const escapedName = escapeHtml(name || '');
        const escapedSkill = escapeHtml(skill || '');
        const escapedJoined = escapeHtml(joined || '');
        
        // Create simple modal or alert
        // Ideally we use a nice modal, but for now a standard alert or a custom overlay
        // Let's create a quick dynamic glass modal
        const modalHtml = `
            <div class="modal-overlay animate-pop" id="scholarModal" style="display:flex;">
                <div class="glass-card modal-content" style="max-width:400px; text-align:center;">
                    <button class="close-modal" onclick="document.getElementById('scholarModal').remove()">&times;</button>
                    <h3>${escapedName}</h3>
                    <p class="text-muted" style="margin-bottom:20px;">${escapedSkill}</p>
                    <div style="margin:20px 0; padding:15px; background:rgba(255,255,255,0.1); border-radius:15px;">
                        <p><strong>Member since:</strong> ${escapedJoined}</p>
                        <p><strong>Status:</strong> Active Scholar 🚀</p>
                    </div>
                    <button class="btn btn-primary" onclick="document.getElementById('scholarModal').remove()">Close</button>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', modalHtml);
    };
    
    // Helper function to escape HTML
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // 2. Generate Heatmap Squares (Last 28 days)
    const heatmap = document.getElementById('heatmap');
    if (heatmap) {
        for (let i = 0; i < 28; i++) {
            const level = Math.floor(Math.random() * 4); // Random intensity for demo
            const square = document.createElement('div');
            square.className = `sq level-${level}`;
            // Add tooltip info
            square.title = `Day ${i+1}: ${level * 2} lessons completed`;
            heatmap.appendChild(square);
        }
    }

    // 3. Profile Dropdown Logic
    const profileBtn = document.getElementById('profileDropdownBtn');
    const profileMenu = document.getElementById('profileDropdown');

    if (profileBtn && profileMenu) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileMenu.classList.toggle('show');
        });

        document.addEventListener('click', (e) => {
            if (!profileBtn.contains(e.target) && !profileMenu.contains(e.target)) {
                profileMenu.classList.remove('show');
            }
        });
    }
});