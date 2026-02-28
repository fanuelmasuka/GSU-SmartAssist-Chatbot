<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class KnowledgeBaseController extends Controller
{
    public function index(Request $request)
    {
        $query = KnowledgeBase::query();
        
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }
        
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                  ->orWhere('answer', 'like', "%{$search}%")
                  ->orWhere('keywords', 'like', "%{$search}%");
            });
        }
        
        $items = $query->orderBy('priority', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $items
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category' => 'required|string|max:255',
            'question' => 'required|string|max:1000',
            'answer' => 'required|string',
            'keywords' => 'nullable|string',
            'priority' => 'nullable|integer|min:0|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $knowledgeBase = KnowledgeBase::create([
            'category' => $request->category,
            'question' => $request->question,
            'answer' => $request->answer,
            'keywords' => $request->keywords,
            'priority' => $request->priority ?? 0,
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'FAQ created successfully',
            'data' => $knowledgeBase
        ], 201);
    }

    public function show($id)
    {
        $knowledgeBase = KnowledgeBase::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $knowledgeBase
        ]);
    }

    public function update(Request $request, $id)
    {
        $knowledgeBase = KnowledgeBase::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'category' => 'sometimes|required|string|max:255',
            'question' => 'sometimes|required|string|max:1000',
            'answer' => 'sometimes|required|string',
            'keywords' => 'nullable|string',
            'priority' => 'nullable|integer|min:0|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $knowledgeBase->update($request->only([
            'category', 'question', 'answer', 'keywords', 'priority', 'is_active'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'FAQ updated successfully',
            'data' => $knowledgeBase->fresh()
        ]);
    }

    public function destroy($id)
    {
        $knowledgeBase = KnowledgeBase::findOrFail($id);
        $knowledgeBase->delete();

        return response()->json([
            'success' => true,
            'message' => 'FAQ deleted successfully'
        ]);
    }
}
