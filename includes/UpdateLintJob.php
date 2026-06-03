<?php
// WGL - Job wrapper for LintUpdate to offload the Parsoid parse onto job runners

/**
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along
 * with this program; if not, write to the Free Software Foundation, Inc.,
 * 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301, USA.
 * http://www.gnu.org/copyleft/gpl.html
 *
 * @file
 */

namespace MediaWiki\Linter;

use MediaWiki\Deferred\DeferredUpdates;
use MediaWiki\JobQueue\Job;
use MediaWiki\MediaWikiServices;
use MediaWiki\Page\PageReference;
use MediaWiki\Page\ParserOutputAccess;
use MediaWiki\Page\WikiPageFactory;
use Wikimedia\Rdbms\IDBAccessObject;
use Wikimedia\Stats\StatsFactory;

class UpdateLintJob extends Job {
	private StatsFactory $statsFactory;
	private WikiPageFactory $wikiPageFactory;
	private ParserOutputAccess $parserOutputAccess;

	/**
	 * UpdateLintJob constructor.
	 * @param PageReference $page
	 * @param array $params
	 * @param StatsFactory $statsFactory
	 * @param WikiPageFactory $wikiPageFactory
	 * @param ParserOutputAccess $parserOutputAccess
	 */
	public function __construct(
		PageReference $page,
		array $params,
		StatsFactory $statsFactory,
		WikiPageFactory $wikiPageFactory,
		ParserOutputAccess $parserOutputAccess
	) {
		parent::__construct( 'UpdateLintJob', $page, $params );
		$this->statsFactory = $statsFactory;
		$this->wikiPageFactory = $wikiPageFactory;
		$this->parserOutputAccess = $parserOutputAccess;
	}

	/** @inheritDoc */
	public function run() {
		$revisionStore = MediaWikiServices::getInstance()->getRevisionStore();

		$rev = $revisionStore->getRevisionByTitle( $this->title, flags: IDBAccessObject::READ_LATEST );
		if ( !$rev || $rev->getId() != $this->params['revision'] ) {
			// Outdated now, let a later job handle it
			return true;
		}

		$update = new LintUpdate(
			$this->statsFactory,
			$this->wikiPageFactory,
			$this->parserOutputAccess,
			$rev
		);
		DeferredUpdates::attemptUpdate( $update );

		return true;
	}

}
