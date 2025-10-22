<?php
require_once 'config.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Smart Attendance Tracker</title>
    <link rel="stylesheet" href="styles.css">
    <!-- ✅ Improved Sidebar Footer -->
<style>
.sidebar-footer {
    margin-top: auto;
    padding: 15px;
    text-align: center;
    color: #000; /* solid black text */
    font-size: 0.9rem;
    font-weight: 600;
    background: inherit; /* same color as sidebar */
}
.sidebar-footer span {
    display: block;
    margin-top: 5px;
    font-size: 0.85rem;
    color: #000;
    line-height: 1.4;
}
</style>

</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <img style="width:200px;height:70px" src="logo1.png" alt="AttendEase Logo" />
        </div>
        <nav>
            <a href="dashboard.php" class="active">
                <span>📊</span> Dashboard
            </a>
            <a href="subjects.html">
                <span>📖</span> Subjects
            </a>
            <a href="timetable.html">
                <span>📅</span> Timetable
            </a>
            <a href="mark-attendance.html">
                <span>✅</span> Mark Attendance
            </a>
            <a href="reports.html">
                <span>📈</span> Reports
            </a>
            <a href="semester.html">
                <span>🔄</span> Semester
            </a>
            <a href="#" onclick="logout()">
                <span>🚪</span> Logout
            </a>
        </nav>

        <!-- ✅ Added footer here -->
        <div class="sidebar-footer">
            Made in Kakkanad 🌴  
            <span>by Arnold Shibu, Abhishikth S Mattam,<br>Alen Abhraham Saji, Alan Jophy</span>
        </div>
    </div>
    
    <div class="main-content">
        <header>
    <div class="header-flex">
        <!-- Hamburger added dynamically, or HTML: -->
        <!-- <button class="menu-toggle" aria-label="Toggle menu">☰</button> -->
        <h1>Welcome, <?php echo getUserName(); ?>!</h1>
    </div>
    <div class="header-info">
        <span id="currentDate"></span>
    </div>
