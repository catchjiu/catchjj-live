# Competition Planner System

A comprehensive competition planning and bracket generation system for BJJ tournaments, designed specifically for administrators and tournament organizers.

## Overview

The Competition Planner System automates the complex process of creating tournament brackets, scheduling matches, and managing tournament flow. It features intelligent gym separation logic, automatic timing calculations, and beautiful visual representations of brackets.

## Features

### 🏆 Smart Bracket Generation
- **Automatic Division Creation**: Automatically groups competitors by age, weight, and belt level
- **Gym Separation Logic**: Ensures athletes from the same academy are placed on opposite sides of brackets
- **Tournament Formats**: Support for both single and double elimination tournaments
- **Dynamic Bracket Sizing**: Automatically calculates optimal bracket sizes based on competitor count

### ⏰ Intelligent Match Scheduling
- **Age-Based Timing**: Automatic match duration calculation based on age divisions
  - Kid 1 & 2: 2 minutes
  - Kid 3: 3 minutes  
  - Kid 4, 5 & 6: 4 minutes
  - Adult divisions: 5 minutes (default)
- **Optimal Breaks**: Automatically schedules 2 matches between each competitor's matches
- **Tournament Flow**: Optimized match order for smooth tournament progression

### 🎨 Beautiful Visual Interface
- **Professional Brackets**: Clean, tournament-ready bracket layouts
- **Competitor Profiles**: Displays athlete names, photos, academies, and logos
- **Interactive Tabs**: Separate views for brackets, match schedule, and tournament summary
- **Responsive Design**: Works seamlessly on desktop and mobile devices

### 📊 Comprehensive Tournament Management
- **Real-time Updates**: Live tournament progress tracking
- **Match Results**: Record and track match outcomes
- **Tournament Statistics**: Detailed analytics and reporting
- **Export Options**: Generate printable brackets and schedules

## System Architecture

### Database Tables

1. **`competition_brackets`** - Stores bracket structures and match trees
2. **`competition_match_schedule`** - Manages match timing and scheduling
3. **`competition_results`** - Tracks match outcomes and scores
4. **`competition_divisions`** - Manages age/weight/belt divisions
5. **`competition_tournament_progress`** - Tracks competitor advancement

### File Structure

```
coach_organisation/
├── competition_planner.php          # Main planning interface
├── generate_brackets.php            # Bracket generation handler
├── view_brackets.php                # Bracket visualization and management
├── setup_competition_planner_database.sql  # Database setup script
└── README.md                        # This documentation
```

## Installation

### 1. Database Setup

Run the database setup script to create the necessary tables:

```sql
mysql -u username -p database_name < setup_competition_planner_database.sql
```

### 2. File Placement

Place all files in your web server's `coach_organisation/` directory, ensuring proper permissions.

### 3. Dependencies

Ensure the following are available:
- PHP 7.4+ with MySQL support
- Bootstrap 5.1.3+ (CDN)
- Font Awesome 6.0+ (CDN)
- Access to existing competition system tables

## Usage Guide

### For Administrators

#### 1. Access the Competition Planner
Navigate to `coach_organisation/competition_planner.php` and log in with admin credentials.

#### 2. Select a Competition
Choose from available upcoming or active competitions. The system will display:
- Competition name and date
- Location and status
- Quick action buttons

#### 3. Generate Brackets
Click "Plan Competition" and select:
- **Tournament Format**: Single or Double Elimination
- **Automatic Processing**: The system handles the rest

#### 4. View and Manage Brackets
Access the generated brackets through:
- **Tournament Brackets Tab**: Visual bracket representation
- **Match Schedule Tab**: Chronological match order with timing
- **Tournament Summary Tab**: Statistics and division breakdown

### For Tournament Organizers

#### 1. Pre-Tournament Setup
- Ensure all competitor registrations are confirmed
- Verify academy information is complete
- Review age divisions and weight classes

#### 2. Bracket Generation
- Run bracket generation during registration close
- Review gym separation logic
- Adjust match timing if needed

#### 3. Tournament Day
- Use match schedule for timing management
- Track match results in real-time
- Monitor tournament progress

## Technical Details

### Bracket Generation Algorithm

1. **Competitor Grouping**: Groups by age division, weight class, and belt level
2. **Academy Separation**: Splits academies into two groups for opposite bracket sides
3. **Bracket Sizing**: Calculates optimal bracket size (power of 2)
4. **Match Creation**: Generates first round matches with proper seeding
5. **Progression Paths**: Creates subsequent round placeholders

### Match Scheduling Logic

1. **Duration Calculation**: Determines match length based on age division
2. **Break Management**: Adds 2-match breaks between competitor appearances
3. **Time Accumulation**: Calculates start and end times for each match
4. **Optimization**: Minimizes conflicts and maximizes efficiency

### Gym Separation Algorithm

1. **Academy Identification**: Groups competitors by academy
2. **Balanced Distribution**: Splits academies into two balanced groups
3. **Seeding Placement**: Places academy groups on opposite bracket sides
4. **Fair Competition**: Ensures diverse matchups in early rounds

## Customization Options

### Match Duration Overrides
Modify the `getMatchDuration()` function in `generate_brackets.php` to adjust timing rules.

### Academy Separation Logic
Customize the `shuffleEntriesByAcademy()` function for different separation strategies.

### Bracket Visualization
Modify CSS in `view_brackets.php` to match your tournament's branding.

## Troubleshooting

### Common Issues

1. **No Competitions Available**
   - Verify competitions exist in the database
   - Check competition status (should be 'upcoming' or 'active')

2. **Bracket Generation Fails**
   - Ensure competitor registrations are confirmed
   - Check database connection and permissions
   - Verify required tables exist

3. **Display Issues**
   - Check browser console for JavaScript errors
   - Verify Bootstrap and Font Awesome CDN access
   - Ensure proper file permissions

### Debug Mode

Enable error logging in PHP to troubleshoot issues:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Security Considerations

- **Authentication Required**: All pages require valid admin login
- **Session Validation**: Proper session management and validation
- **SQL Injection Protection**: Prepared statements for all database queries
- **XSS Prevention**: HTML escaping for all user-generated content

## Performance Optimization

- **Database Indexing**: Optimized indexes for common query patterns
- **Efficient Queries**: Minimal database calls with proper JOINs
- **Caching Strategy**: Consider implementing Redis for large tournaments
- **Lazy Loading**: Load competitor details only when needed

## Future Enhancements

### Planned Features
- **Real-time Updates**: WebSocket integration for live tournament updates
- **Mobile App**: Native mobile application for tournament management
- **Advanced Analytics**: Detailed performance metrics and reporting
- **Integration APIs**: Connect with external tournament systems

### Scalability Improvements
- **Microservices Architecture**: Break down into smaller, focused services
- **Database Sharding**: Support for very large tournaments
- **Cloud Deployment**: AWS/Azure deployment options
- **Load Balancing**: Handle multiple concurrent tournaments

## Support and Maintenance

### Regular Maintenance
- **Database Optimization**: Regular table optimization and index maintenance
- **Log Rotation**: Manage error and access logs
- **Backup Procedures**: Regular database and file backups
- **Security Updates**: Keep PHP and dependencies updated

### Monitoring
- **Performance Metrics**: Track response times and resource usage
- **Error Tracking**: Monitor for system errors and user issues
- **Usage Analytics**: Understand how coaches use the system
- **Feedback Collection**: Gather user input for improvements

## License and Attribution

This system is developed for the Kaohsiung BJJ Academy and related academies. Please ensure proper attribution when modifying or distributing.

---

For technical support or feature requests, please contact the development team or create an issue in the project repository.
