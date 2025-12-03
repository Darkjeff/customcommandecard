<?php
/* Copyright (C) 2001-2005  Rodolphe Quiedeville    <rodolphe@quiedeville.org>
 * Copyright (C) 2004-2019  Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2005       Marc Barilley / Ocebo   <marc@ocebo.com>
 * Copyright (C) 2005-2012  Regis Houssin           <regis.houssin@inodbox.com>
 * Copyright (C) 2012       Juanjo Menent           <jmenent@2byte.es>
 * Copyright (C) 2013       Christophe Battarel     <christophe.battarel@altairis.fr>
 * Copyright (C) 2013       Cédric Salvador         <csalvador@gpcsolutions.fr>
 * Copyright (C) 2015-2018  Frédéric France         <frederic.france@netlogic.fr>
 * Copyright (C) 2015       Marcos García           <marcosgdf@gmail.com>
 * Copyright (C) 2015       Jean-François Ferry     <jfefe@aternatik.fr>
 * Copyright (C) 2016-2021  Ferran Marcet           <fmarcet@2byte.es>
 * Copyright (C) 2018       Charlene Benke	        <charlie@patas-monkey.com>
 * Copyright (C) 2021	   	Anthony Berton			<anthony.berton@bb2a.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *	\file       htdocs/commande/list.php
 *	\ingroup    commande
 *	\brief      Page to list orders
 */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"]))
    $res = @include($_SERVER["CONTEXT_DOCUMENT_ROOT"] . "/main.inc.php");
if (!$res && file_exists("../main.inc.php"))
    $res = @include("../main.inc.php");
if (!$res && file_exists("../../main.inc.php"))
    $res = @include("../../main.inc.php");
if (!$res)
    die("Include of main fails");
require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/discount.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formother.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formcompany.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formmargin.class.php';
require_once DOL_DOCUMENT_ROOT . '/commande/class/commande.class.php';
require_once DOL_DOCUMENT_ROOT . '/compta/facture/class/facture.class.php';
require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT . '/custom/customcommandecard/class/showRemainingShipment.class.php';;

$conf->dol_hide_leftmenu = true;
// Load translation files required by the page
$langs->loadLangs(array("orders", 'sendings', 'deliveries', 'companies', 'compta', 'bills', 'stocks', 'products'));

$action = GETPOST('action', 'aZ09');
$show_files = GETPOST('show_files', 'int');
$confirm = GETPOST('confirm', 'alpha');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'orderlist';

// Security check
$id = GETPOST('orderid') ? GETPOST('orderid', 'int') : GETPOST('id', 'int');
if ($user->socid) {
    $socid = $user->socid;
}
$result = restrictedArea($user, 'commande', $id, '');


$show_shippable_command = GETPOST('show_shippable_command', 'aZ09');

// Initialize technical object to manage hooks of page. Note that conf->hooks_modules contains array of hook context
$object = new Commande($db);
$hookmanager->initHooks(array('orderlist'));
$extrafields = new ExtraFields($db);

// fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);
$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

