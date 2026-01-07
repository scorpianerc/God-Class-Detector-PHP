<?php

declare(strict_types=1);

namespace GodClass\Tests\Fixtures;

/**
 * Example God Class - exhibits multiple code smells
 * 
 * This class intentionally violates several design principles:
 * - Single Responsibility Principle
 * - High cohesion
 * - Low coupling
 */
class GodClass
{
    // Excessive number of properties (17 properties)
    private $database;
    private $logger;
    private $cache;
    private $config;
    private $mailer;
    private $validator;
    private $formatter;
    private $users;
    private $products;
    private $orders;
    private $payments;
    private $notifications;
    private $reports;
    private $sessions;
    private $permissions;
    private $templates;
    private $apiClient;

    // User management methods
    public function createUser($data)
    {
        if ($this->validateUserData($data)) {
            $user = $this->database->insert('users', $data);
            $this->logger->info('User created');
            $this->cache->invalidate('users');
            $this->sendWelcomeEmail($user);
            return $user;
        }
        return null;
    }

    public function updateUser($id, $data)
    {
        if ($this->validateUserData($data)) {
            $result = $this->database->update('users', $id, $data);
            $this->logger->info('User updated');
            $this->cache->invalidate('users');
            return $result;
        }
        return false;
    }

    public function deleteUser($id)
    {
        $this->database->delete('users', $id);
        $this->logger->info('User deleted');
        $this->cache->invalidate('users');
    }

    public function getUserById($id)
    {
        $cached = $this->cache->get('user_' . $id);
        if ($cached) {
            return $cached;
        }
        $user = $this->database->find('users', $id);
        $this->cache->set('user_' . $id, $user);
        return $user;
    }

    public function getUsersByRole($role)
    {
        return $this->database->query('users', ['role' => $role]);
    }

    private function validateUserData($data)
    {
        return $this->validator->validate($data, 'user');
    }

    private function sendWelcomeEmail($user)
    {
        $template = $this->templates->get('welcome');
        $html = $this->formatter->format($template, $user);
        $this->mailer->send($user['email'], 'Welcome', $html);
    }

    // Product management methods
    public function createProduct($data)
    {
        if ($this->validateProductData($data)) {
            $product = $this->database->insert('products', $data);
            $this->logger->info('Product created');
            $this->cache->invalidate('products');
            $this->notifyAdmins('New product added');
            return $product;
        }
        return null;
    }

    public function updateProduct($id, $data)
    {
        if ($this->validateProductData($data)) {
            $result = $this->database->update('products', $id, $data);
            $this->logger->info('Product updated');
            $this->cache->invalidate('products');
            return $result;
        }
        return false;
    }

    public function deleteProduct($id)
    {
        $this->database->delete('products', $id);
        $this->logger->info('Product deleted');
        $this->cache->invalidate('products');
    }

    public function getProductById($id)
    {
        $cached = $this->cache->get('product_' . $id);
        if ($cached) {
            return $cached;
        }
        $product = $this->database->find('products', $id);
        $this->cache->set('product_' . $id, $product);
        return $product;
    }

    public function getProductsByCategory($category)
    {
        return $this->database->query('products', ['category' => $category]);
    }

    private function validateProductData($data)
    {
        return $this->validator->validate($data, 'product');
    }

    // Order management methods
    public function createOrder($userId, $items)
    {
        $user = $this->getUserById($userId);
        if (!$user) {
            return null;
        }

        $total = 0;
        foreach ($items as $item) {
            $product = $this->getProductById($item['productId']);
            if ($product) {
                $total += $product['price'] * $item['quantity'];
            }
        }

        $order = $this->database->insert('orders', [
            'user_id' => $userId,
            'items' => $items,
            'total' => $total,
            'status' => 'pending'
        ]);

        $this->logger->info('Order created');
        $this->sendOrderConfirmation($user, $order);
        return $order;
    }

    public function updateOrderStatus($orderId, $status)
    {
        $order = $this->database->find('orders', $orderId);
        if (!$order) {
            return false;
        }

        $result = $this->database->update('orders', $orderId, ['status' => $status]);
        $this->logger->info('Order status updated');

        $user = $this->getUserById($order['user_id']);
        $this->sendStatusNotification($user, $order, $status);

        return $result;
    }

