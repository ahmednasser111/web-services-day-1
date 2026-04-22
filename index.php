<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;

class ProductApi
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => 'https://dummyjson.com/',
            'timeout' => 10,
        ]);
    }

    public function getProducts(): array
    {
        $response = $this->client->get('products');
        $data = json_decode((string) $response->getBody(), true);

        return $data['products'];
    }

    public function getProduct(string $id): array
    {
        $response = $this->client->get('products/' . $id);

        return json_decode((string) $response->getBody(), true);
    }
}

class ProductView
{
    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    private function pageStart(string $title): void
    {
        echo '<!doctype html>';
        echo '<html lang="en">';
        echo '<head>';
        echo '<meta charset="utf-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>' . $this->e($title) . '</title>';
        echo '<link rel="stylesheet" href="/public/style.css">';
        echo '</head>';
        echo '<body>';
        echo '<main class="page-wrap">';
    }

    private function pageEnd(): void
    {
        echo '</main>';
        echo '</body>';
        echo '</html>';
    }

    public function renderProducts(array $products): void
    {
        $this->pageStart('Product Catalog Dashboard');
        echo '<h1 class="page-title">Product Catalog Dashboard</h1>';
        echo '<section class="product-grid" aria-label="Product list">';

        foreach ($products as $product) {
            echo '<article class="product-card">';
            echo '<a href="/products/' . $product['id'] . '" class="product-image-link">';
            echo '<img src="' . $this->e($product['thumbnail']) . '" alt="' . $this->e($product['title']) . ' thumbnail" class="product-image">';
            echo '</a>';
            echo '<h2 class="product-title"><a href="/products/' . $product['id'] . '">' . $this->e($product['title']) . '</a></h2>';
            echo '<p class="product-description">' . $this->e($product['description']) . '</p>';
            echo '<p class="product-price">$' . $product['price'] . '</p>';
            echo '<p class="product-rating">Rating: ' . $product['rating'] . '</p>';
            echo '</article>';
        }

        echo '</section>';
        $this->pageEnd();
    }

    public function renderProductDetails(array $product): void
    {
        $this->pageStart($product['title']);
        echo '<p><a href="/products" class="back-link">&larr; Back to Products</a></p>';
        echo '<section class="panel detail-panel">';
        echo '<img src="' . $this->e($product['thumbnail']) . '" alt="' . $this->e($product['title']) . ' thumbnail" class="detail-image">';
        echo '<h1 class="detail-title">' . $this->e($product['title']) . '</h1>';
        echo '<p class="detail-description">' . $this->e($product['description']) . '</p>';
        echo '<div class="detail-meta">';
        echo '<p>Price: $' . $product['price'] . '</p>';
        echo '<p>Discount: ' . $product['discountPercentage'] . '%</p>';
        echo '<p>Rating: ' . $product['rating'] . '/5</p>';
        echo '<p>Stock: ' . $product['stock'] . '</p>';
        echo '<p>Brand: ' . $this->e($product['brand']) . '</p>';
        echo '<p>Category: ' . $this->e($product['category']) . '</p>';
        echo '</div>';
        echo '</section>';
        $this->pageEnd();
    }

    public function renderNotFound(): void
    {
        http_response_code(404);
        $this->pageStart('Page Not Found');
        echo '<p><a href="/products" class="back-link">&larr; Back to Products</a></p>';
        echo '<section class="panel error-panel">';
        echo '<h1 class="detail-title">Page Not Found</h1>';
        echo '<p class="detail-description">The page you requested could not be found.</p>';
        echo '</section>';
        $this->pageEnd();
    }
}

class App
{
    private ProductApi $api;
    private ProductView $view;

    public function __construct()
    {
        $this->api = new ProductApi();
        $this->view = new ProductView();
    }

    public function run(): void
    {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        if ($path === '/') {
            header('Location: /products');
            return;
        }

        if ($path === '/products') {
            $products = $this->api->getProducts();
            $this->view->renderProducts($products);
            return;
        }

        if (preg_match('#^/products/(\d+)$#', $path, $matches)) {
            $product = $this->api->getProduct($matches[1]);
            $this->view->renderProductDetails($product);
            return;
        }

        $this->view->renderNotFound();
    }
}

$app = new App();
$app->run();
