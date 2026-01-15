<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;

class More
{
    use Controller;
    
    public function lookbook(Request $request, Response $response)
    {
        $collections = [
            [
                'title' => 'Urban Elegance',
                'season' => 'Fall 2024',
                'description' => 'Modern city styles for the contemporary woman',
                'images' => [
                    ASSETS_PATH . 'images/lookbook/urban-1.jpg',
                    ASSETS_PATH . 'images/lookbook/urban-2.jpg'
                ]
            ],
            // Add more collections...
        ];
        
        $data = [
            'page_title' => 'Lookbook - STYLEHAUS',
            'collections' => $collections
        ];
        
        return $this->view('pages/more/lookbook', $data);
    }
    
    public function events(Request $request, Response $response)
    {
        $upcomingEvents = [
            [
                'title' => 'Spring Collection Launch',
                'date' => '2024-03-20',
                'location' => 'New York Fashion Week',
                'description' => 'Join us for the unveiling of our new collection'
            ],
            // Add more events...
        ];
        
        $data = [
            'page_title' => 'Events - STYLEHAUS',
            'events' => $upcomingEvents
        ];
        
        return $this->view('pages/more/events', $data);
    }
    
    public function careers(Request $request, Response $response)
    {
        $openings = [
            [
                'title' => 'Fashion Designer',
                'department' => 'Design',
                'location' => 'New York, NY',
                'type' => 'Full-time'
            ],
            // Add more openings...
        ];
        
        $data = [
            'page_title' => 'Careers - STYLEHAUS',
            'openings' => $openings
        ];
        
        return $this->view('pages/more/careers', $data);
    }
}