<?php
/**
 * Individual Brackets Component
 * Displays brackets in a traditional two-sided tournament format
 */

// Use the filtered brackets data that's already available from the main page
$brackets = $filtered_brackets ?? [];

// Group brackets by competition
$competition_groups = [];
foreach ($brackets as $bracket) {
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

// Get all competitions for the selector
$all_competitions = getAllCompetitions();
?>

<div class="brackets-container">
    <div class="brackets-header">
        <?php if (!empty($competition_groups)): ?>
            <?php 
            $first_competition = reset($competition_groups);
            $competition = $first_competition['competition'];
            ?>
            <h1><?php echo htmlspecialchars($competition['name']); ?></h1>
            <div class="competition-meta">
                <span class="date">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('F j, Y', strtotime($competition['date'])); ?>
                </span>
                <span class="location">
                    <i class="fas fa-map-marker-alt"></i>
                    <?php echo htmlspecialchars($competition['location']); ?>
                </span>
                <span class="status status-<?php echo strtolower($competition['status']); ?>">
                    <?php echo ucfirst($competition['status']); ?>
                </span>
            </div>
        <?php else: ?>
            <h1>Bracket Viewer</h1>
            <p>No brackets available</p>
        <?php endif; ?>
        
        <?php if (count($all_competitions) > 1): ?>
            <div class="competition-selector">
                <label for="competitionSelect">Select Competition:</label>
                <select id="competitionSelect" onchange="changeCompetition(this.value)">
                    <?php foreach ($all_competitions as $comp): ?>
                        <option value="<?php echo $comp['id']; ?>" <?php echo $comp['id'] == $competition_id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($comp['name'] . ' - ' . date('M j, Y', strtotime($comp['date']))); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($competition_groups)): ?>
        <div class="empty-state">
            <i class="fas fa-search"></i>
            <h3>No Brackets Found</h3>
            <p>No brackets are available for this competition.</p>
        </div>
    <?php else: ?>
        <?php foreach ($competition_groups as $group): ?>
            <div class="competition-section">
                <div class="competition-header">
                    <h2><?php echo htmlspecialchars($group['competition']['name']); ?></h2>
                    <div class="competition-meta">
                        <span class="date">
                            <i class="fas fa-calendar"></i>
                            <?php echo date('F j, Y', strtotime($group['competition']['date'])); ?>
                        </span>
                        <span class="location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo htmlspecialchars($group['competition']['location']); ?>
                        </span>
                        <span class="status status-<?php echo strtolower($group['competition']['status']); ?>">
                            <?php echo ucfirst($group['competition']['status']); ?>
                        </span>
                    </div>
                </div>

                <div class="brackets-grid">
                    <?php foreach ($group['brackets'] as $bracket): ?>
                        <div class="bracket-card" data-division="<?php echo htmlspecialchars($bracket['division_key']); ?>">
                            <div class="bracket-header">
                                <h3><?php echo formatDivisionName($bracket); ?></h3>
                                <div class="bracket-meta">
                                    <span class="match-count">
                                        <i class="fas fa-fist-raised"></i>
                                        <?php echo isset($bracket['bracket_data']['matches']) ? count($bracket['bracket_data']['matches']) : 0; ?> matches
                                    </span>
                                    <span class="bracket-type">
                                        <i class="fas fa-sitemap"></i>
                                        <?php echo ucwords(str_replace('_', ' ', $bracket['bracket_type'])); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="bracket-preview">
                                <div class="bracket-tree" id="bracket-<?php echo htmlspecialchars($bracket['division_key']); ?>">
                                    <!-- Bracket will be loaded here via JavaScript -->
                                </div>
                            </div>
                            
                            <div class="bracket-actions">
                                <button class="btn btn-primary" onclick="loadBracket('<?php echo htmlspecialchars($bracket['division_key']); ?>')">
                                    <i class="fas fa-eye"></i>
                                    View Full Bracket
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Bracket Modal -->
<div id="bracketModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Bracket View</h2>
            <span class="close" onclick="closeBracketModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="bracketContent">
                <!-- Full bracket will be loaded here -->
            </div>
        </div>
    </div>