</header>

        
        <div id="alert" class="alert" style="display: none;"></div>
        
        <!-- Overall Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: #667eea;">📚</div>
                <div class="stat-info">
                    <h3 id="totalClasses">0</h3>
                    <p>Total Classes</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #48bb78;">✅</div>
                <div class="stat-info">
                    <h3 id="attendedClasses">0</h3>
                    <p>Classes Attended</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #f56565;">✖️</div>
                <div class="stat-info">
                    <h3 id="missedClasses">0</h3>
                    <p>Classes Missed</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #ed8936;">📊</div>
                <div class="stat-info">
                    <h3 id="overallPercentage">0%</h3>
                    <p>Overall Attendance</p>
                </div>
            </div>
        </div>
        
        <!-- Threshold Alert -->
        <div id="thresholdAlert" class="threshold-alert" style="display: none;">
            <h3>⚠️ Attention Required!</h3>
            <p>The following subjects have attendance below 75%:</p>
            <div id="lowAttendanceList"></div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h2>Quick Actions</h2>
            </div>
            <div class="card-body">
                <div class="quick-actions">
                    <a href="mark-attendance.html" class="action-btn">
                        <span>✅</span>
                        Mark Today's Attendance
                    </a>
                    <a href="subjects.html" class="action-btn">
                        <span>📖</span>
                        Manage Subjects
                    </a>
                    <a href="timetable.html" class="action-btn">
                        <span>📅</span>
                        Setup Timetable
                    </a>
                    <a href="reports.html" class="action-btn">
                        <span>📈</span>
                        View Reports
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Subject-wise Attendance -->
        <div class="card">
            <div class="card-header">
                <h2>Subject-wise Attendance</h2>
            </div>
            <div class="card-body">
                <div id="subjectsList">
                    <p style="text-align: center; color: #999;">Loading...</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Display current date
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('currentDate').textContent = new Date().toLocaleDateString('en-US', dateOptions);
        
        // Logout function
        async function logout() {
            if (confirm('Are you sure you want to logout?')) {
                const formData = new FormData();
                formData.append('action', 'logout');
                
                await fetch('auth.php', {
                    method: 'POST',
                    body: formData
                });
                
                window.location.href = 'login.php';
            }
        }
        
        // Load overall summary
        async function loadOverallSummary() {
            try {
                const response = await fetch('attendance.php?action=overall_summary');
                const data = await response.json();
                
                if (data.success) {
                    const summary = data.summary;
                    document.getElementById('totalClasses').textContent = summary.total_classes || 0;
                    document.getElementById('attendedClasses').textContent = summary.classes_attended || 0;
                    document.getElementById('missedClasses').textContent = summary.classes_missed || 0;
                    document.getElementById('overallPercentage').textContent = (summary.overall_percentage || 0) + '%';
                    
                    const percentElement = document.getElementById('overallPercentage');
                    const percent = summary.overall_percentage || 0;
                    if (percent >= 75) {
                        percentElement.style.color = '#48bb78';
                    } else if (percent >= 65) {
                        percentElement.style.color = '#ed8936';
                    } else {
                        percentElement.style.color = '#f56565';
                    }
                }
            } catch (error) {
                console.error('Error loading overall summary:', error);
            }
        }
        
        // Load subject-wise summary
        async function loadSubjectSummary() {
            try {
                const response = await fetch('attendance.php?action=subject_summary');
                const data = await response.json();
                
                if (data.success) {
                    const subjects = data.summary;
                    const container = document.getElementById('subjectsList');
                    const lowAttendanceList = document.getElementById('lowAttendanceList');
                    
                    if (subjects.length === 0) {
                        container.innerHTML = '<p style="text-align: center; color: #999;">No subjects added yet. <a href="subjects.html">Add subjects</a></p>';
                        return;
                    }
                    
                    let html = '';
                    let lowAttendanceHtml = '';
                    let hasLowAttendance = false;
                    
                    subjects.forEach(subject => {
                        const percentage = subject.percentage || 0;
                        let statusClass = 'good';
                        let statusText = 'Good';
                        
                        if (percentage < 75) {
                            statusClass = 'critical';
                            statusText = 'Below Threshold';
                            hasLowAttendance = true;
                            lowAttendanceHtml += `
                                <div class="low-attendance-item">
                                    <strong>${subject.subject_name}</strong>: ${percentage}% 
                                    (${subject.classes_attended}/${subject.total_classes} classes)
                                </div>
                            `;
                        } else if (percentage < 85) {
                            statusClass = 'warning';
                            statusText = 'Needs Attention';
                        }
                        
                        html += `
                            <div class="subject-item">
                                <div class="subject-info">
                                    <h3>${subject.subject_name}</h3>
                                    <p>${subject.subject_code || 'No code'}</p>
                                </div>
                                <div class="subject-stats">
                                    <div class="attendance-bar">
                                        <div class="attendance-progress ${statusClass}" style="width: ${percentage}%"></div>
                                    </div>
                                    <div class="attendance-details">
                                        <span class="percentage ${statusClass}">${percentage}%</span>
                                        <span class="classes">${subject.classes_attended}/${subject.total_classes} classes</span>
                                        <span class="status ${statusClass}">${statusText}</span>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    
                    container.innerHTML = html;
                    
                    if (hasLowAttendance) {
                        lowAttendanceList.innerHTML = lowAttendanceHtml;
                        document.getElementById('thresholdAlert').style.display = 'block';
                    }
                }
            } catch (error) {
                console.error('Error loading subject summary:', error);
            }
        }
        
        // Initialize dashboard
        loadOverallSummary();
        loadSubjectSummary();
    </script>

    <!-- Mobile Menu Script -->
   <script>
document.addEventListener('DOMContentLoaded', function() {
    if (!document.querySelector('.menu-toggle')) {
        const menuToggle = document.createElement('button');
        menuToggle.className = 'menu-toggle';
        menuToggle.innerHTML = '☰';
        menuToggle.setAttribute('aria-label', 'Toggle menu');
        document.body.prepend(menuToggle);

        const overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.prepend(overlay);

        const sidebar = document.querySelector('.sidebar');

        // ✅ Show/Hide sidebar + toggle button
        menuToggle.addEventListener('click', function() {
            const isActive = sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            document.body.style.overflow = isActive ? 'hidden' : '';

            // Hide the 3-line button when sidebar is open
            menuToggle.style.display = isActive ? 'none' : 'block';
        });

        // ✅ Close sidebar when clicking outside
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
            menuToggle.style.display = 'block'; // show again when closed
        });

        // ✅ Hide sidebar when link is clicked (on mobile)
        if (window.innerWidth <= 768) {
            const navLinks = sidebar.querySelectorAll('nav a');
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                    menuToggle.style.display = 'block'; // show again
                });
            });
        }

        // ✅ Responsive handling on resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
                menuToggle.style.display = 'none'; // hide on desktop
            } else {
                menuToggle.style.display = 'block'; // show on mobile
            }
        });
    }
});
</script>

</body>
</html>
