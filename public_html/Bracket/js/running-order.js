/**
 * Running Order JavaScript
 * Handles specific functionality for the running order view
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeRunningOrder();
});

function initializeRunningOrder() {
    // Initialize match sorting
    initializeMatchSorting();
    
    // Initialize match filtering
    initializeMatchFiltering();
    
    // Initialize match status updates
    initializeMatchStatusUpdates();
    
    // Initialize export functionality
    initializeExport();
}

/**
 * Initialize match sorting
 */
function initializeMatchSorting() {
    const sortControls = createSortControls();
    const matchesContainer = document.querySelector('.running-order');
    
    if (matchesContainer && !document.querySelector('.sort-controls')) {
        matchesContainer.insertBefore(sortControls, matchesContainer.firstChild);
    }
}

/**
 * Create sort controls
 */
function createSortControls() {
    const controlsDiv = document.createElement('div');
    controlsDiv.className = 'sort-controls';
    controlsDiv.innerHTML = `
        <div class="sort-section">
            <h3>Sort Matches</h3>
            <div class="sort-options">
                <button class="btn btn-outline sort-btn active" data-sort="match-number">
                    <i class="fas fa-sort-numeric-up"></i> Match Number
                </button>
                <button class="btn btn-outline sort-btn" data-sort="round">
                    <i class="fas fa-layer-group"></i> Round
                </button>
                <button class="btn btn-outline sort-btn" data-sort="duration">
                    <i class="fas fa-clock"></i> Duration
                </button>
                <button class="btn btn-outline sort-btn" data-sort="division">
                    <i class="fas fa-sitemap"></i> Division
                </button>
            </div>
        </div>
    `;
    
    // Add event listeners
    const sortButtons = controlsDiv.querySelectorAll('.sort-btn');
    sortButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remove active class from all buttons
            sortButtons.forEach(b => b.classList.remove('active'));
            // Add active class to clicked button
            this.classList.add('active');
            
            // Sort matches
            const sortBy = this.dataset.sort;
            sortMatches(sortBy);
        });
    });
    
    return controlsDiv;
}

/**
 * Sort matches based on criteria
 */
function sortMatches(sortBy) {
    const competitionGroups = document.querySelectorAll('.competition-group');
    
    competitionGroups.forEach(group => {
        const divisions = group.querySelectorAll('.division-card');
        
        divisions.forEach(division => {
            const matchesList = division.querySelector('.matches-list');
            const matches = Array.from(matchesList.querySelectorAll('.match-item'));
            
            matches.sort((a, b) => {
                switch (sortBy) {
                    case 'match-number':
                        return getMatchNumber(a) - getMatchNumber(b);
                    case 'round':
                        return getRoundNumber(a) - getRoundNumber(b);
                    case 'duration':
                        return getDuration(a) - getDuration(b);
                    case 'division':
                        return getDivisionName(a).localeCompare(getDivisionName(b));
                    default:
                        return 0;
                }
            });
            
            // Re-append sorted matches
            matches.forEach(match => {
                matchesList.appendChild(match);
            });
        });
    });
}

/**
 * Get match number from match element
 */
function getMatchNumber(matchElement) {
    const matchNumber = matchElement.querySelector('.match-number');
    return matchNumber ? parseInt(matchNumber.textContent.replace('Match ', '')) : 0;
}

/**
 * Get round number from match element
 */
function getRoundNumber(matchElement) {
    const roundLabel = matchElement.querySelector('.round-label');
    if (roundLabel) {
        const text = roundLabel.textContent;
        const match = text.match(/(\d+)/);
        return match ? parseInt(match[1]) : 0;
    }
    return 0;
}

/**
 * Get duration from match element
 */
function getDuration(matchElement) {
    const duration = matchElement.querySelector('.duration');
    return duration ? parseInt(duration.textContent.replace(' min', '')) : 0;
}

/**
 * Get division name from match element
 */
function getDivisionName(matchElement) {
    const divisionCard = matchElement.closest('.division-card');
    const divisionHeader = divisionCard ? divisionCard.querySelector('.division-header h3') : null;
    return divisionHeader ? divisionHeader.textContent : '';
}

/**
 * Initialize match filtering
 */
