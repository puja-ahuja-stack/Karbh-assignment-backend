<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TaskController extends Controller
{
    // POST /tasks
    public function store(Request $request)
    {
        // 1. Validate
        $validator = Validator::make($request->all(), [
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'in:pending,in_progress,completed',
            'due_date'    => 'nullable|date',
            'tags'        => 'nullable|array',
            'tags.*'      => 'string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors(),
            ], 422);
        }

        // 2. Create Task for logged-in user
        $task = Task::create([
            'user_id'     => $request->user()->id,
            'title'       => $request->title,
            'description' => $request->description,
            'status'      => $request->status ?? 'pending',
            'due_date'    => $request->due_date,
        ]);

        // 3. Add tags if provided
        if ($request->has('tags')) {
            foreach ($request->tags as $tagName) {
                Tag::create([
                    'task_id' => $task->id,
                    'name'    => $tagName,
                ]);
            }
        }

        // 4. Load tags with task
        $task->load('tags');

        return response()->json([
            'status'  => 'success',
            'message' => 'Task created successfully',
            'data'    => $task,
        ], 201);
    }

    // GET tasks
    public function index(Request $request)
{
    $query = Task::with('tags')
        ->where('user_id', $request->user()->id);

    // 🔎 Search by title
    if ($request->has('title')) {
        $query->where('title', 'like', '%' . $request->title . '%');
    }

    // 🔎 Filter by status
    if ($request->has('status')) {
        $query->where('status', $request->status);
    }

    // 🔎 Filter by tags (tasks having at least one of the given tags)
    if ($request->has('tags') && is_array($request->tags)) {
        $query->whereHas('tags', function ($q) use ($request) {
            $q->whereIn('name', $request->tags);
        });
    }

    // 📅 Filter by due_date range
    if ($request->has('due_date_from') && $request->has('due_date_to')) {
        $query->whereBetween('due_date', [$request->due_date_from, $request->due_date_to]);
    }

    // ↕️ Sorting (default = created_at desc)
    $sortBy = $request->get('sort_by', 'created_at');
    $sortOrder = $request->get('sort_order', 'desc'); // asc or desc

    if (in_array($sortBy, ['created_at', 'due_date'])) {
        $query->orderBy($sortBy, $sortOrder);
    }

    // 📄 Pagination (default 10 per page)
    $tasks = $query->paginate($request->get('per_page', 10));

    return response()->json([
        'status' => 'success',
        'data'   => $tasks
    ]);
}


public function show(Request $request, $id)
{
    // 1. Find task with tags
    $task = Task::with('tags')->find($id);

    // 2. Check if task exists
    if (!$task) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Task not found'
        ], 404);
    }

    // 3. Check if logged-in user is the owner
    if ($task->user_id !== $request->user()->id) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Unauthorized access'
        ], 403);
    }

    // 4. Return task details
    return response()->json([
        'status' => 'success',
        'data'   => $task
    ]);
}


public function update(Request $request, $id)
{
    // 1. Find task
    $task = Task::with('tags')->find($id);

    if (!$task) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Task not found'
        ], 404);
    }

    // 2. Check ownership
    if ($task->user_id !== $request->user()->id) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Unauthorized access'
        ], 403);
    }

    // 3. Validate input (partial updates allowed)
    $validator = Validator::make($request->all(), [
        'title'       => 'sometimes|string|max:255',
        'description' => 'sometimes|string',
        'status'      => 'sometimes|in:pending,in_progress,completed',
        'due_date'    => 'sometimes|date',
        'tags'        => 'sometimes|array',
        'tags.*'      => 'string',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status'  => 'error',
            'message' => $validator->errors()
        ], 422);
    }

    // 4. Update task fields
    $task->update($request->only(['title', 'description', 'status', 'due_date']));

    // 5. Update tags if provided
    if ($request->has('tags')) {
        // Delete old tags
        $task->tags()->delete();

        // Create new tags
        foreach ($request->tags as $tagName) {
            $task->tags()->create(['name' => $tagName]);
        }
    }

    // 6. Load updated tags
    $task->load('tags');

    return response()->json([
        'status'  => 'success',
        'message' => 'Task updated successfully',
        'data'    => $task
    ]);
}


public function destroy(Request $request, $id)
{
    // 1. Find task
    $task = Task::find($id);

    if (!$task) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Task not found'
        ], 404);
    }

    // 2. Check ownership
    if ($task->user_id !== $request->user()->id) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Unauthorized access'
        ], 403);
    }

    // 3. Delete task (tags will cascade if foreign key is set)
    $task->delete();

    return response()->json([
        'status'  => 'success',
        'message' => 'Task deleted successfully'
    ]);
}

}
