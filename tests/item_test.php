<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace block_fastnav;

/**
 * Tests for block-scoped link management.
 *
 * @covers \block_fastnav\item
 * @package    block_fastnav
 * @copyright  2026 Ldesign Media
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class item_test extends \advanced_testcase {
    /**
     * A link lookup requires the link to belong to the requested block.
     */
    public function test_lookup_requires_matching_block_instance(): void {
        global $DB;
        $this->resetAfterTest();

        $id = $DB->insert_record('block_fastnav', (object) ['blockinstanceid' => 100]);
        $this->assertSame((int) $id, (new item($id, 100))->get_id());
        $this->assertFalse((new item(0, 100))->exists());

        $this->expectException(\dml_missing_record_exception::class);
        new item($id, 200);
    }

    /**
     * Moving a link keeps other blocks untouched and preserves local ordering.
     */
    public function test_reordering_uses_only_links_in_the_same_block(): void {
        global $DB;
        $this->resetAfterTest();

        $scope = ['blockinstanceid' => 100];
        $firstid = $DB->insert_record('block_fastnav', (object) ($scope + ['sortorder' => 5]));
        $secondid = $DB->insert_record('block_fastnav', (object) ($scope + ['sortorder' => 5]));
        $thirdid = $DB->insert_record('block_fastnav', (object) ($scope + ['sortorder' => 20]));
        $otherid = $DB->insert_record('block_fastnav', (object) ['blockinstanceid' => 200, 'sortorder' => 6]);

        $this->assertSame([$firstid, $secondid, $thirdid], array_keys(item::get_items($scope)));

        $link = new item($secondid, 100);
        $this->assertTrue($link->change_sortorder(1, $scope));
        $this->assertSame([$firstid, $thirdid, $secondid], array_keys(item::get_items($scope)));
        $this->assertFalse($link->change_sortorder(1, $scope));
        $this->assertTrue($link->change_sortorder(-1, $scope));
        $this->assertSame([$firstid, $secondid, $thirdid], array_keys(item::get_items($scope)));
        $this->assertEquals(6, $DB->get_field('block_fastnav', 'sortorder', ['id' => $otherid]));
    }
}
