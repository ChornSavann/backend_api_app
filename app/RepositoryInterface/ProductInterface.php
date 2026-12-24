<?php

namespace App\RepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

interface ProductInterface
{
    public function getAllCategories();
    public function getUnits();
    public function getBrands();
    public function getAllProducts();
    public function posProduct();
    public function getProductById(int $id);
    public function createProduct(array $data);
    public function updateProduct(int $id, array $data);
    public function deleteProduct(int $id);
    public function CountProducts();
    public function getBrandById(int $id);
    public function getCategoryById(int $id);
    public function getByBarcode(string $barcode);
    public function getProductsWithMinQty();
    public function getLowStockProducts(): Collection;
}