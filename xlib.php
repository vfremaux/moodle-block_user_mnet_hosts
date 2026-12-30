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
 * XLIB contains interface function for peer moodle components
 *
 * @package block_user_mnet_hosts
 * @author Valery Fremaux
 *
 * @copyright   2008 Valery Fremaux
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

require_once($CFG->dirroot.'/blocks/user_mnet_hosts/locallib.php');

/** Some members of the group have access to the host, but not all. */
define('USER_MNET_HOSTS_GROUP_PARTIAL', 0);

/** No member of the group has access to the host. */
define('USER_MNET_HOSTS_GROUP_NONE', 1);

/** All the members of the group have access to the host. */
define('USER_MNET_HOSTS_GROUP_ALL', 2);

/**
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
function user_mnet_hosts_get_accesskey($wwwroot, $full = false) {
    return user_mnet_hosts_make_accesskey($wwwroot, $full);
}

// Wrappers from older versions.
/**
 * User mnet host add access.
 * @param object $user
 * @param mixed $wwwroot
 * @return mixed
 */
function user_mnet_host_add_access($user, $wwwroot) {
    return user_mnet_hosts_add_access($user, $wwwroot);
}

/**
 * User mnet host remove access.
 * @param object $user
 * @param mixed $wwwroot
 * @return mixed
 */
function user_mnet_host_remove_access($user, $wwwroot) {
    return user_mnet_hosts_remove_access($user, $wwwroot);
}

/**
 * User mnet host read access.
 * @param object $user
 * @param mixed $wwwroot
 * @return mixed
 */
function user_mnet_host_read_access($user, $wwwroot) {
    return user_mnet_hosts_read_access($user, $wwwroot);
}

/**
 * grants a user access to a platform in his profile customized data.
 * Note that this operation should ONLY be perfomed on a host where the
 * user has his master account record (i.e. not MNET).
 * @param object $user
 * @param string $wwwroot
 */
function user_mnet_hosts_add_access($user, $wwwroot) {
    global $DB;

    if (empty($wwwroot)) {
        return 'Add access error : empty host';
    }

    if (empty($user)) {
        return 'Add access error : empty user';
    }

    $hostfieldname = user_mnet_hosts_make_accesskey($wwwroot, false);
    if ($userfield = $DB->get_record('user_info_field', ['shortname' => $hostfieldname])) {
        $params = ['fieldid' => $userfield->id, 'userid' => $user->id];
        if ($accessrec = $DB->get_record('user_info_data', $params)) {
            $accessrec->data = 1;
            $DB->update_record('user_info_data', $accessrec);
            return "Add access : updated for $user->username on $wwwroot with $hostfieldname";
        } else {
            $accessrec = new StdClass();
            $accessrec->fieldid = $userfield->id;
            $accessrec->userid = $user->id;
            $accessrec->data = 1;
            $DB->insert_record('user_info_data', $accessrec);
            return "Add access : granted for $user->username on $wwwroot with $hostfieldname";
        }
    } else {
        return "Add access error : unknown field $hostfieldname";
    }
}

/**
 * removes a user's access to a platform in his profile customized data.
 * Note that this operation should ONLY be perfomed on a host where the
 * user has his master account record (i.e. not MNET).
 * @param object $user
 * @param string $wwwroot
 */
function user_mnet_hosts_remove_access($user, $wwwroot) {
    global $OUTPUT, $DB;

    if (empty($wwwroot)) {
        if (debugging()) {
            echo $OUTPUT->notification('Add access : empty host');
        }
        return;
    }

    if (empty($user)) {
        if (debugging()) {
            echo $OUTPUT->notification('Add access : empty user');
        }
        return;
    }

    $hostfieldname = user_mnet_hosts_make_accesskey($wwwroot, false);
    if ($userfield = $DB->get_record('user_info_field', ['shortname' => $hostfieldname])) {
        $params = ['fieldid' => $userfield->id, 'userid' => $user->id];
        if ($accessrec = $DB->get_record('user_info_data', $params)) {
            $accessrec->data = 0;
            $DB->update_record('user_info_data', $accessrec);
        } else {
            $accessrec = new StdClass();
            $accessrec->fieldid = $userfield->id;
            $accessrec->userid = $user->id;
            $accessrec->data = 0;
            $DB->insert_record('user_info_data', $accessrec);
        }
    }
}