function initializeMatchFiltering() {
    const filterControls = createFilterControls();
    const matchesContainer = document.querySelector('.running-order');
    
    if (matchesContainer && !document.querySelector('.filter-controls')) {
        const sortControls = document.querySelector('.sort-controls');
        if (sortControls) {
            matchesContainer.insertBefore(filterControls, sortControls.nextSibling);
        } else {
            matchesContainer.insertBefore(filterControls, matchesContainer.firstChild);
        }
    }
}

/**
 * Create filter controls
 */
function createFilterControls() {
    const controlsDiv = document.createElement('div');
    controlsDiv.className = 'filter-controls';
    controlsDiv.innerHTML = `
        <div class="filter-section">
            <h3>Filter Matches</h3>
            <div class="filter-options">
                <div class="filter-group">
                    <label for="status-filter">Status:</label>
                    <select id="status-filter" class="filter-select">
                        <option value="">All Status</option>
                        <option value="upcoming">Upcoming</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="round-filter">Round:</label>
                    <select id="round-filter" class="filter-select">
                        <option value="">All Rounds</option>
                        <option value="1">Round 1</option>
                        <option value="2">Round 2</option>
                        <option value="3">Round 3</option>
                        <option value="final">Final</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="duration-filter">Duration:</label>
                    <select id="duration-filter" class="filter-select">
                        <option value="">All Durations</option>
                        <option value="short">Short (≤3 min)</option>
                        <option value="medium">Medium (4-5 min)</option>
                        <option value="long">Long (≥6 min)</option>
                    </select>
                </div>
                <button class="btn btn-primary" onclick="clearFilters()">
                    <i class="fas fa-times"></i> Clear Filters
                </button>
            </div>
        </div>
    `;
    
    // Add event listeners
    const filterSelects = controlsDiv.querySelectorAll('.filter-select');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            applyFilters();
        });
    });
    
    return controlsDiv;
}

/**
 * Apply filters to matches
 */
function applyFilters() {
    const statusFilter = document.getElementById('status-filter')?.value || '';
    const roundFilter = document.getElementById('round-filter')?.value || '';
    const durationFilter = document.getElementById('duration-filter')?.value || '';
    
    const matchItems = document.querySelectorAll('.match-item');
    
    matchItems.forEach(match => {
        let show = true;
        
        // Status filter
        if (statusFilter) {
            const hasWinner = match.querySelector('.match-result');
            const status = hasWinner ? 'completed' : 'upcoming';
            if (status !== statusFilter) {
                show = false;
            }
        }
        
        // Round filter
        if (roundFilter && show) {
            const roundLabel = match.querySelector('.round-label');
            if (roundLabel) {
                const roundText = roundLabel.textContent.toLowerCase();
                if (roundFilter === 'final' && !roundText.includes('final')) {
                    show = false;
                } else if (roundFilter !== 'final' && !roundText.includes(roundFilter)) {
                    show = false;
                }
            }
        }
        
        // Duration filter
        if (durationFilter && show) {
            const duration = getDuration(match);
            if (durationFilter === 'short' && duration > 3) {
                show = false;
            } else if (durationFilter === 'medium' && (duration < 4 || duration > 5)) {
                show = false;
            } else if (durationFilter === 'long' && duration < 6) {
                show = false;
            }
        }
        
        match.style.display = show ? 'block' : 'none';
    });
    
    // Hide/show parent containers
    const divisionCards = document.querySelectorAll('.division-card');
    divisionCards.forEach(card => {
        const visibleMatches = card.querySelectorAll('.match-item[style*="block"], .match-item:not([style*="none"])');
        card.style.display = visibleMatches.length > 0 ? 'block' : 'none';
    });
}

/**
 * Clear all filters
 */
function clearFilters() {
    const filterSelects = document.querySelectorAll('.filter-select');
    filterSelects.forEach(select => {
        select.value = '';
    });
    
    // Show all matches
    const matchItems = document.querySelectorAll('.match-item');
    matchItems.forEach(match => {
        match.style.display = 'block';
    });
    
    // Show all division cards
    const divisionCards = document.querySelectorAll('.division-card');
    divisionCards.forEach(card => {
        card.style.display = 'block';
    });
}

/**
 * Initialize match status updates
 */
function initializeMatchStatusUpdates() {
    // Add status update buttons to matches
    const matchItems = document.querySelectorAll('.match-item');
    
    matchItems.forEach(match => {
        if (!match.querySelector('.status-actions')) {
            addStatusActions(match);
        }
    });
}