</div>

<style>
.brackets-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.brackets-header {
    text-align: center;
    margin-bottom: 40px;
}

.brackets-header h1 {
    color: #2c3e50;
    margin-bottom: 20px;
    font-size: 2.5rem;
}

.competition-meta {
    display: flex;
    justify-content: center;
    gap: 30px;
    flex-wrap: wrap;
}

.competition-meta span {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #7f8c8d;
    font-size: 1.1rem;
}

.competition-selector {
    margin-top: 20px;
    text-align: center;
}

.competition-selector label {
    display: block;
    margin-bottom: 10px;
    font-weight: 600;
    color: #2c3e50;
}

.competition-selector select {
    padding: 10px 15px;
    border: 2px solid #ecf0f1;
    border-radius: 25px;
    font-size: 1rem;
    background: white;
    color: #2c3e50;
    cursor: pointer;
    transition: all 0.3s ease;
    min-width: 300px;
}

.competition-selector select:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.competition-section {
    margin-bottom: 40px;
}

.competition-section .competition-header {
    margin-bottom: 30px;
    text-align: center;
}

.competition-section .competition-header h2 {
    color: #2c3e50;
    margin-bottom: 15px;
    font-size: 2rem;
}

.status {
    padding: 4px 12px;
    border-radius: 20px;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.9rem;
}

.status-active { background: #d4edda; color: #155724; }
.status-upcoming { background: #fff3cd; color: #856404; }
.status-completed { background: #d1ecf1; color: #0c5460; }

.brackets-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 30px;
}

.bracket-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.bracket-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
}

.bracket-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
}

.bracket-header h3 {
    margin: 0 0 15px 0;
    font-size: 1.4rem;
}

