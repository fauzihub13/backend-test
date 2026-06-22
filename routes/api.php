<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;

// API routes for task management
Route::post('/tasks', [TaskController::class, 'createTask']);
Route::get('/tasks', [TaskController::class, 'getTasks']);
Route::put('/tasks/{id}', [TaskController::class, 'updateTask']);
Route::delete('/tasks/{id}', [TaskController::class, 'deleteTask']);
