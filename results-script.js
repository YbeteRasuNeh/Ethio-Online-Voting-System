document.addEventListener('DOMContentLoaded', () => {
    const noticeLoading = document.getElementById('notice-loading');
    const noticeNotFinished = document.getElementById('notice-not-finished');
    const resultsContent = document.getElementById('results-content');
    const regionFilter = document.getElementById('region-filter');
    const demographicFilter = document.getElementById('demographic-filter');
    const winnerContainer = document.getElementById('winner-card-container');
    const tableBody = document.getElementById('results-table-body');
    const demographicsChartContainer = document.getElementById('demographics-chart-container');
    const demographicsChartTitle = document.getElementById('demographics-chart-title');
    const regionalBreakdownContainer = document.getElementById('regional-breakdown-container');
    const regionalStatsGrid = document.getElementById('regional-stats-grid');

    const overallCanvas = document.getElementById('resultsChart');
    const demographicsCanvas = document.getElementById('demographicsChart');
    const regionalCanvas = document.getElementById('regionalChart');

    if (!overallCanvas || !demographicsCanvas || !regionalCanvas) {
        console.error("Fatal Error: Chart canvas element(s) not found in the HTML.");
        return;
    }

    const overallChartCtx = overallCanvas.getContext('2d');
    const demographicsChartCtx = demographicsCanvas.getContext('2d');
    const regionalChartCtx = regionalCanvas.getContext('2d');

    let chartInstances = { overall: null, demographics: null, regional: null };
    let fullData = {}; 

    async function fetchResultsData() {
        try {
            const response = await fetch(`api/get_full_results.php?t=${new Date().getTime()}`);
            if (!response.ok) throw new Error(`Server responded with status ${response.status}`);

            const result = await response.json();

            noticeLoading.style.display = 'none';
            if (!result.success) throw new Error(result.message || 'API call failed');

            if (result.election_status !== 'finished' || !result.data) {
                noticeNotFinished.style.display = 'block';
                return;
            }

            fullData = result.data;

            if (!fullData.results || !fullData.candidates) {
                throw new Error("Data from API is missing 'results' or 'candidates' keys.");
            }

            resultsContent.style.display = 'block';
            populateRegionFilter(fullData.regions);
            updateDashboard();

        } catch (error) {
            console.error('Failed to load or process election results:', error);
            noticeLoading.innerHTML = `<p style="color:red;">Could not load results. ${error.message}</p>`;
        }
    }

    function populateRegionFilter(regions) {
        regionFilter.innerHTML = '<option value="overall" data-translate-key="all_regions">All Regions</option>';
        if (regions && Array.isArray(regions)) {
            regions.forEach(region => {
                const option = document.createElement('option');
                option.value = region;
                option.textContent = region;
                regionFilter.appendChild(option);
            });
        }
    }

    function updateDashboard() {
        const selectedRegion = regionFilter.value;
        const regionData = fullData.results[selectedRegion];

        if (!regionData) {
            renderWinner({});
            renderTable({});
            renderOverallChart({});
            demographicsChartContainer.style.display = 'none';
            return;
        }

        const voteCounts = regionData.by_candidate || {};

        renderWinner(voteCounts);
        renderTable(voteCounts);
        renderOverallChart(voteCounts);

        if (selectedRegion === 'overall') {
            regionalBreakdownContainer.style.display = 'block';
            renderRegionalBreakdown();
        } else {
            regionalBreakdownContainer.style.display = 'none';
        }

        const demographicMode = demographicFilter.querySelector('button.active').dataset.filter;
        demographicsChartContainer.style.display = demographicMode === 'none' ? 'none' : 'block';
        if (demographicMode !== 'none') {
            renderDemographicChart(regionData, demographicMode);
        }
    }

    function renderWinner(voteCounts) {
        const winnerId = Object.keys(voteCounts).length > 0 ? Object.keys(voteCounts).reduce((a, b) => (voteCounts[a] > voteCounts[b] ? a : b)) : null;
        if (winnerId && voteCounts[winnerId] > 0) {
            const winner = fullData.candidates[winnerId];
            document.getElementById('winner-name').textContent = winner.name;
            document.getElementById('winner-party').innerHTML = `<img src="${winner.logo}" class="party-logo" alt="logo">${winner.party}`;
            document.getElementById('winner-votes').textContent = `${voteCounts[winnerId].toLocaleString()} Votes`;
            winnerContainer.style.display = 'block';
        } else {
            winnerContainer.style.display = 'none';
        }
    }

    function renderTable(voteCounts) {
        const totalVotes = Object.values(voteCounts).reduce((sum, count) => sum + count, 0);
        const sortedIds = Object.keys(voteCounts).sort((a, b) => voteCounts[b] - voteCounts[a]);

        tableBody.innerHTML = '';
        if (sortedIds.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="4" style="text-align:center;">No votes have been cast for this selection.</td></tr>';
            return;
        }

        sortedIds.forEach(cid => {
            const candidate = fullData.candidates[cid];
            const votes = voteCounts[cid];
            const percentage = totalVotes > 0 ? ((votes / totalVotes) * 100).toFixed(2) : '0.00';
            tableBody.innerHTML += `<tr><td>${candidate.name}</td><td><img src="${candidate.logo}" class="party-logo" alt="logo">${candidate.party}</td><td>${votes.toLocaleString()}</td><td>${percentage}%</td></tr>`;
        });
    }

    function renderOverallChart(voteCounts) {
        if (chartInstances.overall) {
            chartInstances.overall.destroy();
        }

        const labels = Object.keys(voteCounts).map(cid => (fullData.candidates[cid] ? fullData.candidates[cid].name : 'Unknown'));

        chartInstances.overall = new Chart(overallChartCtx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Total Votes',
                    data: Object.values(voteCounts),
                    backgroundColor: 'rgba(13, 71, 161, 0.8)'
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y' }
        });
    }

    function renderRegionalBreakdown() {
        const regionVotes = {};
        let totalVotes = 0;

        fullData.regions.forEach(region => {
            if (region !== 'overall' && fullData.results[region]) {
                const votes = Object.values(fullData.results[region].by_candidate || {}).reduce((sum, count) => sum + count, 0);
                regionVotes[region] = votes;
                totalVotes += votes;
            }
        });

        regionalStatsGrid.innerHTML = '';

        fullData.regions.forEach(region => {
            if (region !== 'overall' && fullData.results[region]) {
                const votes = regionVotes[region] || 0;
                const percentage = totalVotes > 0 ? ((votes / totalVotes) * 100).toFixed(1) : 0;

                const genderData = fullData.results[region].by_gender || {};
                const maleVotes = Object.values(genderData.male || {}).reduce((sum, count) => sum + count, 0);
                const femaleVotes = Object.values(genderData.female || {}).reduce((sum, count) => sum + count, 0);

                const ageData = fullData.results[region].by_age || {};
                const age18_30 = Object.values(ageData['18-30'] || {}).reduce((sum, count) => sum + count, 0);
                const age31_60 = Object.values(ageData['31-60'] || {}).reduce((sum, count) => sum + count, 0);
                const age61Plus = Object.values(ageData['61+'] || {}).reduce((sum, count) => sum + count, 0);

                const regionCard = document.createElement('div');
                regionCard.className = 'region-card';
                regionCard.innerHTML = `
                    <h3>${region}</h3>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="value">${votes.toLocaleString()}</div>
                            <div class="label">Total Votes</div>
                        </div>
                        <div class="stat-item">
                            <div class="value">${percentage}%</div>
                            <div class="label">Of National Total</div>
                        </div>
                        <div class="stat-item">
                            <div class="value">${maleVotes.toLocaleString()}</div>
                            <div class="label">Male Votes</div>
                        </div>
                        <div class="stat-item">
                            <div class="value">${femaleVotes.toLocaleString()}</div>
                            <div class="label">Female Votes</div>
                        </div>
                        <div class="stat-item">
                            <div class="value">${age18_30.toLocaleString()}</div>
                            <div class="label">Age 18-30</div>
                        </div>
                        <div class="stat-item">
                            <div class="value">${age31_60.toLocaleString()}</div>
                            <div class="label">Age 31-60</div>
                        </div>
                        <div class="stat-item">
                            <div class="value">${age61Plus.toLocaleString()}</div>
                            <div class="label">Age 61+</div>
                        </div>
                    </div>
                `;

                regionalStatsGrid.appendChild(regionCard);
            }
        });

        if (chartInstances.regional) {
            chartInstances.regional.destroy();
        }

        const regionLabels = fullData.regions.filter(region => region !== 'overall');
        const regionVotesData = regionLabels.map(region => regionVotes[region] || 0);

        const regionColors = [
            'rgba(54, 162, 235, 0.8)', // Blue
            'rgba(255, 99, 132, 0.8)', // Pink
            'rgba(75, 192, 192, 0.8)', // Teal
            'rgba(255, 206, 86, 0.8)', // Yellow
            'rgba(153, 102, 255, 0.8)', // Purple
            'rgba(255, 159, 64, 0.8)', // Orange
            'rgba(199, 199, 199, 0.8)', // Gray
            'rgba(83, 102, 255, 0.8)', // Indigo
            'rgba(255, 99, 255, 0.8)', // Magenta
            'rgba(75, 192, 128, 0.8)' // Green
        ];

        chartInstances.regional = new Chart(regionalChartCtx, {
            type: 'bar',
            data: {
                labels: regionLabels,
                datasets: [{
                    label: 'Votes by Region',
                    data: regionVotesData,
                    backgroundColor: regionColors.slice(0, regionLabels.length),
                    borderColor: regionColors.slice(0, regionLabels.length).map(color => color.replace('0.8', '1')),
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Votes'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Regions'
                        }
                    }
                }
            }
        });
    }

    function renderDemographicChart(regionData, mode) {
        const candidateIds = Object.keys(fullData.candidates);
        const candidateNames = candidateIds.map(cid => fullData.candidates[cid].name);

        let groupsData, titleKey, colorMap;
        if (mode === 'gender') {
            groupsData = regionData.by_gender || {};
            titleKey = 'votes_by_gender_chart_title';
            colorMap = { male: 'rgba(54, 162, 235, 0.7)', female: 'rgba(255, 99, 132, 0.7)' };
        } else {
            groupsData = regionData.by_age || {};
            titleKey = 'votes_by_age_chart_title';
            colorMap = { '18-30': 'rgba(75, 192, 192, 0.7)', '31-60': 'rgba(255, 206, 86, 0.7)', '61+': 'rgba(153, 102, 255, 0.7)' };
        }

        const datasets = Object.keys(groupsData).map(group => {
            const dataForGroup = candidateIds.map(cid => groupsData[group][cid] || 0);
            return {
                label: group.charAt(0).toUpperCase() + group.slice(1).replace('+', ' & over'),
                data: dataForGroup,
                backgroundColor: colorMap[group.replace('+', '')]
            };
        });

        const currentLang = localStorage.getItem('selectedLanguage') || 'en';
        if (window.translations && window.translations[currentLang]) {
            demographicsChartTitle.textContent = window.translations[currentLang][titleKey] || 'Demographic Breakdown';
        }

        if (chartInstances.demographics) {
            chartInstances.demographics.destroy();
        }
        chartInstances.demographics = new Chart(demographicsChartCtx, {
            type: 'bar',
            data: { labels: candidateNames, datasets: datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } }
            }
        });
    }

    regionFilter.addEventListener('change', updateDashboard);
    demographicFilter.addEventListener('click', (e) => {
        if (e.target.tagName === 'BUTTON') {
            demographicFilter.querySelector('button.active').classList.remove('active');
            e.target.classList.add('active');
            updateDashboard();
        }
    });

    fetchResultsData();
});