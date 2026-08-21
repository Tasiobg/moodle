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

namespace core_ai\aiactions;

use aiprovider_openai\provider as openai_provider;
use core\di;
use core\exception\coding_exception;
use core\hook\manager as hook_manager;
use core_ai\aimodel\model_capability;
use core_ai\tests\aiactions\fixtures\featureless_action;
use core_ai\tests\aiactions\fixtures\hook_registered_action;
use core_ai\tests\aiactions\fixtures\invalid_capability_action;
use core_ai\tests\aiactions\fixtures\multi_capability_action;
use core_ai\tests\aiactions\fixtures\text_feature_action;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

/**
 * Tests for supported action registry.
 *
 * @package    core_ai
 * @copyright  2026, Aleti Vinod Kumar <vinod.aleti@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(supported_actions::class)]
final class supported_actions_test extends \advanced_testcase {
    /**
     * Test core registry contents.
     */
    public function test_default_core_actions_are_registered(): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));

        $this->assertSame([
            explain_text::class,
            generate_image::class,
            generate_text::class,
            summarise_text::class,
        ], $registry->get_actions_from_model_capabilities([
            model_capability::OUTPUT_TEXT,
            model_capability::OUTPUT_IMAGE,
        ]));
    }

    /**
     * Test add_action registers a valid AI action.
     */
    public function test_add_action_registers_valid_ai_action(): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));

        $registry->add_action(text_feature_action::class);

        $this->assertContains(
            text_feature_action::class,
            $registry->get_actions_from_model_capabilities([model_capability::OUTPUT_TEXT]),
        );
    }

    /**
     * Test add_action ignores actions that are already registered.
     */
    public function test_add_action_ignores_duplicates(): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));

        $registry->add_action(generate_text::class);
        $registry->add_action(text_feature_action::class);
        $registry->add_action(text_feature_action::class);

        $this->assertSame([
            explain_text::class,
            generate_text::class,
            summarise_text::class,
            text_feature_action::class,
        ], $registry->get_actions_from_model_capabilities([model_capability::OUTPUT_TEXT]));
    }

    /**
     * Test add_action rejects non AI action classes.
     */
    public function test_add_action_rejects_non_ai_action(): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));

        $this->expectException(coding_exception::class);
        $this->expectExceptionMessage('Unsupported AI action class: stdClass');

        $registry->add_action(stdClass::class);
    }

    /**
     * Test add_action rejects invalid required capabilities.
     */
    public function test_add_action_rejects_invalid_capabilities(): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));

        $this->expectException(coding_exception::class);
        $this->expectExceptionMessage('Invalid capability returned by ' . invalid_capability_action::class);

        $registry->add_action(invalid_capability_action::class);
    }

    /**
     * Test text capability filtering.
     */
    public function test_get_actions_from_model_capabilities_for_text(): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));

        $this->assertSame([
            explain_text::class,
            generate_text::class,
            summarise_text::class,
        ], $registry->get_actions_from_model_capabilities([
            model_capability::OUTPUT_TEXT,
        ]));
    }

    /**
     * Test image capability filtering.
     */
    public function test_get_actions_from_model_capabilities_for_image(): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));

        $this->assertSame([
            generate_image::class,
        ], $registry->get_actions_from_model_capabilities([
            model_capability::OUTPUT_IMAGE,
        ]));
    }

    /**
     * Test multi-capability actions require all capabilities.
     */
    public function test_get_actions_from_model_capabilities_requires_all_capabilities(): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));
        $registry->add_action(multi_capability_action::class);

        $this->assertNotContains(
            multi_capability_action::class,
            $registry->get_actions_from_model_capabilities([model_capability::OUTPUT_TEXT]),
        );
        $this->assertContains(
            multi_capability_action::class,
            $registry->get_actions_from_model_capabilities([model_capability::OUTPUT_TEXT, model_capability::OUTPUT_IMAGE]),
        );
    }

    /**
     * Test empty capability list.
     */
    public function test_get_actions_from_model_capabilities_with_empty_capability_list(): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));

        $this->assertSame([], $registry->get_actions_from_model_capabilities([]));
    }

    /**
     * Data provider for test_get_actions_from_model_capabilities_with_no_matches.
     *
     * @return \Generator
     */
    public static function no_matching_actions_provider(): \Generator {
        yield 'action without capabilities for text' => [featureless_action::class, [model_capability::OUTPUT_TEXT]];
        yield 'action without capabilities for image' => [featureless_action::class, [model_capability::OUTPUT_IMAGE]];
        yield 'action without capabilities for text and image' => [
            featureless_action::class,
            [model_capability::OUTPUT_TEXT, model_capability::OUTPUT_IMAGE],
        ];
        yield 'text action for image' => [text_feature_action::class, [model_capability::OUTPUT_IMAGE]];
        yield 'text action for tool calling' => [text_feature_action::class, [model_capability::TOOL_CALLING]];
    }

    /**
     * Test actions are not returned when the model capabilities do not match.
     *
     * @param string $action The action class name.
     * @param model_capability[] $modelcapabilities The model capabilities.
     */
    #[DataProvider('no_matching_actions_provider')]
    public function test_get_actions_from_model_capabilities_with_no_matches(string $action, array $modelcapabilities): void {
        $registry = new supported_actions(hook_manager::phpunit_get_instance([]));

        $registry->add_action($action);

        $this->assertNotContains($action, $registry->get_actions_from_model_capabilities($modelcapabilities));
    }

    /**
     * Test hook registration.
     */
    public function test_hook_registration_can_add_actions(): void {
        require_once(__DIR__ . '/../fixtures/hook/fakeplugins/aihooktest/classes/hook_callbacks.php');
        di::set(hook_manager::class, hook_manager::phpunit_get_instance([
            'fake_aihooktest' => __DIR__ . '/../fixtures/hook/fakeplugins/aihooktest/db/hooks.php',
        ]));
        $registry = new supported_actions(di::get(hook_manager::class));
        di::set(supported_actions::class, $registry);

        $this->assertContains(
            hook_registered_action::class,
            $registry->get_actions_from_model_capabilities([model_capability::OUTPUT_TEXT]),
        );
        $this->assertContains(hook_registered_action::class, openai_provider::get_action_list());
    }
}
