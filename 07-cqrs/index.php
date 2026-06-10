<?php


// ── ENTIDAD ──────────────────────────────────────────────
class Product {
    public function __construct(
        public readonly string $id,
        public string          $name,
        public float           $price
    ) {}
}

// ── COMMANDS (escritura) ─────────────────────────────────
class CreateProductCommand {
    public function __construct(
        public readonly string $name,
        public readonly float  $price
    ) {}
}

class UpdateProductCommand {
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly float  $price
    ) {}
}

// ── QUERIES (lectura) ─────────────────────────────────────
class GetProductsQuery {
    public function __construct(public readonly int $limit = 20) {}
}

// ── COMMAND BUS GENÉRICO ─────────────────────────────────
class CommandBus {
    private array $handlers = [];

    // Registra un handler para una clase de comando/query específica
    public function register(string $commandClass, callable $handler): void {
        $this->handlers[$commandClass] = $handler;
    }

    // Despacha al handler correspondiente según la clase del objeto
    public function dispatch(object $command): mixed {
        $class = get_class($command);

        if (!isset($this->handlers[$class])) {
            throw new RuntimeException("No hay handler registrado para: $class");
        }

        return ($this->handlers[$class])($command);
    }
}

// ── SIMULACIÓN DE DBs en memoria ─────────────────────────
$writeDb = []; // Write DB (optimizada para escritura)
$readDb  = []; // Read DB  (optimizada para lectura)

// ── HANDLER: CreateProductCommand ────────────────────────
$createHandler = function(CreateProductCommand $cmd) use (&$writeDb, &$readDb): Product {
    if ($cmd->price <= 0) {
        throw new InvalidArgumentException('El precio debe ser mayor a 0.');
    }
    $product = new Product(uniqid('prod_'), $cmd->name, $cmd->price);
    $writeDb[$product->id] = $product;

    // Sincronización async simulada → actualiza la Read DB
    $readDb[$product->id] = ['id' => $product->id, 'name' => $product->name, 'price' => $product->price];

    echo "✅ Producto creado: {$product->name} (\${$product->price})\n";
    return $product;
};

// ── HANDLER: UpdateProductCommand ────────────────────────
$updateHandler = function(UpdateProductCommand $cmd) use (&$writeDb, &$readDb): void {
    if (!isset($writeDb[$cmd->id])) {
        throw new RuntimeException("Producto {$cmd->id} no encontrado.");
    }
    $writeDb[$cmd->id]->name  = $cmd->name;
    $writeDb[$cmd->id]->price = $cmd->price;

    // Sincronización → actualiza la Read DB
    $readDb[$cmd->id] = ['id' => $cmd->id, 'name' => $cmd->name, 'price' => $cmd->price];

    echo "✏️  Producto actualizado: {$cmd->name} (\${$cmd->price})\n";
};

// ── HANDLER: GetProductsQuery ─────────────────────────────
$getProductsHandler = function(GetProductsQuery $query) use (&$readDb): array {
    return array_slice(array_values($readDb), 0, $query->limit);
};

// ── MONTAJE DEL BUS ───────────────────────────────────────
$bus = new CommandBus();
$bus->register(CreateProductCommand::class, $createHandler);
$bus->register(UpdateProductCommand::class, $updateHandler);
$bus->register(GetProductsQuery::class,     $getProductsHandler);

// ── PRUEBAS ───────────────────────────────────────────────
$product = $bus->dispatch(new CreateProductCommand('Teclado', 49.99));
           $bus->dispatch(new CreateProductCommand('Mouse',   29.99));
           $bus->dispatch(new UpdateProductCommand($product->id, 'Teclado Mecánico', 79.99));

$productos = $bus->dispatch(new GetProductsQuery(10));
echo "\n📦 Productos en Read DB:\n";
foreach ($productos as $p) {
    echo "  - [{$p['id']}] {$p['name']} → \${$p['price']}\n";
}

// Prueba de excepción por handler no registrado
try {
    $bus->dispatch(new stdClass());
} catch (RuntimeException $e) {
    echo "\n❌ Error esperado: {$e->getMessage()}\n";
}
