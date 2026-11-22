<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleTransaction extends Model
{
    protected $fillable = [
        'sale_id',
        'user_id',
        'user_type',
        'action',
        'data'
    ];

    protected $casts = ['data' => 'array'];

    public function sale() { return $this->belongsTo(Sale::class); }
    public function user() { return $this->morphTo(); }

    public static function getStatusName($status)
    {
        $statuses = [
            0 => 'Pending', 1 => 'Confirmed', 2 => 'Hold', 3 => 'Canceled',
            4 => 'Print', 5 => 'Stock out', 6 => 'Packaged', 7 => 'Courier Entry',
            8 => 'On Delivery', 9 => 'Delivered', 10 => 'Partial Delivered',
            11 => 'Return', 12 => 'Return Received', 13 => 'Exchange',
        ];
        return isset($statuses[(int)$status]) ? $statuses[(int)$status] : ('Status ' . (is_scalar($status) ? $status : ''));
    }

    public static function safeString($val)
    {
        if (is_null($val)) return '';
        if (is_array($val) || (is_object($val) && !method_exists($val, '__toString'))) {
            return json_encode($val, JSON_UNESCAPED_UNICODE);
        }
        return trim((string)$val);
    }

    public static function recordCreate(Sale $sale, $user = null, $action = 'Create', $message = null)
    {
        $userName = $user && isset($user->name) ? $user->name : ($user ? 'User #' . $user->id : 'System');
        return self::create([
            'sale_id'   => $sale->id,
            'user_id'   => $user ? $user->id : 1,
            'user_type' => $user ? get_class($user) : User::class,
            'action'    => $action,
            'data'      => ['message' => $message ?: "Sale Created by $userName"],
        ]);
    }

    public static function recordStatusChange(Sale $sale, $oldStatus, $newStatus, $user = null, $reason = null)
    {
        $userName = $user && isset($user->name) ? $user->name : ($user ? 'User #' . $user->id : 'System');
        $old = self::getStatusName($oldStatus);
        $new = self::getStatusName($newStatus);

        $fields = ['status' => ['old' => $old, 'new' => $new]];
        if (!empty($reason)) {
            $fields['status_reason'] = [
                'old' => self::safeString($sale->getOriginal('status_reason')) ?: 'None',
                'new' => self::safeString($reason),
            ];
        }

        return self::create([
            'sale_id'   => $sale->id,
            'user_id'   => $user ? $user->id : 1,
            'user_type' => $user ? get_class($user) : User::class,
            'action'    => 'Status Updated',
            'data'      => [
                'message' => "Status changed by $userName — $old → $new" . ($reason ? " (Reason: $reason)" : ''),
                'changes' => ['fields' => $fields],
            ],
        ]);
    }

    public static function recordUpdate(array $oldSaleData, array $oldSaleItems, Sale $newSale, $user = null, $customMessage = null)
    {
        $userName = $user && isset($user->name) ? $user->name : ($user ? 'User #' . $user->id : 'System');
        $trackable = [
            'customer_name', 'customer_phone', 'customer_address', 'customer_note',
            'staff_note', 'source', 'date', 'status', 'status_reason', 'store_id',
            'courier_id', 'shipping_cost', 'shipping_method', 'discount', 'sub_total',
            'total', 'paid', 'due', 'payment_method', 'assigned_to',
        ];
        $numeric = ['shipping_cost', 'discount', 'sub_total', 'total', 'paid', 'due'];

        $fieldChanges = [];
        foreach ($trackable as $f) {
            $old = isset($oldSaleData[$f]) ? $oldSaleData[$f] : null;
            $new = isset($newSale->{$f}) ? $newSale->{$f} : null;

            if (in_array($f, $numeric)) {
                $oldN = is_numeric($old) ? (float)$old : 0;
                $newN = is_numeric($new) ? (float)$new : 0;
                if (abs($oldN - $newN) > 0.001) {
                    $fieldChanges[$f] = ['old' => number_format($oldN, 2, '.', ''), 'new' => number_format($newN, 2, '.', '')];
                }
            } else {
                $oldS = self::safeString($old);
                $newS = self::safeString($new);
                if ($oldS !== $newS) {
                    $fieldChanges[$f] = self::formatFieldDiff($f, $old, $new, $oldS, $newS);
                }
            }
        }

        $newSaleItems = [];
        if ($newSale->sale_items) {
            foreach ($newSale->sale_items as $i) {
                $newSaleItems[] = [
                    'product_id'      => $i->product_id,
                    'product_name'    => ($i->get_product && $i->get_product->name) ? $i->get_product->name : ('Product #' . $i->product_id),
                    'attribute_names' => method_exists($i, 'getAttributeNames') ? $i->getAttributeNames() : self::safeString($i->attributes),
                    'quantity'        => (int) $i->quantity,
                    'unit_price'      => (float) $i->unit_price,
                ];
            }
        }

        $itemChanges = self::calculateItemChanges($oldSaleItems, $newSaleItems);
        $cleanItems = array_filter($itemChanges);

        $changes = array_filter([
            'fields' => !empty($fieldChanges) ? $fieldChanges : null,
            'items'  => !empty($cleanItems) ? $cleanItems : null,
        ]);

        $message = $customMessage ?: ("Sale Updated by $userName" . (empty($changes) ? ' (No changes)' : ''));

        return self::create([
            'sale_id'   => $newSale->id,
            'user_id'   => $user ? $user->id : 1,
            'user_type' => $user ? get_class($user) : User::class,
            'action'    => 'Update',
            'data'      => array_filter(['message' => $message, 'changes' => $changes ?: null]),
        ]);
    }

    protected static function formatFieldDiff($f, $old, $new, $oldS, $newS)
    {
        switch ($f) {
            case 'status':
                return ['old' => self::getStatusName($old), 'new' => self::getStatusName($new)];
            case 'assigned_to':
                $uO = is_numeric($old) && $old > 0 ? User::find($old) : null;
                $uN = is_numeric($new) && $new > 0 ? User::find($new) : null;
                return ['old' => $uO ? $uO->name : ($oldS ?: 'Unassigned'), 'new' => $uN ? $uN->name : ($newS ?: 'Unassigned')];
            case 'store_id':
                $sO = is_numeric($old) && $old > 0 ? Store::find($old) : null;
                $sN = is_numeric($new) && $new > 0 ? Store::find($new) : null;
                return ['old' => $sO ? $sO->name : ($oldS ?: 'N/A'), 'new' => $sN ? $sN->name : ($newS ?: 'N/A')];
            case 'courier_id':
                $cO = is_numeric($old) && $old > 0 ? Courier::find($old) : null;
                $cN = is_numeric($new) && $new > 0 ? Courier::find($new) : null;
                return ['old' => $cO ? $cO->name : ($oldS ?: 'N/A'), 'new' => $cN ? $cN->name : ($newS ?: 'N/A')];
            default:
                return ['old' => $oldS ?: 'Empty', 'new' => $newS ?: 'Empty'];
        }
    }

    protected static function calculateItemChanges(array $oldItems, array $newItems)
    {
        $oldMap = [];
        foreach ($oldItems as $item) {
            $attr = trim(self::safeString(isset($item['attribute_names']) ? $item['attribute_names'] : ''));
            $pId = isset($item['product_id']) ? $item['product_id'] : '';
            $oldMap[$pId . '__' . $attr] = $item;
        }

        $newMap = [];
        foreach ($newItems as $item) {
            $attr = trim(self::safeString(isset($item['attribute_names']) ? $item['attribute_names'] : ''));
            $pId = isset($item['product_id']) ? $item['product_id'] : '';
            $newMap[$pId . '__' . $attr] = $item;
        }

        $added = [];
        $removed = [];
        $modified = [];

        foreach ($newMap as $k => $new) {
            $name = isset($new['product_name']) ? $new['product_name'] : 'Product';
            $attr = self::safeString(isset($new['attribute_names']) ? $new['attribute_names'] : '');

            if (!isset($oldMap[$k])) {
                $added[] = ['name' => $name, 'attr' => $attr, 'qty' => (int)(isset($new['quantity']) ? $new['quantity'] : 1), 'price' => (float)(isset($new['unit_price']) ? $new['unit_price'] : 0)];
            } else {
                $old = $oldMap[$k];
                $oQ = (int)(isset($old['quantity']) ? $old['quantity'] : 0);
                $nQ = (int)(isset($new['quantity']) ? $new['quantity'] : 0);
                $oP = (float)(isset($old['unit_price']) ? $old['unit_price'] : 0);
                $nP = (float)(isset($new['unit_price']) ? $new['unit_price'] : 0);

                if ($oQ !== $nQ || abs($oP - $nP) > 0.001) {
                    $m = ['name' => $name, 'attr' => $attr];
                    if ($oQ !== $nQ) { $m['old_qty'] = $oQ; $m['new_qty'] = $nQ; }
                    if (abs($oP - $nP) > 0.001) { $m['old_price'] = $oP; $m['new_price'] = $nP; }
                    $modified[] = $m;
                }
            }
        }

        foreach ($oldMap as $k => $old) {
            if (!isset($newMap[$k])) {
                $removed[] = [
                    'name'  => isset($old['product_name']) ? $old['product_name'] : 'Product',
                    'attr'  => self::safeString(isset($old['attribute_names']) ? $old['attribute_names'] : ''),
                    'qty'   => (int)(isset($old['quantity']) ? $old['quantity'] : 1),
                    'price' => (float)(isset($old['unit_price']) ? $old['unit_price'] : 0),
                ];
            }
        }

        return ['added' => $added, 'removed' => $removed, 'modified' => $modified];
    }
}
