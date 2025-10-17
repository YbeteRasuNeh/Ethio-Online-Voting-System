document.addEventListener('DOMContentLoaded', () => {
    // -- 1. CONFIGURATION & SETUP
    const basePath = "/Ethio Online Voting";
    const buildUrl = (path) => `${basePath}/${path}`;

    // -- 2. DOM ELEMENT SELECTION (Declared only ONCE)
    const navLinks = document.querySelectorAll('.nav-link');
    const views = document.querySelectorAll('.view');
    const pendingCountEl = document.getElementById('pending-count');
    const totalVotersCountEl = document.getElementById('total-voters-count');
    const totalVotesCountEl = document.getElementById('total-votes-count');
    const turnoutPercentageEl = document.getElementById('turnout-percentage');
    const genderChartCanvasEl = document.getElementById('gender-chart');
    const genderChartCanvas = genderChartCanvasEl ? genderChartCanvasEl.getContext('2d') : null;
    let genderPieChart;
    const pendingVotersTableBody = document.querySelector('#pending-voters-table-body');
    const addCandidateForm = document.getElementById('add-candidate-form');
    const candidatesTableBody = document.getElementById('candidates-table-body');
    const candidateFormMessage = document.getElementById('candidate-form-message');

    // -- 3. VIEW NAVIGATION LOGIC
    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const viewId = link.getAttribute('data-view');

            if (!viewId) {
                window.location.href = link.href;
                return;
            }

            navLinks.forEach(l => l.classList.remove('active'));
            views.forEach(v => v.classList.remove('active'));
            link.classList.add('active');
            const viewElement = document.getElementById(`${viewId}-view`);
            if (viewElement) {
                viewElement.classList.add('active');
            }
        });
    });

    // -- 4. FUNCTIONS (Data Fetching & Rendering)
    function fetchDashboardStats() {
        fetch(buildUrl('api/admin_get_stats.php'))
            .then(res => { if (!res.ok) throw new Error(res.statusText); return res.json(); })
            .then(data => {
                if (data.success) {
                    const stats = data.stats;
                    pendingCountEl.textContent = stats.pendingVoters;
                    totalVotersCountEl.textContent = stats.totalVoters;
                    totalVotesCountEl.textContent = stats.totalVotes;
                    turnoutPercentageEl.textContent = `${stats.turnout}%`;
                    renderGenderChart(stats.genderData);
                }
            })
            .catch(error => console.error("Error fetching dashboard stats:", error));
    }

    function renderGenderChart(genderData) {
        if (!genderChartCanvas) return;
        const labels = genderData.map(item => item.gender.charAt(0).toUpperCase() + item.gender.slice(1));
        const counts = genderData.map(item => item.count);
        if (genderPieChart) genderPieChart.destroy();
        genderPieChart = new Chart(genderChartCanvas, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [{
                    data: counts,
                    backgroundColor: ['rgba(54, 162, 235, 0.8)', 'rgba(255, 99, 132, 0.8)'],
                    borderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    // --- Voter Management Functions ---
    function fetchPendingVoters() {
        if (!pendingVotersTableBody) return;
        pendingVotersTableBody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Loading...</td></tr>';
        fetch(buildUrl('api/admin_get_voters.php?status=pending'))
            .then(res => res.json())
            .then(data => {
                pendingVotersTableBody.innerHTML = '';
                if (data.success && data.voters.length > 0) {
                    data.voters.forEach(voter => {
                        const row = document.createElement('tr');
                        row.dataset.id = voter.id;
                        row.innerHTML = `
                            <td>${voter.first_name} ${voter.last_name}</td>
                            <td>${voter.phone}</td>
                            <td>${voter.fan}</td>
                            <td><img src="${buildUrl(voter.photo_path)}" alt="Photo"></td>
                            <td>
                                <button class="btn btn-approve" data-action="verified">Approve</button>
                                <button class="btn btn-reject" data-action="rejected">Reject</button>
                            </td>
                        `;
                        pendingVotersTableBody.appendChild(row);
                    });
                } else {
                    pendingVotersTableBody.innerHTML = `<tr><td colspan="5" style="text-align:center;">No pending verifications found.</td></tr>`;
                }
            })
            .catch(error => {
                pendingVotersTableBody.innerHTML = `<tr><td colspan="5" style="text-align:center; color: red;">Error loading data.</td></tr>`;
            });
    }

    // --- Candidate Management Functions ---
    function fetchAndDisplayCandidates() {
        if (!candidatesTableBody) return;
        candidatesTableBody.innerHTML = '<tr><td colspan="5" style="text-align: center;">Loading...</td></tr>';
        fetch(buildUrl('api/get_candidates.php'))
            .then(res => res.json())
            .then(data => {
                candidatesTableBody.innerHTML = '';
                if (data.success && data.candidates.length > 0) {
                    data.candidates.forEach(candidate => {
                        const row = document.createElement('tr');
                        row.dataset.id = candidate.id;
                        row.innerHTML = `
                            <td><img src="${buildUrl(candidate.photo_path)}" alt="${candidate.name}" style="width: 50px; height: 50px; border-radius: 50%;"></td>
                            <td>${candidate.name}</td>
                            <td><img src="${buildUrl(candidate.party_logo_path)}" alt="${candidate.party}" style="width: 25px; height: auto; margin-right: 8px;"> ${candidate.party}</td>
                            <td>${candidate.constituency}</td>
                            <td><button class="btn btn-danger btn-sm" data-action="delete">Delete</button></td>
                        `;
                        candidatesTableBody.appendChild(row);
                    });
                } else {
                    candidatesTableBody.innerHTML = '<tr><td colspan="5" style="text-align: center;">No candidates found.</td></tr>';
                }
            })
            .catch(error => {
                candidatesTableBody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: red;">Failed to load candidates.</td></tr>';
            });
    }

    // -- 5. EVENT LISTENERS (for forms and actions)
    if (pendingVotersTableBody) {
        pendingVotersTableBody.addEventListener('click', (e) => {
            const action = e.target.dataset.action;
            if (action) {
                const row = e.target.closest('tr');
                const userId = row.dataset.id;
                const formData = new FormData();
                formData.append('user_id', userId);
                formData.append('status', action);
                row.querySelectorAll('button').forEach(btn => btn.disabled = true);
                fetch(buildUrl('api/admin_update_status.php'), { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            fetchDashboardStats();
                            fetchPendingVoters();
                        } else {
                            alert('Error: ' + data.message);
                            row.querySelectorAll('button').forEach(btn => btn.disabled = false);
                        }
                    })
                    .catch(error => row.querySelectorAll('button').forEach(btn => btn.disabled = false));
            }
        });
    }

    if (addCandidateForm) {
        addCandidateForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const formData = new FormData(addCandidateForm);
            const submitButton = addCandidateForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.innerHTML = 'Adding...';
            fetch(buildUrl('api/add_candidate.php'), { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    candidateFormMessage.textContent = data.message;
                    candidateFormMessage.className = `form-message ${data.success ? 'success' : 'error'}`;
                    candidateFormMessage.style.display = 'block';
                    if (data.success) {
                        addCandidateForm.reset();
                        fetchAndDisplayCandidates();
                    }
                })
                .finally(() => {
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="fas fa-plus"></i> Add Candidate';
                });
        });
    }

    // -- 6. INITIAL DATA LOAD (When the page first loads)
    fetchDashboardStats();
    fetchPendingVoters();
    fetchAndDisplayCandidates();
});