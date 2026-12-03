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

use Closure;
use core\exception\coding_exception;
use core_ai\aimodel\model_capability;
use core_ai\aimodel\model_definition;
use Symfony\AI\Platform\Capability;
use Symfony\AI\Platform\Model;
use Symfony\AI\Platform\PlatformInterface;

/**
 * Builds Symfony AI platforms and models from Moodle model definitions.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class model_adapter {
    /** @var array<string, Closure> Platform factories keyed by provider family. */
    private array $platformfactories = [];

    /**
     * Register the platform factory for a provider family.
     *
     * The factory receives the model definition and this adapter, and returns a Symfony platform.
     *
     * @param string $family
     * @param Closure $factory
     */
    public function add_platform_factory(string $family, Closure $factory): void {
        $this->platformfactories[$family] = $factory;
    }

    /**
     * Build the Symfony platform for a model.
     *
     * @param model_definition $model
     * @return PlatformInterface
     */
    public function to_symfony_platform(model_definition $model): PlatformInterface {
        if (!isset($this->platformfactories[$model->family])) {
            throw new coding_exception("No AI platform available for the provider family: {$model->family}");
        }
        return ($this->platformfactories[$model->family])($model, $this);
    }

    /**
     * Build the Symfony model for a model definition.
     *
     * @param model_definition $model
     * @return Model
     */
    public function to_symfony_model(model_definition $model): Model {
        return new Model(
            $model->modelname,
            array_map(
                fn(model_capability $capability): Capability => $this->to_symfony_capability($capability),
                $model->capabilities,
            ),
            $model->options,
        );
    }

    /**
     * Map a Moodle model capability to the Symfony capability.
     *
     * @param model_capability $capability
     * @return Capability
     */
    public function to_symfony_capability(model_capability $capability): Capability {
        return match ($capability) {
            model_capability::OUTPUT_TEXT => Capability::OUTPUT_TEXT,
            model_capability::OUTPUT_IMAGE => Capability::OUTPUT_IMAGE,
            model_capability::TOOL_CALLING => Capability::TOOL_CALLING,
        };
    }
}
