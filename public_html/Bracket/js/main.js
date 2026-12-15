/**
 * Main JavaScript for Bracket Viewer App
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize the app
    initializeApp();
    
    // Add smooth scrolling for anchor links
    addSmoothScrolling();
    
    // Add intersection observer for animations
    addIntersectionObserver();
    
    // Add keyboard navigation
    addKeyboardNavigation();
});

function initializeApp() {
    // Initialize filter functionality
    initializeFilters();
    
    // Initialize responsive navigation
    initializeNavigation();
    
    // Initialize match interactions
    initializeMatchInteractions();
    
    // Initialize search functionality
    initializeSearch();
    
    // Initialize print functionality
    initializePrint();
    
    // Initialize theme toggle
    initializeThemeToggle();
    
    // Initialize tooltips
    initializeTooltips();
}

/**
 * Initialize filter functionality
 */
function initializeFilters() {
    const filterForm = document.querySelector('.filter-form');
    const filterSelects = document.querySelectorAll('.filter-form select');
    
    if (filterForm) {
        // Auto-submit form when filters change
        filterSelects.forEach(select => {
            select.addEventListener('change', function() {
                // Add loading state
                showLoadingState();
                
                // Submit form after a short delay to prevent rapid requests
                setTimeout(() => {
                    filterForm.submit();
                }, 300);
            });
        });
    }
}

/**
 * Initialize responsive navigation
 */
function initializeNavigation() {
    const navLinks = document.querySelectorAll('.nav-link');
    
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Add loading state
            showLoadingState();
        });
    });
}

/**
 * Initialize match interactions
 */
function initializeMatchInteractions() {
    const matchBoxes = document.querySelectorAll('.match-box');
    
    matchBoxes.forEach(box => {
        box.addEventListener('click', function() {
            // Toggle match details
            toggleMatchDetails(this);
        });
        
        // Add hover effects
        box.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-4px) scale(1.02)';
        });
        
        box.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
}

/**
 * Initialize search functionality
 */
function initializeSearch() {
    // Add search input if not present
    const filterForm = document.querySelector('.filter-form');
    if (filterForm && !document.querySelector('.search-input')) {
        const searchGroup = document.createElement('div');
        searchGroup.className = 'filter-group';
        searchGroup.innerHTML = `
            <label for="search">Search:</label>
            <input type="text" id="search" name="search" class="search-input" placeholder="Search divisions, competitors...">
        `;
        
        filterForm.insertBefore(searchGroup, filterForm.firstChild);
        
        // Add search functionality
        const searchInput = document.getElementById('search');
        searchInput.addEventListener('input', debounce(handleSearch, 300));
    }
}

/**
 * Initialize print functionality
 */
function initializePrint() {
    // Add print button if not present
    const header = document.querySelector('.header-content');
    if (header && !document.querySelector('.print-btn')) {
        const printBtn = document.createElement('button');
        printBtn.className = 'btn btn-outline print-btn';
        printBtn.innerHTML = '<i class="fas fa-print"></i> Print';
        printBtn.addEventListener('click', handlePrint);
        
        header.appendChild(printBtn);
    }
}

/**
 * Show loading state
 */
function showLoadingState() {
    const mainContent = document.querySelector('.main-content');
    if (mainContent) {
        const loadingOverlay = document.createElement('div');
        loadingOverlay.className = 'loading-overlay';
        loadingOverlay.innerHTML = `
            <div class="loading">
                <i class="fas fa-spinner"></i>
                <span>Loading...</span>
            </div>
        `;
        
        mainContent.appendChild(loadingOverlay);
        
        // Remove loading state after 2 seconds
        setTimeout(() => {
            if (loadingOverlay.parentNode) {
                loadingOverlay.parentNode.removeChild(loadingOverlay);
            }
        }, 2000);
    }
}

/**
 * Toggle match details
 */