$checkedtypetiers = 0;
$arrayfields = array(
    'c.ref' => array('label' => "Ref", 'checked' => 1, 'position' => 5),
    'c.ref_client' => array('label' => "Ref Client", 'checked' => -1, 'position' => 10),
    's.nom' => array('label' => "Client", 'checked' => 1, 'position' => 30),
    'state.nom' => array('label' => "Dept", 'checked' => 0, 'position' => 45),
    'country.code_iso' => array('label' => "Pays", 'checked' => 0, 'position' => 50),
    'c.date_commande' => array('label' => "Date cmd.", 'checked' => 1, 'position' => 60),
    // 'c.fk_shipping_method' => array('label' => "Méthode d'expédition", 'checked' => -1, 'position' => 66, 'enabled' => !empty($conf->expedition->enabled)),
    'c.total_ht' => array('label' => "Montant HT", "type" => "numeric", 'checked' => 1, 'position' => 75),
    'total_margin' => array('label' => "Marge totale", "type" => "numeric", 'checked' => 1, 'position' => 77),
    'margin_rate' => array('label' => "Tx de marque", "type" => "numeric", 'checked' => 1, 'position' => 78),
    // 'c.total_vat' => array('label' => "Montant TVA", 'checked' => 0, 'position' => 80),
    // 'c.total_ttc' => array('label' => "Montant TTC", 'checked' => 0, 'position' => 85),
    // 'u.login' => array('label' => "Auteur", 'checked' => 1, 'position' => 115),
    // 'c.date_cloture' => array('label' => "Cloture", 'checked' => 0, 'position' => 130),
    'c.facture' => array('label' => "Facturée", 'checked' => 1, 'enabled' => (empty($conf->global->WORKFLOW_BILL_ON_SHIPMENT)), 'position' => 995),
    'c.fk_statut' => array('label' => "Statut", 'checked' => 1, 'position' => 1000),
    // 'shipping' => array('label' => "Frais de livraison", 'checked' => 1, 'position' => 1010),
    'final_margin' => array('label' => "Marge finale", "type" => "numeric", 'checked' => 1, 'position' => 1020),
    'final_margin_rate' => array('label' => "Taux de marge finale", "type" => "numeric", 'checked' => 1, 'position' => 1030)
);
// // Extra fields
// include DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_list_array_fields.tpl.php';

$object->fields = dol_sort_array($object->fields, 'position');
$arrayfields = dol_sort_array($arrayfields, 'position');



/*
 * Actions
 */

$parameters = array('socid' => $socid);
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($reshook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($reshook)) {
    // Mass actions
    $objectclass = 'Commande';
    $objectlabel = 'Orders';
    $permissiontoread = $user->rights->commande->lire;
    $permissiontoadd = $user->rights->commande->creer;
    $permissiontodelete = $user->rights->commande->supprimer;
    if (!empty($conf->global->MAIN_USE_ADVANCED_PERMS)) {
        $permissiontovalidate = $user->rights->commande->order_advance->validate;
        $permissiontoclose = $user->rights->commande->order_advance->close;
        $permissiontocancel = $user->rights->commande->order_advance->annuler;
        $permissiontosendbymail = $user->rights->commande->order_advance->send;
    } else {
        $permissiontovalidate = $user->rights->commande->creer;
        $permissiontoclose = $user->rights->commande->creer;
        $permissiontocancel = $user->rights->commande->creer;
        $permissiontosendbymail = $user->rights->commande->creer;
    }
    $uploaddir = $conf->commande->multidir_output[$conf->entity];
    $triggersendname = 'ORDER_SENTBYMAIL';
}
if ($action == 'validate' && $permissiontoadd) {
    if (GETPOST('confirm') == 'yes') {
        $objecttmp = new $objectclass($db);
        $db->begin();
        $error = 0;
        foreach ($toselect as $checked) {
            if ($objecttmp->fetch($checked)) {
                if ($objecttmp->statut == 0) {
                    if (!empty($objecttmp->fk_warehouse)) {
                        $idwarehouse = $objecttmp->fk_warehouse;
                    } else {
                        $idwarehouse = 0;
                    }
                    if ($objecttmp->valid($user, $idwarehouse)) {
                        setEventMessage($objecttmp->ref . " " . $langs->trans('PassedInOpenStatus'), 'mesgs');
                    } else {
                        setEventMessage($langs->trans('CantBeValidated'), 'errors');
                        $error++;
                    }
                } else {
                    setEventMessage($objecttmp->ref . " " . $langs->trans('IsNotADraft'), 'errors');
                    $error++;
                }
            } else {
                dol_print_error($db);
                $error++;
            }
        }
        if ($error) {
            $db->rollback();
        } else {
            $db->commit();
        }
    }
}
if ($action == 'shipped' && $permissiontoadd) {
    if (GETPOST('confirm') == 'yes') {
        $objecttmp = new $objectclass($db);
        $db->begin();
        $error = 0;
        foreach ($toselect as $checked) {
            if ($objecttmp->fetch($checked)) {
                if ($objecttmp->statut == 1) {
                    if ($objecttmp->cloture($user)) {
                        setEventMessage($objecttmp->ref . " " . $langs->trans('PassedInOpenStatus'), 'mesgs');
                    } else {
                        setEventMessage($langs->trans('CantBeValidated'), 'errors');
                        $error++;
                    }
                } else {
                    setEventMessage($objecttmp->ref . " " . $langs->trans('IsNotADraft'), 'errors');
                    $error++;
                }
            } else {
                dol_print_error($db);
                $error++;
            }
        }
        if ($error) {
            $db->rollback();
        } else {
            $db->commit();
        }
    }
}

