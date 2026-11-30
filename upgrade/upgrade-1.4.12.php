<?php

/**
 * 1.4.12: a text customization field may have a "Longest text for sudemi buyers" (1 to 200
 * characters; not set: 200, as before). Creates that setting's table (install() only runs on a
 * fresh install). Nothing changes for a shop until it sets a limit, so no full sync is asked.
 *
 * @author    Akacia
 * @copyright Akacia
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_4_12($module)
{
    return (bool) SudemiCustomizationLength::installTable();
}
