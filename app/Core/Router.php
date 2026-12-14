<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\CsrfMiddleware;
use App\Middleware\MiddlewareInterface;

/**
 * Routeur maison : associe (méthode HTTP + chemin) à une méthode de contrôleur.
 *
 * Exemple :
 *   $router->get('/admin/matieres/{id}/modifier', MatiereController::class, 'edit', [$auth, $admin]);
 * Le paramètre {id} est passé en argument à la méthode du contrôleur (converti en int s'il est numérique).
 */
final class Router
{
    /** @var array<int, array{method:string, regex:string, class:string, action:string, middlewares:MiddlewareInterface[]}> */
    private array $routes = [];

    /**
     * @param MiddlewareInterface[] $middlewares exécutés dans l'ordre avant le contrôleur ; [] = route publique
     */
    public function add(string $method, string $path, string $class, string $action, array $middlewares = []): void
    {
        // {id}, {idEleve}, {idEnseignement}… (nom commençant par « id ») n'acceptent que des chiffres (sinon 404) ;
        // les autres paramètres acceptent tout sauf « / ».
        $regex = '#^' . preg_replace_callback(
            '#\{(\w+)\}#',
            fn(array $m): string => '(?P<' . $m[1] . '>' . (str_starts_with($m[1], 'id') ? '\d+' : '[^/]+') . ')',
            $path
        ) . '$#';
        $this->routes[] = compact('method', 'regex', 'class', 'action', 'middlewares');
    }

    /** @param MiddlewareInterface[] $middlewares */
    public function get(string $path, string $class, string $action, array $middlewares = []): void
    {
        $this->add('GET', $path, $class, $action, $middlewares);
    }

    /** @param MiddlewareInterface[] $middlewares */
    public function post(string $path, string $class, string $action, array $middlewares = []): void
    {
        $this->add('POST', $path, $class, $action, $middlewares);
    }

    /**
     * Retrouve la route correspondant à la requête.
     * @return array{route: array, params: array}|null
     */
    public function match(string $method, string $uri): ?array
    {
        // Une requête HEAD (en-têtes seulement) suit la même route qu'un GET
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        // Retire le préfixe du site s'il n'est pas servi à la racine (voir base_path()).
        $base = base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = rtrim($path, '/') ?: '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method || !preg_match($route['regex'], $path, $m)) {
                continue;
            }
            // Paramètres d'URL ({id}) : chaînes numériques converties en int
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $params = array_map(fn(string $v) => ctype_digit($v) ? (int) $v : $v, array_values($params));
            return ['route' => $route, 'params' => $params];
        }
        return null;
    }

    public function dispatch(string $method, string $uri): void
    {
        $found = $this->match($method, $uri);
        if ($found === null) {
            http_response_code(404);
            View::render('errors/404', ['titre' => 'Page introuvable'], '');
            return;
        }
        $route = $found['route'];

        // Toute requête qui modifie des données (POST…) doit porter un jeton CSRF valide.
        $pipeline = $route['middlewares'];
        if ($method !== 'GET' && $method !== 'HEAD') {
            array_unshift($pipeline, new CsrfMiddleware());
        }
        foreach ($pipeline as $middleware) {
            $middleware->handle();
        }

        (new $route['class']())->{$route['action']}(...$found['params']);
    }
}
