<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;

// class Blog
// {

//     use Controller;

//     public function index(Request $request, Response $response)
//     {
//         $category = $request->get('category');
//         $page = $request->get('page', 1);
        
//         $posts = $this->getPosts($category, $page);
//         $categories = $this->getCategories();
//         // $popularPosts = $this->getPopularPosts();
        
//         $data = [
//             'page_title' => 'Fashion Blog - STYLEHAUS',
//             'posts' => $posts,
//             'categories' => $categories,
//             // 'popular_posts' => $popularPosts,
//             'current_category' => $category
//         ];
        
//         return $this->view('pages/blog/index', $data);
//     }
    
//     public function post(Request $request, Response $response, $slug)
//     {
//         // $post = $this->getPostBySlug($slug);
//         // $relatedPosts = $this->getRelatedPosts($post['id']);
        
//         $data = [
//             // 'page_title' => $post['title'] . ' - STYLEHAUS Blog',
//             // 'post' => $post,
//             // 'related_posts' => $relatedPosts,
//             // 'meta_description' => $post['excerpt']
//         ];
        
//         return $this->view('pages/blog/post', $data);
//     }
    
//     private function getPosts($category = null, $page = 1)
//     {
//         return [
//             [
//                 'id' => 1,
//                 'title' => 'Spring Fashion Trends 2024',
//                 'slug' => 'spring-fashion-trends-2024',
//                 'excerpt' => 'Discover the hottest fashion trends for Spring 2024',
//                 'image' => ASSETS_PATH . 'images/blog/spring-trends.jpg',
//                 'category' => 'trends',
//                 'author' => 'Sarah Johnson',
//                 'date' => '2024-03-15',
//                 'read_time' => '5 min'
//             ],
//             // Add more posts...
//         ];
//     }
    
//     private function getCategories()
//     {
//         return [
//             ['name' => 'Fashion Tips', 'slug' => 'fashion-tips', 'count' => 12],
//             ['name' => 'Style Guides', 'slug' => 'style-guides', 'count' => 8],
//             ['name' => 'Trend Reports', 'slug' => 'trend-reports', 'count' => 15],
//             ['name' => 'Sustainability', 'slug' => 'sustainability', 'count' => 7]
//         ];
//     }
// }






class Blog
{
    use Controller;

    public function index(Request $request = null, Response $response = null)
    {
        if (!$request) $request = new Request();
        if (!$response) $response = new Response();

        $data = [
            'page_title' => 'Blog - STYLEHAUS'
        ];

        return $this->view('pages/blog/index', $data);
    }
}