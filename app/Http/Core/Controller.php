<?php

namespace App\Http\Controllers;

trait Controller
{
    protected $viewPath = '../resources/views/';
    protected $layout = 'layouts/app';
    protected $middleware = [];
    
    protected function json($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function view($view, $data = [], $layout = null)
    {
        $viewFile = $this->viewPath . $view . '.php';
        $layoutFile = $layout ? $this->viewPath . $layout . '.php' : $this->viewPath . $this->layout . '.php';

        if (!file_exists($viewFile)) {
            throw new \Exception("View file not found: {$viewFile}");
        }

        extract($data);

        if ($layout && file_exists($layoutFile)) {
            ob_start();
            require $viewFile;
            $content = ob_get_clean();
            require $layoutFile;
        } else {
            require $viewFile;
        }
        exit;
    }

    protected function redirect($url, $statusCode = 302)
    {
        header("Location: {$url}", true, $statusCode);
        exit;
    }

    protected function back()
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($referer);
    }

    protected function withMiddleware($middleware)
    {
        $this->middleware[] = $middleware;
        return $this;
    }

    protected function getMiddleware()
    {
        return $this->middleware;
    }

    protected function input($key = null, $default = null)
    {
        $input = array_merge($_GET, $_POST);
        return $key ? ($input[$key] ?? $default) : $input;
    }

    protected function validate($rules)
    {
        $errors = [];
        foreach ($rules as $field => $rule) {
            $value = $this->input($field);
            if ($rule === 'required' && empty($value)) {
                $errors[$field] = "The {$field} field is required";
            }
            // Add more validation rules as needed
        }

        if (!empty($errors)) {
            if ($this->isApiRequest()) {
                $this->json(['errors' => $errors], 422);
            } else {
                // Store errors in session and redirect back
                $_SESSION['errors'] = $errors;
                $_SESSION['old_input'] = $this->input();
                $this->back();
            }
        }
    }

    protected function isApiRequest(): bool
    {
        return strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') === 0;
    }

    protected function success($message, $data = [])
    {
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
    }

    protected function error($message, $data = [], $statusCode = 400)
    {
        return $this->json([
            'success' => false,
            'message' => $message,
            'data' => $data
        ], $statusCode);
    }
}