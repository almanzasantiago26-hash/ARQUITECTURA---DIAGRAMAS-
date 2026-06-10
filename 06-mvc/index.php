<?php


// ── MODEL ────────────────────────────────────────────────
class TaskModel {
    private array $tasks  = [];
    private int   $nextId = 1;

    public function all(): array {
        return $this->tasks;
    }

    public function create(string $title): array {
        $task = ['id' => $this->nextId++, 'title' => $title, 'done' => false];
        $this->tasks[] = $task;
        return $task;
    }

    public function update(int $id, array $data): ?array {
        foreach ($this->tasks as &$task) {
            if ($task['id'] === $id) {
                $task = array_merge($task, $data);
                return $task;
            }
        }
        return null;
    }

    public function delete(int $id): bool {
        foreach ($this->tasks as $i => $task) {
            if ($task['id'] === $id) {
                array_splice($this->tasks, $i, 1);
                return true;
            }
        }
        return false;
    }
}

// ── VIEW ─────────────────────────────────────────────────
class TaskView {
    // Lista de tareas con ✓ completadas y ✗ pendientes
    public function renderList(array $tasks): string {
        if (empty($tasks)) {
            return '<p>No hay tareas.</p>';
        }
        $html = '<ul>';
        foreach ($tasks as $task) {
            $icon  = $task['done'] ? '✓' : '✗';
            $style = $task['done'] ? 'color:green' : 'color:red';
            $html .= "<li style=\"{$style}\">{$icon} [{$task['id']}] {$task['title']}</li>";
        }
        return $html . '</ul>';
    }

    // Vista separada para el formulario de creación
    public function renderCreateForm(): string {
        return <<<HTML
        <form method="POST" action="/tasks">
            <input type="text" name="title" placeholder="Nueva tarea..." required />
            <button type="submit">Agregar</button>
        </form>
        HTML;
    }
}

// ── CONTROLLER ───────────────────────────────────────────
class TaskController {
    private TaskModel $model;
    private TaskView  $view;

    public function __construct() {
        $this->model = new TaskModel();
        $this->view  = new TaskView();
    }

    // GET /tasks
    public function index(): string {
        $tasks = $this->model->all();
        return $this->view->renderCreateForm() . $this->view->renderList($tasks);
    }

    // POST /tasks
    public function store(array $data): array {
        $title = trim($data['title'] ?? '');
        // Validación en el controlador antes de llamar al modelo
        if ($title === '') {
            return ['error' => 'El título no puede estar vacío.'];
        }
        return $this->model->create($title);
    }

    // PUT /tasks/{id}
    public function update(int $id, array $data): array {
        $updated = $this->model->update($id, $data);
        if (!$updated) {
            return ['error' => "Tarea $id no encontrada."];
        }
        return $updated;
    }

    // DELETE /tasks/{id}
    public function destroy(int $id): array {
        $deleted = $this->model->delete($id);
        return ['deleted' => $deleted];
    }
}

// Uso
$ctrl = new TaskController();

$ctrl->store(['title' => 'Aprender MVC']);
$ctrl->store(['title' => 'Hacer ejercicio']);
print_r($ctrl->store(['title' => '']));      // error: título vacío
$ctrl->update(1, ['done' => true]);          // marcar primera tarea como completada

echo $ctrl->index();                         // renderiza HTML con ✓ y ✗
$ctrl->destroy(2);                           // eliminar segunda tarea
