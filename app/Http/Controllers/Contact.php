<?php

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;

class Contact
{

    use Controller;
    
    public function index(Request $request, Response $response)
    {
        $data = [
            'page_title' => 'Contact Us - STYLEHAUS',
            'contact_info' => [
                ['icon' => 'fas fa-phone', 'title' => 'Phone', 'value' => '+1 (555) 123-4567'],
                ['icon' => 'fas fa-envelope', 'title' => 'Email', 'value' => 'hello@stylehaus.com'],
                ['icon' => 'fas fa-map-marker-alt', 'title' => 'Address', 'value' => '123 Fashion Ave, New York, NY 10001'],
                ['icon' => 'fas fa-clock', 'title' => 'Hours', 'value' => 'Mon-Fri: 9AM-6PM EST']
            ],
            'departments' => [
                ['name' => 'Customer Support', 'email' => 'support@stylehaus.com'],
                ['name' => 'Press Inquiries', 'email' => 'press@stylehaus.com'],
                ['name' => 'Wholesale', 'email' => 'wholesale@stylehaus.com'],
                ['name' => 'Careers', 'email' => 'careers@stylehaus.com']
            ]
        ];
        
        return $this->view('pages/contact/index', $data);
    }
    
    public function submit(Request $request, Response $response)
    {
        // Validate form data
        $name = $request->post('name');
        $email = $request->post('email');
        $subject = $request->post('subject');
        $message = $request->post('message');
        
        // Validate required fields
        $errors = [];
        if (empty($name)) $errors[] = 'Name is required';
        if (empty($email)) $errors[] = 'Email is required';
        if (empty($message)) $errors[] = 'Message is required';
        
        if (!empty($errors)) {
            $_SESSION['contact_errors'] = $errors;
            $_SESSION['contact_data'] = compact('name', 'email', 'subject', 'message');
            return $response->redirect('/contact');
        }
        
        // Here you would typically send an email
        // For now, just show success message
        
        $_SESSION['success'] = 'Thank you for your message! We\'ll get back to you soon.';
        return $response->redirect('/contact');
    }
}