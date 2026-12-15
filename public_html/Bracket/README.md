# Bracket Viewer App

A beautiful and easy-to-navigate interface for viewing competition brackets. This application provides two main views: a running order view showing all matches chronologically, and an individual brackets view showing tournament-style bracket visualizations.

## ✨ Enhanced Features

### 🏆 Running Order View
- **Chronological Match Display**: View all matches in order of execution
- **Competition Grouping**: Matches grouped by competition with metadata
- **Division Organization**: Matches organized by age division, gender, weight class, and belt level
- **Match Details**: Click on any match to see detailed information
- **Sorting & Filtering**: Sort by match number, round, duration, or division
- **Status Management**: Mark matches as upcoming, ongoing, or completed
- **Winner Selection**: Select winners for completed matches
- **Smooth Animations**: Beautiful fade-in and slide animations
- **Interactive Stats**: Real-time statistics with animated counters

### 🎯 Individual Brackets View
- **Tournament Visualization**: Traditional bracket tree display
- **Interactive Navigation**: Zoom, pan, and center bracket views
- **Match Interactions**: Click matches for detailed information
- **Connected Matches**: Hover to highlight related matches
- **Fullscreen Support**: View brackets in fullscreen mode
- **Print Support**: Print-friendly bracket layouts
- **Glass Morphism Design**: Modern frosted glass effects
- **Gradient Accents**: Beautiful color gradients throughout

### 🔧 General Features
- **Responsive Design**: Works on desktop, tablet, and mobile devices
- **Modern UI**: Beautiful gradient backgrounds and smooth animations
- **Real-time Updates**: Live status updates and match management
- **Export Functionality**: Export data as JSON or CSV
- **Search & Filter**: Find specific matches or divisions quickly
- **API Integration**: RESTful API endpoints for data access
- **Dark/Light Theme**: Toggle between dark and light themes
- **Keyboard Navigation**: Full keyboard support for accessibility
- **Tooltips**: Helpful tooltips for better user experience
- **Loading States**: Smooth loading animations and states
- **Notifications**: Toast notifications for user feedback

## File Structure

```
Bracket Viewer App/
├── index.php                 # Main application entry point
├── css/
│   ├── main.css             # Core styling and layout
│   ├── running-order.css    # Running order specific styles
│   └── bracket-display.css  # Bracket visualization styles
├── js/
│   ├── main.js              # Core JavaScript functionality
│   ├── running-order.js     # Running order interactions
│   └── bracket-display.js   # Bracket display interactions
├── components/
│   ├── running-order.php    # Running order component
│   └── individual-brackets.php # Individual brackets component
├── api/
│   └── brackets.php         # API endpoints for bracket data
└── README.md               # This file
```

## Installation

1. **Prerequisites**: Ensure you have a web server with PHP and MySQL support (MAMP, XAMPP, etc.)

2. **Database Setup**: Make sure your database has the required tables:
   - `competitions`
   - `competition_brackets`
   - `competition_entries`
   - `academies`

3. **Configuration**: Update the database connection in `../db_config.php`

4. **Access**: Navigate to the app in your browser:
   ```
   http://localhost/catchjj/Bracket Viewer App/
   ```

## Usage

### Running Order View
1. Navigate to the "Running Order" tab
2. Use filters to narrow down matches by competition, division, or gender
3. Sort matches using the sort controls
4. Click on matches to view details or update status
5. Use the search function to find specific matches

### Individual Brackets View
1. Navigate to the "Individual Brackets" tab
2. Use navigation controls to zoom, pan, or center brackets
3. Click on match boxes to view detailed information
4. Use fullscreen mode for better bracket visualization
5. Print brackets using the print button

### API Usage
The app provides several API endpoints:

- `GET /api/brackets.php?action=list` - Get all brackets
- `GET /api/brackets.php?action=competitions` - Get competitions list
- `GET /api/brackets.php?action=divisions` - Get divisions list
- `GET /api/brackets.php?action=matches` - Get matches list
- `GET /api/brackets.php?action=stats` - Get bracket statistics

Add query parameters for filtering:
- `competition_id` - Filter by competition
- `division` - Filter by division
- `gender` - Filter by gender
- `format=csv` - Get CSV format instead of JSON

## Customization

### Styling
- Modify CSS files in the `css/` directory
- Main colors are defined in `main.css`
- Component-specific styles are in their respective files

### Functionality
- JavaScript files are modular and can be easily extended
- Add new features by creating additional JS files
- API endpoints can be extended in `api/brackets.php`

### Database Integration
- The app expects specific database schema
- Modify the database queries in `index.php` and `api/brackets.php` as needed
- Ensure proper error handling for database connections

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Performance

- Optimized for large datasets with pagination
- Lazy loading for better performance
- Responsive images and efficient CSS
- Minimal JavaScript dependencies

## Security

- SQL injection protection with prepared statements
- XSS protection with proper output escaping
- CORS headers for API access
- Input validation and sanitization

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check `db_config.php` configuration
   - Ensure database server is running
   - Verify database credentials

2. **No Brackets Displayed**
   - Check if brackets exist in the database
   - Verify database table structure
   - Check for JavaScript errors in browser console

3. **Styling Issues**
   - Clear browser cache
   - Check CSS file paths
   - Verify file permissions

4. **JavaScript Errors**
   - Check browser console for errors
   - Ensure all JS files are loaded
   - Verify PHP output doesn't contain errors

### Debug Mode

Enable debug mode by adding this to the top of `index.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is part of the Catch Jiu-Jitsu competition management system.

## Support

For support or questions, please contact the development team or create an issue in the project repository.

---

**Version**: 1.0.0  
**Last Updated**: January 2024  
**Author**: Catch Jiu-Jitsu Development Team
