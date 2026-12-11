<?php
namespace App\Services;

use App\RepositoryInterface\CustomerInterface;

class CustomerService implements \App\Services\Interface\CustomerServiceInterface
{
    protected CustomerInterface $customerRepository;

    public function __construct(CustomerInterface $customerRepository)
    {
        $this->customerRepository = $customerRepository;
    }

    public function getAllCustomers()
    {
        return $this->customerRepository->getAllCustomers();
    }

    public function getCustomerById(int $id)
    {
        return $this->customerRepository->getCustomerById($id);
    }

    public function createCustomer(array $data)
    {
        return $this->customerRepository->createCustomer($data);
    }

    public function updateCustomer(int $id, array $data)
    {
        return $this->customerRepository->updateCustomer($id, $data);
    }

    public function deleteCustomer(int $id)
    {
        return $this->customerRepository->deleteCustomer($id);
    }

    public function getCustomerByPhone(string $phone)
    {
        return $this->customerRepository->getCustomerByPhone($phone);
    }

    public function getCustomerWithOrders(int $id)
    {
        $customer = $this->customerRepository->getCustomerById($id);

        if (!$customer) {
            return null; 
        }
        $orders = $this->customerRepository->getOrdersByCustomerId($id);

        return [
            'customer' => $customer,
            'orders' => $orders
        ];
    }
}