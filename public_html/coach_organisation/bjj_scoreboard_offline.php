<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BJJ Scoreboard - Offline Mode</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            overflow: hidden;
        }

        .scoreboard-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .user-header {
            background: rgba(0, 0, 0, 0.3);
            padding: 10px;
            text-align: center;
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
        }

        .user-header h2 {
            font-size: 1.5rem;
            margin: 0;
            color: #fff;
        }

        .user-content {
            flex: 1;
            padding: 10px;
            overflow-y: auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-template-rows: auto auto auto;
            gap: 10px;
        }

        .match-info {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            grid-column: 1 / -1;
        }

        .match-info h3 {
            color: #fff;
            margin-bottom: 8px;
            font-size: 1.2rem;
        }

        .match-info p {
            color: #ddd;
            margin: 3px 0;
            font-size: 0.9rem;
        }

        .time-selection {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            grid-column: 1 / -1;
        }

        .time-selection h4 {
            color: #fff;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .time-dropdown {
            width: 200px;
            padding: 8px 12px;
            font-size: 1rem;
            border: 2px solid #17a2b8;
            border-radius: 8px;
            background: #fff;
            color: #333;
            cursor: pointer;
            margin: 0 auto;
            display: block;
        }

        .time-dropdown:focus {
            outline: none;
            border-color: #28a745;
            box-shadow: 0 0 10px rgba(40, 167, 69, 0.3);
        }

        .scoring-section {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 10px;
        }

        .scoring-section h4 {
            color: #fff;
            margin-bottom: 10px;
            text-align: center;
            font-size: 1rem;
        }

        .score-buttons {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 5px;
            margin-bottom: 8px;
        }

        .score-btn {
            padding: 8px;
            font-size: 0.9rem;
            font-weight: bold;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #fff;
        }

        .score-btn.points-2 { background: #28a745; }
        .score-btn.points-3 { background: #ffc107; }
        .score-btn.points-4 { background: #dc3545; }
        .score-btn.penalty { background: #6f42c1; }
        .score-btn.correction { background: #fd7e14; }

        .score-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
        }

        .correction-buttons {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 5px;
            margin-bottom: 8px;
        }

        .penalty-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5px;
        }

        .timer-controls {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            grid-column: 1 / -1;
        }

        .timer-controls h4 {
            color: #fff;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .timer-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-bottom: 10px;
        }

        .control-btn {
            padding: 8px 15px;
            font-size: 0.9rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #fff;
            font-weight: bold;
        }

        .control-btn.start { background: #28a745; }
        .control-btn.pause { background: #ffc107; }
        .control-btn.reset { background: #6c757d; }
        .control-btn.end-early { background: #dc3545; }

        .control-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
        }

        .time-display {
            font-size: 1.8rem;
            font-weight: bold;
            color: #ffff00;
            text-shadow: 0 0 10px #ffff00;
        }

        .match-controls {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            grid-column: 1 / -1;
        }

        .match-controls h4 {
            color: #fff;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .match-control-buttons {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }

        .match-btn {
            padding: 10px 15px;
            font-size: 0.9rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #fff;
            font-weight: bold;
        }

        .match-btn.undo { background: #6c757d; }
        .match-btn.new-match { background: #17a2b8; }
        .match-btn.athlete-window { background: #fd7e14; }
        .match-btn.end-early { background: #dc3545; }

        .match-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
        }

        .winner-dialog, .early-end-dialog {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
        }

        .dialog-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            max-width: 500px;
            width: 90%;
        }

        .dialog-content h3 {
            color: #333;
            margin-bottom: 20px;
        }

        .dialog-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }

        .btn-primary {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            color: #fff;
            background: #007bff;
        }

        .btn-secondary {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            color: #fff;
            background: #6c757d;
        }

        .athlete-selection {
            margin-bottom: 20px;
        }

        .athlete-selection label {
            display: block;
            margin-bottom: 10px;
            color: #333;
            font-weight: bold;
        }

        .athlete-selection select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
        }

        .score-animation {
            position: absolute;
            font-size: 3rem;
            font-weight: bold;
            color: #00ff00;
            text-shadow: 0 0 20px #00ff00;
            pointer-events: none;
            z-index: 100;
            animation: scoreFloat 1s ease-out forwards;
        }

        @keyframes scoreFloat {
            0% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            100% {
                opacity: 0;
                transform: translateY(-50px) scale(1.2);
            }
        }

        .correction-animation {
            color: #ffff00;
            text-shadow: 0 0 20px #ffff00;
        }

        @media (max-width: 768px) {
            .user-content {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto auto auto auto auto;
            }
            
            .score-buttons {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .correction-buttons {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .match-control-buttons {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="scoreboard-container">
        <!-- User Side (Facing Operator) -->
        <div class="user-header">
            <h2>BJJ Scoreboard Control Panel - Offline Mode</h2>
        </div>
        <div class="user-content">
            <div class="match-info">
                <h3>Current Match</h3>
                <p><strong>Competitor 1</strong> vs <strong>Competitor 2</strong></p>
                <p>Match Time: <span id="user-time">05:00</span></p>
            </div>

            <div class="time-selection">
                <h4>Select Match Duration</h4>
                <select class="time-dropdown" id="durationSelect" onchange="setDurationFromDropdown()">
                    <option value="2">2 minutes</option>
                    <option value="3">3 minutes</option>
                    <option value="4">4 minutes</option>
                    <option value="5" selected>5 minutes</option>
                    <option value="6">6 minutes</option>
                    <option value="7">7 minutes</option>
                    <option value="8">8 minutes</option>
                    <option value="10">10 minutes</option>
                </select>
            </div>

            <div class="scoring-section">
                <h4>Scoring - Competitor 1</h4>
                <div class="score-buttons">
                    <button class="score-btn points-2" onclick="addPoints(1, 2)">+2</button>
                    <button class="score-btn points-3" onclick="addPoints(1, 3)">+3</button>
                    <button class="score-btn points-4" onclick="addPoints(1, 4)">+4</button>
                </div>
                <div class="correction-buttons">
                    <button class="score-btn correction" onclick="subtractPoints(1, 2)">-2</button>
                    <button class="score-btn correction" onclick="subtractPoints(1, 3)">-3</button>
                    <button class="score-btn correction" onclick="subtractPoints(1, 4)">-4</button>
                </div>
                <div class="penalty-buttons">
                    <button class="score-btn penalty" onclick="addPenalty(1)">Penalty +1</button>
                    <button class="score-btn correction" onclick="subtractPenalty(1)">Penalty -1</button>
                </div>
            </div>

            <div class="scoring-section">
                <h4>Scoring - Competitor 2</h4>
                <div class="score-buttons">
                    <button class="score-btn points-2" onclick="addPoints(2, 2)">+2</button>
                    <button class="score-btn points-3" onclick="addPoints(2, 3)">+3</button>
                    <button class="score-btn points-4" onclick="addPoints(2, 4)">+4</button>
                </div>
                <div class="correction-buttons">
                    <button class="score-btn correction" onclick="subtractPoints(2, 2)">-2</button>
                    <button class="score-btn correction" onclick="subtractPoints(2, 3)">-3</button>
                    <button class="score-btn correction" onclick="subtractPoints(2, 4)">-4</button>
                </div>
                <div class="penalty-buttons">
                    <button class="score-btn penalty" onclick="addPenalty(2)">Penalty +1</button>
                    <button class="score-btn correction" onclick="subtractPenalty(2)">Penalty -1</button>
                </div>
            </div>

            <div class="timer-controls">
                <h4>Timer Controls</h4>
                <div class="timer-buttons">
                    <button class="control-btn start" onclick="startTimer()">Start</button>
                    <button class="control-btn pause" onclick="pauseTimer()">Pause</button>
                    <button class="control-btn reset" onclick="resetTimer()">Reset</button>
                </div>
                <div class="time-display" id="user-time-display">05:00</div>
            </div>

            <div class="match-controls">
                <h4>Match Controls</h4>
                <div class="match-control-buttons">
                    <button class="match-btn undo" onclick="undoLastAction()">Undo Last Action</button>
                    <button class="match-btn end-early" onclick="showEarlyEndDialog()">End Match Early</button>
                    <button class="match-btn athlete-window" onclick="openAthleteWindow()">Open Athlete Window</button>
                    <button class="match-btn new-match" onclick="resetMatch()">New Match</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Winner Selection Dialog -->
    <div class="winner-dialog" id="winnerDialog">
        <div class="dialog-content">
            <h3>Time's Up! Select Winner</h3>
            <div id="winnerOptions"></div>
            <div class="dialog-buttons">
                <button class="btn-secondary" onclick="closeWinnerDialog()">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Early End Dialog -->
    <div class="early-end-dialog" id="earlyEndDialog">
        <div class="dialog-content">
            <h3>End Match Early</h3>
            <div id="winnerSelectionStep">
                <p>Select the winner:</p>
                <div class="dialog-buttons">
                    <button class="btn-primary" onclick="selectWinner(1)" id="competitor1Btn">Competitor 1</button>
                    <button class="btn-primary" onclick="selectWinner(2)" id="competitor2Btn">Competitor 2</button>
                    <button class="btn-secondary" onclick="closeEarlyEndDialog()">Cancel</button>
                </div>
            </div>
            <div id="methodSelectionStep" style="display: none;">
                <p>How did <span id="selectedWinnerName"></span> win?</p>
                <div class="dialog-buttons">
                    <button class="btn-primary" onclick="endMatchEarly('Submission')">Submission</button>
                    <button class="btn-primary" onclick="endMatchEarly('DQ')">DQ</button>
                    <button class="btn-primary" onclick="endMatchEarly('Forfeit')">Forfeit</button>
                </div>
                <div class="dialog-buttons" style="margin-top: 10px;">
                    <button class="btn-secondary" onclick="backToWinnerSelection()">Back</button>
                    <button class="btn-secondary" onclick="closeEarlyEndDialog()">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let scores = [0, 0];
        let penalties = [0, 0];
        let timeLeft = 300; // 5 minutes in seconds (default)
        let timerRunning = false;
        let timerInterval;
        let actionHistory = [];
        let matchEnded = false;
        let currentDuration = 5;
        let athleteWindow = null;

        const athleteNames = ['Competitor 1', 'Competitor 2'];

        function openAthleteWindow() {
            if (athleteWindow && !athleteWindow.closed) {
                athleteWindow.focus();
                return;
            }

            const width = 800;
            const height = 600;
            const left = (screen.width - width) / 2;
            const top = (screen.height - height) / 2;

            athleteWindow = window.open('', 'athlete_window', 
                `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=no,status=no,menubar=no,toolbar=no`
            );

            if (athleteWindow) {
                athleteWindow.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>BJJ Competition - Athlete Display</title>
                        <style>
                            body {
                                margin: 0;
                                padding: 0;
                                font-family: 'Arial', sans-serif;
                                background: #000;
                                color: #fff;
                                overflow: hidden;
                            }
                            .athlete-header {
                                background: #111;
                                padding: 20px;
                                text-align: center;
                                border-bottom: 2px solid #333;
                            }
                            .athlete-header h1 {
                                font-size: 2.5rem;
                                margin: 0;
                                color: #fff;
                                font-weight: bold;
                            }
                            .athlete-content {
                                display: flex;
                                height: calc(100vh - 120px);
                                padding: 20px;
                            }
                            .athlete-panel {
                                flex: 1;
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                justify-content: center;
                                padding: 20px;
                                border: 3px solid #333;
                                margin: 0 10px;
                                border-radius: 15px;
                            }
                            .athlete-panel.competitor1 {
                                background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
                                border-color: #0066cc;
                                box-shadow: 0 0 20px rgba(0, 102, 204, 0.3);
                            }
                            .athlete-panel.competitor2 {
                                background: linear-gradient(135deg, #2e1a1a 0%, #3e1616 100%);
                                border-color: #cc0000;
                                box-shadow: 0 0 20px rgba(204, 0, 0, 0.3);
                            }
                            .athlete-name {
                                font-size: 2rem;
                                font-weight: bold;
                                margin-bottom: 20px;
                                text-align: center;
                                color: #fff;
                            }
                            .athlete-score {
                                font-size: 8rem;
                                font-weight: bold;
                                margin-bottom: 20px;
                                color: #00ff00;
                                text-shadow: 0 0 20px #00ff00;
                            }
                            .athlete-penalties {
                                font-size: 3rem;
                                color: #ff0000;
                                margin-bottom: 30px;
                                text-shadow: 0 0 15px #ff0000;
                            }
                            .athlete-time {
                                position: fixed;
                                top: 50%;
                                left: 50%;
                                transform: translate(-50%, -50%);
                                font-size: 6rem;
                                font-weight: bold;
                                color: #ffff00;
                                text-shadow: 0 0 30px #ffff00, 0 0 60px #ffff00;
                                background: rgba(0, 0, 0, 0.8);
                                padding: 20px 40px;
                                border-radius: 15px;
                                border: 3px solid #ffff00;
                                box-shadow: 0 0 30px rgba(255, 255, 0, 0.5);
                                z-index: 1000;
                            }
                        </style>
                    </head>
                    <body>
                        <div class="athlete-header">
                            <h1>BJJ COMPETITION</h1>
                        </div>
                        <div class="athlete-content">
                            <div class="athlete-panel competitor1">
                                <div class="athlete-name" id="athlete1-name">${athleteNames[0]}</div>
                                <div class="athlete-score" id="athlete1-score">0</div>
                                <div class="athlete-penalties" id="athlete1-penalties">0</div>
                            </div>
                            <div class="athlete-panel competitor2">
                                <div class="athlete-name" id="athlete2-name">${athleteNames[1]}</div>
                                <div class="athlete-score" id="athlete2-score">0</div>
                                <div class="athlete-penalties" id="athlete2-penalties">0</div>
                            </div>
                        </div>
                        <div class="athlete-time" id="athlete-time">05:00</div>
                    </body>
                    </html>
                `);
                athleteWindow.document.close();
            }
        }

        function updateAthleteWindow() {
            if (athleteWindow && !athleteWindow.closed) {
                try {
                    athleteWindow.document.getElementById('athlete1-score').textContent = scores[0];
                    athleteWindow.document.getElementById('athlete2-score').textContent = scores[1];
                    athleteWindow.document.getElementById('athlete1-penalties').textContent = penalties[0];
                    athleteWindow.document.getElementById('athlete2-penalties').textContent = penalties[1];
                    athleteWindow.document.getElementById('athlete-time').textContent = formatTime(timeLeft);
                } catch (e) {
                    // Window might be closed or not ready
                }
            }
        }

        function formatTime(seconds) {
            const minutes = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
        }

        function setDuration(minutes) {
            currentDuration = minutes;
            timeLeft = minutes * 60;
            updateTimerDisplay();
            resetTimer();
        }

        function setDurationFromDropdown() {
            const dropdown = document.getElementById('durationSelect');
            const minutes = parseInt(dropdown.value);
            setDuration(minutes);
        }

        function addPoints(athlete, points) {
            if (matchEnded) return;
            
            scores[athlete - 1] += points;
            updateDisplay();
            updateAthleteWindow();
            addToHistory('addPoints', athlete, points);
            showScoreAnimation(athlete, '+' + points, false);
        }

        function subtractPoints(athlete, points) {
            if (matchEnded) return;
            
            scores[athlete - 1] = Math.max(0, scores[athlete - 1] - points);
            updateDisplay();
            updateAthleteWindow();
            addToHistory('subtractPoints', athlete, points);
            showScoreAnimation(athlete, '-' + points, true);
        }

        function addPenalty(athlete) {
            if (matchEnded) return;
            
            penalties[athlete - 1]++;
            updateDisplay();
            updateAthleteWindow();
            addToHistory('addPenalty', athlete, 1);
        }

        function subtractPenalty(athlete) {
            if (matchEnded) return;
            
            penalties[athlete - 1] = Math.max(0, penalties[athlete - 1] - 1);
            updateDisplay();
            updateAthleteWindow();
            addToHistory('subtractPenalty', athlete, 1);
        }

        function updateDisplay() {
            document.getElementById('user-time').textContent = formatTime(timeLeft);
            document.getElementById('user-time-display').textContent = formatTime(timeLeft);
        }

        function addToHistory(action, athlete, points) {
            actionHistory.push({
                action: action,
                athlete: athlete,
                points: points,
                timestamp: Date.now()
            });
        }

        function undoLastAction() {
            if (actionHistory.length === 0) return;
            
            const lastAction = actionHistory.pop();
            
            switch (lastAction.action) {
                case 'addPoints':
                    scores[lastAction.athlete - 1] -= lastAction.points;
                    break;
                case 'subtractPoints':
                    scores[lastAction.athlete - 1] += lastAction.points;
                    break;
                case 'addPenalty':
                    penalties[lastAction.athlete - 1]--;
                    break;
                case 'subtractPenalty':
                    penalties[lastAction.athlete - 1]++;
                    break;
            }
            
            updateDisplay();
            updateAthleteWindow();
        }

        function startTimer() {
            if (!timerRunning && timeLeft > 0) {
                timerRunning = true;
                timerInterval = setInterval(updateTimer, 1000);
            }
        }

        function pauseTimer() {
            timerRunning = false;
            clearInterval(timerInterval);
        }

        function resetTimer() {
            pauseTimer();
            timeLeft = currentDuration * 60;
            updateTimerDisplay();
        }

        function updateTimer() {
            if (timeLeft > 0) {
                timeLeft--;
                updateTimerDisplay();
            } else {
                pauseTimer();
                if (!matchEnded) {
                    showWinnerSelectionDialog();
                }
            }
        }

        function updateTimerDisplay() {
            updateDisplay();
            updateAthleteWindow();
        }

        function showWinnerSelectionDialog() {
            const dialog = document.getElementById('winnerDialog');
            const optionsDiv = document.getElementById('winnerOptions');
            
            let optionsHTML = '';
            if (scores[0] > scores[1]) {
                optionsHTML = `<p>${athleteNames[0]} wins with ${scores[0]} points!</p>
                              <button class="btn-primary" onclick="declareWinner(1, 'Points')">Confirm Winner</button>`;
            } else if (scores[1] > scores[0]) {
                optionsHTML = `<p>${athleteNames[1]} wins with ${scores[1]} points!</p>
                              <button class="btn-primary" onclick="declareWinner(2, 'Points')">Confirm Winner</button>`;
            } else {
                optionsHTML = `<p>It's a tie! Both athletes have ${scores[0]} points.</p>
                              <div class="dialog-buttons">
                                  <button class="btn-primary" onclick="declareWinner(1, 'Tie-Breaker')">${athleteNames[0]} Wins</button>
                                  <button class="btn-primary" onclick="declareWinner(2, 'Tie-Breaker')">${athleteNames[1]} Wins</button>
                              </div>`;
            }
            
            optionsDiv.innerHTML = optionsHTML;
            dialog.style.display = 'block';
        }

        function closeWinnerDialog() {
            document.getElementById('winnerDialog').style.display = 'none';
        }

        let selectedWinner = null;

        function showEarlyEndDialog() {
            // Reset dialog to first step
            document.getElementById('winnerSelectionStep').style.display = 'block';
            document.getElementById('methodSelectionStep').style.display = 'none';
            selectedWinner = null;
            document.getElementById('earlyEndDialog').style.display = 'block';
        }

        function closeEarlyEndDialog() {
            document.getElementById('earlyEndDialog').style.display = 'none';
            // Reset dialog state
            document.getElementById('winnerSelectionStep').style.display = 'block';
            document.getElementById('methodSelectionStep').style.display = 'none';
            selectedWinner = null;
        }

        function selectWinner(winner) {
            selectedWinner = winner;
            const winnerName = athleteNames[winner - 1];
            
            // Update the selected winner name in the dialog
            document.getElementById('selectedWinnerName').textContent = winnerName;
            
            // Show method selection step
            document.getElementById('winnerSelectionStep').style.display = 'none';
            document.getElementById('methodSelectionStep').style.display = 'block';
        }

        function backToWinnerSelection() {
            document.getElementById('winnerSelectionStep').style.display = 'block';
            document.getElementById('methodSelectionStep').style.display = 'none';
            selectedWinner = null;
        }

        function endMatchEarly(method) {
            if (selectedWinner && method) {
                declareWinner(selectedWinner, method);
                closeEarlyEndDialog();
            }
        }

        function declareWinner(athlete, method) {
            matchEnded = true;
            pauseTimer();
            
            const winnerName = athleteNames[athlete - 1];
            
            alert(`Match Ended!\n\nWinner: ${winnerName}\nMethod: ${method}\nFinal Score: ${scores[0]} - ${scores[1]}\nPenalties: ${penalties[0]} - ${penalties[1]}`);
            
            // Reset for next match
            resetMatch();
        }

        function resetMatch() {
            scores = [0, 0];
            penalties = [0, 0];
            timeLeft = currentDuration * 60;
            matchEnded = false;
            actionHistory = [];
            updateDisplay();
            updateTimerDisplay();
            closeWinnerDialog();
            closeEarlyEndDialog();
        }

        function showScoreAnimation(athlete, points, isCorrection) {
            // Score animation would go here if needed in the user window
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (matchEnded) return;
            
            switch(e.key) {
                case ' ': // Spacebar
                    e.preventDefault();
                    if (timerRunning) pauseTimer(); else startTimer();
                    break;
                case 'r':
                case 'R':
                    resetTimer();
                    break;
                case '1':
                    addPoints(1, 2);
                    break;
                case '2':
                    addPoints(1, 3);
                    break;
                case '3':
                    addPoints(1, 4);
                    break;
                case 'q':
                case 'Q':
                    addPenalty(1);
                    break;
                case '4':
                    addPoints(2, 2);
                    break;
                case '5':
                    addPoints(2, 3);
                    break;
                case '6':
                    addPoints(2, 4);
                    break;
                case 'p':
                case 'P':
                    addPenalty(2);
                    break;
                case 'z':
                case 'Z':
                    undoLastAction();
                    break;
            }
        });

        // Initialize display and set default duration
        updateDisplay();
        updateTimerDisplay();
        setDuration(5); // Set 5 minutes as default
    </script>
</body>
</html>
