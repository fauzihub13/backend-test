<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;

Route::group(['prefix' => 'tasks'], function () {
    // API routes for task management
    Route::post('/', [TaskController::class, 'createTask'])->middleware('auth:sanctum');
    Route::get('/', [TaskController::class, 'getTasks'])->middleware('auth:sanctum');
    Route::put('/{id}', [TaskController::class, 'updateTask'])->middleware('auth:sanctum');
    Route::delete('/{id}', [TaskController::class, 'deleteTask'])->middleware('auth:sanctum', 'role:admin');
});


Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
