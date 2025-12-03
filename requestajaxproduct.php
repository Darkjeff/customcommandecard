<?php

global $db, $user;

require '../../main.inc.php';

require DOL_DOCUMENT_ROOT . '/custom/toolsfmmedical/class/toolsfmmedical.class.php';

$id = GETPOST('orderid');

$sqlProduct = "SELECT cd.rowid, cd.fk_product, p.ref, p.label, cd.subprice, cd.tva_tx, cd.qty, cd.total_ht, cd.total_ttc, cd.remise_percent";
$sqlProduct .= " FROM " . MAIN_DB_PREFIX . "commande c";
$sqlProduct .= " JOIN " . MAIN_DB_PREFIX . "commandedet cd";
$sqlProduct .= " ON c.rowid = cd.fk_commande";
$sqlProduct .= " JOIN " . MAIN_DB_PREFIX . "product p";
$sqlProduct .= " ON cd.fk_product = p.rowid";
$sqlProduct .= " WHERE c.rowid = $id AND cd.product_type = 0";

$resql = $db->query($sqlProduct);
$lines = [];
if ($resql) {
    $numProduct = $db->num_rows($resql);
    $i = 0;
    $tools = new Toolsfmmedical($db);
    while ($i < $numProduct) {
        $objProduct = $db->fetch_object($resql);
        $lines[$objProduct->rowid] = $objProduct;
        $stock = $tools->getShippableQty($objProduct->fk_product);
        // echo $sql;
        if ($stock) {
            $objProductStock = $stock;
            if ($objProduct->rowid)
                foreach($stock as $test)
                $lines[$objProduct->rowid]->stock += $test->stock;
        }
        $i++;
    }
}

rsort($lines);
print json_encode($lines);
