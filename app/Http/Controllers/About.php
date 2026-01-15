<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;

class About 
{

    use Controller;
    
    public function index(Request $request, Response $response)
    {
        $data = [
            'page_title' => 'About Us - STYLEHAUS',
            'mission' => 'To redefine fashion through sustainable practices and exceptional design.',
            'story' => 'Founded in 2015, STYLEHAUS began as a small boutique and has grown into a global fashion destination.',
            'values' => [
                ['icon' => 'fas fa-leaf', 'title' => 'Sustainability', 'description' => 'Eco-friendly materials and ethical production'],
                ['icon' => 'fas fa-heart', 'title' => 'Quality', 'description' => 'Premium craftsmanship and attention to detail'],
                ['icon' => 'fas fa-users', 'title' => 'Community', 'description' => 'Supporting local artisans and global communities'],
                ['icon' => 'fas fa-lightbulb', 'title' => 'Innovation', 'description' => 'Pushing fashion boundaries with new designs']
            ],
            'team' => [
                [
                    'name' => 'Sarah Chen',
                    'role' => 'Founder & CEO',
                    'image' => ASSETS_PATH . 'images/team/sarah.jpg',
                    'bio' => 'With 15+ years in fashion industry'
                ],
                // Add more team members...
            ],
            'stats' => [
                ['number' => '50K+', 'label' => 'Happy Customers'],
                ['number' => '100+', 'label' => 'Designers'],
                ['number' => '5', 'label' => 'Countries'],
                ['number' => '10K+', 'label' => 'Products']
            ]
        ];
        
        return $this->view('pages/about/index', $data);
    }
}