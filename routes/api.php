<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public API routes

Route::post('/register', [AuthController::class, 'register']);

Route::post('/login', [AuthController::class, 'login']);

// Protected API routes

Route::middleware('auth:sanctum')->group(function () {

    // Get currently authenticated user
    Route::get('/user', function (Request $request) {

        return response()->json(
            $request->user()->only([
                'id',
                'name',
                'email',
                'role',
            ])
        );

    });

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // Admin-only API routes
    Route::middleware('role:admin')->group(function () {

        Route::get('/admin/reports', function () {

            return response()->json([

                'message' => 'Welcome Admin!',

                'data' => 'This is confidential admin information.',

            ]);

        });

    });

});
