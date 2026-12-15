/**
 * Bracket Display JavaScript
 * Handles specific functionality for the individual brackets view
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeBracketDisplay();
});

function initializeBracketDisplay() {
    // Initialize bracket interactions
    initializeBracketInteractions();
    
    // Initialize bracket navigation
    initializeBracketNavigation();
    
    // Initialize bracket export
    initializeBracketExport();
    
    // Initialize bracket printing
    initializeBracketPrinting();
}

/**
 * Initialize bracket interactions
 */
function initializeBracketInteractions() {
    const matchBoxes = document.querySelectorAll('.match-box');
    
    matchBoxes.forEach(box => {
        // Add click handler for match details
        box.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleBracketMatchDetails(this);
        });
        
        // Add hover effects
        box.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-4px) scale(1.02)';
            highlightConnectedMatches(this);
        });
        
        box.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
            clearHighlights();
        });
    });
}

/**
 * Toggle bracket match details
 */
function toggleBracketMatchDetails(matchBox) {
    const details = matchBox.querySelector('.bracket-match-details');
    
    if (details) {
        // Toggle existing details
        details.style.display = details.style.display === 'none' ? 'block' : 'none';
    } else {
        // Create and show details
        const detailsDiv = document.createElement('div');
        detailsDiv.className = 'bracket-match-details';
        detailsDiv.innerHTML = `
            <div class="details-content">
                <h4>Match Details</h4>
                <div class="match-info">
                    <p><strong>Match Number:</strong> ${matchBox.dataset.matchId || 'N/A'}</p>
                    <p><strong>Round:</strong> ${matchBox.querySelector('.round-header h4')?.textContent || 'N/A'}</p>
                    <p><strong>Duration:</strong> ${matchBox.querySelector('.match-duration')?.textContent || 'N/A'}</p>
                    <p><strong>Status:</strong> ${getBracketMatchStatus(matchBox)}</p>
                </div>
                <div class="competitor-details">
                    <div class="competitor-info">
                        <h5>Competitor 1</h5>
                        <p><strong>Name:</strong> ${matchBox.querySelector('.competitor1 .competitor-name')?.textContent || 'N/A'}</p>
                        <p><strong>Team:</strong> ${matchBox.querySelector('.competitor1 .competitor-team')?.textContent || 'N/A'}</p>
                    </div>
                    <div class="competitor-info">
                        <h5>Competitor 2</h5>
                        <p><strong>Name:</strong> ${matchBox.querySelector('.competitor2 .competitor-name')?.textContent || 'N/A'}</p>
                        <p><strong>Team:</strong> ${matchBox.querySelector('.competitor2 .competitor-team')?.textContent || 'N/A'}</p>
                    </div>
                </div>
                <div class="details-actions">
                    <button class="btn btn-sm btn-primary" onclick="editBracketMatch(${getMatchNumber(matchBox)})">
                        <i class="fas fa-edit"></i> Edit Match
                    </button>
                    <button class="btn btn-sm btn-secondary" onclick="viewMatchHistory(${getMatchNumber(matchBox)})">
                        <i class="fas fa-history"></i> History
                    </button>
                    <button class="btn btn-sm btn-success" onclick="recordMatchResult(${getMatchNumber(matchBox)})">
                        <i class="fas fa-trophy"></i> Record Result
                    </button>
                </div>
            </div>
        `;
        
        matchBox.appendChild(detailsDiv);
        
        // Animate in
        detailsDiv.style.opacity = '0';
        detailsDiv.style.transform = 'translateY(-10px)';
        requestAnimationFrame(() => {
            detailsDiv.style.transition = 'all 0.3s ease';
            detailsDiv.style.opacity = '1';
            detailsDiv.style.transform = 'translateY(0)';
        });
    }
}

/**
 * Get bracket match status
 */
function getBracketMatchStatus(matchBox) {
    if (matchBox.classList.contains('has-winner')) {
        return 'Completed';
    } else if (matchBox.dataset.status) {
        return matchBox.dataset.status.charAt(0).toUpperCase() + matchBox.dataset.status.slice(1);
    }
    return 'Upcoming';
}

/**
 * Get match number from bracket match element
 */
function getMatchNumber(matchBox) {
    const matchNumber = matchBox.querySelector('.match-number');
    return matchNumber ? parseInt(matchNumber.textContent.replace('#', '')) : 0;
}

/**
 * Highlight connected matches
 */
