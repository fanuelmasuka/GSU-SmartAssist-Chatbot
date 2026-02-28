<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FAQController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->query('category');
        
        $query = KnowledgeBase::where('is_active', true);
        
        if ($category) {
            $query->where('category', $category);
        }
        
        $faqs = $query->orderBy('priority', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $faqs
        ]);
    }

    public function categories()
    {
        $categories = KnowledgeBase::where('is_active', true)
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }
}
