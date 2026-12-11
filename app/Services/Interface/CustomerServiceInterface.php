<?php
namespace App\Services\Interface;
interface CustomerServiceInterface
{
    public function getAllCustomers();
    public function getCustomerById(int $id);
    public function createCustomer(array $data);
    public function updateCustomer(int $id, array $data);
    public function deleteCustomer(int $id);
    public function getCustomerByPhone(string $phone);
     public function getCustomerWithOrders(int $id);
}