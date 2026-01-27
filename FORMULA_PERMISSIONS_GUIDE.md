# Formula Status-Based Permissions Guide

## Overview
This system implements granular role-based permissions for formula management based on status levels. Users can be granted specific access to view, edit, and manage formulas at different stages of the workflow.

## Permission Structure

### View Permissions
| Permission Name | Description | Access Level |
|---|---|---|
| `view formulas` | Basic permission to access formula module | Required for all formula access |
| `view formulas all status` | Can view formulas in any status (draft, checking, release) | Full view access |
| `view formulas draft` | Can only view formulas in draft status | Limited to draft formulas |
| `view formulas checking` | Can only view formulas in checking status | Limited to checking formulas |
| `view formulas release` | Can only view formulas in release status | Limited to released formulas |

### Edit Permissions
| Permission Name | Description | Access Level |
|---|---|---|
| `edit formulas` | Basic permission to edit formulas | Required for any formula editing |
| `edit formulas draft` | Can edit formulas in draft status | Can modify draft formulas |
| `edit formulas checking` | Can edit formulas in checking status | Can modify checking formulas |

### Status Change Permissions
| Permission Name | Description | Workflow |
|---|---|---|
| `change status draft to checking` | Can promote draft formulas to checking | Draft → Checking |
| `change status checking to release` | Can promote checking formulas to release | Checking → Release |

### Delete Permissions
| Permission Name | Description | Limitation |
|---|---|---|
| `delete formulas draft` | Can delete formulas in draft status | Only draft formulas can be deleted |

### Other Permissions
| Permission Name | Description |
|---|---|
| `create formulas` | Can create new formulas |
| `create trial` | Can create trial versions of existing formulas |

## Status Workflow

```
Draft → Checking → Release
  ↓        ↓         ↓
 Edit    Edit      Lock
Delete    -         -
```

- **Draft**: Full editing capabilities, can be deleted
- **Checking**: Can be edited, cannot be deleted, can be promoted to release
- **Release**: Locked, no editing or deletion allowed

## Suggested Role Configurations

### 1. RnD Formulator
**Target Users**: Junior formulators, lab technicians
```php
'permissions' => [
    'view formulas',
    'view formulas draft',
    'view formulas checking',
    'edit formulas draft',
    'edit formulas checking',
    'create formulas',
    'create trial',
    'change status draft to checking'
]
```

### 2. RnD Supervisor
**Target Users**: Senior formulators, team leads
```php
'permissions' => [
    'view formulas',
    'view formulas all status',
    'edit formulas checking',
    'change status checking to release'
]
```

### 3. RnD Manager
**Target Users**: Department managers, R&D heads
```php
'permissions' => [
    'view formulas',
    'view formulas all status',
    'edit formulas draft',
    'edit formulas checking',
    'change status draft to checking',
    'change status checking to release',
    'delete formulas draft',
    'create formulas',
    'create trial'
]
```

### 4. Quality Control
**Target Users**: QC team members
```php
'permissions' => [
    'view formulas',
    'view formulas checking',
    'view formulas release'
]
```

### 5. Production Team
**Target Users**: Production managers, operators
```php
'permissions' => [
    'view formulas',
    'view formulas release'
]
```

## Implementation Details

### Controller Changes
- **FormulaController**: Updated with status-based permission checks
- **FormulaDetailController**: Updated with composition editing permissions
- **FormulaPermissions Trait**: Centralized permission logic

### Key Features
1. **Granular Access Control**: Users only see formulas they have permission to view
2. **Status-Based Editing**: Edit permissions are enforced based on formula status
3. **Workflow Enforcement**: Status changes require specific permissions
4. **UI Adaptation**: Interface adapts to show only available actions
5. **Security**: All actions are validated server-side

### Database Seeder
Run the seeder to create all permissions:
```bash
php artisan db:seed --class=FormulaStatusPermissionsSeeder
```

### Usage in Code
```php
// Check if user can view specific status
if ($this->canViewFormulaStatus('draft')) {
    // Show draft formulas
}

// Check if user can edit specific status
if ($this->canEditFormulaStatus($formula->status)) {
    // Allow editing
}

// Check if user can change status
if ($this->canChangeFormulaStatus('draft', 'checking')) {
    // Allow status change
}
```

### Blade Templates
```blade
@if(in_array('draft', $allowedStatuses))
    <!-- Show draft filter -->
@endif

@can('edit formulas draft')
    <!-- Show edit button for draft formulas -->
@endcan
```

## Security Considerations

1. **Server-Side Validation**: All permissions are checked server-side
2. **Database Filtering**: Queries are filtered based on allowed statuses
3. **UI Consistency**: Interface elements are hidden/shown based on permissions
4. **Error Handling**: Proper error messages for unauthorized access
5. **Audit Trail**: All status changes are logged with user information

## Migration Path

1. **Install Permissions**: Run the seeder to create new permissions
2. **Assign Roles**: Assign appropriate permissions to existing roles
3. **Test Access**: Verify users have correct access levels
4. **Monitor Usage**: Check logs for any permission-related issues

## Troubleshooting

### Common Issues
1. **No Formulas Visible**: User lacks basic `view formulas` permission
2. **Cannot Edit**: User lacks status-specific edit permissions
3. **Cannot Change Status**: User lacks status transition permissions
4. **UI Elements Missing**: Check permission-based conditionals in templates

### Debug Commands
```bash
# Check user permissions
php artisan tinker
>>> $user = User::find(1);
>>> $user->getAllPermissions();

# Check role permissions
>>> $role = Role::find(1);
>>> $role->permissions;
```