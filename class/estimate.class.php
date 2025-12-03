<?php

require_once DOL_DOCUMENT_ROOT . '/commande/class/commande.class.php';
require_once DOL_DOCUMENT_ROOT . '/contact/class/contact.class.php';

class Estimate extends Commande
{
    public $socpeople = [];

    function getShipmentCostAndValue($shipId)
    {
        $sql = "SELECT  e.ref";
        $sql .= " ,c.ref";
        $sql .= " ,cd.fk_product";
        $sql .= " ,SUM(cd.buy_price_ht * ed.qty) AS totalcost";
        $sql .= " ,SUM(cd.subprice * ed.qty)     AS totalht";
        $sql .= " ,SUM(p.weight * ed.qty)        AS totalweight";
        $sql .= " FROM " . MAIN_DB_PREFIX . "commandedet cd";
        $sql .= " JOIN " . MAIN_DB_PREFIX . "expeditiondet ed";
        $sql .= " ON ed.fk_origin_line = cd.rowid";
        $sql .= " JOIN " . MAIN_DB_PREFIX . "expedition e";
        $sql .= " ON e.rowid = ed.fk_expedition";
        $sql .= " JOIN " . MAIN_DB_PREFIX . "commande c";
        $sql .= " ON c.rowid = cd.fk_commande";
        $sql .= " JOIN " . MAIN_DB_PREFIX . "product p";
        $sql .= " ON p.rowid = cd.fk_product";
        $sql .= " WHERE e.rowid = " . $shipId;

        $resql = $this->db->query($sql);
        if ($resql) {
            if ($this->db->num_rows($resql) > 0) {
                $obj = $this->db->fetch_object($resql);

                $this->db->free($resql);

                return $obj;
            } else {
                return 0;
            }
        } else {
            dol_print_error($this->db);

            return -1;
        }
    }

    function getPaidShipmentFee($orderId)
    {
        $commande = new Commande($this->db);
        $commande->fetch($orderId);

        foreach ($commande->lines as $line) {
            if (stripos($line->product_ref, 'FORFLIV') !== FALSE)
                return $line->total_ht;
        }
    }

    function getEstimatedTax($orderId, $weight, $shippingMethod, $shippingContact = 0)
    {
        if (!$shippingContact) {
            $commande = new Commande($this->db);
            $commande->fetch($orderId);

            $ids = $commande->getIdContact('external', 'SHIPPING');
            $ids = $ids[0];
        } else {
            $ids = $shippingContact;
        }

        if (!isset($this->socpeople[$ids])) {
            $socpeople = new Contact($this->db);
            $socpeople->fetch($ids);

            $this->socpeople[$ids] = $socpeople->state_id;
        }

        if (is_null($this->socpeople[$ids]))
            return -2;

        $shippingMethod = $this->getShippingMethod($shippingMethod);
        if (is_null($shippingMethod))
            return -3;

        $sql = "SELECT cpd.*";
        $sql .= " FROM " . MAIN_DB_PREFIX . "socpeople sp";
        $sql .= " JOIN " . MAIN_DB_PREFIX . "c_zones_departements czd";
        $sql .= " ON czd.fk_object = sp.fk_departement";
        $sql .= " JOIN " . MAIN_DB_PREFIX . "c_tranches_poids_departements cpd";
        $sql .= " ON cpd.fk_zone = czd.rowid";
        $sql .= " WHERE cpd.poids_min < " . $weight;
        $sql .= " AND cpd.poids_max > " . $weight;
        $sql .= " AND sp.rowid = "  . $ids;
        $sql .= " AND cpd.fk_transporteur = "  . $shippingMethod;

        $resql = $this->db->query($sql);
        if ($resql) {
            if ($this->db->num_rows($resql) > 0) {
                $obj = $this->db->fetch_object($resql);

                $this->db->free($resql);

                return $obj;
            } else {
                return 0;
            }
        } else {
            dol_print_error($this->db);

            return -1;
        }
    }

    function getShippingMethod($shippingMethod)
    {
        // Liaison brute TODO
        // llx_c_shipment_mode => llx_c_transporteurs

        $base = [
            5 => 10,
            13 => 4,
            11 => 1,
            12 => 0,
            1 => 0,
            8 => 0,
            19 => 14
        ];

        return $base[$shippingMethod];
    }

    function replaceShipment($oldShipId, $newShipId)
    {
        global $langs;

        $sql = "UPDATE " . MAIN_DB_PREFIX . "expeditiondet";
        $sql .= " SET fk_expedition = " . $newShipId;
        $sql .= " WHERE fk_expedition = " . $oldShipId;

        dol_syslog(__METHOD__ . " sql=" . $sql, LOG_DEBUG);
        $resql = $this->db->query($sql);
        if ($resql) {
            if ($this->db->num_rows($resql)) {
                $obj = $this->db->fetch_object($resql);
            }
            $this->db->free($resql);

            return 1;
        } else {
            $this->error = "Error " . $this->db->lasterror();
            dol_syslog(__METHOD__ . " " . $this->error, LOG_ERR);

            return -1;
        }
    }

    function getLinkedShipment($expId)
    {
        $data = [];

        $subquery = "SELECT ee.fk_source";
        $subquery .= " FROM " . MAIN_DB_PREFIX . "element_element ee";
        $subquery .= " WHERE ee.sourcetype = 'commande'";
        $subquery .= " AND ee.targettype = 'shipping'";
        $subquery .= " AND ee.fk_target = " . $expId;

        $sql = "SELECT e.ref, e.rowid as id";
        $sql .= " FROM " . MAIN_DB_PREFIX . "element_element ee";
        $sql .= " JOIN " . MAIN_DB_PREFIX . "expedition e";
        $sql .= " ON ee.fk_target = e.rowid";
        $sql .= " JOIN " . MAIN_DB_PREFIX . "expedition_extrafields eex";
        $sql .= " ON eex.fk_object = e.rowid";
        $sql .= " WHERE ee.sourcetype = 'commande'";
        $sql .= " AND ee.targettype = 'shipping'";
        $sql .= " AND ee.fk_source = (" . $subquery . ")";
        $sql .= " AND (eex.enattente IS NOT NULL AND eex.enattente <> 0)";

        $resql = $this->db->query($sql);
        if ($resql) {
            $num = $this->db->num_rows($resql);
            if ($num > 0) {
                while ($obj = $this->db->fetch_object($resql))
                    $data[] = $obj;

                $this->db->free($resql);

                return $data;
            } else {
                return 0;
            }
        } else {
            dol_print_error($this->db);

            return -1;
        }
    }

    function getShipmentData($shipmentId)
    {
        $sql = "SELECT eex.enattente, e.fk_shipping_method as shipping_method_id";
        $sql .= " FROM " . MAIN_DB_PREFIX . "expedition e";
        $sql .= " JOIN " . MAIN_DB_PREFIX . "expedition_extrafields eex";
        $sql .= " ON eex.fk_object = e.rowid";
        $sql .= " WHERE e.rowid = " . $shipmentId;

        $resql = $this->db->query($sql);
        if ($resql) {
            if ($this->db->num_rows($resql) > 0) {
                $obj = $this->db->fetch_object($resql);

                $this->db->free($resql);

                return $obj;
            } else {
                return 0;
            }
        } else {
            dol_print_error($this->db);

            return -1;
        }
    }
}