function toggleMatchDetails(matchBox) {
    const details = matchBox.querySelector('.match-details');
    
    if (details) {
        // Toggle existing details
        details.style.display = details.style.display === 'none' ? 'block' : 'none';
    } else {
        // Create and show details
        const detailsDiv = document.createElement('div');
        detailsDiv.className = 'match-details';
        detailsDiv.innerHTML = `
            <div class="details-content">
                <h4>Match Details</h4>
                <p><strong>Match Number:</strong> ${matchBox.dataset.matchId || 'N/A'}</p>
                <p><strong>Duration:</strong> ${matchBox.querySelector('.match-duration')?.textContent || 'N/A'}</p>
                <p><strong>Status:</strong> ${getMatchStatus(matchBox)}</p>
                <div class="details-actions">
                    <button class="btn btn-sm btn-primary" onclick="editMatch(${matchBox.dataset.matchId})">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="btn btn-sm btn-secondary" onclick="viewMatchHistory(${matchBox.dataset.matchId})">
                        <i class="fas fa-history"></i> History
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
 * Get match status
 */
function getMatchStatus(matchBox) {
    if (matchBox.classList.contains('has-winner')) {
        return 'Completed';
    } else if (matchBox.dataset.status) {
        return matchBox.dataset.status.charAt(0).toUpperCase() + matchBox.dataset.status.slice(1);
    }
    return 'Upcoming';
}

/**
 * Handle search
 */
function handleSearch(event) {
    const searchTerm = event.target.value.toLowerCase();
    const matchBoxes = document.querySelectorAll('.match-box');
    const divisionCards = document.querySelectorAll('.division-card, .bracket-container');
    
    // Search in match boxes
    matchBoxes.forEach(box => {
        const text = box.textContent.toLowerCase();
        const isVisible = text.includes(searchTerm);
        box.style.display = isVisible ? 'block' : 'none';
    });
    
    // Search in division cards
    divisionCards.forEach(card => {
        const text = card.textContent.toLowerCase();
        const isVisible = text.includes(searchTerm);
        card.style.display = isVisible ? 'block' : 'none';
    });
    
    // Show/hide parent containers if no matches
    const competitionGroups = document.querySelectorAll('.competition-group, .competition-section');
    competitionGroups.forEach(group => {
        const visibleMatches = group.querySelectorAll('.match-box[style*="block"], .division-card[style*="block"], .bracket-container[style*="block"]');
        group.style.display = visibleMatches.length > 0 ? 'block' : 'none';
    });
}

/**
 * Handle print
 */
function handlePrint() {
    // Add print-specific styles
    const printStyles = document.createElement('style');
    printStyles.textContent = `
        @media print {
            .header, .filters, .footer { display: none !important; }
            .main-content { padding: 0 !important; }
            .card, .bracket-container, .division-card { 
                box-shadow: none !important; 
                border: 1px solid #ccc !important;
                page-break-inside: avoid;
            }
            .match-box { page-break-inside: avoid; }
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
 * Edit match (placeholder)
 */
function editMatch(matchId) {
    alert(`Edit match ${matchId} - This feature would open an edit modal or redirect to an edit page.`);
}

/**
 * View match history (placeholder)
 */
function viewMatchHistory(matchId) {
    alert(`View history for match ${matchId} - This feature would show match history.`);
}

/**
 * Debounce function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Utility function to format time
 */
function formatTime(minutes) {
    if (minutes < 60) {
        return `${minutes}m`;
    } else {
        const hours = Math.floor(minutes / 60);
        const mins = minutes % 60;
        return `${hours}h ${mins}m`;
    }
}

/**
 * Utility function to format date
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

/**
 * Export data as JSON
 */
function exportData() {
    const data = {
        competitions: [],
        brackets: [],
        exportDate: new Date().toISOString()
    };
    
    // Collect competition data
    const competitionGroups = document.querySelectorAll('.competition-group, .competition-section');
    competitionGroups.forEach(group => {
        const header = group.querySelector('.competition-header h2');
        const meta = group.querySelector('.competition-meta');
        
        if (header && meta) {
            data.competitions.push({
                name: header.textContent,
                date: meta.querySelector('.date')?.textContent || '',
                location: meta.querySelector('.location')?.textContent || '',
                status: meta.querySelector('.status')?.textContent || ''
            });
        }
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
}

// Add CSS for loading overlay
const loadingStyles = document.createElement('style');
loadingStyles.textContent = `
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }
    
    .match-details {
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
    
    .details-content p {
        margin-bottom: 0.5rem;
        color: #666;
    }
    
    .details-actions {
        margin-top: 1rem;
        display: flex;
        gap: 0.5rem;
    }
    
    .btn-sm {
        padding: 0.5rem 1rem;
        font-size: 0.8rem;
    }
    
    .search-input {
        padding: 0.75rem;
        border: 2px solid #e1e5e9;
        border-radius: 8px;
        font-size: 0.9rem;
        width: 100%;
        transition: all 0.3s ease;
    }
    
    .search-input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
`;
document.head.appendChild(loadingStyles);

/**
 * Add smooth scrolling for anchor links
 */
function addSmoothScrolling() {
    const links = document.querySelectorAll('a[href^="#"]');
    
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href').substring(1);
            const targetElement = document.getElementById(targetId);
            
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

/**
 * Add intersection observer for animations
 */
function addIntersectionObserver() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    // Observe all cards and sections
    const elementsToAnimate = document.querySelectorAll('.card, .stat-card, .competition-group, .competition-section');
    elementsToAnimate.forEach(el => observer.observe(el));
}

/**
 * Add keyboard navigation
 */
function addKeyboardNavigation() {
    document.addEventListener('keydown', function(e) {
        // Escape key to close modals
        if (e.key === 'Escape') {
            const modals = document.querySelectorAll('.modal, .match-details');
            modals.forEach(modal => {
                if (modal.style.display !== 'none') {
                    modal.style.display = 'none';
                }
            });
        }
        
        // Ctrl/Cmd + F to focus search
        if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
            e.preventDefault();
            const searchInput = document.querySelector('.search-input');
            if (searchInput) {
                searchInput.focus();
            }
        }
    });
}

/**
 * Initialize theme toggle
 */
function initializeThemeToggle() {
    // Check for saved theme preference or default to light mode
    const currentTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', currentTheme);
    
    // Create theme toggle button if it doesn't exist
    if (!document.querySelector('.theme-toggle')) {
        const themeToggle = document.createElement('button');
        themeToggle.className = 'theme-toggle btn btn-outline';
        themeToggle.innerHTML = '<i class="fas fa-moon"></i>';
        themeToggle.setAttribute('aria-label', 'Toggle theme');
        
        // Add to header
        const header = document.querySelector('.header-content');
        if (header) {
            header.appendChild(themeToggle);
        }
        
        // Add click event
        themeToggle.addEventListener('click', function() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            // Update icon
            const icon = this.querySelector('i');
            icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        });
    }
}

/**
 * Initialize tooltips
 */
function initializeTooltips() {
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', function() {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.getAttribute('data-tooltip');
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
        });
        
        element.addEventListener('mouseleave', function() {
            const tooltip = document.querySelector('.tooltip');
            if (tooltip) {
                tooltip.remove();
            }
        });
    });
}

/**
 * Add loading state to buttons
 */
function addLoadingState(button) {
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    button.disabled = true;
    
    return function removeLoadingState() {
        button.innerHTML = originalText;
        button.disabled = false;
    };
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => notification.classList.add('show'), 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}
