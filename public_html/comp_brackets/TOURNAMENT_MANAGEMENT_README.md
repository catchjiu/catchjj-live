# Tournament Management System

A complete tournament management system for Catch Jiu Jitsu Academy competitions, featuring live bracket tracking, match management, and real-time result updates.

## 🏆 Features

### Tournament Management
- **Live Match Tracking**: Real-time match status updates
- **Winner Selection**: Easy winner selection interface
- **Running Order**: Complete 95-match tournament schedule
- **Division Management**: Organized by age groups and weight classes
- **Live Bracket Updates**: Brackets automatically update with results

### Database Integration
- **MySQL Database**: Complete tournament data storage
- **Match Results**: Detailed tracking of all match outcomes
- **Division Data**: Comprehensive division information
- **Real-time Updates**: Live synchronization between management and display

## 📁 File Structure

```
comp_brackets/
├── index.html                      # Main bracket selection page
├── bracket.html                    # Individual bracket display
├── tournament_manager.html         # Tournament management interface
├── styles.css                      # Main stylesheet
├── script.js                       # Main JavaScript functionality
├── competition-data.js             # Static competition data
├── setup_tournament_database.sql   # Database schema
├── setup_tournament.php            # Database setup script
├── populate_matches.php            # Match data population
├── get_matches.php                 # API: Get all matches
├── get_divisions.php               # API: Get all divisions
├── get_live_results.php            # API: Get live results
├── update_match.php                # API: Update match results
└── README.md                       # Documentation
```

## 🚀 Quick Start

### 1. Database Setup
```bash
# Run the setup script in your browser
http://localhost/catchjj/comp_brackets/setup_tournament.php
```

### 2. Access the System
- **View Brackets**: `http://localhost/catchjj/comp_brackets/index.html`
- **Manage Tournament**: `http://localhost/catchjj/comp_brackets/tournament_manager.html`

## 🎯 Usage Guide

### For Tournament Officials

#### Starting a Match
1. Open Tournament Manager
2. Find the match in the list
3. Click the "Play" button to start the match
4. The match will appear in the "Current Match" section

#### Recording Results
1. In the Current Match section, click on the winner's name
2. Confirm the winner selection
3. The match will be marked as completed
4. Brackets will automatically update with the result

#### Managing Multiple Matches
- Use filters to find specific divisions or match statuses
- Search by match number for quick access
- View completed matches and their results

### For Spectators

#### Viewing Brackets
1. Open the main bracket page
2. Click on any division to view its bracket
3. Brackets show live results as matches are completed
4. Winners are highlighted in green

#### Following Progress
- Brackets update automatically every 30 seconds
- Completed matches show actual winners
- Tournament progression is clearly visible

## 🗄️ Database Schema

### tournament_matches
- `id`: Primary key
- `match_number`: Match sequence number (1-95)
- `start_time`: Scheduled start time
- `division_id`: Division identifier
- `division_name`: Human-readable division name
- `round_type`: Type of round (Play-in, Quarter-Final, etc.)
- `competitor1`: First competitor name
- `competitor2`: Second competitor name
- `duration_minutes`: Expected match duration
- `status`: Match status (pending, in_progress, completed, cancelled)
- `winner`: Match winner
- `match_notes`: Additional notes

### tournament_divisions
- `id`: Division identifier
- `name`: Division display name
- `weight_class`: Weight category
- `belt_color`: Belt color
- `gender`: Male/Female
- `age_group`: Age category
- `format`: Competition format
- `total_competitors`: Number of competitors

### match_results
- `id`: Primary key
- `match_id`: Foreign key to tournament_matches
- `competitor1_score`: Score for competitor 1
- `competitor2_score`: Score for competitor 2
- `round1_winner`: Winner of round 1
- `round2_winner`: Winner of round 2
- `round3_winner`: Winner of round 3
- `final_winner`: Overall match winner
- `match_duration_actual`: Actual match duration
- `referee_notes`: Referee comments

## 🔧 API Endpoints

### GET /get_matches.php
Returns all tournament matches with current status.

**Response:**
```json
{
  "success": true,
  "matches": [
    {
      "id": 1,
      "match_number": 1,
      "start_time": "11:00:00",
      "division_id": "kid2-light-feather-male",
      "division_name": "KID 2 - LIGHT FEATHER - Male",
      "round_type": "Best of 3 Series",
      "competitor1": "Game Lin",
      "competitor2": "Ian Yang",
      "duration_minutes": 2,
      "status": "pending",
      "winner": null
    }
  ]
}
```

### POST /update_match.php
Updates match status and results.

**Request:**
```json
{
  "match_number": 1,
  "status": "completed",
  "winner": "Game Lin"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Match updated successfully"
}
```

### GET /get_live_results.php
Returns completed match results for bracket updates.

**Response:**
```json
{
  "success": true,
  "results": {
    "kid2-light-feather-male": [
      {
        "match_number": 1,
        "division_id": "kid2-light-feather-male",
        "competitor1": "Game Lin",
        "competitor2": "Ian Yang",
        "winner": "Game Lin",
        "status": "completed"
      }
    ]
  }
}
```

## 🎨 Customization

### Adding New Divisions
1. Add division to `tournament_divisions` table
2. Update `competition-data.js` with bracket structure
3. Add matches to `tournament_matches` table

### Modifying Match Schedule
1. Update match times in `populate_matches.php`
2. Re-run the population script
3. Matches will be updated in the database

### Styling Changes
- Modify `styles.css` for visual updates
- Update color schemes in CSS variables
- Adjust responsive breakpoints as needed

## 📱 Mobile Support

The system is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones

All interfaces adapt to screen size with appropriate layouts.

## 🔒 Security Considerations

- Database credentials should be properly secured
- Consider adding authentication for management functions
- Validate all input data
- Use prepared statements for database queries

## 🚀 Future Enhancements

- **Real-time Notifications**: WebSocket updates for live spectators
- **Print Support**: PDF bracket generation
- **Statistics**: Match duration and performance analytics
- **Video Integration**: Link to match recordings
- **Mobile App**: Native mobile application
- **Multi-tournament Support**: Manage multiple tournaments

## 🐛 Troubleshooting

### Common Issues

**Database Connection Error**
- Check `db_config.php` settings
- Ensure MySQL server is running
- Verify database credentials

**Matches Not Loading**
- Run `setup_tournament.php` to initialize database
- Check PHP error logs
- Verify file permissions

**Brackets Not Updating**
- Check browser console for JavaScript errors
- Verify API endpoints are accessible
- Ensure database has match results

### Support

For technical support or feature requests, contact the development team.

---

**Tournament Management System v1.0**  
Catch Jiu Jitsu Academy