.bracket-meta {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.bracket-meta span {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.9rem;
    opacity: 0.9;
}

.bracket-preview {
    padding: 20px;
    min-height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.bracket-tree {
    width: 100%;
    min-height: 150px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #7f8c8d;
}

.bracket-actions {
    padding: 20px;
    border-top: 1px solid #ecf0f1;
    text-align: center;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #7f8c8d;
}

.empty-state i {
    font-size: 4rem;
    margin-bottom: 20px;
    opacity: 0.5;
}

.empty-state h3 {
    margin-bottom: 10px;
    color: #2c3e50;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    backdrop-filter: blur(5px);
}

.modal-content {
    background-color: white;
    margin: 2% auto;
    padding: 0;
    border-radius: 15px;
    width: 95%;
    max-width: 1200px;
    max-height: 90vh;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}

.modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    margin: 0;
    font-size: 1.8rem;
}

.close {
    font-size: 2rem;
    font-weight: bold;
    cursor: pointer;
    opacity: 0.8;
    transition: opacity 0.3s ease;
}

.close:hover {
    opacity: 1;
}

.modal-body {
    padding: 30px;
    max-height: calc(90vh - 100px);
    overflow-y: auto;
}

/* Clean Tournament Bracket Layout */
.bracket-tree {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
    min-height: 400px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
}

.bracket-container {
    display: flex;
    align-items: center;
    gap: 60px;
    min-width: 600px;
}

.bracket-side {
    display: flex;
    flex-direction: column;
    gap: 30px;
    flex: 1;
}

.bracket-side.left {
    align-items: flex-end;
}

.bracket-side.right {
    align-items: flex-start;
}

.bracket-side.center {
    align-items: center;
    min-width: 150px;
}

.competitor-slot {
    position: relative;
    margin: 10px 0;
}

.competitor-box {
    background: white;
    border: 2px solid #667eea;
    border-radius: 8px;
    padding: 12px 20px;
    min-width: 160px;
    text-align: center;
    font-weight: 600;
    color: #2c3e50;
    position: relative;
    z-index: 10;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.competitor-box.bye {
    background: #e9ecef;
    border-color: #adb5bd;
    color: #6c757d;
    font-style: italic;
}

.competitor-box:hover {
    border-color: #5a67d8;
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

/* Round titles */
.round-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: #6c757d;
    text-align: center;
    margin-bottom: 15px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Match boxes for intermediate rounds */
.match-slot {
    position: relative;
    margin: 10px 0;
}

.match-box {
    background: white;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    padding: 10px 16px;
    min-width: 140px;
    text-align: center;
    position: relative;
    z-index: 10;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.match-box.semi-final {
    border-color: #ffc107;
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
}

.match-competitors {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.match-competitor {
    background: #f8f9fa;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    color: #495057;
    min-width: 50px;
}

.match-box .vs {
    font-weight: 600;
    font-size: 0.8rem;
    color: #6c757d;
}

/* Connecting lines */
.competitor-slot::before,
.match-slot::before {
    content: '';
    position: absolute;
    top: 50%;
    width: 60px;
    height: 2px;
    background: #667eea;
    z-index: 1;
}

.competitor-slot.left::before,
.match-slot.left::before {
    right: -60px;
}

.competitor-slot.right::before,
.match-slot.right::before {
    left: -60px;
}

.competitor-slot.center::before,
.match-slot.center::before {
    display: none;
}

/* Final match styling */
.final-match {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: 3px solid #5a67d8;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    min-width: 200px;
}

.final-title {
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 15px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.final-competitors {
    display: flex;
    align-items: center;
    gap: 15px;
}

.final-competitor {
    background: rgba(255,255,255,0.2);
    padding: 8px 16px;
    border-radius: 6px;
    font-weight: 600;
    min-width: 80px;
}

.vs {
    font-weight: 700;
    font-size: 1.1rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .bracket-container {
        flex-direction: column;
        gap: 30px;
        min-width: auto;
    }
    
    .bracket-side {
        align-items: center !important;
    }
    
    .competitor-slot::before {
        display: none;
    }
}

.round-header {
    text-align: center;
    margin-bottom: 15px;
    position: sticky;
    top: 0;
    background: white;
    z-index: 10;
    padding: 10px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.round-header h4 {
    margin: 0;
    color: #2c3e50;
    font-size: 1.1rem;
    font-weight: 600;
}

.round-matches {
    display: flex;
    flex-direction: column;
    gap: 20px;
    width: 100%;
}

.match-box {
    background: white;
    border: 2px solid #ecf0f1;
    border-radius: 8px;
    padding: 12px;
    transition: all 0.3s ease;
    position: relative;
    min-height: 80px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.match-box:hover {
    border-color: #667eea;
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
}

.match-box.has-winner {
    border-color: #27ae60;
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
}

.match-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
    font-size: 0.8rem;
    color: #7f8c8d;
    padding-bottom: 8px;
    border-bottom: 1px solid #ecf0f1;
}

.match-number {
    font-weight: 600;
    background: #667eea;
    color: white;
    padding: 3px 6px;
    border-radius: 4px;
}

.match-duration {
    background: #ecf0f1;
    padding: 3px 6px;
    border-radius: 4px;
}

.competitors {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.competitor {
    padding: 8px;
    border-radius: 6px;
    transition: all 0.3s ease;
    position: relative;
    min-height: 32px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: #f8f9fa;
    transition: all 0.3s ease;
}

.competitor.winner {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border: 2px solid #27ae60;
}

.competitor-name {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 5px;
}

.competitor-team {
    font-size: 0.8rem;
    color: #7f8c8d;
}

.vs-divider {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    background: #667eea;
    border-radius: 50%;
    color: white;
    font-size: 0.8rem;
    margin: 4px auto;
    flex-shrink: 0;
}

.winner-indicator {
    position: absolute;
    top: -10px;
    right: -10px;
    background: #27ae60;
    color: white;
    padding: 5px 10px;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 5px;
}

@media (max-width: 768px) {
    .brackets-grid {
        grid-template-columns: 1fr;
    }
    
    .competition-meta {
        flex-direction: column;
        gap: 15px;
    }
    
    .modal-content {
        width: 98%;
        margin: 1% auto;
    }
    
    .modal-body {
        padding: 20px;
    }
}
</style>

<script>
function loadBracket(divisionKey) {
    // Show modal
    const modal = document.getElementById('bracketModal');
    const title = document.getElementById('modalTitle');
    const content = document.getElementById('bracketContent');
    
    title.textContent = 'Loading Bracket...';
    content.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: #667eea;"></i></div>';
    modal.style.display = 'block';
    
    // Get competition ID from the bracket data or use the first available competition
    const competitionId = <?php echo !empty($competition_groups) ? reset($competition_groups)['competition']['id'] : 'null'; ?>;
    
    if (!competitionId) {
        content.innerHTML = '<div style="text-align: center; padding: 40px; color: #e74c3c;"><i class="fas fa-exclamation-triangle"></i><br>No competition selected</div>';
        return;
    }
    
    // Load bracket data
    fetch(`api/brackets.php?competition_id=${competitionId}&division=${encodeURIComponent(divisionKey)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Get the first bracket's data
                const bracketData = data.data && data.data[0];
                if (bracketData) {
                    title.textContent = `${bracketData.division.age_division} - ${bracketData.division.gender} - ${bracketData.division.weight_class} - ${bracketData.division.belt_level}`;
                    content.innerHTML = renderFullBracket(bracketData.matches);
                } else {
                    content.innerHTML = '<div style="text-align: center; padding: 40px; color: #7f8c8d;"><i class="fas fa-info-circle"></i><br>No bracket data found.</div>';
                }
            } else {
                content.innerHTML = `<div style="text-align: center; padding: 40px; color: #e74c3c;"><i class="fas fa-exclamation-triangle"></i><br>Error loading bracket: ${data.error}</div>`;
            }
        })
        .catch(error => {
            content.innerHTML = `<div style="text-align: center; padding: 40px; color: #e74c3c;"><i class="fas fa-exclamation-triangle"></i><br>Error loading bracket: ${error.message}</div>`;
        });
}

function closeBracketModal() {
    document.getElementById('bracketModal').style.display = 'none';
}

function renderFullBracket(matches) {
    if (!matches || matches.length === 0) {
        return '<div style="text-align: center; padding: 40px; color: #7f8c8d;"><i class="fas fa-info-circle"></i><br>No matches found for this bracket.</div>';
    }
    
    // Extract competitors from matches
    const competitors = extractCompetitors(matches);
    const bracketSize = getBracketSize(competitors.length);
    
    // Create proper tournament bracket structure
    const bracket = createTournamentBracket(competitors, bracketSize);
    
    let html = '<div class="bracket-tree">';
    html += '<div class="bracket-container">';
    
    // Render the bracket structure
    html += renderBracketStructure(bracket, matches);
    
    html += '</div>';
    html += '</div>';
    
    return html;
}

function extractCompetitors(matches) {
    const competitors = new Set();
    const competitorMap = new Map();
    
    matches.forEach(match => {
        if (match.competitor1_id && match.competitor1_name && match.competitor1_name !== 'TBD' && match.competitor1_name !== 'Winner of Previous Round') {
            competitors.add(match.competitor1_id);
            competitorMap.set(match.competitor1_id, {
                id: match.competitor1_id,
                name: match.competitor1_name,
                team: match.competitor1_team || ''
            });
        }
        if (match.competitor2_id && match.competitor2_name && match.competitor2_name !== 'TBD' && match.competitor2_name !== 'Winner of Previous Round' && match.competitor2_name !== 'BYE') {
            competitors.add(match.competitor2_id);
            competitorMap.set(match.competitor2_id, {
                id: match.competitor2_id,
                name: match.competitor2_name,
                team: match.competitor2_team || ''
            });
        }
    });
    
    return Array.from(competitors).map(id => competitorMap.get(id));
}

function createTournamentBracket(competitors, bracketSize) {
    const bracket = {
        rounds: [],
        competitors: competitors
    };
    
    // Create first round with competitors and BYEs
    const firstRound = [];
    const byesNeeded = bracketSize - competitors.length;
    
    // Add real competitors
    competitors.forEach(competitor => {
        firstRound.push({
            type: 'competitor',
            data: competitor
        });
    });
    
    // Add BYEs
    for (let i = 0; i < byesNeeded; i++) {
        firstRound.push({
            type: 'bye',
            data: null
        });
    }
    
    // Shuffle to distribute BYEs
    firstRound.sort(() => Math.random() - 0.5);
    
    bracket.rounds.push(firstRound);
    
    // Create subsequent rounds
    let currentRound = firstRound;
    while (currentRound.length > 1) {
        const nextRound = [];
        for (let i = 0; i < currentRound.length; i += 2) {
            nextRound.push({
                type: 'match',
                data: {
                    left: currentRound[i],
                    right: currentRound[i + 1]
                }
            });
        }
        bracket.rounds.push(nextRound);
        currentRound = nextRound;
    }
    
    return bracket;
}

function renderBracketStructure(bracket, originalMatches) {
    let html = '';
    
    // Create left side with all rounds
    html += '<div class="bracket-side left">';
    html += renderBracketSide(bracket, 'left');
    html += '</div>';
    
    // Create center (final match)
    html += '<div class="bracket-side center">';
    html += renderFinalMatch(bracket);
    html += '</div>';
    
    // Create right side with all rounds
    html += '<div class="bracket-side right">';
    html += renderBracketSide(bracket, 'right');
    html += '</div>';
    
    return html;
}

function renderBracketSide(bracket, side) {
    let html = '';
    
    // Get first round competitors
    const firstRound = bracket.rounds[0];
    const isLeft = side === 'left';
    const startIndex = isLeft ? 0 : Math.ceil(firstRound.length / 2);
    const endIndex = isLeft ? Math.ceil(firstRound.length / 2) : firstRound.length;
    const sideCompetitors = firstRound.slice(startIndex, endIndex);
    
    // Render first round (competitors)
    html += '<div class="bracket-round">';
    html += '<div class="round-title">First Round</div>';
    sideCompetitors.forEach((competitor, index) => {
        html += '<div class="competitor-slot">';
        if (competitor.type === 'competitor') {
            html += `<div class="competitor-box">${escapeHtml(competitor.data.name)}</div>`;
        } else {
            html += '<div class="competitor-box bye">BYE</div>';
        }
        html += '</div>';
    });
    html += '</div>';
    
    // Render quarter-finals (if needed)
    if (bracket.rounds.length > 2) {
        html += '<div class="bracket-round">';
        html += '<div class="round-title">Quarter-Finals</div>';
        const quarterCount = Math.ceil(sideCompetitors.length / 2);
        for (let i = 0; i < quarterCount; i++) {
            html += '<div class="match-slot">';
            html += '<div class="match-box">';
            html += '<div class="match-competitors">';
            html += '<div class="match-competitor">Winner</div>';
            html += '<div class="vs">VS</div>';
            html += '<div class="match-competitor">Winner</div>';
            html += '</div>';
            html += '</div>';
            html += '</div>';
        }
        html += '</div>';
    }
    
    // Render semi-finals
    if (bracket.rounds.length > 1) {
        html += '<div class="bracket-round">';
        html += '<div class="round-title">Semi-Finals</div>';
        const semiCount = Math.ceil(sideCompetitors.length / 4);
        for (let i = 0; i < semiCount; i++) {
            html += '<div class="match-slot">';
            html += '<div class="match-box semi-final">';
            html += '<div class="match-competitors">';
            html += '<div class="match-competitor">Winner</div>';
            html += '<div class="vs">VS</div>';
            html += '<div class="match-competitor">Winner</div>';
            html += '</div>';
            html += '</div>';
            html += '</div>';
        }
        html += '</div>';
    }
    
    return html;
}

function renderFinalMatch(bracket) {
    let html = '<div class="final-match">';
    html += '<div class="final-title">FINAL</div>';
    html += '<div class="final-competitors">';
    html += '<div class="final-competitor">Winner</div>';
    html += '<div class="vs">VS</div>';
    html += '<div class="final-competitor">Winner</div>';
    html += '</div>';
    html += '</div>';
    return html;
}

function getTotalCompetitors(matches) {
    const competitors = new Set();
    matches.forEach(match => {
        if (match.competitor1_id) competitors.add(match.competitor1_id);
        if (match.competitor2_id) competitors.add(match.competitor2_id);
    });
    return competitors.size;
}

function getBracketSize(competitorCount) {
    // Find the next power of 2 that can accommodate all competitors
    let size = 2;
    while (size < competitorCount) {
        size *= 2;
    }
    return size;
}



function renderMatchBox(match) {
    const isWinner = match.winner_id && match.winner_id !== '';
    const winnerClass = isWinner ? 'winner' : '';
    const isBye = match.competitor2_name === 'BYE' || match.competitor2_name === 'TBD' || !match.competitor2_id;
    const byeClass = isBye ? 'bye' : '';
    
    let html = `<div class="match-box ${winnerClass} ${byeClass}" data-match-id="${match.id}">`;
    
    // Match header
    html += '<div class="match-header">';
    html += `<span class="match-number">#${match.match_number || match.id}</span>`;
    html += `<span class="match-duration">${match.duration_minutes}m</span>`;
    html += '</div>';
    
    // Competitors
    html += '<div class="competitors">';
    
    // Competitor 1
    const competitor1Winner = isWinner && match.winner_id == match.competitor1_id;
    html += `<div class="competitor ${competitor1Winner ? 'winner' : ''}">`;
    html += `<div class="competitor-name">${escapeHtml(match.competitor1_name || 'TBD')}</div>`;
    if (match.competitor1_team) {
        html += `<div class="competitor-team">${escapeHtml(match.competitor1_team)}</div>`;
    }
    html += '</div>';
    
    // VS or BYE indicator
    if (isBye) {
        html += '<div class="vs-divider"><i class="fas fa-arrow-right"></i></div>';
    } else {
        html += '<div class="vs-divider"><i class="fas fa-fist-raised"></i></div>';
    }
    
    // Competitor 2
    const competitor2Winner = isWinner && match.winner_id == match.competitor2_id;
    html += `<div class="competitor ${competitor2Winner ? 'winner' : ''}">`;
    html += `<div class="competitor-name">${escapeHtml(match.competitor2_name || 'TBD')}</div>`;
    if (match.competitor2_team) {
        html += `<div class="competitor-team">${escapeHtml(match.competitor2_team)}</div>`;
    }
    html += '</div>';
    
    html += '</div>';
    
    // Winner indicator
    if (isWinner) {
        const winnerName = competitor1Winner ? match.competitor1_name : match.competitor2_name;
        html += '<div class="winner-indicator">';
        html += '<i class="fas fa-crown"></i>';
        html += `<span>${escapeHtml(winnerName)}</span>`;
        html += '</div>';
    }
    
    html += '</div>';
    return html;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('bracketModal');
    if (event.target === modal) {
        closeBracketModal();
    }
}

function changeCompetition(competitionId) {
    // Reload the page with the new competition ID
    const url = new URL(window.location);
    url.searchParams.set('competition_id', competitionId);
    window.location.href = url.toString();
}
</script>

<?php
function formatDivisionName($division) {
    // Parse the division_key which is in format: "AGE_WEIGHT_GENDER_BELT"
    $division_key = $division['division_key'];
    
    // Split by underscore and format each part
    $parts = explode('_', $division_key);
    
    if (count($parts) >= 4) {
        $age_division = $parts[0];
        $weight_class = $parts[1];
        $gender = $parts[2];
        $belt_level = $parts[3];
        
        return strtoupper($age_division) . ' - ' . $weight_class . ' - ' . ucfirst($gender) . ' - ' . ucfirst($belt_level);
    }
    
    // Fallback to just the division key if parsing fails
    return $division_key;
}
?>