/*
 * View
 */
// Prepare temporary table
$keys = [
    "order_id" => "int(10)",
    "order_ref" => "varchar(80)",
    "ref_client" => "varchar(80)",
    "client" => "varchar(80)",
    "dept" => "varchar(80)",
    "pays" => "varchar(80)",
    "date_commande" => "datetime",
    "shipping_method" => "varchar(80)",
    "total_ht" => "varchar(80)",
    "total_mark_rate" => "varchar(80)",
    "total_margin" => "varchar(80)",
    "total_tva" => "varchar(80)",
    "total_ttc" => "varchar(80)",
    "userid" => "varchar(80)",
    "date_cloture" => "datetime",
    "facturee" => "varchar(80)",
    "statut_commande" => "varchar(80)",
    "msg" => "varchar(80)",
    "real_margin" => "varchar(80)",
    "pourcent_margin" => "varchar(80)",
];

$tempSql = 'CREATE TEMPORARY TABLE temp_orders_details (';
foreach ($keys as $k => $type)
    $tempSql .= $k . ' ' . $type . ', ';
$tempSql = trim($tempSql, ', ') . ')';

$retempSql = $db->query($tempSql);
$db->free($retempSql);

$now = dol_now();

$form = new Form($db);
$formother = new FormOther($db);
$formfile = new FormFile($db);
$companystatic = new Societe($db);
$formcompany = new FormCompany($db);

$datebegin = GETPOST('datebegin');
$dateend = GETPOST('dateend');

$title = $langs->trans("Orders");
$help_url = "EN:Module_Customers_Orders|FR:Module_Commandes_Clients|ES:Módulo_Pedidos_de_clientes";
// llxHeader('',$title,$help_url);

$sql = 'SELECT';
$sql .= ' s.rowid as socid, s.nom as name, s.fk_pays, s.fk_departement,';
$sql .= " state.nom as state_name,";
$sql .= " country.code as country_code,";
$sql .= ' c.rowid, c.ref, c.total_ht, c.total_tva, c.total_ttc, c.ref_client, c.fk_user_author,';
$sql .= ' c.date_valid, c.date_commande, c.date_livraison as date_delivery, c.fk_statut, c.facture as billed,';
$sql .= ' c.date_cloture as date_cloture, c.fk_shipping_method';
$sql .= ' FROM ' . MAIN_DB_PREFIX . 'societe as s';
$sql .= " LEFT JOIN " . MAIN_DB_PREFIX . "c_country as country on (country.rowid = s.fk_pays)";
$sql .= " LEFT JOIN " . MAIN_DB_PREFIX . "c_departements as state on (state.rowid = s.fk_departement)";
$sql .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'commande c ON c.fk_soc=s.rowid';
$sql .= ' WHERE c.entity IN (' . getEntity('commande') . ')';
$sql .= " AND c.date_commande IS NOT NULL";
if ($datebegin) {
    $sql .= " AND c.date_commande >= '" . $datebegin . "'";
    if ($dateend)
        $sql .= " AND c.date_commande <= '" . $dateend . "'";
} else {
    $sql .= " AND c.date_commande >= DATE_SUB(curdate(), INTERVAL 3 MONTH)";
}
// $sql .= " GROUP BY c.rowid ";

