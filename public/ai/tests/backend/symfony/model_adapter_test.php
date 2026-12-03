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

namespace core_ai\backend\symfony;

use advanced_testcase;
use core\exception\coding_exception;
use core_ai\aimodel\model_capability;
use core_ai\aimodel\model_definition;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\AI\Platform\Capability;
use Symfony\AI\Platform\Test\MockPlatformFactory;

/**
 * Tests for the Symfony model adapter.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(model_adapter::class)]
final class model_adapter_test extends advanced_testcase {
    /**
     * Test every Moodle model capability maps to the Symfony capability with the same value.
     */
    public function test_capability_mapping(): void {
        $adapter = new model_adapter();

        foreach (model_capability::cases() as $capability) {
            $this->assertSame($capability->value, $adapter->to_symfony_capability($capability)->value);
        }
        $this->assertSame(Capability::TOOL_CALLING, $adapter->to_symfony_capability(model_capability::TOOL_CALLING));
    }

    /**
     * Test the Symfony model keeps the name, capabilities and options.
     */
    public function test_to_symfony_model(): void {
        $definition = new model_definition(
            modelname: 'gpt-test',
            family: 'openai',
            capabilities: [model_capability::OUTPUT_TEXT, model_capability::TOOL_CALLING],
            options: ['temperature' => 0.2],
        );

        $model = (new model_adapter())->to_symfony_model($definition);

        $this->assertSame('gpt-test', $model->getName());
        $this->assertSame([Capability::OUTPUT_TEXT, Capability::TOOL_CALLING], $model->getCapabilities());
        $this->assertSame(['temperature' => 0.2], $model->getOptions());
    }

    /**
     * Test the platform comes from the factory registered for the model family.
     */
    public function test_to_symfony_platform(): void {
        $definition = new model_definition('gpt-test', 'mock', [model_capability::OUTPUT_TEXT]);
        $platform = MockPlatformFactory::createPlatform('Answer');
        $adapter = new model_adapter();
        $adapter->add_platform_factory('mock', fn(model_definition $model): object => $platform);

        $this->assertSame($platform, $adapter->to_symfony_platform($definition));

        $this->expectException(coding_exception::class);
        $adapter->to_symfony_platform(new model_definition('gpt-test', 'unknown', [model_capability::OUTPUT_TEXT]));
    }
}
