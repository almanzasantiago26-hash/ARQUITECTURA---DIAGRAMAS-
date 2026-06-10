<?php


// ── CAPA DE DOMINIO ──────────────────────────────────────
class Product {
    public function __construct(
        public readonly int    $id,
        public readonly string $name,
        public readonly float  $price
    ) {}
}

// ── CAPA DE INFRAESTRUCTURA ──────────────────────────────
class ProductRepository {
    // Array en memoria simula la DB.
    // REFLEXIÓN: si necesitas guardar en archivo en vez de DB,
    // solo cambias esta clase. El UseCase y Controller no se tocan.
    private array $storage = [];
    private int   $nextId  = 1;

    public function findAll(): array {
        return array_values($this->storage);
    }

    public function save(Product $product): Product {
        if ($product->id === 0) {
            $new = new Product($this->nextId++, $product->name, $product->price);
            $this->storage[$new->id] = $new;
            return $new;
        }
        $this->storage[$product->id] = $product;
        return $product;
    }
}

// ── CAPA DE APLICACIÓN ───────────────────────────────────
class CreateProductUseCase {
    public function __construct(private ProductRepository $repo) {}

    public function execute(string $name, float $price): Product {
        if ($price <= 0) {
            throw new InvalidArgumentException('El precio debe ser mayor a 0.');
        }
        if (trim($name) === '') {
            throw new InvalidArgumentException('El nombre no puede estar vacío.');
        }
        $product = new Product(0, $name, $price);
        return $this->repo->save($product);
    }
}

// ── CAPA DE PRESENTACIÓN ─────────────────────────────────
class ProductController {
    private ProductRepository    $repo;
    private CreateProductUseCase $createUseCase;

    public function __construct() {
        $this->repo          = new ProductRepository();
        $this->createUseCase = new CreateProductUseCase($this->repo);
    }

    // POST /products
    public function store(array $data): array {
        $product = $this->createUseCase->execute(
            $data['name']  ?? '',
            (float)($data['price'] ?? 0)
        );
        return ['id' => $product->id, 'name' => $product->name, 'price' => $product->price];
    }

    // GET /products
    public function index(): array {
        return array_map(
            fn($p) => ['id' => $p->id, 'name' => $p->name, 'price' => $p->price],
            $this->repo->findAll()
        );
    }
}

// Uso
$ctrl = new ProductController();
print_r($ctrl->store(['name' => 'Teclado', 'price' => 49.99]));
print_r($ctrl->store(['name' => 'Mouse',   'price' => 29.99]));
print_r($ctrl->index());