/**
 * Gets the access state for a user in a specified host knwon by wwwroot
 * @param object $user
 * @param string $wwwroot
 */
function user_mnet_hosts_read_access($user, $wwwroot) {
    global $OUTPUT, $DB;

    if (empty($wwwroot)) {
        if (debugging()) {
            echo $OUTPUT->notification('Read access : empty host');
        }
        return;
    }
    if (empty($user)) {
        if (debugging()) {
            echo $OUTPUT->notification('Read access : empty user');
        }
        return;
    }

    // Power users always have all accesses open.
    $context = context_system::instance();
    if (has_capability('block/user_mnet_hosts:accessall', $context, $user->id)) {
        return true;
    }

    $hostfieldname = user_mnet_hosts_make_accesskey($wwwroot, false);
    if ($userfield = $DB->get_record('user_info_field', ['shortname' => $hostfieldname])) {
        $params = ['fieldid' => $userfield->id, 'userid' => $user->id];
        if ($accessrec = $DB->get_record('user_info_data', $params)) {
            return $accessrec->data;
        }
    }
    return false;
}

/**
 * Gets the access state of a whole group to a host known by its wwwroot. Only the access field of the members
 * is considered: the block/user_mnet_hosts:accessall capability is ignored.
 * @param int $groupid
 * @param string $wwwroot
 * @param array $excludeduserids ids of the members to ignore, such as teachers.
 * @return int one of the USER_MNET_HOSTS_GROUP_* constants. A group without any member to consider has no access.
 */
function user_mnet_hosts_check_group_access($groupid, $wwwroot, $excludeduserids = []) {
    global $DB;

    if (empty($wwwroot)) {
        return USER_MNET_HOSTS_GROUP_NONE;
    }

    $members = groups_get_members($groupid, 'u.id') ?: [];
    $userids = array_diff(array_keys($members), $excludeduserids);
    if (empty($userids)) {
        return USER_MNET_HOSTS_GROUP_NONE;
    }

    $hostfieldname = user_mnet_hosts_make_accesskey($wwwroot, false);
    if (!$fieldid = $DB->get_field('user_info_field', 'id', ['shortname' => $hostfieldname])) {
        return USER_MNET_HOSTS_GROUP_NONE;
    }

    [$insql, $params] = $DB->get_in_or_equal($userids);
    $params[] = $fieldid;
    $accesses = $DB->get_records_select_menu('user_info_data', "userid $insql AND fieldid = ?", $params, '', 'userid, data');

    // The data column is a text: compare it here rather than in SQL.
    $authorized = 0;
    foreach ($accesses as $access) {
        if ($access == 1) {
            $authorized++;
        }
    }

    if ($authorized == 0) {
        return USER_MNET_HOSTS_GROUP_NONE;
    }
    return ($authorized == count($userids)) ? USER_MNET_HOSTS_GROUP_ALL : USER_MNET_HOSTS_GROUP_PARTIAL;
}

/**
 * Same as user_mnet_hosts_check_group_access(), for all the members of the group.
 * @param int $groupid
 * @param string $wwwroot
 * @return int one of the USER_MNET_HOSTS_GROUP_* constants.
 */
function user_mnet_hosts_read_group_access($groupid, $wwwroot) {
    return user_mnet_hosts_check_group_access($groupid, $wwwroot);
}

/**
 * Implements special rules within a consistant multitenant network.
 * A user should be matched against username and idnumber, potentially registered
 * from another mnethostid.
 * In case the currently calling mnethostid is a primary assignation, and the local register,
 * is NOT, then the local account should be fixed for reflecting this identity.
 * If not, leave the mnethostid intact, but use this acocunt for the roaming session.
 * @param object $remoteuser a remote user record landing on moodle
 * @param object $remotehost the remote host known peer.
 */
