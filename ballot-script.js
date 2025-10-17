document.addEventListener('DOMContentLoaded', () => {
    const candidatesListDiv = document.querySelector('.candidates-list');
    const ballotForm = document.getElementById('ballot-form');
    const reviewBtn = document.getElementById('review-vote-btn');
    const modal = document.getElementById('confirmation-modal');
    const cancelBtn = document.getElementById('cancel-btn');
    const confirmBtn = document.getElementById('confirm-vote-btn');
    const selectedCandidateEl = document.querySelector('.selected-candidate-name strong');
    let selectedCandidateName = '';
    let selectedCandidateId = null;

    function loadCandidates() {
        // First, check election status
        fetch('api/get_election_status.php') // New API endpoint (add in Step 4)
            .then(res => res.json())
            .then(statusData => {
                if (!statusData.success || statusData.status !== 'ongoing') {
                    candidatesListDiv.innerHTML = '<p style="text-align:center; color:red;">Voting is not currently open. Please check back later.</p>';
                    reviewBtn.disabled = true;
                    return;
                }
                // If ongoing, load candidates
                fetch('api/get_public_candidates.php')
                    .then(res => {
                        if (!res.ok) throw new Error(`Server Error: ${res.status}`);
                        return res.json();
                    })
                    .then(data => {
                        candidatesListDiv.innerHTML = '';
                        if (data.success && Array.isArray(data.candidates)) {
                            if (data.candidates.length > 0) {
                                data.candidates.forEach(candidate => {
                                    const candidateHTML = `
                                            <label class="candidate-option" for="candidate-${candidate.id}">
                                                <input type="radio" id="candidate-${candidate.id}" name="candidate" value="${candidate.id}" data-name="${candidate.name}">
                                                <span class="candidate-info">
                                                    <span class="candidate-details">
                                                        <img src="${candidate.photo_path}" alt="Photo of ${candidate.name}" class="candidate-photo-ballot">
                                                        <span class="candidate-name">
                                                            <img src="${candidate.party_logo_path}" alt="${candidate.party} Logo" class="party-logo">
                                                            ${candidate.name}
                                                        </span>
                                                    </span>
                                                </span>
                                            </label>`;
                                    candidatesListDiv.insertAdjacentHTML('beforeend', candidateHTML);
                                });
                            } else {
                                candidatesListDiv.innerHTML = `<p style="text-align:center;">No candidates are available for this election.</p>`;
                            }
                        } else {
                            candidatesListDiv.innerHTML = `<p style="text-align:center; color:red;">Error: ${data.message || 'Could not load candidate information.'}</p>`;
                        }
                    })
                    .catch(error => {
                        console.error('Failed to load candidates:', error);
                        candidatesListDiv.innerHTML = '<p style="text-align:center; color:red;">A network or server error occurred. Please check the browser console and make sure the server is running.</p>';
                    });
            })
            .catch(error => {
                console.error('Failed to check election status:', error);
                candidatesListDiv.innerHTML = '<p style="text-align:center; color:red;">Error checking election status.</p>';
                reviewBtn.disabled = true;
            });
    }
    // --- ALL THE OTHER EVENT LISTENERS REMAIN THE SAME ---
    loadCandidates();
    ballotForm.addEventListener('change', (e) => {
        if (e.target.type === 'radio' && e.target.name === 'candidate') {
            document.querySelectorAll('.candidate-option').forEach(label => label.classList.remove('selected-label'));
            e.target.closest('label').classList.add('selected-label');
            reviewBtn.disabled = false;
            selectedCandidateName = e.target.dataset.name;
            selectedCandidateId = e.target.value;
        }
    });
    reviewBtn.addEventListener('click', () => {
        if (selectedCandidateName) {
            selectedCandidateEl.innerText = selectedCandidateName;
            modal.style.display = 'flex';
        }
    });
    cancelBtn.addEventListener('click', () => {
        modal.style.display = 'none';
    });
    confirmBtn.addEventListener('click', () => {
        if (!selectedCandidateId) return;
        confirmBtn.disabled = true;
        confirmBtn.innerText = 'Submitting...';
        const formData = new FormData();
        formData.append('candidate_id', selectedCandidateId);
        fetch('api/submit_vote.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Redirect back to the dashboard to see the "Voted" status
                    window.location.href = '/Ethio Online Voting/index.php';
                } else {
                    alert('Error: ' + data.message);
                    confirmBtn.disabled = false;
                    confirmBtn.innerText = 'Confirm & Submit Vote';
                    modal.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Vote submission failed:', error);
                alert('A network error occurred while submitting your vote. Please try again.');
                confirmBtn.disabled = false;
                confirmBtn.innerText = 'Confirm & Submit Vote';
            });
    });
});