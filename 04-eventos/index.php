<?php


class EventBus {
    private array $listeners = [];

    // Suscripción normal (se ejecuta cada vez que se publica el evento)
    public function subscribe(string $event, callable $handler): void {
        $this->listeners[$event][] = [
            'handler' => $handler,
            'once'    => false,
        ];
    }

    // Suscripción que se ejecuta UNA sola vez y se elimina automáticamente
    public function subscribeOnce(string $event, callable $handler): void {
        $this->listeners[$event][] = [
            'handler' => $handler,
            'once'    => true,
        ];
    }

    // Elimina un listener específico comparando por referencia de función
    public function unsubscribe(string $event, callable $handler): void {
        if (!isset($this->listeners[$event])) return;

        $this->listeners[$event] = array_values(
            array_filter(
                $this->listeners[$event],
                fn($entry) => $entry['handler'] !== $handler
            )
        );
    }

    // Publica el evento y notifica a todos los listeners suscritos
    public function publish(string $event, array $payload): void {
        $toRemove = [];

        foreach ($this->listeners[$event] ?? [] as $index => $entry) {
            ($entry['handler'])($payload);
            if ($entry['once']) {
                $toRemove[] = $index;
            }
        }

        // Elimina los listeners "once" que ya se ejecutaron
        foreach (array_reverse($toRemove) as $i) {
            array_splice($this->listeners[$event], $i, 1);
        }
    }
}

// ── LISTENERS para user.registered ──────────────────────
$bus = new EventBus();

$sendWelcomeEmail = function(array $user) {
    echo "📧 Email de bienvenida enviado a {$user['email']}\n";
};

$createProfile = function(array $user) {
    echo "👤 Perfil creado en DB para {$user['name']} (id: {$user['id']})\n";
};

$registerAnalytics = function(array $user) {
    echo "📊 Analytics: nuevo usuario registrado → {$user['email']}\n";
};

$bus->subscribe('user.registered', $sendWelcomeEmail);
$bus->subscribe('user.registered', $createProfile);
$bus->subscribe('user.registered', $registerAnalytics);

// subscribeOnce: solo se ejecuta la primera vez
$bus->subscribeOnce('user.registered', function(array $user) {
    echo "🎁 Cupón de bienvenida generado (solo primera vez) para {$user['name']}\n";
});

// Primera publicación — los 4 listeners se ejecutan
echo "=== Primer registro ===\n";
$bus->publish('user.registered', ['id' => 1, 'email' => 'ana@mail.com', 'name' => 'Ana']);

// Segunda publicación — el listener "once" ya NO está
echo "\n=== Segundo registro ===\n";
$bus->publish('user.registered', ['id' => 2, 'email' => 'luis@mail.com', 'name' => 'Luis']);

// unsubscribe: eliminar analytics
$bus->unsubscribe('user.registered', $registerAnalytics);

echo "\n=== Tercer registro (sin analytics) ===\n";
$bus->publish('user.registered', ['id' => 3, 'email' => 'mario@mail.com', 'name' => 'Mario']);
