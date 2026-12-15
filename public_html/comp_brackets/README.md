# Competition Brackets System

A beautiful, responsive competition bracket display system for Catch Jiu Jitsu Academy tournaments.

## Features

- **Beautiful Design**: Modern, gradient-based design with smooth animations
- **Responsive Layout**: Works perfectly on desktop, tablet, and mobile devices
- **Multiple Formats**: Supports Best of 3 Series, Round Robin, and Elimination Brackets
- **Easy Navigation**: Click any division card to view the full bracket
- **Full-Screen Brackets**: Each bracket opens in a new window for better viewing
- **Interactive Elements**: Hover effects and smooth transitions

## File Structure

```
comp_brackets/
├── index.html              # Main division selection page
├── bracket.html            # Individual bracket display page
├── styles.css              # Main stylesheet
├── script.js               # Main JavaScript functionality
├── competition-data.js     # All competition data
└── README.md              # This documentation
```

## Usage

1. **Open the main page**: Navigate to `comp_brackets/index.html` in your browser
2. **Select a division**: Click on any division card to view its bracket
3. **View bracket**: The bracket will open in a new window with full details
4. **Navigate back**: Use the back button to return to the main page

## Division Formats

### Best of 3 Series
- Used for 2-competitor divisions
- Simple head-to-head format
- Clean, centered layout

### Round Robin
- Used for 3+ competitor divisions
- All competitors face each other
- Grid layout for easy viewing

### Elimination Bracket
- Used for 4+ competitor divisions
- Traditional tournament bracket format
- Visual connectors between rounds
- Supports byes and play-in matches

## Customization

### Adding New Divisions
1. Open `competition-data.js`
2. Add a new division object with the required properties:
   ```javascript
   'division-id': {
       title: 'Division Name',
       weight: '~XX.Xkg',
       belt: 'Belt Color',
       gender: 'Male/Female',
       format: 'Best of 3 Series/Round Robin/Elimination Bracket',
       competitors: X,
       matches: [
           {
               round: 'Round Name',
               match1: { 
                   competitor1: 'Name 1', 
                   competitor2: 'Name 2', 
                   winner: null 
               }
           }
       ]
   }
   ```
3. Add the corresponding division card to `index.html`

### Styling
- Modify `styles.css` to change colors, fonts, and layouts
- The design uses CSS custom properties for easy color theming
- All animations and transitions are defined in the CSS

### Data Structure
Each division must have:
- `title`: Display name for the division
- `weight`: Weight class (e.g., "~22.7kg")
- `belt`: Belt color (White, Grey, Blue, etc.)
- `gender`: Male or Female
- `format`: Competition format
- `competitors`: Number of competitors
- `matches`: Array of match objects

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## Mobile Responsiveness

The system is fully responsive and includes:
- Flexible grid layouts
- Touch-friendly buttons
- Optimized typography for small screens
- Collapsible navigation elements

## Performance

- Lightweight JavaScript (no external dependencies)
- Optimized CSS with minimal repaints
- Lazy loading of bracket content
- Efficient DOM manipulation

## Future Enhancements

- Real-time score updates
- Tournament management integration
- Print-friendly bracket views
- Export to PDF functionality
- Live streaming integration
