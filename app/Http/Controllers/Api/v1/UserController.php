<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\UserCollection;
use App\Http\Resources\v1\UserResource;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
 use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return new UserCollection(User::all());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedUser = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'sometimes|string|in:admin,moderator,user'
        ]);

        //Hash the password
        $validatedUser['password'] = Hash::make($validatedUser['password']);

        //create the user
        $user = User::create($validatedUser);

        if($user){
            return response()->json([
            'message' => 'User created successfully',
            'data' => new UserResource($user),
        ], 201);
        } else{
            return response()->json([
            'message' => 'Failed to create User!',
            'data' => new UserResource($user),
        ], 501);
        }
        
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        return new UserResource($user);
    }

    /**
     * Update the specified resource in storage.
     */
   

public function update(Request $request, User $user)
{
    $isPut = $request->isMethod('put');

    $validatedUser = $request->validate([
        'name' => $isPut ? 'required|string|max:255' : 'sometimes|string|max:255',
        'email' => [
            $isPut ? 'required' : 'sometimes',
            'email',
            Rule::unique('users', 'email')->ignore($user->id),
        ],
        'password' => $isPut ? 'required|string|min:8' : 'sometimes|string|min:8',
        'role' => $isPut ? 'required|string|in:admin,moderator,user' : 'sometimes|string|in:admin,moderator,user',
    ]);

    if (isset($validatedUser['password'])) {
        $validatedUser['password'] = Hash::make($validatedUser['password']);
    }

    $user->update($validatedUser);

   if($user){
            return response()->json([
            'message' => 'User updated successfully',
            'data' => new UserResource($user),
        ], 200);
        } else{
            return response()->json([
            'message' => 'Failed to update User!',
            'data' => new UserResource($user),
        ], 500);
    }
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        $user->delete();

        if($user){
            return response()->json([
            'message' => 'User deleted successfully',
            'data' => new UserResource($user),
        ], 201);
        } else{
            return response()->json([
            'message' => 'Failed to delete User!',
            'data' => new UserResource($user),
        ], 501);
    }
}

}
