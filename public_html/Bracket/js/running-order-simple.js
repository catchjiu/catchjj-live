/**
 * Running Order JavaScript - Simplified Version
 * Handles essential functionality for the running order view
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeRunningOrder();
});

function initializeRunningOrder() {
    // Initialize match status updates
    initializeMatchStatusUpdates();
    
    // Initialize export functionality
    initializeExport();
}


/**
 * Initialize match status updates
 */
function initializeMatchStatusUpdates() {
    const matches = document.querySelectorAll('.running-order-match');
    
    matches.forEach(match => {
        // Add hover effects
        match.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        match.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
}

/**
 * Initialize export functionality
 */
function initializeExport() {
    // Add export button if not present
    if (!document.querySelector('.export-btn')) {
        const exportBtn = document.createElement('button');
        exportBtn.className = 'export-btn btn btn-primary';
        exportBtn.innerHTML = '<i class="fas fa-download"></i> Export Running Order';
        exportBtn.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
        `;
        
        exportBtn.addEventListener('click', exportRunningOrder);
        document.body.appendChild(exportBtn);
    }
}

/**
 * Export running order to CSV
 */
function exportRunningOrder() {
    const matches = document.querySelectorAll('.running-order-match');
    let csvContent = 'Match Number,Round,Division,Competitor 1,Competitor 2,Status,Duration\n';
    
    matches.forEach(match => {
        const matchNumber = match.querySelector('.match-number')?.textContent || '';
        const roundLabel = match.querySelector('.round-label')?.textContent || '';
        const divisionInfo = match.querySelector('.division-info')?.textContent || '';
        const competitor1 = match.querySelectorAll('.competitor .competitor-info .name')[0]?.textContent || 'TBD';
        const competitor2 = match.querySelectorAll('.competitor .competitor-info .name')[1]?.textContent || 'TBD';
        const duration = match.querySelector('.duration')?.textContent || '';
        
        let status = 'Pending';
        if (match.querySelector('.match-result')) {
            status = 'Completed';
        } else if (match.querySelector('.complete-match-btn')) {
            status = 'Ready';
        } else if (match.querySelector('.match-pending')) {
            status = 'Waiting';
        }
        
        csvContent += `"${matchNumber}","${roundLabel}","${divisionInfo}","${competitor1}","${competitor2}","${status}","${duration}"\n`;
    });
    
    // Download CSV
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'running_order_' + new Date().toISOString().split('T')[0] + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
    
    showNotification('Running order exported successfully!', 'success');
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#4caf50' : type === 'error' ? '#f44336' : '#2196f3'};
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        z-index: 10000;
        font-weight: 500;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        animation: slideInRight 0.3s ease-out;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(100%);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes slideOutRight {
        from {
            opacity: 1;
            transform: translateX(0);
        }
        to {
            opacity: 0;
            transform: translateX(100%);
        }
    }
    
    .export-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
    }
`;
document.head.appendChild(style);