$resql = $db->query($sql);
if ($resql) {
    $num = $db->num_rows($resql);

    $arrayofselected = is_array($toselect) ? $toselect : array();

    $param = '';

    if (!empty($contextpage) && $contextpage != $_SERVER["PHP_SELF"]) {
        $param .= '&contextpage=' . urlencode($contextpage);
    }

    $url = DOL_URL_ROOT . '/commande/card.php?action=create';
    if (!empty($socid)) {
        $url .= '&socid=' . $socid;
    }

    $topicmail = "SendOrderRef";
    $modelmail = "order_send";
    $objecttmp = new Commande($db);
    $trackid = 'ord' . $object->id;

    $moreforfilter = '';

    $total = 0;
    $subtotal = 0;
    $getNomUrl_cache = array();

    $generic_commande = new Commande($db);
    $generic_product = new Product($db);
    $userstatic = new User($db);
    $i = 0;

    $sqlShipmentMode = "SELECT rowid, code, tracking";
    $sqlShipmentMode .= " FROM " . MAIN_DB_PREFIX . "c_shipment_mode";
    $sqlShipmentMode .= " WHERE active = 1";
    $resqlShipmentMode = $db->query($sqlShipmentMode);
    $numShipmentMode = $db->num_rows($resqlShipmentMode);
    $s = 0;
    while ($s < $numShipmentMode) {
        $shipMode = $db->fetch_object($resqlShipmentMode);
        $shipmentMode[$shipMode->rowid] = $shipMode->tracking;
        $s++;
    }

    while ($i < $num) {
        $p = 0;
        $obj = $db->fetch_object($resql);

        $data = [];

        $companystatic->id = $obj->socid;
        $companystatic->name = $obj->name;
        $companystatic->country_code = $obj->country_code;
        if (!isset($getNomUrl_cache[$obj->socid])) {
            $getNomUrl_cache[$obj->socid] = $companystatic->name;
        }

        $generic_commande->id = $obj->rowid;
        $generic_commande->ref = $obj->ref;
        $generic_commande->statut = $obj->fk_statut;
        $generic_commande->billed = $obj->billed;
        $generic_commande->date = $db->jdate($obj->date_commande);
        $generic_commande->date_livraison = $db->jdate($obj->date_delivery); // deprecated
        $generic_commande->delivery_date = $db->jdate($obj->date_delivery);
        $generic_commande->ref_client = $obj->ref_client;
        $generic_commande->total_ht = $obj->total_ht;
        $generic_commande->total_tva = $obj->total_tva;
        $generic_commande->total_ttc = $obj->total_ttc;

        $data['order_id'] = $obj->rowid;
        $data['order_ref'] = $generic_commande->ref;
        $data['ref_client'] = $obj->ref_client;
        $data['client'] = $getNomUrl_cache[$obj->socid];
        $data['dept'] = $obj->state_name;

        $tmparray = getCountry($obj->fk_pays, 'all');
        $data['pays'] = $tmparray['label'];
        $data['date_commande'] = $obj->date_commande;
        $data['shipping_method'] = $obj->fk_shipping_method;
        $data['total_ht'] = $obj->total_ht;
        // if ($user->rights->margins->liretous) {
        $commande = new Commande($db);
        $commande->fetch($generic_commande->id);
        $shippingContact = $commande->getIdContact('external', 'SHIPPING');

        $formmargin = new FormMargin($db);
        $marginInfo = $formmargin->getMarginInfosArray($commande);

        $data['total_mark_rate'] = $marginInfo['total_mark_rate'];
        $data['total_margin'] = $marginInfo['total_margin'];
        // }
        $data['total_tva'] = $obj->total_tva;
        $data['total_ttc'] = $obj->total_ttc;

        $userstatic->id = $obj->fk_user_author;

        $data['userid'] = $userstatic->id;
        $data['date_cloture'] = $obj->date_cloture;
        $data['facturee'] = $obj->billed;
        $data['statut_commande'] = $generic_commande->LibStatut($obj->fk_statut, $obj->billed, 1, 1);

        if ($user->rights->commande->creer) {
            if ($obj->fk_statut > 0) {
                $fullExpedition = new ShowRemainingShipment($db);
                $fullExpedition->getExpeditionList($obj->rowid);
                if (is_countable($fullExpedition->expeditionlist)) {
                    dol_include_once('core/class/extrafields.class.php');
                    dol_include_once('custom/customcommandecard/class/estimate.class.php');

                    $exp = [];
                    $estimate = new Estimate($db);
                    foreach ($fullExpedition->expeditionlist as $e) {
                        if (!in_array($e, $exp))
                            array_push($exp, $e);
                    }

                    $totalCost = 0;
                    $totalHt = 0;
                    $taxesFinal = 0;
                    $msg = '';
                    foreach ($exp as $e) {
                        $shipmentData = $estimate->getShipmentData($e);

                        $values = $estimate->getShipmentCostAndValue($e);
                        $totalCost += $values->totalcost;
                        $totalHt += $values->totalht;
                        if ($values->totalweight > 0 && strlen($shipmentData->shipping_method_id)) {
                            $taxes = $estimate->getEstimatedTax($obj->rowid, $values->totalweight, $shipmentData->shipping_method_id, $shippingContact[0]);
                            if ($taxes != '-2') {
                                if ($taxes->montant > 0) {
                                    $taxesFinal += $taxes->montant;
                                }
                            } else {
                                $msg = 'Ø Dept';
                            }
                        } else {
                            $msg = 'Pb : Poids / Meth.Exp';
                        }
                    }
                    $shipmentFee = $estimate->getPaidShipmentFee($obj->rowid);
                    if (!strlen($msg))
                        $data['msg'] = 'Avant : ' . price($shipmentFee) . ' / Après : ' . price($taxesFinal);
                    else
                        $data['msg'] = $msg;
                    $data['real_margin'] = (($totalHt + $shipmentFee) - $totalCost - $taxesFinal);
                    // if($obj->socid == 14438 && $obj->rowid == 47712){
                    //     echo $shipmentFee . '<br>';
                    // }

                    if ($totalHt > 0)
                        $data['pourcent_margin'] = number_format(((($totalHt + $shipmentFee) - $totalCost - $taxesFinal) / ($totalHt + $shipmentFee)) * 100, 2, ',', ' ');
                    else
                        $data['pourcent_margin'] = number_format(0, 2, ',', ' ');
                }
            }
        }

        // Populate temporary table
        $sqlAddData = 'INSERT INTO temp_orders_details VALUES (';
        foreach ($keys as $k => $type)
            $sqlAddData .= '"' . $data[$k] . '", ';
        $sqlAddData = trim($sqlAddData, ', ') . ');';
        // echo $sqlAddData;
        // exit;
        $resqlAddData = $db->query($sqlAddData);

        $total += $obj->total_ht;
        $subtotal += $obj->total_ht;
        $i++;
    }

    $db->free($resql);
} else {
    dol_print_error($db);
}