    public function getOrdersByUser($userId)
    {
        return $this->database->query('orders', ['user_id' => $userId]);
    }

    private function sendOrderConfirmation($user, $order)
    {
        $template = $this->templates->get('order_confirmation');
        $html = $this->formatter->format($template, ['user' => $user, 'order' => $order]);
        $this->mailer->send($user['email'], 'Order Confirmation', $html);
    }

    private function sendStatusNotification($user, $order, $status)
    {
        $template = $this->templates->get('order_status');
        $html = $this->formatter->format($template, [
            'user' => $user,
            'order' => $order,
            'status' => $status
        ]);
        $this->mailer->send($user['email'], 'Order Status Update', $html);
    }

    // Payment processing methods
    public function processPayment($orderId, $paymentData)
    {
        $order = $this->database->find('orders', $orderId);
        if (!$order) {
            $this->logger->error('Order not found for payment');
            return false;
        }

        try {
            $result = $this->apiClient->post('/payments', [
                'amount' => $order['total'],
                'card' => $paymentData['card'],
            ]);

            if ($result['success']) {
                $this->database->insert('payments', [
                    'order_id' => $orderId,
                    'amount' => $order['total'],
                    'transaction_id' => $result['transaction_id']
                ]);
                $this->updateOrderStatus($orderId, 'paid');
                $this->logger->info('Payment processed successfully');
                return true;
            }
        } catch (\Exception $e) {
            $this->logger->error('Payment failed: ' . $e->getMessage());
        }

        return false;
    }

    public function refundPayment($orderId)
    {
        $payment = $this->database->query('payments', ['order_id' => $orderId]);
        if (empty($payment)) {
            return false;
        }

        $result = $this->apiClient->post('/refunds', [
            'transaction_id' => $payment[0]['transaction_id']
        ]);

        if ($result['success']) {
            $this->updateOrderStatus($orderId, 'refunded');
            $this->logger->info('Payment refunded');
            return true;
        }

        return false;
    }

    // Notification methods
    public function sendNotification($userId, $message)
    {
        $this->notifications->push($userId, $message);
        $this->logger->info('Notification sent');
    }

    private function notifyAdmins($message)
    {
        $admins = $this->getUsersByRole('admin');
        foreach ($admins as $admin) {
            $this->sendNotification($admin['id'], $message);
        }
    }

    // Reporting methods
    public function generateSalesReport($startDate, $endDate)
    {
        $orders = $this->database->query('orders', [
            'created_at' => ['between' => [$startDate, $endDate]],
            'status' => 'paid'
        ]);

        $total = 0;
        $byCategory = [];

        foreach ($orders as $order) {
            $total += $order['total'];
            foreach ($order['items'] as $item) {
                $product = $this->getProductById($item['productId']);
                $category = $product['category'];
                $byCategory[$category] = ($byCategory[$category] ?? 0) + $item['quantity'];
            }
        }

        return $this->reports->generate('sales', [
            'total' => $total,
            'order_count' => count($orders),
            'by_category' => $byCategory,
            'period' => [$startDate, $endDate]
        ]);
    }

    public function generateUserReport()
    {
        $users = $this->database->query('users', []);
        $byRole = [];

        foreach ($users as $user) {
            $role = $user['role'];
            $byRole[$role] = ($byRole[$role] ?? 0) + 1;
        }

        return $this->reports->generate('users', [
            'total' => count($users),
            'by_role' => $byRole
        ]);
    }

    // Session management
    public function startSession($userId)
    {
        $token = bin2hex(random_bytes(32));
        $this->sessions->set($token, $userId);
        return $token;
    }

    public function endSession($token)
    {
        $this->sessions->delete($token);
    }

    public function getCurrentUser($token)
    {
        $userId = $this->sessions->get($token);
        if ($userId) {
            return $this->getUserById($userId);
        }
        return null;
    }

    // Permission checks
    public function hasPermission($userId, $permission)
    {
        $user = $this->getUserById($userId);
        if (!$user) {
            return false;
        }
        return $this->permissions->check($user['role'], $permission);
    }

    public function requirePermission($userId, $permission)
    {
        if (!$this->hasPermission($userId, $permission)) {
            throw new \Exception('Permission denied');
        }
    }
}
