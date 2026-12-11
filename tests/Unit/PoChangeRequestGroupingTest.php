<?php

namespace Tests\Unit;

use App\Models\PoChangeRequest;
use App\Models\PoChangeRequestDetail;
use Tests\TestCase;

class PoChangeRequestGroupingTest extends TestCase
{
    private function detail(int $id, string $field, ?string $value, ?int $itemId = null, ?string $groupKey = null): PoChangeRequestDetail
    {
        $detail = new PoChangeRequestDetail();
        $detail->forceFill([
            'id' => $id,
            'scope' => 'item',
            'item_id' => $itemId,
            'group_key' => $groupKey,
            'field_name' => $field,
            'new_value' => $value,
        ]);

        return $detail;
    }

    private function changeRequestWith(array $details): PoChangeRequest
    {
        $cr = new PoChangeRequest();
        $cr->setRelation('details', collect($details));

        return $cr;
    }

    public function test_legacy_new_items_sharing_the_same_second_are_not_collapsed(): void
    {
        // Tiga item baru tersimpan berurutan tanpa group_key (kasus PO 685).
        $cr = $this->changeRequestWith([
            $this->detail(1, 'product_id', '607'),
            $this->detail(2, 'qty', '4'),
            $this->detail(3, 'price_per_qty', '11250'),
            $this->detail(4, 'product_id', '608'),
            $this->detail(5, 'qty', '3'),
            $this->detail(6, 'price_per_qty', '0'),
            $this->detail(7, 'product_id', '616'),
            $this->detail(8, 'qty', '4'),
            $this->detail(9, 'price_per_qty', '11250'),
            // Detail item lama tidak boleh ikut terhitung sebagai item baru.
            $this->detail(10, 'qty', '9', itemId: 1442),
        ]);

        $groups = $cr->groupedNewItems();

        $this->assertCount(3, $groups);
        $this->assertSame('607', $groups[0]['product_id']);
        $this->assertSame('4', $groups[0]['qty']);
        $this->assertSame('608', $groups[1]['product_id']);
        $this->assertSame('616', $groups[2]['product_id']);
        $this->assertSame('11250', $groups[2]['price_per_qty']);
    }

    public function test_new_items_are_grouped_by_group_key(): void
    {
        $cr = $this->changeRequestWith([
            $this->detail(1, 'product_id', '607', groupKey: 'new_a'),
            $this->detail(2, 'product_id', '608', groupKey: 'new_b'),
            $this->detail(3, 'qty', '4', groupKey: 'new_a'),
            $this->detail(4, 'qty', '3', groupKey: 'new_b'),
        ]);

        $groups = $cr->groupedNewItems();

        $this->assertCount(2, $groups);
        $this->assertSame(['product_id' => '607', 'qty' => '4'], $groups[0]);
        $this->assertSame(['product_id' => '608', 'qty' => '3'], $groups[1]);
    }
}
