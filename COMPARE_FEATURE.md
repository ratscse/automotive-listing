# Vehicle Comparison Feature Documentation

## Overview
The Vehicle Comparison feature allows users to compare up to 3 vehicles side-by-side, viewing all specifications and details in a comparison table.

## Features Implemented

### 1. **Compare Buttons on Cards**
- Archive filters cards: Compare button visible on hover (bottom-right image area)
- Shortcode cards: Compare button visible on hover (bottom-right image area)
- Button shows count: "✓ Added to Compare (X/3)"
- Maximum 3 vehicles can be compared at once

### 2. **Data Storage**
- Uses browser cookies to store selected vehicle IDs
- Cookie lasts 7 days
- Auto-updates when user adds/removes vehicles

### 3. **Comparison Page**
- Auto-created on plugin activation: `/final-gear-compare/`
- Can also be used via shortcode: `[final_gear_compare]`
- Displays vehicles in a professional comparison table

### 4. **Comparison Table Displays**
- **Feature Image**: Large vehicle image (fit to container)
- **Title & Price**: Vehicle name and pricing
- **View Details Link**: Direct link to vehicle page
- **Remove Button**: Remove vehicle from comparison
- **All ACF Fields**: Shows all custom fields from vehicles
- **N/A Handling**: Shows "N/A" for missing fields

### 5. **Sidebar Features**
- Contact form shortcode area
- Professional inquiry box
- Responsive design

## How It Works

### For Users:
1. Browse archive filters or shortcode grid
2. Hover over any vehicle card
3. Click the compare button (⚖)
4. Add up to 3 vehicles
5. Click "View All Inventory" or navigate to `/final-gear-compare/`
6. See detailed comparison of selected vehicles
7. Remove any vehicle to add another

### For Developers:

#### Adding Compare Buttons:
Buttons are automatically added to both card templates. No action needed.

#### Manual Comparison Display:
```php
<?php
if (class_exists('Final_Gear_Auto_Compare')) {
    Final_Gear_Auto_Compare::display_comparison();
}
?>
```

#### Check if Vehicle is in Compare List:
```php
if (Final_Gear_Auto_Compare::is_in_compare($post_id)) {
    // Vehicle is in compare list
}
```

#### Get Compare Count:
```php
$count = Final_Gear_Auto_Compare::get_compare_count();
```

#### Get All Compared Vehicles:
```php
$vehicles = Final_Gear_Auto_Compare::get_compare_list();
```

## AJAX Actions
- `final_gear_compare_add`: Add vehicle to comparison
- `final_gear_compare_remove`: Remove vehicle from comparison

## Files Modified/Created
1. **class-compare.php** - Main compare class
2. **class-compare-setup.php** - Compare page setup
3. **compare.js** - Frontend JavaScript for compare buttons
4. **card.php** - Archive filter cards (added compare button)
5. **card-shortcode.php** - Shortcode cards (added compare button + more fields)
6. **compare.php** - Template for compare page
7. **final-gear-auto-bd.php** - Main plugin file (added includes)
8. **class-archive-filters.php** - Fixed pagination (6 posts per page instead of 2)

## CSS Styling
- Buttons fade in on hover
- Color changes to primary color when selected
- Professional comparison table with organized layout
- Responsive design for mobile devices
- Sidebar for contact forms

## Shortcode Updates
- Now displays 9 fields instead of 3 in shortcode: body, engine, seats, fuel_type, transmission, mileage, year, package, grade
- Archive filters still show only 6 main fields for clean UI

## Pagination Fix
- Changed from 2 to 6 posts per page in archive filters
- Changed comparison from LIKE to exact match (=)
- Proper pagination display in AJAX responses

## User-Friendly Enhancements
1. **Visual Feedback**: Button changes when vehicle added
2. **Toast Notifications**: Shows success/error messages
3. **Clear Remove Option**: Easy to swap vehicles
4. **Contact Integration**: Inquiry form on compare page
5. **Responsive Design**: Works on all devices
6. **Cookie-Based**: Persists selection across pages

## Future Enhancement Suggestions
1. Add email sharing of comparison
2. Add PDF export of comparison
3. Add to wishlist feature
4. View difference between vehicles (spec comparison highlights)
5. Price comparison chart
6. Spec value highlighting for better visibility
7. Add notes field for each vehicle
8. Share comparison link with others
9. Auto-compare feature when visiting archive
10. Comparison history tracking