/// VIEW
$resql = $db->query('SELECT * FROM temp_orders_details');
if ($resql) {

    $title = $langs->trans('ListOfOrders');

    $num = $db->num_rows($resql);

    $arrayofselected = is_array($toselect) ? $toselect : array();

    llxHeader('', $title, $help_url);

    print '<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">';
    print '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">';
    print '<link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">';

    $param = '';

    if (!empty($contextpage) && $contextpage != $_SERVER["PHP_SELF"]) {
        $param .= '&contextpage=' . urlencode($contextpage);
    }

    $url = DOL_URL_ROOT . '/commande/card.php?action=create';
    if (!empty($socid)) {
        $url .= '&socid=' . $socid;
    }
    print '<br><h2>' . $title . '</h2>';

    print '<form>';
    print 'Date de début : <input name="datebegin" type="date" value="' . $datebegin . '">';
    print ' | Date de fin : <input name="dateend" type="date" value="' . $dateend . '">';
    print ' | <input class="button btnAction" name="validdate" type="submit" value="Chercher">';
    print '</form>';

    $topicmail = "SendOrderRef";
    $modelmail = "order_send";
    $objecttmp = new Commande($db);
    $trackid = 'ord' . $object->id;

    $moreforfilter = '';
    print '<div>';
    print '<table id="main-list">' . "\n";
    // Fields title
    print '<thead>';
    print '<tr>';
    foreach ($arrayfields as $af) {
        print '<td>' . $af['label'] . '</td>';
    }
    print '<tr>';
    foreach ($arrayfields as $af) {
        print '<td><input class="search-field ' . ($af['type'] == 'numeric' ? 'isnumeric' : '') . '" type="text" placeholder="' . $af['label'] . '"></td>';
    }
    print '</tr>';
    print '</tr>' . "\n";
    print '</thead>';

    $total = 0;
    $subtotal = 0;

    $generic_commande = new Commande($db);
    $userstatic = new User($db);
    $i = 0;

    print "<tbody>";
    while ($i < $num) {
        $obj = $db->fetch_object($resql);
        // echo '<pre>';
        // var_dump($obj);
        // exit;
        print '<tr>';
        print '<td><a target="_blank" href="' . DOL_URL_ROOT . '/custom/customcommandecard/card.php?id=' . $obj->order_id . '">' . $obj->order_ref . '</a></td>';
        print '<td>' . $obj->ref_client . '</td>';
        print '<td>' . $obj->client . '</td>';
        print "<td>" . $obj->dept . "</td>";
        print "<td>" . $obj->pays . "</td>";
        print '<td>' . dol_print_date($db->jdate($obj->date_commande), 'day') . '</td>';
        // print '<td>' . $obj->shipping_method . '</td>';
        print '<td>' . number_format($obj->total_ht, 2, ',', '') . "</td>";
        if ($user->rights->margins->liretous) {
            print '<td>' . number_format($obj->total_margin, 2, ',', '') . "</td>";
            print '<td>' . number_format(($obj->total_mark_rate ?: 0), 2, ',', '') . "%</td>";
        }
        // print '<td>' . price($obj->total_tva) . "</td>";
        // print '<td>' . price($obj->total_ttc) . "</td>";
        $userstatic->id = $obj->userid;
        // Author
        // print '<td>';
        // if ($userstatic->id) {
        //     $userstatic->fetch($userstatic->id);
        //     print $userstatic->name;
        // } else {
        //     print '&nbsp;';
        // }
        print "</td>";
        // print '<td>' . dol_print_date($db->jdate($obj->date_cloture), 'day') . '</td>';
        print '<td>' . yn($obj->facturee) . '</td>';
        print '<td>' . $obj->statut_commande . '</td>';
        // print '<td>' . $msg . '</td>';
        print '<td>' . number_format(($obj->real_margin ?: 0), 2, ',', '') . '</td>';
        print '<td>' . number_format(($obj->pourcent_margin ?: 0), 2, ',', '') . ' %</td>';
        print "</tr>\n";
        $i++;
    }

    $db->free($resql);
    print "</tbody>";
    print '<tfoot>';
    print '<tr>';
    print '<th></th>';
    print '<th></th>';
    print '<th></th>';
    print '<th></th>';
    print '<th></th>';
    print '<th>Page <br>Total</th>';
    // print '<th></th>';
    print '<th></th>';
    print '<th></th>';
    print '<th></th>';
    // print '<th></th>';
    print '<th></th>';
    print '<th>Page <br>Total</th>';
    print '<th></th>';
    print '<th></th>';
    print '</tr>';
    print '</tfoot>';
    print '</table>' . "\n";
    print '</div>';
} else {
    dol_print_error($db);
}

