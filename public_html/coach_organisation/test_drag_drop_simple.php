<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Drag and Drop</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        
        .match-box {
            border: 2px solid #007bff;
            margin: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            min-height: 100px;
        }
        
        .match-box.drag-over {
            background: #e3f2fd !important;
            border-color: #2196f3 !important;
            border-style: dashed !important;
        }
        
        .competitor {
            background: #28a745;
            color: white;
            padding: 10px;
            margin: 5px 0;
            border-radius: 4px;
            cursor: move;
            user-select: none;
        }
        
        .competitor.dragging {
            opacity: 0.5;
            transform: rotate(5deg);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .tbd-competitor {
            background: #6c757d;
            color: white;
            padding: 10px;
            margin: 5px 0;
            border-radius: 4px;
            text-align: center;
            font-style: italic;
        }
    </style>
</head>
<body>
    <h2>Test Drag and Drop Functionality</h2>
    
    <div class="match-box" data-match-id="1">
        <h3>Match 1</h3>
        <div class="competitor" draggable="true" data-competitor-id="1">Jia Chen</div>
        <div class="competitor" draggable="true" data-competitor-id="2">Sol Cristina Li</div>
    </div>
    
    <div class="match-box" data-match-id="2">
        <h3>Match 2</h3>
        <div class="competitor" draggable="true" data-competitor-id="3">Nina Liu</div>
        <div class="tbd-competitor">TBD</div>
    </div>
    
    <div class="match-box" data-match-id="3">
        <h3>Match 3</h3>
        <div class="tbd-competitor">TBD</div>
        <div class="tbd-competitor">TBD</div>
    </div>
    
    <script>
        let draggedElement = null;
        let draggedParent = null;

        document.addEventListener('DOMContentLoaded', function() {
            console.log('Setting up drag and drop...');
            
            const competitors = document.querySelectorAll('.competitor[draggable="true"]');
            console.log('Found ' + competitors.length + ' draggable competitors');
            
            competitors.forEach((competitor, index) => {
                console.log('Setting up competitor ' + index + ':', competitor);
                competitor.addEventListener('dragstart', handleDragStart);
                competitor.addEventListener('dragend', handleDragEnd);
            });
            
            const matchBoxes = document.querySelectorAll('.match-box');
            console.log('Found ' + matchBoxes.length + ' match boxes');
            
            matchBoxes.forEach((matchBox, index) => {
                console.log('Setting up match box ' + index + ':', matchBox);
                matchBox.addEventListener('dragover', handleDragOver);
                matchBox.addEventListener('drop', handleDrop);
                matchBox.addEventListener('dragenter', handleDragEnter);
                matchBox.addEventListener('dragleave', handleDragLeave);
            });
        });

        function handleDragStart(e) {
            console.log('Drag started on:', e.target);
            draggedElement = e.target;
            draggedParent = e.target.parentElement;
            e.target.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/html', e.target.outerHTML);
        }

        function handleDragEnd(e) {
            console.log('Drag ended on:', e.target);
            e.target.classList.remove('dragging');
            draggedElement = null;
            draggedParent = null;
        }

        function handleDragOver(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            console.log('Drag over:', e.target);
        }

        function handleDragEnter(e) {
            e.preventDefault();
            if (e.target.classList.contains('match-box')) {
                e.target.classList.add('drag-over');
                console.log('Drag enter match box:', e.target);
            }
        }

        function handleDragLeave(e) {
            if (e.target.classList.contains('match-box')) {
                e.target.classList.remove('drag-over');
                console.log('Drag leave match box:', e.target);
            }
        }

        function handleDrop(e) {
            e.preventDefault();
            e.target.classList.remove('drag-over');
            console.log('Drop on:', e.target, 'Dragged element:', draggedElement);
            
            if (e.target.classList.contains('match-box') && draggedElement) {
                const targetMatchBox = e.target;
                const sourceMatchBox = draggedParent;
                
                // Only allow dropping in different match boxes
                if (targetMatchBox !== sourceMatchBox) {
                    // Find TBD slots in target match box
                    const tbdSlots = targetMatchBox.querySelectorAll('.tbd-competitor');
                    
                    if (tbdSlots.length > 0) {
                        // Replace first TBD slot with dragged competitor
                        const firstTbdSlot = tbdSlots[0];
                        firstTbdSlot.parentNode.replaceChild(draggedElement, firstTbdSlot);
                        
                        // Add TBD slot to source match box
                        const newTbdSlot = document.createElement('div');
                        newTbdSlot.className = 'tbd-competitor';
                        newTbdSlot.textContent = 'TBD';
                        sourceMatchBox.appendChild(newTbdSlot);
                        
                        alert('Competitor moved successfully!');
                    } else {
                        // Check if target match has empty slots (less than 2 competitors)
                        const existingCompetitors = targetMatchBox.querySelectorAll('.competitor[draggable="true"]');
                        if (existingCompetitors.length < 2) {
                            // Add competitor to target match
                            targetMatchBox.appendChild(draggedElement);
                            
                            // Add TBD slot to source match box
                            const newTbdSlot = document.createElement('div');
                            newTbdSlot.className = 'tbd-competitor';
                            newTbdSlot.textContent = 'TBD';
                            sourceMatchBox.appendChild(newTbdSlot);
                            
                            alert('Competitor moved successfully!');
                        } else {
                            alert('This match is already full (2 competitors)');
                        }
                    }
                } else {
                    alert('Cannot move competitor to the same match');
                }
            }
        }
    </script>
</body>
</html>

