// Competition data is loaded from external file

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    // Add click handlers to all division cards
    const divisionCards = document.querySelectorAll('.division-card');
    
    divisionCards.forEach(card => {
        card.addEventListener('click', function() {
            const divisionId = this.getAttribute('data-division');
            if (divisionId && competitionData[divisionId]) {
                openBracket(divisionId);
            }
        });
    });
    
    // Add hover effects
    divisionCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});

// Open bracket in new window
function openBracket(divisionId) {
    const division = competitionData[divisionId];
    if (!division) {
        console.error('Division not found:', divisionId);
        return;
    }
    
    // Open bracket page in new window
    const newWindow = window.open(`bracket.html?division=${divisionId}`, '_blank', 'width=1200,height=800,scrollbars=yes,resizable=yes');
}


// Add smooth scrolling for better UX
document.addEventListener('DOMContentLoaded', function() {
    // Add smooth scroll behavior
    document.documentElement.style.scrollBehavior = 'smooth';
    
    // Add loading animation
    const cards = document.querySelectorAll('.division-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.6s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
});
