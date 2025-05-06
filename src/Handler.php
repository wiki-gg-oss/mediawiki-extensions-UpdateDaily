<?php
namespace MediaWiki\Extension\UpdateDaily;

use DateTime;
use MediaWiki\Config\Config;
use MediaWiki\Output\OutputPage;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Utils\MWTimestamp;

class Handler implements
	\MediaWiki\Hook\GetDoubleUnderscoreIDsHook,
	\MediaWiki\Output\Hook\OutputPageParserOutputHook
{
	public function __construct(
		private readonly Config $config
	) { }

	/**
	 * @param array &$doubleUnderscoreIDs
	 */
	public function onGetDoubleUnderscoreIDs( &$doubleUnderscoreIDs ) {
		$doubleUnderscoreIDs[] = 'updatedaily';
	}

	/**
	 * @param OutputPage $out
	 * @param ParserOutput $pOut
	 */
	public function onOutputPageParserOutput( $out, $pOut ): void {
		if ( $pOut->getPageProperty( 'updatedaily' ) !== null ) {
			if ( !$out->getTitle() ) {
				return;
			}

			if ( $this->config->get( 'UpdateDailyAllowOnlyMainPages' ) && !$out->getTitle()->isMainPage() ) {
				return;
			}

			$minTtl = 15;
			$staggerMax = 15;

			$tsNow = MWTimestamp::getLocalInstance();
			$tsNowUnix = (int)$tsNow->format( TS_UNIX );
	
			$ttlDate = new DateTime( "@$tsNowUnix" );
			$ttlDate->setTimezone( $tsNow->getTimezone() );
			$ttlDate->modify( 'tomorrow' );
			$tsTtlUnix = (int)$ttlDate->format( 'U' );
	
			$ttl = $tsTtlUnix - $tsNowUnix + $minTtl;
			// Fudge the TTL a little to reduce likelihood of multiple pages being re-rendered at the same time
			$ttl += ( $tsNowUnix % $staggerMax );
	
			$pOut->updateCacheExpiry( $ttl );
		}
	}
}
