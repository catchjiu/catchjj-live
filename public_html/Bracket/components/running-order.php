<?php
/**
 * Running Order Component
 * Displays all matches in chronological order
 */

// Collect all matches from all brackets for global running order
$all_matches = [];
foreach ($filtered_brackets as $bracket) {
    if (isset($bracket['bracket_data']['matches'])) {
        foreach ($bracket['bracket_data']['matches'] as $match) {
            $match['division_key'] = $bracket['division_key'];
            $match['competition_name'] = $bracket['competition_name'];
            $match['competition_date'] = $bracket['competition_date'];
            $match['competition_location'] = $bracket['competition_location'];
            $match['competition_status'] = $bracket['competition_status'];
            $match['age_division'] = $bracket['age_division'];
            $match['gender'] = $bracket['gender'];
            $match['weight_class'] = $bracket['weight_class'];
            $match['belt_level'] = $bracket['belt_level'];
            $all_matches[] = $match;
        }
    }
}

// Sort all matches by match number for sequential running order
usort($all_matches, function($a, $b) {
    return $a['match_number'] - $b['match_number'];
});

// Group brackets by competition for display
$competition_groups = [];
foreach ($filtered_brackets as $bracket) {
    $comp_id = $bracket['competition_id'];
    if (!isset($competition_groups[$comp_id])) {
        $competition_groups[$comp_id] = [
            'competition' => [
                'id' => $bracket['competition_id'],
                'name' => $bracket['competition_name'],
                'date' => $bracket['competition_date'],
                'location' => $bracket['competition_location'],
                'status' => $bracket['competition_status']
            ],
            'brackets' => []
        ];
    }
    $competition_groups[$comp_id]['brackets'][] = $bracket;
}

// Calculate total matches
$total_matches = count($all_matches);
$total_competitions = count($competition_groups);
$total_divisions = count($filtered_brackets);

// Helper function to format time from minutes
function formatTimeFromMinutes($minutes) {
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    
    if ($hours > 0) {
        return sprintf('%d:%02d', $hours, $mins);
    } else {
        return $mins . ' min';
    }
}

// Helper function to get competitor names (you may need to implement this based on your competitor table)
function getCompetitorName($competitor_id) {
    if (!$competitor_id) return 'TBD';
    // This would need to be implemented based on your competitor table structure
    return 'Competitor ' . $competitor_id;
}
?>

<!-- Stats Overview -->
<div class="stats-grid fade-in">
    <div class="stat-card slide-in-left">
        <i class="fas fa-trophy"></i>
        <h3><?php echo $total_competitions; ?></h3>
        <p>Competitions</p>
    </div>
    <div class="stat-card slide-in-left" style="animation-delay: 0.1s;">
        <i class="fas fa-sitemap"></i>
        <h3><?php echo $total_divisions; ?></h3>
        <p>Divisions</p>
    </div>
    <div class="stat-card slide-in-right" style="animation-delay: 0.2s;">
        <i class="fas fa-fist-raised"></i>
        <h3><?php echo $total_matches; ?></h3>
        <p>Total Matches</p>
    </div>
    <div class="stat-card slide-in-right" style="animation-delay: 0.3s;">
        <i class="fas fa-clock"></i>
        <h3><?php echo calculateTotalDuration($filtered_brackets); ?></h3>
        <p>Total Duration (min)</p>
    </div>
</div>

