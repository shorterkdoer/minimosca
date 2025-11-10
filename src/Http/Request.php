<?php
namespace Http;

class Request {
    private $method;
    private $uri;
    private $query;
    private $post;
    private $headers;
    private $routeParams = [];

    public function __construct($method = null, $uri = null) {
        $this->method = $method ?: $_SERVER['REQUEST_METHOD'];
        $this->uri = $uri ?: parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $this->query = $_GET;
        $this->post = $_POST;
        $this->headers = getallheaders();
    }

    public function getMethod() { return $this->method; }
    public function getUri() { return $this->uri; }
    
    public function get($key = null, $default = null) {
        if ($key === null) return $this->query;
        return $this->query[$key] ?? $default;
    }
    
    public function post($key = null, $default = null) {
        if ($key === null) return $this->post;
        return $this->post[$key] ?? $default;
    }
    
    public function input($key = null, $default = null) {
        $input = array_merge($this->query, $this->post);
        if ($key === null) return $input;
        return $input[$key] ?? $default;
    }

    public function setRouteParams($params) { $this->routeParams = $params; }
    
    public function route($key = null, $default = null) {
        if ($key === null) return $this->routeParams;
        return $this->routeParams[$key] ?? $default;
    }

    public function isJson() {
        return strpos($this->header('Content-Type', ''), 'application/json') !== false;
    }

    public function json() {
        if ($this->isJson()) {
            return json_decode(file_get_contents('php://input'), true);
        }
        return [];
    }
}