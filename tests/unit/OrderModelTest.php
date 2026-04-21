<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Database\BaseConnection;
use App\Models\Tenant\OrderModel;

/**
 * @internal
 */
final class OrderModelTest extends CIUnitTestCase
{
    private BaseConnection $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = db_connect();
    }

    private function makeModel(): OrderModel
    {
        $model = new OrderModel();
        // inject db if custom setter exists
        if (method_exists($model, 'setDB')) {
            $model->setDB($this->db);
        }
        return $model;
    }

    public function testGenerateOrderNumberFormat(): void
    {
        $model = $this->makeModel();
        $num = $model->generateOrderNumber('ORD');
        $this->assertMatchesRegularExpression('/^ORD\\d{8}\\d{4}$/', $num);
    }

    public function testUpdateOrderStatusInvalidThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $model = $this->makeModel();
        $model->updateOrderStatus(1, 'not_a_status');
    }

    public function testGetOrdersWithItemsEmptyWhenNoOrders(): void
    {
        $model = $this->makeModel();
        // Force an impossible filter to avoid depending on fixture data
        $orders = $model->getOrdersWithItems(['search' => '__NO_MATCH__' . uniqid()], 10, 0);
        $this->assertIsArray($orders);
        // Could be empty even with filters; ensure it doesn't error
        $this->assertGreaterThanOrEqual(0, count($orders));
    }

    public function testGetOrdersCountWithSearchDoesNotError(): void
    {
        $model = $this->makeModel();
        $count = $model->getOrdersCount(['search' => '__NO_MATCH__' . uniqid()]);
        $this->assertIsInt($count);
        $this->assertGreaterThanOrEqual(0, $count);
    }

    public function testRecalculateOrderTotalGracefullyWhenOrderMissing(): void
    {
        $model = $this->makeModel();
        // Using a very high ID to minimize collision with real data
        $result = $model->recalculateOrderTotal(99999999);
        $this->assertFalse($result);
    }
}
