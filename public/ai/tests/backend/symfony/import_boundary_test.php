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
use FilesystemIterator;
use PHPUnit\Framework\Attributes\CoversNothing;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Enforces that only the Symfony bridge uses Symfony AI classes.
 *
 * @package    core_ai
 * @copyright  2026 Tasio Bertomeu Gomez <tasio.bertomeu@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class import_boundary_test extends advanced_testcase {
    /** @var string[] Paths, relative to dirroot, allowed to use Symfony AI classes. */
    private const ALLOWED_PATHS = [
        'ai/classes/backend/symfony/',
        'ai/tests/backend/symfony/',
    ];

    /**
     * Test no code outside the bridge references the Symfony AI namespace.
     */
    public function test_symfony_ai_is_only_used_by_the_bridge(): void {
        global $CFG;

        $dirroot = str_replace('\\', '/', realpath($CFG->dirroot)) . '/';
        $thirdparty = $this->get_third_party_library_paths();
        $directories = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($dirroot, FilesystemIterator::SKIP_DOTS),
            function(SplFileInfo $file) use ($thirdparty): bool {
                if (!$file->isDir()) {
                    return true;
                }
                if (in_array($file->getFilename(), ['.git', 'node_modules', 'vendor'])) {
                    return false;
                }
                $path = str_replace('\\', '/', $file->getPathname());
                foreach ($thirdparty as $librarypath) {
                    if ($path === $librarypath || str_starts_with($path, $librarypath . '/')) {
                        return false;
                    }
                }
                return true;
            },
        );

        $violations = [];
        foreach (new RecursiveIteratorIterator($directories) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $path = substr(str_replace('\\', '/', $file->getPathname()), strlen($dirroot));
            foreach (self::ALLOWED_PATHS as $allowed) {
                if (str_starts_with($path, $allowed)) {
                    continue 2;
                }
            }
            $content = file_get_contents($file->getPathname());
            if (str_contains($content, 'Symfony') && preg_match('/Symfony(\\\\){1,2}AI(\\\\){1,2}/', $content)) {
                $violations[] = $path;
            }
        }

        $this->assertSame([], $violations, 'Only core_ai\\backend\\symfony may use Symfony AI classes.');
    }

    /**
     * Returns the absolute paths of libraries declared in the core third-party libraries manifest.
     *
     * @return string[]
     */
    private function get_third_party_library_paths(): array {
        global $CFG;

        $manifest = $CFG->libdir . '/thirdpartylibs.xml';
        $libraries = simplexml_load_file($manifest);
        if ($libraries === false) {
            return [];
        }

        $paths = [];
        foreach ($libraries->library as $library) {
            $path = realpath(dirname($manifest) . '/' . $library->location);
            if ($path !== false) {
                $paths[] = str_replace('\\', '/', $path);
            }
        }

        return $paths;
    }
}
