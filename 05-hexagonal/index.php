<?php


// ── ENTIDAD DEL DOMINIO ──────────────────────────────────
class User {
    public function __construct(
        public readonly int    $id,
        public readonly string $email,
        public readonly string $name
    ) {}
}

// ── PUERTO (interfaz — el dominio solo conoce esto) ──────
interface NotificationPort {
    public function send(string $to, string $message): void;
}

// ── ADAPTADOR: Email ─────────────────────────────────────
class EmailNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        echo "📧 [EMAIL] Para: $to | Mensaje: $message\n";
        // En producción: llamaría a SendGrid, Mailgun, etc.
    }
}

// ── ADAPTADOR: SMS ───────────────────────────────────────
class SmsNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        echo "📱 [SMS]   Para: $to | Mensaje: $message\n";
        // En producción: llamaría a Twilio, etc.
    }
}

// ── ADAPTADOR: Null (para tests — no hace nada) ──────────
class NullNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        // Intencionalmente vacío.
        // Útil en tests para no enviar notificaciones reales.
    }
}

// ── USE CASE DEL DOMINIO ─────────────────────────────────
// Solo conoce el puerto, NUNCA los adaptadores concretos.
class SendWelcomeUseCase {
    public function __construct(private NotificationPort $notifier) {}

    public function execute(User $user): void {
        $message = "¡Bienvenido a la plataforma, {$user->name}! Tu cuenta está activa.";
        $this->notifier->send($user->email, $message);
    }
}

// ── USO con cada adaptador ───────────────────────────────
$user = new User(1, 'ana@mail.com', 'Ana');

echo "=== Adaptador Email ===\n";
(new SendWelcomeUseCase(new EmailNotification()))->execute($user);

echo "\n=== Adaptador SMS ===\n";
(new SendWelcomeUseCase(new SmsNotification()))->execute($user);

echo "\n=== Adaptador Null (test) ===\n";
(new SendWelcomeUseCase(new NullNotification()))->execute($user);
echo "(sin salida — NullNotification no hace nada)\n";
