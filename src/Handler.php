<?php
namespace MediaWiki\Extension\UpdateDaily;

use DateTime;
use MediaWiki\Config\Config;
use MediaWiki\Page\PageReference;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Parser\StripState;
use MediaWiki\Title\Title;
use MediaWiki\Utils\MWTimestamp;

class Handler implements
	\MediaWiki\Hook\GetDoubleUnderscoreIDsHook,
	\MediaWiki\Hook\ParserAfterParseHook,
	\MediaWiki\Output\Hook\OutputPageParserOutputHook
{
	public function __construct(
		private readonly Config $config
	) { }

	/**
	 * @inheritDoc
	 */
	public function onGetDoubleUnderscoreIDs( &$doubleUnderscoreIDs ) {
		$doubleUnderscoreIDs[] = 'updatedaily';
	}

	/**
	 * @inheritDoc
	 */
	public function onParserAfterParse( $parser, &$text, $stripState ) {
		$this->tryApplyUpdateDaily( $parser->getPage(), $parser->getOutput() );
	}

	/**
	 * @inheritDoc
	 */
	public function onOutputPageParserOutput( $outputPage, $parserOutput ): void {
		$ttl = $this->tryApplyUpdateDaily( $outputPage->getTitle(), $parserOutput );
		if ( $ttl !== false ) {
			$outputPage->lowerCdnMaxage( $ttl );
			$outputPage->setLastModified( 'invalid to avoid reflection' );
		}
	}

	private function tryApplyUpdateDaily( ?PageReference $page, ParserOutput $pOut ): int|false {
		if ( !$page || $pOut->getPageProperty( 'updatedaily' ) === null ) {
			return false;
		}

		$title = Title::castFromPageReference( $page );
		if ( $this->config->get( 'UpdateDailyAllowOnlyMainPages' ) && !$title->isMainPage() ) {
			return false;
		}

		return $this->setParserOutputTtl( $pOut, 'next day midnight' );
	}

	private function setParserOutputTtl( ParserOutput $pOut, string $dateModifier ): int {
		$minTtl = 15;
		$staggerMax = 15;

		$tsNow = MWTimestamp::getLocalInstance( false );
		$tsNowUnix = (int)$tsNow->getTimestamp( TS_UNIX );
	
		$ttlDate = new DateTime( "@$tsNowUnix" );
		$ttlDate->setTimezone( $tsNow->getTimezone() );
		$ttlDate->modify( $dateModifier );
		$tsTtlUnix = (int)$ttlDate->format( 'U' );
	
		$ttl = $tsTtlUnix - $tsNowUnix + $minTtl;
		// Fudge the TTL a little to reduce likelihood of multiple pages being re-rendered at the same time
		$ttl += ( $tsNowUnix % $staggerMax );
	
		$pOut->updateCacheExpiry( $ttl );
		return $ttl;
	}
}
