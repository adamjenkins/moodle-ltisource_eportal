<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace ltisource_eportal;

/**
 * Read-only value object: organisation codes of a category or resolved for a context
 * (RELATIONS.md §1.3, §1.4).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class org_codes {
    /**
     * Constructor.
     *
     * @param string|null $schoolcode 文科省学校コード
     * @param string|null $municipalitycode 全国地方公共団体コード
     * @param string|null $prefecturecode 都道府県コード
     * @param string|null $boardcode 文科省 教育委員会コード
     * @param string|null $name school name
     * @param int|null $categoryid the category that supplied the row; null = site default only
     */
    public function __construct(
        /** @var string|null 文科省学校コード */
        public readonly ?string $schoolcode,
        /** @var string|null 全国地方公共団体コード */
        public readonly ?string $municipalitycode,
        /** @var string|null 都道府県コード */
        public readonly ?string $prefecturecode,
        /** @var string|null 文科省 教育委員会コード */
        public readonly ?string $boardcode,
        /** @var string|null school name */
        public readonly ?string $name,
        /** @var int|null the category that supplied the row; null = site default only */
        public readonly ?int $categoryid,
    ) {
    }
}
