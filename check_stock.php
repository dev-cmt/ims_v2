<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

App\Models\Product::where('id', 47)->update(['parent_id' => 38]);
$item = App\Models\Product::with([
        'get_product_attributes',
        'get_category',
        'children.get_product_attributes',
        'children.get_category',
        'children.purchaseItems',
    ])
    ->withSum('purchaseItems', 'quantity')
    ->find(38);

$hasChildren = ($item->children && $item->children->count() > 0);
$isVariant   = (bool) $item->has_variant;
$isGroup     = $hasChildren;

$parentStock = $item->has_variant
    ? (int) $item->get_product_attributes->sum('purchase_stock')
    : (int) $item->purchase_items_sum_quantity;

$childrenStock = $item->children->reduce(function($carry, $child) {
    if ($child->has_variant && $child->get_product_attributes->count()) {
        return $carry + (int) $child->get_product_attributes->sum('purchase_stock');
    }
    return $carry + (int) $child->purchaseItems->sum('quantity');
}, 0);

$groupStock = $parentStock + $childrenStock;

echo "Product 38 in Product List:\n";
echo "Name: {$item->name}\n";
echo "isGroup: " . ($isGroup ? 'YES' : 'NO') . "\n";
echo "Children Count: " . $item->children->count() . "\n";
echo "Parent Stock: {$parentStock}\n";
echo "Children Stock: {$childrenStock}\n";
echo "Total Group Stock Displayed: {$groupStock}\n";

foreach ($item->children as $child) {
    $cStock = ($child->has_variant && $child->get_product_attributes->count())
        ? (int) $child->get_product_attributes->sum('purchase_stock')
        : (int) $child->purchaseItems->sum('quantity');
    echo "  -> Child ID: {$child->id} | {$child->name} | Stock: {$cStock}\n";
}
exit;






echo "Products matching '{$search}':\n";
foreach ($products as $p) {
    $parentStock = $p->has_variant
        ? (int) $p->get_product_attributes->sum('purchase_stock')
        : (int) $p->purchaseItems->sum('quantity');

    $childrenStock = $p->children->reduce(function($carry, $child) {
        if ($child->has_variant && $child->get_product_attributes->count()) {
            return $carry + (int) $child->get_product_attributes->sum('purchase_stock');
        }
        return $carry + (int) $child->purchaseItems->sum('quantity');
    }, 0);

    $isGroup = $p->children->count() > 0;
    $totalStock = $isGroup ? ($parentStock + $childrenStock) : ($p->has_variant ? $parentStock : (int)$p->purchaseItems->sum('quantity'));

    echo "--------------------------------------------------------\n";
    echo "ID: {$p->id} | Name: {$p->name}\n";
    echo "Parent ID: " . var_export($p->parent_id, true) . " | SKU: {$p->sku} | Code: {$p->product_code}\n";
    echo "Has Variant: {$p->has_variant} | Children Count: " . $p->children->count() . "\n";
    echo "Own Stock: {$parentStock} | Children Stock: {$childrenStock} | Displayed Group Stock: {$totalStock}\n";
    if ($isGroup) {
        foreach ($p->children as $c) {
            $cStock = $c->has_variant ? (int) $c->get_product_attributes->sum('purchase_stock') : (int) $c->purchaseItems->sum('quantity');
            echo "   -> Child ID: {$c->id} | {$c->name} | Stock: {$cStock}\n";
        }
    }
}













