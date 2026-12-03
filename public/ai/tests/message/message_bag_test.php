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

declare(strict_types=1);

namespace core_ai\message;

use advanced_testcase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for AI messages and message bags.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(message::class)]
#[CoversClass(message_bag::class)]
final class message_bag_test extends advanced_testcase {
    /**
     * Test the named constructors set the role and content.
     */
    public function test_named_constructors(): void {
        $call = new tool_call('call1', 'get_data', ['id' => 3]);

        $this->assertSame(role::SYSTEM, message::for_system('Be brief.')->role);
        $this->assertSame('Hello', message::of_user('Hello')->content);

        $assistant = message::of_assistant('', $call);
        $this->assertSame(role::ASSISTANT, $assistant->role);
        $this->assertSame([$call], $assistant->toolcalls);

        $tool = message::of_tool($call, '{"value":1}');
        $this->assertSame(role::TOOL, $tool->role);
        $this->assertSame($call, $tool->toolcall);
    }

    /**
     * Test the bag keeps the order and finds the latest message of a role.
     */
    public function test_message_bag(): void {
        $bag = new message_bag(
            message::for_system('Be brief.'),
            message::of_user('First'),
        );
        $bag->add(message::of_assistant('Answer'));
        $bag->add(message::of_user('Second'));

        $this->assertCount(4, $bag);
        $this->assertSame('Second', $bag->get_last_user_text());
        $this->assertSame('Answer', $bag->get_last(role::ASSISTANT)->content);
        $this->assertNull($bag->get_last(role::TOOL));
        $this->assertNull((new message_bag())->get_last_user_text());
    }
}
