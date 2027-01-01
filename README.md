moodle-block_user_mnet_hosts
============================

A block that provides selective MNET access links depending on some profile fields attached to each MNET node in the environment

2025011400 (X.X.0001) : Coding style: the PSR12 operator spacing rules are now disabled at the top of the PHP files, as string concatenations are
written without spaces. No functional change.
Coding style: the header docblock of the PHP files is now followed by a single blank line.
Coding style: useless MOODLE_INTERNAL checks are removed from the PHP files that only declare a class.

2025011400 (X.X.0002) : Coding style: phpcs and phpmd fixes (docblocks, short arrays, language strings order, unused
variables...). No functional change.

2025011400 (X.X.0003) : New: user_mnet_hosts_check_group_access() tells if all, some or none of the members of a group have access to a host. It
was called by block_group_network but did not exist.
Fix: user_mnet_hosts_remove_access() did not store the removal, and left the access of the user open.

2025011400 (X.X.0004) : Coding style: multi-line calls, class braces, control structures and switch cases now follow the
PSR12 rules. No functional change.
