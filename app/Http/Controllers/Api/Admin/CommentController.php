<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    // List all comments
    public function index()
    {
        $comments = Comment::with(['user'])->get();

        return response()->json([
            'success' => true,
            'message' => 'Comments retrieved successfully',
            'data' => $comments
        ]);
    }

    // Store a new comment
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return $this->unauthenticated();
        }

        try {
            $request->validate([
                'blog_id' => 'required|exists:blogs,id',
                'comment' => 'required|string',
                'status' => 'nullable|in:pending,approved,rejected' // optional, admin only
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $e->errors()
            ], 422);
        }

        $data = [
            'user_id' => $user->id,
            'blog_id' => $request->blog_id,
            'comment' => $request->comment,
        ];

        // Only admin can set status on creation
        if ($request->has('status') && $user->user_type === 3) {
            $data['status'] = $request->status;
        }

        $comment = Comment::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Comment created successfully',
            'data' => $comment
        ], 201);
    }

    // Show a single comment
    public function show($id)
    {
        $comment = Comment::with(['user'])->find($id);
        if (!$comment) {
            return $this->notFound('Comment');
        }

        return response()->json([
            'success' => true,
            'message' => 'Comment retrieved successfully',
            'data' => $comment
        ]);
    }

    // Update a comment
    public function update(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) return $this->unauthenticated();

        $comment = Comment::find($id);
        if (!$comment) return $this->notFound('Comment');

        // Only admin or owner can edit
        if ($user->user_type !== 3 && $comment->user_id !== $user->id) {
            return $this->unauthorized();
        }

        try {
            $request->validate([
                'comment' => 'required|string',
                'status' => 'nullable|in:pending,approved,rejected'
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $e->errors()
            ], 422);
        }

        $comment->comment = $request->comment;

        // Only admin can change status
        if ($request->has('status') && $user->user_type === 3) {
            $comment->status = $request->status;
        }

        $comment->save();

        return response()->json([
            'success' => true,
            'message' => 'Comment updated successfully',
            'data' => $comment
        ]);
    }

    // Delete a comment
    public function destroy($id)
    {
        $user = Auth::user();
        if (!$user) return $this->unauthenticated();

        $comment = Comment::find($id);
        if (!$comment) return $this->notFound('Comment');

        // Only admin or owner can delete
        if ($user->user_type !== 3 && $comment->user_id !== $user->id) {
            return $this->unauthorized();
        }

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully'
        ]);
    }

    // Helper methods
    private function unauthenticated()
    {
        return response()->json(['success' => false, 'message' => 'You are not authenticated'], 403);
    }

    private function unauthorized()
    {
        return response()->json(['success' => false, 'message' => 'You are not authorized'], 403);
    }

    private function notFound($entity = 'Resource')
    {
        return response()->json(['success' => false, 'message' => "$entity not found"], 404);
    }
}
