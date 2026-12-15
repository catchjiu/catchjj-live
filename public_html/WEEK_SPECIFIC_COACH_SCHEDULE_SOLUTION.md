# Week-Specific Coach Schedule Solution

## Problem Description
The original issue was that when coaches added classes to their schedule for the current week, those classes would also appear in next week's schedule. This happened because the system was designed for **recurring weekly availability** (same schedule every week) rather than **week-specific schedules**.

## Root Cause
The `coach_availability` table was designed with this structure:
- `coach_id` - Which coach
- `day_of_week` - Monday, Tuesday, etc.
- `start_time` and `end_time` - Time slots
- `price` - Cost for 1-on-1 sessions
- `is_active` - Whether the slot is available

This meant that when a coach set their availability for "Monday 9-10 AM", it would apply to **every Monday**, not just a specific week.

## Solution Implemented

### 1. Database Schema Update
Added a new field to the `coach_availability` table:
```sql
ALTER TABLE coach_availability 
ADD COLUMN week_start_date DATE NULL AFTER is_active;
```

**Key Benefits:**
- `week_start_date` stores the Monday date of the week for this availability
- `NULL` values can represent recurring weekly availability (backward compatibility)
- Each week can now have a completely different schedule

### 2. Updated Coach Schedule System (`coach_schedule.php`)

#### **Week Navigation**
- Previous/Next week buttons now properly navigate between different weeks
- Each week shows only the availability for that specific week
- Current week is highlighted and easily accessible

#### **Week-Specific Schedule Management**
- Coaches can set different schedules for different weeks
- Each week's schedule is saved independently
- No more cross-contamination between weeks

#### **Copy Schedule Feature**
- Added a "Copy Current Week" button for non-current weeks
- Allows coaches to easily duplicate their current week's schedule to other weeks
- Saves time when setting up similar weeks

### 3. Updated Booking System (`book_1to1.php`)
- Members can only book 1-on-1 sessions for weeks where coaches have set availability
- Coaches are only shown if they have availability for the current week
- Prevents booking issues when coaches have different weekly schedules

## How It Works Now

### **Before (Problem):**
1. Coach sets Monday 9-10 AM availability
2. System stores: `day_of_week = 'Monday', start_time = '09:00:00'`
3. This applies to **every Monday** (current week, next week, all future weeks)
4. Coach can't have different schedules for different weeks

### **After (Solution):**
1. Coach sets Monday 9-10 AM availability for current week
2. System stores: `day_of_week = 'Monday', start_time = '09:00:00', week_start_date = '2024-01-15'`
3. This only applies to the week starting January 15, 2024
4. Coach can set completely different schedules for other weeks

## Files Modified

### **Core System Files:**
1. **`coach/coach_schedule.php`** - Main coach schedule management
2. **`book_1to1.php`** - Member booking system
3. **`add_week_specific_coach_schedule.sql`** - Database migration script

### **Weekly View Files (Previous Fix):**
1. **`coach/weekly_view.php`** - Coach weekly booking view
2. **`admin/weekly_view.php`** - Admin weekly booking view
3. **`coach/weekly_view_backup.php`** - Backup file

## Database Migration

Run the SQL script to update your database:
```bash
# In phpMyAdmin or MySQL command line
source add_week_specific_coach_schedule.sql
```

This will:
- Add the `week_start_date` field
- Create performance indexes
- Set existing records to current week (maintaining backward compatibility)
- Add helpful comments

## Benefits

### **For Coaches:**
✅ **Flexible Scheduling** - Different schedules for different weeks
✅ **Easy Management** - Copy current week to other weeks
✅ **Clear Navigation** - Easy week-to-week navigation
✅ **No Confusion** - Each week shows only its own schedule

### **For Members:**
✅ **Accurate Booking** - Only see available slots for the current week
✅ **No Surprises** - Won't book slots that don't exist
✅ **Better Experience** - Clear understanding of coach availability

### **For Administrators:**
✅ **Better Oversight** - Clear view of weekly schedules
✅ **Easier Management** - Week-specific schedule management
✅ **Reduced Errors** - No more schedule conflicts between weeks

## Usage Instructions

### **Setting Week-Specific Schedules:**
1. Navigate to Coach Schedule page
2. Use Previous/Next week buttons to select target week
3. Set availability for that specific week
4. Save the schedule

### **Copying Schedules:**
1. Set up your schedule for the current week
2. Navigate to another week (Previous/Next)
3. Click "Copy Current Week" button
4. Confirm the action
5. Your current week's schedule is copied to the target week

### **Managing Different Weeks:**
- Each week maintains its own independent schedule
- Changes to one week don't affect other weeks
- You can have completely different availability patterns for different weeks

## Technical Details

### **Database Changes:**
- New field: `week_start_date DATE NULL`
- New index: `idx_coach_availability_week (coach_id, week_start_date)`
- Backward compatibility maintained

### **API Changes:**
- `save_schedule` now includes `week_start_date`
- `copy_current_week_schedule` action added
- `fetch_availability` now filters by week

### **Frontend Changes:**
- Week navigation properly updates displayed schedule
- Copy schedule button for non-current weeks
- Week-specific form submission

## Future Enhancements

### **Potential Improvements:**
1. **Recurring Schedule Templates** - Set a base schedule that repeats
2. **Bulk Week Operations** - Copy schedule to multiple weeks
3. **Schedule Templates** - Save and reuse common schedule patterns
4. **Conflict Detection** - Warn about overlapping schedules
5. **Schedule Analytics** - Track availability patterns over time

## Testing

### **Test Scenarios:**
1. Set schedule for current week
2. Navigate to next week - should show empty schedule
3. Set different schedule for next week
4. Navigate back to current week - should show original schedule
5. Use copy feature to duplicate schedules
6. Verify bookings only work for weeks with availability

## Conclusion

This solution transforms the coach scheduling system from a simple recurring weekly system to a flexible, week-specific scheduling system. Coaches can now have completely different schedules for different weeks, members get accurate availability information, and administrators have better oversight of the scheduling system.

The implementation maintains backward compatibility while adding powerful new functionality that addresses the original issue and provides significant additional value.
