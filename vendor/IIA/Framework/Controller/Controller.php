<?php

namespace IIA\Framework\Controller;

use IIA\Framework\Database\Database;

class Controller
{
    protected string $viewPath;
    protected string $template;
    private Database $database;

    protected function render(string $view, array $variables = []): void
    {
        ob_start(); // Start buffering the output
        extract($variables); // Convert array to variables
        require($this->viewPath . $view . '.html.php');
        $content = ob_get_clean(); // Store the output in a variable
        require($this->viewPath . $this->template . '.html.php');
    }

    public function getDatabase(): Database
    {
        return $this->database;
    }

    public function setDatabase(Database $database): void
    {
        $this->database = $database;
    }
    protected function redirect(string $url, int $statusCode = 302): void
    {
        header("Location: $url", true, $statusCode);
        exit;
    }

    protected function addFlash(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['flash_messages'])) {
            $_SESSION['flash_messages'] = [];
        }

        if (!isset($_SESSION['flash_messages'][$type])) {
            $_SESSION['flash_messages'][$type] = [];
        }

        $_SESSION['flash_messages'][$type][] = $message;
    }
    protected function getFlashes(?string $type = null): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }


        if (!isset($_SESSION['flash_messages'])) {
            return [];
        }


        if ($type === null) {
            $messages = $_SESSION['flash_messages'];
            return $messages;
        }

        $typeMessages = $_SESSION['flash_messages'][$type];

        return [];
    }
}