<!-- Running Order Content -->
<div class="running-order">
    <?php if (empty($all_matches)): ?>
        <div class="empty-state">
            <i class="fas fa-search"></i>
            <h3>No Matches Found</h3>
            <p>No matches match your current filters. Try adjusting your search criteria.</p>
        </div>
    <?php else: ?>
        <div class="running-order-header">
            <h2>Full Running Order</h2>
            <p>All matches in sequential order from Match 1 to Match <?php echo end($all_matches)['match_number']; ?></p>
        </div>
        
        <div class="matches-timeline">
            <?php foreach ($all_matches as $index => $match): ?>
                <div class="match-item running-order-match">
                    <div class="match-header">
                        <span class="match-number">Match <?php echo $match['match_number']; ?></span>
                        <span class="round-label"><?php echo htmlspecialchars($match['round_label'] ?? 'Round ' . $match['round_number']); ?></span>
                        <span class="duration"><?php echo $match['duration_minutes']; ?> min</span>
                        <?php if (isset($match['start_time_minutes'])): ?>
                            <span class="estimated-time"><?php echo formatTimeFromMinutes($match['start_time_minutes']); ?></span>
                        <?php endif; ?>
                        <span class="division-info"><?php echo formatDivisionName($match); ?></span>
                    </div>
                    
                    <div class="competitors">
                        <div class="competitor">
                            <?php if ($match['competitor1_profile_pic']): ?>
                                <img src="../<?php echo htmlspecialchars($match['competitor1_profile_pic']); ?>" 
                                     alt="<?php echo htmlspecialchars($match['competitor1_name']); ?>" 
                                     class="competitor-photo" 
                                     onerror="this.style.display='none'">
                            <?php endif; ?>
                            <div class="competitor-info">
                                <span class="name"><?php echo htmlspecialchars($match['competitor1_name']); ?></span>
                            </div>
                        </div>
                        
                        <div class="vs">
                            <i class="fas fa-fist-raised"></i>
                        </div>
                        
                        <div class="competitor">
                            <?php if ($match['competitor2_profile_pic']): ?>
                                <img src="../<?php echo htmlspecialchars($match['competitor2_profile_pic']); ?>" 
                                     alt="<?php echo htmlspecialchars($match['competitor2_name']); ?>" 
                                     class="competitor-photo" 
                                     onerror="this.style.display='none'">
                            <?php endif; ?>
                            <div class="competitor-info">
                                <span class="name"><?php echo htmlspecialchars($match['competitor2_name']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (isset($match['winner_id']) && $match['winner_id']): ?>
                        <div class="match-result">
                            <i class="fas fa-crown"></i>
                            Winner: <?php echo $match['winner_id'] == $match['competitor1_id'] ? $match['competitor1_name'] : $match['competitor2_name']; ?>
                        </div>
                    <?php else: ?>
                        <?php if ($match['competitor1_id'] && $match['competitor2_id'] && $match['competitor2_id'] !== -1): ?>
                            <div class="match-actions">
                                <button class="complete-match-btn" onclick="openCompleteModal(<?php echo $match['id']; ?>, '<?php echo htmlspecialchars($match['competitor1_name']); ?>', '<?php echo htmlspecialchars($match['competitor2_name']); ?>', '<?php echo $match['competitor1_id']; ?>', '<?php echo $match['competitor2_id']; ?>')">
                                    <i class="fas fa-check-circle"></i>
                                    Complete Match
                                </button>
                            </div>
                        <?php elseif ($match['competitor1_id'] && ($match['competitor2_id'] === null || $match['competitor2_name'] === 'BYE')): ?>
                            <div class="match-actions">
                                <button class="complete-match-btn" onclick="openCompleteModal(<?php echo $match['id']; ?>, '<?php echo htmlspecialchars($match['competitor1_name']); ?>', '<?php echo htmlspecialchars($match['competitor2_name']); ?>', '<?php echo $match['competitor1_id']; ?>', '<?php echo $match['competitor2_id']; ?>')">
                                    <i class="fas fa-check-circle"></i>
                                    Complete Match
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="match-pending">
                                <i class="fas fa-clock"></i>
                                <span>Waiting for competitors to be assigned</span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <div class="match-meta">
                        <span class="competition"><?php echo htmlspecialchars($match['competition_name']); ?></span>
                        <span class="bracket-type"><?php echo ucfirst(str_replace('_', ' ', $match['bracket_type'])); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
/**
 * Helper Functions
 */

function formatDivisionName($bracket) {
    $parts = [];
    
    if (!empty($bracket['age_division'])) {
        $parts[] = ucfirst($bracket['age_division']);
    }
    
    if (!empty($bracket['gender'])) {
        $parts[] = ucfirst($bracket['gender']);
    }
    
    if (!empty($bracket['weight_class'])) {
        $parts[] = $bracket['weight_class'] . 'kg';
    }
    
    if (!empty($bracket['belt_level'])) {
        $parts[] = ucfirst($bracket['belt_level']);
    }
    
    return implode(' - ', $parts);
}

function calculateDivisionDuration($bracket) {
    if (!isset($bracket['bracket_data']['matches'])) {
        return '0 min';
    }
    
    $total_minutes = 0;
    foreach ($bracket['bracket_data']['matches'] as $match) {
        $total_minutes += $match['duration_minutes'] ?? 5;
    }
    
    if ($total_minutes < 60) {
        return $total_minutes . ' min';
    } else {
        $hours = floor($total_minutes / 60);
        $minutes = $total_minutes % 60;
        return $hours . 'h ' . $minutes . 'm';
    }
}

function calculateTotalDuration($brackets) {
    $total_minutes = 0;
    
    foreach ($brackets as $bracket) {
        if (isset($bracket['bracket_data']['matches'])) {
            foreach ($bracket['bracket_data']['matches'] as $match) {
                $total_minutes += $match['duration_minutes'] ?? 5;
            }
        }
    }
    
    if ($total_minutes < 60) {
        return $total_minutes . ' min';
    } else {
        $hours = floor($total_minutes / 60);
        $minutes = $total_minutes % 60;
        return $hours . 'h ' . $minutes . 'm';
    }
}
?>

<!-- Match Completion Modal -->
<div id="completeMatchModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Complete Match</h3>
            <span class="close" onclick="closeCompleteModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="completeMatchForm">
                <input type="hidden" id="matchId" name="match_id">
                <input type="hidden" id="competitor1Id" name="competitor1_id">
                <input type="hidden" id="competitor2Id" name="competitor2_id">
                
                <div class="form-group">
                    <label>Select Winner:</label>
                    <div class="competitor-options">
                        <label class="competitor-option">
                            <input type="radio" name="winner_id" value="" id="winner1">
                            <div class="competitor-card">
                                <span class="competitor-name" id="competitor1Name"></span>
                            </div>
                        </label>
                        <label class="competitor-option">
                            <input type="radio" name="winner_id" value="" id="winner2">
                            <div class="competitor-card">
                                <span class="competitor-name" id="competitor2Name"></span>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="result_type">Win Method:</label>
                    <select id="result_type" name="result_type" required>
                        <option value="submission" selected>Submission</option>
                        <option value="points">Points</option>
                        <option value="advantage">Advantage</option>
                        <option value="disqualification">Disqualification</option>
                        <option value="forfeit">Forfeit</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="notes">Notes (Optional):</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Additional notes about the match..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeCompleteModal()">Cancel</button>
                    <button type="submit" class="btn-submit">Complete Match</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCompleteModal(matchId, competitor1Name, competitor2Name, competitor1Id, competitor2Id) {
    console.log('Opening modal with:', {matchId, competitor1Name, competitor2Name, competitor1Id, competitor2Id});
    
    // Convert to integers and handle empty strings
    competitor1Id = competitor1Id && competitor1Id !== '' ? parseInt(competitor1Id) : null;
    competitor2Id = competitor2Id && competitor2Id !== '' ? parseInt(competitor2Id) : null;
    
    console.log('After conversion:', {competitor1Id, competitor2Id, competitor2Name});
    
    // Set the hidden fields first
    document.getElementById('matchId').value = matchId;
    document.getElementById('competitor1Id').value = competitor1Id || '';
    document.getElementById('competitor2Id').value = competitor2Id || '';
    
    // Set the competitor names
    document.getElementById('competitor1Name').textContent = competitor1Name;
    document.getElementById('competitor2Name').textContent = competitor2Name;
    
    // Set the radio button values
    document.getElementById('winner1').value = competitor1Id || '';
    document.getElementById('winner2').value = competitor2Id || '';
    
    // Reset form but preserve the values we just set
    document.getElementById('completeMatchForm').reset();
    
    // Re-set the values after reset
    document.getElementById('matchId').value = matchId;
    document.getElementById('competitor1Id').value = competitor1Id || '';
    document.getElementById('competitor2Id').value = competitor2Id || '';
    document.getElementById('winner1').value = competitor1Id || '';
    document.getElementById('winner2').value = competitor2Id || '';
    document.getElementById('competitor1Name').textContent = competitor1Name;
    document.getElementById('competitor2Name').textContent = competitor2Name;
    
    // Ensure result_type is set to default value after reset
    document.getElementById('result_type').value = 'submission';
    
    // Handle BYE matches - only show competitor1, hide competitor2
    if (competitor2Name === 'BYE' || competitor2Name === 'TBD' || !competitor2Id) {
        // Hide competitor2 option for BYE matches
        const winner2Label = document.querySelector('label[for="winner2"]');
        if (winner2Label) {
            winner2Label.style.display = 'none';
        }
        // Pre-select competitor1 as winner
        const winner1Radio = document.getElementById('winner1');
        if (winner1Radio) {
            winner1Radio.checked = true;
        }
        // Show modal
        const modal = document.getElementById('completeMatchModal');
        if (modal) {
            modal.style.display = 'block';
        } else {
            alert('Modal not found. Please refresh the page and try again.');
        }
    } else if (competitor1Id && competitor2Id) {
        // Show both competitors for regular matches
        const winner2Label = document.querySelector('label[for="winner2"]');
        if (winner2Label) {
            winner2Label.style.display = 'block';
        }
        const modal = document.getElementById('completeMatchModal');
        if (modal) {
            modal.style.display = 'block';
        } else {
            alert('Modal not found. Please refresh the page and try again.');
        }
    } else {
        alert('Error: This match does not have valid competitor information. Cannot complete match.');
    }
}

function closeCompleteModal() {
    document.getElementById('completeMatchModal').style.display = 'none';
}


// Handle form submission
document.getElementById('completeMatchForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    // Debug: Log the data being sent
    console.log('=== FORM SUBMISSION DEBUG ===');
    console.log('Form data:', data);
    console.log('result_type value:', data.result_type);
    console.log('result_type type:', typeof data.result_type);
    console.log('Form elements:', {
        result_type_select: document.getElementById('result_type'),
        result_type_value: document.getElementById('result_type').value,
        result_type_selectedIndex: document.getElementById('result_type').selectedIndex
    });
    console.log('All form fields:');
    for (let [key, value] of Object.entries(data)) {
        console.log(`  ${key}: "${value}" (type: ${typeof value})`);
    }
    console.log('===============================');
    
    // Validate form
    if (!data.winner_id) {
        alert('Please select a winner');
        return;
    }
    
    if (!data.result_type) {
        alert('Please select a win method');
        return;
    }
    
    // Ensure result_type is lowercase to match database ENUM
    data.result_type = data.result_type.toLowerCase();
    
    // Validate result_type against allowed values
    const allowedResultTypes = ['submission', 'points', 'advantage', 'disqualification', 'forfeit'];
    if (!allowedResultTypes.includes(data.result_type)) {
        alert('Invalid win method selected. Please try again.');
        return;
    }
    
    // Ensure competitor IDs are included (for BYE matches, competitor2_id can be null)
    if (!data.competitor1_id) {
        console.error('Missing competitor1_id:', {competitor1_id: data.competitor1_id, competitor2_id: data.competitor2_id});
        alert('Error: Missing competitor information. Please refresh the page and try again.');
        return;
    }
    
    // For BYE matches, competitor2_id can be null, but we still need to set it
    if (!data.competitor2_id) {
        data.competitor2_id = null;
    }
    
    // Submit to API
    fetch('api/complete_match.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        console.log('API response:', result);
        if (result.success) {
            alert('Match completed successfully!');
            closeCompleteModal();
            location.reload(); // Refresh to show updated results
        } else {
            alert('Error: ' + result.error);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while completing the match');
    });
});

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('completeMatchModal');
    if (event.target == modal) {
        closeCompleteModal();
    }
}
</script>
