<?php
namespace Http;

use Closure;

class Router {
    private $routes = [];
    private $middlewares = [];
    private $groupMiddleware = [];
    private $groupPrefix = '';
    private $namedRoutes = [];
    private $lastRoute = null;

    public function get($path, $handler) {
        return $this->addRoute('GET', $path, $handler);
    }

    public function post($path, $handler) {
        return $this->addRoute('POST', $path, $handler);
    }

    public function put($path, $handler) {
        return $this->addRoute('PUT', $path, $handler);
    }

    public function delete($path, $handler) {
        return $this->addRoute('DELETE', $path, $handler);
    }

    public function resource($path, $controller) {
        $this->get($path, $controller . '@index');
        $this->get($path . '/create', $controller . '@create');
        $this->post($path, $controller . '@store');
        $this->get($path . '/{id}', $controller . '@show');
        $this->get($path . '/{id}/edit', $controller . '@edit');
        $this->put($path . '/{id}', $controller . '@update');
        $this->delete($path . '/{id}', $controller . '@destroy');
    }

    public function group($options, Closure $callback) {
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        if (isset($options['prefix'])) {
            $this->groupPrefix = $previousPrefix . $options['prefix'];
        }
        if (isset($options['middleware'])) {
            $this->groupMiddleware = array_merge($previousMiddleware, (array)$options['middleware']);
        }

        $callback($this);

        $this->groupPrefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    private function addRoute($methods, $path, $handler) {
        $methods = (array)$methods;
        $fullPath = $this->groupPrefix . $path;

        foreach ($methods as $method) {
            $route = [
                'method' => $method,
                'path' => $fullPath,
                'handler' => $handler,
                'middleware' => $this->groupMiddleware,
                'name' => null
            ];
            $this->routes[] = $route;
            $this->lastRoute = count($this->routes) - 1;
        }
        return $this;
    }

    public function name($name) {
        if ($this->lastRoute !== null) {
            $this->routes[$this->lastRoute]['name'] = $name;
            $this->namedRoutes[$name] = $this->lastRoute;
        }
        return $this;
    }

    public function getRouteByName($name) {
        if (isset($this->namedRoutes[$name])) {
            return $this->routes[$this->namedRoutes[$name]];
        }
        return null;
    }

    public function route($name, $params = []) {
        $route = $this->getRouteByName($name);
        if (!$route) {
            return '#';
        }
        
        $path = $route['path'];
        foreach ($params as $key => $value) {
            $path = str_replace('{' . $key . '}', $value, $path);
        }
        
        return $path;
    }

    public function middleware($middleware) {
        $this->middlewares[] = $middleware;
        return $this;
    }

    public function dispatch($method, $uri) {
        $request = new Request($method, $uri);
        $response = new Response();

        try {
            $route = $this->findRoute($method, $uri);
            if (!$route) {
                return $this->notFound($response);
            }

            $request->setRouteParams($route['params']);
            $middlewareStack = array_merge($this->middlewares, $route['middleware']);
            $handler = function ($request, $response) use ($route) {
                return $this->callHandler($route['handler'], $request, $response);
            };

            $result = $this->executeMiddlewareStack($middlewareStack, $request, $response, $handler);
            
            if ($result instanceof Response) {
                $result->send();
            } else {
                $response->setContent($result)->send();
            }

        } catch (\Exception $e) {
            $this->handleException($e, $response);
        }
    }

    private function findRoute($method, $uri) {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            $pattern = $this->convertToRegex($route['path']);
            if (preg_match($pattern, $uri, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) $params[$key] = $value;
                }
                return [
                    'handler' => $route['handler'],
                    'params' => $params,
                    'middleware' => $route['middleware']
                ];
            }
        }
        return null;
    }

    private function convertToRegex($path) {
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    private function executeMiddlewareStack($middlewares, $request, $response, $finalHandler) {
        if (empty($middlewares)) return $finalHandler($request, $response);

        $middleware = array_shift($middlewares);
        $next = function ($request, $response) use ($middlewares, $finalHandler) {
            return $this->executeMiddlewareStack($middlewares, $request, $response, $finalHandler);
        };

        $middlewareInstance = $this->resolveMiddleware($middleware);
        return $middlewareInstance->handle($request, $response, $next);
    }

    private function resolveMiddleware($middleware) {
        if (is_string($middleware)) return new $middleware();
        if (is_object($middleware)) return $middleware;
        throw new \Exception("Middleware no válido");
    }

    private function callHandler($handler, $request, $response) {
        if ($handler instanceof Closure) return $handler($request, $response);

        if (is_string($handler) && strpos($handler, '@') !== false) {
            list($controller, $method) = explode('@', $handler);
            $controller = "Controllers\\" . $controller;
            
            if (class_exists($controller)) {
                $controllerInstance = $this->resolveController($controller);
                if (method_exists($controllerInstance, $method)) {
                    return $controllerInstance->$method($request, $response);
                }
            }
        }
        throw new \Exception("Handler no válido");
    }

    private function resolveController($controller) {
        // Intentar resolver dependencias del constructor
        $reflector = new \ReflectionClass($controller);
        $constructor = $reflector->getConstructor();
        
        if (!$constructor) {
            return new $controller();
        }
        
        $parameters = $constructor->getParameters();
        $dependencies = [];
        
        foreach ($parameters as $parameter) {
            $type = $parameter->getType();
            
            if (!$type || $type->isBuiltin()) {
                // Si no tiene tipo o es un tipo primitivo, usar null
                $dependencies[] = null;
                continue;
            }
            
            $className = $type->getName();
            
            // Resolver dependencias conocidas
            if ($className === 'Auth\\Auth') {
                $dependencies[] = \Core\App::getInstance()->make('auth');
            } elseif ($className === 'Database\\Connection') {
                $dependencies[] = \Core\App::getInstance()->make('db');
            } else {
                // Intentar instanciar la clase
                try {
                    $dependencies[] = new $className();
                } catch (\Exception $e) {
                    $dependencies[] = null;
                }
            }
        }
        
        return $reflector->newInstanceArgs($dependencies);
    }

    private function notFound($response) {
        $response->setStatusCode(404)
                 ->setContent('Página no encontrada')
                 ->send();
    }

    private function handleException($e, $response) {
        error_log($e->getMessage());
        $response->setStatusCode(500)
                 ->setContent('Error interno del servidor')
                 ->send();
    }
}