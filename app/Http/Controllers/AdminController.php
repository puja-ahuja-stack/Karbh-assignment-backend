<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Task;


class AdminController extends Controller
{


 
public function allUsers()
{
    return response()->json([
        'status' => 'success',
        'data'   => User::all()
    ]);
}

public function allTasks()
{
    return response()->json([
        'status' => 'success',
        'data'   => Task::with('user', 'tags')->get()
    ]);
}

}
