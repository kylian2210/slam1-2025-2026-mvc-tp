<?php

namespace IIA\Framework\Router;

use IIA\Framework\Controller\Controller;
use IIA\Framework\Database\Database;

class Router
{
    /** @var Route[] */
    private array $routes = [];

    public function __construct(
        private Database $database
    ) {}

    public function addRoute(Route $route): void
    {
        $this->routes[] = $route;
    }

    public function get(string $path, string $controller, string $method): void
    {
        $this->addRoute(new Route($path, $controller, $method, 'GET'));
    }

    public function post(string $path, string $controller, string $method): void
    {
        $this->addRoute(new Route($path, $controller, $method, 'POST'));
    }

    private function callController(Route $route): void
    {
        $controllerName = $route->getController();
        $methodName = $route->getMethod();

        if (!class_exists($controllerName)) {
            throw new \Exception("Le contrôleur $controllerName n'existe pas");
        }

        /** @var Controller $controller */
        $controller = new $controllerName();
        $controller->setDatabase($this->database);

        if (!method_exists($controller, $methodName)) {
            throw new \Exception("La méthode $methodName n'existe pas");
        }

        $controller->$methodName();
    }



    public function dispatch(string $uri, string $httpMethod): void
    {
        foreach ($this->routes as $route) {
            if ($route->matches($uri, $httpMethod)) {
                $this->callController($route);
                return;
            }
        }

    $content = "<h1>Erreur 404 - Page non trouvée</h1>";
    $content .= "<p>La page demandée <strong>$uri</strong> n'existe pas.</p>";
    $content .= "<p><a href=''>Retour à l'accueil</a></p>";

    $response = new Response($content, 404);
    $response->send();
}
}

