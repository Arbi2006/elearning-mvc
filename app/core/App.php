<?php
class App
{
    private const ALIASES = ['dashboard' => 'home'];

    public function __construct()
    {
        $url = $this->parseURL();
        $controllerName = 'HomeController';
        $method = 'index';

        if (!empty($url[0])) {
            $segment = strtolower(self::ALIASES[strtolower($url[0])] ?? $url[0]);
            $candidate = ucfirst($segment) . 'Controller';
            if (!preg_match('/^[a-z]+$/', $segment)
                || !file_exists(ROOT_PATH . '/app/controllers/' . $candidate . '.php')) {
                abort(404);
            }
            $controllerName = $candidate;
            unset($url[0]);
        }

        $controller = new $controllerName();

        if (!empty($url[1])) {
            if (!$this->isRoutable($controller, $url[1])) abort(404);
            $method = $url[1];
            unset($url[1]);
        }

        $params = array_values($url);
        $ref = new ReflectionMethod($controller, $method);
        if (count($params) < $ref->getNumberOfRequiredParameters()) abort(404);

        call_user_func_array([$controller, $method], $params);
    }

    /** Hanya method public milik controller turunan (bukan bawaan Controller, bukan awalan _). */
    private function isRoutable(object $controller, string $method): bool
    {
        if (!method_exists($controller, $method) || str_starts_with($method, '_')) return false;
        $ref = new ReflectionMethod($controller, $method);
        return $ref->isPublic() && !$ref->isStatic() && $ref->getDeclaringClass()->getName() !== 'Controller';
    }

    private function parseURL(): array
    {
        $url = rtrim((string) ($_GET['url'] ?? ''), '/');
        return explode('/', filter_var($url, FILTER_SANITIZE_URL));
    }
}