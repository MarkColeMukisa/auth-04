<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Http\Resources\v1\UserResource;

class AuthController extends Controller
{
    public function register(Request $request){
        // validate the user
        $validatedUser = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|string|in:admin,moderator,user',
        ]);
        // Hash the password
        $validatedUser['password'] = Hash::make($validatedUser['password']);
        // create the user
        $user = User::create($validatedUser);
        // generate a token
        $token = $user->createToken('auth_token')->plainTextToken;
        // generate a json response
        if($user){
            return response()->json([
            'message' => 'User registered successfully!',
            'data' => new UserResource($user),
            'token' => $token
        ], 200);
        } else{
            return response()->json([
            'message' => 'Failed to register User!'
        ], 500);
        }
        
    }

    public function login(Request $request){
        // validate the user
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        // find user by email
        $user = User::where('email', $request->email)->first();

        // check if user exists n password is correct
        if(!$user || !Hash::check($request->password,$user->password)){
            return response()->json([
                'message' => 'Invalid Credentials'
            ], 401);
        }

        /**
         * TOKEN ABILITIES ASSIGNMENT DOCUMENTATION
         * ========================================
         * 
         * Laravel Sanctum allows assigning specific abilities (permissions) to tokens.
         * This enables fine-grained access control where different user roles get different permissions.
         * 
         * Step 1: Define Role-Based Server Abilities
         * - admin: Full server management (create, update, delete)
         * - moderator: Limited server management (create, update only)
         * - user: No server management abilities
         */
        $roleAbilities = match($user->role){
            'admin' => ['server:create','server:update','server:delete'],
            'moderator' => ['server:create','server:update'],
            'user' => [],
            default => []
        };

        /**
         * Step 2: Define Role-Based User Management Abilities
         * - admin: Full user CRUD operations
         * - moderator: Can create and update users (no delete)
         * - user: Read-only access to user data
         */
        $userAbilities = match($user->role){
            'admin' => ['users:create','users:update','users:delete'],
            'moderator' => ['users:create','users:update'],
            'user' => ['users:view'],
            default => ['users:view']
        };

        /**
         * Step 3: Combine All Abilities
         * Merge role-based server abilities with user management abilities
         * to create a comprehensive permissions array for the token
         */
        $allAbilities = array_merge($roleAbilities, $userAbilities);

        /**
         * Step 4: Set Welcome Message Based on Role
         * Provide role-specific welcome messages for better UX
         */
        $welcomeMessage = match($user->role){
            'admin' => 'Welcome Admin!',
            'moderator' => 'Welcome Moderator!',
            'user' => 'Welcome User!',
            default => 'Welcome!'
        };

        /**
         * Step 5: Generate Token with Abilities
         * createToken(name, abilities) - assigns the combined abilities to the token
         * The token will only have access to the specified abilities
         */
        $token = $user->createToken('auth_token', $allAbilities)->plainTextToken;

        // generate a json response
        return response()->json([
            'message' => $welcomeMessage,
            'data' => new UserResource($user),
            'token' => $token
        ], 200);

        
    }

    public function logout(Request $request){
            // Revoke the current access token
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'message' => 'Logged out successfully!'
            ], 200);
        }

    /**
     * CHECK TOKEN ABILITIES DOCUMENTATION
     * ===================================
     * 
     * This endpoint demonstrates how to check if the current token has specific abilities.
     * You can use this for debugging or providing users with information about their permissions.
     * 
     * Token ability checking methods:
     * 1. $request->user()->tokenCan('ability') - Check if token has specific ability
     * 2. $request->user()->currentAccessToken()->abilities - Get all token abilities
     * 3. $request->user()->currentAccessToken()->can('ability') - Alternative check method
     */
    public function checkAbilities(Request $request){
        $user = $request->user();
        $token = $user->currentAccessToken();
        
        // Get all abilities assigned to the current token
        $allAbilities = $token->abilities;
        
        // Check specific abilities (examples)
        $canCreateUsers = $user->tokenCan('users:create');
        $canDeleteUsers = $user->tokenCan('users:delete');
        $canCreateServers = $user->tokenCan('server:create');
        $canViewUsers = $user->tokenCan('users:view');
        
        // You can also check multiple abilities at once
        $hasAnyUserAbility = $user->tokenCan('users:create') || 
                            $user->tokenCan('users:update') || 
                            $user->tokenCan('users:delete') || 
                            $user->tokenCan('users:view');
        
        return response()->json([
            'message' => 'Token abilities checked successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role
            ],
            'token_info' => [
                'name' => $token->name,
                'all_abilities' => $allAbilities,
                'created_at' => $token->created_at
            ],
            'ability_checks' => [
                'can_create_users' => $canCreateUsers,
                'can_delete_users' => $canDeleteUsers,
                'can_create_servers' => $canCreateServers,
                'can_view_users' => $canViewUsers,
                'has_any_user_ability' => $hasAnyUserAbility
            ],
            'usage_examples' => [
                'in_controller' => 'if($request->user()->tokenCan("users:create")) { /* allow action */ }',
                'in_middleware' => 'Route::middleware("ability:users:create")->get("/users", ...)',
                'in_blade' => '@can("users:create") <button>Create User</button> @endcan'
            ]
        ], 200);
    }
}
