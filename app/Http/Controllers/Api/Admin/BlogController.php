<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\BlogPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BlogController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (!$user) return $this->unauthenticated();
        if ($user->user_type !== 3) return $this->unauthorized();
        $blogs = Blog::with('category','seo','comments')->get();

        return response()->json([
            'success' => true,
            'message' => 'Blogs retrieved successfully',
            'data' => $blogs
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) return $this->unauthenticated();
        if ($user->user_type !== 3) return $this->unauthorized();

        try {
            $request->validate([
                'title' => 'required|string|unique:blogs,title',
                'slug' => 'nullable|string|max:255|alpha_dash|unique:blogs,slug',
                'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
                'bio' => 'nullable|json',
                'content' => 'required|string',
                'status' => 'required|in:published,draft',
                'category_id' => 'required|exists:blog_categories,id',
                'tags' => 'nullable|array',
                'tags.*' => 'string',
                // SEO
                'seo' => 'nullable|array',
                'seo.seo_title' => 'nullable|string|max:255',
                'seo.seo_index' => 'nullable|boolean',
                'seo.seo_keyword' => 'nullable|string',
                'seo.seo_description' => 'nullable|string',
                'seo.seo_image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
                'seo.canonical_url' => 'nullable|string|max:500',
                'seo.meta_json' => 'nullable|array',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $e->errors()
            ], 422);
        }

        $data = $request->only(['title', 'slug', 'bio', 'content', 'status', 'category_id', 'tags', 'seo']);

        // Generate slug if not provided
        if (empty($data['slug'])) {
            $slugBase = Str::slug($data['title']);
            $slug = $slugBase;
            $counter = 1;

            while (Blog::where('slug', $slug)->exists()) {
                $slug = $slugBase . '-' . $counter;
                $counter++;
            }

            $data['slug'] = $slug;
        }

        // Blog image
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('blogs', $filename, 'public');
            $data['image'] = $path;
        }

        // SEO image
        if (!empty($data['seo']) && $request->hasFile('seo.seo_image')) {
            $file = $request->file('seo.seo_image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('seo', $filename, 'public');
            $data['seo']['seo_image'] = $path;
        }

        // Create blog
        $blog = Blog::create(collect($data)->except('seo')->all());

        // Create SEO
        if (!empty($data['seo'])) {
            $blog->seo()->create($data['seo']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Blog created successfully',
            'data' => $blog->load('seo')
        ], 201);
    }


    public function show($id)
    {
        $user = Auth::user();
        if (!$user) return $this->unauthenticated();
        if ($user->user_type !== 3) return $this->unauthorized();
        $blog = Blog::with([
            'category','seo',
            'comments',
            'comments.user'
        ])->find($id);

        if (!$blog) return $this->notFound('Blog');

        return response()->json([
            'success' => true,
            'message' => 'Blog retrieved successfully',
            'data' => $blog
        ]);
    }

    public function update(Request $request, Blog $blog)
    {
        $user = Auth::user();
        if (!$user) return $this->unauthenticated();
        if ($user->user_type !== 3) return $this->unauthorized();

        try {
            $request->validate([
                'title' => 'required|string|unique:blogs,title,' . $blog->id,
                'slug' => 'nullable|string|max:255|alpha_dash|unique:blogs,slug,' . $blog->id,
                'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
                'bio' => 'nullable|json',
                'content' => 'required|string',
                'status' => 'required|in:published,draft',
                'category_id' => 'required|exists:blog_categories,id',
                'tags' => 'nullable|array',
                'tags.*' => 'string',
                // SEO
                'seo' => 'nullable|array',
                'seo.seo_title' => 'nullable|string|max:255',
                'seo.seo_index' => 'nullable|boolean',
                'seo.seo_keyword' => 'nullable|string',
                'seo.seo_description' => 'nullable|string',
                'seo.seo_image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
                'seo.canonical_url' => 'nullable|string|max:500',
                'seo.meta_json' => 'nullable|array',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $e->errors()
            ], 422);
        }

        $data = $request->only(['title', 'slug', 'bio', 'content', 'status', 'category_id', 'tags', 'seo']);

        // Handle slug
        if (empty($data['slug'])) {
            $slugBase = Str::slug($data['title']);
            $slug = $slugBase;
            $counter = 1;

            while (Blog::where('slug', $slug)->where('id', '!=', $blog->id)->exists()) {
                $slug = $slugBase . '-' . $counter;
                $counter++;
            }

            $data['slug'] = $slug;
        }

        // Blog image upload
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($blog->image && Storage::disk('public')->exists($blog->image)) {
                Storage::disk('public')->delete($blog->image);
            }
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('blogs', $filename, 'public');
            $data['image'] = $path;
        }

        // SEO image upload
        if (!empty($data['seo']) && $request->hasFile('seo.seo_image')) {
            if ($blog->seo && $blog->seo->seo_image && Storage::disk('public')->exists($blog->seo->seo_image)) {
                Storage::disk('public')->delete($blog->seo->seo_image);
            }
            $file = $request->file('seo.seo_image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('seo', $filename, 'public');
            $data['seo']['seo_image'] = $path;
        }

        // Update blog
        $blog->update(collect($data)->except('seo')->all());

        // Update or create SEO
        if (!empty($data['seo'])) {
            if ($blog->seo) {
                $blog->seo()->update($data['seo']);
            } else {
                $blog->seo()->create($data['seo']);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Blog updated successfully',
            'data' => $blog->load('seo')
        ], 200);
    }




