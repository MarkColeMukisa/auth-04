# Laravel Sanctum Token Abilities Guide

## Overview
This guide explains how token abilities are assigned and checked in this Laravel application using Laravel Sanctum.

## Token Abilities Assignment

### Step 1: Role-Based Ability Definition
```php
// Server management abilities by role
$roleAbilities = match($user->role){
    'admin' => ['server:create','server:update','server:delete'],
    'moderator' => ['server:create','server:update'],
    'user' => [],
    default => []
};

// User management abilities by role
$userAbilities = match($user->role){
    'admin' => ['users:create','users:update','users:delete'],
    'moderator' => ['users:create','users:update'],
    'user' => ['users:view'],
    default => ['users:view']
};
```

### Step 2: Combine Abilities
```php
$allAbilities = array_merge($roleAbilities, $userAbilities);
```

### Step 3: Create Token with Abilities
```php
$token = $user->createToken('auth_token', $allAbilities)->plainTextToken;
```

## Checking Token Abilities

### In Controllers
```php
// Check single ability
if ($request->user()->tokenCan('users:create')) {
    // User can create users
}

// Check multiple abilities (OR logic)
if ($request->user()->tokenCan('users:create') || $request->user()->tokenCan('users:update')) {
    // User can create OR update users
}

// Get all token abilities
$abilities = $request->user()->currentAccessToken()->abilities;
```

### In Routes (Middleware)
```php
// Require specific ability
Route::middleware(['auth:sanctum', 'ability:users:create'])->post('/users', [UserController::class, 'store']);

// Require any of multiple abilities
Route::middleware(['auth:sanctum', 'abilities:users:create,users:update'])->group(function() {
    // Routes requiring either create or update abilities
});
```

### In Blade Templates
```blade
@can('users:create')
    <button>Create User</button>
@endcan

@cannot('users:delete')
    <p>You don't have permission to delete users</p>
@endcannot
```

## API Endpoints

### Check Current Token Abilities
**GET** `/api/v1/check-abilities`

Headers:
```
Authorization: Bearer {your_token}
```

Response:
```json
{
    "message": "Token abilities checked successfully",
    "user": {
        "id": 1,
        "name": "John Doe",
        "role": "admin"
    },
    "token_info": {
        "name": "auth_token",
        "all_abilities": [
            "server:create",
            "server:update", 
            "server:delete",
            "users:create",
            "users:update",
            "users:delete"
        ],
        "created_at": "2025-08-08T06:23:51.000000Z"
    },
    "ability_checks": {
        "can_create_users": true,
        "can_delete_users": true,
        "can_create_servers": true,
        "can_view_users": true,
        "has_any_user_ability": true
    }
}
```

## Role-Based Permissions Matrix

| Role | Server Create | Server Update | Server Delete | Users Create | Users Update | Users Delete | Users View |
|------|---------------|---------------|---------------|--------------|--------------|--------------|------------|
| **Admin** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Moderator** | ✅ | ✅ | ❌ | ✅ | ✅ | ❌ | ✅ |
| **User** | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |

## Common Patterns

### Protecting Controller Actions
```php
public function store(Request $request)
{
    if (!$request->user()->tokenCan('users:create')) {
        return response()->json(['error' => 'Insufficient permissions'], 403);
    }
    
    // Create user logic
}
```

### Dynamic UI Based on Abilities
```php
public function dashboard(Request $request)
{
    $user = $request->user();
    
    return response()->json([
        'user' => $user,
        'permissions' => [
            'can_manage_servers' => $user->tokenCan('server:create'),
            'can_manage_users' => $user->tokenCan('users:create'),
            'is_admin' => $user->tokenCan('users:delete')
        ]
    ]);
}
```

### Conditional Route Registration
```php
// Only register admin routes if user has admin abilities
if ($request->user()->tokenCan('users:delete')) {
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
}
```

## Best Practices

1. **Use Descriptive Ability Names**: Use format `resource:action` (e.g., `users:create`, `server:delete`)

2. **Check Abilities Early**: Verify permissions at the start of controller methods

3. **Fail Securely**: Default to denying access when abilities are unclear

4. **Document Permissions**: Keep this guide updated when adding new abilities

5. **Test Thoroughly**: Always test with different user roles to ensure proper access control

## Testing Token Abilities

You can test the abilities system using the provided endpoints:

1. **Register** a user with a specific role
2. **Login** to get a token with role-based abilities
3. **Check abilities** using the `/check-abilities` endpoint
4. **Test protected routes** with different tokens to verify access control
