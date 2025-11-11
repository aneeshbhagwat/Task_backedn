<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Task;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * Get all users (admin only)
     */
    public function getAllUsers(Request $request)
    {
        $perPage = (int)$request->input('perPage', 15);
        $search = $request->input('search');
        
        $query = User::query();
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        
        $users = $query->orderBy('created_at', 'desc')
                       ->paginate($perPage);
        
        return response()->json($users);
    }
    
    /**
     * Get all tasks across all users (admin only)
     */
    public function getAllTasks(Request $request)
    {
        $perPage = (int)$request->input('perPage', 15);
        $status = $request->input('status');
        $search = $request->input('search');
        
        $query = Task::with(['user', 'tags']);
        
        if ($status) {
            $query->where('status', $status);
        }
        
        if ($search) {
            $query->where('title', 'like', "%{$search}%");
        }
        
        $tasks = $query->orderBy('created_at', 'desc')
                       ->paginate($perPage);
        
        return response()->json($tasks);
    }
    
    /**
     * Delete any user (admin only)
     */
    public function deleteUser(Request $request, $id)
    {
        $user = User::findOrFail($id);
        
        // Prevent deleting yourself
        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Cannot delete your own account'
            ], 403);
        }
        
        $user->delete();
        
        return response()->json([
            'message' => 'User deleted successfully'
        ]);
    }
    
    /**
     * Get statistics (admin dashboard)
     */
    public function getStatistics()
    {
        $stats = [
            'total_users' => User::count(),
            'total_tasks' => Task::count(),
            'tasks_by_status' => [
                'todo' => Task::where('status', 'todo')->count(),
                'in_progress' => Task::where('status', 'in_progress')->count(),
                'done' => Task::where('status', 'done')->count(),
            ],
            'overdue_tasks' => Task::whereDate('due_date', '<', now())->count(),
            'recent_users' => User::orderBy('created_at', 'desc')->take(5)->get(['id', 'name', 'email', 'created_at']),
        ];
        
        return response()->json($stats);
    }
}
