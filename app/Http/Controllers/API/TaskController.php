<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use Illuminate\Http\Request;
use App\Models\Task;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller {
    public function index(Request $request) {
        $user = $request->user();
        $query = Task::query();

        if (!$user->is_admin) {
            $query->where('user_id', $user->id);
        }

        // search by title/status/tags
        if ($q = $request->input('q')) {
            $query->where('title', 'like', "%{$q}%");
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($tags = $request->input('tags')) {
            $tagsArray = is_array($tags) ? $tags : explode(',', $tags);
            $query->whereHas('tags', function($q) use ($tagsArray) {
                $q->whereIn('name', $tagsArray);
            });
        }

        // filter by due date range
        if ($from = $request->input('due_from')) {
            $query->whereDate('due_date', '>=', $from);
        }
        if ($to = $request->input('due_to')) {
            $query->whereDate('due_date', '<=', $to);
        }

        // sorting
        $sortBy = $request->input('sortBy', 'created_at');
        $sortDir = $request->input('sortDir', 'desc');

        $perPage = (int)$request->input('perPage', 10);

        $tasks = $query->with('tags')->orderBy($sortBy, $sortDir)->paginate($perPage);

        return response()->json($tasks);
    }

    public function store(StoreTaskRequest $request) {
        $data = $request->validated();

        $task = Task::create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'todo',
            'due_date' => $data['due_date'] ?? null
        ]);

        if (!empty($data['tags'])) {
            foreach ($data['tags'] as $t) {
                $task->tags()->create(['name' => $t]);
            }
        }

        return response()->json($task->load('tags'), 201);
    }

    public function show(Request $request, $id) {
        $task = Task::with('tags')->findOrFail($id);
        if (!$request->user()->is_admin && $task->user_id !== $request->user()->id) {
            return response()->json(['message'=>'Forbidden'], 403);
        }
        return response()->json($task);
    }

    public function update(UpdateTaskRequest $request, $id) {
        $task = Task::findOrFail($id);
        if (!$request->user()->is_admin && $task->user_id !== $request->user()->id) {
            return response()->json(['message'=>'Forbidden'], 403);
        }

        $data = $request->validated();

        $task->fill($data);
        $task->save();

        if (array_key_exists('tags', $data)) {
            // replace tags
            $task->tags()->delete();
            if (!empty($data['tags'])) {
                foreach ($data['tags'] as $t) {
                    $task->tags()->create(['name' => $t]);
                }
            }
        }

        return response()->json($task->load('tags'));
    }

    public function destroy(Request $request, $id) {
        $task = Task::findOrFail($id);
        if (!$request->user()->is_admin && $task->user_id !== $request->user()->id) {
            return response()->json(['message'=>'Forbidden'], 403);
        }
        $task->delete();
        return response()->json(['message'=>'Deleted']);
    }
}
