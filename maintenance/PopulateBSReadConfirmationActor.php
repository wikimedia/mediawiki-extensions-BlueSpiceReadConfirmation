<?php

use MediaWiki\Maintenance\LoggedUpdateMaintenance;

$IP = getenv( 'MW_INSTALL_PATH' );
if ( $IP === false ) {
	$IP = __DIR__ . '/../../..';
}
require_once "$IP/maintenance/Maintenance.php";

class PopulateBSReadConfirmationActor extends LoggedUpdateMaintenance {

	public function __construct() {
		parent::__construct();
		$this->addDescription( 'Populates bs_readconfirmation.rc_actor from bs_readconfirmation.rc_user_id' );
		$this->setBatchSize( 100 );
		$this->requireExtension( 'BlueSpiceReadConfirmation' );
	}

	/**
	 * @return string
	 */
	protected function getUpdateKey() {
		return 'BlueSpiceReadConfirmation-' . __CLASS__;
	}

	/**
	 * @return bool
	 */
	protected function doDBUpdates() {
		$dbw = $this->getPrimaryDB();
		if ( !$dbw->fieldExists( 'bs_readconfirmation', 'rc_actor', __METHOD__ ) ) {
			$this->output( "Field bs_readconfirmation.rc_actor does not exist, run update.php first\n" );
			return false;
		}
		$userIdentityLookup = $this->getServiceContainer()->getUserIdentityLookup();
		$actorNormalization = $this->getServiceContainer()->getActorNormalization();

		$updated = 0;
		$unknown = 0;
		$lastUserId = 0;
		while ( true ) {
			$userIds = $dbw->newSelectQueryBuilder()
				->select( 'rc_user_id' )
				->distinct()
				->from( 'bs_readconfirmation' )
				->where( [
					'rc_actor' => 0,
					$dbw->expr( 'rc_user_id', '>', $lastUserId ),
				] )
				->orderBy( 'rc_user_id' )
				->limit( $this->getBatchSize() )
				->caller( __METHOD__ )
				->fetchFieldValues();
			if ( !$userIds ) {
				break;
			}
			foreach ( $userIds as $userId ) {
				$lastUserId = (int)$userId;
				$user = $userIdentityLookup->getUserIdentityByUserId( $lastUserId );
				if ( !$user ) {
					$this->output( "User with ID $lastUserId does not exist, skipping\n" );
					$unknown++;
					continue;
				}
				$actorId = $actorNormalization->acquireActorId( $user, $dbw );
				$dbw->newUpdateQueryBuilder()
					->update( 'bs_readconfirmation' )
					->set( [ 'rc_actor' => $actorId ] )
					->where( [ 'rc_user_id' => $lastUserId, 'rc_actor' => 0 ] )
					->caller( __METHOD__ )
					->execute();
				$updated += $dbw->affectedRows();
			}
			$this->waitForReplication();
		}

		$this->output( "Populated rc_actor for $updated rows, $unknown unknown user IDs skipped\n" );
		return true;
	}
}

$maintClass = PopulateBSReadConfirmationActor::class;
require_once RUN_MAINTENANCE_IF_MAIN;
