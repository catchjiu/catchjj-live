/**
 * Bracket Generator JavaScript
 * Handles all interactive functionality for the bracket generator
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeGenerator();
});

function initializeGenerator() {
    // Initialize form handlers
    initializeFormHandlers();
    
    // Initialize bulk form handlers
    initializeBulkFormHandlers();
    
    // Initialize clear all functionality
    initializeClearAll();
    
    // Initialize bracket generation
    initializeBracketGeneration();
}

/**
 * Initialize form handlers
 */
function initializeFormHandlers() {
    const form = document.getElementById('bracketForm');
    const ageDivision = document.getElementById('age_division');
    const weightClass = document.getElementById('weight_class');
    const gender = document.getElementById('gender');
    const competitorsList = document.getElementById('competitorsList');
    const generateBtn = document.getElementById('generateBtn');
    
    // Load competitors when form fields change
    [ageDivision, weightClass, gender].forEach(field => {
        field.addEventListener('change', function() {
            if (ageDivision.value && weightClass.value && gender.value) {
                loadCompetitors();
            } else {
                clearCompetitorsList();
            }
        });
    });
    
    // Handle form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        generateBrackets();
    });
}

/**
 * Initialize bulk form handlers
 */
function initializeBulkFormHandlers() {
    const bulkForm = document.getElementById('bulkBracketForm');
    const bulkCompetitionId = document.getElementById('bulk_competition_id');
    const divisionsPreview = document.getElementById('divisionsPreview');
    const generateAllBtn = document.getElementById('generateAllBtn');
    
    // Load divisions when competition changes
    bulkCompetitionId.addEventListener('change', function() {
        if (this.value) {
            loadDivisions();
        } else {
            clearDivisionsList();
        }
    });
    
    // Load divisions on page load if competition is already selected
    if (bulkCompetitionId.value) {
        loadDivisions();
    }
    
    // Handle bulk form submission
    bulkForm.addEventListener('submit', function(e) {
        console.log('Bulk form submitted');
        e.preventDefault();
        generateAllBrackets();
    });
    
    // Also add click handler to the button as backup
    generateAllBtn.addEventListener('click', function(e) {
        console.log('Generate All button clicked');
        e.preventDefault();
        generateAllBrackets();
    });
}

/**
 * Load competitors for selected division
 */
async function loadCompetitors() {
    const ageDivision = document.getElementById('age_division').value;
    const weightClass = document.getElementById('weight_class').value;
    const gender = document.getElementById('gender').value;
    
    if (!ageDivision || !weightClass || !gender) {
        return;
    }
    
    showLoading(true);
    
    try {
        const formData = new FormData();
        formData.append('action', 'get_competitors');
        formData.append('age_division', ageDivision);
        formData.append('weight_class', weightClass);
        formData.append('gender', gender);
        
        const response = await fetch('index.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            displayCompetitors(result.data);
        } else {
            showError('Error loading competitors: ' + result.error);
        }
    } catch (error) {
        showError('Error loading competitors: ' + error.message);
    } finally {
        showLoading(false);
    }
}

/**
 * Display competitors in the list
 */
