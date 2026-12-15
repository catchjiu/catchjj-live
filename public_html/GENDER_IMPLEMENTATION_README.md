# Gender Implementation for Competition Brackets

This document outlines the implementation of gender-based competition brackets across the BJJ competition system.

## Overview

The system now supports gender-separated competition brackets, allowing for more fair and organized competitions by separating male and female competitors into different divisions.

## Database Changes

### 1. Users Table
- **Added**: `gender` column (ENUM: 'male', 'female')
- **Default**: 'male'
- **Position**: After `last_name` column

### 2. Competition Entries Table
- **Added**: `gender` column (ENUM: 'male', 'female')
- **Default**: 'male'
- **Position**: After `user_id` column
- **Updated**: Unique constraint now includes gender to allow same user in different gender divisions

### 3. Indexes Added
- `idx_users_gender` on users.gender
- `idx_competition_entries_gender` on competition_entries.gender

## SQL Script

Run the following script to implement database changes:

```sql
-- Execute add_gender_columns.sql in phpMyAdmin
```

## Frontend Changes

### 1. Signup Form (`comp/signup.html`)
- **Added**: Gender selection dropdown
- **Options**: Male, Female
- **Languages**: English and Chinese support
- **Required**: Yes

### 2. Competition Brackets (`comp_coach/view_brackets.php`)
- **Updated**: SQL query to group by gender
- **Display**: Gender icon and label on each division card
- **Statistics**: Added male/female bracket counts
- **Layout**: Adjusted from 4 columns to 6 columns for stats

## Backend Changes

### 1. Signup Handler (`comp/signup_handler.php`)
- **Added**: Gender field validation
- **Updated**: INSERT statement to include gender
- **Updated**: Parameter binding to include gender

### 2. Competition Handlers
- **Updated**: `comp/competition_handler.php`
- **Updated**: `competition_handler.php` (root)
- **Added**: Gender field validation
- **Updated**: INSERT statements to include gender

### 3. View Brackets (`comp_coach/view_brackets.php`)
- **Updated**: `getAllCompetitionBrackets()` function
- **Added**: Gender to GROUP BY clause
- **Added**: Gender display in division cards
- **Added**: Gender-based statistics

## Competition Bracket Logic

### Before (Mixed Gender)
- All competitors in same division regardless of gender
- Single bracket per: belt level + age division + weight class

### After (Gender Separated)
- Separate brackets for each gender
- Brackets now: belt level + age division + weight class + gender
- More fair competition structure

## File Structure

```
├── add_gender_columns.sql              # Database setup script
├── comp/
│   ├── signup.html                     # Updated with gender field
│   ├── signup_handler.php              # Updated to process gender
│   └── competition_handler.php         # Updated to include gender
├── comp_coach/
│   └── view_brackets.php               # Updated for gender separation
├── competition_handler.php              # Updated to include gender
└── GENDER_IMPLEMENTATION_README.md     # This documentation
```

## Installation Instructions

### Step 1: Database Setup
1. Run the SQL script in phpMyAdmin:
   ```sql
   -- Execute add_gender_columns.sql
   ```

### Step 2: Verify Changes
1. Check that gender columns exist in both tables
2. Verify indexes are created
3. Test signup form with gender selection
4. Test competition registration with gender
5. Verify brackets are separated by gender

### Step 3: Update Existing Data
- Existing users will have gender set to 'male' by default
- Existing competition entries will inherit gender from users table
- Consider updating existing users with correct gender information

## Benefits

1. **Fair Competition**: Separates competitors by gender for more balanced matches
2. **Better Organization**: Clear division structure for tournament organizers
3. **Improved Experience**: Competitors compete against similar skill levels within their gender
4. **Compliance**: Meets standard BJJ competition requirements

## Future Enhancements

1. **Gender Filtering**: Add gender filter to competition brackets view
2. **Gender Statistics**: Enhanced reporting on gender distribution
3. **Mixed Divisions**: Support for mixed-gender divisions where appropriate
4. **Gender Validation**: Additional validation for competition registration

## Testing Checklist

- [ ] Gender field appears in signup form
- [ ] Gender is required and validated
- [ ] Gender is stored in users table
- [ ] Gender is stored in competition_entries table
- [ ] Competition brackets show separate divisions by gender
- [ ] Statistics display male/female bracket counts
- [ ] Gender icons and labels display correctly
- [ ] Existing data migration works correctly

## Notes

- Gender options are limited to Male and Female for BJJ competition standards
- Default gender is 'male' for existing users
- Gender separation applies to all competition brackets
- No changes to existing competition logic beyond gender separation
