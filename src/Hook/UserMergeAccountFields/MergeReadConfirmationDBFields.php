<?php

namespace BlueSpice\ReadConfirmation\Hook\UserMergeAccountFields;

use BlueSpice\DistributionConnector\Hook\UserMergeAccountFields;

class MergeReadConfirmationDBFields extends UserMergeAccountFields {
	protected function doProcess() {
		$this->updateFields[] = [
			'bs_readconfirmation',
			'rc_user_id',
			'actorId' => 'rc_actor',
			'actorStage' => SCHEMA_COMPAT_WRITE_BOTH | SCHEMA_COMPAT_READ_NEW
		];
	}
}
