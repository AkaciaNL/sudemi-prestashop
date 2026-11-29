<?php

/**
 * 1.4.10: every product is sent with its own name (parentTitle) next to the combination's title,
 * and a text customization field may have a "Price for sudemi buyers". Creates that price's table
 * (install() only runs on a fresh install) and asks for a full sync, so every product is sent
 * again with parentTitle.
 *
 * @author    Akacia
 * @copyright Akacia
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_4_10($module)
{
    $ok = SudemiCustomizationPrice::installTable();
    SudemiSync::request();

    return (bool) $ok;
}