/**
 * Add status action buttons to match
 */
function addStatusActions(matchElement) {
    const actionsDiv = document.createElement('div');
    actionsDiv.className = 'status-actions';
    actionsDiv.innerHTML = `
        <div class="action-buttons">
            <button class="btn btn-sm btn-success" onclick="markAsCompleted(${getMatchNumber(matchElement)})">
                <i class="fas fa-check"></i> Complete
            </button>
            <button class="btn btn-sm btn-warning" onclick="markAsOngoing(${getMatchNumber(matchElement)})">
                <i class="fas fa-play"></i> Start
            </button>
            <button class="btn btn-sm btn-info" onclick="viewMatchDetails(${getMatchNumber(matchElement)})">
                <i class="fas fa-info"></i> Details
            </button>
        </div>
    `;
    
    matchElement.appendChild(actionsDiv);
}

/**
 * Mark match as completed
 */
function markAsCompleted(matchNumber) {
    const match = findMatchByNumber(matchNumber);
    if (match) {
        // Add completed styling
        match.classList.add('completed');
        match.setAttribute('data-status', 'completed');
        
        // Add winner selection if not present
        if (!match.querySelector('.winner-selection')) {
            addWinnerSelection(match);
        }
        
        showNotification(`Match ${matchNumber} marked as completed`, 'success');
    }
}

/**
 * Mark match as ongoing
 */
function markAsOngoing(matchNumber) {
    const match = findMatchByNumber(matchNumber);
    if (match) {
        match.classList.add('ongoing');
        match.setAttribute('data-status', 'ongoing');
        
        showNotification(`Match ${matchNumber} marked as ongoing`, 'info');
    }
}

/**
 * View match details
 */
function viewMatchDetails(matchNumber) {
    const match = findMatchByNumber(matchNumber);
    if (match) {
        // Toggle details (reuse existing functionality)
        toggleMatchDetails(match);
    }
}

/**
 * Find match by number
 */
function findMatchByNumber(matchNumber) {
    const matchItems = document.querySelectorAll('.match-item');
    for (let match of matchItems) {
        if (getMatchNumber(match) === matchNumber) {
            return match;
        }
    }
    return null;
}

/**
 * Add winner selection to match
 */
function addWinnerSelection(matchElement) {
    const winnerDiv = document.createElement('div');
    winnerDiv.className = 'winner-selection';
    winnerDiv.innerHTML = `
        <h4>Select Winner:</h4>
        <div class="winner-options">
            <button class="btn btn-outline winner-btn" data-competitor="1">
                ${matchElement.querySelector('.competitor1 .name').textContent}
            </button>
            <button class="btn btn-outline winner-btn" data-competitor="2">
                ${matchElement.querySelector('.competitor2 .name').textContent}
            </button>
        </div>
    `;
    
    // Add event listeners
    const winnerButtons = winnerDiv.querySelectorAll('.winner-btn');
    winnerButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const competitor = this.dataset.competitor;
            selectWinner(matchElement, competitor);
        });
    });
    
    matchElement.appendChild(winnerDiv);
}

/**
 * Select winner for match
 */
function selectWinner(matchElement, competitorNumber) {
    const competitor = matchElement.querySelector(`.competitor${competitorNumber}`);
    const competitorName = competitor.querySelector('.name').textContent;
    
    // Add winner styling
    competitor.classList.add('winner');
    
    // Add winner result
    const resultDiv = document.createElement('div');
    resultDiv.className = 'match-result';
    resultDiv.innerHTML = `
        <i class="fas fa-crown"></i>
        Winner: ${competitorName}
    `;
    
    matchElement.appendChild(resultDiv);
    
    // Remove winner selection
    const winnerSelection = matchElement.querySelector('.winner-selection');
    if (winnerSelection) {
        winnerSelection.remove();
    }
    
    showNotification(`Winner selected: ${competitorName}`, 'success');
}

/**
 * Initialize export functionality
 */
function initializeExport() {
    const exportButton = document.createElement('button');
    exportButton.className = 'btn btn-outline export-btn';
    exportButton.innerHTML = '<i class="fas fa-download"></i> Export Data';
    exportButton.onclick = exportRunningOrderData;
    
    const controlsContainer = document.querySelector('.sort-controls, .filter-controls');
    if (controlsContainer) {
        controlsContainer.appendChild(exportButton);
    }
}