public function destroy(Blog $blog)
{
    $user = Auth::user();
    if (!$user) return $this->unauthenticated();
    if ($user->user_type !== 3) return $this->unauthorized();

    // Delete blog image from storage if exists
    if ($blog->image && Storage::disk('public')->exists($blog->image)) {
        Storage::disk('public')->delete($blog->image);
    }

    // Delete SEO image from storage if exists
    if ($blog->seo && $blog->seo->seo_image && Storage::disk('public')->exists($blog->seo->seo_image)) {
        Storage::disk('public')->delete($blog->seo->seo_image);
    }

    // Delete SEO entry
    if ($blog->seo) {
        $blog->seo()->delete();
    }

    // Delete blog
    $blog->delete();

    return response()->json([
        'success' => true,
        'message' => 'Blog deleted successfully'
    ], 200);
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
    public function showPublic($id)
    {
        $blog = Blog::with([
            'category:id,name,slug',
            'seo',
            'comments' => function ($query) {
                $query->where('status', 'approved');
            },
            'comments.user:id,full_name'
        ])
        ->where('status', 'published')
        ->find($id);
    
        if (!$blog) {
            return $this->notFound('Blog');
        }
    
        /* -------------------------
           Attach Tag Objects
        --------------------------*/
        $blog->tags = $blog->tag_list; // accessor or manual resolver
    
        return response()->json([
            'success' => true,
            'message' => 'Blog retrieved successfully',
            'data' => $blog
        ]);
    }

public function indexPublic(Request $request)
{
    $perPage  = $request->get('per_page', 5);
    $search   = $request->get('search');
    $category = $request->get('category'); // slug
    $tagId    = $request->get('tag');      // tag ID

    /* -------------------------
       Blogs Query
    --------------------------*/
    $blogs = Blog::with(['category:id,name,slug', 'seo'])
        ->withCount('comments')
        ->where('status', 'published')
        ->when($search, fn ($q) =>
            $q->where('title', 'LIKE', "%{$search}%")
        )
        ->when($category, fn ($q) =>
            $q->whereHas('category', fn ($c) =>
                $c->where('slug', $category)
            )
        )
        ->when($tagId, fn ($q) =>
            $q->whereJsonContains('tags', (string) $tagId)
        )
        ->latest()
        ->paginate($perPage);

    /* Attach real tag objects */
    $blogs->getCollection()->transform(function ($blog) {
        $blog->tags = $blog->tag_list;
        return $blog;
    });

    /* -------------------------
       Explore Categories
    --------------------------*/
    $categories = BlogCategory::where('status', 1)
        ->withCount([
            'blogs' => fn ($q) =>
                $q->where('status', 'published')
        ])
        ->orderByDesc('blogs_count')
        ->get(['id', 'name', 'slug']);

    /* -------------------------
       Popular Tags (JSON Count)
    --------------------------*/
    $popularTags = BlogTag::where('status', 1)
        ->get(['id', 'name', 'slug'])
        ->map(function ($tag) {
            $tag->blogs_count = Blog::where('status', 'published')
                ->whereJsonContains('tags', (string) $tag->id)
                ->count();
            return $tag;
        })
        ->sortByDesc('blogs_count')
        ->values()
        ->take(15);
        
    $blogPage = BlogPage::with('seo')->find(1);

    return response()->json([
        'success' => true,
        'message' => 'Blogs retrieved successfully',
        'data' => [
            'blogs' => $blogs,
            'explore_categories' => $categories,
            'popular_tags' => $popularTags
        ],
        'blogPageSEO' => $blogPage
    ]);
}

public function blogsByCategorySlug(Request $request, $slug)
{
    $perPage = $request->get('per_page', 2);
    $search  = $request->get('search');

    /* -------------------------
       Category
    --------------------------*/
    $category = BlogCategory::where('slug', $slug)
        ->where('status', 1)
        ->firstOrFail();

    /* -------------------------
       Blogs Query
    --------------------------*/
    $blogs = Blog::with(['category:id,name,slug', 'seo'])
        ->withCount('comments')
        ->where('status', 'published')
        ->where('category_id', $category->id)
        ->when($search, fn ($q) =>
            $q->where('title', 'LIKE', "%{$search}%")
        )
        ->latest()
        ->paginate($perPage);

    /* Attach real tag objects */
    $blogs->getCollection()->transform(function ($blog) {
        $blog->tags = $blog->tag_list;
        return $blog;
    });

    /* -------------------------
       Category blogs count
    --------------------------*/
    $blogsCount = Blog::where('status', 'published')
        ->where('category_id', $category->id)
        ->count();

    /* -------------------------
       Explore Categories
    --------------------------*/
    $categories = BlogCategory::where('status', 1)
        ->withCount([
            'blogs' => fn ($q) =>
                $q->where('status', 'published')
        ])
        ->orderByDesc('blogs_count')
        ->get(['id', 'name', 'slug']);

    /* -------------------------
       Popular Tags
    --------------------------*/
    $popularTags = BlogTag::where('status', 1)
        ->get(['id', 'name', 'slug'])
        ->map(function ($tag) {
            $tag->blogs_count = Blog::where('status', 'published')
                ->whereJsonContains('tags', (string) $tag->id)
                ->count();
            return $tag;
        })
        ->sortByDesc('blogs_count')
        ->values()
        ->take(15);
        
    $blogPage = BlogPage::with('seo')->find(1);

    return response()->json([
        'success' => true,
        'message' => 'Category wise blogs retrieved successfully',
        'data' => [
            'category'      => $category,
            'blogs_count'   => $blogsCount,
            'blogs'         => $blogs,
            'explore_categories' => $categories,
            'popular_tags'  => $popularTags
        ],
        'blogPageSEO' => $blogPage
    ]);
}

public function blogsByTagSlug(Request $request, $slug)
{
    $perPage = $request->get('per_page', 2);
    $search  = $request->get('search');

    /* -------------------------
       Tag
    --------------------------*/
    $tag = BlogTag::where('slug', $slug)
        ->where('status', 1)
        ->firstOrFail();

    /* -------------------------
       Blogs Query
    --------------------------*/
    $blogs = Blog::with(['category:id,name,slug', 'seo'])
        ->withCount('comments')
        ->where('status', 'published')
        ->whereJsonContains('tags', (string) $tag->id)
        ->when($search, fn ($q) =>
            $q->where('title', 'LIKE', "%{$search}%")
        )
        ->latest()
        ->paginate($perPage);

    /* Attach real tag objects */
    $blogs->getCollection()->transform(function ($blog) {
        $blog->tags = $blog->tag_list;
        return $blog;
    });

    /* -------------------------
       Tag blogs count
    --------------------------*/
    $blogsCount = Blog::where('status', 'published')
        ->whereJsonContains('tags', (string) $tag->id)
        ->count();

    /* -------------------------
       Explore Categories
    --------------------------*/
    $categories = BlogCategory::where('status', 1)
        ->withCount([
            'blogs' => fn ($q) =>
                $q->where('status', 'published')
        ])
        ->orderByDesc('blogs_count')
        ->get(['id', 'name', 'slug']);

    /* -------------------------
       Popular Tags
    --------------------------*/
    $popularTags = BlogTag::where('status', 1)
        ->get(['id', 'name', 'slug'])
        ->map(function ($tag) {
            $tag->blogs_count = Blog::where('status', 'published')
                ->whereJsonContains('tags', (string) $tag->id)
                ->count();
            return $tag;
        })
        ->sortByDesc('blogs_count')
        ->values()
        ->take(15);
        
    $blogPage = BlogPage::with('seo')->find(1);

    return response()->json([
        'success' => true,
        'message' => 'Tag wise blogs retrieved successfully',
        'data' => [
            'tag'           => $tag,
            'blogs_count'   => $blogsCount,
            'blogs'         => $blogs,
            'explore_categories' => $categories,
            'popular_tags'  => $popularTags
        ],
        'blogPageSEO' => $blogPage
    ]);
}

public function popularPosts()
{
    // Fetch top 5 published blogs by comments count
    $blogs = Blog::with(['category:id,name,slug', 'seo'])
        ->withCount('comments')
        ->where('status', 'published')
        ->orderByDesc('comments_count') // Popular by comments
        ->latest() // fallback recent blogs
        ->take(5)
        ->get();

    // Attach real tag objects if needed
    $blogs->transform(function ($blog) {
        $blog->tags = $blog->tag_list; 
        return $blog;
    });

    return response()->json([
        'success' => true,
        'message' => 'Popular posts retrieved successfully',
        'data' => $blogs
    ]);
}

public function relatedArticles($postId)
{
    // Fetch the blog for which we want related articles
    $blog = Blog::find($postId);

    if (!$blog) {
        return response()->json([
            'success' => false,
            'message' => 'Blog not found',
            'data' => null
        ], 404);
    }

    // Fetch other published blogs in the same category, excluding the current post
    $relatedBlogs = Blog::with(['category:id,name,slug', 'seo'])
        ->withCount('comments')
        ->where('status', 'published')
        ->where('category_id', $blog->category_id)
        ->where('id', '!=', $blog->id)
        ->orderByDesc('comments_count') // popular within category
        ->latest() // fallback to recent blogs
        ->take(5)
        ->get();

    // Attach real tag objects if needed
    $relatedBlogs->transform(function ($item) {
        $item->tags = $item->tag_list;
        return $item;
    });

    return response()->json([
        'success' => true,
        'message' => 'Related articles retrieved successfully',
        'data' => $relatedBlogs
    ]);
}





}

