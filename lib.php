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

/**
 * Library functions of the block_user_mnet_hosts plugin.
 *
 * @package     block_user_mnet_hosts
 * @author      Edouard Poncelet
 * @author      Valery Fremaux (valery.fremaux@gmail.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL
 * @copyright   2008 Valery Fremaux
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * This function is not implemented in this plugin, but is needed to mark
 * the vf documentation custom volume availability.
 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
 */
function block_user_mnet_hosts_supports_feature($feature) {
    assert(1);
}
