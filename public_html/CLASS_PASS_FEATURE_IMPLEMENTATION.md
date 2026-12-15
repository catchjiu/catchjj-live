# Class Pass Feature Implementation

## Overview
This document describes the implementation of a "Class Pass" toggle feature for membership plans in the Kaohsiung BJJ system. The feature allows administrators to designate whether a membership plan is a class pass (with limited class credits) or an unlimited membership.

## Database Changes

### New Field Added
- **Table**: `membership_plans`
- **Field**: `class_pass`
- **Type**: `BOOLEAN`
- **Default**: `FALSE`
- **Description**: Indicates whether a plan is a class pass (TRUE) or unlimited membership (FALSE)

### SQL Script
A migration script `add_class_pass_field.sql` has been created to add this field to existing databases.

## Files Modified

### 1. `database_setup.sql`
- Added `class_pass BOOLEAN DEFAULT FALSE` to the `membership_plans` table creation

### 2. `admin/manage_plans.php`
- **Form**: Added class pass toggle checkbox in the plan creation/editing modal
- **PHP Logic**: Updated CREATE and UPDATE queries to handle the `class_pass` field
- **Display**: Added class pass indicator in plan cards
- **JavaScript**: Updated form handling to populate and save the class pass status

### 3. `admin/edit_member.php`
- **Display**: Added class pass indicator in membership plan selection modal
- **Data**: Updated SQL query to fetch `class_pass` field
- **Logic**: Updated JavaScript to use `class_pass` attribute for determining class credits field visibility

### 4. `admin/payment_management.php`
- **Data**: Updated SQL query to include `class_pass` field

### 5. `admin/admin_complete_registration.php`
- **Data**: Updated SQL query to include `class_pass` field

### 6. `get_plans.php`
- **Data**: Updated SQL query to include `class_pass` field

## How It Works

### For Administrators
1. **Creating/Editing Plans**: When creating or editing a membership plan, administrators can toggle the "This is a class pass plan" checkbox
2. **Plan Display**: Plans marked as class passes will show "Class Pass Plan" indicator in the plan management interface
3. **Member Management**: When editing a member's plan, class pass plans will automatically show the class credits field

### For Members
1. **Class Credits**: If a member has a class pass plan, the class credits field will be visible and editable
2. **Unlimited Plans**: If a member has an unlimited membership plan, the class credits field will be hidden

### Technical Implementation
1. **Form Handling**: The checkbox value is converted to 1 (TRUE) or 0 (FALSE) for database storage
2. **Data Population**: When editing plans, the checkbox is automatically checked/unchecked based on the stored value
3. **UI Logic**: JavaScript functions use the `class_pass` attribute to determine UI behavior
4. **Database Consistency**: All relevant queries have been updated to include the new field

## Usage Examples

### Creating a Class Pass Plan
1. Go to Admin → Manage Plans
2. Click "Add New Plan"
3. Fill in plan details
4. Check "This is a class pass plan"
5. Save the plan

### Editing a Member's Class Pass
1. Go to Admin → Manage Members
2. Click "Edit" on a member
3. Click "Edit Membership"
4. Select a class pass plan
5. The class credits field will automatically appear
6. Set the number of remaining classes
7. Save changes

## Benefits
1. **Clear Distinction**: Easy to identify which plans are class passes vs. unlimited memberships
2. **Automatic UI**: Class credits field automatically shows/hides based on plan type
3. **Consistent Experience**: All interfaces now properly handle class pass vs. unlimited plans
4. **Flexible Management**: Administrators can easily convert existing plans to class passes

## Migration Notes
- Existing plans will default to `class_pass = FALSE` (unlimited)
- Run `add_class_pass_field.sql` on existing databases
- The system will automatically detect and handle both old and new plan types
- No data loss occurs during migration

## Future Enhancements
- Add class pass expiration dates
- Implement automatic class credit deduction
- Add class pass usage analytics
- Support for multiple class pass types (e.g., 5-class, 10-class, etc.)
