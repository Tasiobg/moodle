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

use core\exception\coding_exception;

/**
 * Backend-independent description of an AI model.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class model_definition {
    /**
     * Constructor.
     *
     * @param string $modelname The model identifier used by the AI service.
     * @param string $family The provider family used by the backend to build the platform.
     * @param model_capability[] $capabilities The capabilities supported by the model.
     * @param array $options Default model options, such as the temperature.
     * @param array $config Connection settings for the backend, such as credentials and endpoints.
     */
    public function __construct(
        /** @var string The model identifier used by the AI service. */
        public readonly string $modelname,
        /** @var string The provider family used by the backend to build the platform. */
        public readonly string $family,
        /** @var model_capability[] The capabilities supported by the model. */
        public readonly array $capabilities,
        /** @var array Default model options. */
        public readonly array $options = [],
        /** @var array Connection settings for the backend. */
        #[\SensitiveParameter]
        public readonly array $config = [],
    ) {
        if (trim($modelname) === '' || trim($family) === '') {
            throw new coding_exception('A model definition requires a model name and a provider family.');
        }
        foreach ($capabilities as $capability) {
            if (!$capability instanceof model_capability) {
                throw new coding_exception("Invalid capability in the definition of model {$modelname}.");
            }
        }
    }

    /**
     * Check whether the model supports a capability.
     *
     * @param model_capability $capability
     * @return bool
     */
    public function supports(model_capability $capability): bool {
        return in_array($capability, $this->capabilities, true);
    }
}
