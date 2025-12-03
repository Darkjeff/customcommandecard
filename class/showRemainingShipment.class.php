<?php
/* <one line to give the program's name and a brief idea of what it does.>
 * Copyright (C) <year>  <name of author>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * \file    class/myclass.class.php
 * \ingroup mymodule
 * \brief   Example CRUD (Create/Read/Update/Delete) class.
 *
 * Put detailed description here.
 */

/**
 * Put your class' description here
 */
class ShowRemainingShipment // extends CommonObject
{
	private $db;
	
	public $error;
	
	public $errors = array();


	/**
	 * Constructor
	 *
	 * @param DoliDb $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;

		return 1;
	}	
	
	/**
	 *  CUSTOM FM Function
     *	Load array this->expeditions of lines of shipments with nb of products sent for each order line
     *  Note: For a dedicated shipment, the fetch_lines can be used to load the qty_asked and qty_shipped. This function is use to return qty_shipped cumulated for the order
     *   
     *	@param      int		$filtre_statut      Filter on shipment status
     * 	@return     int                			<0 if KO, Nb of lines found if OK
     */
    public function getExpeditionList($fk_commande)
    {
        $sql = 'SELECT e.rowid, e.ref, eee.fk_source as cid, e.rowid as fk_expedition';
        $sql.= ' FROM '.MAIN_DB_PREFIX.'expedition as e';
        $sql.= ' JOIN '.MAIN_DB_PREFIX.'element_element as eee ON e.rowid=eee.fk_target';
        $sql.= ' JOIN '.MAIN_DB_PREFIX.'commande as c ON c.rowid=eee.fk_source';
        $sql.= ' WHERE  eee.fk_source = '.$fk_commande;
        $sql.= ' AND  eee.sourcetype = "commande"';
        $sql.= ' AND  eee.targettype = "shipping"';
        // print $sql;

        dol_syslog(get_class($this)."::getExpeditionList", LOG_DEBUG);
        $result = $this->db->query($sql);
        if ($result)
        {
            $num = $this->db->num_rows($result);
            $i = 0;
            while ($i < $num)
            {
                $obj = $this->db->fetch_object($result);
                $this->expeditionlist[] = $obj->fk_expedition;
                $i++;
            }
            $this->db->free();
            return $num;
        }
        else
        {
            $this->error=$this->db->lasterror();
            return -1;
        }

    }

	/**
	 *  CUSTOM FM Function
     *	Load array this->expeditions of lines of shipments with nb of products sent for each order line
     *  Note: For a dedicated shipment, the fetch_lines can be used to load the qty_asked and qty_shipped. This function is use to return qty_shipped cumulated for the order
     *   
     *	@param      int		$filtre_statut      Filter on shipment status
     * 	@return     int                			<0 if KO, Nb of lines found if OK
     */
    public function loadFullExpeditions($fk_commande)
    {
        $sql = 'SELECT cd.rowid, cd.fk_product,';
        $sql.= ' sum(ed.qty) as qty';
        $sql.= ' FROM '.MAIN_DB_PREFIX.'expeditiondet as ed,';
        $sql.= ' '.MAIN_DB_PREFIX.'commandedet as cd';
        $sql.= ' WHERE';
        $sql.= ' ed.fk_origin_line = cd.rowid';
        $sql.= ' AND cd.fk_commande =' .$fk_commande;
        $sql.= ' GROUP BY cd.rowid, cd.fk_product';
        //print $sql;

        dol_syslog(get_class($this)."::loadFullExpeditions", LOG_DEBUG);
        $result = $this->db->query($sql);
        if ($result)
        {
            $num = $this->db->num_rows($result);
            $i = 0;
            while ($i < $num)
            {
                $obj = $this->db->fetch_object($result);
                $this->expeditions[$obj->rowid]['qty'] = $obj->qty;
                $this->expeditions[$obj->rowid]['fk_product'] = $obj->fk_product;
                $this->expeditions[$obj->rowid]['rowid'] = $obj->rowid;
                $i++;
            }
            $this->db->free();
            return $num;
        }
        else
        {
            $this->error=$this->db->lasterror();
            return -1;
        }

    }
    public function getWaitingShipment($idsoc, $type=0, $cid=0)
    {
        $sql = 'SELECT e.rowid, e.ref, eee.fk_source as cid';
        $sql.= ' FROM '.MAIN_DB_PREFIX.'expedition as e';
        $sql.= ' JOIN '.MAIN_DB_PREFIX.'expedition_extrafields as ee ON e.rowid=ee.fk_object';
        $sql.= ' JOIN '.MAIN_DB_PREFIX.'element_element as eee ON e.rowid=eee.fk_target';
        $sql.= ' JOIN '.MAIN_DB_PREFIX.'commande as c ON c.rowid=eee.fk_source';
        $sql.= ' WHERE e.fk_soc = '.$idsoc;
        if($cid)
            $sql.= ' AND eee.fk_source <> '.$cid;
        $sql.= ' AND e.fk_statut = 1';
        $sql.= ' AND c.fk_statut IN (0,1,2)';
        if($type)
            $sql.= ' AND ee.enattente = '.$type;
        else
            $sql.= ' AND (ee.enattente IS NOT NULL AND ee.enattente <> 0)';

        dol_syslog(get_class($this)."::getWaitingShipment", LOG_DEBUG);
        $result = $this->db->query($sql);
        if ($result)
        {
            $num = $this->db->num_rows($result);
            $i = 0;
            while ($i < $num)
            {
                $obj = $this->db->fetch_object($result);
                $this->waitingshipment[$obj->ref] = $obj->cid;
                $i++;
            }
            $this->db->free();
            return $num;
        }
        else
        {
            $this->error=$this->db->lasterror();
            return -1;
        }

    }
    
