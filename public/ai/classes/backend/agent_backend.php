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

namespace core_ai\backend;

use core_ai\agent_request;
use core_ai\agent_response;
use core_ai\aimodel\model_definition;

/**
 * Execution backend that runs agent requests against a model.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface agent_backend {
    /**
     * Run a request with a model.
     *
     * Service failures must be returned as an unsuccessful response, so the caller can try the next provider.
     *
     * @param agent_request $request
     * @param model_definition $model
     * @return agent_response
     */
    public function run(agent_request $request, model_definition $model): agent_response;
}
