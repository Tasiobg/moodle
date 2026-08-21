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

namespace core_ai\aiactions;

use aiplacement_editor\tests\aiactions\custom_action;
use core_ai\aiactions\responses\response_base;
use core_ai\aiactions\responses\response_generate_text;
use core_ai\aiactions;
use ReflectionClass;

/**
 * Test response_base action methods.
 *
 * @package    core_ai
 * @copyright  2024 Matt Porritt <matt.porritt@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\core_ai\aiactions\base::class)]
final class base_test extends \advanced_testcase {
    /**
     * Reset the string manager so mocked strings from one test do not leak into the next.
     */
    public function tearDown(): void {
        parent::tearDown();

        get_string_manager(true);
    }

    /**
     * Test get_basename.
     */
    public function test_get_basename(): void {
        $basename = aiactions\generate_text::get_basename();
        $this->assertEquals('generate_text', $basename);
    }

    /**
     * Test that action strings resolve against the action's own language component.
     *
     * @param string $actionclass
     * @param string $component
     * @param string $stringid
     * @param bool $hasinstruction
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('action_strings_provider')]
    public function test_action_strings_resolve_against_language_component(
        string $actionclass,
        string $component,
        string $stringid,
        bool $hasinstruction,
    ): void {
        $stringmanager = $this->get_mocked_string_manager();
        $stringmanager->mock_string($stringid, $component, 'Action name');
        $stringmanager->mock_string("{$stringid}_desc", $component, 'Action description');

        $this->assertSame($component, $actionclass::get_language_component());
        $this->assertSame($stringid, $actionclass::get_help_string_id());
        $this->assertSame('Action name', $actionclass::get_name());
        $this->assertSame('Action description', $actionclass::get_description());

        // The instruction string is optional and only returned when the component defines it.
        $expectedinstruction = $hasinstruction ? get_string("{$stringid}_instruction", $component) : '';
        $this->assertSame($expectedinstruction, $actionclass::get_system_instruction());
    }

    /**
     * Data provider for {@see test_action_strings_resolve_against_language_component}.
     *
     * @return \Generator
     */
    public static function action_strings_provider(): \Generator {
        yield 'core action' => [
            'actionclass' => aiactions\generate_text::class,
            'component' => 'core_ai',
            'stringid' => 'action_generate_text',
            'hasinstruction' => true,
        ];
        yield 'plugin action' => [
            'actionclass' => custom_action::class,
            'component' => 'aiplacement_editor',
            'stringid' => 'action_custom_action',
            'hasinstruction' => false,
        ];
    }

    /**
     * Test get_name.
     */
    public function test_get_name(): void {
        $this->assertEquals(
            get_string('action_generate_text', 'core_ai'),
            aiactions\generate_text::get_name()
        );
    }

    /**
     * Test get_name_for_class.
     */
    public function test_get_name_for_class(): void {
        $this->assertEquals(
            get_string('action_generate_text', 'core_ai'),
            base::get_name_for_class(aiactions\generate_text::class),
        );
        $this->assertEquals('legacy_action', base::get_name_for_class('legacy_action'));
        $this->assertEquals(
            'unavailable_plugin\\aiactions\\custom_action',
            base::get_name_for_class('unavailable_plugin\\aiactions\\custom_action'),
        );
        $this->assertEquals(\stdClass::class, base::get_name_for_class(\stdClass::class));
    }

    /**
     * Test get_description.
     */
    public function test_get_description(): void {
        $this->assertEquals(
            get_string('action_generate_text_desc', 'core_ai'),
            aiactions\generate_text::get_description()
        );
    }

    /**
     * Test that static overrides are honoured from base class methods.
     */
    public function test_static_overrides_are_honoured(): void {
        $action = new class (1) extends base {
            /**
             * Return the generate_text basename to exercise static method overriding.
             *
             * @return string
             */
            public static function get_basename(): string {
                return 'generate_text';
            }

            /**
             * Store the response.
             *
             * @param response_base $response
             * @return int
             */
            public function store(response_base $response): int {
                return 0;
            }
        };

        $actionclass = $action::class;

        $this->assertSame(get_string('action_generate_text', 'core_ai'), $actionclass::get_name());
        $this->assertSame(get_string('action_generate_text_desc', 'core_ai'), $actionclass::get_description());
        $this->assertSame(get_string('action_generate_text_instruction', 'core_ai'), $actionclass::get_system_instruction());
        $this->assertSame(response_generate_text::class, $actionclass::get_response_classname());
    }

    /**
     * Test that every action class implements a constructor.
     */
    public function test_constructor(): void {
        $classes = [];

        $contextid = 1;
        // Create an anonymous class that extends the base class.
        $base = new class($contextid) extends \core_ai\aiactions\base {
            /**
             * Store the response.
             * @param response_base $response
             * @return int
             */
            public function store(response_base $response): int {
                return 0;
            }
        };

        $reflection = new ReflectionClass($base); // Create a ReflectionClass for the anonymous class.

        // Use the location of the base class to get the AI action classes.
        $filepath = $reflection->getParentClass()->getFileName();
        $directory = dirname($filepath);
        $files = scandir($directory);

        foreach ($files as $file) {
            if (!str_ends_with($file, '.php')) {
                continue;
            }

            $classname = 'core_ai\\aiactions\\' . str_replace('.php', '', $file);
            if (!is_a($classname, base::class, true)) {
                continue;
            }

            $classes[] = $classname;
        }

        // Ensure that some classes were found.
        $this->assertNotEmpty($classes, 'No classes were found for testing.');

        // For each action class, check that they have a constructor.
        foreach ($classes as $class) {
            $reflection = new ReflectionClass($class);
            $constructor = $reflection->getConstructor();
            $this->assertNotNull($constructor, 'Class ' . $class . ' does not have a constructor.');
        }
    }

}
