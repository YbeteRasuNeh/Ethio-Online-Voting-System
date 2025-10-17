<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.html");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Ethio Online Voting</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --primary-color: #0D47A1; --sidebar-bg: #1a222f; --main-bg: #f4f7f6; --text-light: #f0f0f0; --border-color: #e0e0e0; }
        body { margin: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--main-bg); color: #333; }
        .admin-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background-color: var(--sidebar-bg); color: var(--text-light); flex-shrink: 0; display: flex; flex-direction: column; }
        .sidebar-header { padding: 1.5rem; text-align: center; background-color: rgba(0,0,0,0.2); font-size: 1.2rem; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; flex-grow: 1; }
        .sidebar-nav li a { display: flex; align-items: center; padding: 1rem 1.5rem; color: var(--text-light); text-decoration: none; transition: background-color 0.3s; border-left: 3px solid transparent; }
        .sidebar-nav li a:hover { background-color: rgba(255,255,255,0.05); }
        .sidebar-nav li a.active { background-color: var(--primary-color); border-left-color: #ffc107; }
        .sidebar-nav i { margin-right: 15px; width: 20px; text-align: center; }
        .main-content { flex-grow: 1; padding: 2rem; overflow-y: auto; }
        .view { display: none; }
        .view.active { display: block; animation: fadeIn 0.5s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        h1, h2 { margin-top: 0; margin-bottom: 2rem; color: var(--primary-color); }
        h2 { color: #333; border-bottom: 2px solid #eee; padding-bottom: 0.5rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { display: flex; align-items: center; background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card.pending { background: #fff3cd; color: #664d03; }
        .stat-card i { font-size: 2.5rem; color: var(--primary-color); margin-right: 1.5rem; }
        .stat-info { display: flex; flex-direction: column; }
        .stat-number { font-size: 2rem; font-weight: 700; }
        .stat-label { color: #6c757d; }
        .table-container { background: #fff; padding: 1rem; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); overflow-x: auto; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th, .admin-table td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color); white-space: nowrap; vertical-align: middle; }
        .admin-table th { background-color: #f8f9fa; font-weight: 600; }
        .admin-table img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #ddd; }
        .form-container { background: #fff; padding: 2rem; border-radius: 8px; margin-bottom: 2rem; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem; }
        .form-container label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
        .form-container input[type="text"], .form-container input[type="file"] { width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .form-grid .full-width { grid-column: 1 / -1; }
        .form-message { padding: 10px; margin-bottom: 1rem; border-radius: 5px; color: #fff; text-align: center; }
        .form-message.error { background-color: #dc3545; }
        .form-message.success { background-color: #28a745; }
        .btn { padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; font-weight: 700; transition: opacity 0.2s, transform 0.2s; }
        .btn:hover { opacity: 0.85; transform: scale(1.02); }
        .btn:disabled { background-color: #ccc !important; color: #666 !important; cursor: not-allowed; transform: none; }
        .btn-primary { background-color: var(--primary-color); color: white; }
        .btn-approve { background-color: #28a745; color: white; margin-right: 5px; }
        .btn-reject { background-color: #dc3545; color: white; }
        .btn-danger { background-color: #c82333; color: white; }
        .chart-container { margin-top: 3rem; background: #fff; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); height: 400px; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
            </div>
            <ul class="sidebar-nav">
                <li><a href="#" class="nav-link active" data-view="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="#" class="nav-link" data-view="voters"><i class="fas fa-users"></i> Voter Management</a></li>
                <li><a href="#" class="nav-link" data-view="candidates"><i class="fas fa-user-tie"></i> Candidates</a></li>
                <li><a href="#" class="nav-link" data-view="results"><i class="fas fa-chart-pie"></i> Election Results</a></li>
                <li><a href="#" class="nav-link" data-view="settings"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../api/logout.php?from=admin"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>
        <main class="main-content">
            <div id="dashboard-view" class="view active">
                <h1>Dashboard Overview</h1>
                <div class="stats-grid">
                    <div class="stat-card"><i class="fas fa-users"></i><div class="stat-info"><span class="stat-number" id="total-voters-count">0</span><span class="stat-label">Total Registered Users</span></div></div>
                    <div class="stat-card pending"><i class="fas fa-user-clock"></i><div class="stat-info"><span class="stat-number" id="pending-count">0</span><span class="stat-label">Pending Verifications</span></div></div>
                    <div class="stat-card"><i class="fas fa-vote-yea"></i><div class="stat-info"><span class="stat-number" id="total-votes-count">0</span><span class="stat-label">Total Votes Cast</span></div></div>
                    <div class="stat-card"><i class="fas fa-percentage"></i><div class="stat-info"><span class="stat-number" id="turnout-percentage">0%</span><span class="stat-label">Voter Turnout</span></div></div>
                </div>
                <div class="chart-container"><h2>Voter Demographics (by Gender)</h2><canvas id="gender-chart"></canvas></div>
            </div>
            <div id="voters-view" class="view">
                <h1>Voter Management</h1>
                <h2>Pending Verifications</h2>
                <div class="table-container">
                    <table class="admin-table" id="pending-voters-table">
                        <thead><tr><th>Full Name</th><th>Phone</th><th>National ID</th><th>Photo</th><th>Actions</th></tr></thead>
                        <tbody id="pending-voters-table-body"><tr><td colspan="5" style="text-align: center;">Loading...</td></tr></tbody>
                    </table>
                </div>
            </div>
            <div id="candidates-view" class="view">
                <h1>Candidate Management</h1>
                <div class="form-container">
                    <h2>Add New Candidate</h2>
                    <form id="add-candidate-form"><div id="candidate-form-message" class="form-message" style="display: none;"></div><div class="form-grid"><div><label for="candidate-name">Full Name:</label><input type="text" id="candidate-name" name="name" required></div><div><label for="candidate-party">Political Party:</label><input type="text" id="candidate-party" name="party" required></div><div><label for="candidate-photo">Candidate Photo:</label><input type="file" id="candidate-photo" name="photo" accept="image/*" required></div><div><label for="party-logo">Party Logo:</label><input type="file" id="party-logo" name="party_logo" accept="image/*" required></div><div class="full-width"><label for="candidate-constituency">Constituency:</label><input type="text" id="candidate-constituency" name="constituency" required></div></div><button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Candidate</button></form>
                </div>
                <h2>Existing Candidates</h2>
                <div class="table-container">
                    <table class="admin-table" id="candidates-table">
                        <thead><tr><th>Photo</th><th>Name</th><th>Party</th><th>Constituency</th><th>Actions</th></tr></thead>
                        <tbody id="candidates-table-body"><tr><td colspan="5" style="text-align: center;">Loading...</td></tr></tbody>
                    </table>
                </div>
            </div>

<!-- == ELECTION RESULTS VIEW == -->
<div id="results-view" class="view">
    <h1>Election Status & Results</h1>
    <div class="form-container">
        <h2>Election Control</h2>
        <div class="election-status-panel">
            <p>Current Status: <strong id="current-election-status" style="font-size: 1.2em;">Loading...</strong></p>
            <div id="election-controls" class="election-buttons">
                <button id="start-election-btn" class="btn btn-approve" style="display: none;">Start Election</button>
                <button id="end-election-btn" class="btn btn-danger" style="display: none;">End Election</button>
                <button id="reset-election-btn" class="btn btn-secondary" style="display: none;">Reset Election Data</button>
            </div>
            <p id="election-control-message" class="form-message" style="display:none;"></p>
        </div>
    </div>

    <!-- Live Results Display -->
    <div class="table-container">
        <h2>Live Vote Count</h2>
        <table class="admin-table" id="results-table">
            <thead>
                <tr>
                    <th>Candidate</th>
                    <th>Party</th>
                    <th>Vote Count</th>
                    <th>Percentage</th>
                </tr>
            </thead>
            <tbody id="results-table-body">
                <tr><td colspan="4" style="text-align: center;">Loading results...</td></tr>
            </tbody>
        </table>
    </div>

    <!-- Results Chart -->
    <div class="chart-container">
        <h2>Vote Distribution</h2>
        <canvas id="results-chart"></canvas>
    </div>
</div>
        
<!-- SETTINGS VIEW -->
<div id="settings-view" class="view">
    <h1>Admin Settings</h1>

    <!-- Change Password Form -->
    <div class="form-container">
        <h2>Change Admin Password</h2>
        <form id="change-password-form">
            <div id="password-change-message" class="form-message" style="display: none;"></div>
            <div class="form-grid" style="grid-template-columns: 1fr;"> 
                <div>
                    <label for="current-password">Current Password:</label>
                    <input type="password" id="current-password" name="current_password" required>
                </div>
                <div>
                    <label for="new-password">New Password:</label>
                    <input type="password" id="new-password" name="new_password" required>
                </div>
                <div>
                    <label for="confirm-password">Confirm New Password:</label>
                    <input type="password" id="confirm-password" name="confirm_password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save New Password</button>
        </form>
    </div>

    <!-- System Information Display -->
    <div class="table-container">
        <h2>System Information</h2>
        <table class="admin-table info-table">
            <tbody>
                <tr>
                    <td><strong>PHP Version</strong></td>
                    <td><?php echo phpversion(); ?></td>
                </tr>
                <tr>
                    <td><strong>Server Software</strong></td>
                    <td><?php echo $_SERVER['SERVER_SOFTWARE']; ?></td>
                </tr>
                <tr>
                    <td><strong>Max Upload Size</strong></td>
                    <td><?php echo ini_get('upload_max_filesize'); ?></td>
                </tr>
                <tr>
                    <td><strong>Session Path</strong></td>
                    <td><?php echo session_save_path(); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
        </main>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buildApiUrl = (fileName) => `../api/${fileName}`;

            // --- DOM Element Selection ---
            const navLinks = document.querySelectorAll('.nav-link');
            const views = document.querySelectorAll('.view');
            const pendingCountEl = document.getElementById('pending-count');
            const totalVotersCountEl = document.getElementById('total-voters-count');
            const totalVotesCountEl = document.getElementById('total-votes-count');
            const turnoutPercentageEl = document.getElementById('turnout-percentage');
            const genderChartCanvas = document.getElementById('gender-chart')?.getContext('2d');
            let genderPieChart;
            const pendingVotersTableBody = document.querySelector('#pending-voters-table-body');
            const addCandidateForm = document.getElementById('add-candidate-form');
            const candidatesTableBody = document.getElementById('candidates-table-body');
            const candidateFormMessage = document.getElementById('candidate-form-message');
            const electionStatusEl = document.getElementById('current-election-status');
const electionControlsDiv = document.getElementById('election-controls');
const startBtn = document.getElementById('start-election-btn');
const endBtn = document.getElementById('end-election-btn');
const resetBtn = document.getElementById('reset-election-btn');
const electionMsgEl = document.getElementById('election-control-message');
const resultsTableBody = document.getElementById('results-table-body');
const resultsChartCanvas = document.getElementById('results-chart')?.getContext('2d');
let resultsBarChart;
const changePasswordForm = document.getElementById('change-password-form');
const passwordChangeMsgEl = document.getElementById('password-change-message');

            // --- View Navigation Logic ---
            navLinks.forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    const viewId = link.getAttribute('data-view');
                    if (link.href.includes('admin_logout.php')) {
                        window.location.href = link.href;
                        return;
                    }
                    if (!viewId) return;

                    navLinks.forEach(l => l.classList.remove('active'));
                    views.forEach(v => v.classList.remove('active'));
                    link.classList.add('active');
                    const viewElement = document.getElementById(`${viewId}-view`);
                    if (viewElement) viewElement.classList.add('active');
                });
            });

            // --- Data Fetching & Rendering Functions ---

            function fetchDashboardStats() {
                fetch(buildApiUrl('admin_get_stats.php'))
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            const stats = data.stats;
                            pendingCountEl.textContent = stats.pendingVoters;
                            totalVotersCountEl.textContent = stats.totalRegistered;
                            totalVotesCountEl.textContent = stats.totalVotes;
                            turnoutPercentageEl.textContent = `${stats.turnout}%`;
                            renderGenderChart(stats.genderData);
                        }
                    }).catch(error => console.error("Error fetching dashboard stats:", error));
            }

            function renderGenderChart(genderData) {
                if (!genderChartCanvas || !genderData) return;
                const labels = genderData.map(item => item.gender.charAt(0).toUpperCase() + item.gender.slice(1));
                const counts = genderData.map(item => item.count);
                if (genderPieChart) genderPieChart.destroy();
                genderPieChart = new Chart(genderChartCanvas, {
                    type: 'pie',
                    data: {
                        labels,
                        datasets: [{ data: counts, backgroundColor: ['#36A2EB', '#FF6384', '#FFCE56'], borderColor: '#fff' }]
                    },
                    options: { responsive: true, maintainAspectRatio: false }
                });
            }

            function fetchPendingVoters() {
                if (!pendingVotersTableBody) return;
                pendingVotersTableBody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Loading...</td></tr>';
                fetch(buildApiUrl('admin_get_voters.php?status=pending'))
                    .then(res => res.json())
                    .then(data => {
                        pendingVotersTableBody.innerHTML = ''; 
                        if (data.success && Array.isArray(data.voters) && data.voters.length > 0) {
                            data.voters.forEach(voter => {
                                const imagePath = `../${voter.photo_path}`;
                                const row = document.createElement('tr');
                                row.dataset.id = voter.id;
                                row.innerHTML = `
                                    <td>${voter.first_name} ${voter.last_name}</td>
                                    <td>${voter.phone}</td>
                                    <td>${voter.fan}</td>
                                    <td><img src="${imagePath}" alt="Voter Photo"></td>
                                    <td>
                                        <button class="btn btn-approve" data-action="verified">Approve</button>
                                        <button class="btn btn-reject" data-action="rejected">Reject</button>
                                    </td>
                                `;
                                pendingVotersTableBody.appendChild(row);
                            });
                        } else {
                            pendingVotersTableBody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No pending verifications found.</td></tr>';
                        }
                    }).catch(error => console.error("Error fetching pending voters:", error));
            }

            // *** NEWLY ADDED FUNCTION ***
            function fetchAndDisplayCandidates() {
                if (!candidatesTableBody) return;
                candidatesTableBody.innerHTML = '<tr><td colspan="5" style="text-align: center;">Loading...</td></tr>';
                fetch(buildApiUrl('get_candidates.php'))
                    .then(res => res.json())
                    .then(data => {
                        candidatesTableBody.innerHTML = '';
                        if (data.success && data.candidates.length > 0) {
                            data.candidates.forEach(candidate => {
                                const imagePathPrefix = '../';
                                const row = document.createElement('tr');
                                row.dataset.id = candidate.id;
                                row.innerHTML = `
                                    <td><img src="${imagePathPrefix}${candidate.photo_path}" alt="${candidate.name}" style="width: 50px; height: 50px; border-radius: 50%;"></td>
                                    <td>${candidate.name}</td>
                                    <td><img src="${imagePathPrefix}${candidate.party_logo_path}" alt="${candidate.party}" style="width: 25px; height: auto; margin-right: 8px;"> ${candidate.party}</td>
                                    <td>${candidate.constituency}</td>
                                    <td><button class="btn btn-danger btn-sm" data-action="delete">Delete</button></td>
                                `;
                                candidatesTableBody.appendChild(row);
                            });
                        } else {
                            candidatesTableBody.innerHTML = '<tr><td colspan="5" style="text-align: center;">No candidates found. Add one above.</td></tr>';
                        }
                    }).catch(error => console.error("Error fetching candidates:", error));
            }
            function fetchElectionResults() {
    fetch(buildApiUrl('get_election_results.php'))
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                electionStatusEl.textContent = 'Error loading status';
                return;
            }

            // Update status text and buttons
            const status = data.status;
            let statusText = 'Unknown';
            if (status === 'not_started') statusText = 'Not Started';
            if (status === 'ongoing') statusText = 'Ongoing';
            if (status === 'finished') statusText = 'Finished';
            electionStatusEl.textContent = statusText;

            startBtn.style.display = (status === 'not_started') ? 'inline-block' : 'none';
            endBtn.style.display = (status === 'ongoing') ? 'inline-block' : 'none';
            resetBtn.style.display = (status === 'finished') ? 'inline-block' : 'none';

            // Populate results table
            resultsTableBody.innerHTML = '';
            if (data.results.length > 0) {
                data.results.forEach(res => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${res.name}</td>
                        <td>${res.party}</td>
                        <td>${res.vote_count}</td>
                        <td>${res.percentage}%</td>
                    `;
                    resultsTableBody.appendChild(row);
                });
            } else {
                resultsTableBody.innerHTML = '<tr><td colspan="4" style="text-align: center;">No votes have been cast yet.</td></tr>';
            }
            
            // Render results chart
            renderResultsChart(data.results);

        }).catch(error => console.error("Error fetching election results:", error));
}

function renderResultsChart(resultsData) {
    if (!resultsChartCanvas || !resultsData) return;
    const labels = resultsData.map(item => item.name);
    const counts = resultsData.map(item => item.vote_count);
    
    if (resultsBarChart) resultsBarChart.destroy();
    
    resultsBarChart = new Chart(resultsChartCanvas, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Vote Count',
                data: counts,
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y', // Makes it a horizontal bar chart
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { beginAtZero: true }
            }
        }
    });
}



            // --- Event Listeners for Actions ---

            if (pendingVotersTableBody) {
                pendingVotersTableBody.addEventListener('click', (e) => {
                    const button = e.target.closest('button');
                    if (!button) return;
                    const action = button.dataset.action;
                    if (action === 'verified' || action === 'rejected') {
                        const row = button.closest('tr');
                        const userId = row.dataset.id;
                        const formData = new FormData();
                        formData.append('user_id', userId);
                        formData.append('status', action);
                        row.querySelectorAll('button').forEach(btn => btn.disabled = true);
                        fetch(buildApiUrl('admin_update_status.php'), { method: 'POST', body: formData })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success) {
                                    row.remove();
                                    fetchDashboardStats();
                                } else {
                                    alert('Error: ' + data.message);
                                    row.querySelectorAll('button').forEach(btn => btn.disabled = false);
                                }
                            }).catch(error => {
                                console.error("Error updating voter status:", error);
                                row.querySelectorAll('button').forEach(btn => btn.disabled = false);
                            });
                    }
                });
            }
            if (electionControlsDiv) {
    electionControlsDiv.addEventListener('click', (e) => {
        const action = e.target.id?.replace('-election-btn', '');
        if (!['start', 'end', 'reset'].includes(action)) return;

        let confirmationText = `Are you sure you want to ${action} the election?`;
        if (action === 'reset') {
            confirmationText = "WARNING: This will delete ALL votes and reset the election. This cannot be undone. Are you absolutely sure?";
        }

        if (confirm(confirmationText)) {
            const formData = new FormData();
            formData.append('action', action);

            fetch(buildApiUrl('manage_election.php'), {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                electionMsgEl.textContent = data.message;
                electionMsgEl.className = `form-message ${data.success ? 'success' : 'error'}`;
                electionMsgEl.style.display = 'block';
                setTimeout(() => electionMsgEl.style.display = 'none', 4000);

                if (data.success) {
                    fetchElectionResults(); // Refresh the status and results
                }
            }).catch(error => console.error("Error managing election:", error));
        }
    });
}
if (changePasswordForm) {
    changePasswordForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(changePasswordForm);
        const submitButton = changePasswordForm.querySelector('button[type="submit"]');

        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

        fetch(buildApiUrl('change_admin_password.php'), {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            passwordChangeMsgEl.textContent = data.message;
            passwordChangeMsgEl.className = `form-message ${data.success ? 'success' : 'error'}`;
            passwordChangeMsgEl.style.display = 'block';

            if (data.success) {
                changePasswordForm.reset(); // Clear the form on success
                setTimeout(() => passwordChangeMsgEl.style.display = 'none', 4000);
            }
        })
        .catch(error => {
            console.error('Change Password Error:', error);
            passwordChangeMsgEl.textContent = 'A network or server error occurred.';
            passwordChangeMsgEl.className = 'form-message error';
            passwordChangeMsgEl.style.display = 'block';
        })
        .finally(() => {
            submitButton.disabled = false;
            submitButton.innerHTML = '<i class="fas fa-save"></i> Save New Password';
        });
    });
}


            
            // *** NEWLY ADDED EVENT LISTENER ***
            if (addCandidateForm) {
                addCandidateForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const formData = new FormData(addCandidateForm);
                    const submitButton = addCandidateForm.querySelector('button[type="submit"]');
                    submitButton.disabled = true;
                    submitButton.innerHTML = 'Adding...';
                    fetch(buildApiUrl('add_candidate.php'), { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            candidateFormMessage.textContent = data.message;
                            candidateFormMessage.className = `form-message ${data.success ? 'success' : 'error'}`;
                            candidateFormMessage.style.display = 'block';
                            if (data.success) {
                                addCandidateForm.reset();
                                fetchAndDisplayCandidates(); // Refresh the list
                                setTimeout(() => { candidateFormMessage.style.display = 'none'; }, 3000);
                            }
                        })
                        .finally(() => {
                            submitButton.disabled = false;
                            submitButton.innerHTML = '<i class="fas fa-plus"></i> Add Candidate';
                        });
                });
            }

            // *** NEWLY ADDED EVENT LISTENER ***
            if (candidatesTableBody) {
                candidatesTableBody.addEventListener('click', e => {
                    if (e.target.dataset.action === 'delete') {
                        const row = e.target.closest('tr');
                        const candidateId = row.dataset.id;
                        const candidateName = row.cells[1].textContent;
                        if (confirm(`Are you sure you want to delete the candidate "${candidateName}"? This cannot be undone.`)) {
                            const formData = new FormData();
                            formData.append('id', candidateId);
                            fetch(buildApiUrl('delete_candidate.php'), { method: 'POST', body: formData })
                                .then(res => res.json())
                                .then(data => {
                                    if (data.success) {
                                        row.remove();
                                    } else {
                                        alert('Error deleting candidate: ' + data.message);
                                    }
                                })
                                .catch(error => console.error('Delete candidate error:', error));
                        }
                    }
                });
            }

            // --- Initial Data Load ---
            fetchDashboardStats();
            fetchPendingVoters();
            fetchAndDisplayCandidates();
            fetchElectionResults();
        });
    </script>
</body>
</html>