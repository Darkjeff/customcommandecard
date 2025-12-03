<?php

class ActionsCustomCommandeCard
{
	/**
	 * Overloading the doActions function : replacing the parent's function with the one below
	 *
	 * @param   array()         $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    &$object        The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          &$action        Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	function doActions($parameters, &$object, &$action, $hookmanager)
	{
		global $user, $conf, $langs, $db;
		$error = 0;

		if (
			!in_array('customcommandecard', explode(':', $parameters['context']))
			&& in_array('ordercard', explode(':', $parameters['context']))
		) {
			if ($object->id) {
				if (!header("Location: " . DOL_URL_ROOT . '/custom/customcommandecard/card.php?id=' . $object->id))
					$error++;
			} elseif ($action == "create") {
				$link = $_SERVER['REQUEST_URI'];
				if (strpos($link, 'commande/card')) {
					$link = str_replace('/commande', '/custom/customcommandecard', $link);
					if (!header("Location: " . $link))
						$error++;
				}
			}
		} else if (
			in_array('customcommandecard', explode(':', $parameters['context']))
			&& in_array('ordercard', explode(':', $parameters['context']))
		) {
			require_once DOL_DOCUMENT_ROOT . '/societe/class/client.class.php';
			require_once DOL_DOCUMENT_ROOT . '/custom/productcentral/class/productcentral.class.php';
			$islocked = false;
			$societe = new Client($db);
			$societe->fetch($object->socid);
			// require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';
			// $extrafieldslocked = new ExtraFields ( $db );
			// $extrafieldslocked->fetch_name_optionals_label ( $societe->table_element );

			if ($societe->cond_reglement_id != $object->cond_reglement_id && $societe->cond_reglement_id) {
				$sql = "SELECT libelle FROM " . MAIN_DB_PREFIX . "c_payment_term WHERE rowid=" . $societe->cond_reglement_id;
				$resql = $db->query($sql);
				$libelle1 = $db->fetch_object($resql);
				setEventMessages("Condition de réglement différentes", "Client : " . $libelle1->libelle, "warnings");
			}
			if ($societe->mode_reglement_id != $object->mode_reglement_id && $societe->mode_reglement_id) {
				$sql = "SELECT libelle FROM " . MAIN_DB_PREFIX . "c_paiement WHERE id=" . $societe->mode_reglement_id;
				$resql = $db->query($sql);
				$libelle2 = $db->fetch_object($resql);
				setEventMessages("Mode de paiement différents", "Client : " . $libelle2->libelle, "warnings");
			}
			if ($societe->shipping_method_id != $object->shipping_method_id && $societe->shipping_method_id) {
				$sql = "SELECT libelle FROM " . MAIN_DB_PREFIX . "c_shipment_mode WHERE rowid=" . $societe->shipping_method_id;
				$resql = $db->query($sql);
				$libelle3 = $db->fetch_object($resql);
				setEventMessages("Méthode de livraison différentes", "Client : " . $libelle3->libelle, "warnings");
			}

			if ($object->status >= 0) {
				$central = new Productcentral($db);
				foreach ($object->lines as $lines) {
					$price_min = $central->getPriceMin($lines->fk_product);
					if ($lines->subprice < $price_min->price_min) {
						setEventMessage('Le prix saisi est inférieur au prix minimum pour le produit ' . $lines->ref . ' (' . $price_min->price_min . ')', 'errors');
					}
				}
			}
		} else if (in_array('customexpeditioncard', explode(':', $parameters['context']))) {
			if ($action == "mergeShipment") {
				$sourceShipId = GETPOST('sourceExp');
				$destShipId = GETPOST('destExp');

				require_once DOL_DOCUMENT_ROOT . '/custom/customcommandecard/class/estimate.class.php';

				$estimate = new Estimate($db);
				if ($estimate->replaceShipment($sourceShipId, $destShipId))
					setEventMessages("Transfert du contenu effectué", "", "mesgs");

				if (!header("Location: " . DOL_URL_ROOT . '/custom/customexpeditioncard/card.php?id=' . $object->id))
					$error++;
			}
		}

		if (!$error) {
			return 0;
		} else {
			$this->errors[] = 'Impossible de rediriger vers le module custom';
			return -1;
		}
	}

	/**
	 * Overloading the doActions function : replacing the parent's function with the one below
	 *
	 * @param   array()         $parameters     Hook metadatas (context, etc...)
	 * @param   CommonObject    &$object        The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param   string          &$action        Current action (if set). Generally create or edit or null
	 * @param   HookManager     $hookmanager    Hook manager propagated to allow calling another hook
	 * @return  int                             < 0 on error, 0 on success, 1 to replace standard code
	 */
	function addMoreActionsButtons($parameters, &$object, &$action, $hookmanager)
	{
		global $user, $conf, $langs, $db;
		$error = 0;

		if (in_array('customexpeditioncard', explode(':', $parameters['context']))) {
			if (empty($user->rights->expedition->creer))
				return 0;

			require_once DOL_DOCUMENT_ROOT . '/custom/customcommandecard/class/estimate.class.php';

			$estimate = new Estimate($db);
			$expeditions = $estimate->getLinkedShipment($object->id);
			if (!$object->statut) {
				if (is_array($expeditions) && sizeof($expeditions) > 1)
					print '<div class="inline-block divButAction"><a class="butAction" href="#shipmentSelect" rel="modal:open">Fusionner expédition</a></div>';
				else
					print '<div class="inline-block divButAction"><span class="butActionRefused classfortooltip" title="Pas d\'expédition en attente">Fusion impossible</span></div>';
			} else {
				print '<div class="inline-block divButAction"><span class="butActionRefused classfortooltip" title="Expédition validée">Fusion impossible</span></div>';
			}

			print '<form action="' . $_SERVER["PHP_SELF"] . '" class="modal" id="shipmentSelect" style="display: none; width: 40% !important; ">';
			print '<div style="display:grid; grid-template-columns: repeat(2,1fr);">';
			print '<div>';
			print 'Expédition à récupérer<br>';
			print '<select name="sourceExp">';
			if (is_countable($expeditions) && sizeof($expeditions) > 0)
				foreach ($expeditions as $e)
					print '<option value="' . $e->id . '">' . ($e->id == $object->id ? 'Cette expé - ' : '') . $e->ref . '</option>';
			print '</select>';
			print '</div>';
			print '<div>';
			print 'Expédition cible<br>';
			print '<select name="destExp">';
			if (is_countable($expeditions) && sizeof($expeditions) > 0)
				foreach ($expeditions as $e)
					print '<option value="' . $e->id . '" ' . ($e->id == $object->id ? 'selected' : '') . '>' . ($e->id == $object->id ? 'Cette expé - ' : '') . $e->ref . '</option>';
			print '</select>';
			print '</div>';
			print '</div>';
			print '<input type="hidden" name="action" value="mergeShipment">';
			print '<input type="hidden" name="id" value="' . $object->id . '">';
			print '<input class="button butAction" type="submit" value="Transférer">';
			print '<a href="#close-modal" rel="modal:close" class="close-modal ">Close</a></form>';
			// print '<div class="inline-block divButAction"><a class="butAction" href="' . $_SERVER["PHP_SELF"] . '?id=' . $object->id . '&amp;action=mergeShipment">Fusionner expédition</a></div>';
		} else {
			if ($user->rights->customcommandecard->setencours)
				print '<a href="' . DOL_URL_ROOT . '/custom/customcommandecard/card.php?id=' . $object->id . '&action=setencours" class="butAction">PASSER EN EN COURS</a>';
		}

		if (!$error) {
			return 0;
		} else {
			$this->errors[] = 'Impossible de rediriger vers le module custom';
			return -1;
		}
	}
}