function displayCompetitors(competitors) {
    const competitorsList = document.getElementById('competitorsList');
    const generateBtn = document.getElementById('generateBtn');
    
    if (competitors.length === 0) {
        competitorsList.innerHTML = '<p class="placeholder">No competitors found for this division</p>';
        generateBtn.disabled = true;
        return;
    }
    
    let html = '<div class="competitors-list">';
    
    competitors.forEach(competitor => {
        html += `
            <div class="competitor-item" data-id="${competitor.id}">
                <input type="checkbox" class="competitor-checkbox" value="${competitor.id}">
                ${competitor.profile_picture ? 
                    `<img src="../${competitor.profile_picture}" alt="${competitor.name}" class="competitor-photo" onerror="this.style.display='none'">` : 
                    '<div class="competitor-photo" style="background: #e0e0e0; display: flex; align-items: center; justify-content: center;"><i class="fas fa-user"></i></div>'
                }
                <span class="competitor-name">${competitor.name}</span>
            </div>
        `;
    });
    
    html += '</div>';
    competitorsList.innerHTML = html;
    
    // Add click handlers for competitor selection
    const competitorItems = competitorsList.querySelectorAll('.competitor-item');
    competitorItems.forEach(item => {
        item.addEventListener('click', function() {
            const checkbox = this.querySelector('.competitor-checkbox');
            checkbox.checked = !checkbox.checked;
            this.classList.toggle('selected', checkbox.checked);
            updateGenerateButton();
        });
    });
    
    // Add checkbox change handlers
    const checkboxes = competitorsList.querySelectorAll('.competitor-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            this.closest('.competitor-item').classList.toggle('selected', this.checked);
            updateGenerateButton();
        });
    });
    
    generateBtn.disabled = false;
}

/**
 * Clear competitors list
 */
function clearCompetitorsList() {
    const competitorsList = document.getElementById('competitorsList');
    const generateBtn = document.getElementById('generateBtn');
    
    competitorsList.innerHTML = '<p class="placeholder">Select age division, weight class, and gender to load competitors</p>';
    generateBtn.disabled = true;
}

/**
 * Load divisions for selected competition
 */
async function loadDivisions() {
    const competitionId = document.getElementById('bulk_competition_id').value;
    
    if (!competitionId) {
        return;
    }
    
    showLoading(true);
    
    try {
        const formData = new FormData();
        formData.append('action', 'get_divisions');
        formData.append('competition_id', competitionId);
        
        const response = await fetch('index.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            displayDivisions(result.data);
        } else {
            showError('Error loading divisions: ' + result.error);
        }
    } catch (error) {
        showError('Error loading divisions: ' + error.message);
    } finally {
        showLoading(false);
    }
}

/**
 * Display divisions in the list
 */
function displayDivisions(divisions) {
    const divisionsList = document.getElementById('divisionsList');
    const divisionsPreview = document.getElementById('divisionsPreview');
    const generateAllBtn = document.getElementById('generateAllBtn');
    
    if (divisions.length === 0) {
        divisionsList.innerHTML = '<p class="placeholder">No divisions found with enough competitors (minimum 2 required)</p>';
        divisionsPreview.style.display = 'none';
        generateAllBtn.disabled = true;
        return;
    }
    
    let html = '';
    
    divisions.forEach(division => {
        html += `
            <div class="division-preview-item">
                <div class="division-info">
                    <span class="division-name">${division.display_name}</span>
                    <span class="competitor-count">${division.competitor_count} competitors</span>
                </div>
            </div>
        `;
    });
    
    divisionsList.innerHTML = html;
    divisionsPreview.style.display = 'block';
    generateAllBtn.disabled = false;
    
    console.log('Button enabled, divisions loaded:', divisions.length);
    console.log('Button disabled state:', generateAllBtn.disabled);
    
    // Store divisions for later use
    window.availableDivisions = divisions;
}

/**
 * Clear divisions list
 */
function clearDivisionsList() {
    const divisionsList = document.getElementById('divisionsList');
    const divisionsPreview = document.getElementById('divisionsPreview');
    const generateAllBtn = document.getElementById('generateAllBtn');
    
    divisionsList.innerHTML = '<p class="placeholder">Select a competition to preview available divisions</p>';
    divisionsPreview.style.display = 'none';
    generateAllBtn.disabled = true;
    window.availableDivisions = [];
}

/**
 * Update generate button state
 */
function updateGenerateButton() {
    const checkboxes = document.querySelectorAll('.competitor-checkbox:checked');
    const generateBtn = document.getElementById('generateBtn');
    
    generateBtn.disabled = checkboxes.length < 2;
    
    if (checkboxes.length >= 2) {
        generateBtn.innerHTML = `<i class="fas fa-magic"></i> Generate Brackets (${checkboxes.length} competitors)`;
    } else {
        generateBtn.innerHTML = '<i class="fas fa-magic"></i> Generate Brackets';
    }
}

