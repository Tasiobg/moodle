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

namespace core_ai\aimodel;

use advanced_testcase;
use core\exception\coding_exception;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for AI model definitions.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(model_definition::class)]
final class model_definition_test extends advanced_testcase {
    /**
     * Test a definition reports the capabilities it supports.
     */
    public function test_supports(): void {
        $model = new model_definition('gpt-test', 'openai', [model_capability::OUTPUT_TEXT]);

        $this->assertTrue($model->supports(model_capability::OUTPUT_TEXT));
        $this->assertFalse($model->supports(model_capability::TOOL_CALLING));
    }

    /**
     * Test invalid capabilities are rejected.
     */
    public function test_invalid_capability(): void {
        $this->expectException(coding_exception::class);
        new model_definition('gpt-test', 'openai', ['output-text']);
    }

    /**
     * Test an empty model name is rejected.
     */
    public function test_empty_model_name(): void {
        $this->expectException(coding_exception::class);
        new model_definition(' ', 'openai', [model_capability::OUTPUT_TEXT]);
    }
}