?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.datatables.net/2.0.5/js/dataTables.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>
<script>
    $(document).ready(function() {
        var table = new DataTable('#main-list', {
            footerCallback: function(row, data, start, end, display) {
                let api = this.api();

                // Remove the formatting to get integer data for summation
                let intVal = function(i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,]/g, '.').replace(/ /g, '').replace(/%/g, '') * 1 :
                        typeof i === 'number' ?
                        i :
                        0;
                };

                let getSum = function(col, current) {
                    if (!current)
                        return api
                            .column(col)
                            .data()
                            .reduce((a, b) => intVal(a) + intVal(b), 0);
                    else
                        return api
                            .column(col, {
                                page: 'current'
                            })
                            .data()
                            .reduce((a, b) => intVal(a) + intVal(b), 0);
                };


                [6, 7, 11].forEach(element => {
                    // Total over all pages
                    var total = getSum(element, false);
                    // Total over this page
                    var pageTotal = getSum(element, true);

                    // Update footer
                    api.column(element).footer().innerHTML =
                        new Intl.NumberFormat('fr-FR', {
                            style: 'currency',
                            currency: 'EUR'
                        }).format(
                            pageTotal,
                        ) + ' <br>' +
                        new Intl.NumberFormat('fr-FR', {
                            style: 'currency',
                            currency: 'EUR'
                        }).format(
                            total,
                        );
                });
                [8, 12].forEach(element => {
                    // Row count over this page
                    var pageRowCount = api
                        .column(element, {
                            page: 'current'
                        })
                        .data()
                        .count();

                    // Row count of all pages
                    var rowCount = api
                        .column(element)
                        .data()
                        .count();

                    var totalMargin = getSum(element, false);
                    // Total over this page
                    var pageTotalMargin = getSum(element, true);

                    // Update footer
                    api.column(element).footer().innerHTML =
                        '(' + new Intl.NumberFormat('fr-FR', {
                            style: 'percent',
                            minimumFractionDigits: 2
                        }).format(
                            (pageTotalMargin / pageRowCount) / 100,
                        ) + ') <br> (' + new Intl.NumberFormat('fr-FR', {
                            style: 'percent',
                            minimumFractionDigits: 2
                        }).format(
                            (totalMargin / rowCount) / 100,
                        ) + ')';
                });
            },
            "dom": "<'row mb-2'<'col-12 text-right'B>>" + "<'row'<'col-sm-3'l><'col-sm-3 search-centered'f><'col-sm-6 text-right'p>>" + "<'row'<'col-sm-12'tr>>" + "<'row'<'col-sm-6'i><'col-sm-6 text-right'p>>",
            language: {
                url: "<?= DOL_URL_ROOT ?>/custom/teedy/langs/french.json"
            },
            responsive: true,
            pageLength: 10,
            lengthMenu: [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, "All"]
            ],
            columnDefs: [{
                type: 'string',
                target: [0, 1, 2, 3, 4, 9, 10]
            }, {
                type: 'date',
                target: [5]
            }, {
                type: 'num-fmt',
                target: [6, 7, 8, 11, 12]
            }, ]
        });
        $('.search-field').on('click', function(event) {
            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
        });
        $('.search-field').on('keyup', function(event) {
            var columnid = $($(this).closest('td')[0]).data('dtColumn');
            table
                .columns(columnid)
                .search(this.value)
                .draw();
        });
    });
</script>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.5/css/dataTables.dataTables.css" />
<style>
    th {
        white-space: nowrap;
    }

    .search-field {
        max-width: 100px;
    }
</style>
<?php

// End of page
llxFooter();
$db->close();
