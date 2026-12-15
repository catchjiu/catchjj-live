# Bracket Generator

A comprehensive tool for generating and managing competition brackets for Catch Jiu Jitsu tournaments.

## Features

### 🗑️ Clear All Data
- **Clear All Brackets & Results**: Remove all existing brackets and results from the database
- **Production Warning**: Clear warnings before destructive operations
- **Transaction Safety**: All operations use database transactions for data integrity

### 🏆 Generate New Brackets
- **Division-Based Generation**: Create brackets based on age division, weight class, and gender
- **Smart Bracket Logic**: Different bracket types for different age groups
- **Competitor Management**: Select competitors from confirmed registrations
- **Automatic Timing**: Intelligent match scheduling with proper timing

## Age Divisions & Bracket Types

### Kids Brackets
- **Kid 1 & Kid 2**: 2-minute matches
- **Kid 3**: 3-minute matches  
- **Kid 4 & Kid 5**: 4-minute matches

#### Bracket Logic:
- **2 Competitors**: Best of 3 format
- **3 Competitors**: Loser of first match faces the third competitor, winner fights in final
- **4 Competitors**: Semi-finals → Gold medal match + Bronze medal match
- **5+ Competitors**: Winners bracket + Losers bracket (Bronze medal)

### Adult Brackets
- **Juvenile (16-17)**: 5-minute matches
- **Adult 18+**: 5-minute matches
- **Master 30+**: 5-minute matches
- **Master 36+**: 5-minute matches

#### Bracket Logic:
- **All Adult Divisions**: Single elimination format

## Timing System

### Event Schedule
- **Start Time**: 11:00 AM
- **No Rest Time**: Matches run continuously
- **Order**: Youngest kids first → Juvenile → Adult → Master 30 → Master 36
- **Break Time**: 2-5 match breaks between competitor matches
- **Interweaving**: Matches are scheduled to keep competition flowing

### Match Durations
| Age Division | Duration |
|--------------|----------|
| Kid 1, Kid 2 | 2 minutes |
| Kid 3 | 3 minutes |
| Kid 4, Kid 5 | 4 minutes |
| Juvenile, Adult, Masters | 5 minutes |

## Database Tables

### Primary Tables
- **`competitions`**: Competition information
- **`competition_entries`**: Competitor registrations
- **`users`**: User profiles and information
- **`competition_match_schedule`**: Generated match schedule
- **`competition_results`**: Match results and winners

### Key Fields
- **`division_key`**: Format: `{age_division}_{weight_class}_{gender}`
- **`bracket_type`**: Type of bracket (best_of_3, kids_3_person, etc.)
- **`start_time_minutes`**: Match start time in minutes from midnight
- **`duration_minutes`**: Match duration in minutes
- **`estimated_end_time_minutes`**: Calculated end time

## Usage

### 1. Access the Generator
Navigate to: `http://localhost/catchjj/Bracket/bracket_generator/`

### 2. Clear Existing Data (Optional)
- Click "Clear All Brackets & Results"
- Confirm the warning dialog
- All existing brackets and results will be removed

### 3. Generate New Brackets
1. **Select Competition**: Choose from existing competitions
2. **Choose Division**: Select age division (Kid 1-5, Juvenile, Adult, Master)
3. **Enter Weight Class**: Specify weight class (e.g., Light, Middle, Heavy)
4. **Select Gender**: Choose Male or Female
5. **Select Competitors**: Check competitors to include in bracket
6. **Generate**: Click "Generate Brackets" to create the bracket
7. **Confirm**: Review and confirm the generated bracket

### 4. View Results
- Generated brackets appear in the main bracket viewer
- Matches are automatically scheduled with proper timing
- Competitors are properly matched based on bracket logic

## Technical Details

### File Structure
```
bracket_generator/
├── index.php          # Main generator interface
├── css/
│   └── generator.css  # Generator-specific styles
├── js/
│   └── generator.js   # Generator functionality
├── test.php          # Test page for debugging
└── README.md         # This documentation
```

### API Endpoints
- **POST** `index.php?action=clear_all` - Clear all brackets and results
- **POST** `index.php?action=get_competitors` - Get competitors for division
- **POST** `index.php?action=generate_brackets` - Generate new brackets
- **POST** `index.php?action=get_competitions` - Get available competitions

### Bracket Generation Logic

#### Best of 3 (2 competitors)
1. Match 1: Competitor A vs Competitor B
2. Match 2: Competitor A vs Competitor B (if needed)
3. Match 3: Competitor A vs Competitor B (if needed)

#### Kids 3-Person
1. Match 1: Competitor A vs Competitor B
2. Match 2: Loser of Match 1 vs Competitor C
3. Match 3: Winner of Match 1 vs Winner of Match 2

#### Kids 4-Person
1. Semi-Final 1: Competitor A vs Competitor B
2. Semi-Final 2: Competitor C vs Competitor D
3. Bronze Match: Loser Semi 1 vs Loser Semi 2
4. Gold Match: Winner Semi 1 vs Winner Semi 2

#### Kids 5+ Person
- Winners bracket leading to gold medal
- Losers bracket leading to bronze medal
- Proper elimination structure

#### Single Elimination (Adults)
- Standard single elimination tournament
- Winner advances, loser is eliminated

## Safety Features

### Data Protection
- **Confirmation Dialogs**: Multiple confirmations for destructive operations
- **Transaction Safety**: All database operations use transactions
- **Error Handling**: Comprehensive error handling and user feedback
- **Production Warnings**: Clear warnings when working with production data

### Validation
- **Competitor Validation**: Ensures at least 2 competitors selected
- **Form Validation**: All required fields must be completed
- **Database Validation**: Proper error handling for database operations

## Troubleshooting

### Common Issues
1. **No Competitors Found**: Check that competitors are registered and confirmed
2. **Database Connection Error**: Verify database configuration
3. **Permission Errors**: Ensure proper file permissions

### Debug Mode
- Access `test.php` for database connection testing
- Check browser console for JavaScript errors
- Review PHP error logs for server-side issues

## Future Enhancements

### Planned Features
- **Bracket Visualization**: Visual bracket display
- **Real-time Updates**: Live bracket updates
- **Export Options**: Export brackets to various formats
- **Advanced Scheduling**: More sophisticated timing algorithms
- **Bracket Templates**: Save and reuse bracket configurations

### Integration
- **Tournament Management**: Integration with tournament management system
- **Live Scoring**: Real-time score updates
- **Mobile App**: Mobile-friendly interface
- **API Integration**: RESTful API for external systems

## Support

For technical support or feature requests, please contact the development team.

---

**⚠️ Important**: This tool works with the production database. Always backup data before making changes.
