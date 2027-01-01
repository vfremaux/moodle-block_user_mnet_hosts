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
 * Main class of the block_user_mnet_hosts plugin.
 *
 * @package     block_user_mnet_hosts
 * @author      Edouard Poncelet
 * @author      Valery Fremaux (valery.fremaux@gmail.com)
 * @copyright   2008 Valery Fremaux
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

require_once($CFG->dirroot.'/blocks/user_mnet_hosts/locallib.php');

/**
 * Block user mnet hosts class.
 */
class block_user_mnet_hosts extends block_list {
    /**
     * Standard initialization.
     */
    public function init() {
        $this->title = get_string('user_mnet_hosts', 'block_user_mnet_hosts');
    }

    /**
     * Tells if the block has global settings.
     * @return bool
     */
    public function has_config() {
        return true;
    }

    /**
     * Where the block can be added.
     * @return array
     */
    public function applicable_formats() {
        return ['all' => true, 'mod' => false, 'tag' => false, 'my' => true];
    }

    /**
     * Block content.
     * @return mixed
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     */
    public function get_content() {
        global $USER, $OUTPUT, $SESSION, $COURSE;

        $config = get_config('block_user_mnet_hosts');
        $maxhosts = 0;

        if (empty($config->displaylimit)) {
            set_config('displaylimit', 40, 'block_user_mnet_hosts');
        }

        // Only for logged in users!
        if (!isloggedin() || isguestuser()) {
            return false;
        }

        // Impeach local administrator to roam elsewhere.
        if (($USER->username == 'admin') && ($USER->auth == 'manual') && empty($config->localadminoverride)) {
            $this->content = new StdClass();
            $helpicon = ' '.$OUTPUT->help_icon('errorlocaladminconstrainted', 'block_user_mnet_hosts');
            $this->content->footer = $OUTPUT->notification(get_string(
                'errorlocaladminconstrainted',
                'block_user_mnet_hosts'
            ).$helpicon);
            return $this->content;
        }

        if (!is_enabled_auth('multimnet') && !is_enabled_auth('mnet')) {
            // No need to query anything remote related.
            $this->content = new StdClass();
            $this->content->footer = $OUTPUT->notification(get_string('errormnetauthdisabled', 'block_user_mnet_hosts'));
            return $this->content;
        }

        $systemcontext = context_system::instance();

        // Check for outgoing roaming permission first.
        if (!has_capability('moodle/site:mnetlogintoremote', $systemcontext, null, false)) {
            if (has_capability('moodle/site:config', $systemcontext)) {
                $this->content = new StdClass();
                $this->content->footer = get_string('errornocapacitytologremote', 'block_user_mnet_hosts');
            }
            return '';
        }

        if ($this->content !== null) {
            return $this->content;
        }

        $hosts = user_mnet_hosts_get_hosts();
        $mnetaccesses = user_mnet_hosts_get_access_fields();

        $this->content = new StdClass();
        $this->content->items = [];
        $this->content->icons = [];
        $this->content->footer = '';

        $visiblehosts = [];
        if ($hosts) {
            foreach ($hosts as $hostid => $host) {
                // Implement user access filtering.
                $hostaccesskey = strtolower(user_mnet_hosts_make_accesskey($host->wwwroot, false));
                $hostkey = str_replace('access', '', $hostaccesskey);

                if ($host->application == 'moodle' || empty($config->maharapassthru)) {
                    if (
                        !empty($mnetaccesses[$hostkey]) ||
                            has_capability('block/user_mnet_hosts:accessall', context_system::instance())
                    ) {
                        $visiblehosts[$hostid] = $host;
                    }
                }
            }

            $maxhosts = count($visiblehosts);
            $i = 0;
            $j = 0;

            foreach ($visiblehosts as $host) {
                $i++;
                if ($maxhosts > $config->displaylimit) {
                    $SESSION->umhfilter = optional_param('umhfilter', @$SESSION->umhfilter, PARAM_TEXT);

                    if (!empty($SESSION->umhfilter)) {
                        if (!preg_match('/'.preg_quote($SESSION->umhfilter).'/i', $host->name)) {
                            continue;
                        }
                    }
                }

                // Loop control : i all hosts / j visible only.
                $j++;
                if (($maxhosts > $config->displaylimit) && ($j >= $config->displaylimit)) {
                    if ($i < $maxhosts) {
                        $this->content->icons[] = '';
                        $this->content->items[] = get_string('usefiltertoreduce', 'block_user_mnet_hosts');
                    }
                    break;
                }

                $icon = $OUTPUT->pix_icon('/i/'.$host->application.'_host', get_string('server', 'block_mnet_hosts'));

                $this->content->icons[] = $icon;

                $cleanname = preg_replace('/^https?:\/\//', '', $host->name);
                $cleanname = str_replace(': Se connecter sur le site', '', $cleanname); // Special.
                $cleanname = str_replace('.', '', $cleanname);
                $target = '';
                if ($config->newwindow) {
                    $target = ' target="_blank" ';
                }

                if ($host->id == $USER->mnethostid) {
                    $jumpurl = $host->wwwroot;
                } else {
                    if (is_enabled_auth('multimnet')) {
                        $jumpurl = new moodle_url('/auth/multimnet/jump.php', ['hostid' => $host->id]);
                    } else {
                        $jumpurl = new moodle_url('/auth/mnet/jump.php', ['hostid' => $host->id]);
                    }
                }

                $this->content->items[] = '<a title="'.s($host->name).'" href="'.$jumpurl.'" '.$target.'>'.$cleanname.'</a>';
            }
        } else {
            $this->content->footer = $OUTPUT->notification(get_string('nohostsforyou', 'block_user_mnet_hosts'));
        }

        if ($maxhosts > $config->displaylimit) {
            $footer = '<form name="umhfilterform" action="#">';
            $footer .= '<input type="hidden" name="id" value="'.$COURSE->id.'" />';
            $footer .= '<input class="form-minify" type="text" name="umhfilter" value="'.(@$SESSION->umhfilter).'" />';
            $filterstr = get_string('filter', 'block_user_mnet_hosts');
            $footer .= '<input class="form-minify" type="submit" name="go" value="'.$filterstr.'" />';
            $footer .= '</form>';
            $this->content->footer = $footer;
        }
        return $this->content;
    }

    /**
     * checks locally if an incoming user has remote provision to come in
     * Call needs to be hooked on "login" access (and mnet landing) to
     * avoid back door effect.
     * Called by : the landing node
     * Checked in : the local node
     * @param $remoteuser : structure containing username, userremoteroot identity
     * @param $fromwwwroot : remote caller identity
     *
     * TODO : implement this security check.
     * Register it
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function remote_user_mnet_check($remoteuser, $fromwwwwroot) {
    }
}