function highlightConnectedMatches(matchBox) {
    const matchNumber = getMatchNumber(matchBox);
    const allMatches = document.querySelectorAll('.match-box');
    
    allMatches.forEach(match => {
        const text = match.textContent;
        if (text.includes(`Match ${matchNumber}`) || 
            text.includes(`Winner of Match ${matchNumber}`) ||
            text.includes(`Loser of Match ${matchNumber}`)) {
            match.classList.add('connected-highlight');
        }
    });
}

/**
 * Clear highlights
 */
function clearHighlights() {
    const highlightedMatches = document.querySelectorAll('.connected-highlight');
    highlightedMatches.forEach(match => {
        match.classList.remove('connected-highlight');
    });
}

/**
 * Initialize bracket navigation
 */
function initializeBracketNavigation() {
    // Add navigation controls
    const navigationControls = createNavigationControls();
    const bracketsContainer = document.querySelector('.individual-brackets');
    
    if (bracketsContainer && !document.querySelector('.bracket-navigation')) {
        bracketsContainer.insertBefore(navigationControls, bracketsContainer.firstChild);
    }
}

/**
 * Create navigation controls
 */
function createNavigationControls() {
    const controlsDiv = document.createElement('div');
    controlsDiv.className = 'bracket-navigation';
    controlsDiv.innerHTML = `
        <div class="navigation-section">
            <h3>Bracket Navigation</h3>
            <div class="nav-controls">
                <button class="btn btn-outline" onclick="zoomIn()">
                    <i class="fas fa-search-plus"></i> Zoom In
                </button>
                <button class="btn btn-outline" onclick="zoomOut()">
                    <i class="fas fa-search-minus"></i> Zoom Out
                </button>
                <button class="btn btn-outline" onclick="resetZoom()">
                    <i class="fas fa-expand-arrows-alt"></i> Reset View
                </button>
                <button class="btn btn-outline" onclick="toggleFullscreen()">
                    <i class="fas fa-expand"></i> Fullscreen
                </button>
                <button class="btn btn-outline" onclick="centerBrackets()">
                    <i class="fas fa-crosshairs"></i> Center
                </button>
            </div>
        </div>
    `;
    
    return controlsDiv;
}

/**
 * Zoom in on brackets
 */
function zoomIn() {
    const bracketTrees = document.querySelectorAll('.bracket-tree');
    bracketTrees.forEach(tree => {
        const currentScale = parseFloat(tree.style.transform?.replace('scale(', '')?.replace(')', '') || 1);
        const newScale = Math.min(currentScale + 0.2, 2);
        tree.style.transform = `scale(${newScale})`;
        tree.style.transformOrigin = 'center top';
    });
}

/**
 * Zoom out on brackets
 */
function zoomOut() {
    const bracketTrees = document.querySelectorAll('.bracket-tree');
    bracketTrees.forEach(tree => {
        const currentScale = parseFloat(tree.style.transform?.replace('scale(', '')?.replace(')', '') || 1);
        const newScale = Math.max(currentScale - 0.2, 0.5);
        tree.style.transform = `scale(${newScale})`;
        tree.style.transformOrigin = 'center top';
    });
}

/**
 * Reset zoom
 */
function resetZoom() {
    const bracketTrees = document.querySelectorAll('.bracket-tree');
    bracketTrees.forEach(tree => {
        tree.style.transform = 'scale(1)';
        tree.style.transformOrigin = 'center top';
    });
}

/**
 * Toggle fullscreen
 */
function toggleFullscreen() {
    const bracketContainer = document.querySelector('.bracket-visualization');
    if (bracketContainer) {
        if (!document.fullscreenElement) {
            bracketContainer.requestFullscreen().catch(err => {
                console.log('Error attempting to enable fullscreen:', err);
            });
        } else {
            document.exitFullscreen();
        }
    }
}

/**
 * Center brackets
 */
