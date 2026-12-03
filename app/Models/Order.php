<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'semester_id',
        'document_number',
        'proof_number',
        'name',
        'customer_id',
        'entry_date',
        'deadline_date',
        'paper_id',
        'paper_config',
        'machine_id',
        'finished_size',
        'material_size',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'deadline_date' => 'date',
        ];
    }

    public function getStatusAttribute()
    {
        $hasInvoices = array_key_exists('invoices_count', $this->attributes)
            ? $this->invoices_count > 0
            : $this->invoices()->exists();

        if ($hasInvoices) {
            return 'Invoice Dibuat';
        }

        $hasDeliveryOrders = array_key_exists('delivery_orders_count', $this->attributes)
            ? $this->delivery_orders_count > 0
            : $this->deliveryOrders()->exists();

        if ($hasDeliveryOrders) {
            return 'Surat Jalan Dibuat';
        }

        $statuses = $this->orderProducts->pluck('status');

        if ($statuses->isNotEmpty() && $statuses->every(fn ($status) => $status === 'Dicetak')) {
            return 'Cetak Semua';
        }

        if ($statuses->contains('Dicetak')) {
            return 'Cetak Sebagian';
        }

        $hasSpks = array_key_exists('spks_count', $this->attributes)
            ? $this->spks_count > 0
            : $this->spks()->exists();

        if ($hasSpks) {
            return 'SPK Dibuat';
        }

        return 'Pending';
    }

    /**
     * Resolve status labels in batch for a page of Order records.
     *
     * @param  array<string, self>  $records
     * @return array<string, string>
     */
    public static function resolveStatusesForOrders(array $records): array
    {
        if ($records === []) {
            return [];
        }

        $keyToOrderId = [];
        foreach ($records as $key => $record) {
            $keyToOrderId[$key] = $record->getKey();
        }

        $orderIds = array_values(array_unique(array_filter(
            $keyToOrderId,
            static fn ($id): bool => $id !== null,
        )));

        if ($orderIds === []) {
            return array_fill_keys(array_keys($records), 'Pending');
        }

        $statusesByOrderId = [];

        $invoicedOrderIds = Invoice::query()
            ->whereIn('order_id', $orderIds)
            ->distinct()
            ->pluck('order_id');

        foreach ($invoicedOrderIds as $orderId) {
            $statusesByOrderId[(string) $orderId] = 'Invoice Dibuat';
        }

        $remainingIds = array_values(array_filter(
            $orderIds,
            static fn ($id): bool => ! isset($statusesByOrderId[(string) $id]),
        ));

        if ($remainingIds !== []) {
            $deliveredOrderIds = DeliveryOrder::query()
                ->whereIn('order_id', $remainingIds)
                ->distinct()
                ->pluck('order_id');

            foreach ($deliveredOrderIds as $orderId) {
                $statusesByOrderId[(string) $orderId] = 'Surat Jalan Dibuat';
            }

            $remainingIds = array_values(array_filter(
                $remainingIds,
                static fn ($id): bool => ! isset($statusesByOrderId[(string) $id]),
            ));
        }

        if ($remainingIds !== []) {
            $orderProductsByOrder = OrderProduct::query()
                ->whereIn('order_id', $remainingIds)
                ->get(['id', 'order_id'])
                ->groupBy(static fn (OrderProduct $op): string => (string) $op->order_id);

            $spks = Spk::query()
                ->whereIn('order_id', $remainingIds)
                ->get(['id', 'order_id']);

            $spkOrderMap = [];
            $ordersWithSpk = [];
            foreach ($spks as $spk) {
                $spkOrderMap[(string) $spk->id] = (string) $spk->order_id;
                $ordersWithSpk[(string) $spk->order_id] = true;
            }

            $reportedOrderProductIdsByOrder = [];
            if ($spkOrderMap !== []) {
                $reportedSpkProducts = DB::table('product_reports')
                    ->join('spk_products', 'spk_products.id', '=', 'product_reports.spk_order_product_id')
                    ->whereIn('spk_products.spk_id', $spks->pluck('id'))
                    ->select(['spk_products.id', 'spk_products.spk_id', 'spk_products.order_products'])
                    ->distinct()
                    ->get();

                foreach ($reportedSpkProducts as $spkProduct) {
                    $orderId = $spkOrderMap[(string) $spkProduct->spk_id] ?? null;
                    if ($orderId === null) {
                        continue;
                    }

                    $orderProductIds = json_decode((string) $spkProduct->order_products, true);
                    if (! is_array($orderProductIds)) {
                        continue;
                    }

                    foreach ($orderProductIds as $orderProductId) {
                        $reportedOrderProductIdsByOrder[$orderId][(string) $orderProductId] = true;
                    }
                }
            }

            $allOrderProductIds = $orderProductsByOrder
                ->flatten(1)
                ->pluck('id')
                ->unique()
                ->values()
                ->all();

            $deliveredOrderProductIds = [];
            if ($allOrderProductIds !== []) {
                $deliveredIds = DB::table('delivery_order_products')
                    ->join('delivery_orders', 'delivery_orders.id', '=', 'delivery_order_products.delivery_order_id')
                    ->whereIn('delivery_order_products.order_product_id', $allOrderProductIds)
                    ->distinct()
                    ->pluck('delivery_order_products.order_product_id');

                foreach ($deliveredIds as $orderProductId) {
                    $deliveredOrderProductIds[(string) $orderProductId] = true;
                }
            }

            foreach ($remainingIds as $id) {
                $orderId = (string) $id;
                $orderProducts = $orderProductsByOrder->get($orderId, collect());
                $reportedSet = $reportedOrderProductIdsByOrder[$orderId] ?? [];

                $printedCount = 0;
                foreach ($orderProducts as $orderProduct) {
                    $opKey = (string) $orderProduct->id;
                    if (! isset($deliveredOrderProductIds[$opKey]) && isset($reportedSet[$opKey])) {
                        $printedCount++;
                    }
                }

                if ($orderProducts->isNotEmpty() && $printedCount === $orderProducts->count()) {
                    $statusesByOrderId[$orderId] = 'Cetak Semua';
                } elseif ($printedCount > 0) {
                    $statusesByOrderId[$orderId] = 'Cetak Sebagian';
                } elseif (isset($ordersWithSpk[$orderId])) {
                    $statusesByOrderId[$orderId] = 'SPK Dibuat';
                } else {
                    $statusesByOrderId[$orderId] = 'Pending';
                }
            }
        }

        $result = [];
        foreach ($keyToOrderId as $key => $orderId) {
            $result[$key] = $orderId !== null
                ? ($statusesByOrderId[(string) $orderId] ?? 'Pending')
                : 'Pending';
        }

        return $result;
    }

    public function getIsPrintedAttribute()
    {
        $statuses = $this->orderProducts->pluck('status');

        return $statuses->every(fn ($status) => $status === 'Dicetak');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function paper()
    {
        return $this->belongsTo(Paper::class);
    }

    public function deliveryOrders()
    {
        return $this->hasMany(DeliveryOrder::class);
    }

    public function products()
    {
        return $this->hasManyThrough(Product::class, OrderProduct::class);
    }

    public function order_products()
    {
        return $this->hasMany(OrderProduct::class);
    }

    public function orderProducts()
    {
        return $this->hasMany(OrderProduct::class);
    }

    public function spkProducts()
    {
        return $this->hasMany(SpkProduct::class);
    }

    public function spks()
    {
        return $this->hasMany(Spk::class);
    }

    public function hasSpk()
    {
        return $this->spks()->exists();
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function hasInvoice()
    {
        return $this->invoices()->exists();
    }
}