/**
 * Initialize clear all functionality
 */
function initializeClearAll() {
    const clearAllBtn = document.getElementById('clearAllBtn');
    const clearStatus = document.getElementById('clearStatus');
    
    clearAllBtn.addEventListener('click', async function() {
        if (!confirm('⚠️ WARNING: This will permanently delete ALL brackets and results from the database. This action cannot be undone. Are you sure you want to continue?')) {
            return;
        }
        
        if (!confirm('This is your final warning. ALL data will be lost. Continue?')) {
            return;
        }
        
        showLoading(true);
        clearAllBtn.disabled = true;
        
        try {
            const formData = new FormData();
            formData.append('action', 'clear_all');
            
            const response = await fetch('index.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                showStatus('success', 'All brackets and results have been cleared successfully!');
            } else {
                showStatus('error', 'Error clearing data: ' + result.error);
            }
        } catch (error) {
            showStatus('error', 'Error clearing data: ' + error.message);
        } finally {
            showLoading(false);
            clearAllBtn.disabled = false;
        }
    });
}

/**
 * Initialize bracket generation
 */
function initializeBracketGeneration() {
    const confirmBtn = document.getElementById('confirmGenerateBtn');
    const cancelBtn = document.getElementById('cancelGenerateBtn');
    
    if (confirmBtn) {
        confirmBtn.addEventListener('click', confirmBracketGeneration);
    }
    
    if (cancelBtn) {
        cancelBtn.addEventListener('click', cancelBracketGeneration);
    }
}

/**
 * Generate brackets
 */
async function generateBrackets() {
    const form = document.getElementById('bracketForm');
    const formData = new FormData(form);
    
    // Get selected competitors
    const selectedCompetitors = Array.from(document.querySelectorAll('.competitor-checkbox:checked'))
        .map(checkbox => parseInt(checkbox.value));
    
    if (selectedCompetitors.length < 2) {
        showError('Please select at least 2 competitors');
        return;
    }
    
    // Add competitors to form data
    formData.append('action', 'generate_brackets');
    formData.append('competitors', JSON.stringify(selectedCompetitors));
    
    showLoading(true);
    
    try {
        const response = await fetch('index.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showBracketsPreview(result.data, selectedCompetitors);
        } else {
            showError('Error generating brackets: ' + result.error);
        }
    } catch (error) {
        showError('Error generating brackets: ' + error.message);
    } finally {
        showLoading(false);
    }
}

/**
 * Generate all brackets
 */