/**
 * Export running order data
 */
function exportRunningOrderData() {
    const data = {
        exportDate: new Date().toISOString(),
        competitions: []
    };
    
    const competitionGroups = document.querySelectorAll('.competition-group');
    competitionGroups.forEach(group => {
        const competition = {
            name: group.querySelector('.competition-header h2')?.textContent || '',
            date: group.querySelector('.competition-meta .date')?.textContent || '',
            location: group.querySelector('.competition-meta .location')?.textContent || '',
            divisions: []
        };
        
        const divisions = group.querySelectorAll('.division-card');
        divisions.forEach(division => {
            const divisionData = {
                name: division.querySelector('.division-header h3')?.textContent || '',
                matches: []
            };
            
            const matches = division.querySelectorAll('.match-item');
            matches.forEach(match => {
                const matchData = {
                    number: getMatchNumber(match),
                    round: match.querySelector('.round-label')?.textContent || '',
                    duration: getDuration(match),
                    competitor1: match.querySelectorAll('.competitor .competitor-info .name')[0]?.textContent || '',
                    competitor2: match.querySelectorAll('.competitor .competitor-info .name')[1]?.textContent || '',
                    status: match.getAttribute('data-status') || 'upcoming',
                    winner: match.querySelector('.match-result')?.textContent || ''
                };
                
                divisionData.matches.push(matchData);
            });
            
            competition.divisions.push(divisionData);
        });
        
        data.competitions.push(competition);
    });
    
    // Create and download file
    const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `running-order-${new Date().toISOString().split('T')[0]}.json`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    
    showNotification('Running order data exported successfully', 'success');
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

// Add CSS for new elements
const runningOrderStyles = document.createElement('style');
runningOrderStyles.textContent = `
    .sort-controls, .filter-controls {
        background: white;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
    }
    
    .sort-controls h3, .filter-controls h3 {
        margin-bottom: 1rem;
        color: #333;
        font-size: 1.2rem;
    }
    
    .sort-options, .filter-options {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: end;
    }
    
    .sort-btn.active {
        background: #667eea;
        color: white;
        border-color: #667eea;
    }
    
    .status-actions {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e1e5e9;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .btn-sm {
        padding: 0.5rem 1rem;
        font-size: 0.8rem;
    }
    
    .btn-success {
        background: #4caf50;
        color: white;
        border-color: #4caf50;
    }
    
    .btn-warning {
        background: #ff9800;
        color: white;
        border-color: #ff9800;
    }
    
    .btn-info {
        background: #2196f3;
        color: white;
        border-color: #2196f3;
    }
    
    .winner-selection {
        margin-top: 1rem;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e1e5e9;
    }
    
    .winner-selection h4 {
        margin-bottom: 0.75rem;
        color: #333;
        font-size: 1rem;
    }
    
    .winner-options {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .winner-btn {
        flex: 1;
        min-width: 120px;
    }
    
    .competitor.winner {
        background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
        color: white;
        border-color: #4caf50;
    }
    
    .match-item.completed {
        border-left: 4px solid #4caf50;
        background: #f8fff8;
    }
    
    .match-item.ongoing {
        border-left: 4px solid #ff9800;
        background: #fff8e1;
    }
    
    .notification {
        position: fixed;
        top: 20px;
        right: 20px;
        background: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        display: flex;
        align-items: center;
        gap: 0.75rem;
        z-index: 10000;
        transform: translateX(100%);
        transition: transform 0.3s ease;
    }
    
    .notification.show {
        transform: translateX(0);
    }
    
    .notification-success {
        border-left: 4px solid #4caf50;
    }
    
    .notification-error {
        border-left: 4px solid #f44336;
    }
    
    .notification-info {
        border-left: 4px solid #2196f3;
    }
    
    .notification i {
        font-size: 1.2rem;
    }
    
    .notification-success i {
        color: #4caf50;
    }
    
    .notification-error i {
        color: #f44336;
    }
    
    .notification-info i {
        color: #2196f3;
    }
    
    @media (max-width: 768px) {
        .sort-options, .filter-options {
            flex-direction: column;
            align-items: stretch;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .winner-options {
            flex-direction: column;
        }
        
        .notification {
            right: 10px;
            left: 10px;
            transform: translateY(-100%);
        }
        
        .notification.show {
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(runningOrderStyles);