function centerBrackets() {
    const bracketTrees = document.querySelectorAll('.bracket-tree');
    bracketTrees.forEach(tree => {
        tree.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
}

/**
 * Initialize bracket export
 */
function initializeBracketExport() {
    const exportButton = document.createElement('button');
    exportButton.className = 'btn btn-outline export-bracket-btn';
    exportButton.innerHTML = '<i class="fas fa-download"></i> Export Bracket';
    exportButton.onclick = exportBracketData;
    
    const navigationContainer = document.querySelector('.bracket-navigation');
    if (navigationContainer) {
        navigationContainer.appendChild(exportButton);
    }
}

/**
 * Export bracket data
 */
function exportBracketData() {
    const data = {
        exportDate: new Date().toISOString(),
        brackets: []
    };
    
    const bracketContainers = document.querySelectorAll('.bracket-container');
    bracketContainers.forEach(container => {
        const bracket = {
            division: container.querySelector('.bracket-header h3')?.textContent || '',
            matches: []
        };
        
        const matchBoxes = container.querySelectorAll('.match-box');
        matchBoxes.forEach(match => {
            const matchData = {
                number: getMatchNumber(match),
                round: match.closest('.bracket-round')?.querySelector('.round-header h4')?.textContent || '',
                duration: match.querySelector('.match-duration')?.textContent || '',
                competitor1: {
                    name: match.querySelector('.competitor1 .competitor-name')?.textContent || '',
                    team: match.querySelector('.competitor1 .competitor-team')?.textContent || ''
                },
                competitor2: {
                    name: match.querySelector('.competitor2 .competitor-name')?.textContent || '',
                    team: match.querySelector('.competitor2 .competitor-team')?.textContent || ''
                },
                status: getBracketMatchStatus(match),
                winner: match.querySelector('.winner-indicator')?.textContent || ''
            };
            
            bracket.matches.push(matchData);
        });
        
        data.brackets.push(bracket);
    });
    
    // Create and download file
    const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `bracket-data-${new Date().toISOString().split('T')[0]}.json`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    
    showNotification('Bracket data exported successfully', 'success');
}

/**
 * Initialize bracket printing
 */
function initializeBracketPrinting() {
    const printButton = document.createElement('button');
    printButton.className = 'btn btn-outline print-bracket-btn';
    printButton.innerHTML = '<i class="fas fa-print"></i> Print Brackets';
    printButton.onclick = printBrackets;
    
    const navigationContainer = document.querySelector('.bracket-navigation');
    if (navigationContainer) {
        navigationContainer.appendChild(printButton);
    }
}

/**
 * Print brackets
 */
function printBrackets() {
    // Add print-specific styles
    const printStyles = document.createElement('style');
    printStyles.textContent = `
        @media print {
            .header, .filters, .footer, .bracket-navigation { display: none !important; }
            .main-content { padding: 0 !important; }
            .bracket-container { 
                box-shadow: none !important; 
                border: 1px solid #ccc !important;
                page-break-inside: avoid;
                margin-bottom: 2rem;
            }
            .bracket-tree {
                transform: scale(1) !important;
                display: flex !important;
            }
            .bracket-round {
                min-width: 200px;
            }
            .match-box { 
                page-break-inside: avoid;
                box-shadow: none !important;
                border: 1px solid #ccc !important;
            }
            .bracket-match-details { display: none !important; }
        }
    `;
    document.head.appendChild(printStyles);
    
    // Print
    window.print();
    
    // Remove print styles after printing
    setTimeout(() => {
        document.head.removeChild(printStyles);
    }, 1000);
}

/**
 * Edit bracket match (placeholder)
 */
function editBracketMatch(matchId) {
    alert(`Edit bracket match ${matchId} - This feature would open an edit modal.`);
}

/**
 * Record match result (placeholder)
 */
function recordMatchResult(matchId) {
    alert(`Record result for match ${matchId} - This feature would open a result recording modal.`);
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

// Add CSS for bracket display elements
const bracketDisplayStyles = document.createElement('style');
bracketDisplayStyles.textContent = `
    .bracket-navigation {
        background: white;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
    }
    
    .bracket-navigation h3 {
        margin-bottom: 1rem;
        color: #333;
        font-size: 1.2rem;
    }
    
    .nav-controls {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
    }
    
    .bracket-match-details {
        margin-top: 1rem;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e1e5e9;
    }
    
    .details-content h4 {
        margin-bottom: 0.75rem;
        color: #333;
        font-size: 1.1rem;
    }
    
    .match-info, .competitor-details {
        margin-bottom: 1rem;
    }
    
    .match-info p, .competitor-details p {
        margin-bottom: 0.5rem;
        color: #666;
    }
    
    .competitor-details {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    
    .competitor-info h5 {
        margin-bottom: 0.5rem;
        color: #333;
        font-size: 1rem;
    }
    
    .details-actions {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .btn-sm {
        padding: 0.5rem 1rem;
        font-size: 0.8rem;
    }
    
    .connected-highlight {
        background: #fff3cd !important;
        border-color: #ffc107 !important;
        box-shadow: 0 0 10px rgba(255, 193, 7, 0.3) !important;
    }
    
    .bracket-tree {
        transition: transform 0.3s ease;
    }
    
    .bracket-visualization {
        overflow: auto;
        max-height: 80vh;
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
        .nav-controls {
            flex-direction: column;
            align-items: stretch;
        }
        
        .competitor-details {
            grid-template-columns: 1fr;
        }
        
        .details-actions {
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
document.head.appendChild(bracketDisplayStyles);
