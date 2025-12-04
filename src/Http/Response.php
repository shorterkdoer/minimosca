<?php
namespace Http;

class Response {
    private $statusCode = 200;
    private $headers = [];
    private $content = '';

    public function setStatusCode($code) {
        $this->statusCode = $code;
        return $this;
    }

    public function setHeader($name, $value) {
        $this->headers[$name] = $value;
        return $this;
    }

    public function setContent($content) {
        $this->content = $content;
        return $this;
    }

    public function json($data) {
        $this->setHeader('Content-Type', 'application/json');
        $this->content = json_encode($data);
        return $this;
    }

    public function redirect($url, $statusCode = 302) {
        $this->setStatusCode($statusCode);
        $this->setHeader('Location', $url);
        
        // Asegurar que la sesión se guarde antes del redirect
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        
        return $this;
    }

    public function send() {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
        echo $this->content;
        
        // Si es un redirect, terminar la ejecución inmediatamente
        if (isset($this->headers['Location'])) {
            exit;
        }
    }
}