    /**
     * Get linked supplier order from a order id
     */
    public function getSupplierOrder($id_product)
    {
    	$sql = 'SELECT cf.rowid as id_cmd_fourn';
    	$sql.= ' FROM '.MAIN_DB_PREFIX.'commande_fournisseur as cf';
    	$sql.= ' INNER JOIN '.MAIN_DB_PREFIX.'commande_fournisseurdet as cfd';
    	$sql.= ' WHERE';
    	$sql.= ' cfd.fk_commande = cf.rowid';
    	$sql.= ' AND cf.fk_statut IN (0,1,2)';
    	$sql.= ' AND cfd.fk_product = '.$id_product;
    	//print $sql;
    
    	dol_syslog(get_class($this)."::getSupplierOrder", LOG_DEBUG);
    	$result = $this->db->query($sql);
    	if ($result)
    	{
    		$num = $this->db->num_rows($result);
    		$i = 0;
    		while ($i < $num)
    		{
    			$obj = $this->db->fetch_object($result);
    			$this->orderIds[] = $obj->id_cmd_fourn;
    			$i++;
    		}
    		$this->db->free();
    		return $num;
    	}
    	else
    	{
    		$this->error=$this->db->lasterror();
    		return -1;
    	}
    
    }
    public  function getLitigeStock($idproduct, $entrepot = "7690")
	{
		// $sql_totalCmd = "SELECT sum(cod.qty) as qty_ordered";
        // $sql_totalCmd .= " FROM ".MAIN_DB_PREFIX."commandedet as cod LEFT JOIN ".MAIN_DB_PREFIX."commande as co";
        // $sql_totalCmd .= " ON co.rowid = cod.fk_commande ";
        // $sql_totalCmd .= " WHERE co.entity = 1 AND co.fk_statut IN (0,1,2) AND cod.fk_product = ".$idproduct;
        // $resql_totalCmd = $this->db->query($sql_totalCmd);
        // if ($this->db->num_rows($resql_totalCmd)) $qtyOrdered = $this->db->fetch_object($resql_totalCmd);

        // $sql_totalExp = 'SELECT sum(ed.qty) as qty_shipped';
        // $sql_totalExp.= ' FROM '.MAIN_DB_PREFIX.'expeditiondet as ed';
        // $sql_totalExp.= ' JOIN '.MAIN_DB_PREFIX.'commandedet as cd';
        // $sql_totalExp.= ' JOIN '.MAIN_DB_PREFIX.'commande as c';
        // $sql_totalExp.= ' ON cd.fk_commande = c.rowid';
        // $sql_totalExp.= ' WHERE ed.fk_origin_line = cd.rowid';
        // $sql_totalExp.= ' AND cd.fk_product =' .$id;
        // $sql_totalExp.= ' AND c.fk_statut IN (0,1,2)';
        // $resql_totalExp = $this->db->query($sql_totalExp);
        // if ($this->db->num_rows($resql_totalExp)) $qtyShipped = $this->db->fetch_object($resql_totalExp);

        $sql_litige = "SELECT sum(qty) as qtysum FROM " . MAIN_DB_PREFIX . "product_batch";
        $sql_litige.= " WHERE fk_product_stock IN (";
        $sql_litige.= "SELECT ps.rowid";
        $sql_litige.= " FROM " . MAIN_DB_PREFIX . "product_stock ps ";
        $sql_litige.= " WHERE ps.fk_entrepot <> ".$entrepot;
        $sql_litige.= " AND ps.fk_product = ".$idproduct;
        $sql_litige.= " )";
        $resql_litige = $this->db->query($sql_litige);
        if ($this->db->num_rows($resql_litige)) $qtyLitige = $this->db->fetch_object($resql_litige);

        $virtualstock2 = $qtyLitige->qtysum;//-$qtyOrdered->qty_ordered;

        return $virtualstock2;
	}

	public  function getProductQty($productstockid)
	{
		$sql = "SELECT sum(qty) as qtysum FROM " . MAIN_DB_PREFIX . "product_batch";
        $sql .= " WHERE fk_product_stock=" . $productstockid;

		$resql = $this->db->query($sql);
		if ($resql) {
			$obj =  $this->db->fetch_object($resql);

			$this->qtysum = $obj->qtysum;
		}

		$this->db->free($resql);

		return $this->qtysum;
	}
}