function user_mnet_hosts_get_local_user($remoteuser, $remotehost) {
    global $DB;

    if (!is_object($remoteuser)) {
        $remoteuser = (object)$remoteuser;
    }

    $config = get_config('block_user_mnet_hosts');

    $params = ['username' => $remoteuser->username, 'idnumber' => $remoteuser->idnumber];

    if ($remoteuser->username == 'admin') {
        // Admins are exceptions. They cannot endorse local admin account.
        $params['mnethostid'] = $remotehost->id;
    }

    if ($localuser = $DB->get_record('user', $params)) {
        if (!empty($config->forceauth) && ($localuser->auth == $config->forceauth)) {
            // If we find a user having the forced auth, use this one.
            // Primary assignation not used in this case.
            return $localuser;
        }

        $ismnetuser = in_array($localuser->auth, ['mnet', 'multimnet']);
        if (!empty($remoteuser->profile_field_isprimaryassignation) && $ismnetuser) {
            // This is used in mnet case. Users roam using mnet accounts.
            $localuser->mnethostid = $remotehost->id;
        }

        return $localuser;
    }
}

/**
 * A special strategy to update a user integrated from ldap.
 *
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 */
function user_mnet_host_update_ldapuser(&$user, $options) {
    global $DB, $CFG;

    $config = get_config('block_user_mnet_hosts');

    // BASIC STRATEGY.

    // All users have access marked on self.
    if (empty($options['simulate'])) {
        user_mnet_hosts_set_access($user->id, true);
    } else {
        mtrace('[SIMULATION] Giving user access to '.$CFG->wwwroot);
    }

    // Setting default access field policy for powered users.
    if (in_array($user->usertype, ['enseignant', 'administration', 'cdt', 'generic'])) {
        // Setting for the master common root.
        $like = $DB->sql_like('wwwroot', ':wwwroot', false, false);
        if ($commonroot = $DB->get_field_select('mnet_host', 'wwwroot', $like, ['wwwroot' => @$CFG->mainhostprefix.'%'])) {
            if (empty($options['simulate'])) {
                user_mnet_hosts_set_access($user->id, true, $commonroot);
                mtrace('Giving user access to '.$commonroot);
            } else {
                mtrace('[SIMULATION] Giving user access to '.$commonroot);
            }
        } else {
            mtrace('Giving teacher access : common host not found ');
        }

        /*
         * ADVANCED STRATEGY.
         * We have more information about user's capability to access other sites.
         * F.e. given some info related to host is present in a field names "Rne"
         */

        if (!empty($config->ldap_access_attributes)) {
            $attrs = explode(',', $config->ldap_access_attributes);
            $patterns = explode(',', $config->ldap_host_patterns);

            foreach ($attrs as $attr) {
                $attr = core_text::strtolower($attr);

                if (!empty($options['verbose'])) {
                    mtrace("User Mnet Hosts accesses : Checking attribute $attr");
                }
                $pattern = array_shift($patterns);
                if (!empty($options['verbose'])) {
                    mtrace("User Mnet Hosts accesses : Using pattern $pattern");
                }

                if (empty($user->$attr)) {
                    // Ignore non relevant values.
                    continue;
                }

                if (!is_array($user->$attr)) {
                    // Convert everything into array.
                    $user->$attr = [@$user->$attr];
                }

                foreach ($user->$attr as $value) {
                    if (!empty($options['verbose'])) {
                        mtrace("User Mnet Hosts accesses : \tChecking attribute value $value");
                    }
                    if (preg_match("/$pattern/", $value, $matches)) {
                        $hostinfo = $matches[1];
                        $hostwww = str_replace('%HOSTINFO%', $hostinfo, $config->host_wwwroot_mask);
                        if (empty($options['simulate'])) {
                            user_mnet_hosts_set_access($user->id, true, $hostwww);
                            mtrace('Giving user access (advanced) to '.$hostwww);
                        } else {
                            mtrace('[SIMULATION] Giving user access (advanced) to '.$hostwww);
                        }
                    }
                }
            }
        }
    }
}

/**
 * Block user mnet hosts get knownhosts ext.
 * @param mixed $source
 */
function block_user_mnet_hosts_get_knownhosts_ext($source = null) {
    block_user_mnet_hosts_get_knownhosts($source);
}
