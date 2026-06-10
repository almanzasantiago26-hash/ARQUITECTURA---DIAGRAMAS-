<?php


class BlogApp {
    private PDO $db;

    public function __construct() {
        $this->db = new PDO('mysql:host=localhost;dbname=blog', 'user', 'pass');
    }

    // UI: renderiza HTML
    public function render(array $posts): void {
        foreach ($posts as $post) {
            echo "<h2>{$post['title']}</h2>";
            echo "<p>{$post['body']}</p>";
        }
    }

    // REFLEXIÓN: si otro módulo necesita esta misma validación,
    // tendría que duplicarla o acoplarse a esta clase.
    private function validateTitle(string $title): void {
        if (trim($title) === '') {
            throw new InvalidArgumentException('El título no puede estar vacío.');
        }
        if (strlen($title) >= 100) {
            throw new InvalidArgumentException('El título debe tener menos de 100 caracteres.');
        }
    }

    // Lógica de negocio
    public function getPublishedPosts(): array {
        $posts = $this->fetchFromDb();
        return array_filter($posts, fn($p) => $p['status'] === 'published');
    }

    public function createPost(string $title, string $body): void {
        $this->validateTitle($title);
        $stmt = $this->db->prepare(
            'INSERT INTO posts (title, body, status) VALUES (?, ?, ?)'
        );
        $stmt->execute([$title, $body, 'published']);
    }

    public function deletePost(int $id): void {
        $stmt = $this->db->prepare('DELETE FROM posts WHERE id = ?');
        $stmt->execute([$id]);
    }

    // Acceso a datos
    private function fetchFromDb(): array {
        return $this->db->query('SELECT * FROM posts')->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Uso
$app = new BlogApp();
$app->createPost('Mi primer post', 'Contenido del post...');
$app->render($app->getPublishedPosts());
$app->deletePost(1);