async function generateAllBrackets() {
    console.log('generateAllBrackets called');
    
    const form = document.getElementById('bulkBracketForm');
    const formData = new FormData(form);
    
    // Get all available divisions (automatically selected)
    let allDivisions = window.availableDivisions || [];
    
    console.log('Available divisions:', allDivisions);
    console.log('Available divisions length:', allDivisions.length);
    
    if (allDivisions.length === 0) {
        console.log('No divisions available, trying to load them...');
        // Try to load divisions first
        await loadDivisions();
        allDivisions = window.availableDivisions || [];
        console.log('Reloaded divisions:', allDivisions);
        
        if (allDivisions.length === 0) {
            showError('No divisions available for this competition');
            return;
        }
    }
    
    // Add divisions to form data
    formData.append('action', 'generate_all_brackets');
    formData.append('divisions', JSON.stringify(allDivisions));
    
    console.log('Sending request with divisions:', allDivisions);
    
    showLoading(true);
    
    try {
        const response = await fetch('index.php', {
            method: 'POST',
            body: formData
        });
        
        console.log('Response received:', response);
        
        const result = await response.json();
        
        console.log('Result:', result);
        
        if (result.success) {
            showSuccess(`All brackets generated successfully! Created ${result.data.total_matches} matches across ${result.data.divisions_created} divisions. Redirecting to bracket viewer...`);
            setTimeout(() => {
                window.location.href = '../index.php';
            }, 3000);
        } else {
            showError('Error generating brackets: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        showError('Error generating brackets: ' + error.message);
    } finally {
        showLoading(false);
    }
}

/**
 * Show brackets preview
 */
function showBracketsPreview(data, competitors) {
    const previewSection = document.getElementById('previewSection');
    const bracketsPreview = document.getElementById('bracketsPreview');
    
    // Get form data
    const competitionId = document.getElementById('competition_id').value;
    const ageDivision = document.getElementById('age_division').value;
    const weightClass = document.getElementById('weight_class').value;
    const gender = document.getElementById('gender').value;
    
    // Get competitor names
    const competitorNames = {};
    competitors.forEach(id => {
        const competitorItem = document.querySelector(`[data-id="${id}"]`);
        const name = competitorItem.querySelector('.competitor-name').textContent;
        competitorNames[id] = name;
    });
    
    // Generate preview HTML
    let html = `
        <div class="brackets-preview">
            <div class="bracket-info">
                <h4>Division: ${ageDivision.replace('_', ' ')} - ${weightClass} - ${gender}</h4>
                <p><strong>Competitors:</strong> ${competitors.length}</p>
                <p><strong>Bracket Type:</strong> ${data.bracket_type.replace('_', ' ')}</p>
                <p><strong>Matches to be created:</strong> ${data.matches_created}</p>
            </div>
            
            <div class="matches-list">
                <h5>Generated Matches:</h5>
    `;
    
    // This is a simplified preview - in a real implementation, you'd want to show the actual bracket structure
    for (let i = 1; i <= data.matches_created; i++) {
        html += `
            <div class="match-item">
                <div class="match-info">
                    <span class="match-competitors">Match ${i}</span>
                </div>
                <div class="match-details">
                    ${ageDivision} - ${weightClass} - ${gender}
                </div>
            </div>
        `;
    }
    
    html += '</div></div>';
    
    bracketsPreview.innerHTML = html;
    previewSection.style.display = 'block';
    
    // Scroll to preview
    previewSection.scrollIntoView({ behavior: 'smooth' });
}

/**
 * Confirm bracket generation
 */
async function confirmBracketGeneration() {
    const form = document.getElementById('bracketForm');
    const formData = new FormData(form);
    
    // Get selected competitors
    const selectedCompetitors = Array.from(document.querySelectorAll('.competitor-checkbox:checked'))
        .map(checkbox => parseInt(checkbox.value));
    
    formData.append('action', 'generate_brackets');
    formData.append('competitors', JSON.stringify(selectedCompetitors));
    
    showLoading(true);
    
    try {
        const response = await fetch('index.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showStatus('success', 'Brackets generated successfully! Redirecting to bracket viewer...');
            setTimeout(() => {
                window.location.href = '../index.php';
            }, 2000);
        } else {
            showError('Error generating brackets: ' + result.error);
        }
    } catch (error) {
        showError('Error generating brackets: ' + error.message);
    } finally {
        showLoading(false);
    }
}

/**
 * Cancel bracket generation
 */
function cancelBracketGeneration() {
    const previewSection = document.getElementById('previewSection');
    previewSection.style.display = 'none';
}

/**
 * Show loading modal
 */
function showLoading(show) {
    const modal = document.getElementById('loadingModal');
    modal.style.display = show ? 'block' : 'none';
}

/**
 * Show status message
 */
function showStatus(type, message) {
    const statusElement = document.getElementById('clearStatus');
    statusElement.className = `status-message ${type}`;
    statusElement.textContent = message;
    statusElement.style.display = 'block';
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        statusElement.style.display = 'none';
    }, 5000);
}

/**
 * Show error message
 */
function showError(message) {
    showStatus('error', message);
}

/**
 * Show success message
 */
function showSuccess(message) {
    showStatus('success', message);
}
